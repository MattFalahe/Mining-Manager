<?php

namespace MiningManager\Integrations;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use MiningManager\Models\MiningLedger;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionHistory;
use MiningManager\Services\Analytics\Players;
use MiningManager\Services\Moon\ChunkMining;

/**
 * What other plugins can ask Mining Manager about moon mining through Manager
 * Core's bridge: a player's moon mining for HR Manager, and each refinery's
 * miners and chunk for Structure Manager.
 *
 * Mining at a moon means ledger rows with an observer_id, the refineries
 * whose mining the corporation reports. Every answer is built from Mining
 * Manager's own tables when asked, and its field names stay put whatever
 * changes behind them.
 */
class MoonQueries
{
    /**
     * A player's mining at the corporation's moons over the last $daysBack
     * days, for the characters given, a main and their alts together.
     */
    public static function characterMoonMining($characterIds, int $daysBack = 30): array
    {
        $ids = self::ids($characterIds);
        [$daysBack, $since] = self::since($daysBack);

        $answer = [
            'character_ids' => $ids,
            'days_back' => $daysBack,
            'since' => $since,
            'moons' => 0,
            'refineries' => 0,
            'chunks' => 0,
            'mining_days' => 0,
            'total_quantity' => 0,
            'total_isk_value' => 0.0,
            'last_mined' => null,
        ];

        if (!$ids) {
            return $answer;
        }

        $days = MiningLedger::query()->toBase()
            ->whereIn('character_id', $ids)
            ->whereNotNull('observer_id')
            ->where('date', '>=', $since)
            ->selectRaw('observer_id, date, SUM(quantity) as quantity, SUM(total_value) as value')
            ->groupBy('observer_id', 'date')
            ->get()
            ->map(fn ($row) => (object) [
                'observer_id' => (int) $row->observer_id,
                'date' => substr((string) $row->date, 0, 10),
                'quantity' => (int) $row->quantity,
                'value' => (float) $row->value,
            ]);

        if ($days->isEmpty()) {
            return $answer;
        }

        $refineries = $days->pluck('observer_id')->unique()->values()->all();
        $chunks = self::chunks($refineries, $since);

        // A refinery stays on its moon, so any of its chunks names the moon.
        // One Mining Manager has no chunk for counts as a moon of its own.
        $moonOf = $chunks->pluck('moon_id', 'structure_id')->filter()->all();
        $moons = [];
        foreach ($refineries as $structureId) {
            $moons[isset($moonOf[$structureId]) ? 'moon:' . $moonOf[$structureId] : 'refinery:' . $structureId] = true;
        }

        // A chunk was attended when one of these characters mined at its
        // refinery on a day inside its window, the window the archive counts.
        $minedOn = [];
        foreach ($days as $day) {
            $minedOn[$day->observer_id][$day->date] = true;
        }
        $attended = $chunks->filter(function ($chunk) use ($minedOn) {
            foreach ($minedOn[$chunk->structure_id] ?? [] as $date => $_) {
                if ($date >= $chunk->from && $date <= $chunk->to) {
                    return true;
                }
            }

            return false;
        });

        return array_merge($answer, [
            'moons' => count($moons),
            'refineries' => count($refineries),
            'chunks' => $attended->count(),
            'mining_days' => $days->pluck('date')->unique()->count(),
            'total_quantity' => (int) $days->sum('quantity'),
            'total_isk_value' => round((float) $days->sum('value'), 2),
            'last_mined' => $days->max('date'),
        ]);
    }

    /**
     * Who mined at each refinery over the last $daysBack days, keyed by
     * structure id, with players counted once however many of their
     * characters mined. A refinery nobody mined at is answered with zeros.
     */
    public static function refineryMiners($structureIds, int $daysBack = 30): array
    {
        $ids = self::ids($structureIds);
        [$daysBack, $since] = self::since($daysBack);

        $answer = [
            'days_back' => $daysBack,
            'since' => $since,
            'refineries' => [],
            'total' => ['characters' => 0, 'players' => 0],
        ];

        foreach ($ids as $id) {
            $answer['refineries'][$id] = [
                'structure_id' => $id,
                'characters' => 0,
                'players' => 0,
                'mining_days' => 0,
                'total_quantity' => 0,
                'total_isk_value' => 0.0,
                'last_mined' => null,
            ];
        }

        if (!$ids) {
            return $answer;
        }

        $mined = MiningLedger::query()->toBase()
            ->whereIn('observer_id', $ids)
            ->where('date', '>=', $since);

        $pairs = (clone $mined)->select('observer_id', 'character_id')->distinct()->get();
        if ($pairs->isEmpty()) {
            return $answer;
        }

        $players = Players::perGroup($pairs, fn ($row) => (int) $row->observer_id);
        $characters = $pairs->groupBy(fn ($row) => (int) $row->observer_id)->map->count();

        $totals = (clone $mined)
            ->selectRaw('observer_id, COUNT(DISTINCT date) as days, SUM(quantity) as quantity, SUM(total_value) as value, MAX(date) as last_mined')
            ->groupBy('observer_id')
            ->get();

        foreach ($totals as $row) {
            $id = (int) $row->observer_id;
            $answer['refineries'][$id] = array_merge($answer['refineries'][$id], [
                'characters' => (int) ($characters[$id] ?? 0),
                'players' => (int) ($players[(string) $id] ?? 0),
                'mining_days' => (int) $row->days,
                'total_quantity' => (int) $row->quantity,
                'total_isk_value' => round((float) $row->value, 2),
                'last_mined' => substr((string) $row->last_mined, 0, 10),
            ]);
        }

        $answer['total'] = [
            'characters' => $pairs->pluck('character_id')->unique()->count(),
            'players' => Players::count($pairs->pluck('character_id')),
        ];

        return $answer;
    }

