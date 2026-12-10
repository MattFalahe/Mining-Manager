<?php

namespace MiningManager\Services\Structure;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionPlan;
use MiningManager\Services\Moon\MoonDrillingRigs;
use MiningManager\Services\TypeIdRegistry;

/**
 * Refineries that change hands.
 *
 * Structure Manager publishes `structure.alert.transferred` when EVE says a
 * structure went to another corporation. Three things follow here:
 *
 *  1. The transfer is kept, once, however many directors got the notice.
 *  2. A pull that had not arrived yet goes with the refinery. When the new
 *     owner is a corporation this install tracks, the pull moves to it.
 *     Otherwise it is closed as handed over, and the plans for the refinery
 *     from then on are cancelled. A chunk that arrived before stays in the
 *     record, but nothing more is sent about it (see
 *     MoonExtraction::scopeNotHandedOver()), and the refinery leaves the
 *     planner and its reminders (handedAway()).
 *  3. The mining up to the transfer is settled. A refinery reports only to
 *     its owner, so whatever the pilots mined there after SeAT last read its
 *     report and before it left reaches SeAT only through their own ledgers.
 *     That mining is taxed as the refinery's, at the owner it had then.
 *
 * What the refinery reported before it left is never moved: the ledger taxes
 * each report at the corporation that sent it, so it stays with the owner it
 * had, whatever SeAT does with the refinery afterwards.
 */
class StructureTransfers
{
    public const TRANSFERS = 'mining_manager_structure_transfers';
    public const MINING = 'mining_manager_transfer_mining';

    /**
     * A pilot's ledger shows the day's mining by the time SeAT reads it. The
     * refinery's report for the old owner can still be read for a while after
     * the transfer, so settling waits this long.
     */
    public const SETTLE_AFTER_MINUTES = 90;

    /** Transfers older than this are not settled any more. */
    public const SETTLE_WITHIN_DAYS = 30;

