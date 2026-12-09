<?php

namespace MiningManager\Services\Moon;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionHistory;
use MiningManager\Models\MoonExtractionPlan;
use MiningManager\Services\Configuration\SettingsManagerService;

/**
 * What the pulls on the planner, or the pulls a blueprint would make, are
 * worth: per pull, per day, per week and per timezone, with the ore and the
 * refined materials they come to.
 *
 * A pull nobody has started is assumed to begin as soon as its drill is free:
 * when the refinery's previous chunk arrives, or now if that has already
 * happened. An extraction lasts 6 to 56 days in game, so a longer gap is
 * valued at 56 days and the drill counted idle for the rest, and a shorter
 * one at 6.
 */
class ValueProjection
{
    protected PullValues $values;
    protected RefineryService $refineries;
    protected SettingsManagerService $settings;

    public function __construct(PullValues $values, RefineryService $refineries, SettingsManagerService $settings)
    {
        $this->values = $values;
        $this->refineries = $refineries;
        $this->settings = $settings;
    }

    /**
     * Every pull on the planner between $from and $to: what is planned, what
     * is running in game, and what has already arrived. A plan a real pull
     * covers is that pull, as on the calendar. Missed pulls will never
     * arrive and are left out.
     */
    public function forPlanner(int $corporationId, Carbon $from, Carbon $to, ?Carbon $now = null): array
    {
        $now = $now ?? Carbon::now();
        // Far enough back to find the pull before the first one shown.
        $lookback = $from->copy()->subDays(MoonPlannerService::MAX_EXTRACTION_DAYS + 7);
        $cycleWindow = MoonPlannerService::CYCLE_MATCH_WINDOW_HOURS * 3600;

        $actuals = $this->actuals($corporationId, $lookback, $to);

        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->active()
            ->whereBetween('planned_arrival_time', [$lookback, $to])
            ->orderBy('planned_arrival_time')
            ->get();
        MoonExtractionPlan::loadDisplayNames($plans);

        $byStructure = [];
        foreach ($actuals as $actual) {
            $byStructure[(int) $actual->structure_id][] = $actual->chunk_arrival_time->getTimestamp();
        }

        $open = [];
        foreach ($plans as $plan) {
            $sid = (int) $plan->structure_id;
            $at = $plan->planned_arrival_time->getTimestamp();
            $covered = false;
            foreach ($byStructure[$sid] ?? [] as $real) {
                if (abs($real - $at) <= $cycleWindow) {
                    $covered = true;
                    break;
                }
            }
            if (!$covered) {
                $open[] = $plan;
                $byStructure[$sid][] = $at;
            }
        }

        $this->values->prime(
            array_merge($actuals->pluck('structure_id')->all(), array_map(fn ($p) => $p->structure_id, $open)),
            array_merge($actuals->pluck('moon_id')->all(), array_map(fn ($p) => $p->moon_id, $open))
        );

        $pulls = [];

        foreach ($actuals as $actual) {
            if ($actual->chunk_arrival_time->lt($from) || $actual->chunk_arrival_time->gt($to)) {
                continue;
            }

            $valued = $this->values->real($actual);
            $days = $actual->extraction_start_time
                ? ($actual->chunk_arrival_time->getTimestamp() - $actual->extraction_start_time->getTimestamp()) / 86400
                : null;

            $pulls[] = $this->pull($actual->chunk_arrival_time, (int) $actual->structure_id,
                $actual->structure_name ?? ('Structure ' . $actual->structure_id),
                $actual->moon_name ?? null,
                $actual->chunk_arrival_time->gt($now) ? 'running' : 'arrived',
                $days, $valued);
        }

        foreach ($open as $plan) {
            $arrival = $plan->planned_arrival_time;
            // A plan whose time has come and gone without a pull never
            // happened.
            if ($arrival->lte($now) || $arrival->lt($from) || $arrival->gt($to)) {
                continue;
            }

            $sid = (int) $plan->structure_id;
            [$days, $capped, $short] = $this->length($arrival, $this->previous($byStructure[$sid] ?? [], $arrival), $now);
            $valued = $this->values->planned($sid, $plan->moon_id ? (int) $plan->moon_id : null, $days);

            $pulls[] = $this->pull($arrival, $sid,
                $plan->structure_name ?? ('Structure ' . $sid),
                $plan->moon_name ?? null,
                'planned', $days, $valued, ['capped' => $capped, 'short' => $short]);
        }

        usort($pulls, fn ($a, $b) => $a['at'] <=> $b['at']);

        return $this->summarise($pulls);
    }

