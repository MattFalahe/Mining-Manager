<?php

namespace MiningManager\Services\Moon;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionHistory;
use MiningManager\Models\MoonExtractionPlan;
use MiningManager\Services\Configuration\SettingsManagerService;
use Carbon\Carbon;

/**
 * MoonPlannerService — the brain behind the Moon Extraction Planner.
 *
 * Responsibilities:
 *
 *   - cadence(): derive a refinery's natural pull rhythm from its arrival
 *     history (needs >= 2 arrivals = >= 1 interval).
 *   - projectNextArrival(): chain the next projected pull off the latest
 *     anchor (last actual arrival OR last active plan — whichever is later,
 *     so a manual re-anchor sticks going forward).
 *   - detectConflicts(): the <24h guard. Returns other moons' planned/actual
 *     arrivals within the configured gap window so the UI can warn + require
 *     confirmation, and the save endpoint can refuse unconfirmed clashes.
 *   - tooClose() / tightPairs(): pulls on one refinery closer together than
 *     an extraction allows (the refinery spacing, 7 days by default).
 *   - autoFill(): project every refinery's next slot for a month and, on
 *     request, greedily spread them so none violate the gap.
 *   - reconcile(): pair planned slots with real ESI extractions once they
 *     appear, recording variance.
 *   - markMissed(): planned slots nobody started in game in time.
 *
 * Which structures count as refineries, and everything else about them, is
 * RefineryService's job; the planner only asks it.
 */
class MoonPlannerService
{
    /**
     * A plan and a real extraction for the same refinery within this many
     * minutes are the SAME pull — deduped silently. Beyond it (but within the
     * same cycle) the in-game schedule diverged from the plan → flagged as a
     * scheduling mismatch ("wrong scheduled moon").
     */
    public const MATCH_TOLERANCE_MINUTES = 30;

    /**
     * How far from a projected occurrence a real extraction still counts as
     * "this cycle is already covered" (so auto-fill won't add a plan for it,
     * and display dedup matches a plan to its real pull). Kept below realistic
     * cadences so it never bleeds into the previous/next cycle.
     */
    public const CYCLE_MATCH_WINDOW_HOURS = 72;

    /**
     * Default for how close two pulls on one refinery may be, arrival to
     * arrival: the shortest extraction EVE allows is six days, plus a day for
     * somebody to start the next one once the chunk is in.
     */
    public const DEFAULT_REFINERY_SPACING_HOURS = 168;

    /**
     * The longest and shortest extractions EVE allows. A pull planned more
     * than the longest ahead cannot be set up in game yet. The planner still
     * takes it, and the notifications say when it can be started.
     */
    public const MAX_EXTRACTION_DAYS = 56;
    public const MIN_EXTRACTION_DAYS = 6;

    /**
     * How long after its latest start a planned pull with nothing seen in game
     * is called missed. An extraction set just before the deadline can take a
     * few hours to reach SeAT: ESI caches it for half an hour and SeAT
     * refreshes each corporation in turn.
     */
    public const MISSED_AFTER_HOURS = 4;

    protected SettingsManagerService $settings;
    protected RefineryService $refineries;

    public function __construct(SettingsManagerService $settings, RefineryService $refineries)
    {
        $this->settings = $settings;
        $this->refineries = $refineries;
    }

    /**
     * The minimum acceptable gap (hours) between two chunk arrivals before
     * the planner warns. Configurable in Settings; small one-rig corps may
     * want 36, large groups 12. Default 24.
     */
    public function getMinGapHours(): int
    {
        // Stored under notifications.* so it saves through the existing
        // Notification settings handler (which namespaces keys there).
        return (int) $this->settings->getSetting('notifications.min_extraction_gap_hours', 24);
    }

    /**
     * How close two pulls on one refinery may be before the planner warns, in
     * hours, arrival to arrival. One setting for the whole install, entered and
     * shown in days.
     */
    public function getRefinerySpacingHours(): int
    {
        return max(1, (int) $this->settings->getSetting(
            'notifications.min_refinery_spacing_hours',
            self::DEFAULT_REFINERY_SPACING_HOURS
        ));
    }

    /**
     * The refinery spacing as the settings show it: "7 days", "6 days 12 hours".
     */
    public function refinerySpacingLabel(): string
    {
        $hours = $this->getRefinerySpacingHours();
        $days = intdiv($hours, 24);
        $rest = $hours % 24;

        return trim(
            ($days ? $days . ($days === 1 ? ' day' : ' days') : '')
            . ($rest ? ' ' . $rest . ($rest === 1 ? ' hour' : ' hours') : '')
        );
    }

    /**
     * A gap between two pulls, short: "4d 6h", "18h", "25m".
     */
    public static function gapLabel(int $minutes): string
    {
        $minutes = abs($minutes);
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);

        if ($days === 0 && $hours === 0) {
            return ($minutes % 60) . 'm';
        }

