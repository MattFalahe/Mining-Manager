<?php

namespace MiningManager\Http\Controllers;

use Illuminate\Http\Request;
use Seat\Web\Http\Controllers\Controller;
use MiningManager\Services\Analytics\MiningAnalyticsService;
use MiningManager\Services\Moon\MoonAnalyticsService;
use MiningManager\Services\Moon\TimezoneHistory;
use MiningManager\Services\Moon\TimezoneWindows;
use MiningManager\Models\MiningLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use MiningManager\Http\Controllers\Concerns\GuardsDataExport;
use MiningManager\Services\Analytics\ChartFilter;
use MiningManager\Services\Analytics\Players;
use MiningManager\Services\Tax\Concerns\ResolvesCharacterOwnership;
use MiningManager\Services\Tax\ClassificationEpoch;

class AnalyticsController extends Controller
{
    use GuardsDataExport;

    // Same helper the payment matcher uses to decide which characters belong to
    // one player. Charts ask the same question, and two answers to it would
    // eventually disagree.
    use ResolvesCharacterOwnership;

    /**
     * Analytics service
     *
     * @var MiningAnalyticsService
     */
    protected $analyticsService;

    /**
     * Constructor
     *
     * @param MiningAnalyticsService $analyticsService
     */
    public function __construct(MiningAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;

        // Moon managers plan moon pulls without being directors, and Moon
        // Analytics is what they plan with, so they get that one page. The
        // sidebar sends everyone to the overview, which lands a moon manager
        // on Moon Analytics instead. Every other Analytics route keeps its
        // director-only can: middleware. The OR cannot be a single can:, so
        // it is enforced here, the same way the Moon Planner does it.
        $this->middleware(function ($request, $next) {
            $user = auth()->user();

            if ($user && $user->can('mining-manager.director')) {
                return $next($request);
            }

            if ($user && $user->can('mining-manager.moon_manager')) {
                return $request->routeIs('mining-manager.analytics.moons')
                    ? $next($request)
                    : redirect()->route('mining-manager.analytics.moons');
            }

            abort(403, 'You need the Director or Moon Manager role to open Analytics.');
        })->only(['index', 'moons']);
    }

    /**
     * Extract corporation filter from request.
     * Returns null for "all corporations", or the corporation_id integer.
     *
     * With no corporation_id in the query at all - a first visit, or a link
     * from elsewhere - this defaults to the viewer's own corporation rather
     * than every corporation on the install. Analytics opened on "All
     * Corporations" mixes other people's mining into every chart and total,
     * which is almost never the question being asked.
     *
     * has() rather than filled() is the important part: an empty
     * corporation_id means the viewer deliberately chose All Corporations, and
     * that has to survive. Treating empty as "no preference" would snap the
     * dropdown back on every submit and make All Corporations unselectable.
     *
     * The default only applies when the viewer's corporation is actually in
     * the list offered by the dropdown. Filtering to a corporation that is not
     * an option would leave the select showing "All Corporations" while the
     * page silently filtered to something else.
     *
     * @param  Request  $request
     * @param  \Illuminate\Support\Collection|array|null  $available  Corporations the page offers
     * @return int|null
     */
    protected function getCorporationFilter(Request $request, $available = null): ?int
    {
        if ($request->has('corporation_id')) {
            $corpId = $request->input('corporation_id');

            return $corpId ? (int) $corpId : null;
        }

        $userCorporationId = $this->getUserCorporationId();

        if (!$userCorporationId) {
            return null;
        }

        $available = $available ?? $this->analyticsService->getCorporationsWithData();
        $keys = $available instanceof \Illuminate\Support\Collection
            ? $available->keys()->all()
            : array_keys((array) $available);

        // Loose comparison on purpose: these ids arrive as ints from the
        // affiliation lookup and as string keys off a plucked collection.
        return in_array($userCorporationId, $keys) ? (int) $userCorporationId : null;
    }

    /**
     * Get the user's own corporation ID from their main character.
     *
     * @return int|null
     */
    protected function getUserCorporationId(): ?int
    {
        $user = auth()->user();
        if (!$user || !$user->main_character_id) {
            return null;
        }

        return DB::table('character_affiliations')
            ->where('character_id', $user->main_character_id)
            ->value('corporation_id');
    }