    /**
     * What a blueprint pattern would put on the calendar from $start for
     * $cycles cycles, worth what, without saving anything. The pattern may be
     * one being edited and not saved yet.
     *
     * The blueprint is taken as the plan: each refinery's first pull follows
     * its last real chunk, or its last pull planned before the blueprint
     * starts, and every later one follows the pull before it in the pattern.
     *
     * @param array<int, array{structure_id: int, week_number: int, day_of_week: int, time_of_day: string}> $slots
     */
    public function forBlueprint(int $corporationId, int $weeks, array $slots, Carbon $start, int $cycles, ?Carbon $now = null): array
    {
        $now = $now ?? Carbon::now();
        $weeks = max(1, $weeks);
        $cycles = max(1, $cycles);
        $anchor = $start->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();

        $refineries = $this->refineries->refineriesForCorporation($corporationId)->keyBy(fn ($r) => (int) $r->structure_id);
        $structureIds = array_values(array_unique(array_map(fn ($s) => (int) $s['structure_id'], $slots)));

        $names = $structureIds
            ? DB::table('universe_structures')->whereIn('structure_id', $structureIds)->pluck('name', 'structure_id')
            : collect();
        $moonIds = [];
        foreach ($structureIds as $sid) {
            if (isset($refineries[$sid]) && $refineries[$sid]->moon_id) {
                $moonIds[$sid] = (int) $refineries[$sid]->moon_id;
            }
        }
        $moonNames = $moonIds ? DB::table('moons')->whereIn('moon_id', array_values($moonIds))->pluck('name', 'moon_id') : collect();

        // What already happened or is already set: real chunks at any time
        // before a pull, and pulls planned before the blueprint begins.
        $known = [];
        if ($structureIds) {
            $end = $anchor->copy()->addWeeks($cycles * $weeks);
            foreach ($this->actuals($corporationId, $anchor->copy()->subDays(120), $end, $structureIds) as $actual) {
                $known[(int) $actual->structure_id][] = $actual->chunk_arrival_time->getTimestamp();
            }
            $before = MoonExtractionPlan::forCorporation($corporationId)
                ->active()
                ->whereIn('structure_id', $structureIds)
                ->whereBetween('planned_arrival_time', [$anchor->copy()->subDays(120), $anchor])
                ->get(['structure_id', 'planned_arrival_time']);
            foreach ($before as $plan) {
                $known[(int) $plan->structure_id][] = $plan->planned_arrival_time->getTimestamp();
            }
        }

        $this->values->prime($structureIds, array_values($moonIds));

        $placed = [];
        $skipped = [];
        for ($cycle = 0; $cycle < $cycles; $cycle++) {
            foreach ($slots as $slot) {
                $sid = (int) $slot['structure_id'];
                [$hour, $minute] = array_map('intval', explode(':', substr((string) $slot['time_of_day'], 0, 5)) + [0, 0]);
                $arrival = $anchor->copy()
                    ->addWeeks($cycle * $weeks + max(1, (int) $slot['week_number']) - 1)
                    ->addDays(max(1, min(7, (int) $slot['day_of_week'])) - 1)
                    ->setTime($hour, $minute);

                $reason = null;
                if (!isset($refineries[$sid])) {
                    $reason = 'that refinery is gone or has no moon drill';
                } elseif ($arrival->lt($start)) {
                    $reason = 'before the start date';
                } elseif ($arrival->lte($now)) {
                    $reason = 'in the past';
                }

                if ($reason) {
                    $skipped[] = [
                        'cycle' => $cycle + 1,
                        'structure_name' => $names[$sid] ?? ('Structure ' . $sid),
                        'arrival' => $arrival->format('D d M Y H:i'),
                        'reason' => $reason,
                    ];
                    continue;
                }

                $placed[] = ['sid' => $sid, 'arrival' => $arrival, 'cycle' => $cycle + 1];
            }
        }

        usort($placed, fn ($a, $b) => $a['arrival'] <=> $b['arrival']);

        $pulls = [];
        foreach ($placed as $row) {
            $sid = $row['sid'];
            [$days, $capped, $short] = $this->length($row['arrival'], $this->previous($known[$sid] ?? [], $row['arrival']), $now);
            $valued = $this->values->planned($sid, $moonIds[$sid] ?? null, $days);
            $known[$sid][] = $row['arrival']->getTimestamp();

            $pulls[] = $this->pull($row['arrival'], $sid,
                $names[$sid] ?? ('Structure ' . $sid),
                isset($moonIds[$sid]) ? ($moonNames[$moonIds[$sid]] ?? null) : null,
                'planned', $days, $valued, ['capped' => $capped, 'short' => $short, 'cycle' => $row['cycle']]);
        }

        $result = $this->summarise($pulls);
        $result['skipped'] = $skipped;
        $result['cycles'] = $this->byCycle($pulls, $cycles);
        $result['weekdays'] = $this->byWeekday($pulls, $cycles);

        return $result;
    }

