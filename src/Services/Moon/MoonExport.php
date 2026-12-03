<?php

namespace MiningManager\Services\Moon;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionHistory;
use MiningManager\Services\Configuration\SettingsManagerService;

/**
 * The Moon Owner Corporation's moons as one table: where each sits, what
 * holds it, what it is made of and what one extraction of it is worth.
 *
 * Values are refined, at 30 and 56 days, worked out by MoonValuation as the
 * simulator does. A refinery gets two sets, without a yield rig and with one,
 * so a director can see what a rig would add. A Metenox has no rig, so it
 * gets its bay value, the fuel over the same days and what is left.
 */
class MoonExport
{
    /** Extraction lengths valued, in days. */
    public const DAYS = [30, 56];

    /**
     * The yield rig the with-rig values assume where SeAT sees none fitted:
     * Tech I, the one most refineries are rigged with.
     */
    public const ASSUMED_YIELD_TIER = 1;

    /**
     * How far a structure can sit from a moon's surface and still be taken as
     * anchored on it. A structure at a moon sits a few thousand km off its
     * surface, and neighbouring moons are tens of thousands of km apart.
     */
    public const MOON_MATCH_METRES = 10000000;

    public const KIND_REFINERY = 'refinery';
    public const KIND_METENOX = 'metenox';

    /** @var SettingsManagerService */
    protected $settings;

    /** @var RefineryService */
    protected $refineries;

    /** @var MoonValuation */
    protected $valuation;

    /** @var MoonIncomeEstimate */
    protected $income;

    public function __construct(
        SettingsManagerService $settings,
        RefineryService $refineries,
        MoonValuation $valuation,
        MoonIncomeEstimate $income
    ) {
        $this->settings = $settings;
        $this->refineries = $refineries;
        $this->valuation = $valuation;
        $this->income = $income;
    }

