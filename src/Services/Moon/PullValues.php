<?php

namespace MiningManager\Services\Moon;

use Illuminate\Support\Facades\DB;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionHistory;

/**
 * What a pull is worth, in m³, ISK and ore.
 *
 * A pull nobody has started yet is valued from its moon scan, the way the
 * simulator and the moon export value a moon, with the refinery's yield rig
 * as fitted today. A moon with no scan falls back to its refinery's latest
 * real chunk: that chunk's ores, and the m³ per hour it really grew at. A
 * pull that is running or has arrived carries its own chunk's value.
 *
 * Future pulls are valued without a jackpot, since nobody can know one is
 * coming.
 */
class PullValues
{
    public const SOURCE_SCAN = 'scan';
    public const SOURCE_CHUNK = 'chunk';
    public const SOURCE_REAL = 'real';
    public const SOURCE_NONE = 'none';

    protected MoonValuation $valuation;
    protected RefineryService $refineries;

    /** @var array<int, array<int, float>> moon_id => [ore type => share of the moon] */
    protected array $scans = [];

    /** @var array<int, ?array{ores: array<int, float>, rate: float}> structure_id => latest real chunk */
    protected array $chunks = [];

    /** @var array<int, float> structure_id => yield bonus in percent */
    protected array $yieldBonus = [];

    public function __construct(MoonValuation $valuation, RefineryService $refineries)
    {
        $this->valuation = $valuation;
        $this->refineries = $refineries;
    }

    /**
     * Load what valuing these refineries and moons needs, in a few queries
     * rather than a few per pull.
     *
     * @param int[] $structureIds
     * @param int[] $moonIds
     */
    public function prime(array $structureIds, array $moonIds): void
    {
        $structureIds = array_values(array_diff(
            array_unique(array_filter(array_map('intval', $structureIds))),
            array_keys($this->chunks)
        ));
        $moonIds = array_values(array_diff(
            array_unique(array_filter(array_map('intval', $moonIds))),
            array_keys($this->scans)
        ));

        if ($moonIds) {
            foreach ($moonIds as $moonId) {
                $this->scans[$moonId] = [];
            }
            foreach (DB::table('universe_moon_contents')->whereIn('moon_id', $moonIds)->get(['moon_id', 'type_id', 'rate']) as $row) {
                $this->scans[(int) $row->moon_id][(int) $row->type_id] = (float) $row->rate;
            }
        }

        if ($structureIds) {
            foreach ($this->refineries->fittedRigSummary($structureIds) as $structureId => $summary) {
                $this->yieldBonus[(int) $structureId] = (float) ($summary['yield'] ?? 0.0);
            }
            foreach ($structureIds as $structureId) {
                $this->chunks[$structureId] = null;
            }
            $this->loadLatestChunks($structureIds);
        }

        $oreTypes = [];
        foreach ($moonIds as $moonId) {
            $oreTypes = array_merge($oreTypes, array_keys($this->scans[$moonId]));
        }
        foreach ($structureIds as $structureId) {
            $oreTypes = array_merge($oreTypes, array_keys($this->chunks[$structureId]['ores'] ?? []));
        }
        if ($oreTypes) {
            $this->valuation->prepare(array_values(array_unique($oreTypes)));
        }
    }

    /**
     * A pull still to be started, lasting $days.
     *
     * @return array{volume: int, value: float, source: string, ores: array}
     */
    public function planned(int $structureId, ?int $moonId, float $days): array
    {
        $this->prime([$structureId], $moonId ? [$moonId] : []);
        $hours = max(0.0, $days) * 24;

        $scan = $moonId ? ($this->scans[$moonId] ?? []) : [];
        if ($scan) {
            $bonus = $this->yieldBonus[$structureId] ?? 0.0;
            $volume = (int) round(MoonChunkModel::ratePerHour((float) array_sum($scan)) * $hours * (1 + $bonus / 100));
            $valued = $this->valuation->valueOfVolume($scan, $volume);

            return [
                'volume' => $valued['volume'],
                'value' => (float) $valued['refined'],
                'source' => self::SOURCE_SCAN,
                'ores' => $valued['ores'],
            ];
        }

        $chunk = $this->chunks[$structureId] ?? null;
        if ($chunk) {
            $valued = $this->valuation->valueOfVolume($chunk['ores'], (int) round($chunk['rate'] * $hours));

            return [
                'volume' => $valued['volume'],
                'value' => (float) $valued['refined'],
                'source' => self::SOURCE_CHUNK,
                'ores' => $valued['ores'],
            ];
        }

        return ['volume' => 0, 'value' => 0.0, 'source' => self::SOURCE_NONE, 'ores' => []];
    }