    /**
     * Totals per column, per week (Monday to Sunday, EVE) and per day, the
     * pulls themselves, and the ore and materials they come to.
     *
     * @param array<int, array> $pulls from pull()
     */
    public function summarise(array $pulls): array
    {
        $zones = TimezoneWindows::fromSettings($this->settings);
        $columns = $zones->columns();
        // valued counts the pulls with a figure, so a bucket holding only
        // pulls nobody could value reads as not valued rather than as 0 ISK.
        $blank = fn () => ['value' => 0.0, 'volume' => 0, 'count' => 0, 'valued' => 0, 'zones' => array_fill_keys(array_column($columns, 'key'), ['value' => 0.0, 'volume' => 0, 'count' => 0, 'valued' => 0])];

        $totals = $blank();
        $weeks = [];
        $days = [];
        $unvalued = [];

        foreach ($pulls as $i => &$pull) {
            $pull['zone'] = $zones->column($pull['at']);
            $weekKey = $pull['at']->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
            $dayKey = $pull['at']->format('Y-m-d');
            $valued = $pull['source'] !== PullValues::SOURCE_NONE ? 1 : 0;

            $weeks[$weekKey] ??= ['start' => $weekKey, 'label' => 'Week of ' . $pull['at']->copy()->startOfWeek(Carbon::MONDAY)->format('D d M')] + $blank();
            $days[$dayKey] ??= ['date' => $dayKey, 'label' => $pull['at']->format('D d M Y'), 'pulls' => []] + $blank();

            foreach ([&$totals, &$weeks[$weekKey], &$days[$dayKey]] as &$bucket) {
                $bucket['value'] += $pull['value'];
                $bucket['volume'] += $pull['volume'];
                $bucket['count']++;
                $bucket['valued'] += $valued;
                $bucket['zones'][$pull['zone']]['value'] += $pull['value'];
                $bucket['zones'][$pull['zone']]['volume'] += $pull['volume'];
                $bucket['zones'][$pull['zone']]['count']++;
                $bucket['zones'][$pull['zone']]['valued'] += $valued;
            }
            unset($bucket);

            $days[$dayKey]['pulls'][] = $i;

            if ($pull['source'] === PullValues::SOURCE_NONE) {
                $unvalued[] = $pull['structure_name'];
            }
        }
        unset($pull);

        return [
            'split' => $zones->enabled(),
            'columns' => $columns,
            'totals' => $totals,
            'weeks' => array_values($weeks),
            'days' => array_values($days),
            'pulls' => array_map(fn ($pull) => $this->present($pull), $pulls),
            'resources' => $this->resources($pulls),
            'unvalued' => array_values(array_unique($unvalued)),
            'yield_rigs' => $this->rigNote($pulls),
        ];
    }