    /**
     * Every moon row, with what the file needs to say about how it was
     * worked out.
     */
    public function build(bool $includeMetenox): array
    {
        $corporationId = $this->settings->getTaxProgramCorporationId();

        $result = [
            'corporation_id' => $corporationId,
            'corporation_name' => null,
            'include_metenox' => $includeMetenox,
            'days' => self::DAYS,
            'assumed_rig_tier' => self::ASSUMED_YIELD_TIER,
            'refining_efficiency' => round($this->valuation->refiningEfficiency() * 100, 1),
            'prices_updated_at' => $this->valuation->pricesUpdatedAt(),
            'generated_at' => Carbon::now(),
            'fuel' => null,
            'rows' => [],
        ];

        if (!$corporationId) {
            return $result;
        }

        $result['corporation_name'] = DB::table('corporation_infos')
            ->where('corporation_id', $corporationId)
            ->value('name');

        $structures = [];
        foreach ($this->refineries->refineriesForCorporation($corporationId) as $refinery) {
            $structures[(int) $refinery->structure_id] = [
                'kind' => self::KIND_REFINERY,
                'type_id' => (int) $refinery->type_id,
                'system_id' => (int) $refinery->system_id,
                'moon_id' => $refinery->moon_id ? (int) $refinery->moon_id : null,
            ];
        }

        if ($includeMetenox) {
            $drills = DB::table('corporation_structures')
                ->where('corporation_id', $corporationId)
                ->where('type_id', MetenoxCargoService::METENOX_TYPE_ID)
                ->get(['structure_id', 'type_id', 'system_id']);

            foreach ($drills as $drill) {
                $structures[(int) $drill->structure_id] = [
                    'kind' => self::KIND_METENOX,
                    'type_id' => (int) $drill->type_id,
                    'system_id' => (int) $drill->system_id,
                    'moon_id' => null,
                ];
            }

            $result['fuel'] = $this->metenoxFuel();
        }

        if (!$structures) {
            return $result;
        }

        $names = DB::table('universe_structures')
            ->whereIn('structure_id', array_keys($structures))
            ->pluck('name', 'structure_id');

        // A Metenox runs no extractions and a new refinery may not have run
        // one yet, so neither has a moon on record. Both are anchored on one,
        // and SeAT's copy of the corporation assets knows where.
        $unplaced = array_filter($structures, fn ($structure) => $structure['moon_id'] === null);
        foreach ($this->moonsFromAssets($unplaced) as $structureId => $moonId) {
            $structures[$structureId]['moon_id'] = $moonId;
        }

        $moonIds = array_values(array_unique(array_filter(array_column($structures, 'moon_id'))));
        $moons = $moonIds
            ? DB::table('moons')->whereIn('moon_id', $moonIds)->get()->keyBy(fn ($row) => (int) $row->moon_id)
            : collect();

        $systemIds = array_merge(
            array_column($structures, 'system_id'),
            $moons->pluck('system_id')->all()
        );
        $systems = DB::table('solar_systems')
            ->whereIn('system_id', array_values(array_unique(array_map('intval', $systemIds))))
            ->get(['system_id', 'name', 'region_id'])
            ->keyBy(fn ($row) => (int) $row->system_id);
        $regions = DB::table('regions')
            ->whereIn('region_id', $systems->pluck('region_id')->unique()->values()->all())
            ->pluck('name', 'region_id');
        $planets = $moons->isNotEmpty()
            ? DB::table('planets')->whereIn('planet_id', $moons->pluck('planet_id')->unique()->values()->all())->pluck('name', 'planet_id')
            : collect();

        $ores = $this->moonOres($moonIds);
        $oreTypes = [];
        foreach ($ores as $moonOres) {
            $oreTypes = array_merge($oreTypes, array_keys($moonOres));
        }
        $this->valuation->prepare(array_values(array_unique($oreTypes)));
        $oreNames = $oreTypes
            ? DB::table('invTypes')->whereIn('typeID', array_values(array_unique($oreTypes)))->pluck('typeName', 'typeID')
            : collect();

        $refineryIds = array_keys(array_filter($structures, fn ($structure) => $structure['kind'] === self::KIND_REFINERY));
        $rigs = $this->yieldRigs($refineryIds, $structures);

        foreach ($structures as $structureId => $structure) {
            $moon = $structure['moon_id'] ? ($moons[$structure['moon_id']] ?? null) : null;
            $system = $systems[$moon->system_id ?? $structure['system_id']] ?? null;
            $moonOres = $moon ? ($ores[(int) $moon->moon_id] ?? []) : [];

            $row = [
                'kind' => $structure['kind'],
                'structure_id' => $structureId,
                'structure' => $names[$structureId] ?? ('Structure ' . $structureId),
                'structure_type' => $this->typeName($structure['type_id']),
                'region' => $system ? ($regions[$system->region_id] ?? null) : null,
                'system' => $system->name ?? null,
                'planet' => $moon ? ($planets[$moon->planet_id] ?? null) : null,
                'moon' => $moon && (int) $moon->orbit_index > 0 ? 'Moon ' . (int) $moon->orbit_index : null,
                'moon_name' => $moon->name ?? null,
                'moon_id' => $moon ? (int) $moon->moon_id : null,
                'celestial_index' => $moon ? (int) $moon->celestial_index : null,
                'orbit_index' => $moon ? (int) $moon->orbit_index : null,
                'scanned' => !empty($moonOres),
                'composition' => $this->composition($moonOres, $oreNames),
                'rig' => null,
                'value' => array_fill_keys(self::DAYS, null),
                'value_with_rig' => array_fill_keys(self::DAYS, null),
                'fuel' => array_fill_keys(self::DAYS, null),
                'profit' => array_fill_keys(self::DAYS, null),
            ];

            if ($structure['kind'] === self::KIND_REFINERY) {
                $row['rig'] = $rigs[$structureId];
            }

            if ($moonOres) {
                foreach (self::DAYS as $days) {
                    if ($structure['kind'] === self::KIND_METENOX) {
                        $row['value'][$days] = $this->valuation->metenox($moonOres, $days)['value'];
                        $fuel = $result['fuel']['isk'][$days] ?? null;
                        $row['fuel'][$days] = $fuel;
                        $row['profit'][$days] = $fuel === null ? null : $row['value'][$days] - $fuel;
                    } else {
                        $row['value'][$days] = $this->valuation->value($moonOres, $days)['refined'];
                        $row['value_with_rig'][$days] = $this->valuation->value($moonOres, $days, $row['rig']['valued_bonus'])['refined'];
                    }
                }
            } elseif ($structure['kind'] === self::KIND_METENOX) {
                // Fuel is burnt whatever the moon holds, so it is shown even
                // when there is no scan to value the bay from.
                foreach (self::DAYS as $days) {
                    $row['fuel'][$days] = $result['fuel']['isk'][$days] ?? null;
                }
            }

            $result['rows'][] = $row;
        }

        usort($result['rows'], fn ($a, $b) => [
            $a['region'] ?? "\u{10FFFF}", $a['system'] ?? "\u{10FFFF}", $a['celestial_index'] ?? PHP_INT_MAX, $a['orbit_index'] ?? PHP_INT_MAX, $a['kind'], $a['structure'],
        ] <=> [
            $b['region'] ?? "\u{10FFFF}", $b['system'] ?? "\u{10FFFF}", $b['celestial_index'] ?? PHP_INT_MAX, $b['orbit_index'] ?? PHP_INT_MAX, $b['kind'], $b['structure'],
        ]);

        return $result;
    }

