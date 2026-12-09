<?php

namespace MiningManager\Http\Controllers;

use Illuminate\Http\Request;
use Seat\Web\Http\Controllers\Controller;
use MiningManager\Models\MoonExtraction;
use MiningManager\Models\MoonExtractionPlan;
use MiningManager\Services\Moon\MoonPlannerService;
use MiningManager\Services\Moon\RefineryService;
use MiningManager\Services\Configuration\SettingsManagerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * MoonPlannerController — the Moon Extraction Planner.
 *
 * A corp-internal coordination tool (it does NOT control the game). Lets a
 * moon manager / director lay each refinery's projected next pull onto a
 * month calendar and STAGGER arrivals so a small crew can actually mine
 * each chunk before the next lands.
 *
 * Authorization: every action is gated by `mining-manager.moon_manager` OR
 * `mining-manager.director` (admins bypass via SeAT's can() superuser path).
 * The OR can't be expressed with a single `can:` route middleware, so it's
 * enforced here in the constructor.
 */
class MoonPlannerController extends Controller
{
    /**
     * Who may plan pulls: the planner and its blueprints. The section's tabs
     * read the same list to decide whether to show them.
     */
    public const PLANNER_ABILITIES = [
        'mining-manager.moon_manager',
        'mining-manager.director',
    ];

    protected MoonPlannerService $planner;
    protected \MiningManager\Services\Moon\MoonRotationService $rotations;
    protected SettingsManagerService $settings;
    protected RefineryService $refineries;

    public function __construct(
        MoonPlannerService $planner,
        SettingsManagerService $settings,
        \MiningManager\Services\Moon\MoonRotationService $rotations,
        RefineryService $refineries
    ) {
        $this->planner = $planner;
        $this->settings = $settings;
        $this->rotations = $rotations;
        $this->refineries = $refineries;

        // moon_manager OR director (admin bypasses both via can()). Somebody
        // with the Extraction Simulator but not the planner, a Moon Finder
        // for one, reaches this section from the sidebar as well, so the
        // planner's page sends them on to the simulator instead of refusing.
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && $user->canAny(self::PLANNER_ABILITIES)) {
                return $next($request);
            }
            if ($user && $request->isMethod('GET') && $request->routeIs('mining-manager.moon.planner')
                && $user->canAny(MoonController::SIMULATOR_ABILITIES)) {
                return redirect()->route('mining-manager.moon.calculator');
            }
            abort(403, 'You need the Moon Manager or Director role to access the planner.');
        });
    }

    /**
     * Resolve the corporation the planner operates on. The moon owner corp
     * (the corp whose refineries MM tracks for extractions) is the canonical
     * scope, mirroring CheckExtractionArrivalsCommand. Returns null when the
     * operator hasn't configured one yet.
     */
    protected function plannerCorporationId(): ?int
    {
        return $this->settings->getTaxProgramCorporationId();
    }

    /**
     * Render the planner calendar for a month.
     */
    public function index(Request $request)
    {
        $features = $this->settings->getFeatureFlags();
        if (!($features['enable_moon_tracking'] ?? true)) {
            return redirect()->route('mining-manager.dashboard')
                ->with('warning', 'Moon tracking is currently disabled. Enable it in Settings > Features.');
        }

        // Anchor month — the first of the three shown. Moons are set in EVE
        // (UTC) time in-game, so the planner works entirely in UTC.
        $anchor = $request->input('month')
            ? Carbon::parse($request->input('month'))->startOfMonth()
            : Carbon::now()->startOfMonth();

        // Three-month window: anchor + next 2.
        $months = [$anchor->copy(), $anchor->copy()->addMonth(), $anchor->copy()->addMonths(2)];
        $rangeStart = $anchor->copy()->startOfMonth();
        $rangeEnd = $anchor->copy()->addMonths(2)->endOfMonth();

        $corporationId = $this->plannerCorporationId();

        $calendar = [];
        $warnings = [];
        $missedPulls = [];
        $refinerySummaries = [];
        $blueprintList = [];
        $refineryFlags = [];
        $finalPulls = [];
        $tightPairs = [];
        $tightMarks = [];
        $valueProjection = null;
        $minGapHours = $this->planner->getMinGapHours();

        if ($corporationId) {
            // Reconcile planned ↔ actual before display so confirmed/superseded
            // states are fresh, and missed ones show without waiting for the
            // scheduled run. Its message still goes from there.
            $this->planner->reconcile($corporationId);
            $this->planner->markMissed($corporationId);

            $built = $this->buildCalendar($corporationId, $rangeStart, $rangeEnd);
            $calendar = $built['calendar'];
            $warnings = $built['warnings'];
            $missedPulls = $this->missedPulls($corporationId);
            $refinerySummaries = $this->buildRefinerySummaries($corporationId);
            $blueprintList = $this->rotations->listForCorporation($corporationId);

            // Gone, being unanchored, or no drill: marked on the cards and the
            // pulls rather than hidden. Only a gone refinery's pulls are ever
            // taken off, and only once the Refinery Gone check is sure.
            $onPage = array_column($refinerySummaries, 'structure_id');
            foreach ($calendar as $entries) {
                $onPage = array_merge($onPage, array_column($entries, 'structure_id'));
            }
            $refineryFlags = $this->refineries->refineryFlags($corporationId, $onPage);

            foreach (app(\MiningManager\Services\Moon\FinalPulls::class)->forStructures($onPage) as $structureId => $final) {
                $finalPulls[$structureId] = [
                    'plan_id' => $final['plan_id'],
                    'when' => $final['time']->format('D d M Y H:i') . ' EVE',
                    'arrived' => $final['arrived'],
                    'restarted' => $final['restarted'] ? $final['restarted']->format('D d M Y H:i') . ' EVE' : null,
                ];
            }

            ['pairs' => $tightPairs, 'marks' => $tightMarks] = $this->spacingWarnings($corporationId, $rangeStart, $rangeEnd);

            // The calendar matters more than the figures under it, so a
            // projection that fails leaves the planner working without one.
            try {
                $valueProjection = app(\MiningManager\Services\Moon\ValueProjection::class)
                    ->forPlanner($corporationId, $rangeStart, $rangeEnd);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Mining Manager: planner value projection failed: ' . $e->getMessage());
                $valueProjection = null;
            }
        }

        return view('mining-manager::moon.planner', [
            'anchor' => $anchor,
            'months' => $months,
            'calendar' => $calendar,
            'warnings' => $warnings,
            'missedPulls' => $missedPulls,
            'refinerySummaries' => $refinerySummaries,
            'blueprintList' => $blueprintList,
            'refineryFlags' => $refineryFlags,
            'finalPulls' => $finalPulls,
            'tightPairs' => $tightPairs,
            'tightMarks' => $tightMarks,
            'valueProjection' => $valueProjection,
            'spacingLabel' => $this->planner->refinerySpacingLabel(),
            'minGapHours' => $minGapHours,
            'corporationId' => $corporationId,
        ]);
    }

    /**
     * Realign a plan to the time its pull was actually set for in-game.
     *
     * For when the drill went off on a different timer and that time is now
     * the plan. Only this pull moves; later planned pulls for the refinery stay
     * where they are.
     */
    public function realign(Request $request, $id)
    {
        return $this->settleMismatch($request, $id, true);
    }

    /**
     * Keep a plan's time and stop flagging the offset.
     *
     * The pull went ahead off-plan once. The plan keeps the time that was
     * intended, is marked done against the real pull with the variance, and
     * the warning clears. Later planned pulls are left alone here too.
     */
    public function ignoreOffset(Request $request, $id)
    {
        return $this->settleMismatch($request, $id, false);
    }

    /**
     * Both ways of settling a mismatch ask for a reason. An off-plan pull is
     * usually somebody's call under pressure, and the reason, with who made
     * it, is what stops it reading as a mistake later.
     */
    protected function settleMismatch(Request $request, $id, bool $realign)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:300',
        ]);

        $corporationId = $this->plannerCorporationId();
        $plan = MoonExtractionPlan::where('id', $id)
            ->where('corporation_id', $corporationId)
            ->first();

        if (!$plan) {
            return response()->json(['error' => 'Plan not found.'], 404);
        }

        // Only a planned pull can be out of step: a confirmed one already
        // matches its extraction.
        $actualAt = $plan->status === MoonExtractionPlan::STATUS_PLANNED
            ? $this->planner->offPlanArrival($plan)
            : null;

        if (!$actualAt) {
            return response()->json(['error' => 'This plan no longer has a scheduling mismatch to settle.'], 422);
        }

        $plannedAt = $plan->planned_arrival_time->copy();
        [$actorId, $actorName] = $this->actor();

        if ($realign) {
            $plan->update([
                'planned_arrival_time' => $actualAt,
                'source' => MoonExtractionPlan::SOURCE_MANUAL,
                // It matches its pull now, so a later divergence should be
                // able to raise a fresh alert.
                'mismatch_notified_at' => null,
            ]);
        } else {
            $plan->update([
                'status' => MoonExtractionPlan::STATUS_DONE,
                'linked_extraction_id' => MoonExtraction::where('structure_id', $plan->structure_id)
                    ->where('chunk_arrival_time', $actualAt)
                    ->value('id'),
                // Signed the way reconcile() records it: planned minus actual.
                'variance_hours' => (int) round($actualAt->diffInMinutes($plannedAt, false) / 60),
                'mismatch_notified_at' => Carbon::now(),
            ]);
        }

        \MiningManager\Models\MoonExtractionPlanAudit::record([
            'corporation_id' => $corporationId,
            'plan_id' => $plan->id,
            'structure_id' => $plan->structure_id,
            'moon_id' => $plan->moon_id,
            'action' => $realign
                ? \MiningManager\Models\MoonExtractionPlanAudit::ACTION_REALIGNED
                : \MiningManager\Models\MoonExtractionPlanAudit::ACTION_OFFSET_IGNORED,
            'character_id' => $actorId,
            'character_name' => $actorName,
            'old_arrival' => $plannedAt,
            'new_arrival' => $actualAt,
            'detail' => mb_substr($this->planLabel($plan) . ': ' . trim($validated['reason']), 0, 500),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Live <gap> conflict check for a proposed slot. Drives the JS warning
     * modal before save; the store/update endpoints re-run it server-side so
     * the warning can't be bypassed.
     */
    public function checkConflicts(Request $request)
    {
        $corporationId = $this->plannerCorporationId();
        if (!$corporationId) {
            return response()->json(['conflicts' => [], 'min_gap_hours' => $this->planner->getMinGapHours()]);
        }

        $validated = $request->validate([
            'planned_arrival_time' => 'required|date',
            'structure_id' => 'nullable|integer',
            'ignore_plan_id' => 'nullable|integer',
        ]);

        $plannedAt = Carbon::parse($validated['planned_arrival_time']);
        $conflicts = $this->planner->detectConflicts(
            $corporationId,
            $plannedAt,
            $validated['ignore_plan_id'] ?? null,
            $validated['structure_id'] ?? null
        );

        return response()->json([
            'conflicts' => $conflicts,
            'min_gap_hours' => $this->planner->getMinGapHours(),
        ]);
    }

    /**
     * Auto-fill projected slots for the month (optionally spread to honour
     * the gap).
     */
    public function autoFill(Request $request)
    {
        $corporationId = $this->plannerCorporationId();
        if (!$corporationId) {
            return back()->with('error', 'Configure a Moon Owner Corporation in Settings before using the planner.');
        }

        $validated = $request->validate([
            'month' => 'nullable|date',
            'spread' => 'nullable|boolean',
        ]);

        $anchor = !empty($validated['month'])
            ? Carbon::parse($validated['month'])->startOfMonth()
            : Carbon::now()->startOfMonth();

        $spread = $request->boolean('spread', true);
        $createdBy = auth()->user()->main_character_id ?? null;

        // Fill all three visible months. Calling per-month in sequence dedups
        // progressively — plans placed for the anchor month are visible to the
        // next month's pass (existingPlanTimes re-reads the DB each call).
        $created = 0;
        $fallback = 0;
        $spreadAdjusted = 0;
        $tooClose = 0;
        foreach ([0, 1, 2] as $offset) {
            $s = $this->planner->autoFill($corporationId, $anchor->copy()->addMonths($offset), $spread, $createdBy);
            $created += $s['created'];
            $fallback += $s['fallback'];
            $spreadAdjusted += $s['spread_adjusted'];
            $tooClose += $s['too_close'];
        }

        if ($created > 0) {
            [$actorId, $actorName] = $this->actor();
            \MiningManager\Models\MoonExtractionPlanAudit::record([
                'corporation_id' => $corporationId,
                'action' => \MiningManager\Models\MoonExtractionPlanAudit::ACTION_AUTOFILLED,
                'character_id' => $actorId,
                'character_name' => $actorName,
                'detail' => sprintf(
                    'Auto-filled %d pull%s across %s–%s',
                    $created,
                    $created === 1 ? '' : 's',
                    $anchor->format('M Y'),
                    $anchor->copy()->addMonths(2)->format('M Y')
                ),
            ]);
        }

        $msg = sprintf(
            'Auto-fill complete: %d pull%s planned across %s–%s%s%s%s.',
            $created,
            $created === 1 ? '' : 's',
            $anchor->format('M Y'),
            $anchor->copy()->addMonths(2)->format('M Y'),
            $fallback > 0 ? " ({$fallback} estimated from corp cadence — limited history)" : '',
            $spreadAdjusted > 0 ? ", {$spreadAdjusted} nudged to keep the {$this->planner->getMinGapHours()}h gap" : '',
            $tooClose > 0 ? ", {$tooClose} left out for landing less than {$this->planner->refinerySpacingLabel()} from another pull on the same refinery" : ''
        );

        return redirect()
            ->route('mining-manager.moon.planner', ['month' => $anchor->format('Y-m')])
            ->with('success', $msg);
    }

    /**
     * Create a new planned pull. Returns 409 with the conflict list when the
     * slot clashes within the gap window and the operator hasn't confirmed.
     */
    public function store(Request $request)
    {
        $corporationId = $this->plannerCorporationId();
        if (!$corporationId) {
            return response()->json(['error' => 'No Moon Owner Corporation configured.'], 422);
        }

        $validated = $request->validate([
            'structure_id' => 'required|integer',
            'moon_id' => 'nullable|integer',
            'planned_arrival_time' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'confirmed' => 'nullable|boolean',
        ]);

        $plannedAt = Carbon::parse($validated['planned_arrival_time']);
        $structureId = (int) $validated['structure_id'];

        // structure_id was accepted as any integer, so a bad one produced a
        // plan for a structure this corp does not own that renders as
        // "Structure 12345" on the calendar forever. Checking it against the
        // corp's refineries also hands us the resolved moon.
        $refinery = $this->refineries->refineriesForCorporation($corporationId)
            ->firstWhere('structure_id', $structureId);

        if (!$refinery) {
            return response()->json([
                'error' => 'That structure is not a refinery belonging to this corporation.',
            ], 422);
        }

        $final = app(\MiningManager\Services\Moon\FinalPulls::class)->forStructures([$structureId])[$structureId] ?? null;
        if ($final && $plannedAt->gt($final['time'])) {
            return response()->json([
                'error' => "That is after this refinery's final pull. Move the final pull, or resume normal operations on its card, first.",
            ], 422);
        }

        // Server-side guards, both warnings the operator can agree to: another
        // moon arriving within the minimum gap, and this refinery's own pulls
        // closer together than one extraction allows.
        if (!$request->boolean('confirmed')) {
            $conflicts = $this->planner->detectConflicts(
                $corporationId,
                $plannedAt,
                null,
                $structureId
            );
            $tooClose = $this->planner->tooClose($corporationId, $structureId, $plannedAt);
            if ($conflicts || $tooClose) {
                return response()->json($this->confirmation($conflicts, $tooClose), 409);
            }
        }

        // The moon comes from what we have observed for this refinery, not
        // from the request: a caller-supplied moon_id was never checked
        // against the structure, and the browser does not send one anyway.
        // This used to read a moon_id column off corporation_structures, which
        // does not exist, so saving a planned pull threw a 1054 every time.
        $moonId = $refinery->moon_id ?? ($validated['moon_id'] ?? null);

        [$actorId, $actorName] = $this->actor();

        $plan = MoonExtractionPlan::create([
            'corporation_id' => $corporationId,
            'structure_id' => $structureId,
            'moon_id' => $moonId ? (int) $moonId : null,
            'planned_arrival_time' => $plannedAt,
            'source' => MoonExtractionPlan::SOURCE_MANUAL,
            'status' => MoonExtractionPlan::STATUS_PLANNED,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $actorId,
        ]);

        \MiningManager\Models\MoonExtractionPlanAudit::record([
            'corporation_id' => $corporationId,
            'plan_id' => $plan->id,
            'structure_id' => $plan->structure_id,
            'moon_id' => $plan->moon_id,
            'action' => \MiningManager\Models\MoonExtractionPlanAudit::ACTION_CREATED,
            'character_id' => $actorId,
            'character_name' => $actorName,
            'new_arrival' => $plannedAt,
            'detail' => $this->planLabel($plan),
        ]);

        return response()->json(['success' => true, 'plan_id' => $plan->id]);
    }

    /**
     * Move/edit an existing planned pull (re-anchor). Same gap guard as store.
     */
    public function update(Request $request, $id)
    {
        $corporationId = $this->plannerCorporationId();
        $plan = MoonExtractionPlan::where('id', $id)
            ->where('corporation_id', $corporationId)
            ->first();

        if (!$plan) {
            return response()->json(['error' => 'Plan not found.'], 404);
        }

        // Confirmed (reconciled-to-actual) plans are a record of reality —
        // don't let the planner shove them around.
        if ($plan->status === MoonExtractionPlan::STATUS_CONFIRMED) {
            return response()->json(['error' => 'This pull is already confirmed against a real extraction and cannot be moved.'], 422);
        }

        // A missed pull is the record that it was missed. Moving it would
        // rewrite that, so a new time is a new pull.
        if ($plan->status === MoonExtractionPlan::STATUS_MISSED) {
            return response()->json(['error' => 'This pull was missed and stays on the calendar as a record. Plan a new pull instead.'], 422);
        }

        $validated = $request->validate([
            'planned_arrival_time' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'confirmed' => 'nullable|boolean',
        ]);

        $plannedAt = Carbon::parse($validated['planned_arrival_time']);

        $finals = app(\MiningManager\Services\Moon\FinalPulls::class);
        $final = $finals->forStructures([(int) $plan->structure_id])[(int) $plan->structure_id] ?? null;
        if ($final) {
            // Carrying a move along the blueprint could take a pull past the
            // final one, or the final one back past a pull that stays put.
            if ($request->boolean('cascade')) {
                return response()->json(['error' => "This refinery's last pull is marked final, so move its pulls one at a time."], 422);
            }
            if ($plan->is_final && $finals->laterPulls((int) $plan->structure_id, $plannedAt, (int) $plan->id)->isNotEmpty()) {
                return response()->json(['error' => 'A pull is planned after that time. Move or remove it first.'], 422);
            }
            if (!$plan->is_final && $plannedAt->gt($final['time'])) {
                return response()->json(['error' => "That is after this refinery's final pull. Move the final pull, or resume normal operations, first."], 422);
            }
        }

        if (!$request->boolean('confirmed')) {
            $conflicts = $this->planner->detectConflicts(
                $corporationId,
                $plannedAt,
                $plan->id,
                $plan->structure_id
            );
            // Only asked when the time changes: a note on a pull already that
            // close has nothing new to agree to, and the banner still shows
            // it. A carried move takes the blueprint's later pulls along by
            // the same amount, so they are not in this one's way.
            $tooClose = [];
            if ($plannedAt->ne($plan->planned_arrival_time)) {
                $carriedIds = $request->boolean('cascade') && $plan->rotation_id
                    ? $this->rotations->laterInSeries($plan)->pluck('id')->all()
                    : [];
                $tooClose = $this->planner->tooClose(
                    $corporationId,
                    (int) $plan->structure_id,
                    $plannedAt,
                    array_merge([(int) $plan->id], $carriedIds)
                );
            }
            if ($conflicts || $tooClose) {
                return response()->json($this->confirmation($conflicts, $tooClose), 409);
            }
        }

        $oldArrival = $plan->planned_arrival_time->copy();

        $plan->update([
            'planned_arrival_time' => $plannedAt,
            'notes' => $validated['notes'] ?? $plan->notes,
            // A hand-moved slot becomes a manual placement going forward.
            'source' => MoonExtractionPlan::SOURCE_MANUAL,
            // Self-heal: a plan made for a refinery with no extraction history
            // has no moon yet. Once one turns up, take it.
            'moon_id' => $plan->moon_id ?? $this->refineries->resolveMoonId((int) $plan->structure_id),
        ]);

        // Only log an actual time change as a "move".
        if ($oldArrival->ne($plannedAt)) {
            [$actorId, $actorName] = $this->actor();
            \MiningManager\Models\MoonExtractionPlanAudit::record([
                'corporation_id' => $corporationId,
                'plan_id' => $plan->id,
                'structure_id' => $plan->structure_id,
                'moon_id' => $plan->moon_id,
                'action' => \MiningManager\Models\MoonExtractionPlanAudit::ACTION_MOVED,
                'character_id' => $actorId,
                'character_name' => $actorName,
                'old_arrival' => $oldArrival,
                'new_arrival' => $plannedAt,
                'detail' => $this->planLabel($plan),
            ]);
        }

        // Carry the same move to this moon's later pulls in the rotation, when
        // that is what was asked for: the ones after where this pull was, as
        // the page counted them. By the same amount, so the pattern keeps its
        // spacing instead of collapsing onto one time.
        $carried = 0;
        if ($request->boolean('cascade') && $plan->rotation_id && $oldArrival->ne($plannedAt)) {
            [$actorId, $actorName] = $this->actor();
            $carried = $this->rotations->shiftLater(
                $plan,
                $oldArrival,
                (int) round($oldArrival->diffInMinutes($plannedAt, false)),
                $actorId,
                $actorName
            );
        }

        return response()->json(['success' => true, 'carried' => $carried]);
    }

    /**
     * Mark a pull as its refinery's last: a planned pull, or one already set
     * in game. Pulls planned after it are listed first and only taken off once
     * that is confirmed.
     */
    public function markFinal(Request $request)
    {
        $corporationId = $this->plannerCorporationId();
        if (!$corporationId) {
            return response()->json(['error' => 'No Moon Owner Corporation configured.'], 422);
        }

        $validated = $request->validate([
            'plan_id' => 'nullable|integer',
            'extraction_id' => 'nullable|integer',
            'confirmed' => 'nullable|boolean',
        ]);

        $finals = app(\MiningManager\Services\Moon\FinalPulls::class);
        $plan = null;
        $extraction = null;

        if (!empty($validated['plan_id'])) {
            $plan = MoonExtractionPlan::where('id', $validated['plan_id'])
                ->where('corporation_id', $corporationId)
                ->whereIn('status', MoonExtractionPlan::FINAL_STATUSES)
                ->first();
        } elseif (!empty($validated['extraction_id'])) {
            $extraction = MoonExtraction::where('id', $validated['extraction_id'])
                ->where('corporation_id', $corporationId)
                ->whereNotNull('chunk_arrival_time')
                ->first();
        }

        if (!$plan && !$extraction) {
            return response()->json(['error' => 'That pull was not found.'], 404);
        }

        $structureId = (int) ($plan ? $plan->structure_id : $extraction->structure_id);
        $time = $plan ? $plan->planned_arrival_time : $extraction->chunk_arrival_time;

        if ($finals->runningAfter($structureId, $time)) {
            return response()->json(['error' => 'An extraction after this pull is already set in game, so this cannot be the last one. Mark that one instead.'], 422);
        }

        $later = $finals->laterPulls($structureId, $time, $plan ? (int) $plan->id : null);
        if ($later->isNotEmpty() && !$request->boolean('confirmed')) {
            return response()->json([
                'requires_confirmation' => true,
                'later' => $later->map(fn (MoonExtractionPlan $pull) => $pull->planned_arrival_time->format('D d M Y H:i') . ' EVE')->values(),
            ], 409);
        }

        [$actorId, $actorName] = $this->actor();

        if (!$plan) {
            $plan = $finals->planForExtraction($extraction, $corporationId, $actorId);
        }

        $removed = $finals->mark($plan, $actorId, $actorName);

        return response()->json(['success' => true, 'removed' => $removed]);
    }

    /**
     * The refinery carries on after all: clear its final mark.
     */
    public function resume(Request $request)
    {
        $corporationId = $this->plannerCorporationId();
        if (!$corporationId) {
            return response()->json(['error' => 'No Moon Owner Corporation configured.'], 422);
        }

        $validated = $request->validate(['structure_id' => 'required|integer']);
        [$actorId, $actorName] = $this->actor();

        $resumed = app(\MiningManager\Services\Moon\FinalPulls::class)
            ->resume($corporationId, (int) $validated['structure_id'], $actorId, $actorName);

        if (!$resumed) {
            return response()->json(['error' => 'This refinery has no final pull to clear.'], 422);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Remove a planned pull.
     */
    public function destroy(Request $request, $id)
    {
        $corporationId = $this->plannerCorporationId();
        $plan = MoonExtractionPlan::where('id', $id)
            ->where('corporation_id', $corporationId)
            ->first();

        if (!$plan) {
            return response()->json(['error' => 'Plan not found.'], 404);
        }

        [$actorId, $actorName] = $this->actor();

        // Done before this one goes: finding the later pulls needs its time.
        $carried = 0;
        if ($request->boolean('cascade') && $plan->rotation_id) {
            $carried = $this->rotations->deleteLater($plan, $actorId, $actorName);
        }

        \MiningManager\Models\MoonExtractionPlanAudit::record([
            'corporation_id' => $corporationId,
            'plan_id' => $plan->id,
            'structure_id' => $plan->structure_id,
            'moon_id' => $plan->moon_id,
            'action' => \MiningManager\Models\MoonExtractionPlanAudit::ACTION_DELETED,
            'character_id' => $actorId,
            'character_name' => $actorName,
            'old_arrival' => $plan->planned_arrival_time,
            'detail' => $this->planLabel($plan),
        ]);

        $plan->delete();

        return response()->json(['success' => true, 'carried' => $carried]);
    }

    /**
     * Build the day-grouped calendar of planned pulls + actual extractions for
     * a date range, plus a list of scheduling mismatches.
     *
     * Dedup rule: a plan and a real pull for the same refinery
     * within MATCH_TOLERANCE_MINUTES are the SAME pull — the plan is hidden and
     * only the real pull (locked) shows. If they're further apart but still in
     * the same cycle (within CYCLE_MATCH_WINDOW_HOURS), the in-game schedule
     * diverged from the plan: the plan is still hidden (no double render) but
     * the real pull is flagged, and the pair is added to $warnings for the
     * "wrong scheduled moon" banner.
     *
     * @return array{calendar: array<string,array<int,array>>, warnings: array<int,array>}
     */
    protected function buildCalendar(int $corporationId, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $tolerance = \MiningManager\Services\Moon\MoonPlannerService::MATCH_TOLERANCE_MINUTES;
        $cycleWindow = \MiningManager\Services\Moon\MoonPlannerService::CYCLE_MATCH_WINDOW_HOURS * 60;

        // Missed pulls stay on the calendar, marked, so the gap they left is
        // still visible.
        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->whereIn('status', array_merge(MoonExtractionPlan::ACTIVE_STATUSES, [MoonExtractionPlan::STATUS_MISSED]))
            ->whereBetween('planned_arrival_time', [$rangeStart, $rangeEnd])
            ->orderBy('planned_arrival_time')
            ->get();
        MoonExtractionPlan::loadDisplayNames($plans);

        // A cancelled extraction never ran, live or archived. Shown, a pull
        // cancelled in game and started again sat on the calendar twice, and
        // an archived cancelled one could stand in for a plan it never kept.
        $extractions = MoonExtraction::where('corporation_id', $corporationId)
            ->whereBetween('chunk_arrival_time', [$rangeStart, $rangeEnd])
            ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->orderBy('chunk_arrival_time')
            ->get();
        MoonExtraction::loadDisplayNames($extractions);

        // Archived/completed pulls live in moon_extraction_history once they age
        // out of moon_extractions. Show them too (locked) so a refinery whose
        // chunk already arrived + got archived doesn't vanish from the planner.
        $history = \MiningManager\Models\MoonExtractionHistory::where('corporation_id', $corporationId)
            ->whereBetween('chunk_arrival_time', [$rangeStart, $rangeEnd])
            ->whereNotIn('final_status', \MiningManager\Models\MoonExtraction::NEVER_PULLED)
            ->orderBy('chunk_arrival_time')
            ->get();
        MoonExtraction::loadDisplayNames($history);

        // Merge live + archived into a single "actuals" list (deduped between
        // the two tables by structure + minute).
        $actuals = [];
        $liveKeys = [];
        foreach ($extractions as $ext) {
            if (!$ext->chunk_arrival_time) {
                continue;
            }
            $liveKeys[$ext->structure_id . '@' . $ext->chunk_arrival_time->format('Y-m-d H:i')] = true;
            $actuals[] = [
                'id' => (string) $ext->id,
                'structure_id' => (int) $ext->structure_id,
                'moon_id' => $ext->moon_id,
                'moon_name' => $ext->moon_name ?? "Moon {$ext->moon_id}",
                'structure_name' => $ext->structure_name ?? "Structure {$ext->structure_id}",
                'time' => $ext->chunk_arrival_time,
                'status' => $ext->status,
                'archived' => false,
            ];
        }
        foreach ($history as $h) {
            if (!$h->chunk_arrival_time) {
                continue;
            }
            $key = $h->structure_id . '@' . $h->chunk_arrival_time->format('Y-m-d H:i');
            if (isset($liveKeys[$key])) {
                continue;
            }
            $actuals[] = [
                'id' => 'h' . $h->id,
                'structure_id' => (int) $h->structure_id,
                'moon_id' => $h->moon_id,
                'moon_name' => $h->moon_name ?? "Moon {$h->moon_id}",
                'structure_name' => $h->structure_name ?? "Structure {$h->structure_id}",
                'time' => $h->chunk_arrival_time,
                'status' => $h->final_status ?? 'archived',
                'archived' => true,
            ];
        }

        $calendar = [];
        $warnings = [];

        $finals = app(\MiningManager\Services\Moon\FinalPulls::class)->forStructures(array_merge(
            $plans->pluck('structure_id')->all(),
            array_column($actuals, 'structure_id')
        ));

        // Index which actuals get a mismatch flag (keyed by actual id).
        $mismatchByActual = [];

        // Process plans: hide any that map to a real pull; flag off-tolerance
        // matches as scheduling mismatches.
        foreach ($plans as $plan) {
            $nearest = null;
            $nearestOffset = null;
            foreach ($actuals as $a) {
                if ($a['structure_id'] !== (int) $plan->structure_id) {
                    continue;
                }
                $offset = abs($plan->planned_arrival_time->diffInMinutes($a['time']));
                if ($nearestOffset === null || $offset < $nearestOffset) {
                    $nearestOffset = $offset;
                    $nearest = $a;
                }
            }

            // A real pull covers this plan's cycle → don't render the plan.
            if ($nearest !== null && $nearestOffset <= $cycleWindow) {
                if ($nearestOffset > $tolerance) {
                    // Same cycle but the times diverged — flag it.
                    $mismatchByActual[$nearest['id']] = true;
                    $warnings[] = [
                        'plan_id' => $plan->id,
                        'moon_name' => $plan->moon_name ?? "Moon {$plan->moon_id}",
                        'structure_name' => $plan->structure_name ?? "Structure {$plan->structure_id}",
                        'planned' => $plan->planned_arrival_time->format('M d, Y H:i') . ' EVE',
                        'actual' => $nearest['time']->format('M d, Y H:i') . ' EVE',
                        'offset_hours' => round($nearestOffset / 60, 1),
                    ];
                }
                continue;
            }

            $missed = $plan->status === MoonExtractionPlan::STATUS_MISSED;
            $day = $plan->planned_arrival_time->format('Y-m-d');
            $calendar[$day][] = [
                'kind' => 'plan',
                'missed' => $missed,
                'start_deadline' => $missed
                    ? \MiningManager\Services\Moon\MoonPlannerService::startWindow($plan->planned_arrival_time)[1]->format('Y-m-d H:i') . ' EVE'
                    : null,
                'id' => $plan->id,
                'structure_id' => $plan->structure_id,
                'moon_id' => $plan->moon_id,
                'moon_name' => $plan->moon_name ?? "Moon {$plan->moon_id}",
                'structure_name' => $plan->structure_name ?? "Structure {$plan->structure_id}",
                'time' => $plan->planned_arrival_time->format('H:i'),
                'iso' => $plan->planned_arrival_time->toIso8601String(),
                'source' => $plan->source,
                'status' => $plan->status,
                'cadence_days' => $plan->cadence_days,
                'notes' => $plan->notes,
                // What an edit here could carry to: the same moon's later
                // pulls in the same blueprint. The page only offers the choice
                // when there is something to carry it to, and never on a
                // refinery whose final pull is planned, whose pulls move one
                // at a time.
                'rotation_id' => $plan->rotation_id,
                'later_in_series' => !$missed && $plan->rotation_id && !isset($finals[(int) $plan->structure_id])
                    ? $this->rotations->laterInSeries($plan)->count()
                    : 0,
                // A missed final pull no longer ends anything.
                'final' => (bool) $plan->is_final && !$missed,
            ];
        }

        // Render actuals (locked), tagging any flagged as a mismatch. The real
        // pull that is a refinery's final one carries the mark too, since its
        // plan is hidden behind it.
        foreach ($actuals as $a) {
            $day = $a['time']->format('Y-m-d');
            $calendar[$day][] = [
                'kind' => 'actual',
                'id' => $a['id'],
                'structure_id' => $a['structure_id'],
                'moon_id' => $a['moon_id'],
                'moon_name' => $a['moon_name'],
                'structure_name' => $a['structure_name'],
                'time' => $a['time']->format('H:i'),
                'iso' => $a['time']->toIso8601String(),
                'status' => $a['status'],
                'archived' => $a['archived'],
                'mismatch' => isset($mismatchByActual[$a['id']]),
                'final' => isset($finals[$a['structure_id']])
                    && abs($a['time']->getTimestamp() - $finals[$a['structure_id']]['time']->getTimestamp()) <= $cycleWindow * 60,
            ];
        }

        // Sort each day's entries by time.
        foreach ($calendar as &$entries) {
            usort($entries, fn ($x, $y) => strcmp($x['time'], $y['time']));
        }
        unset($entries);

        ksort($calendar);

        return ['calendar' => $calendar, 'warnings' => $warnings];
    }

    /**
     * Missed pulls whose arrival is still ahead, for the note above the
     * calendar: what was missed, when it had to be started by, and the
     * refinery's next pull that can still happen or a drill already running
     * on another timer. The calendar keeps every missed pull, this only the
     * ones still worth acting on.
     *
     * @return array<int, array>
     */
    protected function missedPulls(int $corporationId): array
    {
        $now = Carbon::now();

        $plans = MoonExtractionPlan::forCorporation($corporationId)
            ->where('status', MoonExtractionPlan::STATUS_MISSED)
            ->where('planned_arrival_time', '>', $now)
            ->orderBy('planned_arrival_time')
            ->get();
        MoonExtractionPlan::loadDisplayNames($plans);

        return $plans->map(function (MoonExtractionPlan $plan) use ($now) {
            $next = $this->planner->nextPlan((int) $plan->structure_id, $now);
            $nextBy = $next && $next->status === MoonExtractionPlan::STATUS_PLANNED
                ? \MiningManager\Services\Moon\MoonPlannerService::startWindow($next->planned_arrival_time)[1]
                : null;

            // As in the Planned Pull Missed message: a confirmed next pull is
            // the drill running on plan, anything else running is off it.
            $running = $next && $next->status === MoonExtractionPlan::STATUS_CONFIRMED
                ? null
                : MoonExtraction::where('structure_id', $plan->structure_id)
                    ->where('status', 'extracting')
                    ->where('chunk_arrival_time', '>', $now)
                    ->min('chunk_arrival_time');

            return [
                'moon_name' => $plan->moon_name ?? "Moon {$plan->moon_id}",
                'structure_name' => $plan->structure_name ?? "Structure {$plan->structure_id}",
                'planned' => $plan->planned_arrival_time->format('D d M Y H:i') . ' EVE',
                'deadline' => \MiningManager\Services\Moon\MoonPlannerService::startWindow($plan->planned_arrival_time)[1]->format('D d M Y H:i') . ' EVE',
                'was_final' => (bool) $plan->is_final,
                'next' => $next ? $next->planned_arrival_time->format('D d M Y H:i') . ' EVE' : null,
                'next_is_final' => $next && $next->is_final,
                'next_running' => $next && $next->status === MoonExtractionPlan::STATUS_CONFIRMED,
                'next_start_by' => $nextBy ? $nextBy->format('D d M Y H:i') . ' EVE' : null,
                'running' => $running ? Carbon::parse($running)->format('D d M Y H:i') . ' EVE' : null,
            ];
        })->all();
    }

    /**
     * Per-refinery summary panel: cadence, last arrival, projected next pull,
     * and whether a plan already exists. Powers the "Refineries" sidebar and
     * the manual add-slot dropdown.
     *
     * @return array<int,array>
     */
    protected function buildRefinerySummaries(int $corporationId): array
    {
        $refineries = $this->refineries->refineriesForCorporation($corporationId);
        if ($refineries->isEmpty()) {
            return [];
        }

        // Batch moon + structure names, and the system each refinery sits in
        // so the Plan Pull dropdown can be read in system order. The cards
        // themselves stay in attention order, uncovered and richest first.
        $structureIds = $refineries->pluck('structure_id')->all();
        $structureRows = DB::table('universe_structures')
            ->whereIn('structure_id', $structureIds)
            ->get(['structure_id', 'name', 'solar_system_id']);
        $names = $structureRows->pluck('name', 'structure_id');
        $systemNames = DB::table('solar_systems')
            ->whereIn('system_id', $structureRows->pluck('solar_system_id')->filter()->unique()->all())
            ->pluck('name', 'system_id');
        $systemOf = $structureRows->mapWithKeys(fn ($row) => [
            (int) $row->structure_id => $systemNames[$row->solar_system_id] ?? null,
        ]);
        $moonNames = DB::table('moons')
            ->whereIn('moon_id', $refineries->pluck('moon_id')->filter()->all())
            ->pluck('name', 'moon_id');

        $summaries = [];
        foreach ($refineries as $refinery) {
            $sid = (int) $refinery->structure_id;
            $cadence = $this->planner->cadence($sid);
            $projected = $this->planner->projectNextArrival($sid);

            $summaries[] = [
                'structure_id' => $sid,
                'moon_id' => $refinery->moon_id,
                'structure_name' => $names[$sid] ?? "Structure {$sid}",
                'system_name' => $systemOf[$sid] ?? null,
                'moon_name' => $refinery->moon_id ? ($moonNames[$refinery->moon_id] ?? "Moon {$refinery->moon_id}") : null,
                'cadence_days' => $cadence['cadence_days'],
                'arrival_count' => $cadence['arrival_count'],
                'last_arrival' => $cadence['last_arrival'] ? $cadence['last_arrival']->format('M d, Y H:i') : null,
                'projected_next' => $projected ? $projected->format('M d, Y H:i') : null,
                'projected_iso' => $projected ? $projected->toIso8601String() : null,
                'has_history' => $cadence['cadence_days'] !== null,
                // Coverage: how many upcoming pulls are planned for this rig
                // (0 = skipped moon), + its highest ore tier for the badge.
                'future_plan_count' => $this->planner->futurePlanCount($sid),
                'rarity' => $this->planner->highestRarityForStructure($sid),
            ];
        }

        // Skipped (uncovered) refineries first, then by rarity (richest first),
        // so the operator's attention lands on gaps + valuable moons.
        $rarityRank = ['R64' => 5, 'R32' => 4, 'R16' => 3, 'R8' => 2, 'R4' => 1];
        usort($summaries, function ($a, $b) use ($rarityRank) {
            $aCov = $a['future_plan_count'] === 0 ? 0 : 1;
            $bCov = $b['future_plan_count'] === 0 ? 0 : 1;
            if ($aCov !== $bCov) {
                return $aCov <=> $bCov; // uncovered (0) first
            }
            return ($rarityRank[$b['rarity']] ?? 0) <=> ($rarityRank[$a['rarity']] ?? 0);
        });

        return $summaries;
    }

    /**
     * What Resend Next-Pull Notices would send, for the confirmation: every
     * refinery whose chunk has arrived with nothing started since, and why
     * any of them is left out.
     */
    public function nextPullNotices()
    {
        $corporationId = $this->plannerCorporationId();

        return response()->json([
            'entries' => $corporationId
                ? $this->presentNotices(app(\MiningManager\Services\Moon\NextPullNotices::class)->candidates($corporationId))
                : [],
        ]);
    }

    /**
     * Send Next Extraction Planned again to each of those refineries.
     */
    public function sendNextPullNotices()
    {
        $corporationId = $this->plannerCorporationId();

        if (!$corporationId) {
            return response()->json([
                'success' => false,
                'message' => 'No Moon Owner Corporation is set, so there are no refineries to send for.',
            ], 422);
        }

        $result = app(\MiningManager\Services\Moon\NextPullNotices::class)->send($corporationId);

        return response()->json([
            'success' => true,
            'sent' => $result['sent'],
            'undelivered' => $result['undelivered'],
            'entries' => $this->presentNotices($result['entries']),
        ]);
    }

    /**
     * The list as the page shows it, in EVE time as the messages print it.
     */
    protected function presentNotices(array $entries): array
    {
        return array_map(fn (array $entry) => [
            'structure_name' => $entry['structure_name'] ?? "Structure {$entry['structure_id']}",
            'moon_name' => $entry['moon_name'] ?? null,
            'system_name' => $entry['system_name'] ?? null,
            'arrived_at' => $entry['arrived_at']->format('Y-m-d H:i'),
            'planned_at' => isset($entry['planned_at']) ? $entry['planned_at']->format('Y-m-d H:i') : null,
            'startable_from' => !empty($entry['startable_from']) ? $entry['startable_from']->format('Y-m-d H:i') : null,
            'projected' => (bool) ($entry['projected'] ?? false),
            'next_is_final' => (bool) ($entry['next_is_final'] ?? false),
            'skip' => $entry['skip'],
            'delivered' => $entry['delivered'] ?? null,
            'reason' => $entry['reason'] ?? null,
        ], $entries);
    }

    /**
     * Recent planner change history for the corp (who did what) — JSON for the
     * History modal.
     */
    public function history(Request $request)
    {
        $corporationId = $this->plannerCorporationId();
        if (!$corporationId) {
            return response()->json(['entries' => []]);
        }

        $rows = \MiningManager\Models\MoonExtractionPlanAudit::forCorporation($corporationId)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $entries = $rows->map(function ($r) {
            return [
                'action' => $r->action,
                'actor' => $r->character_name ?: 'System',
                'detail' => $r->detail,
                'old_arrival' => $r->old_arrival ? $r->old_arrival->toIso8601String() : null,
                'new_arrival' => $r->new_arrival ? $r->new_arrival->toIso8601String() : null,
                'when' => $r->created_at ? $r->created_at->toIso8601String() : null,
            ];
        });

        return response()->json(['entries' => $entries]);
    }

    /**
     * What a save asks the operator to agree to: other moons arriving within
     * the minimum gap, and pulls on the same refinery closer than the refinery
     * spacing.
     */
    protected function confirmation(array $conflicts, array $tooClose): array
    {
        return [
            'requires_confirmation' => true,
            'conflicts' => $conflicts,
            'too_close' => $tooClose,
            'min_gap_hours' => $this->planner->getMinGapHours(),
            'spacing' => $this->planner->refinerySpacingLabel(),
        ];
    }

    /**
     * Pulls on one refinery closer together than the drill can manage,
     * however they got there: a line each for the banner, and the text of the
     * mark on each planned pull involved, keyed by plan id.
     *
     * @return array{pairs: array<int, array>, marks: array<int, string>}
     */
    protected function spacingWarnings(int $corporationId, Carbon $from, Carbon $to): array
    {
        $at = fn (array $pull) => $pull['time']->format('D d M H:i') . ' EVE';
        $what = fn (array $pull) => ($pull['type'] === 'plan' ? 'planned ' : 'set in game for ') . $at($pull);

        $names = [];
        $pairs = [];
        $marks = [];

        foreach ($this->planner->tightPairs($corporationId, $from, $to) as $pair) {
            $names[$pair['structure_id']] ??= $this->refineries->names($pair['structure_id']);

            $pairs[] = $names[$pair['structure_id']] + [
                'first' => $what($pair['first']),
                'second' => $what($pair['second']),
                'gap' => $pair['gap'],
            ];

            if ($pair['first']['type'] === 'plan') {
                $marks[$pair['first']['id']][] = "Only {$pair['gap']} before the pull on " . $at($pair['second']) . ' on this refinery.';
            }
            if ($pair['second']['type'] === 'plan') {
                $marks[$pair['second']['id']][] = "Only {$pair['gap']} after the pull on " . $at($pair['first']) . ' on this refinery.';
            }
        }

        $marks = array_map(
            fn (array $lines) => implode("\n", $lines) . "\nAn extraction takes at least 6 days, and the next one can only be started once the chunk is in.",
            $marks
        );

        return ['pairs' => $pairs, 'marks' => $marks];
    }

    /**
     * Resolve the acting operator: [character_id, character_name].
     */
    protected function actor(): array
    {
        $user = auth()->user();
        $charId = $user->main_character_id ?? null;
        $name = null;
        if ($charId) {
            $name = DB::table('character_infos')->where('character_id', $charId)->value('name');
        }
        return [$charId, $name];
    }

    /**
     * "Moon (Structure)" label for a plan, for audit detail lines.
     */
    protected function planLabel(MoonExtractionPlan $plan): string
    {
        $moon = $plan->moon_id
            ? (DB::table('moons')->where('moon_id', $plan->moon_id)->value('name') ?? "Moon {$plan->moon_id}")
            : 'Unknown Moon';
        $struct = DB::table('universe_structures')->where('structure_id', $plan->structure_id)->value('name')
            ?? "Structure {$plan->structure_id}";
        return "{$moon} ({$struct})";
    }
}
