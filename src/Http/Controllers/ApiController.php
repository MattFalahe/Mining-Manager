<?php

namespace MiningManager\Http\Controllers;

use Illuminate\Http\Request;
use Seat\Web\Http\Controllers\Controller;
use MiningManager\Models\MiningLedger;
use MiningManager\Models\MiningTax;
use MiningManager\Models\MiningEvent;
use MiningManager\Models\MoonExtraction;
use MiningManager\Services\Analytics\MiningAnalyticsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ApiController extends Controller
{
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
    }

    /**
     * Get mining ledger data
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function ledger(Request $request)
    {
        $request->validate([
            'character_id' => 'nullable|integer',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);

        $characterId = $request->input('character_id');
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))
            : Carbon::now()->subDays(30);
        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))
            : Carbon::now();

        $query = MiningLedger::whereBetween('date', [$startDate, $endDate]);

        if ($characterId) {
            $query->where('character_id', $characterId);
        }

        $ledger = $query->orderBy('date', 'desc')
            ->limit(min((int) $request->input('limit', 100), 1000))
            ->get();

        return response()->json([
            'success' => true,
            'data' => $ledger,
            'count' => $ledger->count(),
        ]);
    }

    /**
     * Get tax data
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxes(Request $request)
    {
        $request->validate([
            'character_id' => 'nullable|integer',
            // exempt is what this filter was first written with. The status
            // has always been stored as exempted, so it is read as that.
            'status' => 'nullable|string|in:unpaid,partial,paid,overdue,exempted,exempt,waived',
            'month' => 'nullable|date',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);

        $characterId = $request->input('character_id');
        $status = $request->input('status');
        $month = $request->input('month');

        $query = MiningTax::with('character');

        if ($characterId) {
            $query->where('character_id', $characterId);
        }

        if ($status) {
            $query->where('status', $status === 'exempt' ? 'exempted' : $status);
        }

        if ($month) {
            $query->where('month', Carbon::parse($month)->format('Y-m-01'));
        }

        $taxes = $query->orderBy('month', 'desc')
            ->limit(min((int) $request->input('limit', 100), 1000))
            ->get();

        return response()->json([
            'success' => true,
            'data' => $taxes,
            'count' => $taxes->count(),
        ]);
    }

    /**
     * Get mining events
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function events(Request $request)
    {
        $request->validate([
            'status' => 'nullable|string|in:' . implode(',', [
                MiningEvent::STATUS_AWAITING_APPROVAL,
                MiningEvent::STATUS_DECLINED,
                MiningEvent::STATUS_PLANNED,
                MiningEvent::STATUS_ACTIVE,
                MiningEvent::STATUS_HELD,
                MiningEvent::STATUS_COMPLETED,
                MiningEvent::STATUS_CANCELLED,
            ]),
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'limit' => 'nullable|integer|min:1|max:500',
        ]);

        $status = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = MiningEvent::with(['participants', 'creator']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('start_time', [
                Carbon::parse($startDate),
                Carbon::parse($endDate)
            ]);
        }

        $events = $query->orderBy('start_time', 'desc')
            ->limit(min((int) $request->input('limit', 50), 500))
            ->get();

        return response()->json([
            'success' => true,
            'data' => $events,
            'count' => $events->count(),
        ]);
    }

    /**
     * Get moon extractions
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function extractions(Request $request)
    {
        $request->validate([
            'status' => 'nullable|string|in:extracting,ready,fractured,completed,expired,cancelled',
            'corporation_id' => 'nullable|integer',
            'structure_id' => 'nullable|integer',
            'limit' => 'nullable|integer|min:1|max:500',
        ]);

        $status = $request->input('status');
        $corporationId = $request->input('corporation_id');
        $structureId = $request->input('structure_id');

        $query = MoonExtraction::with(['structure', 'corporation']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($corporationId) {
            $query->where('corporation_id', $corporationId);
        }

        if ($structureId) {
            $query->where('structure_id', $structureId);
        }

        $extractions = $query->orderBy('chunk_arrival_time', 'desc')
            ->limit(min((int) $request->input('limit', 50), 500))
            ->get();

        return response()->json([
            'success' => true,
            'data' => $extractions,
            'count' => $extractions->count(),
        ]);
    }

    /**
     * Get analytics summary
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function analytics(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))
            : Carbon::now()->subDays(30);

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))
            : Carbon::now();

        $analytics = [
            'period' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
            ],
            'total_volume' => $this->analyticsService->getTotalVolume($startDate, $endDate),
            'total_value' => $this->analyticsService->getTotalValue($startDate, $endDate),
            'unique_miners' => $this->analyticsService->getUniqueMinerCount($startDate, $endDate),
            'top_miners' => $this->analyticsService->getTopMiners($startDate, $endDate, 10),
            'ore_breakdown' => $this->analyticsService->getOreBreakdown($startDate, $endDate),
        ];

        return response()->json([
            'success' => true,
            'data' => $analytics,
        ]);
    }

    /**
     * Get dashboard metrics
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function metrics()
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        $metrics = [
            'today' => [
                'mined' => MiningLedger::whereDate('date', $today)->sum('quantity'),
                'miners' => MiningLedger::whereDate('date', $today)->distinct('character_id')->count(),
            ],
            'this_month' => [
                'mined' => MiningLedger::where('date', '>=', $thisMonth)->sum('quantity'),
                'miners' => MiningLedger::where('date', '>=', $thisMonth)->distinct('character_id')->count(),
            ],
            'taxes' => [
                // What is due, so a part waived is not counted as owed.
                'unpaid' => MiningTax::where('status', 'unpaid')->sum(DB::raw(MiningTax::amountDueSql())),
                'overdue' => MiningTax::where('status', 'overdue')->sum(DB::raw(MiningTax::amountDueSql())),
                // What is left to pay on part-paid bills, which neither figure above holds.
                'partial' => (float) MiningTax::where('status', 'partial')->sum(DB::raw(MiningTax::amountDueSql() . ' - amount_paid')),
                'paid_this_month' => MiningTax::where('status', 'paid')
                    ->where('paid_at', '>=', $thisMonth)
                    ->sum('amount_paid'),
            ],
            'events' => [
                'active' => MiningEvent::where('status', 'active')->count(),
                'planned' => MiningEvent::where('status', 'planned')->count(),
            ],
            'extractions' => [
                'extracting' => MoonExtraction::where('status', 'extracting')->count(),
                'ready' => MoonExtraction::where('status', 'ready')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $metrics,
            'timestamp' => Carbon::now()->toIso8601String(),
        ]);
    }

    /**
     * Get character mining summary
     *
     * @param int $characterId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function characterSummary($characterId, Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))
            : Carbon::now()->subDays(30);

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))
            : Carbon::now();

        $miningData = MiningLedger::where('character_id', $characterId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        $taxes = MiningTax::where('character_id', $characterId)
            ->get();

        $summary = [
            'character_id' => $characterId,
            'period' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
            ],
            'mining' => [
                'total_quantity' => $miningData->sum('quantity'),
                'unique_days' => $miningData->pluck('date')->unique()->count(),
                'ore_types' => $miningData->pluck('type_id')->unique()->count(),
            ],
            'taxes' => [
                'total_owed' => $taxes->sum('amount_owed'),
                'total_paid' => $taxes->sum('amount_paid'),
                // Let off, whole or in part, so never collected.
                'total_waived' => round((float) $taxes->sum(fn ($tax) => $tax->getWrittenOffAmount()), 2),
                'unpaid' => round((float) $taxes->where('status', 'unpaid')->sum(fn ($tax) => $tax->getAmountDue()), 2),
                // Everything still owed: unpaid, overdue and what is left on part-paid bills.
                'outstanding' => round((float) $taxes->whereIn('status', MiningTax::OUTSTANDING_STATUSES)
                    ->sum(fn ($tax) => $tax->getRemainingBalance()), 2),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }

    /**
     * Health check endpoint
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function health()
    {
        return response()->json([
            'status' => 'ok',
            'version' => app(\MiningManager\Services\VersionChecker::class)->installedVersion(),
            'timestamp' => Carbon::now()->toIso8601String(),
        ]);
    }

    /**
     * Get characters belonging to a corporation
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function corporationCharacters(Request $request)
    {
        $request->validate([
            'corporation_id' => 'required|integer',
        ]);

        $corporationId = $request->input('corporation_id');

        if (!$corporationId) {
            return response()->json([]);
        }

        // Who mines for it, as every page counts it, named whether SeAT knows
        // them or not.
        $names = app(\MiningManager\Services\Character\CharacterNames::class)
            ->many(app(\MiningManager\Services\Character\CorporationMembers::class)->characterIds((int) $corporationId));

        $characters = collect($names)
            ->map(fn ($info) => ['character_id' => $info['character_id'], 'name' => $info['name']])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return response()->json($characters);
    }
}
