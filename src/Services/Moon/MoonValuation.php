<?php

namespace MiningManager\Services\Moon;

use Illuminate\Support\Facades\DB;
use MiningManager\Services\Configuration\SettingsManagerService;
use MiningManager\Services\ReprocessingRegistry;
use MiningManager\Services\TypeIdRegistry;

/**
 * Values moon ore from the price cache alone.
 *
 * The simulator used to ask the price provider for every ore each time
 * someone pressed Simulate, which with Janice meant a live request per ore,
 * and valuing every scanned moon that way would be thousands of requests.
 * The scheduled price refresh already keeps mining_price_cache current, so
 * everything here reads that and nothing else.
 */
class MoonValuation
{
    /**
     * @var SettingsManagerService
     */
    protected $settings;

    /**
     * @var array<int, bool> ore types already loaded
     */
    protected $prepared = [];

    /**
     * @var array<int, string>
     */
    protected $names = [];

    /**
     * @var array<int, float> m³ per unit
     */
    protected $unitVolumes = [];

    /**
     * @var array<int, float> ISK per unit of ore
     */
    protected $orePrices = [];

    /**
     * @var array<int, float> ISK per unit of ore once reprocessed
     */
    protected $refinedPerUnit = [];

    /**
     * @var array<int, int[]> ore type => materials it reprocesses into that have no price
     */
    protected $unpricedMaterials = [];

    /**
     * @var array<int, array<int, int>> ore type => [material type => quantity per portion]
     */
    protected $yields = [];

    /**
     * @var array<int, int> ore type => units in one reprocessing portion
     */
    protected $portions = [];

    /**
     * @var array<int, float> ISK per unit of a reprocessed material
     */
    protected $materialPrices = [];