    /**
     * Display analytics overview
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'corporation_id' => 'nullable|integer',
            'group_by' => 'nullable|in:account,character',
            'ore_category' => 'nullable|string|max:50',
        ]);

        try {
            $features = app(\MiningManager\Services\Configuration\SettingsManagerService::class)->getFeatureFlags();
            if (!($features['enable_analytics'] ?? true)) {
                return redirect()->route('mining-manager.dashboard')
                    ->with('warning', 'This feature is currently disabled. Enable it in Settings > Features.');
            }

            // Get date range from request or default to last 30 days
            $startDate = $request->input('start_date')
                ? Carbon::parse($request->input('start_date'))
                : Carbon::now()->subDays(30);

            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))
                : Carbon::now();

            // Get group_by and ore_category params
            $groupBy = $request->input('group_by', 'account');
            $oreCategory = $request->input('ore_category');

            // Corporation filter
            $corporations = $this->analyticsService->getCorporationsWithData();
            $corporationId = $this->getCorporationFilter($request, $corporations);
            $userCorporationId = $this->getUserCorporationId();

            // Get top miners based on grouping
            $topMiners = $groupBy === 'character'
                ? $this->analyticsService->getTopMiners($startDate, $endDate, 20, $corporationId)
                : $this->analyticsService->getTopMinersByAccount($startDate, $endDate, 20, $corporationId);

            // Get analytics data
            $analytics = [
                'total_volume' => $this->analyticsService->getTotalVolume($startDate, $endDate, $corporationId),
                'total_value' => $this->analyticsService->getTotalValue($startDate, $endDate, $corporationId),
                'unique_miners' => $this->analyticsService->getUniquePlayerCount($startDate, $endDate, $corporationId),
                'top_miners' => $topMiners,
                'ore_breakdown' => $this->analyticsService->getOreBreakdown($startDate, $endDate, $oreCategory, $corporationId),
                'system_breakdown' => $this->analyticsService->getSystemBreakdown($startDate, $endDate, $corporationId),
                'daily_trends' => $this->analyticsService->getDailyTrends($startDate, $endDate, $corporationId),
            ];

            return view('mining-manager::analytics.index', compact(
                'analytics', 'startDate', 'endDate', 'groupBy', 'oreCategory',
                'corporationId', 'corporations', 'userCorporationId'
            ));
        } catch (\Exception $e) {
            Log::error('Mining Manager: Analytics error: ' . $e->getMessage());
            return back()->with('error', 'An error occurred loading analytics data.');
        }
    }

    /**
     * Display charts page
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function charts(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'corporation_id' => 'nullable|integer',
            'moon_source' => 'nullable|in:' . implode(',', ChartFilter::MOON_SOURCES),
            'ore_category' => 'nullable|in:' . implode(',', array_keys(ChartFilter::ORE_CATEGORIES)),
            'player_id' => 'nullable|integer',
        ]);

        try {
            $startDate = $request->input('start_date')
                ? Carbon::parse($request->input('start_date'))
                : Carbon::now()->subDays(30);

            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))
                : Carbon::now();

            // Corporation filter
            $corporations = $this->analyticsService->getCorporationsWithData();
            $corporationId = $this->getCorporationFilter($request, $corporations);
            $userCorporationId = $this->getUserCorporationId();

            $settings = app(\MiningManager\Services\Configuration\SettingsManagerService::class);
            $moonOwnerCorporationId = (int) $settings->getSetting('general.moon_owner_corporation_id') ?: null;

            // A player is picked by their main, and the filter wants every
            // character they mine on. Same resolution the payment matcher uses.
            $playerId = $request->input('player_id') ? (int) $request->input('player_id') : null;
            $playerCharacterIds = $playerId ? $this->getCharacterIdsForUserOf($playerId) : [];

            $filter = new ChartFilter(
                (string) $request->input('moon_source', ChartFilter::MOON_ALL),
                $request->input('ore_category'),
                $playerCharacterIds,
                $moonOwnerCorporationId
            );

            // Get chart data
            $chartData = [
                'mining_trends' => $this->analyticsService->getMiningTrendData($startDate, $endDate, $corporationId, $filter),
                'ore_distribution' => $this->analyticsService->getOreDistributionData($startDate, $endDate, $corporationId, $filter),
                'miner_activity' => $this->analyticsService->getMinerActivityData($startDate, $endDate, $corporationId, $filter),
                'system_activity' => $this->analyticsService->getSystemActivityData($startDate, $endDate, $corporationId, $filter),
                'heatmap' => $this->analyticsService->getHeatmapData($startDate, $endDate, $corporationId, $filter),
            ];

            // Who to offer in the player picker. Deliberately unfiltered, so
            // choosing a player never removes them from the list they were
            // chosen from, and choosing "my moons" does not hide everybody who
            // only mines belts.
            $playerOptions = $this->analyticsService
                ->getTopMinersByAccount($startDate, $endDate, 500, $corporationId);

            // Mining before the classification cutover carries the flags it was
            // billed on, right or wrong. A chart reading those flags says so
            // rather than quietly averaging the two eras together.
            $classificationCutover = $filter->dependsOnClassification()
                ? ClassificationEpoch::get()
                : null;

            return view('mining-manager::analytics.charts', array_merge(compact(
                'chartData', 'startDate', 'endDate',
                'corporationId', 'corporations', 'userCorporationId',
                'filter', 'playerOptions', 'playerId', 'classificationCutover'
            ), ['features' => $settings->getFeatureFlags()]));
        } catch (\Exception $e) {
            Log::error('Mining Manager: Analytics error: ' . $e->getMessage());
            return back()->with('error', 'An error occurred loading analytics data.');
        }
    }

    /**
     * Display detailed tables
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function tables(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'corporation_id' => 'nullable|integer',
        ]);

        try {
            $startDate = $request->input('start_date')
                ? Carbon::parse($request->input('start_date'))
                : Carbon::now()->subDays(30);

            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))
                : Carbon::now();

            // Corporation filter
            $corporations = $this->analyticsService->getCorporationsWithData();
            $corporationId = $this->getCorporationFilter($request, $corporations);
            $userCorporationId = $this->getUserCorporationId();

            // Get detailed table data
            $tableData = [
                'miner_stats' => $this->analyticsService->getMinerStatistics($startDate, $endDate, $corporationId),
                'ore_stats' => $this->analyticsService->getOreStatistics($startDate, $endDate, $corporationId),
                'system_stats' => $this->analyticsService->getSystemStatistics($startDate, $endDate, $corporationId),
            ];

            return view('mining-manager::analytics.tables', compact(
                'tableData', 'startDate', 'endDate',
                'corporationId', 'corporations', 'userCorporationId'
            ));
        } catch (\Exception $e) {
            Log::error('Mining Manager: Analytics error: ' . $e->getMessage());
            return back()->with('error', 'An error occurred loading analytics data.');
        }
    }

    /**
     * Display comparative analysis
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function compare(Request $request)
    {
        $validated = $request->validate([
            'comparison_type' => 'nullable|in:periods,miners,systems,ores',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'corporation_id' => 'nullable|integer',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        try {
            // Corporation filter — for compare, show ALL corporations (even without data)
            $corporations = $this->analyticsService->getAllCorporations();
            $corporationId = $this->getCorporationFilter($request, $corporations);
            $userCorporationId = $this->getUserCorporationId();

            // Check if comparison data should be generated
            if (!$request->has('comparison_type')) {
                return view('mining-manager::analytics.compare', compact(
                    'corporationId', 'corporations', 'userCorporationId'
                ));
            }

            $comparisonType = $request->input('comparison_type');
            $comparisonData = [];

            switch ($comparisonType) {
                case 'periods':
                    $comparisonData = $this->comparePeriods($request, $corporationId);
                    break;
                case 'miners':
                    $comparisonData = $this->compareMiners($request, $corporationId);
                    break;
                case 'systems':
                    $comparisonData = $this->compareSystems($request, $corporationId);
                    break;
                case 'ores':
                    $comparisonData = $this->compareOres($request, $corporationId);
                    break;
            }

            return view('mining-manager::analytics.compare', array_merge(compact(
                'comparisonData', 'comparisonType',
                'corporationId', 'corporations', 'userCorporationId'
            ), ['features' => app(\MiningManager\Services\Configuration\SettingsManagerService::class)->getFeatureFlags()]));
        } catch (\Exception $e) {
            Log::error('Mining Manager: Analytics error: ' . $e->getMessage());
            return back()->with('error', 'An error occurred loading analytics data.');
        }
    }

    /**
     * Compare two time periods
     *
     * @param Request $request
     * @param int|null $corporationId
     * @return array
     */
    private function comparePeriods(Request $request, ?int $corporationId = null)
    {
        $period1Start = Carbon::parse($request->input('period1_start'));
        $period1End = Carbon::parse($request->input('period1_end'));
        $period2Start = Carbon::parse($request->input('period2_start'));
        $period2End = Carbon::parse($request->input('period2_end'));

        // Get data for both periods
        $period1Data = $this->getPeriodData($period1Start, $period1End, $corporationId);
        $period2Data = $this->getPeriodData($period2Start, $period2End, $corporationId);

        // Calculate differences and percentages (change = P2 relative to P1)
        $metrics = $this->calculateMetricComparisons($period1Data, $period2Data);

        // Determine which period performed better
        $topPerformerPeriod = $period1Data['total_value'] > $period2Data['total_value'] ? 1 : 2;

        return [
            'labels' => [
                $period1Start->format('M d') . ' - ' . $period1End->format('M d, Y'),
                $period2Start->format('M d') . ' - ' . $period2End->format('M d, Y'),
            ],
            'metrics' => $metrics,
            'volume_data' => [$period1Data['total_volume'], $period2Data['total_volume']],
            'volume_m3_data' => [$period1Data['total_volume_m3'], $period2Data['total_volume_m3']],
            'value_data' => [$period1Data['total_value'], $period2Data['total_value']],
            'trend_labels' => $this->getTrendLabels($period1Start, $period1End, $period2Start, $period2End),
            'trend_datasets' => $this->getTrendDatasets($period1Start, $period1End, $period2Start, $period2End, $corporationId),
            'detailed' => $this->getDetailedComparison($period1Data, $period2Data),
            'top_period_1' => $this->analyticsService->getTopMiners($period1Start, $period1End, 5, $corporationId),
            'top_period_2' => $this->analyticsService->getTopMiners($period2Start, $period2End, 5, $corporationId),
            'top_performer_period' => $topPerformerPeriod,
            'insights' => $this->generateInsights($period1Data, $period2Data),
        ];
    }