    /**
     * A pull that is running or has arrived: its own chunk's value, the
     * jackpot included once it is known, and its ores for the resources.
     * A chunk with neither ores nor a value on record, as at a refinery whose
     * moon was never scanned, is valued like a planned pull over the time it
     * really ran; with nothing to value it from it counts as not valued,
     * never as a chunk worth nothing.
     *
     * @param MoonExtraction|MoonExtractionHistory $extraction
     * @return array{volume: int, value: float, source: string, ores: array}
     */
    public function real($extraction): array
    {
        if ($extraction instanceof MoonExtraction) {
            $value = (float) $extraction->display_estimated_value;
        } else {
            $base = (float) ($extraction->final_estimated_value
                ?: $extraction->estimated_value_at_arrival
                ?: $extraction->estimated_value_at_start
                ?: 0);
            $value = $extraction->is_jackpot && $base > 0 && !empty($extraction->ore_composition)
                ? $base * MoonOreHelper::calculateJackpotMultiplier($extraction->ore_composition)
                : $base;
        }

        [$ores, $volume] = self::composition($extraction->ore_composition);

        if (!$ores && $value <= 0) {
            $start = $extraction->extraction_start_time;
            $arrival = $extraction->chunk_arrival_time;
            if (!$start || !$arrival || $arrival->lte($start)) {
                return ['volume' => 0, 'value' => 0.0, 'source' => self::SOURCE_NONE, 'ores' => []];
            }

            return $this->planned(
                (int) $extraction->structure_id,
                $extraction->moon_id ? (int) $extraction->moon_id : null,
                ($arrival->getTimestamp() - $start->getTimestamp()) / 86400
            );
        }

        $valued = $ores ? $this->valuation->valueOfVolume($ores, $volume) : ['volume' => 0, 'ores' => []];

        return [
            'volume' => (int) $valued['volume'],
            'value' => $value,
            'source' => self::SOURCE_REAL,
            'ores' => $valued['ores'],
        ];
    }

    /**
     * What ore lines reprocess into, valued the way their refined value is.
     *
     * @param array<int, array{type_id: int, quantity: float|int}> $lines
     */
    public function materials(array $lines): array
    {
        return $this->valuation->materials($lines);
    }

    /**
     * The fitted yield bonus used for a refinery, in percent.
     */
    public function yieldBonus(int $structureId): float
    {
        return $this->yieldBonus[$structureId] ?? 0.0;
    }

    /**
     * Each refinery's newest real chunk with its ores on record and a start
     * and arrival to measure its growth by, live or archived. Cancelled ones
     * never grew a chunk.
     *
     * @param int[] $structureIds
     */
    protected function loadLatestChunks(array $structureIds): void
    {
        $candidates = [];

        $live = MoonExtraction::whereIn('structure_id', $structureIds)
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('ore_composition')
            ->whereNotNull('extraction_start_time')
            ->orderByDesc('chunk_arrival_time')
            ->get(['structure_id', 'extraction_start_time', 'chunk_arrival_time', 'ore_composition']);

        $archived = MoonExtractionHistory::whereIn('structure_id', $structureIds)
            ->whereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->whereNotNull('ore_composition')
            ->whereNotNull('extraction_start_time')
            ->orderByDesc('chunk_arrival_time')
            ->get(['structure_id', 'extraction_start_time', 'chunk_arrival_time', 'ore_composition']);

        foreach ($live->concat($archived) as $row) {
            if (!$row->chunk_arrival_time || !$row->extraction_start_time) {
                continue;
            }

            $hours = ($row->chunk_arrival_time->getTimestamp() - $row->extraction_start_time->getTimestamp()) / 3600;
            [$ores, $volume] = self::composition($row->ore_composition);
            if ($hours < 1 || !$ores || $volume <= 0) {
                continue;
            }

            $structureId = (int) $row->structure_id;
            if (isset($candidates[$structureId]) && $candidates[$structureId]['arrival'] >= $row->chunk_arrival_time->getTimestamp()) {
                continue;
            }

            $candidates[$structureId] = [
                'arrival' => $row->chunk_arrival_time->getTimestamp(),
                'ores' => $ores,
                'rate' => $volume / $hours,
            ];
        }

        foreach ($candidates as $structureId => $chunk) {
            $this->chunks[$structureId] = ['ores' => $chunk['ores'], 'rate' => $chunk['rate']];
        }
    }

    /**
     * A stored chunk composition as ore type => share of the chunk, and the
     * chunk's m³. Entries keep their type id, and older ones are keyed by it;
     * an entry without its m³ can't be measured and is left out.
     *
     * @param mixed $composition
     * @return array{0: array<int, float>, 1: int}
     */
    public static function composition($composition): array
    {
        if (is_string($composition)) {
            $composition = json_decode($composition, true);
        }
        if (!is_array($composition)) {
            return [[], 0];
        }

        $volumes = [];
        foreach ($composition as $key => $entry) {
            $typeId = is_array($entry) && isset($entry['type_id'])
                ? (int) $entry['type_id']
                : (is_numeric($key) ? (int) $key : 0);
            $m3 = is_array($entry) ? (float) ($entry['volume_m3'] ?? 0) : 0.0;

            if ($typeId > 0 && $m3 > 0) {
                $volumes[$typeId] = ($volumes[$typeId] ?? 0.0) + $m3;
            }
        }

        $total = array_sum($volumes);
        if ($total <= 0) {
            return [[], 0];
        }

        return [array_map(fn ($m3) => $m3 / $total, $volumes), (int) round($total)];
    }
}