    /**
     * The moon each structure sits on, from the structure's own row in the
     * corporation assets: SeAT keeps the celestial it is at as map_id, and
     * failing that its position, from which the nearest moon is taken.
     * universe_structures has a position too, but SeAT leaves it at 0, 0, 0
     * for many structures, so it is only used when it is set. Left out when
     * nothing places the structure or no moon is close enough.
     *
     * @param array<int, array> $structures structure_id => kind, type_id, system_id, moon_id
     * @return array<int, int> structure_id => moon_id
     */
    protected function moonsFromAssets(array $structures): array
    {
        if (!$structures) {
            return [];
        }

        $ids = array_keys($structures);
        $assets = DB::table('corporation_assets')
            ->whereIn('item_id', $ids)
            ->get(['item_id', 'map_id', 'x', 'y', 'z'])
            ->keyBy(fn ($row) => (int) $row->item_id);

        $mapIds = $assets->pluck('map_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $knownMoons = $mapIds
            ? array_flip(DB::table('moons')->whereIn('moon_id', $mapIds)->pluck('moon_id')->map(fn ($id) => (int) $id)->all())
            : [];

        $found = [];
        $positions = [];
        foreach ($ids as $structureId) {
            $asset = $assets[$structureId] ?? null;
            if ($asset && $asset->map_id && isset($knownMoons[(int) $asset->map_id])) {
                $found[$structureId] = (int) $asset->map_id;
            } elseif ($asset && self::isPosition($asset)) {
                $positions[$structureId] = $asset;
            }
        }

        $unpositioned = array_diff($ids, array_keys($found), array_keys($positions));
        if ($unpositioned) {
            $universe = DB::table('universe_structures')
                ->whereIn('structure_id', array_values($unpositioned))
                ->get(['structure_id', 'x', 'y', 'z']);
            foreach ($universe as $row) {
                if (self::isPosition($row)) {
                    $positions[(int) $row->structure_id] = $row;
                }
            }
        }

        return $found + $this->nearestMoons(array_intersect_key($structures, $positions), $positions);
    }

    /** A position SeAT actually filled in, rather than its 0, 0, 0. */
    protected static function isPosition(object $row): bool
    {
        return $row->x !== null && $row->y !== null && $row->z !== null
            && ((float) $row->x !== 0.0 || (float) $row->y !== 0.0 || (float) $row->z !== 0.0);
    }

    /**
     * The nearest moon to each position, when one is close enough.
     *
     * @param array<int, array> $structures structure_id => kind, type_id, system_id, moon_id
     * @param array<int, object> $positions structure_id => row with x, y, z
     * @return array<int, int> structure_id => moon_id
     */
    protected function nearestMoons(array $structures, array $positions): array
    {
        $bySystem = [];
        foreach ($structures as $structureId => $structure) {
            if (isset($positions[$structureId])) {
                $bySystem[$structure['system_id']][] = $structureId;
            }
        }

        if (!$bySystem) {
            return [];
        }

        $moons = DB::table('moons')
            ->whereIn('system_id', array_keys($bySystem))
            ->get(['moon_id', 'system_id', 'x', 'y', 'z', 'radius'])
            ->groupBy('system_id');

        $found = [];
        foreach ($bySystem as $systemId => $structureIds) {
            foreach ($structureIds as $structureId) {
                $at = $positions[$structureId];
                $best = null;
                $bestGap = null;

                foreach ($moons[$systemId] ?? [] as $moon) {
                    $gap = sqrt(
                        ((float) $at->x - (float) $moon->x) ** 2
                        + ((float) $at->y - (float) $moon->y) ** 2
                        + ((float) $at->z - (float) $moon->z) ** 2
                    ) - (float) $moon->radius;

                    if ($bestGap === null || $gap < $bestGap) {
                        $best = (int) $moon->moon_id;
                        $bestGap = $gap;
                    }
                }

                if ($best !== null && $bestGap <= self::MOON_MATCH_METRES) {
                    $found[$structureId] = $best;
                }
            }
        }

        return $found;
    }

    /**
     * Each refinery's yield rig: what SeAT sees fitted, and the bonus the
     * with-rig values use.
     *
     * Read from the rig slots in SeAT's copy of the assets. Without those, a
     * Tatara's last chunk still tells, because its one rig sets both the
     * yield and the timers EVE gave that chunk; an Athanor's timers come from
     * its Stability rig, which says nothing about its Efficiency rig.
     *
     * @param int[] $refineryIds
     * @param array<int, array> $structures
     * @return array<int, array{fitted: string, fitted_name: ?string, valued_name: string, valued_bonus: float, assumed: bool}>
     */
    protected function yieldRigs(array $refineryIds, array $structures): array
    {
        if (!$refineryIds) {
            return [];
        }

        $visible = $this->refineries->assetsVisible($refineryIds);
        $fitted = $this->refineries->fittedRigSummary($refineryIds);
        $rigs = [];

        foreach ($refineryIds as $structureId) {
            $hull = $structures[$structureId]['type_id'];
            $kind = $hull === RefineryService::TATARA ? MoonDrillingRigs::PROFICIENCY : MoonDrillingRigs::EFFICIENCY;
            $tier = null;

            if ($visible[$structureId] ?? false) {
                $tier = (int) ($fitted[$structureId]['yield_tier'] ?? 0);
            } elseif ($hull === RefineryService::TATARA) {
                $tier = $this->tierFromLastChunk($structureId);
            }

            $valuedTier = $tier ?: self::ASSUMED_YIELD_TIER;
            $valuedType = MoonDrillingRigs::typeFor($kind, $valuedTier);

            $rigs[$structureId] = [
                'fitted' => $tier === null ? 'unknown' : ($tier > 0 ? 'yes' : 'no'),
                'fitted_name' => $tier ? MoonDrillingRigs::RIGS[MoonDrillingRigs::typeFor($kind, $tier)]['name'] : null,
                'valued_name' => MoonDrillingRigs::RIGS[$valuedType]['name'],
                'valued_bonus' => MoonDrillingRigs::YIELD_BONUS[$valuedTier],
                'assumed' => !$tier,
            ];
        }

        return $rigs;
    }

    protected function tierFromLastChunk(int $structureId): ?int
    {
        try {
            $latest = MoonExtraction::where('structure_id', $structureId)
                ->whereNotNull('natural_decay_time')
                ->orderByDesc('chunk_arrival_time')
                ->first()
                ?? MoonExtractionHistory::where('structure_id', $structureId)
                    ->whereNotNull('natural_decay_time')
                    ->orderByDesc('chunk_arrival_time')
                    ->first();

            return $latest ? $latest->timerRigTier() : null;
        } catch (\Throwable $e) {
            Log::warning('Mining Manager: could not read a refinery\'s last chunk for the moon export', [
                'structure_id' => $structureId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * A Metenox's fuel over each extraction length, from Structure Manager
     * through Manager Core, and why there is none when there is none.
     *
     * @return array{status: string, isk: array<int, ?float>, blocks: array<int, int>, magmatic_gas: array<int, int>}
     */
    protected function metenoxFuel(): array
    {
        $fuel = ['status' => 'priced', 'isk' => [], 'blocks' => [], 'magmatic_gas' => []];

        foreach (self::DAYS as $days) {
            $estimate = $this->income->fuel(MetenoxCargoService::METENOX_TYPE_ID, ['metenox_moon_drill'], $days * 24);

            if ($estimate === null) {
                $fuel['status'] = 'unavailable';
            } elseif (empty($estimate['pricing']['enabled'])) {
                $fuel['status'] = $fuel['status'] === 'priced' ? 'disabled' : $fuel['status'];
            } elseif (!isset($estimate['isk'])) {
                $fuel['status'] = $fuel['status'] === 'priced' ? 'unpriced' : $fuel['status'];
            }

            $fuel['isk'][$days] = $estimate !== null && isset($estimate['isk']) && !empty($estimate['pricing']['enabled'])
                ? (float) $estimate['isk']
                : null;
            $fuel['blocks'][$days] = (int) ($estimate['blocks'] ?? 0);
            $fuel['magmatic_gas'][$days] = (int) ($estimate['magmatic_gas'] ?? 0);
        }

        return $fuel;
    }

    /**
     * @param int[] $moonIds
     * @return array<int, array<int, float>> moon_id => [ore type => share of the moon]
     */
    protected function moonOres(array $moonIds): array
    {
        if (!$moonIds) {
            return [];
        }

        $ores = [];
        foreach (DB::table('universe_moon_contents')->whereIn('moon_id', $moonIds)->get(['moon_id', 'type_id', 'rate']) as $row) {
            $ores[(int) $row->moon_id][(int) $row->type_id] = (float) $row->rate;
        }

        return $ores;
    }

    /**
     * @param array<int, float> $ores
     * @param \Illuminate\Support\Collection $names
     * @return array<int, array{name: string, percent: float}> richest first
     */
    protected function composition(array $ores, $names): array
    {
        arsort($ores);

        $lines = [];
        foreach ($ores as $typeId => $share) {
            $lines[] = [
                'name' => (string) ($names[$typeId] ?? ('Type ' . $typeId)),
                'percent' => round($share * 100, 1),
            ];
        }

        return $lines;
    }

    protected function typeName(int $typeId): string
    {
        return match ($typeId) {
            RefineryService::ATHANOR => 'Athanor',
            RefineryService::TATARA => 'Tatara',
            MetenoxCargoService::METENOX_TYPE_ID => 'Metenox Moon Drill',
            default => 'Type ' . $typeId,
        };
    }
}
