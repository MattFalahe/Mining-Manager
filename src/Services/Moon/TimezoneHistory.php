<?php

namespace MiningManager\Services\Moon;

use Carbon\Carbon;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionHistory;
use MiningManager\Models\MoonExtractionPlan;
use MiningManager\Models\MoonRotation;
use MiningManager\Models\MoonRotationSlot;
use MiningManager\Services\Configuration\SettingsManagerService;

/**
 * What the corporation's real chunks were worth per timezone, and how much
 * of each was mined, by month, by week or by blueprint cycle.
 *
 * Only refineries with at least two arrivals count, so every refinery shown
 * has a real time between its moons. That time is what a refinery actually
 * earned over: the extraction itself plus however long the drill sat idle
 * between a chunk arriving and the next one being started.
 *
 * Mined is counted the way the extraction pages count a chunk's completion:
 * each chunk at most 100%, so one mined past its estimate never hides one
 * left half full. A chunk with no value on record, from before chunks were
 * valued, still counts as an arrival and for the time between moons, but
 * adds nothing to the ISK figures.
 */
class TimezoneHistory
{
    public const GROUP_MONTH = 'month';
    public const GROUP_WEEK = 'week';
    public const GROUP_CYCLE = 'cycle';

    protected SettingsManagerService $settings;

    public function __construct(SettingsManagerService $settings)
    {
        $this->settings = $settings;
    }