    /**
     * Get data for a specific period
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @param int|null $corporationId
     * @return array
     */
    private function getPeriodData($startDate, $endDate, ?int $corporationId = null)
    {
        return [
            'total_volume' => $this->analyticsService->getTotalVolume($startDate, $endDate, $corporationId),
            'total_volume_m3' => $this->analyticsService->getTotalVolumeM3($startDate, $endDate, $corporationId),
            'total_value' => $this->analyticsService->getTotalValue($startDate, $endDate, $corporationId),
            'unique_miners' => $this->analyticsService->getUniquePlayerCount($startDate, $endDate, $corporationId),
            'ore_breakdown' => $this->analyticsService->getOreBreakdown($startDate, $endDate, null, $corporationId),
            'system_breakdown' => $this->analyticsService->getSystemBreakdown($startDate, $endDate, $corporationId),
        ];
    }

    /**
     * Calculate metric comparisons
     *
     * @param array $period1
     * @param array $period2
     * @return array
     */
    private function calculateMetricComparisons($period1, $period2)
    {
        $metrics = [];

        // Quantity comparison (units)
        $qtyDiff = $period2['total_volume'] - $period1['total_volume'];
        $qtyChange = $period1['total_volume'] > 0
            ? (($qtyDiff / $period1['total_volume']) * 100)
            : 0;

        $metrics[] = [
            'label' => trans('mining-manager::analytics.total_quantity_units'),
            'value_1' => number_format($period1['total_volume'], 0) . ' units',
            'value_2' => number_format($period2['total_volume'], 0) . ' units',
            'change' => number_format(abs($qtyChange), 1) . '%',
            'change_type' => $qtyChange > 0 ? 'positive' : ($qtyChange < 0 ? 'negative' : 'neutral'),
        ];

        // Volume comparison (m³)
        $m3Diff = $period2['total_volume_m3'] - $period1['total_volume_m3'];
        $m3Change = $period1['total_volume_m3'] > 0
            ? (($m3Diff / $period1['total_volume_m3']) * 100)
            : 0;

        $metrics[] = [
            'label' => trans('mining-manager::analytics.total_volume_m3'),
            'value_1' => number_format($period1['total_volume_m3'], 0) . ' m³',
            'value_2' => number_format($period2['total_volume_m3'], 0) . ' m³',
            'change' => number_format(abs($m3Change), 1) . '%',
            'change_type' => $m3Change > 0 ? 'positive' : ($m3Change < 0 ? 'negative' : 'neutral'),
        ];

        // Value comparison
        $valueDiff = $period2['total_value'] - $period1['total_value'];
        $valueChange = $period1['total_value'] > 0
            ? (($valueDiff / $period1['total_value']) * 100)
            : 0;

        $metrics[] = [
            'label' => trans('mining-manager::analytics.total_value'),
            'value_1' => number_format($period1['total_value'] / 1000000, 2) . 'M ISK',
            'value_2' => number_format($period2['total_value'] / 1000000, 2) . 'M ISK',
            'change' => number_format(abs($valueChange), 1) . '%',
            'change_type' => $valueChange > 0 ? 'positive' : ($valueChange < 0 ? 'negative' : 'neutral'),
        ];

        // Miners comparison
        $minersDiff = $period2['unique_miners'] - $period1['unique_miners'];
        $minersChange = $period1['unique_miners'] > 0
            ? (($minersDiff / $period1['unique_miners']) * 100)
            : 0;

        $metrics[] = [
            'label' => trans('mining-manager::analytics.unique_miners'),
            'value_1' => number_format($period1['unique_miners']),
            'value_2' => number_format($period2['unique_miners']),
            'change' => number_format(abs($minersChange), 1) . '%',
            'change_type' => $minersChange > 0 ? 'positive' : ($minersChange < 0 ? 'negative' : 'neutral'),
        ];

        return $metrics;
    }

