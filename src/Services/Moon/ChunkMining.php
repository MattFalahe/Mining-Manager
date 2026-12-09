<?php

namespace MiningManager\Services\Moon;

use Carbon\Carbon;
use MiningManager\Models\MiningLedger;

/**
 * What a chunk's refinery mined while the chunk could be mined, and the share
 * of the chunk that is. The archive records it as a chunk's completion, and
 * the same sum answers how much of a chunk still in the sky is gone, so the
 * two can't drift apart.
 */
class ChunkMining
{
    /**
     * The last ledger day mining counts towards the chunk: the end of its
     * life, and never sooner than 72 hours from arrival, the window it has
     * always had, so a rigged chunk gets its longer belt and nothing else
     * changes.
     *
     * @param \MiningManager\Models\MoonExtraction|\MiningManager\Models\MoonExtractionHistory $extraction
     */
    public static function windowEnd($extraction): Carbon
    {
        $windowEnd = $extraction->chunk_arrival_time->copy()->addHours(72);
        $expiry = $extraction->getExpiryTime();
        if ($expiry && $expiry->gt($windowEnd)) {
            $windowEnd = $expiry;
        }

        return $windowEnd;
    }

    /**
     * Value mined at the refinery from arrival to windowEnd(), how many
     * characters mined it, and that value as a percentage of the chunk's.
     *
     * Ledger rows are matched by observer_id, the refinery's moon drill. The
     * window opens at arrival rather than at the decay time three hours
     * later, because a chunk is mined after it is fractured.
     *
     * The chunk's value is the one held as it arrived, not today's running
     * estimate: the chunk had that value when it became ready, and the
     * percentage is the part of it that was taken. The current estimate
     * stands in when there was no snapshot.
     *
     * @param \MiningManager\Models\MoonExtraction|\MiningManager\Models\MoonExtractionHistory $extraction
     * @return array{total_value: float|int, total_miners: int, completion_percentage: float|int}
     */
    public static function mined($extraction): array
    {
        // Cancelled and handed over extractions never had a chunk for us to
        // mine. Any ledger activity in the window belongs to a different one.
        if (in_array($extraction->status, \MiningManager\Models\MoonExtraction::NEVER_PULLED, true)) {
            return [
                'total_value' => 0,
                'total_miners' => 0,
                'completion_percentage' => 0,
            ];
        }

        $windowEnd = self::windowEnd($extraction);

        $miningData = MiningLedger::where('observer_id', $extraction->structure_id)
            ->where('date', '>=', $extraction->chunk_arrival_time->toDateString())
            ->where('date', '<=', $windowEnd->toDateString())
            ->get();

        if ($miningData->isEmpty()) {
            return [
                'total_value' => 0,
                'total_miners' => 0,
                'completion_percentage' => 0,
            ];
        }

        $totalValue = $miningData->sum('total_value');
        $totalMiners = $miningData->pluck('character_id')->unique()->count();

        $completionPercentage = 0;
        $baseline = $extraction->estimated_value_pre_arrival
            ?: $extraction->estimated_value
            ?: 0;
        if ($baseline > 0) {
            $completionPercentage = min(100, ($totalValue / $baseline) * 100);
        }

        return [
            'total_value' => $totalValue,
            'total_miners' => $totalMiners,
            'completion_percentage' => round($completionPercentage, 2),
        ];
    }
}