    /**
     * @param string $groupBy month, week or cycle
     * @param int|null $rotationId the blueprint whose cycles to group by
     */
    public function build(int $corporationId, string $groupBy, Carbon $from, Carbon $to, ?int $rotationId = null, ?Carbon $now = null): array
    {
        $now = $now ?? Carbon::now();
        $zones = TimezoneWindows::fromSettings($this->settings);
        $columns = $zones->columns();
        $keys = array_column($columns, 'key');

        $chunks = $this->chunks($corporationId, $now);

        // Every arrival a refinery has had, for the time between its moons.
        $arrivals = [];
        foreach ($chunks as $chunk) {
            $arrivals[$chunk['structure_id']][] = $chunk;
        }

        $cycleOf = $groupBy === self::GROUP_CYCLE && $rotationId
            ? $this->cycles($corporationId, $rotationId)
            : [];

        // valued counts the chunks with a value on record, so a period or
        // timezone holding only older chunks reads as not valued, not 0 ISK.
        $blankZones = fn () => array_fill_keys($keys, ['count' => 0, 'valued' => 0, 'value' => 0.0, 'mined' => 0.0, 'taken' => 0.0]);
        $periods = [];
        $totals = ['count' => 0, 'valued' => 0, 'value' => 0.0, 'mined' => 0.0, 'taken' => 0.0, 'zones' => $blankZones()];
        $unvalued = 0;
        $refineries = [];
        $waiting = [];
        $notInBlueprint = 0;

        foreach ($arrivals as $structureId => $list) {
            if (count($list) < 2) {
                $waiting[] = $list[0]['structure_name'];
                continue;
            }

            foreach ($list as $i => $chunk) {
                $at = $chunk['arrival'];
                if ($groupBy !== self::GROUP_CYCLE && ($at->lt($from) || $at->gt($to))) {
                    continue;
                }

                if ($groupBy === self::GROUP_CYCLE) {
                    $cycle = $this->cycleFor($cycleOf, $structureId, $at);
                    if ($cycle === null) {
                        $notInBlueprint++;
                        continue;
                    }
                    $periodKey = $cycle;
                    $periodLabel = 'Cycle from ' . Carbon::parse($cycle)->format('D d M Y');
                } elseif ($groupBy === self::GROUP_WEEK) {
                    $monday = $at->copy()->startOfWeek(Carbon::MONDAY);
                    $periodKey = $monday->format('Y-m-d');
                    $periodLabel = 'Week of ' . $monday->format('D d M Y');
                } else {
                    $periodKey = $at->format('Y-m');
                    $periodLabel = $at->format('F Y');
                }

                $zone = $zones->column($at);
                $previous = $list[$i - 1] ?? null;
                $interval = $previous ? ($at->getTimestamp() - $previous['arrival']->getTimestamp()) / 86400 : null;
                $idle = $previous && $chunk['start']
                    ? max(0, $chunk['start']->getTimestamp() - $previous['arrival']->getTimestamp()) / 86400
                    : null;

                $periods[$periodKey] ??= ['key' => $periodKey, 'label' => $periodLabel, 'count' => 0, 'valued' => 0, 'value' => 0.0, 'mined' => 0.0, 'taken' => 0.0, 'zones' => $blankZones()];
                foreach ([&$periods[$periodKey], &$totals] as &$bucket) {
                    $bucket['count']++;
                    $bucket['valued'] += $chunk['valued'] ? 1 : 0;
                    $bucket['value'] += $chunk['value'];
                    $bucket['mined'] += $chunk['mined'];
                    $bucket['taken'] += $chunk['taken'];
                    $bucket['zones'][$zone]['count']++;
                    $bucket['zones'][$zone]['valued'] += $chunk['valued'] ? 1 : 0;
                    $bucket['zones'][$zone]['value'] += $chunk['value'];
                    $bucket['zones'][$zone]['mined'] += $chunk['mined'];
                    $bucket['zones'][$zone]['taken'] += $chunk['taken'];
                }
                unset($bucket);
                if (!$chunk['valued']) {
                    $unvalued++;
                }

                $refineries[$structureId] ??= [
                    'structure_name' => $chunk['structure_name'],
                    'moon_name' => $chunk['moon_name'],
                    'count' => 0, 'valued' => 0, 'value' => 0.0, 'mined' => 0.0, 'taken' => 0.0,
                    'interval_days' => 0.0, 'idle_days' => 0.0, 'measured' => 0,
                    'valued_days' => 0.0, 'measured_value' => 0.0,
                    'zones' => array_fill_keys($keys, 0),
                ];
                $row = &$refineries[$structureId];
                $row['count']++;
                $row['valued'] += $chunk['valued'] ? 1 : 0;
                $row['value'] += $chunk['value'];
                $row['mined'] += $chunk['mined'];
                $row['taken'] += $chunk['taken'];
                $row['zones'][$zone]++;
                if ($interval !== null) {
                    $row['measured']++;
                    $row['interval_days'] += $interval;
                    $row['idle_days'] += $idle ?? 0.0;
                    if ($chunk['valued']) {
                        $row['valued_days'] += $interval;
                        $row['measured_value'] += $chunk['value'];
                    }
                }
                unset($row);
            }
        }

        ksort($periods);

        $refineryRows = array_map(function ($row) {
            $measured = max(1, $row['measured']);

            return [
                'structure_name' => $row['structure_name'],
                'moon_name' => $row['moon_name'],
                'count' => $row['count'],
                'valued' => $row['valued'],
                'value' => round($row['value']),
                'mined' => round($row['mined']),
                'mined_pct' => $row['value'] > 0 ? round($row['taken'] / $row['value'] * 100, 1) : null,
                'avg_interval_days' => $row['measured'] ? round($row['interval_days'] / $measured, 1) : null,
                'avg_idle_days' => $row['measured'] ? round($row['idle_days'] / $measured, 1) : null,
                // Value over the real days between arrivals, idle days and all.
                'isk_per_day' => $row['valued_days'] > 0 ? round($row['measured_value'] / $row['valued_days']) : null,
                'zones' => $row['zones'],
            ];
        }, array_values($refineries));
        usort($refineryRows, fn ($a, $b) => ($b['isk_per_day'] ?? -1) <=> ($a['isk_per_day'] ?? -1));

        $pct = fn ($bucket) => $bucket['value'] > 0 ? round($bucket['taken'] / $bucket['value'] * 100, 1) : null;
        foreach ($periods as &$period) {
            $period['mined_pct'] = $pct($period);
            foreach ($period['zones'] as &$zoneRow) {
                $zoneRow['mined_pct'] = $pct($zoneRow);
            }
            unset($zoneRow);
        }
        unset($period);
        $totals['mined_pct'] = $pct($totals);
        foreach ($totals['zones'] as &$zoneRow) {
            $zoneRow['mined_pct'] = $pct($zoneRow);
        }
        unset($zoneRow);

        sort($waiting);

        return [
            'split' => $zones->enabled(),
            'columns' => $columns,
            'group_by' => $groupBy,
            'periods' => array_values($periods),
            'totals' => $totals,
            'refineries' => $refineryRows,
            'waiting' => array_values(array_unique($waiting)),
            'not_in_blueprint' => $notInBlueprint,
            'unvalued' => $unvalued,
        ];
    }