        return trim(($days ? $days . 'd ' : '') . ($hours ? $hours . 'h' : ''));
    }

    /**
     * All known chunk-arrival timestamps for a structure, oldest → newest,
     * deduped. Combines archived history with live extractions so the
     * cadence reflects the most recent pulls even before they're archived.
     *
     * @return \Illuminate\Support\Collection<int,Carbon>
     */
    public function arrivalHistory(int $structureId): Collection
    {
        $historical = MoonExtractionHistory::where('structure_id', $structureId)
            ->whereNotNull('chunk_arrival_time')
            ->pluck('chunk_arrival_time');

        $live = MoonExtraction::where('structure_id', $structureId)
            ->whereNotNull('chunk_arrival_time')
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->pluck('chunk_arrival_time');

        return $historical->merge($live)
            ->map(fn ($t) => $t instanceof Carbon ? $t : Carbon::parse($t))
            // Dedup to the minute — history + live can hold the same arrival.
            ->unique(fn (Carbon $t) => $t->format('Y-m-d H:i'))
            ->sortBy(fn (Carbon $t) => $t->getTimestamp())
            ->values();
    }

    /**
     * Derive cadence for a structure from its arrival history.
     *
     * Returns:
     *   cadence_days   int|null  — null when < 2 arrivals (can't form an interval)
     *   arrival_count  int
     *   last_arrival   Carbon|null
     *   intervals      int       — number of intervals the cadence was drawn from
     *
     * With exactly 2 arrivals we use the single interval. With >= 3 we use
     * the MEDIAN interval (robust against one freak long/short cycle).
     */
    public function cadence(int $structureId): array
    {
        $arrivals = $this->arrivalHistory($structureId);
        $count = $arrivals->count();

        $result = [
            'cadence_days' => null,
            'arrival_count' => $count,
            'last_arrival' => $count > 0 ? $arrivals->last() : null,
            'intervals' => 0,
        ];

        if ($count < 2) {
            return $result;
        }

        $intervals = [];
        for ($i = 1; $i < $count; $i++) {
            $days = $arrivals[$i - 1]->diffInHours($arrivals[$i]) / 24;
            if ($days > 0) {
                $intervals[] = $days;
            }
        }

        if (empty($intervals)) {
            return $result;
        }

        sort($intervals);
        $mid = intdiv(count($intervals), 2);
        $median = count($intervals) % 2 === 0
            ? ($intervals[$mid - 1] + $intervals[$mid]) / 2
            : $intervals[$mid];

        $result['cadence_days'] = (int) round($median);
        $result['intervals'] = count($intervals);

        return $result;
    }

    /**
     * When an extraction can be started for its chunk to arrive at $arrival:
     * from the longest extraction before it, which also gives the biggest
     * chunk, to the shortest.
     *
     * @return array{0: Carbon, 1: Carbon} the earliest and the latest start
     */
    public static function startWindow(Carbon $arrival): array
    {
        return [
            $arrival->copy()->subDays(self::MAX_EXTRACTION_DAYS),
            $arrival->copy()->subDays(self::MIN_EXTRACTION_DAYS),
        ];
    }

    /**
     * Project the next arrival for a structure.
     *
     * Anchor = the LATER of (last actual arrival, last active plan's arrival)
     * so that a manual re-anchor — drag Monday's pull to Tuesday — carries
     * forward into the next projection instead of snapping back to the old
     * historical day. Projected = anchor + cadence.
     *
     * Returns null when there's no cadence (< 2 arrivals) or no anchor.
     */
    public function projectNextArrival(int $structureId): ?Carbon
    {
        $cadence = $this->cadence($structureId);
        if ($cadence['cadence_days'] === null) {
            return null;
        }

        $anchor = $cadence['last_arrival'];

        // Prefer the latest active PLAN as the anchor when it's later than
        // the last actual arrival — that's the re-anchor the operator chose.
        $lastPlan = MoonExtractionPlan::where('structure_id', $structureId)
            ->active()
            ->orderByDesc('planned_arrival_time')
            ->first();

        if ($lastPlan && (!$anchor || $lastPlan->planned_arrival_time->gt($anchor))) {
            $anchor = $lastPlan->planned_arrival_time;
        }

        if (!$anchor) {
            return null;
        }

        $next = $anchor->copy()->addDays($cadence['cadence_days']);

        // Roll forward until the projection is in the future — a long-dormant
        // refinery shouldn't project a slot in the past.
        $now = Carbon::now();
        $guard = 0;
        while ($next->lt($now) && $guard < 520) { // 520 weeks ~= 10y safety cap
            $next->addDays($cadence['cadence_days']);
            $guard++;
        }

        return $next;
    }

    /**
     * The <24h guard. Find every OTHER active plan and known live extraction
     * for the corp whose arrival falls within the gap window of $plannedAt.
     *
     * @param  int         $corporationId
     * @param  Carbon      $plannedAt      the slot being placed/moved
     * @param  int|null    $ignorePlanId   exclude this plan (when editing it)
     * @param  int|null    $structureId    the refinery being planned: its own
     *                                      pulls are left out, as this check is
     *                                      about different moons landing
     *                                      together. How close they are to one
     *                                      another is tooClose()'s job.
     * @return array<int,array{type:string,moon_name:string,structure_name:string,arrival:string,gap_hours:float}>
     */
    public function detectConflicts(int $corporationId, Carbon $plannedAt, ?int $ignorePlanId = null, ?int $structureId = null): array
    {
        $gap = $this->getMinGapHours();
        $windowStart = $plannedAt->copy()->subHours($gap);
        $windowEnd = $plannedAt->copy()->addHours($gap);

        $conflicts = [];

        // Other moons' active plans within the window.
        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->active()
            ->whereBetween('planned_arrival_time', [$windowStart, $windowEnd])
            ->when($ignorePlanId, fn ($q) => $q->where('id', '!=', $ignorePlanId))
            ->when($structureId, fn ($q) => $q->where('structure_id', '!=', $structureId))
            ->get();
        MoonExtractionPlan::loadDisplayNames($plans);

        foreach ($plans as $plan) {
            $gapHours = round($plannedAt->diffInMinutes($plan->planned_arrival_time) / 60, 1);
            $conflicts[] = [
                'type' => 'plan',
                'moon_name' => $plan->moon_name ?? "Moon {$plan->moon_id}",
                'structure_name' => $plan->structure_name ?? "Structure {$plan->structure_id}",
                'arrival' => $plan->planned_arrival_time->format('M d, Y H:i'),
                'gap_hours' => $gapHours,
            ];
        }

        // Live extractions within the window (the actual chunks already
        // scheduled in-game). Exclude the same structure — re-firing one rig
        // is fine; we only warn about DIFFERENT moons clustering.
        $extractions = MoonExtraction::where('corporation_id', $corporationId)
            ->whereBetween('chunk_arrival_time', [$windowStart, $windowEnd])
            ->whereNotIn('status', [...\MiningManager\Models\MoonExtraction::NEVER_PULLED, 'expired'])
            ->when($structureId, fn ($q) => $q->where('structure_id', '!=', $structureId))
            ->get();
        MoonExtraction::loadDisplayNames($extractions);

        foreach ($extractions as $ext) {
            $gapHours = round($plannedAt->diffInMinutes($ext->chunk_arrival_time) / 60, 1);
            $conflicts[] = [
                'type' => 'actual',
                'moon_name' => $ext->moon_name ?? "Moon {$ext->moon_id}",
                'structure_name' => $ext->structure_name ?? "Structure {$ext->structure_id}",
                'arrival' => $ext->chunk_arrival_time->format('M d, Y H:i'),
                'gap_hours' => $gapHours,
            ];
        }

        // Closest clash first.
        usort($conflicts, fn ($a, $b) => $a['gap_hours'] <=> $b['gap_hours']);

        return $conflicts;
    }

    /**
     * Other pulls on this refinery closer to $at than the refinery spacing,
     * nearest first: plans still ahead, and real extractions. Exactly the
     * spacing apart is fine. For the confirmation before a pull is saved, and
     * the blueprint preview.
     *
     * @param  array<int,int> $ignorePlanIds the pull being moved, or pulls about to be replaced
     * @return array<int, array{type:string, id:int, arrival:string, gap:string, gap_minutes:int, before:bool}>
     */
    public function tooClose(int $corporationId, int $structureId, Carbon $at, array $ignorePlanIds = []): array
    {
        $spacing = $this->getRefinerySpacingHours() * 60;
        $pulls = $this->pullsInWindow(
            $corporationId,
            [$structureId],
            $at->copy()->subMinutes($spacing),
            $at->copy()->addMinutes($spacing),
            $ignorePlanIds
        )[$structureId] ?? [];

        $close = [];
        foreach ($pulls as $pull) {
            $gap = intdiv($pull['time']->getTimestamp() - $at->getTimestamp(), 60);
            if (abs($gap) >= $spacing) {
                continue;
            }

            $close[] = [
                'type' => $pull['type'],
                'id' => $pull['id'],
                'arrival' => $pull['time']->format('M d, Y H:i'),
                'gap' => self::gapLabel($gap),
                'gap_minutes' => abs($gap),
                'before' => $gap < 0,
            ];
        }

        usort($close, fn ($a, $b) => $a['gap_minutes'] <=> $b['gap_minutes']);

        return $close;
    }

    /**
     * Pulls on one refinery closer together than the refinery spacing, as
     * pairs, where at least one of the two is still a plan: two real
     * extractions are what the drill did, not something to plan around. For
     * the planner's banner and the marks on its calendar, so it does not matter
     * how a pull got there. Only pairs with a pull inside the window.
     *
     * @return array<int, array{structure_id:int, first:array, second:array, gap:string, gap_minutes:int}>
     */
    public function tightPairs(int $corporationId, Carbon $from, Carbon $to): array
    {
        $spacing = $this->getRefinerySpacingHours() * 60;
        $pairs = [];

        $byRefinery = $this->pullsInWindow(
            $corporationId,
            null,
            $from->copy()->subMinutes($spacing),
            $to->copy()->addMinutes($spacing)
        );

        foreach ($byRefinery as $structureId => $pulls) {
            for ($i = 1, $n = count($pulls); $i < $n; $i++) {
                $first = $pulls[$i - 1];
                $second = $pulls[$i];
                $gap = intdiv($second['time']->getTimestamp() - $first['time']->getTimestamp(), 60);

                if ($gap >= $spacing
                    || ($first['type'] === 'actual' && $second['type'] === 'actual')
                    || $second['time']->getTimestamp() < $from->getTimestamp()
                    || $first['time']->getTimestamp() > $to->getTimestamp()) {
                    continue;
                }

                $pairs[] = [
                    'structure_id' => (int) $structureId,
                    'first' => $first,
                    'second' => $second,
                    'gap' => self::gapLabel($gap),
                    'gap_minutes' => $gap,
                ];
            }
        }

        usort($pairs, fn ($a, $b) => $a['first']['time']->getTimestamp() <=> $b['first']['time']->getTimestamp());

        return $pairs;
    }

    /**
     * The pulls the calendar shows in a window, by refinery and in time order:
     * real extractions, live or archived, and plans still ahead. A plan within
     * the cycle window of a real pull on its refinery is that pull, as the
     * calendar has it, so it is not counted twice. A cancelled extraction never
     * ran.
     *
     * @param  array<int,int>|null $structureIds null for every refinery
     * @param  array<int,int>      $ignorePlanIds
     * @return array<int, array<int, array{type:string, id:int, time:Carbon}>>
     */
    protected function pullsInWindow(int $corporationId, ?array $structureIds, Carbon $from, Carbon $to, array $ignorePlanIds = []): array
    {
        $window = self::CYCLE_MATCH_WINDOW_HOURS * 60;
        $wideFrom = $from->copy()->subMinutes($window);
        $wideTo = $to->copy()->addMinutes($window);
        $ignorePlanIds = array_map('intval', $ignorePlanIds);

        $live = MoonExtraction::where('corporation_id', $corporationId)
            ->when($structureIds !== null, fn ($q) => $q->whereIn('structure_id', $structureIds))
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereBetween('chunk_arrival_time', [$wideFrom, $wideTo])
            ->get();
        $archived = MoonExtractionHistory::where('corporation_id', $corporationId)
            ->when($structureIds !== null, fn ($q) => $q->whereIn('structure_id', $structureIds))
            ->whereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereBetween('chunk_arrival_time', [$wideFrom, $wideTo])
            ->get();

        // The same extraction can sit in both tables for a while.
        $actuals = [];
        $seen = [];
        foreach ([$live, $archived] as $rows) {
            foreach ($rows as $row) {
                if (!$row->chunk_arrival_time) {
                    continue;
                }
                $time = Carbon::parse($row->chunk_arrival_time);
                $key = $row->structure_id . '@' . $time->format('Y-m-d H:i');
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $actuals[(int) $row->structure_id][] = ['type' => 'actual', 'id' => (int) $row->id, 'time' => $time];
            }
        }

        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->active()
            ->when($structureIds !== null, fn ($q) => $q->whereIn('structure_id', $structureIds))
            ->where('planned_arrival_time', '>', Carbon::now())
            ->whereBetween('planned_arrival_time', [$from, $to])
            ->get();

        $pulls = [];
        foreach ($plans as $plan) {
            if (in_array((int) $plan->id, $ignorePlanIds, true)) {
                continue;
            }

            $structureId = (int) $plan->structure_id;
            $time = $plan->planned_arrival_time;
            foreach ($actuals[$structureId] ?? [] as $actual) {
                if (abs($actual['time']->getTimestamp() - $time->getTimestamp()) <= $window * 60) {
                    continue 2;
                }
            }

            $pulls[$structureId][] = ['type' => 'plan', 'id' => (int) $plan->id, 'time' => $time->copy()];
        }

        foreach ($actuals as $structureId => $list) {
            foreach ($list as $actual) {
                if ($actual['time']->getTimestamp() >= $from->getTimestamp()
                    && $actual['time']->getTimestamp() <= $to->getTimestamp()) {
                    $pulls[$structureId][] = $actual;
                }
            }
        }

        foreach ($pulls as &$list) {
            usort($list, fn ($a, $b) => $a['time']->getTimestamp() <=> $b['time']->getTimestamp());
        }
        unset($list);

        return $pulls;
    }

    /**
     * Auto-fill projected pulls for a corporation across a target month.
     *
     * Unlike a single "next pull" projection, this walks each refinery's
     * cadence across the WHOLE viewed month and places a plan on every
     * occurrence that lands in it — so a refinery that should pull mid-month
     * (even if the in-game extraction hasn't been fired yet, or its cycle
     * already rolled past `now`) still shows up. Occurrences already covered
     * by a real extraction, an archived pull, or an existing plan are skipped,
     * so re-running is safe and we never duplicate a pull that's already on
     * the board.
     *
     * Cadence comes from history (median interval, ≥2 arrivals). Refineries
     * with too little history of their own fall back to the corp-median
     * cadence so they still get projected (flagged in the `fallback` count) —
     * the operator can drag them to the real day.
     *
     * @return array{created:int,skipped:int,no_cadence:int,spread_adjusted:int,fallback:int,too_close:int}
     */
    public function autoFill(int $corporationId, Carbon $month, bool $spread = true, ?int $createdBy = null): array
    {
        $summary = ['created' => 0, 'skipped' => 0, 'no_cadence' => 0, 'spread_adjusted' => 0, 'fallback' => 0, 'too_close' => 0];

        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $gapHours = $this->getMinGapHours();

        $refineries = $this->refineries->refineriesForCorporation($corporationId);
        if ($refineries->isEmpty()) {
            return $summary;
        }

        // Corp-median cadence across refineries that HAVE a derivable one —
        // the fallback for rigs without enough of their own history.
        $knownCadences = [];
        foreach ($refineries as $refinery) {
            $c = $this->cadence((int) $refinery->structure_id)['cadence_days'];
            if ($c) {
                $knownCadences[] = $c;
            }
        }
        $fallbackCadence = $this->medianInt($knownCadences) ?? 30;

        // Each candidate: ['structure_id','moon_id','arrival'=>Carbon,'cadence_days','fallback'=>bool]
        $candidates = [];

        // A refinery whose last pull is planned gets nothing more.
        $finals = app(FinalPulls::class)->forStructures($refineries->pluck('structure_id')->all());

        foreach ($refineries as $refinery) {
            $structureId = (int) $refinery->structure_id;
            if (isset($finals[$structureId])) {
                $summary['skipped']++;
                continue;
            }
            $cad = $this->cadence($structureId);

            $cadenceDays = $cad['cadence_days'];
            $isFallback = false;
            if ($cadenceDays === null) {
                $cadenceDays = $fallbackCadence;
                $isFallback = true;
            }

            // Need an anchor to iterate from and a sane cadence.
            $anchor = $cad['last_arrival'];
            if (!$anchor || $cadenceDays < 1) {
                $summary['no_cadence']++;
                continue;
            }

            // Real pulls (live + archived) block the WHOLE cycle they belong
            // to — if a moon already extracted around this occurrence, that
            // cycle is covered and we don't plan over it. Existing plans only
            // block the immediate gap window so we don't stack plans.
            $actualTimes = $this->existingActualTimes($structureId);
            $planTimes = $this->existingPlanTimes($structureId);

            // Align the anchor to the first occurrence at/just before the
            // month start, then step forward collecting every occurrence in
            // the month window.
            $occ = $anchor->copy();
            $guard = 0;
            while ($occ->gt($monthStart) && $guard < 800) {
                $occ->subDays($cadenceDays);
                $guard++;
            }

            $placedForStructure = 0;
            $guard = 0;
            while ($occ->lte($monthEnd) && $guard < 800 && $placedForStructure < 15) {
                $guard++;
                $coveredByActual = $this->coveredWithin($actualTimes, $occ, self::CYCLE_MATCH_WINDOW_HOURS * 60);
                $coveredByPlan = $this->coveredWithin($planTimes, $occ, $gapHours * 60);
                if ($occ->gte($monthStart) && !$coveredByActual && !$coveredByPlan) {
                    $candidates[] = [
                        'structure_id' => $structureId,
                        'moon_id' => $refinery->moon_id ?? null,
                        'arrival' => $occ->copy(),
                        'cadence_days' => $cadenceDays,
                        'fallback' => $isFallback,
                    ];
                    $placedForStructure++;
                }
                $occ->addDays($cadenceDays);
            }

            if ($placedForStructure === 0) {
                $summary['skipped']++;
            }
        }

        // Spread: sort by time, push any occurrence that violates the gap
        // relative to the previously placed one forward.
        if ($spread && count($candidates) > 1) {
            usort($candidates, fn ($a, $b) => $a['arrival']->getTimestamp() <=> $b['arrival']->getTimestamp());
            $previous = null;
            foreach ($candidates as &$c) {
                if ($previous !== null
                    && ($c['arrival']->lt($previous) || $previous->diffInHours($c['arrival']) < $gapHours)) {
                    $c['arrival'] = $previous->copy()->addHours($gapHours);
                    $summary['spread_adjusted']++;
                }
                $previous = $c['arrival'];
            }
            unset($c);
        }

        // Never closer than the refinery spacing to another pull on the same
        // refinery, real or planned, its own included: the drill could not
        // make it. The spread only ever moves a pull later, so this comes last.
        $spacing = $this->getRefinerySpacingHours() * 60;
        usort($candidates, fn ($a, $b) => $a['arrival']->getTimestamp() <=> $b['arrival']->getTimestamp());
        $taken = [];
        $kept = [];
        foreach ($candidates as $c) {
            $structureId = $c['structure_id'];
            $taken[$structureId] ??= $this->existingActualTimes($structureId)
                ->merge($this->existingPlanTimes($structureId))
                ->all();

            if ($this->coveredWithin(collect($taken[$structureId]), $c['arrival'], $spacing)) {
                $summary['too_close']++;
                continue;
            }

            $taken[$structureId][] = $c['arrival'];
            $kept[] = $c;
        }
        $candidates = $kept;

        foreach ($candidates as $c) {
            MoonExtractionPlan::create([
                'corporation_id' => $corporationId,
                'structure_id' => $c['structure_id'],
                'moon_id' => $c['moon_id'],
                'planned_arrival_time' => $c['arrival'],
                'cadence_days' => $c['cadence_days'],
                'source' => MoonExtractionPlan::SOURCE_AUTO,
                'status' => MoonExtractionPlan::STATUS_PLANNED,
                'notes' => $c['fallback'] ? 'Estimated from corp cadence (limited history)' : null,
                'created_by' => $createdBy,
            ]);
            $summary['created']++;
            if ($c['fallback']) {
                $summary['fallback']++;
            }
        }

        return $summary;
    }

    /**
     * Real chunk-arrival timestamps for a structure — live extractions +
     * archived history. These represent pulls that actually happened / are
     * scheduled in-game. A cancelled pull never ran, live or archived; only
     * the past-plan check in reconcile() asks for archived ones too.
     *
     * @return \Illuminate\Support\Collection<int,Carbon>
     */
    protected function existingActualTimes(int $structureId, bool $withArchivedCancelled = false): Collection
    {
        $live = MoonExtraction::where('structure_id', $structureId)
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->pluck('chunk_arrival_time');

        $history = MoonExtractionHistory::where('structure_id', $structureId)
            ->when(!$withArchivedCancelled, fn ($query) => $query->where(
                fn ($query) => $query->whereNull('final_status')->orWhereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ))
            ->pluck('chunk_arrival_time');

        return $live->merge($history)
            ->filter()
            ->map(fn ($t) => $t instanceof Carbon ? $t : Carbon::parse($t))
            ->values();
    }

    /**
     * Planned-pull timestamps for a structure (active plans only).
     *
     * @return \Illuminate\Support\Collection<int,Carbon>
     */
    protected function existingPlanTimes(int $structureId): Collection
    {
        return MoonExtractionPlan::where('structure_id', $structureId)
            ->active()
            ->pluck('planned_arrival_time')
            ->filter()
            ->map(fn ($t) => $t instanceof Carbon ? $t : Carbon::parse($t))
            ->values();
    }

    /**
     * True when any timestamp in $times is within $toleranceMinutes of $moment.
     *
     * @param \Illuminate\Support\Collection<int,Carbon> $times
     */
    protected function coveredWithin(Collection $times, Carbon $moment, int $toleranceMinutes): bool
    {
        foreach ($times as $t) {
            if (abs($moment->diffInMinutes($t)) < $toleranceMinutes) {
                return true;
            }
        }
        return false;
    }

    /**
     * Integer median of a list, or null when empty.
     *
     * @param array<int,int|float> $values
     */
    protected function medianInt(array $values): ?int
    {
        if (empty($values)) {
            return null;
        }
        sort($values);
        $mid = intdiv(count($values), 2);
        $median = count($values) % 2 === 0
            ? ($values[$mid - 1] + $values[$mid]) / 2
            : $values[$mid];
        return (int) round($median);
    }

    /**
     * Reconcile planned slots against real ESI extractions.
     *
     * For each still-'planned' row, look for a live extraction on the same
     * structure whose chunk_arrival_time is within the gap window of the
     * plan. If found, mark the plan confirmed, link it, and record signed
     * variance (planned − actual, in hours). Older planned rows for the same
     * structure that are now in the past with no match get superseded so they
     * stop cluttering the planner + conflict checks. First, a confirmed pull
     * still ahead whose extraction was cancelled in game goes back to planned.
     *
     * Safe to run repeatedly (cron). Returns a count summary.
     *
     * @return array{confirmed:int,superseded:int,reopened:int}
     */
    public function reconcile(int $corporationId): array
    {
        $summary = ['confirmed' => 0, 'superseded' => 0, 'reopened' => 0];
        $gap = $this->getMinGapHours();
        $now = Carbon::now();

        // A pull cancelled in game leaves its plan confirmed against a chunk
        // that will never come, so Realign and Ignore refused it and it still
        // counted as the refinery's next pull. Planned again, it matches the
        // pull started in its place or shows as off-plan for them to settle.
        // Only pulls still ahead: a past plan keeps what it was.
        $summary['reopened'] = MoonExtractionPlan::forCorporation($corporationId)
            ->where('status', MoonExtractionPlan::STATUS_CONFIRMED)
            ->where('planned_arrival_time', '>', $now)
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('moon_extractions')
                    ->whereColumn('moon_extractions.id', 'moon_extraction_plans.linked_extraction_id')
                    ->where('moon_extractions.status', '!=', 'cancelled');
            })
            ->update([
                'status' => MoonExtractionPlan::STATUS_PLANNED,
                'linked_extraction_id' => null,
                'variance_hours' => null,
            ]);

        // A missed pull is matched too: one set in game just in time can reach
        // SeAT later than markMissed() waits for, and then it was not missed.
        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->whereIn('status', [MoonExtractionPlan::STATUS_PLANNED, MoonExtractionPlan::STATUS_MISSED])
            ->orderBy('planned_arrival_time')
            ->get();

        $tol = self::MATCH_TOLERANCE_MINUTES;
        $cycleWindow = self::CYCLE_MATCH_WINDOW_HOURS;

        foreach ($plans as $plan) {
            // Confirm ONLY on a tight (±30 min) match to a live extraction —
            // that's genuinely the same pull. A looser window would wrongly
            // "confirm" a plan against a pull that's actually mis-scheduled,
            // hiding the discrepancy the operator needs to see.
            $windowStart = $plan->planned_arrival_time->copy()->subMinutes($tol);
            $windowEnd = $plan->planned_arrival_time->copy()->addMinutes($tol);

            $match = MoonExtraction::where('structure_id', $plan->structure_id)
                ->whereBetween('chunk_arrival_time', [$windowStart, $windowEnd])
                ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
                ->orderByRaw('ABS(TIMESTAMPDIFF(MINUTE, chunk_arrival_time, ?))', [$plan->planned_arrival_time])
                ->first();

            if ($match) {
                $variance = (int) round(
                    $match->chunk_arrival_time->diffInMinutes($plan->planned_arrival_time, false) / 60
                );
                $plan->update([
                    'status' => MoonExtractionPlan::STATUS_CONFIRMED,
                    'linked_extraction_id' => $match->id,
                    'variance_hours' => $variance,
                    // Inherit the real moon_id if we didn't have one.
                    'moon_id' => $plan->moon_id ?? $match->moon_id,
                ]);
                $summary['confirmed']++;
                continue;
            }

            // Somebody set a missed pull late, for about the same time. That
            // is a pull gone ahead off-plan, so it goes back to planned and the
            // schedule mismatch alert and its Realign / Ignore take it from
            // here.
            if ($plan->status === MoonExtractionPlan::STATUS_MISSED && $this->offPlanArrival($plan) !== null) {
                MoonExtractionPlan::where('id', $plan->id)
                    ->where('status', MoonExtractionPlan::STATUS_MISSED)
                    ->update(['status' => MoonExtractionPlan::STATUS_PLANNED]);
                continue;
            }

            // Only supersede a plan that's well in the past AND has no real
            // pull anywhere near its cycle — i.e. genuinely abandoned. A past
            // plan WITH a nearby (but off-tolerance) actual is a scheduling
            // mismatch we deliberately keep active so the planner can flag it.
            // A missed pull stays missed: that is the record of what happened.
            // An archived cancelled pull still counts here, as it always has,
            // so no past plan changes state over it.
            if ($plan->status === MoonExtractionPlan::STATUS_PLANNED
                && $plan->planned_arrival_time->lt($now->copy()->subHours($cycleWindow))) {
                $nearbyActual = $this->coveredWithin(
                    $this->existingActualTimes($plan->structure_id, true),
                    $plan->planned_arrival_time,
                    $cycleWindow * 60
                );
                if (!$nearbyActual) {
                    $plan->update(['status' => MoonExtractionPlan::STATUS_SUPERSEDED]);
                    $summary['superseded']++;
                }
            }
        }

        return $summary;
    }

    /**
     * Mark the planned pulls nobody started in game in time as missed.
     *
     * A pull is missed once its latest start (the shortest extraction before
     * its arrival) is MISSED_AFTER_HOURS gone with no extraction seen on its
     * refinery anywhere in its cycle. One with a real pull near it is either
     * that pull, which reconcile() confirms, or a pull set on another timer,
     * which the schedule mismatch alert is for.
     *
     * Only a pull whose arrival is still ahead is marked. Run every two hours,
     * that catches each one days before it was due; a pull already past its
     * arrival when this first runs is left as it was.
     *
     * Each one is written to the planner history with nobody named. Returns
     * how many were marked.
     */
    public function markMissed(int $corporationId, ?Carbon $now = null): int
    {
        $now = $now ?? Carbon::now();
        $cycleWindow = self::CYCLE_MATCH_WINDOW_HOURS * 60;

        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->where('status', MoonExtractionPlan::STATUS_PLANNED)
            ->where('planned_arrival_time', '>', $now)
            ->where('planned_arrival_time', '<=', $now->copy()->addDays(self::MIN_EXTRACTION_DAYS)->subHours(self::MISSED_AFTER_HOURS))
            ->orderBy('planned_arrival_time')
            ->get();

        $marked = 0;

        foreach ($plans as $plan) {
            if ($this->coveredWithin($this->existingActualTimes((int) $plan->structure_id), $plan->planned_arrival_time, $cycleWindow)) {
                continue;
            }

            // Guarded on the status, so a page load and the scheduled run at
            // the same moment record it once.
            $changed = MoonExtractionPlan::where('id', $plan->id)
                ->where('status', MoonExtractionPlan::STATUS_PLANNED)
                ->update(['status' => MoonExtractionPlan::STATUS_MISSED]);

            if ($changed === 0) {
                continue;
            }

            [, $latestStart] = self::startWindow($plan->planned_arrival_time);
            $names = $this->refineries->names((int) $plan->structure_id);

            \MiningManager\Models\MoonExtractionPlanAudit::record([
                'corporation_id' => $corporationId,
                'plan_id' => $plan->id,
                'structure_id' => $plan->structure_id,
                'moon_id' => $plan->moon_id,
                'action' => \MiningManager\Models\MoonExtractionPlanAudit::ACTION_MISSED,
                'old_arrival' => $plan->planned_arrival_time,
                'detail' => ($names['moon_name'] ?? 'Unknown Moon') . ' (' . $names['structure_name'] . '), not started in game by '
                    . $latestStart->format('Y-m-d H:i') . ' EVE',
            ]);

            $marked++;
        }

        if ($marked > 0) {
            Log::info("Mining Manager: marked {$marked} planned pull(s) missed", ['corporation_id' => $corporationId]);
        }

        return $marked;
    }

    /**
     * The next pull on a refinery that can still happen: running in game, or
     * far enough ahead to start one in time. What every reminder and the
     * arrival message call its next pull, so none of them points at a time
     * nobody can make any more.
     */
    public function nextPlan(int $structureId, ?Carbon $now = null): ?MoonExtractionPlan
    {
        return MoonExtractionPlan::where('structure_id', $structureId)
            ->stillPossible($now ?? Carbon::now())
            ->orderBy('planned_arrival_time')
            ->first();
    }

    /**
     * The real arrival a plan is out of step with, if there is one.
     *
     * The nearest real pull for the refinery is further away than the match
     * tolerance but still inside the same cycle. Null when the plan matches its
     * pull, or no real pull is near it. The alert and the actions that settle a
     * mismatch both ask this, so they cannot disagree about what counts.
     */
    public function offPlanArrival(MoonExtractionPlan $plan): ?Carbon
    {
        $nearest = null;
        $nearestOffset = null;

        foreach ($this->existingActualTimes((int) $plan->structure_id) as $time) {
            $offset = abs($plan->planned_arrival_time->diffInMinutes($time));
            if ($nearestOffset === null || $offset < $nearestOffset) {
                $nearestOffset = $offset;
                $nearest = $time;
            }
        }

        if ($nearest === null
            || $nearestOffset <= self::MATCH_TOLERANCE_MINUTES
            || $nearestOffset > self::CYCLE_MATCH_WINDOW_HOURS * 60) {
            return null;
        }

        return $nearest->copy();
    }

    /**
     * Find plans whose refinery has a real in-game extraction in the same
     * cycle but at a materially different time (> MATCH_TOLERANCE_MINUTES),
     * and fire a one-shot `schedule_mismatch` notification for each.
     *
     * This is the "wrong scheduled moon" alert: someone fired the drill on a
     * different timer than the plan called for (or the plan went stale).
     * Latched on the plan's `mismatch_notified_at` so a standing mismatch
     * pings once — clearing that column re-arms it. Not latched while every
     * channel refuses it or the webhooks bound to it are switched off, so a
     * later run sends it.
     *
     * Safe to run repeatedly (called from the extraction-update cron, after
     * ESI data refreshes). Returns the number of notifications fired.
     */
    public function detectAndNotifyMismatches(int $corporationId): int
    {
        $fired = 0;
        $delivery = app(\MiningManager\Services\Notification\AlertDelivery::class);

        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->active()
            ->whereNull('mismatch_notified_at')
            ->get();

        if ($plans->isEmpty()) {
            return 0;
        }
        MoonExtractionPlan::loadDisplayNames($plans);

        foreach ($plans as $plan) {
            $nearest = $this->offPlanArrival($plan);

            if ($nearest === null) {
                continue;
            }

            $nearestOffset = abs($plan->planned_arrival_time->diffInMinutes($nearest));

            $type = \MiningManager\Services\Notification\NotificationService::TYPE_SCHEDULE_MISMATCH;
            $key = \MiningManager\Services\Notification\AlertDelivery::key($type, $plan->id);
            if ($wait = $delivery->wait($type, $key)) {
                Log::info("Mining Manager: schedule_mismatch for plan {$plan->id} waits ({$wait})");
                continue;
            }

            try {
                $baseUrl = rtrim(config('app.url', ''), '/');
                $result = app(\MiningManager\Services\Notification\NotificationService::class)->sendScheduleMismatch([
                    'moon_name' => $plan->moon_name ?? "Moon {$plan->moon_id}",
                    'structure_name' => $plan->structure_name ?? "Structure {$plan->structure_id}",
                    'planned_arrival_time' => $plan->planned_arrival_time->format('Y-m-d H:i') . ' EVE',
                    'actual_arrival_time' => $nearest->format('Y-m-d H:i') . ' EVE',
                    'offset_hours' => round($nearestOffset / 60, 1),
                    'planner_url' => $baseUrl . '/mining-manager/moon/planner',
                ]);

                $outcome = $delivery->outcome($result);
                $delivery->record($key, $outcome);

                if ($outcome === \MiningManager\Services\Notification\AlertDelivery::REFUSED) {
                    Log::warning("Mining Manager: every channel refused schedule_mismatch for plan {$plan->id}; trying again on a later run");
                    continue;
                }

                // Write through the query builder, not the model. This plan has
                // been through loadDisplayNames(), which puts moon_name and
                // structure_name into its attribute bag, and neither is a real
                // column. $plan->update() saves every dirty attribute, not just
                // the one handed to it, so it would try to persist those too and
                // the whole notification would fail on an unknown column.
                MoonExtractionPlan::where('id', $plan->id)
                    ->update(['mismatch_notified_at' => Carbon::now()]);
                $fired++;

                Log::info("Mining Manager: fired schedule_mismatch for plan {$plan->id}", [
                    'structure_id' => $plan->structure_id,
                    'offset_minutes' => (int) $nearestOffset,
                ]);
            } catch (\Throwable $e) {
                $delivery->record($key, \MiningManager\Services\Notification\AlertDelivery::REFUSED);
                Log::error("Mining Manager: failed to fire schedule_mismatch for plan {$plan->id}: " . $e->getMessage());
            }
        }

        return $fired;
    }

    /**
     * Number of still-upcoming planned pulls for a refinery across the whole
     * horizon (not just one month). Powers the sidebar "planned N×" / "not
     * planned" indicator so operators can spot a skipped moon when planning a
     * year out. A pull too close to start any more is not one of them.
     */
    public function futurePlanCount(int $structureId): int
    {
        return MoonExtractionPlan::where('structure_id', $structureId)
            ->stillPossible(Carbon::now())
            ->count();
    }

    /**
     * Highest moon-ore rarity tier (R4..R64) in a refinery's most recent known
     * composition, or null when none is available. Reads the latest extraction
     * (live, else archived) — ore_composition stores a type_id per ore entry,
     * which MoonOreHelper::getRarity maps to a tier.
     */
    public function highestRarityForStructure(int $structureId): ?string
    {
        $composition = MoonExtraction::where('structure_id', $structureId)
            ->whereNotNull('ore_composition')
            ->orderByDesc('chunk_arrival_time')
            ->value('ore_composition');

        if (!is_array($composition) || empty($composition)) {
            $composition = MoonExtractionHistory::where('structure_id', $structureId)
                ->whereNotNull('ore_composition')
                ->orderByDesc('chunk_arrival_time')
                ->value('ore_composition');
        }

        return \MiningManager\Services\Moon\MoonOreHelper::highestRarity(
            is_array($composition) ? $composition : null
        );
    }
}