    /**
     * Real chunks for the corporation, live and archived, never cancelled.
     * The same chunk can sit in both tables for a while, and the live row
     * wins.
     *
     * @param int[]|null $structureIds
     * @return \Illuminate\Support\Collection<int, MoonExtraction|MoonExtractionHistory>
     */
    protected function actuals(int $corporationId, Carbon $from, Carbon $to, ?array $structureIds = null)
    {
        $live = MoonExtraction::where('corporation_id', $corporationId)
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('chunk_arrival_time')
            ->whereBetween('chunk_arrival_time', [$from, $to])
            ->when($structureIds !== null, fn ($q) => $q->whereIn('structure_id', $structureIds))
            ->get();
        MoonExtraction::loadDisplayNames($live);

        $seen = [];
        foreach ($live as $row) {
            $seen[$row->structure_id . '@' . $row->chunk_arrival_time->format('Y-m-d H:i')] = true;
        }

        $archived = MoonExtractionHistory::where('corporation_id', $corporationId)
            ->whereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('chunk_arrival_time')
            ->whereBetween('chunk_arrival_time', [$from, $to])
            ->when($structureIds !== null, fn ($q) => $q->whereIn('structure_id', $structureIds))
            ->get()
            ->reject(fn ($row) => isset($seen[$row->structure_id . '@' . $row->chunk_arrival_time->format('Y-m-d H:i')]))
            ->values();
        MoonExtraction::loadDisplayNames($archived);

        return $live->concat($archived)->sortBy(fn ($row) => $row->chunk_arrival_time->getTimestamp())->values();
    }

    /**
     * The latest of $times more than half an hour before $arrival. Anything
     * closer is the same pull, as the planner counts duplicates.
     *
     * @param int[] $times
     */
    protected function previous(array $times, Carbon $arrival): ?int
    {
        $limit = $arrival->getTimestamp() - MoonRotationService::DUPLICATE_TOLERANCE_MINUTES * 60;
        $best = null;
        foreach ($times as $time) {
            if ($time < $limit && ($best === null || $time > $best)) {
                $best = $time;
            }
        }

        return $best;
    }

    /**
     * How long an extraction arriving at $arrival can run: from the moment
     * its drill is free, within the game's 6 to 56 days.
     *
     * @return array{0: float, 1: bool, 2: bool} days, held to 56 days, raised to 6 days
     */
    protected function length(Carbon $arrival, ?int $previous, Carbon $now): array
    {
        $start = max($previous ?? $now->getTimestamp(), $now->getTimestamp());
        $days = ($arrival->getTimestamp() - $start) / 86400;

        if ($days > MoonPlannerService::MAX_EXTRACTION_DAYS) {
            return [(float) MoonPlannerService::MAX_EXTRACTION_DAYS, true, false];
        }
        if ($days < MoonPlannerService::MIN_EXTRACTION_DAYS) {
            return [(float) MoonPlannerService::MIN_EXTRACTION_DAYS, false, true];
        }

        return [$days, false, false];
    }

    protected function pull(Carbon $at, int $structureId, string $structureName, ?string $moonName, string $kind, ?float $days, array $valued, array $extra = []): array
    {
        return [
            'at' => $at->copy()->setTimezone('UTC'),
            'structure_id' => $structureId,
            'structure_name' => $structureName,
            'moon_name' => $moonName,
            'kind' => $kind,
            'days' => $days,
            'volume' => (int) $valued['volume'],
            'value' => (float) $valued['value'],
            'source' => $valued['source'],
            'ores' => $valued['ores'],
            'capped' => $extra['capped'] ?? false,
            'short' => $extra['short'] ?? false,
            'cycle' => $extra['cycle'] ?? null,
        ];
    }

    /**
     * A pull as the page reads it.
     */
    protected function present(array $pull): array
    {
        return [
            'arrival' => $pull['at']->format('D d M Y H:i'),
            'iso' => $pull['at']->toIso8601String(),
            'date' => $pull['at']->format('Y-m-d'),
            'zone' => $pull['zone'],
            'structure_id' => $pull['structure_id'],
            'structure_name' => $pull['structure_name'],
            'moon_name' => $pull['moon_name'],
            'kind' => $pull['kind'],
            'days' => $pull['days'] !== null ? round($pull['days'], 1) : null,
            'capped' => $pull['capped'],
            'short' => $pull['short'],
            'volume' => $pull['volume'],
            'value' => round($pull['value']),
            'source' => $pull['source'],
            'cycle' => $pull['cycle'],
        ];
    }