    public function __construct(SettingsManagerService $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Load names, volumes, prices and reprocessing yields for these ore types.
     * Types loaded before are skipped, so calling it again is cheap.
     *
     * @param int[] $oreTypeIds
     */
    public function prepare(array $oreTypeIds): void
    {
        $typeIds = array_values(array_diff(
            array_unique(array_map('intval', $oreTypeIds)),
            array_keys($this->prepared)
        ));

        if (empty($typeIds)) {
            return;
        }

        $portionSizes = [];
        foreach ($this->loadTypes($typeIds) as $type) {
            $typeId = (int) $type->typeID;
            $this->names[$typeId] = (string) $type->typeName;
            // The simulator has always assumed 16 m³ when the SDE gives no volume.
            $this->unitVolumes[$typeId] = (float) ($type->volume ?: 16);
            $portionSizes[$typeId] = (int) ($type->portionSize ?: 100);
        }

        $minerals = $this->loadMinerals($typeIds);

        $priceIds = $typeIds;
        foreach ($minerals as $yields) {
            $priceIds = array_merge($priceIds, array_keys($yields));
        }
        $prices = $this->loadPrices(array_values(array_unique(array_map('intval', $priceIds))));
        $efficiency = $this->refiningEfficiency();

        foreach ($typeIds as $typeId) {
            $this->prepared[$typeId] = true;
            $this->yields[$typeId] = $minerals[$typeId] ?? [];
            $this->portions[$typeId] = $portionSizes[$typeId] ?? 100;

            foreach ($this->yields[$typeId] as $materialId => $quantity) {
                if (isset($prices[(int) $materialId])) {
                    $this->materialPrices[(int) $materialId] = $prices[(int) $materialId];
                }
            }

            if (isset($prices[$typeId])) {
                $this->orePrices[$typeId] = $prices[$typeId];
            }

            // The arithmetic of ReprocessingRegistry::calculateRefinedValue,
            // done once per ore type instead of once per moon. A material with
            // no price adds nothing, which leaves the refined value short, so it
            // is remembered and named rather than passed over.
            $perPortion = 0.0;
            foreach ($minerals[$typeId] ?? [] as $mineralId => $yield) {
                if (!isset($prices[(int) $mineralId])) {
                    $this->unpricedMaterials[$typeId][] = (int) $mineralId;
                }
                $perPortion += $yield * $efficiency * ($prices[(int) $mineralId] ?? 0.0);
            }
            $this->refinedPerUnit[$typeId] = $perPortion / ($portionSizes[$typeId] ?? 100);
        }

        $this->loadMaterialNames();
    }

    /**
     * Names for the unpriced materials, so a notice can say which one is missing.
     */
    protected function loadMaterialNames(): void
    {
        $missing = [];
        foreach ($this->unpricedMaterials as $materials) {
            foreach ($materials as $materialId) {
                if (!isset($this->names[$materialId])) {
                    $missing[$materialId] = true;
                }
            }
        }

        if (empty($missing)) {
            return;
        }

        foreach ($this->loadTypes(array_keys($missing)) as $type) {
            $this->names[(int) $type->typeID] = (string) $type->typeName;
        }
    }

    /**
     * Value one extraction.
     *
     * A yield rig's bonus, in percent, scales the volume. Only the simulator
     * passes one: Find Moons and the quality ratings value the moon itself,
     * and a rig belongs to the refinery, not the moon.
     *
     * @param array<int, float> $ores ore type => share of the moon, 0.46 for 46%
     * @param int $days extraction length
     * @param float $yieldBonus a Moon Drilling Efficiency or Proficiency rig's bonus, 2.4 for +2.4%
     * @return array{share: float, rate: int, volume: int, raw: float, refined: float, ores: array, unpriced: string[], unpriced_materials: string[]}
     */
    public function value(array $ores, int $days, float $yieldBonus = 0.0): array
    {
        $share = (float) array_sum($ores);
        $yieldFactor = 1 + max(0.0, $yieldBonus) / 100;
        $volume = (int) round(MoonChunkModel::volume($share, $days) * $yieldFactor);

        return [
            'share' => $share,
            'rate' => (int) round(MoonChunkModel::ratePerHour($share) * $yieldFactor),
        ] + $this->valueOfVolume($ores, $volume);
    }

    /**
     * Value a chunk of a known size: each ore takes its share of $volume.
     *
     * value() works the size out from the chunk model. A chunk that really
     * arrived has its size on record, so a projection from one starts here.
     *
     * @param array<int, float> $ores ore type => share of the chunk
     * @return array{volume: int, raw: float, refined: float, ores: array, unpriced: string[], unpriced_materials: string[]}
     */
    public function valueOfVolume(array $ores, int $volume): array
    {
        $this->prepare(array_keys($ores));

        $lines = [];
        $raw = 0.0;
        $refined = 0.0;
        $unpriced = [];
        $unpricedMaterials = [];

        foreach ($ores as $typeId => $oreShare) {
            $typeId = (int) $typeId;

            // An ore the SDE does not know has no volume to measure it by, and
            // the simulator has always left those out.
            if (!isset($this->unitVolumes[$typeId])) {
                continue;
            }

            $oreVolume = $volume * $oreShare;
            $quantity = floor($oreVolume / $this->unitVolumes[$typeId]);

            if (!isset($this->orePrices[$typeId])) {
                $unpriced[] = $this->names[$typeId];
            }

            foreach ($this->unpricedMaterials[$typeId] ?? [] as $materialId) {
                $unpricedMaterials[$materialId] = $this->names[$materialId] ?? ('Type ' . $materialId);
            }

            $lineValue = $quantity * ($this->orePrices[$typeId] ?? 0.0);
            $lineRefined = $quantity * ($this->refinedPerUnit[$typeId] ?? 0.0);

            $raw += $lineValue;
            $refined += $lineRefined;

            $lines[] = [
                'type_id' => $typeId,
                'ore_name' => $this->names[$typeId],
                'share' => (float) $oreShare,
                'volume' => $oreVolume,
                'quantity' => $quantity,
                'unit_price' => $this->orePrices[$typeId] ?? 0.0,
                'value' => $lineValue,
                'refined_value' => $lineRefined,
            ];
        }

        return [
            'volume' => $volume,
            'raw' => $raw,
            'refined' => $refined,
            'ores' => $lines,
            'unpriced' => $unpriced,
            'unpriced_materials' => array_values($unpricedMaterials),
        ];
    }

    /**
     * What ore lines from value() reprocess into, at the Pricing tab's
     * refining efficiency: the same arithmetic as their refined value, so the
     * two always agree.
     *
     * @param array<int, array{type_id: int, quantity: float|int}> $lines
     * @return array<int, array{type_id: int, name: string, quantity: float, value: float}> material type => line
     */
    public function materials(array $lines): array
    {
        $this->prepare(array_column($lines, 'type_id'));
        $efficiency = $this->refiningEfficiency();

        $amounts = [];
        foreach ($lines as $line) {
            $typeId = (int) $line['type_id'];
            $portions = (float) $line['quantity'] / ($this->portions[$typeId] ?? 100);
            foreach ($this->yields[$typeId] ?? [] as $materialId => $perPortion) {
                $amounts[(int) $materialId] = ($amounts[(int) $materialId] ?? 0.0) + $portions * $perPortion * $efficiency;
            }
        }

        $missing = array_diff(array_keys($amounts), array_keys($this->names));
        if ($missing) {
            foreach ($this->loadTypes(array_values($missing)) as $type) {
                $this->names[(int) $type->typeID] = (string) $type->typeName;
            }
        }

        $materials = [];
        foreach ($amounts as $materialId => $amount) {
            $materials[$materialId] = [
                'type_id' => $materialId,
                'name' => $this->names[$materialId] ?? ('Type ' . $materialId),
                'quantity' => $amount,
                'value' => $amount * ($this->materialPrices[$materialId] ?? 0.0),
            ];
        }

        return $materials;
    }

    /**
     * What a Metenox Moon Drill on this moon would put in its bay over $days.
     *
     * The drill takes ore out at the same rate as a refinery's extraction and
     * reprocesses it on the spot at 40%, and only the moon materials are kept:
     * the standard minerals moon ore also holds never reach the bay. No rig
     * fits a Metenox, so there is no yield bonus.
     *
     * @param array<int, float> $ores ore type => share of the moon, 0.46 for 46%
     * @return array{volume: int, value: float, materials: array, unpriced: string[]}
     */
    public function metenox(array $ores, int $days): array
    {
        $this->prepare(array_keys($ores));

        $volume = MoonChunkModel::volume((float) array_sum($ores), $days);
        $keep = array_flip(TypeIdRegistry::getAllMoonMaterials());

        $amounts = [];
        foreach ($ores as $typeId => $oreShare) {
            $typeId = (int) $typeId;
            if (!isset($this->unitVolumes[$typeId])) {
                continue;
            }

            $portions = floor($volume * $oreShare / $this->unitVolumes[$typeId]) / ($this->portions[$typeId] ?? 100);

            foreach ($this->yields[$typeId] ?? [] as $materialId => $perPortion) {
                if (isset($keep[(int) $materialId])) {
                    $amounts[(int) $materialId] = ($amounts[(int) $materialId] ?? 0.0)
                        + $portions * $perPortion * MetenoxCargoService::REPROCESSING_YIELD;
                }
            }
        }

        $names = [];
        foreach ($this->loadTypes(array_keys($amounts)) as $type) {
            $names[(int) $type->typeID] = (string) $type->typeName;
        }

        $materials = [];
        $value = 0.0;
        $unpriced = [];
        foreach ($amounts as $materialId => $amount) {
            $quantity = (int) floor($amount);
            $price = $this->materialPrices[$materialId] ?? null;
            if ($price === null) {
                $unpriced[] = $names[$materialId] ?? ('Type ' . $materialId);
            }

            $lineValue = $quantity * ($price ?? 0.0);
            $value += $lineValue;
            $materials[] = [
                'type_id' => $materialId,
                'name' => $names[$materialId] ?? ('Type ' . $materialId),
                'quantity' => $quantity,
                'unit_price' => $price ?? 0.0,
                'value' => $lineValue,
            ];
        }

        usort($materials, fn ($a, $b) => $b['value'] <=> $a['value']);

        return [
            'volume' => $volume,
            'value' => $value,
            'materials' => $materials,
            'unpriced' => $unpriced,
        ];
    }

    /**
     * Reprocessing yield as a fraction, from the Pricing tab's refining efficiency.
     */
    public function refiningEfficiency(): float
    {
        $value = (float) ($this->settings->getPricingSettings()['refining_efficiency'] ?? 87.5);

        if ($value > 1) {
            $value = $value / 100;
        }

        return max(0.0, min(1.0, $value));
    }

    /**
     * When the price cache was last written, or null when it is empty.
     */
    public function pricesUpdatedAt(): ?string
    {
        $latest = DB::table('mining_price_cache')->max('cached_at');

        return $latest === null ? null : (string) $latest;
    }

    /**
     * Changes whenever anything behind a value changes: the prices, the
     * settings that choose and reprocess them, or the extraction model.
     */
    public function fingerprint(): string
    {
        $pricing = $this->settings->getPricingSettings();

        return md5(json_encode([
            $this->pricesUpdatedAt(),
            $pricing['price_type'] ?? 'sell',
            $this->refiningEfficiency(),
            (int) ($this->settings->getGeneralSettings()['default_region_id'] ?? 10000002),
            MoonChunkModel::ratePerHour(1.0),
            MoonChunkModel::ratePerHour(0.5),
        ]));
    }

    /**
     * @param int[] $typeIds
     * @return iterable<object> rows with typeID, typeName, volume, portionSize
     */
    protected function loadTypes(array $typeIds): iterable
    {
        return DB::table('invTypes')
            ->whereIn('typeID', $typeIds)
            ->get(['typeID', 'typeName', 'volume', 'portionSize']);
    }

    /**
     * @param int[] $typeIds
     * @return array<int, array<int, int>> ore type => [mineral type => quantity per portion]
     */
    protected function loadMinerals(array $typeIds): array
    {
        return ReprocessingRegistry::getBatchMinerals($typeIds);
    }

    /**
     * Cached price per type from the configured price column. A row for the
     * configured region wins; failing that, the latest row from any region, so
     * a region setting that differs from the one the refresh writes still
     * finds a price.
     *
     * @param int[] $typeIds
     * @return array<int, float>
     */
    protected function loadPrices(array $typeIds): array
    {
        if (empty($typeIds)) {
            return [];
        }

        $column = match ($this->settings->getPricingSettings()['price_type'] ?? 'sell') {
            'buy' => 'buy_price',
            'average' => 'average_price',
            default => 'sell_price',
        };
        $regionId = (int) ($this->settings->getGeneralSettings()['default_region_id'] ?? 10000002);

        $rows = DB::table('mining_price_cache')
            ->whereIn('type_id', $typeIds)
            ->where($column, '>', 0)
            ->orderBy('cached_at')
            ->get(['type_id', 'region_id', $column . ' as price']);

        $inRegion = [];
        $anyRegion = [];
        foreach ($rows as $row) {
            $typeId = (int) $row->type_id;
            if ((int) $row->region_id === $regionId) {
                $inRegion[$typeId] = (float) $row->price;
            }
            $anyRegion[$typeId] = (float) $row->price;
        }

        return $inRegion + $anyRegion;
    }
}