    /**
     * The corporation's blueprints, for the cycle picker.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function blueprints(int $corporationId): array
    {
        return MoonRotation::forCorporation($corporationId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->name])
            ->all();
    }

    /**
     * Every real chunk that has arrived, oldest first, with what it was worth
     * and what was mined of it. Live rows win over archived copies of the
     * same chunk; cancelled extractions never had a chunk.
     *
     * @return array<int, array>
     */
    protected function chunks(int $corporationId, Carbon $now): array
    {
        $live = MoonExtraction::where('corporation_id', $corporationId)
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('chunk_arrival_time')
            ->where('chunk_arrival_time', '<=', $now)
            ->get();
        MoonExtraction::loadDisplayNames($live);

        $seen = [];
        $chunks = [];
        foreach ($live as $row) {
            $seen[$row->structure_id . '@' . $row->chunk_arrival_time->format('Y-m-d H:i')] = true;
            $mined = ChunkMining::mined($row);
            $chunks[] = $this->chunk($row, (float) $row->display_estimated_value, (float) $mined['total_value']);
        }

        $archived = MoonExtractionHistory::where('corporation_id', $corporationId)
            ->whereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('chunk_arrival_time')
            ->where('chunk_arrival_time', '<=', $now)
            ->get();
        MoonExtraction::loadDisplayNames($archived);

        foreach ($archived as $row) {
            if (isset($seen[$row->structure_id . '@' . $row->chunk_arrival_time->format('Y-m-d H:i')])) {
                continue;
            }
            $base = (float) ($row->final_estimated_value ?: $row->estimated_value_at_arrival ?: $row->estimated_value_at_start ?: 0);
            $value = $row->is_jackpot && $base > 0 && !empty($row->ore_composition)
                ? $base * MoonOreHelper::calculateJackpotMultiplier($row->ore_composition)
                : $base;
            $chunks[] = $this->chunk($row, $value, (float) ($row->actual_mined_value ?? 0));
        }

        usort($chunks, fn ($a, $b) => $a['arrival'] <=> $b['arrival']);

        return $chunks;
    }

    protected function chunk($row, float $value, float $mined): array
    {
        return [
            'structure_id' => (int) $row->structure_id,
            'structure_name' => $row->structure_name ?? ('Structure ' . $row->structure_id),
            'moon_name' => $row->moon_name ?? null,
            'arrival' => $row->chunk_arrival_time->copy()->setTimezone('UTC'),
            'start' => $row->extraction_start_time ? $row->extraction_start_time->copy() : null,
            'value' => max(0.0, $value),
            'valued' => $value > 0,
            'mined' => $value > 0 ? $mined : 0.0,
            'taken' => $value > 0 ? min($mined, $value) : 0.0,
        ];
    }

    /**
     * The blueprint's pulls, by refinery, with the Monday the cycle each was
     * planned in starts on. Each time a blueprint is applied its cycles count
     * from 1 again, so the start date is what tells two cycle 1s apart. A
     * pull planned by hand, or by another blueprint, has no cycle here.
     *
     * @return array<int, array<int, array{at: int, cycle: string}>>
     */
    protected function cycles(int $corporationId, int $rotationId): array
    {
        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->where('rotation_id', $rotationId)
            ->whereNotNull('rotation_cycle')
            ->whereIn('status', [MoonExtractionPlan::STATUS_CONFIRMED, MoonExtractionPlan::STATUS_DONE, MoonExtractionPlan::STATUS_PLANNED])
            ->get(['structure_id', 'planned_arrival_time', 'rotation_slot_id']);

        $weekOf = MoonRotationSlot::where('rotation_id', $rotationId)->pluck('week_number', 'id');

        $byStructure = [];
        foreach ($plans as $plan) {
            // A pull sits in week N of its cycle, so its cycle began N - 1
            // weeks before the Monday of its own week. A slot deleted since is
            // taken as week 1.
            $week = max(1, (int) ($weekOf[$plan->rotation_slot_id] ?? 1));
            $byStructure[(int) $plan->structure_id][] = [
                'at' => $plan->planned_arrival_time->getTimestamp(),
                'cycle' => $plan->planned_arrival_time->copy()->setTimezone('UTC')
                    ->startOfWeek(Carbon::MONDAY)->subWeeks($week - 1)->format('Y-m-d'),
            ];
        }

        return $byStructure;
    }

    /**
     * The cycle of the blueprint pull this chunk kept, matched the way the
     * planner matches a pull to its plan: same refinery, same cycle window.
     */
    protected function cycleFor(array $cycleOf, int $structureId, Carbon $arrival): ?string
    {
        $window = MoonPlannerService::CYCLE_MATCH_WINDOW_HOURS * 3600;
        $best = null;
        $bestGap = null;
        foreach ($cycleOf[$structureId] ?? [] as $plan) {
            $gap = abs($plan['at'] - $arrival->getTimestamp());
            if ($gap <= $window && ($bestGap === null || $gap < $bestGap)) {
                $best = $plan['cycle'];
                $bestGap = $gap;
            }
        }

        return $best;
    }
}