    /**
     * The ore the pulls hold and what it refines into, richest first.
     *
     * @param array<int, array> $pulls
     * @return array{ores: array, materials: array}
     */
    protected function resources(array $pulls): array
    {
        $ores = [];
        foreach ($pulls as $pull) {
            foreach ($pull['ores'] as $line) {
                $typeId = (int) $line['type_id'];
                $ores[$typeId] ??= ['type_id' => $typeId, 'name' => $line['ore_name'], 'quantity' => 0.0, 'volume' => 0.0, 'value' => 0.0];
                $ores[$typeId]['quantity'] += $line['quantity'];
                $ores[$typeId]['volume'] += $line['volume'];
                $ores[$typeId]['value'] += $line['refined_value'];
            }
        }

        $materials = array_values($this->values->materials(array_values($ores)));

        $round = fn (array $rows) => array_values(array_map(fn ($row) => array_merge($row, [
            'quantity' => (int) floor($row['quantity']),
            'value' => round($row['value']),
        ] + (isset($row['volume']) ? ['volume' => (int) round($row['volume'])] : [])), $rows));

        usort($ores, fn ($a, $b) => $b['value'] <=> $a['value']);
        usort($materials, fn ($a, $b) => $b['value'] <=> $a['value']);

        return ['ores' => $round($ores), 'materials' => $round($materials)];
    }

    /**
     * Which refineries' pulls a fitted yield rig was counted for, so the page
     * can say where a bigger figure comes from.
     */
    protected function rigNote(array $pulls): array
    {
        $rigged = [];
        foreach ($pulls as $pull) {
            if ($pull['source'] === PullValues::SOURCE_SCAN && $this->values->yieldBonus($pull['structure_id']) > 0) {
                $rigged[$pull['structure_name']] = $this->values->yieldBonus($pull['structure_id']);
            }
        }
        ksort($rigged);

        return $rigged;
    }

    /**
     * Value, m³ and resources per cycle of a blueprint.
     */
    protected function byCycle(array $pulls, int $cycles): array
    {
        $zones = TimezoneWindows::fromSettings($this->settings);
        $rows = [];
        for ($c = 1; $c <= $cycles; $c++) {
            $inCycle = array_values(array_filter($pulls, fn ($p) => $p['cycle'] === $c));
            $zoneTotals = array_fill_keys(array_column($zones->columns(), 'key'), ['value' => 0.0, 'volume' => 0, 'count' => 0, 'valued' => 0]);
            foreach ($inCycle as $pull) {
                $key = $zones->column($pull['at']);
                $zoneTotals[$key]['value'] += $pull['value'];
                $zoneTotals[$key]['volume'] += $pull['volume'];
                $zoneTotals[$key]['count']++;
                $zoneTotals[$key]['valued'] += $pull['source'] !== PullValues::SOURCE_NONE ? 1 : 0;
            }
            $rows[] = [
                'cycle' => $c,
                'value' => round(array_sum(array_column($inCycle, 'value'))),
                'volume' => array_sum(array_column($inCycle, 'volume')),
                'count' => count($inCycle),
                'valued' => count(array_filter($inCycle, fn ($p) => $p['source'] !== PullValues::SOURCE_NONE)),
                'zones' => $zoneTotals,
                'resources' => $this->resources($inCycle),
            ];
        }

        return $rows;
    }

    /**
     * Value per weekday and timezone in the last cycle, once the first
     * cycle's catching up is out of the way.
     */
    protected function byWeekday(array $pulls, int $cycles): array
    {
        $zones = TimezoneWindows::fromSettings($this->settings);
        $keys = array_column($zones->columns(), 'key');
        $days = [];
        foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $i => $label) {
            $days[$i + 1] = ['day' => $i + 1, 'label' => $label, 'value' => 0.0, 'volume' => 0, 'count' => 0, 'valued' => 0, 'zones' => array_fill_keys($keys, ['value' => 0.0, 'volume' => 0, 'count' => 0, 'valued' => 0])];
        }

        foreach ($pulls as $pull) {
            if ($pull['cycle'] !== $cycles) {
                continue;
            }
            $day = (int) $pull['at']->dayOfWeekIso;
            $key = $zones->column($pull['at']);
            $valued = $pull['source'] !== PullValues::SOURCE_NONE ? 1 : 0;
            $days[$day]['value'] += $pull['value'];
            $days[$day]['volume'] += $pull['volume'];
            $days[$day]['count']++;
            $days[$day]['valued'] += $valued;
            $days[$day]['zones'][$key]['value'] += $pull['value'];
            $days[$day]['zones'][$key]['volume'] += $pull['volume'];
            $days[$day]['zones'][$key]['count']++;
            $days[$day]['zones'][$key]['valued'] += $valued;
        }

        return ['cycle' => $cycles, 'days' => array_values($days)];
    }
}