    /**
     * Where each refinery's chunk is now, keyed by structure id.
     *
     * state is none (no chunk on the way or in the sky), drilling (on its
     * way), ready (arrived, to be fractured or being mined) or unstable (the
     * last two hours before it is gone). share_mined is the part of the
     * chunk's value mined so far, worked out as the archive will record it,
     * and null while drilling.
     */
    public static function refineryChunkState($structureIds): array
    {
        $ids = self::ids($structureIds);
        $answer = [];

        foreach ($ids as $id) {
            $answer[$id] = [
                'structure_id' => $id,
                'state' => 'none',
                'extraction_id' => null,
                'moon_id' => null,
                'started_at' => null,
                'arrives_at' => null,
                'fractured_at' => null,
                'ends_at' => null,
                'share_mined' => null,
                'miners' => 0,
            ];
        }

        if (!$ids) {
            return $answer;
        }

        // The newest pull per refinery that is still on its way or in the
        // sky. Cancelled pulls never come, and a newer pull replaces any
        // older one still listed.
        $current = MoonExtraction::whereIn('structure_id', $ids)
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('chunk_arrival_time')
            ->orderByDesc('chunk_arrival_time')
            ->get()
            ->groupBy('structure_id')
            ->map->first();

        foreach ($current as $structureId => $extraction) {
            $state = match ($extraction->getEffectiveStatus()) {
                'extracting' => 'drilling',
                'ready' => 'ready',
                'unstable' => 'unstable',
                default => null,
            };

            if ($state === null) {
                continue;
            }

            $mined = $state === 'drilling' ? null : ChunkMining::mined($extraction);

            $answer[(int) $structureId] = array_merge($answer[(int) $structureId], [
                'state' => $state,
                'extraction_id' => (int) $extraction->id,
                'moon_id' => $extraction->moon_id !== null ? (int) $extraction->moon_id : null,
                'started_at' => $extraction->extraction_start_time?->toIso8601String(),
                'arrives_at' => $extraction->chunk_arrival_time->toIso8601String(),
                'fractured_at' => $extraction->fractured_at?->toIso8601String(),
                'ends_at' => $extraction->getExpiryTime()?->toIso8601String(),
                'share_mined' => $mined === null ? null : (float) $mined['completion_percentage'],
                'miners' => $mined === null ? 0 : (int) $mined['total_miners'],
            ]);
        }

        return $answer;
    }

    /**
     * The chunks at these refineries whose window reaches $since or later,
     * live and archived, cancelled ones left out, each with its window as
     * ledger days.
     *
     * @param int[] $structureIds
     */
    private static function chunks(array $structureIds, string $since): Collection
    {
        $from = Carbon::parse($since)->subDays(10);

        $live = MoonExtraction::whereIn('structure_id', $structureIds)
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('chunk_arrival_time')
            ->where('chunk_arrival_time', '>=', $from)
            ->where('chunk_arrival_time', '<=', Carbon::now())
            ->get();

        $archived = MoonExtractionHistory::whereIn('structure_id', $structureIds)
            ->whereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('chunk_arrival_time')
            ->where('chunk_arrival_time', '>=', $from)
            ->get();

        $chunks = [];
        foreach ($live->concat($archived) as $extraction) {
            $to = ChunkMining::windowEnd($extraction)->toDateString();
            if ($to < $since) {
                continue;
            }

            // An archived chunk leaves the live table, but key by refinery
            // and arrival so one caught in both is counted once.
            $key = $extraction->structure_id . '@' . $extraction->chunk_arrival_time->getTimestamp();
            $chunks[$key] = (object) [
                'structure_id' => (int) $extraction->structure_id,
                'moon_id' => $extraction->moon_id !== null ? (int) $extraction->moon_id : null,
                'from' => $extraction->chunk_arrival_time->toDateString(),
                'to' => $to,
            ];
        }

        return collect(array_values($chunks));
    }

    /**
     * @return int[]
     */
    private static function ids($ids): array
    {
        $clean = [];
        foreach ((array) $ids as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $clean[(int) $id] = true;
            }
        }

        return array_keys($clean);
    }

    /**
     * The days back, kept to 1 to 365, and the first ledger day they cover.
     *
     * @return array{0: int, 1: string}
     */
    private static function since(int $daysBack): array
    {
        $daysBack = max(1, min(365, $daysBack));

        return [$daysBack, Carbon::now()->subDays($daysBack)->toDateString()];
    }
}