    /**
     * Generate insights based on comparison
     *
     * @param array $period1
     * @param array $period2
     * @return array
     */
    private function generateInsights($period1, $period2)
    {
        $insights = [];

        // Value insight: change from P1 to P2
        $valueDiff = $period1['total_value'] > 0
            ? (($period2['total_value'] - $period1['total_value']) / $period1['total_value']) * 100
            : 0;
        if (abs($valueDiff) > 10) {
            $insights[] = [
                'type' => $valueDiff > 0 ? 'success' : 'warning',
                'icon' => $valueDiff > 0 ? 'arrow-up' : 'arrow-down',
                'title' => $valueDiff > 0
                    ? trans('mining-manager::analytics.significant_increase')
                    : trans('mining-manager::analytics.significant_decrease'),
                'message' => trans('mining-manager::analytics.value_changed_by', [
                    'percent' => number_format(abs($valueDiff), 1)
                ]),
            ];
        }

        // Miner activity insight: change from P1 to P2
        $minerDiff = $period1['unique_miners'] > 0
            ? (($period2['unique_miners'] - $period1['unique_miners']) / $period1['unique_miners']) * 100
            : 0;
        if (abs($minerDiff) > 15) {
            $insights[] = [
                'type' => 'info',
                'icon' => 'users',
                'title' => trans('mining-manager::analytics.miner_activity_change'),
                'message' => trans('mining-manager::analytics.miner_count_changed_by', [
                    'percent' => number_format(abs($minerDiff), 1)
                ]),
            ];
        }

        return $insights;
    }

