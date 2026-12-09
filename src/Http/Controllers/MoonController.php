<?php

namespace MiningManager\Http\Controllers;

use Illuminate\Http\Request;
use Seat\Web\Http\Controllers\Controller;
use MiningManager\Http\Controllers\Concerns\GuardsDataExport;
use MiningManager\Services\Configuration\SettingsManagerService;
use MiningManager\Services\Moon\MoonFinderService;
use MiningManager\Services\Moon\MoonValuation;
use MiningManager\Services\Moon\MoonExtractionService;
use MiningManager\Services\Moon\MoonOreHelper;
use MiningManager\Services\Moon\MoonValueCalculationService;
use MiningManager\Services\Moon\MetenoxCargoService;
use MiningManager\Services\Pricing\PriceProviderService;
use MiningManager\Models\MoonClaim;
use MiningManager\Models\MoonWatch;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionHistory;
use MiningManager\Models\MiningLedger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MoonController extends Controller
{
    use GuardsDataExport;

    /**
     * The Extraction Simulator, with Find Moons on it, is for whoever decides
     * which moons to drill. Find Moons can list every valuable moon in a
     * region at once, far stronger intel than one moon at a time, and the
     * simulator without it was half a page members had no use for, so the
     * two go to the same people and members do not see the tab at all.
     * Admin is listed because the tiers are inherited in the controllers,
     * not the gate. The moon pages' tabs read the same list.
     */
    public const SIMULATOR_ABILITIES = [
        'mining-manager.director',
        'mining-manager.admin',
        'mining-manager.moon_manager',
        'mining-manager.moon_finder',
    ];

    /**
     * Moon extraction service
     *
     * @var MoonExtractionService
     */
    protected $extractionService;

    /**
     * Moon value calculation service
     *
     * @var MoonValueCalculationService
     */
    protected $valueService;

    /**
     * Constructor
     */
    public function __construct(
        MoonExtractionService $extractionService,
        MoonValueCalculationService $valueService
    ) {
        $this->extractionService = $extractionService;
        $this->valueService = $valueService;
    }

    /**
     * Display all moon extractions
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $features = app(\MiningManager\Services\Configuration\SettingsManagerService::class)->getFeatureFlags();
        if (!($features['enable_moon_tracking'] ?? true)) {
            return redirect()->route('mining-manager.dashboard')
                ->with('warning', 'This feature is currently disabled. Enable it in Settings > Features.');
        }

        $status = $request->input('status', 'all');
        $corporationId = $request->input('corporation_id');

        // Quick status sync - detect fractures from late notifications, then expire
        app(\MiningManager\Services\Moon\MoonExtractionService::class)->detectAutoFractures();
        MoonExtraction::markExpired();

        // Update ready status for arrived chunks that aren't expired
        $now = Carbon::now();
        $readyCandidates = MoonExtraction::where('status', 'extracting')
            ->where('chunk_arrival_time', '<=', $now)
            ->get()
            ->filter(fn($e) => !$e->isExpired())
            ->pluck('id');

        if ($readyCandidates->isNotEmpty()) {
            MoonExtraction::whereIn('id', $readyCandidates)->update(['status' => 'ready']);
        }

        // A cancelled pull stays in the database, with the times it was
        // planned for, and in its moon's own history. Listed here it reads as
        // one still on its way, next to the pull that replaced it.
        $query = MoonExtraction::with(['structure', 'corporation'])
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED);

        if ($status !== 'all') {
            // Map 'completed' filter to actual database statuses
            if ($status === 'completed') {
                $query->whereIn('status', ['expired', 'fractured', 'completed']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($corporationId) {
            $query->where('corporation_id', $corporationId);
        }

        $extractions = $query->orderBy('chunk_arrival_time', 'asc')->paginate(20);

        // Batch-load structure and moon names to prevent N+1 queries
        MoonExtraction::loadDisplayNames($extractions->getCollection());

        // Calculate values for each extraction (respects current refined value setting)
        foreach ($extractions as $extraction) {
            if ($extraction->ore_composition) {
                $extraction->calculated_value = $this->computeDisplayValue($extraction);
            }
        }

        // Get upcoming extractions (next 7 days)
        $upcoming = MoonExtraction::where('status', 'extracting')
            ->where('chunk_arrival_time', '>=', Carbon::now())
            ->where('chunk_arrival_time', '<=', Carbon::now()->addDays(7))
            ->orderBy('chunk_arrival_time')
            ->get();

        // Batch-load display names for upcoming extractions
        MoonExtraction::loadDisplayNames($upcoming);

        // Calculate values for upcoming extractions too
        foreach ($upcoming as $extraction) {
            if ($extraction->ore_composition) {
                $extraction->calculated_value = $this->computeDisplayValue($extraction);
            }
        }

        // Get stats for ALL extractions (not just current page)
        $stats = [
            'extracting' => MoonExtraction::where('status', 'extracting')->count(),
            'ready' => MoonExtraction::where('status', 'ready')->count(),
            // Count expired/fractured extractions this month as "completed"
            'completed' => MoonExtraction::whereIn('status', ['expired', 'fractured', 'completed'])
                ->where('chunk_arrival_time', '>=', Carbon::now()->startOfMonth())
                ->count(),
        ];

        // Get archived history for past extractions display.
        // Scoped to Moon Owner Corporation only — other directors' private
        // moons on the same SeAT install are excluded here and from backfill.
        // No limit: DataTables handles client-side pagination/filtering/sorting.
        // For very large installs this could grow; if it becomes a perf concern,
        // move to server-side DataTables (yajra/datatables) or a DB paginator.
        $historyExtractions = collect();
        if ($status === 'completed' || $status === 'all') {
            $moonOwnerCorpId = app(\MiningManager\Services\Configuration\SettingsManagerService::class)
                ->getTaxProgramCorporationId();

            $historyQuery = MoonExtractionHistory::orderBy('chunk_arrival_time', 'desc');

            if ($moonOwnerCorpId !== null) {
                $historyQuery->where('corporation_id', $moonOwnerCorpId);
            }

            $historyExtractions = $historyQuery->get();

            // Batch-load moon + structure display names. loadDisplayNames() on
            // MoonExtraction is generic — it reads structure_id/moon_id and
            // sets moon_name/structure_name attributes. Works on any collection
            // that has those fields, including MoonExtractionHistory rows.
            if ($historyExtractions->isNotEmpty()) {
                MoonExtraction::loadDisplayNames($historyExtractions);
            }
        }

        return view('mining-manager::moon.index', compact('extractions', 'upcoming', 'status', 'stats', 'historyExtractions'));
    }

    /**
     * Display specific moon extraction
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $extraction = MoonExtraction::with(['structure', 'corporation'])->findOrFail($id);

        // Check for late-arriving fracture notifications (ESI can delay hours)
        $extractionService = app(\MiningManager\Services\Moon\MoonExtractionService::class);
        if ($extractionService->detectFractureForExtraction($extraction)) {
            $extraction->refresh(); // Reload with updated fractured_at
        }

        // Calculate estimated value if ore composition available.
        // For jackpot extractions, apply the ~2.0x multiplier so the
        // operator sees the true post-reprocessing value rather than the
        // ESI-predicted base. Pre-jackpot extractions show the base value
        // directly.
        $estimatedValue = null;
        if ($extraction->ore_composition) {
            $baseValue = $this->valueService->calculateExtractionValue($extraction);
            $estimatedValue = $extraction->is_jackpot
                ? $extraction->calculateValueWithJackpotBonus((float) $baseValue)
                : $baseValue;
        }

        // Calculate time until chunk arrival
        $timeUntilArrival = null;
        $timeUntilDecay = null;

        if ($extraction->chunk_arrival_time && $extraction->chunk_arrival_time > Carbon::now()) {
            $timeUntilArrival = Carbon::now()->diffInHours($extraction->chunk_arrival_time);
        }

        // Use model's expiry time (based on fractured_at when available)
        $expiryTime = $extraction->getExpiryTime();
        if ($expiryTime && $expiryTime > Carbon::now()) {
            $timeUntilDecay = Carbon::now()->diffInHours($expiryTime);
        }

        // Time until unstable phase starts (separate from expiry)
        $timeUntilUnstable = null;
        $unstableStart = $extraction->getUnstableStartTime();
        if ($unstableStart && $unstableStart > Carbon::now()) {
            $timeUntilUnstable = Carbon::now()->diffInHours($unstableStart);
        }

        // A cancelled or handed over pull keeps its old times, and nothing is
        // coming.
        if (in_array($extraction->status, MoonExtraction::NEVER_PULLED, true)) {
            $timeUntilArrival = $timeUntilDecay = $timeUntilUnstable = null;
        }

        // Load extraction history for this structure.
        //
        // Past extractions live in TWO tables depending on age:
        //   - moon_extraction_history: permanent archive (moved here by
        //     archive-extractions cron, ~7 days after natural_decay_time)
        //   - moon_extractions: contains both live AND recently-terminal
        //     extractions pending archival
        //
        // We merge both sources so recently-expired/fractured/cancelled
        // extractions appear immediately, without waiting 7 days for the
        // archive cron. The 7-day archive cooldown is kept intentionally
        // to allow late ESI data (fracture notifications can lag hours).
        $archivedHistory = \MiningManager\Models\MoonExtractionHistory::where('structure_id', $extraction->structure_id)
            ->orderBy('chunk_arrival_time', 'desc')
            ->limit(10)
            ->get();

        // Pending-archive: terminal-state rows still in moon_extractions.
        // Exclude the current extraction being viewed, and exclude rows
        // that would duplicate an archived entry (matched on chunk_arrival_time).
        $archivedArrivalTimes = $archivedHistory->pluck('chunk_arrival_time')->toArray();

        $pendingExtractions = MoonExtraction::where('structure_id', $extraction->structure_id)
            ->where('id', '!=', $extraction->id)
            ->whereIn('status', ['expired', 'fractured', ...MoonExtraction::NEVER_PULLED])
            ->whereNotIn('chunk_arrival_time', $archivedArrivalTimes)
            ->orderBy('chunk_arrival_time', 'desc')
            ->limit(10)
            ->get();

        // Shape pending rows to match MoonExtractionHistory fields so the
        // blade template can render both types uniformly.
        foreach ($pendingExtractions as $past) {
            $past->final_status = $past->status;
            $past->final_estimated_value = $past->estimated_value ?: null;

            $minedData = $this->calculateActualMined($past);
            $past->actual_mined_value = $minedData['total_value'] ?: null;
            $past->total_miners = $minedData['total_miners'];
            $past->completion_percentage = $minedData['completion_percentage'];
            $past->is_jackpot = $past->is_jackpot ?? false;
        }

        // Merge, sort by chunk_arrival_time (canonical ordering that works
        // for both tables), cap at 10.
        $history = $archivedHistory
            ->concat($pendingExtractions)
            ->sortByDesc(function ($record) {
                return $record->chunk_arrival_time instanceof \Carbon\Carbon
                    ? $record->chunk_arrival_time->timestamp
                    : Carbon::parse($record->chunk_arrival_time)->timestamp;
            })
            ->take(10)
            ->values();

        // Calculate duration in days for each historical extraction
        foreach ($history as $record) {
            $record->duration_days = Carbon::parse($record->extraction_start_time)
                ->diffInDays(Carbon::parse($record->chunk_arrival_time));
        }

        // What the moon rigs did for this chunk, and which of the game's notices
        // its ore figures came from.
        $chunkM3 = 0.0;
        foreach ((is_array($extraction->ore_composition) ? $extraction->ore_composition : []) as $ore) {
            $chunkM3 += (float) ($ore['volume_m3'] ?? 0);
        }
        $hull = app(\MiningManager\Services\Moon\RefineryService::class)
            ->hullTypes([(int) $extraction->structure_id])[(int) $extraction->structure_id] ?? null;
        $chunkBonuses = \MiningManager\Services\Moon\ChunkBonuses::describe($extraction, $hull, $chunkM3, (float) ($estimatedValue ?? 0));
        $volumeChecks = $extractionService->volumeChecks($extraction);
        $moonScanned = !$extraction->moon_id || $extractionService->isMoonScanned((int) $extraction->moon_id);

        return view('mining-manager::moon.show', compact(
            'extraction',
            'estimatedValue',
            'timeUntilArrival',
            'timeUntilDecay',
            'timeUntilUnstable',
            'history',
            'chunkBonuses',
            'volumeChecks',
            'moonScanned'
        ));
    }

    /**
     * Display moon extraction calendar
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function calendar(Request $request)
    {
        $month = $request->input('month')
            ? Carbon::parse($request->input('month'))
            : Carbon::now();

        // Quick status sync for this month
        $now = Carbon::now();

        // Detect auto-fractures before updating statuses
        app(\MiningManager\Services\Moon\MoonExtractionService::class)->detectAutoFractures();

        // Mark expired: past the chunk's mining window and its unstable tail
        MoonExtraction::markExpired();

        // The month you are on, plus the two after it. A fortnightly moon has
        // its next two pulls outside the current month for half of every month,
        // and the Next 7 Days panel used to go blank at a month boundary for
        // the same reason.
        $windowStart = $month->copy()->startOfMonth();
        $windowEnd = $month->copy()->startOfMonth()->addMonths(2)->endOfMonth();

        // Get extractions for the window (including expired/past). A cancelled
        // one never delivers its chunk: left in, a pull cancelled in game and
        // started again showed on both dates.
        $extractions = MoonExtraction::whereBetween('chunk_arrival_time', [
            $windowStart,
            $windowEnd
        ])->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->with(['structure', 'corporation'])
            ->orderBy('chunk_arrival_time')
            ->get();

        // Batch-load display names to prevent N+1 queries
        MoonExtraction::loadDisplayNames($extractions);

        // Calculate values for each extraction
        foreach ($extractions as $extraction) {
            if ($extraction->ore_composition) {
                $extraction->calculated_value = $this->computeDisplayValue($extraction);
            }
            // The tier badge on the grid, worked out from this extraction's own
            // ore rather than the refinery's last known composition.
            $extraction->rarity = MoonOreHelper::highestRarity($extraction->ore_composition);
            $this->addChunkWindow($extraction);
        }

        // Also get archived history extractions for past months
        $historyExtractions = MoonExtractionHistory::whereBetween('chunk_arrival_time', [
            $windowStart,
            $windowEnd
        ])->whereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->orderBy('chunk_arrival_time')
            ->get();

        // Group by day (current extractions)
        $calendar = [];
        foreach ($extractions as $extraction) {
            $day = $extraction->chunk_arrival_time->format('Y-m-d');
            if (!isset($calendar[$day])) {
                $calendar[$day] = [];
            }
            $calendar[$day][] = $extraction;
        }

        // Convert history extractions to pseudo MoonExtraction objects for display
        $pseudoExtractions = collect();
        foreach ($historyExtractions as $history) {
            $historyExtraction = new MoonExtraction();
            $historyExtraction->id = $history->id;
            $historyExtraction->structure_id = $history->structure_id;
            $historyExtraction->corporation_id = $history->corporation_id;
            $historyExtraction->moon_id = $history->moon_id;
            $historyExtraction->extraction_start_time = $history->extraction_start_time;
            $historyExtraction->chunk_arrival_time = $history->chunk_arrival_time;
            $historyExtraction->natural_decay_time = $history->natural_decay_time;
            $historyExtraction->status = $history->final_status;
            $historyExtraction->ore_composition = $history->ore_composition;
            $historyExtraction->estimated_value = $history->final_estimated_value;
            $historyExtraction->calculated_value = $history->final_estimated_value;
            $historyExtraction->is_jackpot = $history->is_jackpot;
            $historyExtraction->auto_fractured = $history->auto_fractured ?? false;
            $historyExtraction->fractured_at = $history->fractured_at ?? null;
            $historyExtraction->fractured_by = $history->fractured_by ?? null;
            $historyExtraction->moon_rigs = $history->moon_rigs;
            $historyExtraction->is_archived = true;
            $historyExtraction->rarity = MoonOreHelper::highestRarity($history->ore_composition);
            $this->addChunkWindow($historyExtraction);
            $pseudoExtractions->push($historyExtraction);
        }

        // Batch-load display names for history pseudo-objects
        MoonExtraction::loadDisplayNames($pseudoExtractions);

        // Add history extractions to calendar
        foreach ($pseudoExtractions as $historyExtraction) {
            $day = $historyExtraction->chunk_arrival_time->format('Y-m-d');
            if (!isset($calendar[$day])) {
                $calendar[$day] = [];
            }
            $calendar[$day][] = $historyExtraction;
        }

        // Open on today when today is in view, so the week and list views land
        // on the current week rather than whatever week the 1st falls in.
        $initialDate = Carbon::now()->between($windowStart, $windowEnd)
            ? Carbon::now()->toDateString()
            : $windowStart->toDateString();

        $months = [
            $windowStart->copy(),
            $windowStart->copy()->addMonth(),
            $windowStart->copy()->addMonths(2),
        ];

        return view('mining-manager::moon.calendar', compact(
            'calendar', 'month', 'months', 'windowStart', 'windowEnd', 'initialDate'
        ));
    }

    /**
     * Compute the operator-facing extraction value with the jackpot
     * multiplier applied when applicable.
     *
     * Equivalent to calling MoonOreValueCalculationService::calculateExtractionValue
     * directly, except wraps the result through MoonExtraction::calculateValueWithJackpotBonus
     * if the extraction is flagged as jackpot. Use this anywhere a controller
     * needs to set `$extraction->calculated_value` for view rendering — every
     * view downstream then displays the jackpot-adjusted value automatically
     * without each one having to remember the multiplier.
     *
     * Pre-jackpot (is_jackpot=false) extractions get the raw base value, same
     * as before. Behavioural change is only on confirmed jackpots.
     *
     * @param MoonExtraction $extraction
     * @return float
     */
    private function computeDisplayValue(MoonExtraction $extraction): float
    {
        $base = (float) $this->valueService->calculateExtractionValue($extraction);
        return $extraction->is_jackpot
            ? $extraction->calculateValueWithJackpotBonus($base)
            : $base;
    }

    /**
     * Calculate actual mined value from mining_ledger for an extraction.
     *
     * @param MoonExtraction $extraction
     * @return array{total_value: float, total_miners: int, completion_percentage: float}
     */
    private function calculateActualMined(MoonExtraction $extraction): array
    {
        $default = ['total_value' => 0, 'total_miners' => 0, 'completion_percentage' => 0];

        try {
            if (!$extraction->chunk_arrival_time || !$extraction->natural_decay_time) {
                return $default;
            }

            // Cancelled extractions never had a chunk to mine. Any ledger
            // activity in the window belongs to a different (typically
            // rescheduled) extraction — don't attribute it to this one.
            if (in_array($extraction->status, MoonExtraction::NEVER_PULLED, true)) {
                return $default;
            }

            // Query by observer_id (the moon drill's ID == structure_id).
            // This is more precise than solar_system_id + is_moon_ore, since
            // it only counts mining on THIS specific structure.
            //
            // Window: to the end of the chunk's life, never shorter than the
            // 72 hours from arrival it has always had, so a rigged chunk gets
            // its longer belt and an unrigged one is counted as before.
            // Previously the window was chunk_arrival → natural_decay (only 3h
            // pre-fracture), which missed virtually all actual mining since
            // chunks are mined AFTER fracture.
            $windowEnd = $extraction->chunk_arrival_time->copy()->addHours(72);
            $expiry = $extraction->getExpiryTime();
            if ($expiry && $expiry->gt($windowEnd)) {
                $windowEnd = $expiry;
            }

            $miningData = MiningLedger::where('observer_id', $extraction->structure_id)
                ->where('date', '>=', $extraction->chunk_arrival_time->toDateString())
                ->where('date', '<=', $windowEnd->toDateString())
                ->get();

            if ($miningData->isEmpty()) {
                return $default;
            }

            $totalValue = $miningData->sum('total_value');
            $totalMiners = $miningData->pluck('character_id')->unique()->count();

            // Completion % compares actual mined against the value AT ARRIVAL
            // (locked in when chunk became ready), not against current running
            // value which may have drifted with market prices. Preserves
            // historical accuracy. Falls back to estimated_value if the
            // arrival snapshot isn't available (old rows, backfilled rows).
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
        } catch (\Exception $e) {
            return $default;
        }
    }

    /**
     * Display moon compositions and values
     *
     * @return \Illuminate\View\View
     */
    public function compositions()
    {
        // Get recent extractions with composition data
        $extractions = MoonExtraction::whereNotNull('ore_composition')
            ->with(['structure', 'corporation'])
            ->orderBy('extraction_start_time', 'desc')
            ->limit(50)
            ->get();

        // Batch-load display names to prevent N+1 queries
        MoonExtraction::loadDisplayNames($extractions);

        // Calculate values
        foreach ($extractions as $extraction) {
            $extraction->calculated_value = $this->computeDisplayValue($extraction);
        }

        // Group by moon
        $moonData = [];
        foreach ($extractions as $extraction) {
            if ($extraction->moon_id) {
                if (!isset($moonData[$extraction->moon_id])) {
                    $moonData[$extraction->moon_id] = [
                        'moon_id' => $extraction->moon_id,
                        'moon_name' => $extraction->moon_name, // Use accessor
                        'structure_name' => $extraction->structure_name,
                        'extractions' => [],
                        'average_value' => 0,
                    ];
                }
                $moonData[$extraction->moon_id]['extractions'][] = $extraction;
            }
        }

        // Calculate averages
        foreach ($moonData as $moonId => &$data) {
            $totalValue = 0;
            $count = 0;
            foreach ($data['extractions'] as $extraction) {
                if ($extraction->calculated_value) {
                    $totalValue += $extraction->calculated_value;
                    $count++;
                }
            }
            $data['average_value'] = $count > 0 ? $totalValue / $count : 0;
        }

        return view('mining-manager::moon.compositions', [
            'moonData' => $moonData,
            'canExportMoons' => MoonExportController::allowed() && $this->dataExportIsAllowed(),
        ]);
    }

    /**
     * Update moon extraction data
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update($id)
    {
        try {
            $extraction = MoonExtraction::findOrFail($id);
            $this->extractionService->updateExtraction($extraction);

            return redirect()->route('mining-manager.moon.show', $extraction->id)
                ->with('success', 'Extraction data updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating extraction: ' . $e->getMessage());
        }
    }

    /**
     * Refresh all extraction data
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function refreshAll()
    {
        try {
            $result = $this->extractionService->refreshAllExtractions();

            return redirect()->route('mining-manager.moon.index')
                ->with('success', "Updated {$result['updated']} extractions, created {$result['created']} new extractions");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error refreshing extractions: ' . $e->getMessage());
        }
    }

    /**
     * Get extraction data via AJAX
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function data($id)
    {
        $extraction = MoonExtraction::with(['structure'])->findOrFail($id);

        $data = [
            'id' => $extraction->id,
            'structure_name' => $extraction->structure->name ?? 'Unknown',
            'status' => $extraction->status,
            'chunk_arrival_time' => $extraction->chunk_arrival_time->toIso8601String(),
            'natural_decay_time' => $extraction->natural_decay_time->toIso8601String(),
            'estimated_value' => $extraction->ore_composition
                ? $this->computeDisplayValue($extraction)
                : null,
            'is_jackpot' => (bool) $extraction->is_jackpot,
            'ore_composition' => $extraction->ore_composition,
        ];

        return response()->json($data);
    }

    /**
     * Display extraction list for specific structure
     *
     * @param int $structureId
     * @return \Illuminate\View\View
     */
    public function extractions($structureId)
    {
        // Reject obviously-bad URLs up front. A non-numeric structureId
        // (typo'd link, paste error) would otherwise reach the query and
        // silently return an empty paginated result rendered as a blank
        // page; 404 is a clear server-side signal instead.
        if (!is_numeric($structureId) || (int) $structureId <= 0) {
            abort(404);
        }

        $structureId = (int) $structureId;

        $extractions = MoonExtraction::where('structure_id', $structureId)
            ->with(['structure'])
            ->orderBy('extraction_start_time', 'desc')
            ->paginate(20);

        // Batch-load display names to prevent N+1 queries
        MoonExtraction::loadDisplayNames($extractions->getCollection());

        // Calculate values for each extraction
        foreach ($extractions as $extraction) {
            if ($extraction->ore_composition) {
                $extraction->calculated_value = $this->computeDisplayValue($extraction);
            }
        }

        // If the page returns zero extractions AND no row exists in
        // `corporation_structures` for this id, we're looking at an
        // unknown / never-tracked structure → 404. Otherwise (no
        // extractions but the structure DOES exist in SeAT, e.g. one
        // with no mining cycle yet) render the page with empty results
        // and the structure name so the operator gets context.
        $structure = $extractions->first()?->structure ?? null;
        if (!$structure && $extractions->isEmpty()) {
            $structureExists = DB::table('corporation_structures')
                ->where('structure_id', $structureId)
                ->exists();
            if (!$structureExists) {
                abort(404);
            }
        }

        return view('mining-manager::moon.extractions', compact('extractions', 'structure'));
    }

    /**
     * Display active moon extractions
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function active(Request $request)
    {
        $corporationId = $request->input('corporation_id');

        // Get active extractions (currently extracting)
        $query = MoonExtraction::where('status', 'extracting')
            ->where('chunk_arrival_time', '>=', Carbon::now())
            ->with(['structure', 'corporation']);

        if ($corporationId) {
            $query->where('corporation_id', $corporationId);
        }

        $activeExtractions = $query->orderBy('chunk_arrival_time')->get();

        // Batch-load display names to prevent N+1 queries
        MoonExtraction::loadDisplayNames($activeExtractions);

        // Calculate values and times for each extraction
        foreach ($activeExtractions as $extraction) {
            // Calculate estimated value if ore composition available
            if ($extraction->ore_composition) {
                $extraction->calculated_value = $this->computeDisplayValue($extraction);
            }

            // Calculate time until chunk arrival
            $extraction->hours_until_arrival = Carbon::now()->diffInHours($extraction->chunk_arrival_time, false);
            $extraction->time_until_arrival = Carbon::now()->diff($extraction->chunk_arrival_time)->format('%d days, %h hours, %i minutes');

            // Calculate time until expiry (uses fractured_at when available)
            $expiryTime = $extraction->getExpiryTime();
            if ($expiryTime && $expiryTime->isFuture()) {
                $extraction->hours_until_decay = Carbon::now()->diffInHours($expiryTime, false);
                $extraction->time_until_decay = Carbon::now()->diff($expiryTime)->format('%d days, %h hours, %i minutes');
            } elseif ($extraction->natural_decay_time) {
                $extraction->hours_until_decay = Carbon::now()->diffInHours($extraction->natural_decay_time, false);
                $extraction->time_until_decay = Carbon::now()->diff($extraction->natural_decay_time)->format('%d days, %h hours, %i minutes');
            }
        }

        // Get statistics for the view
        $totalValue = $activeExtractions->sum('calculated_value');

        $arrivingSoon = $activeExtractions->filter(function ($extraction) {
            return $extraction->hours_until_arrival <= 24 && $extraction->hours_until_arrival > 0;
        })->count();

        // Get extractions arriving within 24 hours for the urgent section
        $imminentArrivals = $activeExtractions->filter(function ($extraction) {
            return $extraction->hours_until_arrival <= 24 && $extraction->hours_until_arrival > 0;
        });

        return view('mining-manager::moon.active', compact(
            'activeExtractions',
            'totalValue',
            'arrivingSoon',
            'imminentArrivals'
        ));
    }

    /**
     * Display moon extraction simulator
     *
     * @return \Illuminate\View\View
     */
    public function calculator(MoonFinderService $finder, MoonValuation $valuation, SettingsManagerService $settings)
    {
        $this->authorizeSimulator();

        return view('mining-manager::moon.calculator', [
            'scannedMoonCount' => $finder->scannedMoonCount(),
            'finderRegions' => $finder->regions(),
            'finderOres' => $finder->oreOptions(),
            'pricesUpdatedAt' => $valuation->pricesUpdatedAt(),
            // Raw moon ore barely trades, so the page leads with what it
            // refines into, which is also what tax is worked out on. Find Moons
            // can still be switched to ore value per search, and the page says
            // when the figure shown is not the one taxed.
            'defaultBasis' => 'refined',
            'taxBasis' => 'refined',
            'features' => $settings->getFeatureFlags(),
            'unscannedRefineryMoons' => $this->unscannedRefineryMoons($settings),
            'canSeeMoonIncome' => $this->canSeeMoonIncome(),
        ]);
    }

    /**
     * The moons our refineries sit on that nobody has scanned into SeAT. The
     * simulator only works from a scan and its moon box only lists scanned
     * moons, so without this those moons would simply be missing, with
     * nothing to say why.
     *
     * @return array<int, string> "moon (refinery)", sorted
     */
    private function unscannedRefineryMoons(SettingsManagerService $settings): array
    {
        try {
            $corporationId = (int) $settings->getTaxProgramCorporationId();
            if ($corporationId <= 0) {
                return [];
            }

            $refineries = app(\MiningManager\Services\Moon\RefineryService::class);
            $moonIds = array_filter($refineries->moonIdsForStructures($refineries->presentRefineryIds($corporationId)));
            if (!$moonIds) {
                return [];
            }

            $scanned = DB::table('universe_moon_contents')
                ->whereIn('moon_id', array_values($moonIds))
                ->distinct()
                ->pluck('moon_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $unscanned = array_filter($moonIds, fn ($moonId) => !in_array((int) $moonId, $scanned, true));
            if (!$unscanned) {
                return [];
            }

            $moonNames = DB::table('moons')->whereIn('moon_id', array_values($unscanned))->pluck('name', 'moon_id')->all();
            $refineryNames = DB::table('universe_structures')->whereIn('structure_id', array_keys($unscanned))->pluck('name', 'structure_id')->all();

            $list = [];
            foreach ($unscanned as $structureId => $moonId) {
                $moon = $moonNames[$moonId] ?? "Moon {$moonId}";
                $list[] = isset($refineryNames[$structureId]) ? "{$moon} ({$refineryNames[$structureId]})" : $moon;
            }
            sort($list);

            return $list;
        } catch (\Throwable $e) {
            Log::warning('Mining Manager: could not list unscanned refinery moons: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Simulate extraction for a given moon (AJAX endpoint)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function simulate(Request $request, MoonFinderService $finder)
    {
        $this->authorizeSimulator();

        $moonId = (int) $request->input('moon_id');
        $extractionDays = $request->input('extraction_days', 14);

        if ($moonId <= 0) {
            return response()->json(['error' => 'Moon ID is required'], 400);
        }

        // Validate extraction days (6-56 days per EVE mechanics)
        $extractionDays = max(6, min(56, (int) $extractionDays));

        $basis = $request->input('basis') === 'refined' ? 'refined' : 'ore';

        // Our refinery on this moon, if there is one, decides where the rig
        // choices start. A failure here must not stop the simulation.
        $assessed = null;
        try {
            $assessed = $finder->assess($moonId, $basis);
        } catch (\Throwable $e) {
            Log::warning('Mining Manager: moon assessment failed', ['moon_id' => $moonId, 'error' => $e->getMessage()]);
        }

        $fitted = $this->fittedOnMoon($assessed['station'] ?? null);
        $fit = $this->requestedFit($request) ?? [
            'hull' => $fitted['hull'] ?? \MiningManager\Services\Moon\RefineryService::ATHANOR,
            'tiers' => array_map(fn ($tier) => (int) ($tier ?? 0), $fitted['tiers'] ?? []),
        ];

        $result = $this->extractionService->simulateExtraction($moonId, $extractionDays, $fit);

        if (!$result) {
            return response()->json(['error' => 'Moon not found or not scanned'], 404);
        }

        $result['fitted'] = $fitted;
        $result['rig_summary'] = $this->rigSummary($result['rig']);
        $result['rig_notices'] = $this->rigNotices($result['rig'], $fitted);

        // Quality and suggestions come on top of the simulation. If either
        // fails, the simulation still comes back.
        try {
            $result['quality'] = $assessed['quality'] ?? null;
            $result['station'] = $assessed['station'] ?? null;

            $result['suggestions'] = $finder->betterMoons(
                $moonId,
                $extractionDays,
                $basis,
                $this->positiveInt($request->input('scope_constellation_id')),
                $this->positiveInt($request->input('scope_region_id'))
            );
        } catch (\Throwable $e) {
            Log::warning('Mining Manager: moon quality or suggestions failed', [
                'moon_id' => $moonId,
                'error' => $e->getMessage(),
            ]);
        }

        // Refinery against Metenox, in the corporation's own income. Like the
        // rest, a failure here must not cost the simulation.
        if ($this->canSeeMoonIncome()) {
            try {
                $result['income'] = app(\MiningManager\Services\Moon\MoonIncomeEstimate::class)->forSimulation($result);
            } catch (\Throwable $e) {
                Log::warning('Mining Manager: moon income estimate failed', [
                    'moon_id' => $moonId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json($result);
    }

    /**
     * Scanned moons whose name contains the typed text, for the simulator's moon box.
     */
    public function scannedMoons(Request $request, MoonFinderService $finder)
    {
        $this->authorizeSimulator();

        return response()->json([
            'results' => $finder->moonsNamed((string) $request->input('q', '')),
        ]);
    }

    /**
     * Find Moons: one page of constellations or systems holding scanned moons,
     * matched by name and narrowed by any region or constellation picked.
     */
    public function finderLocations(Request $request, MoonFinderService $finder)
    {
        $this->authorizeSimulator();

        $level = $request->input('level') === 'system' ? 'system' : 'constellation';
        $text = $request->input('q');

        return response()->json($finder->places(
            $level,
            [
                'region_id' => $this->positiveInt($request->input('region_id')),
                'constellation_id' => $level === 'system' ? $this->positiveInt($request->input('constellation_id')) : null,
            ],
            is_string($text) ? $text : '',
            $this->positiveInt($request->input('page')) ?? 1
        ));
    }

    /**
     * Find Moons search (AJAX endpoint)
     */
    public function finderSearch(Request $request, MoonFinderService $finder)
    {
        $this->authorizeSimulator();

        return response()->json($finder->search($finder->normalizeCriteria($request->all())));
    }

    /**
     * Find Moons results as CSV: every match, not one page.
     */
    public function finderExport(Request $request, MoonFinderService $finder)
    {
        $this->authorizeSimulator();

        if (!$this->dataExportIsAllowed()) {
            return $this->refuseDataExport($request);
        }

        $result = $finder->search($finder->normalizeCriteria($request->all()), false);

        $qualityLabels = [];
        foreach (MoonFinderService::QUALITY_ORDER as $key) {
            $qualityLabels[$key] = trans('mining-manager::moons.' . $key);
        }

        $filename = 'moon_finder_' . Carbon::now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($result, $qualityLabels) {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'Moon', 'Moon ID', 'System', 'Security', 'Constellation', 'Region',
                'Class', 'Moon ore %', 'R4 %', 'R8 %', 'R16 %', 'R32 %', 'R64 %', 'Ores',
                'Days', 'Ore value (ISK)', 'Refined value (ISK)', 'Quality', 'Top % of class',
                'Our refinery', 'Refinery corporation', 'Claimed by', 'Claim note',
                'Watching', 'Watch note',
            ]);

            foreach ($result['rows'] as $row) {
                // As the game shows it: anything above zero reads at least 0.1.
                $security = $row['security'] > 0 && $row['security'] < 0.05 ? 0.1 : round($row['security'], 1);

                $ores = [];
                foreach ($row['ores'] as $ore) {
                    $ores[] = $ore['name'] . ' ' . $ore['percent'] . '%';
                }

                fputcsv($file, [
                    $row['name'],
                    $row['moon_id'],
                    $row['system'],
                    $row['security_band'] === 'wormhole' ? '' : number_format($security, 1),
                    $row['constellation'],
                    $row['region'],
                    $row['class'] ?? '',
                    $row['moon_ore_percent'],
                    $row['rarity_percent']['R4'],
                    $row['rarity_percent']['R8'],
                    $row['rarity_percent']['R16'],
                    $row['rarity_percent']['R32'],
                    $row['rarity_percent']['R64'],
                    implode('; ', $ores),
                    $result['days'],
                    $row['ore_value'],
                    $row['refined_value'],
                    $row['quality'] ? $qualityLabels[$row['quality']['key']] : '',
                    $row['quality']['top_percent'] ?? '',
                    $row['station']['structure'] ?? '',
                    $row['station']['corporation'] ?? '',
                    $row['claim'] ? ($row['claim']['claimed_by'] ?? trans('mining-manager::moons.claim_unknown')) : '',
                    $row['claim']['note'] ?? '',
                    $row['watch'] ? 'Yes' : '',
                    $row['watch']['note'] ?? '',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Report that another corporation holds a moon, or update what we know
     * about one that is already reported.
     */
    public function claimMoon(Request $request)
    {
        $this->authorizeSimulator();

        $moonId = $this->positiveInt($request->input('moon_id'));
        if ($moonId === null || !$this->isKnownMoon($moonId)) {
            return response()->json(['error' => trans('mining-manager::moons.claim_unknown_moon')], 422);
        }

        $request->validate([
            'claimed_by' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
        ]);

        [$characterId, $characterName] = $this->actor();

        // Closing the old claim and opening the new one is one act. Apart,
        // two people reporting the same moon at the same moment can both
        // close and both insert, and the moon ends up with two open claims.
        // The lock takes the (moon_id, cleared_at) range, so the second one
        // waits rather than reading a row that is about to change.
        $claim = DB::transaction(function () use ($request, $moonId, $characterId, $characterName) {
            MoonClaim::where('moon_id', $moonId)
                ->whereNull('cleared_at')
                ->lockForUpdate()
                ->get();

            // A second report replaces the first rather than sitting beside
            // it, and the old row stays closed for the history.
            $this->closeClaims($moonId, $characterId, $characterName);

            return MoonClaim::create([
                'moon_id' => $moonId,
                'claimed_by' => $this->trimmedOrNull($request->input('claimed_by')),
                'note' => $this->trimmedOrNull($request->input('note')),
                'character_id' => $characterId,
                'character_name' => $characterName,
            ]);
        });

        return response()->json([
            'claim' => [
                'claimed_by' => $claim->claimed_by,
                'note' => $claim->note,
                'reported_by' => $claim->character_name,
                'reported_at' => (string) $claim->created_at,
            ],
        ]);
    }

    /**
     * The moon turned out to be free, so close the claim on it.
     */
    public function clearMoonClaim(Request $request)
    {
        $this->authorizeSimulator();

        $moonId = $this->positiveInt($request->input('moon_id'));
        if ($moonId === null) {
            return response()->json(['error' => trans('mining-manager::moons.claim_unknown_moon')], 422);
        }

        [$characterId, $characterName] = $this->actor();
        $this->closeClaims($moonId, $characterId, $characterName);

        return response()->json(['claim' => null]);
    }

    /**
     * Put a moon on the watchlist, or update the note on one already there.
     */
    public function watchMoon(Request $request)
    {
        $this->authorizeSimulator();

        $moonId = $this->positiveInt($request->input('moon_id'));
        if ($moonId === null || !$this->isKnownMoon($moonId)) {
            return response()->json(['error' => trans('mining-manager::moons.claim_unknown_moon')], 422);
        }

        $request->validate(['note' => 'nullable|string|max:255']);

        [$characterId, $characterName] = $this->actor();

        $watch = MoonWatch::updateOrCreate(
            ['moon_id' => $moonId],
            [
                'note' => $this->trimmedOrNull($request->input('note')),
                'character_id' => $characterId,
                'character_name' => $characterName,
            ]
        );

        return response()->json([
            'watch' => [
                'note' => $watch->note,
                'added_by' => $watch->character_name,
                'added_at' => (string) $watch->created_at,
            ],
        ]);
    }

    /**
     * Take a moon off the watchlist.
     */
    public function unwatchMoon(Request $request)
    {
        $this->authorizeSimulator();

        $moonId = $this->positiveInt($request->input('moon_id'));
        if ($moonId === null) {
            return response()->json(['error' => trans('mining-manager::moons.claim_unknown_moon')], 422);
        }

        MoonWatch::where('moon_id', $moonId)->delete();

        return response()->json(['watch' => null]);
    }

    private function closeClaims(int $moonId, ?int $characterId, ?string $characterName): void
    {
        MoonClaim::where('moon_id', $moonId)
            ->whereNull('cleared_at')
            ->update([
                'cleared_at' => Carbon::now(),
                'cleared_by' => $characterId,
                'cleared_by_name' => $characterName,
            ]);
    }

    private function trimmedOrNull($value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : $value;
    }

    /**
     * Who is acting: [character_id, character_name] of their main character.
     */
    private function actor(): array
    {
        $characterId = auth()->user()->main_character_id ?? null;
        $name = $characterId
            ? DB::table('character_infos')->where('character_id', $characterId)->value('name')
            : null;

        return [$characterId, $name];
    }

    /**
     * Any one of SIMULATOR_ABILITIES. The OR cannot be a single can:
     * middleware, so every simulator and Find Moons endpoint asks this.
     */
    private function canUseSimulator(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny(self::SIMULATOR_ABILITIES);
    }

    /**
     * The simulator's income comparison is the corporation's money, not a
     * member's, so it needs Director or Admin. Admin is asked separately
     * because the tiers are inherited in the controllers, not the gate.
     */
    private function canSeeMoonIncome(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->can('mining-manager.director')
            || $user->can('mining-manager.admin')
        );
    }

    private function authorizeSimulator(): void
    {
        if (!$this->canUseSimulator()) {
            abort(403, trans('mining-manager::moons.finder_no_access'));
        }
    }

    /**
     * The chunk's own window, for the calendar to place it: hours of mining
     * after fracture, and minutes from arrival until it fractures on its own.
     * Both come from the chunk's rig, which only the server can read.
     */
    private function addChunkWindow(MoonExtraction $extraction): void
    {
        $extraction->ready_hours = $extraction->getReadyDurationHours();
        $extraction->auto_fracture_minutes = round($extraction->getAutoFractureDelayMinutes(), 1);
    }

    /**
     * The refinery type and rig tiers a simulation asked for, or null to start
     * from what is fitted.
     */
    private function requestedFit(Request $request): ?array
    {
        $hull = (int) $request->input('hull', 0);

        if (!in_array($hull, \MiningManager\Services\Moon\RefineryService::REFINERY_TYPE_IDS, true)) {
            return null;
        }

        $tiers = [];
        foreach (['efficiency', 'stability', 'proficiency'] as $kind) {
            $tiers[$kind] = max(0, min(2, (int) $request->input('rig_' . $kind, 0)));
        }

        return ['hull' => $hull, 'tiers' => $tiers];
    }

    /**
     * What is fitted on the refinery at this moon: its type and each rig kind's
     * tier, 0 for none, null when SeAT cannot tell.
     *
     * From the rig slots in SeAT's copy of the assets when it can see them;
     * otherwise the timer rig from the refinery's latest chunk, which EVE timed
     * with whatever was fitted, and the Athanor's yield rig left unknown.
     */
    private function fittedOnMoon(?array $station): ?array
    {
        $structureId = (int) ($station['structure_id'] ?? 0);
        if ($structureId <= 0) {
            return null;
        }

        $refineries = app(\MiningManager\Services\Moon\RefineryService::class);
        $hull = $refineries->hullTypes([$structureId])[$structureId] ?? null;
        $tiers = ['efficiency' => null, 'stability' => null, 'proficiency' => null];
        $source = null;

        if ($refineries->assetsVisible([$structureId])[$structureId] ?? false) {
            $tiers = array_fill_keys(array_keys($tiers), 0);
            foreach ($refineries->fittedRigSummary([$structureId])[$structureId]['rigs'] as $rig) {
                $tiers[$rig['kind']] = $rig['tier'];
            }
            $source = 'assets';
        } else {
            $latest = MoonExtraction::where('structure_id', $structureId)
                ->whereNotNull('natural_decay_time')
                ->orderByDesc('chunk_arrival_time')
                ->first()
                ?? MoonExtractionHistory::where('structure_id', $structureId)
                    ->whereNotNull('natural_decay_time')
                    ->orderByDesc('chunk_arrival_time')
                    ->first();

            $timerTier = $latest ? $latest->timerRigTier() : null;
            if ($timerTier !== null && $latest) {
                $tiers[$hull === \MiningManager\Services\Moon\RefineryService::TATARA ? 'proficiency' : 'stability'] = $timerTier;
                $source = 'timer';
            }
        }

        return [
            'structure_id' => $structureId,
            'structure' => $station['structure'] ?? ('Structure ' . $structureId),
            'hull' => $hull,
            'tiers' => $tiers,
            'source' => $source,
        ];
    }

    /**
     * One line saying what the simulation ran with.
     */
    private function rigSummary(array $rig): string
    {
        $hull = $rig['hull'] === \MiningManager\Services\Moon\RefineryService::TATARA ? 'Tatara' : 'Athanor';
        $minutes = (int) round($rig['auto_fracture_minutes']);
        $fracture = intdiv($minutes, 60) . 'h' . ($minutes % 60 ? ' ' . ($minutes % 60) . 'm' : '');

        if (!$rig['names']) {
            return trans('mining-manager::moons.rig_summary_none', ['hull' => $hull]);
        }

        return trans('mining-manager::moons.rig_summary', [
            'fit' => $hull . ', ' . implode(' + ', $rig['names']),
            'yield' => rtrim(rtrim(number_format($rig['yield_bonus'], 1), '0'), '.'),
            'window' => $rig['mining_window_hours'],
            'fracture' => $fracture,
        ]);
    }

    /**
     * A line for each choice that differs from what our refinery at this moon
     * has fitted, so nobody mistakes a what-if for the real thing.
     *
     * @return string[]
     */
    private function rigNotices(array $rig, ?array $fitted): array
    {
        if (!$fitted) {
            return [];
        }

        $names = ['efficiency' => 'Moon Drilling Efficiency', 'stability' => 'Moon Drilling Stability', 'proficiency' => 'Moon Drilling Proficiency'];
        $tierName = fn (string $kind, int $tier) => $tier > 0
            ? \MiningManager\Services\Moon\MoonDrillingRigs::RIGS[\MiningManager\Services\Moon\MoonDrillingRigs::typeFor($kind, $tier)]['name']
            : trans('mining-manager::moons.rig_none_of_kind', ['kind' => $names[$kind]]);
        $hullName = fn ($hull) => $hull === \MiningManager\Services\Moon\RefineryService::TATARA ? 'Tatara' : 'Athanor';

        if ($fitted['hull'] && $fitted['hull'] !== $rig['hull']) {
            return [trans('mining-manager::moons.rig_notice_hull', [
                'structure' => $fitted['structure'],
                'fitted' => $hullName($fitted['hull']),
                'chosen' => $hullName($rig['hull']),
            ])];
        }

        $notices = [];

        foreach ($rig['tiers'] as $kind => $chosenTier) {
            $fittedTier = $fitted['tiers'][$kind] ?? null;

            if ($fittedTier === null) {
                if ($kind === 'efficiency') {
                    $notices[] = trans('mining-manager::moons.rig_notice_unknown', ['structure' => $fitted['structure']]);
                }
                continue;
            }

            if ($fittedTier !== $chosenTier) {
                $notices[] = trans('mining-manager::moons.rig_notice_differs', [
                    'structure' => $fitted['structure'],
                    'fitted' => $tierName($kind, $fittedTier),
                    'chosen' => $tierName($kind, $chosenTier),
                ]);
            }
        }

        return $notices;
    }

    private function positiveInt($value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * A moon somebody has scanned, which is the only kind any page here can
     * show.
     *
     * Without this a mistyped id writes a perfectly good claim row that
     * renders nowhere, and cannot be cleared either, because clearing is a
     * button on a search result. It just sits in the table.
     */
    private function isKnownMoon(int $moonId): bool
    {
        return DB::table('universe_moon_contents')
            ->where('moon_id', $moonId)
            ->exists();
    }

    /**
     * Report a jackpot extraction (member-accessible)
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reportJackpot($id)
    {
        try {
            $extraction = MoonExtraction::findOrFail($id);

            // Pre-check: short-circuit on an already-jackpot extraction so we
            // can show the friendlier "already marked" message instead of
            // the "race lost" path below. This is racy on its own, but the
            // atomic claim further down is the actual correctness guard.
            if ($extraction->is_jackpot) {
                return redirect()->route('mining-manager.moon.show', $extraction->id)
                    ->with('info', 'This extraction is already marked as a jackpot.');
            }

            // Only allow reporting for extractions where the chunk has arrived
            if ($extraction->chunk_arrival_time->isFuture()) {
                return redirect()->route('mining-manager.moon.show', $extraction->id)
                    ->with('error', 'Cannot report jackpot — the chunk has not arrived yet.');
            }

            // Get the reporting character
            $characterId = auth()->user()->main_character_id ?: auth()->user()->id;
            $characterName = DB::table('character_infos')
                ->where('character_id', $characterId)
                ->value('name') ?? 'Unknown';

            // ATOMIC CLAIM: flip is_jackpot from false→true via compare-and-swap.
            // Without this, two members hitting "Report Jackpot" within the same
            // request window both pass the check above, both save, both fire
            // sendJackpotDetected — duplicate Discord pings for one real event.
            //
            // The where('is_jackpot', false) clause makes this row-level safe:
            // only the worker that flips the flag from false→true gets back
            // claimed=1; everyone else gets 0 and bails. The other jackpot_*
            // metadata columns (detected_at, reported_by, verified) ride along
            // in the same UPDATE so they're consistent with the flag state.
            //
            // Same shape as the StructureAlertHandler dedup latch from the
            // 2026-04-28 audit pass.
            $claimed = MoonExtraction::where('id', $extraction->id)
                ->where('is_jackpot', false)
                ->update([
                    'is_jackpot' => true,
                    'jackpot_detected_at' => now(),
                    'jackpot_reported_by' => $characterId,
                    // null = not yet verified by mining data; verified by
                    // DetectJackpotsCommand once enough mining is observed.
                    'jackpot_verified' => null,
                ]);

            if ($claimed === 0) {
                // Lost the race — another member's request flipped the flag
                // between our pre-check and the atomic UPDATE. Show the same
                // friendly message as the pre-check path.
                return redirect()->route('mining-manager.moon.show', $extraction->id)
                    ->with('info', 'This extraction is already marked as a jackpot.');
            }

            // Refresh local model so the notification dispatch path sees the
            // updated is_jackpot=true (calculateValueWithJackpotBonus depends
            // on the flag being set on the in-memory model).
            $extraction->refresh();

            // Send webhook notification
            try {
                $structure = DB::table('universe_structures')
                    ->where('structure_id', $extraction->structure_id)
                    ->first();

                $systemName = $structure
                    ? (DB::table('solar_systems')->where('system_id', $structure->solar_system_id)->value('name') ?? 'Unknown')
                    : 'Unknown';

                // Load display names for moon_name
                MoonExtraction::loadDisplayNames(collect([$extraction]));

                $baseUrl = rtrim(config('app.url', ''), '/');

                // Apply ~2.0x jackpot multiplier so the notification reflects
                // the post-reprocessing value rather than the ESI-predicted base.
                // is_jackpot was just set to true above so the multiplier kicks in.
                $jackpotValue = (int) round(
                    $extraction->calculateValueWithJackpotBonus((float) ($extraction->estimated_value ?? 0))
                );

                $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);
                $notificationService->sendJackpotDetected([
                    'moon_name' => $extraction->moon_name ?? 'Unknown Moon',
                    'structure_name' => $structure->name ?? "Structure {$extraction->structure_id}",
                    'system_name' => $systemName,
                    'detected_by' => $characterName,
                    'reported_by' => $characterName,
                    'estimated_value' => $jackpotValue,
                    'ore_summary' => $extraction->buildOreSummary(),
                    'extraction_id' => $extraction->id,
                    'extraction_url' => $baseUrl . '/mining-manager/moon/' . $extraction->id,
                ]);
            } catch (\Exception $e) {
                \Log::warning("Mining Manager: Failed to send jackpot notification: {$e->getMessage()}");
            }

            return redirect()->route('mining-manager.moon.show', $extraction->id)
                ->with('success', "Jackpot reported for {$extraction->moon_name}! It will be verified automatically when mining data arrives.");

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error reporting jackpot: ' . $e->getMessage());
        }
    }

    /**
     * Director-only Metenox cargo readout page.
     *
     * Lists every Metenox Moon Drill in scope, with its current
     * MoonMaterialBay contents and a "last polled" timestamp. Uses
     * SeAT's existing corporation_assets mirror — no new ESI calls.
     *
     * Scope model (2026-05-27 admin-picker rev):
     *   - Director (mining-manager.director, non-admin): locked to the
     *     **Moon Owner Corporation** (Settings → Setup →
     *     `general.moon_owner_corporation_id`). Matches the Past
     *     Extractions table convention and the scanner notification
     *     scope, so what they see = what gets alerted.
     *   - Admin (mining-manager.admin): sees ALL corps with at least one
     *     Metenox by default, AND gets a corp-picker dropdown to narrow
     *     to one corp (via `?corporation_id=X`). Lets multi-corp installs
     *     diagnose drills across the whole alliance without losing the
     *     deterministic single-corp default.
     *
     * The scanner notification (ScanMetenoxCargoFillCommand) stays Moon
     * Owner Corp only by design — alerts should fire for the operator's
     * primary scope, not every admin-visible corp.
     *
     * Route is gated by `can:mining-manager.director` middleware. When
     * a non-admin operator hasn't configured a Moon Owner Corp yet, the
     * page renders an empty-state explaining how to fix it.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function metenoxCargo(Request $request)
    {
        $settings = app(\MiningManager\Services\Configuration\SettingsManagerService::class);
        $cargoService = app(MetenoxCargoService::class);

        // Permission split: admins get the picker. Directors stay locked
        // to Moon Owner Corp.
        $isAdmin = auth()->user()?->can('mining-manager.admin') ?? false;

        // Moon Owner Corp is the universal default for both roles. Admin's
        // picker can switch to any other Metenox-owning corp, or the
        // aggregate "all corps" view via the `all` sentinel.
        $moonOwnerCorpId = $settings->getSetting('general.moon_owner_corporation_id');
        $moonOwnerCorpId = $moonOwnerCorpId !== null ? (int) $moonOwnerCorpId : null;

        // Picker dataset: every corp SeAT has Metenoxes for, ordered by
        // name. Only populated for admins (saves the lookup for directors
        // who can't use the picker anyway).
        $availableCorps = $isAdmin
            ? $cargoService->corporationsWithMetenoxes()
            : collect();

        // Parse the admin's `?corporation_id=` selection:
        //   absent     → default (Moon Owner Corp, or all-corps if unset)
        //   "all"      → aggregate view across every corp with a drill
        //   numeric    → narrow to that corp (whitelisted)
        //   invalid    → silently fall back to default
        $requestedScope = $request->query('corporation_id');
        $showAllCorps   = false;
        $requestedCorpId = null;

        if ($isAdmin && $requestedScope !== null && $requestedScope !== '') {
            if ($requestedScope === 'all') {
                $showAllCorps = true;
            } else {
                $candidate = (int) $requestedScope;
                $isValid = $availableCorps->contains(function ($row) use ($candidate) {
                    return (int) $row->corporation_id === $candidate;
                });
                if ($isValid) {
                    $requestedCorpId = $candidate;
                }
                // unknown corp_id → ignore, drop to default below
            }
        }

        // Resolve final scope.
        if ($isAdmin) {
            if ($requestedCorpId !== null) {
                // Admin picked a specific corp.
                $corpIdsToShow = [$requestedCorpId];
                $filterCorpId  = $requestedCorpId;
            } elseif ($showAllCorps) {
                // Admin chose the aggregate view explicitly.
                $corpIdsToShow = $availableCorps->pluck('corporation_id')
                    ->map(fn ($id) => (int) $id)->all();
                $filterCorpId  = null;
            } elseif ($moonOwnerCorpId !== null) {
                // Admin default: Moon Owner Corp (matches director view so
                // the page looks the same regardless of who's logged in).
                $corpIdsToShow = [$moonOwnerCorpId];
                $filterCorpId  = $moonOwnerCorpId;
            } else {
                // Moon Owner Corp isn't set — admin needs SOMETHING to look
                // at, so fall back to all-corps aggregate. The view shows
                // a hint badge so the admin knows this isn't the normal
                // landing scope.
                $corpIdsToShow = $availableCorps->pluck('corporation_id')
                    ->map(fn ($id) => (int) $id)->all();
                $filterCorpId  = null;
                $showAllCorps  = true;
            }
        } else {
            // Director: Moon Owner Corp only.
            $corpIdsToShow = $moonOwnerCorpId !== null ? [$moonOwnerCorpId] : [];
            $filterCorpId  = $moonOwnerCorpId;
        }

        // Resolve corp names for every corp shown + every corp in the
        // picker (so the dropdown labels resolve even before selection).
        $namesNeeded = array_unique(array_merge(
            $corpIdsToShow,
            $availableCorps->pluck('corporation_id')->map(fn ($id) => (int) $id)->all(),
            $moonOwnerCorpId !== null ? [$moonOwnerCorpId] : []
        ));
        $corpNames = !empty($namesNeeded)
            ? DB::table('corporation_infos')
                ->whereIn('corporation_id', $namesNeeded)
                ->pluck('name', 'corporation_id')
                ->all()
            : [];

        // homeCorpIds = the list the picker iterates over (admin: all
        // metenox-owning corps; director: just the one or none).
        $homeCorpIds = $isAdmin
            ? $availableCorps->pluck('corporation_id')->map(fn ($id) => (int) $id)->all()
            : $corpIdsToShow;

        // Build the page-level data structure: one entry for the single
        // moon-owner corp (or empty if it's not configured).
        $perCorp = [];
        foreach ($corpIdsToShow as $corpId) {
            $perCorp[$corpId] = [
                'corporation_id'    => $corpId,
                'corporation_name'  => $corpNames[$corpId] ?? ('Corporation #' . $corpId),
                'summaries'         => $cargoService->summaryForCorporation($corpId),
                'cargo_rows'        => $cargoService->forCorporation($corpId),
                'known_structures'  => $cargoService->knownStructuresForCorporation($corpId),
            ];
        }

        // ISK valuation pass. Collect every unique type_id across every drill
        // visible on the page, then ask PriceProviderService once for the
        // whole batch (MC PricingService is the primary; Jita/Fuzzwork is
        // the fallback chain MM already configured). Computing prices in one
        // shot avoids N round-trips per type when rendering.
        //
        // Failure modes are tolerated: if pricing fails, $prices ends up
        // empty and the page renders qty-only (no "≈ X.X B ISK" subtitle).
        // This matches the pattern other MM pages use for non-fatal pricing.
        $allTypeIds = [];
        foreach ($perCorp as $entry) {
            foreach ($entry['cargo_rows'] as $row) {
                $allTypeIds[(int) $row->type_id] = true;
            }
        }
        $prices = [];
        if (!empty($allTypeIds)) {
            try {
                $prices = app(PriceProviderService::class)->getPrices(array_keys($allTypeIds));
            } catch (\Exception $e) {
                \Log::warning('Metenox cargo: failed to fetch prices, rendering quantity-only', [
                    'error' => $e->getMessage(),
                    'type_count' => count($allTypeIds),
                ]);
                $prices = [];
            }
        }

        // Now annotate each cargo row with its computed ISK value and each
        // summary row with the drill-level total. The blade reads these
        // directly without having to know about pricing at all.
        $perDrillIsk = [];                   // structure_id => total ISK in that bay
        $totalIsk    = 0.0;                  // page-wide sum (visible scope only)
        foreach ($perCorp as $corpId => $entry) {
            foreach ($entry['cargo_rows'] as $row) {
                $unitPrice = $prices[(int) $row->type_id] ?? null;
                $rowValue  = $unitPrice !== null ? ($unitPrice * (float) $row->total_quantity) : null;
                // Decorate the row in place (stdClass from DB::table()->get()).
                $row->unit_price = $unitPrice;
                $row->isk_value  = $rowValue;
                if ($rowValue !== null) {
                    $perDrillIsk[(int) $row->structure_id] =
                        ($perDrillIsk[(int) $row->structure_id] ?? 0.0) + $rowValue;
                    $totalIsk += $rowValue;
                }
            }
        }

        // Page-wide stats for the header chips. Counts the visible scope,
        // not the entire install, so the chip numbers match what the user
        // actually sees below.
        $totalDrills    = 0;
        $totalUnits     = 0;
        $totalM3        = 0.0;
        $emptyDrills    = 0;
        $fillPctSum     = 0.0;
        $fillPctCount   = 0;
        $criticalCount  = 0;          // drills at >= 85% full
        $oldestPollAt   = null;
        foreach ($perCorp as $entry) {
            $totalDrills += $entry['known_structures']->count();
            foreach ($entry['summaries'] as $row) {
                $totalUnits += (int) $row->total_units;
                $totalM3    += (float) ($row->total_m3 ?? 0);
                $fillPctSum += (float) ($row->fill_pct ?? 0);
                $fillPctCount++;
                if (($row->fill_state ?? '') === 'critical') {
                    $criticalCount++;
                }
                if ($row->last_polled_at !== null) {
                    $rowPoll = Carbon::parse($row->last_polled_at);
                    if ($oldestPollAt === null || $rowPoll->lt($oldestPollAt)) {
                        $oldestPollAt = $rowPoll;
                    }
                }
            }
            // Drills with no cargo rows at all = empty bays. Count by
            // subtracting "drills with cargo" from "all known drills".
            $emptyDrills += $entry['known_structures']->count() - $entry['summaries']->count();
        }
        // Average fill % across visible drills. Empty drills count as 0%
        // toward the average (they're real drills sitting at 0% full),
        // which is what an operator wants to see at a glance.
        $avgFillPct = $totalDrills > 0
            ? round(($fillPctSum / max(1, $totalDrills)), 1)
            : null;

        // Sort drills by per-drill ISK descending within each corp so the
        // most-valuable cargo shows first. Falls back to total_units when
        // pricing is unavailable.
        foreach ($perCorp as $corpId => &$entry) {
            $entry['summaries'] = $entry['summaries']->sortByDesc(function ($row) use ($perDrillIsk) {
                return $perDrillIsk[(int) $row->structure_id] ?? (int) $row->total_units;
            })->values();
        }
        unset($entry);

        return view('mining-manager::moon.metenox-cargo', [
            'perCorp'          => $perCorp,
            'homeCorpIds'      => $homeCorpIds,
            'homeCorpNames'    => $corpNames,
            'filterCorpId'     => $filterCorpId,
            'isAdmin'          => $isAdmin,
            'availableCorps'   => $availableCorps,
            'showAllCorps'     => $showAllCorps,
            'moonOwnerCorpId'  => $moonOwnerCorpId,
            'moonOwnerCorpName' => $moonOwnerCorpId !== null
                ? ($corpNames[$moonOwnerCorpId] ?? ('Corporation #' . $moonOwnerCorpId))
                : null,
            'totalDrills'      => $totalDrills,
            'totalUnits'       => $totalUnits,
            'totalM3'          => $totalM3,
            'emptyDrills'      => $emptyDrills,
            'oldestPollAt'     => $oldestPollAt,
            'perDrillIsk'      => $perDrillIsk,
            'totalIsk'         => $totalIsk,
            'pricingAvailable' => !empty($prices),
            'avgFillPct'       => $avgFillPct,
            'criticalCount'    => $criticalCount,
            'bayCapacityM3'    => \MiningManager\Services\Moon\MetenoxCargoService::MOON_MATERIAL_BAY_CAPACITY_M3,
        ]);
    }
}