    /**
     * Record a transfer from Structure Manager's event and apply it.
     *
     * @return bool whether this was a transfer not seen before
     */
    public function record(array $payload): bool
    {
        if (!$this->ready()) {
            return false;
        }

        $structureId = (int) ($payload['structure_id'] ?? 0);
        $transferredAt = $this->parseMoment($payload['transferred_at'] ?? $payload['eve_time'] ?? null);
        if (!$structureId || !$transferredAt) {
            Log::warning('[MM] StructureTransfers: transfer event without a structure or a time', [
                'structure_id' => $payload['structure_id'] ?? null,
                'event_id' => $payload['event_id'] ?? null,
            ]);

            return false;
        }

        $from = !empty($payload['old_owner_corporation_id']) ? (int) $payload['old_owner_corporation_id'] : null;
        $to = !empty($payload['new_owner_corporation_id']) ? (int) $payload['new_owner_corporation_id'] : null;
        $systemId = !empty($payload['system_id']) ? (int) $payload['system_id'] : null;
        if (!$systemId) {
            $systemId = DB::table('universe_structures')->where('structure_id', $structureId)->value('solar_system_id');
            $systemId = $systemId ? (int) $systemId : null;
        }

        $inserted = DB::table(self::TRANSFERS)->insertOrIgnore([
            'structure_id' => $structureId,
            'solar_system_id' => $systemId,
            'from_corporation_id' => $from,
            'to_corporation_id' => $to,
            'transferred_at' => $transferredAt->format('Y-m-d H:i:s'),
            'event_id' => isset($payload['event_id']) ? substr((string) $payload['event_id'], 0, 64) : null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        if (!$inserted) {
            Log::debug("[MM] StructureTransfers: transfer of structure {$structureId} at {$transferredAt} already recorded");

            return false;
        }

        Log::info("[MM] StructureTransfers: structure {$structureId} transferred at {$transferredAt}", [
            'from' => $from,
            'to' => $to,
        ]);

        $this->applyToExtractions($structureId, $transferredAt, $from, $to);

        return true;
    }

    /**
     * Move or close the pulls still on their way, and the plans after it.
     */
    public function applyToExtractions(int $structureId, Carbon $transferredAt, ?int $from, ?int $to): void
    {
        // Only pulls that had not arrived. A chunk that arrived before the
        // transfer was ours to mine, and its record stays as it is.
        $pending = MoonExtraction::where('structure_id', $structureId)
            ->where('status', 'extracting')
            ->where('chunk_arrival_time', '>', $transferredAt)
            ->where('extraction_start_time', '<=', $transferredAt);

        $plans = MoonExtractionPlan::where('structure_id', $structureId)
            ->where('planned_arrival_time', '>', $transferredAt)
            ->whereIn('status', [
                MoonExtractionPlan::STATUS_PLANNED,
                MoonExtractionPlan::STATUS_CONFIRMED,
                MoonExtractionPlan::STATUS_MISSED,
            ]);

        if ($to !== null && $this->tracks($to)) {
            $moved = (clone $pending)->update(['corporation_id' => $to]);
            $movedPlans = (clone $plans)->update(['corporation_id' => $to]);
            Log::info("[MM] StructureTransfers: structure {$structureId} went to tracked corporation {$to}; moved {$moved} pull(s) and {$movedPlans} plan(s)");

            return;
        }

        $closed = (clone $pending)->update(['status' => 'transferred']);
        $cancelledPlans = (clone $plans)->update(['status' => MoonExtractionPlan::STATUS_CANCELLED]);
        Log::info("[MM] StructureTransfers: structure {$structureId} handed over" . ($to ? " to corporation {$to}" : '') . "; closed {$closed} pull(s), cancelled {$cancelledPlans} plan(s)");
    }

    /**
     * Settle every transfer that is due: the mining up to it that the refinery
     * never reported. Safe to run on every ledger pass.
     *
     * @return int units settled in this run
     */
    public function settleDue(): int
    {
        if (!$this->ready()) {
            return 0;
        }

        $now = Carbon::now();
        $due = DB::table(self::TRANSFERS)
            ->whereNull('settled_at')
            ->where('transferred_at', '<=', $now->copy()->subMinutes(self::SETTLE_AFTER_MINUTES))
            ->where('transferred_at', '>=', $now->copy()->subDays(self::SETTLE_WITHIN_DAYS))
            ->orderBy('transferred_at')
            ->get();

        $total = 0;
        foreach ($due as $transfer) {
            try {
                $total += $this->settle($transfer);
            } catch (\Throwable $e) {
                Log::error("[MM] StructureTransfers: settling transfer {$transfer->id} failed: " . $e->getMessage());
            }
        }

        return $total;
    }

    /**
     * Work out and keep the unreported mining for one transfer.
     *
     * For each pilot, day and ore: what their own ledger shows in the
     * refinery's system up to the transfer, less what the other refineries
     * there reported, is the least this refinery's row should hold. Where its
     * report came to less, the line keeps that figure, and the ledger run
     * raises the row to it. Only days of the chunk the refinery was running
     * at the time, and only ores that chunk holds. On the day of the transfer
     * only what SeAT had read by then counts, since a later read cannot say
     * whether the ore was mined before or after.
     *
     * The ledger's own rows are what is compared, with SeAT's copies of the
     * reports while it still has them: SeAT deletes every report of a
     * refinery once it drops the refinery from the corporation's list, and
     * the ledger keeps them. A report that turns up later only raises the row
     * above the figure kept here, so settling once is enough.
     *
     * @return int units the refinery had not reported
     */
    public function settle(object $transfer): int
    {
        $settled = function (int $units) use ($transfer) {
            DB::table(self::TRANSFERS)->where('id', $transfer->id)->update([
                'settled_at' => Carbon::now(),
                'settled_quantity' => $units,
                'updated_at' => Carbon::now(),
            ]);

            return $units;
        };

        $structureId = (int) $transfer->structure_id;
        $from = $transfer->from_corporation_id ? (int) $transfer->from_corporation_id : null;
        $systemId = $transfer->solar_system_id ? (int) $transfer->solar_system_id : null;
        $at = Carbon::parse($transfer->transferred_at, 'UTC');

        if ($from === null || $systemId === null) {
            return $settled(0);
        }

        // The chunk it was running when it left.
        $extraction = MoonExtraction::where('structure_id', $structureId)
            ->whereNotIn('status', MoonExtraction::NEVER_PULLED)
            ->where('chunk_arrival_time', '<=', $at)
            ->where('chunk_arrival_time', '>=', $at->copy()->subHours(MoonDrillingRigs::LONGEST_CHUNK_HOURS + 2))
            ->orderByDesc('chunk_arrival_time')
            ->first();
        if (!$extraction) {
            return $settled(0);
        }

        // Only a refinery of the corporation it left: that corporation ran
        // the chunk, or the refinery reported to it, in the ledger or in
        // SeAT's copies. SeAT can drop a refinery and its reports before any
        // ledger run has read them, so the chunk alone is enough.
        $wasFroms = (int) $extraction->corporation_id === $from
            || DB::table('mining_ledger')->where('observer_id', $structureId)->where('corporation_id', $from)->whereNull('deleted_at')->exists()
            || DB::table('corporation_industry_mining_observer_data')->where('observer_id', $structureId)->where('corporation_id', $from)->exists();
        if (!$wasFroms) {
            return $settled(0);
        }

        $firstDay = Carbon::parse($extraction->chunk_arrival_time, 'UTC')->toDateString();
        $lastDay = $at->toDateString();
        $cutOff = $at->format('H:i:s');

        // This refinery's rows over those days.
        $own = [];
        $ownRows = DB::table('mining_ledger')
            ->where('observer_id', $structureId)
            ->whereNull('deleted_at')
            ->whereBetween('date', [$firstDay, $lastDay])
            ->get(['character_id', 'date', 'type_id', 'quantity']);
        foreach ($ownRows as $row) {
            $key = (int) $row->character_id . '|' . Carbon::parse($row->date)->toDateString() . '|' . (int) $row->type_id;
            $own[$key] = ($own[$key] ?? 0) + (int) $row->quantity;
        }
        // A report SeAT still has and the ledger has not taken in yet.
        $seatRows = DB::table('corporation_industry_mining_observer_data')
            ->where('observer_id', $structureId)
            ->whereBetween('last_updated', [$firstDay . ' 00:00:00', $lastDay . ' 23:59:59'])
            ->get(['character_id', 'last_updated', 'type_id', 'quantity']);
        foreach ($seatRows as $row) {
            $key = (int) $row->character_id . '|' . Carbon::parse($row->last_updated)->toDateString() . '|' . (int) $row->type_id;
            $own[$key] = max($own[$key] ?? 0, (int) $row->quantity);
        }

        // The ores of that chunk: its composition, and whatever the refinery
        // reported over those days.
        $types = collect($extraction->ore_composition ?? [])
            ->pluck('type_id')
            ->merge($ownRows->pluck('type_id'))
            ->merge($seatRows->pluck('type_id'))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && TypeIdRegistry::isMoonOre($id))
            ->unique()
            ->values()
            ->all();
        if (!$types) {
            return $settled(0);
        }

        // The pilots' own ledgers, read up to the transfer.
        $personal = DB::table('character_minings')
            ->where('solar_system_id', $systemId)
            ->whereBetween('date', [$firstDay, $lastDay])
            ->whereIn('type_id', $types)
            ->where(function ($query) use ($lastDay, $cutOff) {
                $query->where('date', '<', $lastDay)
                    ->orWhere('time', '<=', $cutOff);
            })
            ->groupBy('character_id', 'date', 'type_id')
            ->select('character_id', 'date', 'type_id', DB::raw('SUM(quantity) as quantity'))
            ->get();
        if ($personal->isEmpty()) {
            return $settled(0);
        }

        // What the other refineries in that system reported.
        $inSystem = DB::table('universe_structures')
            ->where('solar_system_id', $systemId)
            ->pluck('structure_id')
            ->all();
        $others = [];
        $otherRows = DB::table('mining_ledger')
            ->whereNotNull('observer_id')
            ->where('observer_id', '!=', $structureId)
            ->whereNull('deleted_at')
            ->whereBetween('date', [$firstDay, $lastDay])
            ->whereIn('type_id', $types)
            ->where(function ($query) use ($systemId, $inSystem) {
                $query->where('solar_system_id', $systemId);
                if ($inSystem) {
                    $query->orWhereIn('observer_id', $inSystem);
                }
            })
            ->get(['character_id', 'date', 'type_id', 'quantity']);
        foreach ($otherRows as $row) {
            $key = (int) $row->character_id . '|' . Carbon::parse($row->date)->toDateString() . '|' . (int) $row->type_id;
            $others[$key] = ($others[$key] ?? 0) + (int) $row->quantity;
        }

        $lines = [];
        $units = 0;
        foreach ($personal as $figure) {
            $day = Carbon::parse($figure->date)->toDateString();
            $key = (int) $figure->character_id . '|' . $day . '|' . (int) $figure->type_id;
            $least = (int) $figure->quantity - ($others[$key] ?? 0);
            $short = $least - ($own[$key] ?? 0);
            if ($short <= 0) {
                continue;
            }

            $lines[] = [
                'transfer_id' => $transfer->id,
                'observer_id' => $structureId,
                'corporation_id' => $from,
                'character_id' => (int) $figure->character_id,
                'date' => $day,
                'type_id' => (int) $figure->type_id,
                'solar_system_id' => $systemId,
                'quantity' => $least,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ];
            $units += $short;
        }

        DB::transaction(function () use ($lines, $settled, $units) {
            if ($lines) {
                DB::table(self::MINING)->insertOrIgnore($lines);
            }
            $settled($units);
        });

        Log::info("[MM] StructureTransfers: settled transfer {$transfer->id} of structure {$structureId}: {$units} unreported unit(s) over " . count($lines) . ' pilot-day-ore line(s)');

        return $units;
    }

    /**
     * The least each refinery row should hold after a settled transfer, keyed
     * observer|character|day|type.
     *
     * @return array<string, object>
     */
    public function settledMining(Carbon $since): array
    {
        if (!$this->ready()) {
            return [];
        }

        $lines = [];
        foreach (DB::table(self::MINING)->where('date', '>=', $since->toDateString())->get() as $line) {
            $day = Carbon::parse($line->date)->toDateString();
            $key = (int) $line->observer_id . '|' . (int) $line->character_id . '|' . $day . '|' . (int) $line->type_id;
            // Each line is already the whole figure for that pilot, day and
            // ore, so a refinery handed over twice in a day keeps the larger.
            if (isset($lines[$key])) {
                if ((int) $line->quantity > $lines[$key]->quantity) {
                    $lines[$key]->quantity = (int) $line->quantity;
                    $lines[$key]->corporation_id = $line->corporation_id;
                }
            } else {
                $line->date = $day;
                $line->quantity = (int) $line->quantity;
                $lines[$key] = $line;
            }
        }

        return $lines;
    }

    /**
     * The transfer that took a pull's refinery away, if one did.
     */
    public function forExtraction(MoonExtraction $extraction): ?object
    {
        if (!$this->ready()) {
            return null;
        }

        return DB::table(self::TRANSFERS)
            ->where('structure_id', $extraction->structure_id)
            ->where('transferred_at', '>=', $extraction->extraction_start_time)
            ->orderBy('transferred_at')
            ->first();
    }

    /**
     * "Handed over to X on <time>, before the chunk arrived", for a pull
     * closed by a transfer.
     */
    public function describeHandOver(MoonExtraction $extraction): ?string
    {
        $transfer = $this->forExtraction($extraction);
        if (!$transfer) {
            return null;
        }

        $to = $transfer->to_corporation_id ? (int) $transfer->to_corporation_id : null;
        $name = null;
        if ($to) {
            $name = DB::table('corporation_infos')->where('corporation_id', $to)->value('name')
                ?? DB::table('universe_names')->where('entity_id', $to)->value('name')
                ?? "Corporation #{$to}";
        }

        return trans('mining-manager::moons.handed_over_to', [
            'corporation' => $name ?? 'another corporation',
            'time' => Carbon::parse($transfer->transferred_at, 'UTC')->format('M d, Y H:i') . ' EVE',
        ]);
    }

    /**
     * Of these refineries, the ones the corporation has handed to someone
     * else, by the newest transfer kept for each. SeAT goes on listing a
     * refinery under its old owner until it next reads the corporation's
     * structures, and nothing should plan it or remind the old owner about it
     * meanwhile.
     *
     * SeAT drops a structure the corporation no longer owns, so a listing
     * created after a transfer means the refinery came back, whether or not
     * that second transfer reached us.
     *
     * @param int[] $structureIds
     * @return int[]
     */
    public function handedAway(int $corporationId, array $structureIds): array
    {
        if (!$structureIds || !$this->ready()) {
            return [];
        }

        $listedSince = DB::table('corporation_structures')
            ->where('corporation_id', $corporationId)
            ->whereIn('structure_id', $structureIds)
            ->pluck('created_at', 'structure_id');

        $newOwner = [];
        $rows = DB::table(self::TRANSFERS)
            ->whereIn('structure_id', $structureIds)
            ->where('transferred_at', '<=', Carbon::now())
            ->orderBy('transferred_at')
            ->get(['structure_id', 'transferred_at', 'to_corporation_id']);
        foreach ($rows as $row) {
            $listed = $listedSince[$row->structure_id] ?? null;
            if ($listed && Carbon::parse($listed)->gt(Carbon::parse($row->transferred_at))) {
                continue;
            }
            $newOwner[(int) $row->structure_id] = $row->to_corporation_id ? (int) $row->to_corporation_id : null;
        }

        return array_keys(array_filter($newOwner, fn ($to) => $to !== $corporationId));
    }

    /**
     * Whether this install follows a corporation's refineries.
     */
    public function tracks(int $corporationId): bool
    {
        return DB::table('corporation_structures')->where('corporation_id', $corporationId)->exists()
            || DB::table('corporation_industry_mining_observers')->where('corporation_id', $corporationId)->exists();
    }

    /**
     * Whether the transfer tables are there yet (migration 000047).
     */
    public static function recorded(): bool
    {
        static $recorded = null;

        return $recorded ??= Schema::hasTable(self::TRANSFERS) && Schema::hasTable(self::MINING);
    }

    private function ready(): bool
    {
        return self::recorded();
    }

    private function parseMoment($raw): ?Carbon
    {
        if (empty($raw)) {
            return null;
        }

        try {
            return Carbon::parse((string) $raw)->utc()->startOfSecond();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