    /**
     * Compare miners - show top miners by quantity and value
     *
     * @param Request $request
     * @param int|null $corporationId
     * @return array
     */
    private function compareMiners(Request $request, ?int $corporationId = null)
    {
        $startDate = $request->input('miner_start')
            ? Carbon::parse($request->input('miner_start'))
            : Carbon::now()->subDays(30);
        $endDate = $request->input('miner_end')
            ? Carbon::parse($request->input('miner_end'))
            : Carbon::now();
        $limit = $request->input('limit', 10);

        // Who mines for the corporation, as every page counts it
        $corpCharIds = $corporationId
            ? app(\MiningManager\Services\Character\CorporationMembers::class)->characterIds((int) $corporationId)
            : null;

        // Get top miners by quantity
        $queryByQty = MiningLedger::whereBetween('date', [$startDate, $endDate])
            ->selectRaw('character_id, SUM(quantity) as total_quantity, SUM(total_value) as total_value, COUNT(DISTINCT date) as days_active')
            ->groupBy('character_id')
            ->orderByDesc('total_quantity')
            ->limit($limit);
        if ($corpCharIds !== null) {
            $queryByQty->whereIn('character_id', $corpCharIds);
        }
        $topByQuantity = $queryByQty->get()
            ->map(function($ledger) {
                return [
                    'character_id' => $ledger->character_id,
                    'character_name' => $ledger->character_name,
                    'total_quantity' => $ledger->total_quantity,
                    'total_value' => $ledger->total_value,
                    'days_active' => $ledger->days_active,
                    'avg_per_day' => $ledger->days_active > 0 ? $ledger->total_quantity / $ledger->days_active : 0,
                ];
            });

        // Get top miners by value
        $queryByVal = MiningLedger::whereBetween('date', [$startDate, $endDate])
            ->selectRaw('character_id, SUM(total_value) as total_value, SUM(quantity) as total_quantity, COUNT(DISTINCT date) as days_active')
            ->groupBy('character_id')
            ->orderByDesc('total_value')
            ->limit($limit);
        if ($corpCharIds !== null) {
            $queryByVal->whereIn('character_id', $corpCharIds);
        }
        $topByValue = $queryByVal->get()
            ->map(function($ledger) {
                return [
                    'character_id' => $ledger->character_id,
                    'character_name' => $ledger->character_name,
                    'total_value' => $ledger->total_value,
                    'total_quantity' => $ledger->total_quantity,
                    'days_active' => $ledger->days_active,
                    'avg_value_per_day' => $ledger->days_active > 0 ? $ledger->total_value / $ledger->days_active : 0,
                ];
            });

        return [
            'by_quantity' => $topByQuantity,
            'by_value' => $topByValue,
            'date_range' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
            ],
        ];
    }

    /**
     * Compare systems - show most productive solar systems
     *
     * @param Request $request
     * @param int|null $corporationId
     * @return array
     */
    private function compareSystems(Request $request, ?int $corporationId = null)
    {
        $startDate = $request->input('system_start')
            ? Carbon::parse($request->input('system_start'))
            : Carbon::now()->subDays(30);
        $endDate = $request->input('system_end')
            ? Carbon::parse($request->input('system_end'))
            : Carbon::now();
        $limit = $request->input('limit', 10);

        // Who mines for the corporation, as every page counts it
        $corpCharIds = $corporationId
            ? app(\MiningManager\Services\Character\CorporationMembers::class)->characterIds((int) $corporationId)
            : null;

        // Get mining activity by system
        $query = MiningLedger::whereBetween('date', [$startDate, $endDate])
            ->whereNotNull('solar_system_id');
        if ($corpCharIds !== null) {
            $query->whereIn('character_id', $corpCharIds);
        }
        $players = Players::perGroup(
            (clone $query)->toBase()->select('solar_system_id', 'character_id')->distinct()->get(),
            fn ($row) => $row->solar_system_id
        );
        $systemStats = $query
            ->selectRaw('solar_system_id, SUM(quantity) as total_quantity, SUM(total_value) as total_value, COUNT(DISTINCT date) as days_active')
            ->groupBy('solar_system_id')
            ->orderByDesc('total_value')
            ->limit($limit)
            ->get()
            ->each(fn ($stat) => $stat->unique_miners = $players[(string) $stat->solar_system_id] ?? 0)
            ->map(function($stat) {
                // Get system name from SeAT's database
                $systemName = \DB::table('solar_systems')
                    ->where('system_id', $stat->solar_system_id)
                    ->value('name');

                return [
                    'solar_system_id' => $stat->solar_system_id,
                    'system_name' => $systemName ?? 'Unknown System',
                    'total_quantity' => $stat->total_quantity,
                    'total_value' => $stat->total_value,
                    'unique_miners' => $stat->unique_miners,
                    'days_active' => $stat->days_active,
                    'avg_value_per_day' => $stat->days_active > 0 ? $stat->total_value / $stat->days_active : 0,
                ];
            });

        return [
            'systems' => $systemStats,
            'date_range' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
            ],
        ];
    }

    /**
     * Compare ore types - show most valuable and most mined ores
     *
     * @param Request $request
     * @param int|null $corporationId
     * @return array
     */
    private function compareOres(Request $request, ?int $corporationId = null)
    {
        $startDate = $request->input('ore_start')
            ? Carbon::parse($request->input('ore_start'))
            : Carbon::now()->subDays(30);
        $endDate = $request->input('ore_end')
            ? Carbon::parse($request->input('ore_end'))
            : Carbon::now();
        $limit = $request->input('limit', 15);

        // Who mines for the corporation, as every page counts it
        $corpCharIds = $corporationId
            ? app(\MiningManager\Services\Character\CorporationMembers::class)->characterIds((int) $corporationId)
            : null;

        // Get ore statistics by value
        $queryByVal = MiningLedger::whereBetween('date', [$startDate, $endDate]);
        if ($corpCharIds !== null) {
            $queryByVal->whereIn('character_id', $corpCharIds);
        }
        $players = Players::perGroup(
            (clone $queryByVal)->toBase()->select('type_id', 'character_id')->distinct()->get(),
            fn ($row) => $row->type_id
        );
        $oreStats = $queryByVal
            ->selectRaw('type_id, SUM(quantity) as total_quantity, SUM(total_value) as total_value')
            ->groupBy('type_id')
            ->orderByDesc('total_value')
            ->limit($limit)
            ->get()
            ->each(fn ($stat) => $stat->miners_count = $players[(string) $stat->type_id] ?? 0)
            ->map(function($stat) {
                $oreName = \DB::table('invTypes')
                    ->where('typeID', $stat->type_id)
                    ->value('typeName');

                return [
                    'type_id' => $stat->type_id,
                    'ore_name' => $oreName ?? 'Unknown Ore',
                    'total_quantity' => $stat->total_quantity,
                    'total_value' => $stat->total_value,
                    'miners_count' => $stat->miners_count,
                    'avg_value_per_unit' => $stat->total_quantity > 0 ? $stat->total_value / $stat->total_quantity : 0,
                ];
            });

        // Get most mined ores (by quantity)
        $queryByQty = MiningLedger::whereBetween('date', [$startDate, $endDate])
            ->selectRaw('type_id, SUM(quantity) as total_quantity')
            ->groupBy('type_id')
            ->orderByDesc('total_quantity')
            ->limit($limit);
        if ($corpCharIds !== null) {
            $queryByQty->whereIn('character_id', $corpCharIds);
        }
        $mostMined = $queryByQty->get()
            ->map(function($stat) {
                $oreName = \DB::table('invTypes')
                    ->where('typeID', $stat->type_id)
                    ->value('typeName');

                return [
                    'type_id' => $stat->type_id,
                    'ore_name' => $oreName ?? 'Unknown Ore',
                    'total_quantity' => $stat->total_quantity,
                ];
            });

        return [
            'by_value' => $oreStats,
            'by_quantity' => $mostMined,
            'date_range' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
            ],
        ];
    }

    /**
     * Display moon analytics (no corporation filter — structure-centric data)
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function moons(Request $request)
    {
        $validated = $request->validate([
            'view_mode' => 'nullable|in:monthly,extraction,timezones',
            'month' => 'nullable|date_format:Y-m',
            'extraction_id' => 'nullable|integer',
            'group_by' => 'nullable|in:month,week,cycle',
            'from' => 'nullable|date_format:Y-m',
            'to' => 'nullable|date_format:Y-m',
            'blueprint_id' => 'nullable|integer',
        ]);

        try {
            $moonService = app(MoonAnalyticsService::class);

            $viewMode = $request->input('view_mode', 'monthly');

            $month = $request->input('month')
                ? Carbon::parse($request->input('month') . '-01')
                : Carbon::now()->startOfMonth();

            $extractionId = $request->input('extraction_id');

            $data = [
                'viewMode' => $viewMode,
                'month' => $month,
                'availableExtractions' => $moonService->getAvailableExtractions($month),
                // Names the By Timezone button, which stays when the split is
                // switched off and then shows the same chunks in one column.
                'tzSplit' => (bool) app(\MiningManager\Services\Configuration\SettingsManagerService::class)
                    ->getSetting(TimezoneWindows::ENABLED_KEY, true),
            ];

            if ($viewMode === 'timezones') {
                return view('mining-manager::analytics.moons', $this->timezoneHistory($request) + $data);
            }

            if ($viewMode === 'extraction' && $extractionId) {
                $data['extractionData'] = $moonService->getExtractionUtilization((int) $extractionId);
                $data['selectedExtraction'] = $extractionId;
            } else {
                $data['summary'] = $moonService->getSummaryStats($month);
                $data['utilization'] = $moonService->getMoonUtilization($month);
                $data['popularity'] = $moonService->getMoonPopularity($month);
                $data['orePopularity'] = $moonService->getOrePopularity($month);
                $data['poolOreDistribution'] = $moonService->getPoolOreDistribution($month);
            }

            return view('mining-manager::analytics.moons', $data);
        } catch (\Exception $e) {
            Log::error('Mining Manager: Analytics error: ' . $e->getMessage());
            return back()->with('error', 'An error occurred loading analytics data.');
        }
    }

    /**
     * The By Timezone view: real chunks per timezone, by month, week or
     * blueprint cycle, for the corporation the Moon Planner plans for.
     */
    protected function timezoneHistory(Request $request): array
    {
        $settings = app(\MiningManager\Services\Configuration\SettingsManagerService::class);
        $history = app(TimezoneHistory::class);
        $corporationId = $settings->getTaxProgramCorporationId();

        $groupBy = $request->input('group_by', TimezoneHistory::GROUP_MONTH);
        $to = $request->input('to')
            ? Carbon::parse($request->input('to') . '-01')->endOfMonth()
            : Carbon::now()->endOfMonth();
        $from = $request->input('from')
            ? Carbon::parse($request->input('from') . '-01')->startOfMonth()
            : $to->copy()->subMonths(5)->startOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfMonth(), $from->copy()->endOfMonth()];
        }

        $blueprints = $corporationId ? $history->blueprints($corporationId) : [];
        $blueprintId = (int) $request->input('blueprint_id');
        if (!in_array($blueprintId, array_column($blueprints, 'id'), true)) {
            $blueprintId = $blueprints[0]['id'] ?? null;
        }

        return [
            'tzCorporationId' => $corporationId,
            'tzGroupBy' => $groupBy,
            'tzFrom' => $from,
            'tzTo' => $to,
            'tzBlueprints' => $blueprints,
            'tzBlueprintId' => $blueprintId,
            'timezoneData' => $corporationId
                ? $history->build((int) $corporationId, $groupBy, $from, $to, $blueprintId)
                : null,
        ];
    }

    /**
     * Export analytics data
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function export(Request $request)
    {
        if (!$this->dataExportIsAllowed()) {
            return $this->refuseDataExport($request);
        }

        $validated = $request->validate([
            'format' => 'nullable|in:csv,json',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'corporation_id' => 'nullable|integer',
            'moon_source' => 'nullable|in:' . implode(',', ChartFilter::MOON_SOURCES),
            'ore_category' => 'nullable|in:' . implode(',', array_keys(ChartFilter::ORE_CATEGORIES)),
            'player_id' => 'nullable|integer',
        ]);

        try {
            $format = $request->input('format', 'csv');
            $startDate = $request->input('start_date')
                ? Carbon::parse($request->input('start_date'))
                : Carbon::now()->subDays(30);

            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))
                : Carbon::now();

            $corporationId = $this->getCorporationFilter($request);

            // The same slice the charts page was showing when the button was
            // pressed, rebuilt from the query string it passed along.
            $settings = app(\MiningManager\Services\Configuration\SettingsManagerService::class);
            $playerId = $request->input('player_id') ? (int) $request->input('player_id') : null;

            $filter = new ChartFilter(
                (string) $request->input('moon_source', ChartFilter::MOON_ALL),
                $request->input('ore_category'),
                $playerId ? $this->getCharacterIdsForUserOf($playerId) : [],
                (int) $settings->getSetting('general.moon_owner_corporation_id') ?: null
            );

            // Get export data
            $data = $this->analyticsService->getExportData($startDate, $endDate, $corporationId, $filter);

            if ($format === 'json') {
                return response()->json(['data' => $data]);
            }

            // CSV export — streamed via php://output rather than building
            // the full string in memory. Concatenating every row into a
            // single PHP string before returning can hit hundreds of MB for
            // active corps with months of mining data. The ledger export
            // path streams for the same reason.
            $headers = ['Character', 'Ore Type', 'Quantity', 'Value', 'System', 'Date'];
            $filename = 'mining_analytics_' . $startDate->format('Y-m-d') . '_' . $endDate->format('Y-m-d') . '.csv';

            return response()->streamDownload(function () use ($headers, $data) {
                $out = fopen('php://output', 'w');
                // fputcsv handles RFC 4180 quoting / escaping for us;
                // safer than the manual str_replace approach below.
                fputcsv($out, $headers);
                foreach ($data as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv',
            ]);
        } catch (\Exception $e) {
            Log::error('Mining Manager: Analytics error: ' . $e->getMessage());
            return back()->with('error', 'An error occurred loading analytics data.');
        }
    }

    /**
     * Get analytics data via AJAX
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function data(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'corporation_id' => 'nullable|integer',
            'type' => 'nullable|in:overview,trends,ore_distribution,miner_activity',
        ]);

        try {
            $startDate = $request->input('start_date')
                ? Carbon::parse($request->input('start_date'))
                : Carbon::now()->subDays(30);

            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))
                : Carbon::now();

            $corporationId = $this->getCorporationFilter($request);

            $type = $request->input('type', 'overview');

            switch ($type) {
                case 'trends':
                    return response()->json($this->analyticsService->getDailyTrends($startDate, $endDate, $corporationId));
                case 'ore_distribution':
                    return response()->json($this->analyticsService->getOreDistributionData($startDate, $endDate, $corporationId));
                case 'miner_activity':
                    return response()->json($this->analyticsService->getMinerActivityData($startDate, $endDate, $corporationId));
                default:
                    return response()->json([
                        'total_volume' => $this->analyticsService->getTotalVolume($startDate, $endDate, $corporationId),
                        'total_value' => $this->analyticsService->getTotalValue($startDate, $endDate, $corporationId),
                        'unique_miners' => $this->analyticsService->getUniquePlayerCount($startDate, $endDate, $corporationId),
                    ]);
            }
        } catch (\Exception $e) {
            Log::error('Mining Manager: Analytics error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to load analytics data'], 500);
        }
    }

    /**
     * Get trend labels for period comparison chart: one per day of the longer
     * period. The two periods are laid over each other day by day, so a date
     * from either one would be wrong for the other.
     */
    private function getTrendLabels($p1Start, $p1End, $p2Start, $p2End)
    {
        $days = max(count($this->trendDays($p1Start, $p1End)), count($this->trendDays($p2Start, $p2End)));

        return array_map(
            fn ($day) => trans('mining-manager::analytics.trend_day', ['day' => $day]),
            $days > 0 ? range(1, $days) : []
        );
    }

    /**
     * Get trend datasets for period comparison chart: each period's value per
     * day in millions of ISK, which is what the chart's axis and tooltip say,
     * with a day that had no mining as zero so every value sits on its own day.
     */
    private function getTrendDatasets($p1Start, $p1End, $p2Start, $p2End, ?int $corporationId = null)
    {
        $series = function ($start, $end) use ($corporationId) {
            $byDate = [];
            foreach ($this->analyticsService->getDailyTrends($start, $end, $corporationId) as $row) {
                $byDate[Carbon::parse($row->date)->toDateString()] = (float) $row->total_value;
            }

            return array_map(
                fn ($date) => round(($byDate[$date] ?? 0) / 1000000, 2),
                $this->trendDays($start, $end)
            );
        };

        return [
            [
                'label' => $p1Start->format('M d') . ' - ' . $p1End->format('M d'),
                'data' => $series($p1Start, $p1End),
            ],
            [
                'label' => $p2Start->format('M d') . ' - ' . $p2End->format('M d'),
                'data' => $series($p2Start, $p2End),
            ],
        ];
    }

    /**
     * Every date from start to end, both included.
     *
     * @return array<int, string> Y-m-d
     */
    private function trendDays($start, $end): array
    {
        $days = [];
        for ($day = $start->copy()->startOfDay(); $day->lte($end); $day->addDay()) {
            $days[] = $day->toDateString();
        }

        return $days;
    }

    /**
     * Rows for the Detailed Comparison table: the top ores and systems by
     * value, the two periods side by side.
     */
    private function getDetailedComparison($period1, $period2)
    {
        $rows = [];

        foreach ([
            ['ore_breakdown', 'type_id', 'ore_name', 'ore_type', 10],
            ['system_breakdown', 'solar_system_id', 'system_name', 'system', 5],
        ] as [$breakdown, $idKey, $nameKey, $kind, $limit]) {
            $first = collect($period1[$breakdown])->keyBy($idKey);
            $second = collect($period2[$breakdown])->keyBy($idKey);
            $valueIn = fn ($rows, $id) => (float) ($rows[$id]->total_value ?? 0);

            // Ranked by the bigger of the two values, so one mined in only
            // one of the periods still makes the list.
            $ids = $first->keys()->merge($second->keys())->unique()
                ->sortByDesc(fn ($id) => max($valueIn($first, $id), $valueIn($second, $id)))
                ->take($limit);

            foreach ($ids as $id) {
                $before = $valueIn($first, $id);
                $after = $valueIn($second, $id);
                $diff = $after - $before;
                $change = $before > 0 ? $diff / $before * 100 : null;

                $rows[] = [
                    'metric' => trans('mining-manager::analytics.' . $kind) . ': ' . ($first[$id]->{$nameKey} ?? $second[$id]->{$nameKey} ?? 'Unknown'),
                    'values' => [
                        number_format($before / 1000000, 2) . 'M ISK',
                        number_format($after / 1000000, 2) . 'M ISK',
                    ],
                    'difference' => ($diff > 0 ? '+' : ($diff < 0 ? '-' : '')) . number_format(abs($diff) / 1000000, 2) . 'M ISK',
                    'diff_color' => $diff > 0 ? 'success' : ($diff < 0 ? 'danger' : 'muted'),
                    // No percentage from nothing; the difference says how much.
                    'change_percent' => $change === null ? '-' : ($change > 0 ? '+' : '') . number_format($change, 1) . '%',
                    'change_color' => $change === null ? 'secondary' : ($change > 0 ? 'success' : ($change < 0 ? 'danger' : 'secondary')),
                ];
            }
        }

        return $rows;
    }
}
