<?php

namespace MiningManager\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Seat\Web\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use MiningManager\Services\Pricing\PriceProviderService;
use MiningManager\Services\Configuration\SettingsManagerService;
use MiningManager\Services\Pricing\OreValuationService;
use MiningManager\Services\TypeIdRegistry;
use MiningManager\Models\MiningPriceCache;
use MiningManager\Models\MiningLedgerDailySummary;
use MiningManager\Models\Setting;
use MiningManager\Models\MiningTax;
use MiningManager\Models\WebhookConfiguration;
use MiningManager\Services\Notification\NotificationService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;
use MiningManager\Services\OreClassifier;
use MiningManager\Services\Character\CharacterNames;
use MiningManager\Services\Diagnostic\TaxTraceDays;
use MiningManager\Services\Diagnostic\TaxTraceTargets;
use MiningManager\Services\Diagnostic\TestDataLeftovers;
use MiningManager\Services\Tax\TaxPeriodHelper;

class DiagnosticController extends Controller
{
    /**
     * @var SettingsManagerService
     */
    protected $settingsService;

    /**
     * @var PriceProviderService
     */
    protected $priceService;

    /**
     * @var OreValuationService
     */
    protected $valuationService;

    /**
     * Constructor with dependency injection
     */
    public function __construct(
        SettingsManagerService $settingsService,
        PriceProviderService $priceService,
        OreValuationService $valuationService
    ) {
        $this->settingsService = $settingsService;
        $this->priceService = $priceService;
        $this->valuationService = $valuationService;
    }

    /**
     * Test endpoint to verify routes are working
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function ping()
    {
        Log::info('DiagnosticController: ping endpoint called');
        return response()->json([
            'success' => true,
            'message' => 'Diagnostic routes are working!',
            'timestamp' => now()->toDateTimeString()
        ]);
    }

    /**
     * Run the Master Test — a one-click chain of read-only smoke checks
     * exercising every major area of the plugin (schema, settings, cross-
     * plugin integration, pricing, notifications, lifecycle, tax, security
     * hardening). Returns a structured JSON report.
     *
     * Idempotent — never mutates production data. Heavier per-area
     * diagnostics remain on their own dedicated tabs for deep-dive use.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function runMasterTest(\MiningManager\Services\Diagnostic\MasterTestRunner $runner)
    {
        return response()->json([
            'success' => true,
            'report' => $runner->runAll(),
        ]);
    }

    /**
     * Display diagnostic page
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Get counts of existing test data
        $testDataCounts = [
            'corporations' => DB::table('corporation_infos')
                ->where('name', 'like', 'Test Corp%')
                ->count(),
            'characters' => DB::table('character_infos')
                ->where('name', 'like', 'Test Miner%')
                ->count(),
            'mining_ledger' => DB::table('mining_ledger')
                ->whereIn('character_id', function($query) {
                    $query->select('character_id')
                        ->from('character_infos')
                        ->where('name', 'like', 'Test Miner%');
                })
                ->count(),
            'mining_taxes' => DB::table('mining_taxes')
                ->whereIn('character_id', function($query) {
                    $query->select('character_id')
                        ->from('character_infos')
                        ->where('name', 'like', 'Test Miner%');
                })
                ->count(),
        ];

        // For Notification Testing tab
        $webhooks = WebhookConfiguration::select('id', 'name', 'type', 'is_enabled', 'webhook_url')->get();

        $seatCharacters = DB::table('character_infos')
            ->join('refresh_tokens', 'character_infos.character_id', '=', 'refresh_tokens.character_id')
            ->select(
                'character_infos.character_id',
                'character_infos.name',
                DB::raw("CASE WHEN refresh_tokens.scopes LIKE '%esi-mail.send_mail.v1%' THEN 1 ELSE 0 END as has_mail_scope")
            )
            ->orderBy('character_infos.name')
            ->get();

        // Get notification settings for default values
        $notificationSettings = $this->settingsService->getNotificationSettings();
        $taxPingsOn = collect(['tax_reminder', 'tax_invoice', 'tax_overdue'])
            ->contains(fn ($type) => $notificationSettings['type_settings'][$type]['ping_user'] ?? false);

        // System Validation: Metenox Cargo Subsystem health probe (v2.0.1).
        // Server-side rendered so the operator sees results immediately when
        // they click the System Validation tab (no extra AJAX round-trip).
        // Every check is read-only and tolerant of missing tables/columns.
        $metenoxValidation = $this->buildMetenoxCargoValidation();

        // System Validation: Moon Extraction Planner health probe. Same
        // read-only, tolerant-of-missing-schema contract as the Metenox set.
        $plannerValidation = $this->buildMoonPlannerValidation();

        // System Validation: the Plugin Health report and what it would say
        // now. The only place a finding shows when no webhook takes it.
        $healthValidation = $this->buildPluginHealthValidation();

        return view('mining-manager::diagnostic.index', compact(
            'testDataCounts',
            'webhooks',
            'seatCharacters',
            'notificationSettings',
            'taxPingsOn',
            'metenoxValidation',
            'plannerValidation',
            'healthValidation'
        ));
    }

    /**
     * The Plugin Health report for the System Validation tab: whether it can
     * be sent, and each finding it would carry now. Same shape as
     * buildMetenoxCargoValidation().
     */
    private function buildPluginHealthValidation(): array
    {
        $checks = [];

        try {
            $hasColumn = \Schema::hasColumn('webhook_configurations', 'notify_plugin_health');
            $checks[] = [
                'label'   => 'Migration 000045: notify_plugin_health column',
                'status'  => $hasColumn ? 'ok' : 'fail',
                'message' => $hasColumn
                    ? 'webhook_configurations.notify_plugin_health present.'
                    : 'Column missing. Run migrations. No webhook can take the Plugin Health report until it exists.',
            ];

            $cronExists = DB::table('schedules')->where('command', 'mining-manager:plugin-health')->exists();
            $checks[] = [
                'label'   => 'Scheduler: mining-manager:plugin-health registered',
                'status'  => $cronExists ? 'ok' : 'warn',
                'message' => $cronExists
                    ? 'Checked daily. Sent when the list changes, and weekly while anything is outstanding.'
                    : 'Not in the schedules table, so the report is never sent on its own. Restarting the container seeds it.',
            ];

            $notifications = app(NotificationService::class);
            $health = app(\MiningManager\Services\Notification\PluginHealth::class);
            $bound = $hasColumn && $notifications->reachesAnyone(NotificationService::TYPE_PLUGIN_HEALTH);
            $lastSent = $this->settingsService->getSettingForCorporation(\MiningManager\Services\Notification\PluginHealth::SENT_KEY, null, null);
            $checks[] = [
                'label'   => 'Delivery: a webhook takes the report',
                'status'  => $bound ? 'ok' : 'warn',
                'message' => $bound
                    ? ($lastSent ? 'Last sent ' . \Carbon\Carbon::parse($lastSent)->diffForHumans() . '.' : 'Not sent yet: nothing has been outstanding since it was bound.')
                    : 'No webhook takes it, so the findings below are only shown here. Tick Plugin Health Report on a webhook in Settings, Webhooks.',
            ];

            $findings = $hasColumn ? $health->findings() : [];
            foreach ($findings as $finding) {
                $checks[] = [
                    'label'   => 'Finding: ' . $finding['title'],
                    'status'  => 'warn',
                    'message' => $finding['detail'] . (!empty($finding['action']) ? ' Where: ' . $finding['action'] . '.' : ''),
                ];
            }

            if ($hasColumn && $findings === []) {
                $checks[] = [
                    'label'   => 'Findings',
                    'status'  => 'ok',
                    'message' => 'Nothing outstanding: every alert that is switched on reaches somebody, and no webhook is refusing messages.',
                ];
            }
        } catch (\Throwable $e) {
            $checks[] = [
                'label'   => 'Plugin Health check',
                'status'  => 'warn',
                'message' => 'Could not run: ' . $e->getMessage(),
            ];
        }

        $hasFailure = collect($checks)->contains('status', 'fail');
        $hasWarning = collect($checks)->contains('status', 'warn');
        $overall = $hasFailure ? 'fail' : ($hasWarning ? 'warn' : 'ok');

        return [
            'checks'  => $checks,
            'overall' => $overall,
            'summary' => $hasFailure
                ? 'The Plugin Health report cannot be bound until migrations have run.'
                : ($hasWarning
                    ? 'Something here needs a look. The rows below say what, and where to fix it.'
                    : 'The report is bound and has nothing to report.'),
        ];
    }

    /**
     * Build the Moon Extraction Planner validation result set for the System
     * Validation tab. Same shape as buildMetenoxCargoValidation():
     * ['label', 'status' => ok|warn|fail, 'message'].
     *
     * Checks:
     *   - Migration 000019: moon_extraction_plans table
     *   - Migration 000019: extraction_started_sent / next_planned_sent latches
     *   - Migration 000020: moon_extraction_plan_audits table
     *   - Migration 000021: mismatch latch + webhook opt-in column
     *   - Moon Owner Corporation configured (the planner's scope)
     *   - Manager Core fast-poll handler registration (the wiring that
     *     silently breaks if the container key is mis-resolved)
     *   - Planner data sanity: refineries, coverage gaps, open mismatches
     */
    private function buildMoonPlannerValidation(): array
    {
        $checks = [];

        // 1. Core planner table
        $hasPlans = \Schema::hasTable('moon_extraction_plans');
        $checks[] = [
            'label'   => 'Migration 000019: moon_extraction_plans table',
            'status'  => $hasPlans ? 'ok' : 'fail',
            'message' => $hasPlans
                ? 'Planner table present.'
                : 'Table missing — run migrations. The Moon Planner page cannot function without it.',
        ];

        // 2. Notification latches on moon_extractions
        $hasStartedLatch = \Schema::hasColumn('moon_extractions', 'extraction_started_sent');
        $hasNextLatch = \Schema::hasColumn('moon_extractions', 'next_planned_sent');
        $latchesOk = $hasStartedLatch && $hasNextLatch;
        $checks[] = [
            'label'   => 'Migration 000019: extraction_started_sent / next_planned_sent latches',
            'status'  => $latchesOk ? 'ok' : 'fail',
            'message' => $latchesOk
                ? 'Both idempotency latches present on moon_extractions.'
                : 'Latch column(s) missing — run migrations. Without them the planner notifications would re-fire every cron tick.',
        ];

        // 3. Audit table
        $hasAudits = \Schema::hasTable('moon_extraction_plan_audits');
        $checks[] = [
            'label'   => 'Migration 000020: moon_extraction_plan_audits table',
            'status'  => $hasAudits ? 'ok' : 'fail',
            'message' => $hasAudits
                ? 'Change-history table present.'
                : 'Table missing — run migrations. The planner History modal will return nothing.',
        ];

        // 4. Mismatch notification schema
        $hasMismatchLatch = $hasPlans && \Schema::hasColumn('moon_extraction_plans', 'mismatch_notified_at');
        $hasMismatchCol = \Schema::hasColumn('webhook_configurations', 'notify_schedule_mismatch');
        $mismatchOk = $hasMismatchLatch && $hasMismatchCol;
        $checks[] = [
            'label'   => 'Migration 000021: schedule-mismatch latch + webhook opt-in',
            'status'  => $mismatchOk ? 'ok' : 'fail',
            'message' => $mismatchOk
                ? 'mismatch_notified_at + notify_schedule_mismatch present.'
                : 'Column(s) missing — run migrations. The "moon scheduled off-plan" alert cannot latch or be subscribed to.',
        ];

        // 4b. Planner alert schema (refinery gone, cancelled, not rescheduled, needs planning)
        $hasAlertTable = \Schema::hasTable('mining_manager_refinery_alerts');
        $missingAlertCols = array_values(array_filter([
            'notify_refinery_gone', 'notify_extraction_cancelled',
            'notify_moon_not_rescheduled', 'notify_schedule_needs_filling',
        ], fn ($column) => !\Schema::hasColumn('webhook_configurations', $column)));
        $alertsOk = $hasAlertTable && !$missingAlertCols;
        $checks[] = [
            'label'   => 'Migration 000033: planner alerts table + four webhook opt-ins',
            'status'  => $alertsOk ? 'ok' : 'fail',
            'message' => $alertsOk
                ? 'mining_manager_refinery_alerts and all four notify columns present.'
                : 'Missing: ' . implode(', ', array_merge($hasAlertTable ? [] : ['mining_manager_refinery_alerts'], $missingAlertCols))
                    . '. Run migrations. Refinery Gone, Extraction Cancelled, Moon Not Rescheduled and Moons Need Planning cannot be sent or subscribed to.',
        ];

        // 4c. Moon Scan Missing schema
        $missingScanAlert = array_values(array_filter([
            \Schema::hasTable('mining_manager_moon_scan_alerts') ? null : 'mining_manager_moon_scan_alerts',
            \Schema::hasColumn('webhook_configurations', 'notify_moon_scan_missing') ? null : 'notify_moon_scan_missing',
        ]));
        $checks[] = [
            'label'   => 'Migration 000036: moon scan alerts table + webhook opt-in',
            'status'  => $missingScanAlert ? 'fail' : 'ok',
            'message' => $missingScanAlert
                ? 'Missing: ' . implode(', ', $missingScanAlert) . '. Run migrations. Moon Scan Missing cannot be sent or subscribed to.'
                : 'mining_manager_moon_scan_alerts and notify_moon_scan_missing present.',
        ];

        // 4d. Final pulls
        $missingFinal = array_values(array_filter(
            ['is_final', 'final_marked_by', 'final_marked_at'],
            fn ($column) => !\Schema::hasColumn('moon_extraction_plans', $column)
        ));
        $checks[] = [
            'label'   => 'Migration 000037: final pull columns on planned pulls',
            'status'  => $missingFinal ? 'fail' : 'ok',
            'message' => $missingFinal
                ? 'Missing: ' . implode(', ', $missingFinal) . '. Run migrations. Pulls cannot be marked final.'
                : 'is_final, final_marked_by and final_marked_at present.',
        ];

        // 4e. Moon blueprints
        $hasBlueprints = \Schema::hasTable('mining_manager_moon_rotations')
            && \Schema::hasTable('mining_manager_moon_rotation_slots');
        $missingBlueprint = array_values(array_filter([
            \Schema::hasTable('mining_manager_moon_rotations') ? null : 'mining_manager_moon_rotations',
            \Schema::hasTable('mining_manager_moon_rotation_slots') ? null : 'mining_manager_moon_rotation_slots',
            $hasPlans && \Schema::hasColumn('moon_extraction_plans', 'rotation_id') ? null : 'moon_extraction_plans.rotation_id',
        ]));
        $checks[] = [
            'label'   => 'Migration 000031: moon blueprints',
            'status'  => $missingBlueprint ? 'fail' : 'ok',
            'message' => $missingBlueprint
                ? 'Missing: ' . implode(', ', $missingBlueprint) . '. Run migrations. Blueprints cannot be saved or applied.'
                : 'Blueprint tables and the blueprint columns on planned pulls present.',
        ];

        // 5. Moon Owner Corporation — the planner's operating scope
        $moonOwner = $this->settingsService->getTaxProgramCorporationId();
        $checks[] = [
            'label'   => 'Settings: Moon Owner Corporation configured',
            'status'  => $moonOwner ? 'ok' : 'warn',
            'message' => $moonOwner
                ? "Planner scoped to corporation {$moonOwner}."
                : 'Not set — the planner page shows an empty state. Set it in Settings → Setup.',
        ];

        // 6. Manager Core fast-poll registration. This is the wiring that fails
        //    silently: MC binds the registry singleton under the ::class key, so
        //    a mis-resolved container key leaves the handler on a throwaway
        //    instance MC's poll job never sees.
        $mcAvailable = \MiningManager\Integrations\MoonFastPollIntegration::registryAvailable();
        $mode = \MiningManager\Integrations\MoonFastPollIntegration::mode();
        if (!$mcAvailable) {
            $checks[] = [
                'label'   => 'Manager Core fast-poll: extraction_started detection',
                'status'  => 'warn',
                'message' => 'Manager Core not installed — falling back to the SeAT-native pass (extraction_started fires after the ~30 min moon-extraction endpoint cache instead of ~2 min). This is expected on a standalone install.',
            ];
        } elseif ($mode !== \MiningManager\Integrations\MoonFastPollIntegration::MODE_AUTO) {
            $checks[] = [
                'label'   => 'Manager Core fast-poll: extraction_started detection',
                'status'  => 'warn',
                'message' => "Manager Core is installed but detection mode is '{$mode}' — fast-poll is disabled by operator choice, so extraction_started uses the slower SeAT-native pass. Change at Settings → Notifications → Extraction Started — Detection Speed.",
            ];
        } else {
            $registered = false;
            try {
                $registry = app(\ManagerCore\Services\ESI\EsiNotificationRegistry::class);
                $registered = in_array('MoonminingExtractionStarted', $registry->getRegisteredTypes(), true);
            } catch (\Throwable $e) {
                $registered = false;
            }
            $checks[] = [
                'label'   => 'Manager Core fast-poll: MoonminingExtractionStarted registered',
                'status'  => $registered ? 'ok' : 'fail',
                'message' => $registered
                    ? 'Handler registered with MC\'s EsiNotificationRegistry — extraction_started detects in ~2 min. NOTE: this reflects THIS web process; MC\'s poll job runs in a queue worker, so also confirm via MC\'s Plugin Bridge dashboard.'
                    : 'Handler NOT registered in this process. MC\'s poll job will never route MoonminingExtractionStarted to Mining Manager. Check that the plugin booted cleanly and that a director with esi-characters.read_notifications.v1 is in MC\'s ESI key pool.',
            ];
        }

        // 7. Planner data sanity — coverage gaps + open mismatches
        if ($hasPlans && $moonOwner) {
            try {
                $planner = app(\MiningManager\Services\Moon\MoonPlannerService::class);
                $refineries = app(\MiningManager\Services\Moon\RefineryService::class)->refineriesForCorporation((int) $moonOwner);
                $total = $refineries->count();
                $uncovered = 0;
                foreach ($refineries as $r) {
                    if ($planner->futurePlanCount((int) $r->structure_id) === 0) {
                        $uncovered++;
                    }
                }
                $checks[] = [
                    'label'   => 'Planner coverage: refineries with an upcoming planned pull',
                    'status'  => $total === 0 ? 'warn' : ($uncovered === 0 ? 'ok' : 'warn'),
                    'message' => $total === 0
                        ? 'No Athanor or Tatara with a moon drill fitted found for the Moon Owner Corporation. The planner only counts refineries with a drill in a service slot.'
                        : ($uncovered === 0
                            ? "All {$total} refineries have at least one upcoming planned pull."
                            : "{$uncovered} of {$total} refineries have no upcoming planned pull (skipped moons). Use Auto-fill from History on the planner."),
                ];

                $openMismatches = \MiningManager\Models\MoonExtractionPlan::forCorporation((int) $moonOwner)
                    ->active()
                    ->whereNotNull('mismatch_notified_at')
                    ->count();
                $checks[] = [
                    'label'   => 'Planner: schedule mismatches flagged',
                    'status'  => $openMismatches === 0 ? 'ok' : 'warn',
                    'message' => $openMismatches === 0
                        ? 'No moons currently scheduled off-plan.'
                        : "{$openMismatches} plan(s) flagged as scheduled off-plan. Review the warning banner on the planner and dismiss once reconciled.",
                ];

                // A refinery that is gone stays in its blueprints until someone
                // clears it on the Blueprints tab, so a moment's gap in SeAT's
                // structure list can never strip a blueprint on its own.
                if ($hasBlueprints) {
                    $rotations = app(\MiningManager\Services\Moon\MoonRotationService::class);
                    $blueprints = $rotations->listForCorporation((int) $moonOwner);
                    $gone = $rotations->slotsWithMissingRefineries((int) $moonOwner);
                    $checks[] = [
                        'label'   => 'Blueprints: refineries still owned',
                        'status'  => $gone->isEmpty() ? 'ok' : 'warn',
                        'message' => empty($blueprints)
                            ? 'No blueprints set up.'
                            : ($gone->isEmpty()
                                ? count($blueprints) . ' blueprint(s), with ' . array_sum(array_column($blueprints, 'planned_ahead')) . ' pull(s) planned ahead from them. Every refinery in them is still owned.'
                                : $gone->count() . ' pull(s) in ' . $gone->pluck('rotation_id')->unique()->count() . ' blueprint(s) are on refineries the corporation no longer owns. Clear them on the Blueprints tab, which also takes off the pulls they planned ahead.'),
                    ];
                }
            } catch (\Throwable $e) {
                $checks[] = [
                    'label'   => 'Planner data sanity',
                    'status'  => 'warn',
                    'message' => 'Could not evaluate planner data: ' . $e->getMessage(),
                ];
            }
        }

        // Moon drilling rigs: the record on each extraction, and what SeAT can
        // see in the rig slots against what each refinery's latest chunk was
        // timed with. The two disagree for a while after a rig swap, until the
        // next chunk is pulled with the new rig.
        $hasRigRecord = \Schema::hasColumn('moon_extractions', 'moon_rigs');
        $checks[] = [
            'label'   => 'Migration 000034: moon rigs on each extraction',
            'status'  => $hasRigRecord ? 'ok' : 'fail',
            'message' => $hasRigRecord
                ? 'Present: each extraction keeps the moon rigs it was pulled with.'
                : 'Column missing, run migrations. Extractions cannot keep a record of their moon rigs.',
        ];

        // Characters SeAT does not know, looked up in the background: a pile of
        // characters still waiting means the lookup is not running.
        $hasCharacterLookups = \Schema::hasTable('mining_manager_character_affiliations');
        $lookups = [];
        if ($hasCharacterLookups) {
            try {
                $lookups = app(\MiningManager\Services\Character\AffiliationResolutionService::class)->stats();
            } catch (\Throwable $e) {
                $lookups = [];
            }
        }
        $waiting = $lookups['pending'] ?? 0;
        $checks[] = [
            'label'   => 'Migration 000035: character lookups',
            'status'  => !$hasCharacterLookups ? 'fail' : ($waiting > 50 ? 'warn' : 'ok'),
            'message' => !$hasCharacterLookups
                ? 'Table missing, run migrations. Characters SeAT does not know show as in progress until it exists.'
                : sprintf(
                    '%d looked up from ESI, %d from EVEWho or zKillboard, %d rejected by ESI, %d waiting.',
                    $lookups['esi'] ?? 0,
                    ($lookups['evewho'] ?? 0) + ($lookups['zkillboard'] ?? 0),
                    $lookups['invalid'] ?? 0,
                    $waiting
                ) . ($waiting > 50 ? ' That many waiting means mining-manager:resolve-characters is not running.' : ''),
        ];

        // Moons with extractions but no scan in SeAT. Their chunks are valued
        // from the game's notices, but only once the first notice is in, and
        // the simulator, Find Moons, the quality ratings and the moon export
        // need the scan.
        try {
            $unscanned = DB::table('moon_extractions as e')
                ->leftJoin('universe_moon_contents as c', 'c.moon_id', '=', 'e.moon_id')
                ->whereNotNull('e.moon_id')
                ->whereNull('c.moon_id')
                ->where('e.status', '!=', 'cancelled')
                ->distinct()
                ->pluck('e.moon_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $moonNames = $unscanned
                ? DB::table('moons')->whereIn('moon_id', $unscanned)->pluck('name', 'moon_id')->all()
                : [];
            $listed = array_map(fn ($id) => $moonNames[$id] ?? "Moon {$id}", array_slice($unscanned, 0, 10));

            $checks[] = [
                'label'   => 'Moon scans for moons with extractions',
                'status'  => $unscanned ? 'warn' : 'ok',
                'message' => $unscanned
                    ? count($unscanned) . ' moon(s) with extractions have no scan in SeAT: ' . implode(', ', $listed)
                        . (count($unscanned) > 10 ? ' and ' . (count($unscanned) - 10) . ' more' : '')
                        . ". Their chunks are valued from the game's notices once the first one is in, but the simulator, Find Moons, the quality ratings and the moon export need the scan. Add the moon's probe scan to SeAT. Moon Scan Missing, in the webhooks' Plugin Health group, says when another one turns up."
                    : 'Every moon with an extraction has a scan in SeAT.',
            ];
        } catch (\Throwable $e) {
            $checks[] = [
                'label'   => 'Moon scans for moons with extractions',
                'status'  => 'warn',
                'message' => 'Could not check the moon scans: ' . $e->getMessage(),
            ];
        }

        if ($moonOwner) {
            try {
                $refineryService = app(\MiningManager\Services\Moon\RefineryService::class);
                $ids = $refineryService->presentRefineryIds((int) $moonOwner);
                $visible = $refineryService->assetsVisible($ids);
                $fitted = $refineryService->fittedRigSummary($ids);
                $names = DB::table('universe_structures')->whereIn('structure_id', $ids)->pluck('name', 'structure_id');
                $seen = 0;
                $blind = 0;
                $rigged = 0;
                $differ = [];

                foreach ($ids as $id) {
                    if (!($visible[$id] ?? false)) {
                        $blind++;
                        continue;
                    }

                    $seen++;
                    if ($fitted[$id]['rigs']) {
                        $rigged++;
                    }

                    $latest = \MiningManager\Models\MoonExtraction::where('structure_id', $id)
                        ->whereNotNull('natural_decay_time')
                        ->orderByDesc('chunk_arrival_time')
                        ->first();
                    if ($latest && $latest->timerRigTier() !== $fitted[$id]['timer_tier']) {
                        $differ[] = ($names[$id] ?? "Structure {$id}") . ' (fitted: Tech ' . $fitted[$id]['timer_tier']
                            . ', latest chunk: Tech ' . $latest->timerRigTier() . ')';
                    }
                }

                $checks[] = [
                    'label'   => 'Moon rigs on the Moon Owner Corporation\'s refineries',
                    'status'  => $blind > 0 ? 'warn' : 'ok',
                    'message' => count($ids) === 0
                        ? 'No Athanor or Tatara on file for the Moon Owner Corporation.'
                        : "{$seen} of " . count($ids) . " refineries' fittings visible to SeAT, {$rigged} with a moon rig."
                            . ($blind > 0
                                ? " For the other {$blind}, SeAT cannot see the assets (a Director token with the corporation assets scope is needed): their mining windows still come from each chunk's own timer, but an Athanor's yield rig is not known, and the moon export assumes a Tech I one."
                                : ''),
                ];

                if ($differ) {
                    $checks[] = [
                        'label'   => 'Moon rigs: fitted now and latest chunk differ',
                        'status'  => 'info',
                        'message' => implode('; ', $differ) . '. Expected for a while after a rig swap: the next chunk follows the new rig.',
                    ];
                }
            } catch (\Throwable $e) {
                $checks[] = [
                    'label'   => 'Moon rigs on the Moon Owner Corporation\'s refineries',
                    'status'  => 'warn',
                    'message' => 'Could not read the moon rigs: ' . $e->getMessage(),
                ];
            }

            // What Export our moons can place and value. A Metenox, and a
            // refinery that has never pulled, is placed on its moon from its
            // own row in the corporation assets, so one SeAT cannot see there
            // comes out with no moon at all.
            try {
                $export = app(\MiningManager\Services\Moon\MoonExport::class)->build(true);
                $rows = collect($export['rows']);
                $nameOf = fn ($row) => $row['structure'] . ($row['moon_name'] ? " ({$row['moon_name']})" : '');
                $unplaced = $rows->whereNull('moon_id');
                $unscanned = $rows->whereNotNull('moon_id')->where('scanned', false);
                $list = function ($found) use ($nameOf) {
                    $names = $found->map($nameOf)->values();

                    return $names->take(10)->implode(', ') . ($names->count() > 10 ? ' and ' . ($names->count() - 10) . ' more' : '');
                };
                $fuel = match ($export['fuel']['status'] ?? null) {
                    'priced' => 'Metenox fuel is priced by Structure Manager.',
                    'disabled' => 'Metenox fuel and profit are left empty: Economics is switched off in Structure Manager.',
                    'unpriced' => 'Metenox fuel and profit are left empty: Structure Manager has no price for the fuel yet.',
                    default => 'Metenox fuel and profit are left empty: they need Manager Core and Structure Manager 2.0.5 or newer.',
                };

                $checks[] = [
                    'label'   => 'Moon export: structures placed on their moons',
                    'status'  => $unplaced->isNotEmpty() ? 'warn' : 'ok',
                    'message' => $rows->isEmpty()
                        ? 'No refinery with a moon drill and no Metenox drill on file for the Moon Owner Corporation, so the export has nothing to list.'
                        : $rows->where('kind', 'refinery')->count() . ' refineries and ' . $rows->where('kind', 'metenox')->count()
                            . ' Metenox drills, ' . ($rows->count() - $unplaced->count()) . ' placed on a moon and '
                            . $rows->where('scanned', true)->count() . ' of those scanned.'
                            . ($unplaced->isNotEmpty()
                                ? ' No moon found for: ' . $list($unplaced) . '. SeAT\'s copy of the corporation assets does not place them (that needs a Director token with the corporation assets scope), or none is within '
                                    . number_format(\MiningManager\Services\Moon\MoonExport::MOON_MATCH_METRES / 1000) . ' km of a moon; the export lists them as Moon not known.'
                                : '')
                            . ($unscanned->isNotEmpty()
                                ? ' Not scanned, so listed with no composition or values: ' . $list($unscanned) . '.'
                                : '')
                            . ($rows->where('kind', 'metenox')->isNotEmpty() ? ' ' . $fuel : ''),
                ];
            } catch (\Throwable $e) {
                $checks[] = [
                    'label'   => 'Moon export: structures placed on their moons',
                    'status'  => 'warn',
                    'message' => 'Could not work out the moon export: ' . $e->getMessage(),
                ];
            }
        }

        // 8. The flags Find Moons keeps on moons: claims and the watchlist.
        $hasClaims = \Schema::hasTable('mining_manager_moon_claims');
        $hasWatchlist = \Schema::hasTable('mining_manager_moon_watchlist');
        $checks[] = [
            'label'   => 'Migrations 000028 / 000029: moon claim and watchlist tables',
            'status'  => ($hasClaims && $hasWatchlist) ? 'ok' : 'fail',
            'message' => ($hasClaims && $hasWatchlist)
                ? 'Both present — Find Moons can mark moons another corporation holds and keep a watchlist.'
                : 'Table(s) missing — run migrations. Find Moons will refuse to save a claim or a watched moon.',
        ];

        // Both flags are dropped once one of our refineries drills the moon,
        // by the extraction update. Anything left here means that run has not
        // happened since the moon was taken.
        if ($hasClaims || $hasWatchlist) {
            try {
                $ourMoons = array_keys(app(\MiningManager\Services\Moon\MoonFinderService::class)->refineryMoons());
                $stale = 0;
                if (!empty($ourMoons)) {
                    if ($hasClaims) {
                        $stale += \MiningManager\Models\MoonClaim::whereNull('cleared_at')
                            ->whereIn('moon_id', $ourMoons)
                            ->count();
                    }
                    if ($hasWatchlist) {
                        $stale += \MiningManager\Models\MoonWatch::whereIn('moon_id', $ourMoons)->count();
                    }
                }

                $checks[] = [
                    'label'   => 'Moon flags: claims and watched moons we now drill',
                    'status'  => $stale === 0 ? 'ok' : 'warn',
                    'message' => $stale === 0
                        ? 'Nothing left flagged on a moon of ours.'
                        : "{$stale} flag(s) still sit on moons one of our refineries drills. The pages already ignore them; the extraction update clears them on its next run.",
                ];
            } catch (\Throwable $e) {
                $checks[] = [
                    'label'   => 'Moon flags: claims and watched moons we now drill',
                    'status'  => 'warn',
                    'message' => 'Could not evaluate the moon flags: ' . $e->getMessage(),
                ];
            }
        }

        // Overall summary pill (worst-status wins) — same contract as the
        // Metenox validation set so the blade renders both identically.
        $hasFailure = false;
        $hasWarning = false;
        foreach ($checks as $c) {
            if ($c['status'] === 'fail') $hasFailure = true;
            if ($c['status'] === 'warn') $hasWarning = true;
        }
        $overall = $hasFailure ? 'fail' : ($hasWarning ? 'warn' : 'ok');

        return [
            'checks'  => $checks,
            'overall' => $overall,
            'summary' => $hasFailure
                ? 'One or more critical checks failed — the Moon Extraction Planner will not work correctly until these are resolved.'
                : ($hasWarning
                    ? 'Planner is functional but has configuration or coverage gaps. Review the warnings below.'
                    : 'All planner checks passed. Scheduling, notifications and fast-poll detection should work normally.'),
        ];
    }

    /**
     * Build the Metenox Cargo Subsystem validation result set for the
     * System Validation tab. Each check returns ['status' => ok|warn|fail,
     * 'message' => ...] so the blade can render uniform pills.
     *
     * Checks (v2.0.1):
     *   - Metenox type ID 81826 present in invTypes (SDE dependency)
     *   - Migration 000017 applied: notify_metenox_cargo_full column exists
     *   - Migration 000017 applied: metenox_cargo_alert_state table exists
     *   - solar_systems table has rows (for the system-name display)
     *   - Threshold setting in expected range (50-99)
     *   - Scanner cron registered in `schedules`
     */
    private function buildMetenoxCargoValidation(): array
    {
        $checks = [];

        // 1. SDE: Metenox type ID exists
        $hasType = DB::table('invTypes')
            ->where('typeID', \MiningManager\Services\Moon\MetenoxCargoService::METENOX_TYPE_ID)
            ->exists();
        $checks[] = [
            'label'   => 'SDE: Metenox Moon Drill (type 81826) present in invTypes',
            'status'  => $hasType ? 'ok' : 'fail',
            'message' => $hasType
                ? 'Type ID 81826 resolved from the SDE.'
                : 'Type ID 81826 missing — operator needs to re-import the SDE. The cargo readout cannot resolve the structure type without this row.',
        ];

        // 2. Migration 000017: column on webhook_configurations
        $hasColumn = \Schema::hasColumn('webhook_configurations', 'notify_metenox_cargo_full');
        $checks[] = [
            'label'   => 'Migration 000017: notify_metenox_cargo_full column',
            'status'  => $hasColumn ? 'ok' : 'fail',
            'message' => $hasColumn
                ? 'webhook_configurations.notify_metenox_cargo_full present.'
                : 'Column missing — run migrations. Without it, webhooks cannot opt in/out of the cargo-full notification.',
        ];

        // 3. Migration 000017: latch table
        $hasLatchTable = \Schema::hasTable('metenox_cargo_alert_state');
        $checks[] = [
            'label'   => 'Migration 000017: metenox_cargo_alert_state table',
            'status'  => $hasLatchTable ? 'ok' : 'fail',
            'message' => $hasLatchTable
                ? 'Dedup latch table present.'
                : 'Table missing — run migrations. Without it, the cargo-full scanner cannot dedup and will spam on every run.',
        ];

        // 4. solar_systems populated (system-name display)
        $solarSystemsCount = \Schema::hasTable('solar_systems')
            ? DB::table('solar_systems')->count()
            : 0;
        $checks[] = [
            'label'   => 'SeAT sync: solar_systems table populated',
            'status'  => $solarSystemsCount > 0 ? 'ok' : 'warn',
            'message' => $solarSystemsCount > 0
                ? "solar_systems has {$solarSystemsCount} rows — system names will resolve on the cargo page."
                : 'solar_systems empty or missing. Cargo page will show numeric system IDs only until SeAT seeds this.',
        ];

        // 5. Threshold setting in expected range (50-99)
        $threshold = $this->settingsService->getSetting('notifications.metenox_cargo_full_threshold_pct', 85);
        $thresholdInt = (int) $threshold;
        $thresholdOk = $thresholdInt >= 50 && $thresholdInt <= 99;
        $checks[] = [
            'label'   => 'Settings: notifications.metenox_cargo_full_threshold_pct',
            'status'  => $thresholdOk ? 'ok' : 'warn',
            'message' => $thresholdOk
                ? "Threshold = {$thresholdInt}% (in valid 50-99 range)."
                : "Threshold = {$threshold} — outside the expected 50-99 range. Update via Settings → Notifications.",
        ];

        // 6. Scanner cron registered
        $cronExists = DB::table('schedules')
            ->where('command', 'mining-manager:scan-metenox-cargo-fill')
            ->exists();
        $checks[] = [
            'label'   => 'Scheduler: mining-manager:scan-metenox-cargo-fill registered',
            'status'  => $cronExists ? 'ok' : 'warn',
            'message' => $cronExists
                ? 'Scanner cron is in the schedules table (default cadence */5 * * * *).'
                : 'Cron not registered. Re-seed via ScheduleSeeder so the cargo-full check actually fires.',
        ];

        // 7. Moon Owner Corp set (cron + page both depend on this)
        $moonOwnerCorpId = (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0);
        $checks[] = [
            'label'   => 'Settings: general.moon_owner_corporation_id',
            'status'  => $moonOwnerCorpId > 0 ? 'ok' : 'warn',
            'message' => $moonOwnerCorpId > 0
                ? "Moon Owner Corp set ({$moonOwnerCorpId}). Cargo page and scanner share this scope."
                : 'Moon Owner Corp unset. Cargo page shows empty state for directors; scanner is a no-op until configured.',
        ];

        // Overall summary pill (worst-status wins).
        $hasFailure = false;
        $hasWarning = false;
        foreach ($checks as $c) {
            if ($c['status'] === 'fail') $hasFailure = true;
            if ($c['status'] === 'warn') $hasWarning = true;
        }
        $overall = $hasFailure ? 'fail' : ($hasWarning ? 'warn' : 'ok');

        return [
            'checks'  => $checks,
            'overall' => $overall,
            'summary' => $hasFailure
                ? 'One or more critical checks failed — the cargo subsystem will not work correctly until these are resolved.'
                : ($hasWarning
                    ? 'Subsystem is functional but has configuration gaps. Review the warnings below.'
                    : 'All cargo-subsystem checks passed. Notifications and page reads should work normally.'),
        ];
    }

    /**
     * Generate test corporations
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function generateTestCorporations(Request $request)
    {
        $count = $request->input('count', 3);

        try {
            DB::beginTransaction();

            $corporations = [];
            for ($i = 1; $i <= $count; $i++) {
                $corpId = 98000000 + $i;
                $ceoId = 90000000 + $i; // CEO character ID
                $creatorId = 90000000 + $i; // Creator character ID (same as CEO)
                $ticker = 'TST' . str_pad($i, 2, '0', STR_PAD_LEFT);

                DB::table('corporation_infos')->updateOrInsert(
                    ['corporation_id' => $corpId],
                    [
                        'name' => "Test Corp {$i}",
                        'ticker' => $ticker,
                        'ceo_id' => $ceoId,
                        'creator_id' => $creatorId,
                        'member_count' => rand(10, 100),
                        'tax_rate' => 0.1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                $corporations[] = [
                    'id' => $corpId,
                    'name' => "Test Corp {$i}",
                    'ticker' => $ticker,
                ];
            }

            DB::commit();

            return redirect()->route('mining-manager.diagnostic.index')
                ->with('success', "Generated {$count} test corporations successfully!")
                ->with('generated_data', $corporations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error generating test corporations', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error generating test corporations: ' . $e->getMessage());
        }
    }

    /**
     * Generate test characters
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function generateTestCharacters(Request $request)
    {
        $charactersPerCorp = $request->input('characters_per_corp', 5);

        try {
            DB::beginTransaction();

            // Get test corporations
            $corporations = DB::table('corporation_infos')
                ->where('name', 'like', 'Test Corp%')
                ->get();

            if ($corporations->isEmpty()) {
                DB::rollBack();
                return redirect()->back()->with('error', 'No test corporations found. Generate corporations first.');
            }

            $characters = [];
            $charIdCounter = 90000000;

            foreach ($corporations as $corp) {
                for ($i = 1; $i <= $charactersPerCorp; $i++) {
                    $charId = $charIdCounter++;
                    $charName = "Test Miner {$corp->ticker}-{$i}";

                    // Check if character_affiliations table exists for corporation linkage
                    DB::table('character_infos')->updateOrInsert(
                        ['character_id' => $charId],
                        [
                            'name' => $charName,
                            'gender' => rand(0, 1) ? 'male' : 'female', // Random gender
                            'race_id' => [1, 2, 4, 8][rand(0, 3)], // Random EVE race (Caldari, Minmatar, Amarr, Gallente)
                            'bloodline_id' => rand(1, 15), // Random bloodline
                            'security_status' => rand(-10, 10) / 10,
                            'birthday' => Carbon::now()->subYears(rand(1, 10)),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    // Insert into character_affiliations if it exists
                    try {
                        DB::table('character_affiliations')->updateOrInsert(
                            ['character_id' => $charId],
                            [
                                'character_id' => $charId,
                                'corporation_id' => $corp->corporation_id,
                                'faction_id' => null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    } catch (\Exception $e) {
                        // Table might not exist, continue
                    }

                    $characters[] = [
                        'id' => $charId,
                        'name' => $charName,
                        'corporation' => $corp->name,
                    ];
                }
            }

            DB::commit();

            return redirect()->route('mining-manager.diagnostic.index')
                ->with('success', "Generated " . count($characters) . " test characters successfully!")
                ->with('generated_data', $characters);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error generating test characters', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error generating test characters: ' . $e->getMessage());
        }
    }

    /**
     * Generate test mining data
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function generateTestMiningData(Request $request)
    {
        $daysOfData = $request->input('days', 30);
        $entriesPerDay = $request->input('entries_per_day', 10);

        try {
            DB::beginTransaction();

            // Get test characters
            $characters = DB::table('character_infos')
                ->where('name', 'like', 'Test Miner%')
                ->get();

            if ($characters->isEmpty()) {
                DB::rollBack();
                return redirect()->back()->with('error', 'No test characters found. Generate characters first.');
            }

            // Real type ids, each one checked against TypeIdRegistry. Only the id is
            // stored; the flags further down are worked out the way the importers
            // work them out, so generated rows classify exactly like real mining.
            $oreTypes = [
                45510 => 'Xenotime (R64)',
                45511 => 'Monazite (R64)',
                45506 => 'Cinnabar (R32)',
                45503 => 'Zircon (R32)',
                45501 => 'Chromite (R16)',
                45498 => 'Otavite (R16)',
                45494 => 'Cobaltite (R8)',
                45497 => 'Scheelite (R8)',
                45492 => 'Bitumens (R4)',
                45491 => 'Sylvite (R4)',
                1230 => 'Veldspar',
                1228 => 'Scordite',
                1224 => 'Pyroxeres',
                16262 => 'Clear Icicle',
                16264 => 'Blue Ice',
                30370 => 'Fullerite-C50',
                28694 => 'Amber Mykoserocin',
                25268 => 'Amber Cytoserocin',
            ];

            // Solar system IDs (various null sec systems)
            $solarSystems = [30000142, 30001161, 30002187, 30003504, 30004608];

            $entriesCreated = 0;

            foreach ($characters as $character) {
                for ($day = 0; $day < $daysOfData; $day++) {
                    $date = Carbon::now()->subDays($day);

                    for ($entry = 0; $entry < $entriesPerDay; $entry++) {
                        $typeId = array_rand($oreTypes);
                        $quantity = rand(1000, 50000);
                        $solarSystem = $solarSystems[array_rand($solarSystems)];

                        DB::table('mining_ledger')->updateOrInsert(
                            [
                                'character_id' => $character->character_id,
                                'date' => $date->format('Y-m-d'),
                                'type_id' => $typeId,
                                'observer_id' => null,
                            ],
                            [
                                'quantity' => $quantity,
                                'solar_system_id' => $solarSystem,
                                'processed_at' => $date,
                                'is_moon_ore' => TypeIdRegistry::isMoonOre($typeId),
                                'is_ice' => TypeIdRegistry::isIce($typeId),
                                'is_gas' => TypeIdRegistry::isGas($typeId),
                                'is_abyssal' => OreClassifier::isAbyssal($typeId),
                                'is_triglavian' => TypeIdRegistry::isTriglavianOre($typeId),
                                'ore_category' => OreClassifier::category($typeId),
                                'created_at' => $date,
                                'updated_at' => $date,
                            ]
                        );

                        $entriesCreated++;
                    }
                }
            }

            DB::commit();

            return redirect()->route('mining-manager.diagnostic.index')
                ->with('success', "Generated {$entriesCreated} mining ledger entries successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error generating test mining data', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error generating test mining data: ' . $e->getMessage());
        }
    }

    /**
     * Clean up all test data
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cleanupTestData()
    {
        try {
            DB::beginTransaction();

            // Get test character IDs
            $testCharacterIds = DB::table('character_infos')
                ->where('name', 'like', 'Test Miner%')
                ->pluck('character_id');

            // Get test corporation IDs
            $testCorporationIds = DB::table('corporation_infos')
                ->where('name', 'like', 'Test Corp%')
                ->pluck('corporation_id');

            // Delete mining taxes for test characters
            $taxesDeleted = DB::table('mining_taxes')
                ->whereIn('character_id', $testCharacterIds)
                ->delete();

            // Delete mining ledger entries for test characters
            $ledgerDeleted = DB::table('mining_ledger')
                ->whereIn('character_id', $testCharacterIds)
                ->delete();

            $leftovers = TestDataLeftovers::remove($testCharacterIds);

            // Delete test corporation settings (multi-corporation settings)
            $settingsDeleted = DB::table('mining_manager_settings')
                ->whereIn('corporation_id', $testCorporationIds)
                ->delete();

            // Delete character affiliations for test characters
            $affiliationsDeleted = 0;
            try {
                $affiliationsDeleted = DB::table('character_affiliations')
                    ->whereIn('character_id', $testCharacterIds)
                    ->delete();
            } catch (\Exception $e) {
                // Table might not exist
            }

            // Delete test characters
            $charactersDeleted = DB::table('character_infos')
                ->where('name', 'like', 'Test Miner%')
                ->delete();

            // Delete test corporations
            $corpsDeleted = DB::table('corporation_infos')
                ->where('name', 'like', 'Test Corp%')
                ->delete();

            DB::commit();

            $message = "Cleaned up test data: {$corpsDeleted} corporations, {$charactersDeleted} characters";
            if ($affiliationsDeleted > 0) {
                $message .= ", {$affiliationsDeleted} affiliations";
            }
            $message .= ", {$ledgerDeleted} ledger entries, {$taxesDeleted} tax records, {$settingsDeleted} settings";
            if ($left = TestDataLeftovers::describe($leftovers)) {
                $message .= ", {$left}";
            }

            return redirect()->route('mining-manager.diagnostic.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error cleaning up test data', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error cleaning up test data: ' . $e->getMessage());
        }
    }

    /**
     * Test price providers
     * FIXED: Uses injected services, adds finally block to restore provider
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function testPriceProvider(Request $request)
    {
        Log::info('DiagnosticController: testPriceProvider called', [
            'provider' => $request->input('provider', 'seat'),
            'request_method' => $request->method(),
            'ip' => $request->ip()
        ]);

        $provider = $request->input('provider', 'seat');

        try {
            // Check if Janice API key is configured when testing Janice
            if ($provider === 'janice') {
                $pricingSettings = $this->settingsService->getPricingSettings();
                $apiKey = $pricingSettings['janice_api_key'] ?? '';

                if (empty($apiKey)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Janice API key not configured. Please set it in Settings or add MINING_MANAGER_JANICE_API_KEY to your .env file.',
                        'provider' => $provider,
                        'missing_config' => true
                    ], 400);
                }
            }

            // Check if Manager Core is installed when testing it
            if ($provider === 'manager-core') {
                if (!\MiningManager\Services\Pricing\PriceProviderService::isManagerCoreInstalled()) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Manager Core package is not installed. Install mattfalahe/manager-core to use this provider.',
                        'provider' => $provider,
                        'missing_config' => true
                    ], 400);
                }
            }

            // Test with common ore types
            $testTypeIds = [
                34,     // Tritanium
                35,     // Pyerite
                36,     // Mexallon
                37,     // Isogen
                1230,   // Veldspar
                45506,  // Bistot (R64 moon ore)
            ];

            $startTime = microtime(true);

            // Asked directly, so the provider in use, its status and its alerts
            // stay as they are while the test runs.
            $test = $this->priceService->tryProvider($provider, $testTypeIds);
            $prices = $test['prices'];

            $endTime = microtime(true);
            $duration = round(($endTime - $startTime) * 1000, 2); // milliseconds

            if ($test['error'] !== null) {
                return response()->json([
                    'success' => false,
                    'error' => $test['error'],
                    'provider' => $provider,
                ]);
            }

            // Get type names
            $typeNames = DB::table('invTypes')
                ->whereIn('typeID', $testTypeIds)
                ->pluck('typeName', 'typeID');

            $results = [];
            $successCount = 0;
            foreach ($testTypeIds as $typeId) {
                $price = $prices[$typeId] ?? 0;
                if ($price > 0) {
                    $successCount++;
                }
                $results[] = [
                    'type_id' => $typeId,
                    'type_name' => $typeNames[$typeId] ?? 'Unknown',
                    'price' => number_format($price, 2),
                    'status' => $price > 0 ? 'success' : 'failed'
                ];
            }

            return response()->json([
                'success' => true,
                'provider' => $provider,
                'duration_ms' => $duration,
                'total_items' => count($testTypeIds),
                'successful_items' => $successCount,
                'results' => $results
            ]);

        } catch (\Exception $e) {
            Log::error('Price provider test failed', [
                'provider' => $provider,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'provider' => $provider
            ], 500);
        }
    }

    /**
     * Get price provider configuration
     * FIXED: Uses injected services instead of new PriceProviderService() and Setting::getValue()
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPriceProviderConfig()
    {
        Log::info('DiagnosticController: getPriceProviderConfig called');

        try {
            $providers = $this->priceService->getAvailableProviders();

            $pricingSettings = $this->settingsService->getPricingSettings();
            $generalSettings = $this->settingsService->getGeneralSettings();
            $currentProvider = $pricingSettings['price_provider'] ?? 'seat';

            // Check if Janice API key is configured
            $janiceApiKey = $pricingSettings['janice_api_key'] ?? '';
            $janiceConfigured = !empty($janiceApiKey);

            $config = [
                'current_provider' => $currentProvider,
                'providers' => $providers,
                'janice_configured' => $janiceConfigured,
                'settings' => [
                    'janice_api_key' => $janiceConfigured ? '***configured***' : 'NOT CONFIGURED',
                    'janice_market' => $pricingSettings['janice_market'] ?? 'jita',
                    'janice_price_method' => $pricingSettings['janice_price_method'] ?? 'buy',
                    'price_type' => $pricingSettings['price_type'] ?? 'sell',
                    'fallback_provider' => $this->describeFallbackSetting($pricingSettings['fallback_provider'] ?? 'fuzzwork'),
                    'cache_duration' => ($pricingSettings['cache_duration'] ?? 240) . ' minutes',
                    'refining_efficiency' => ($pricingSettings['refining_efficiency'] ?? 87.5) . '%',
                    'default_region_id' => $generalSettings['default_region_id'] ?? 10000002,
                ]
            ];

            return response()->json($config);

        } catch (\Exception $e) {
            Log::error('Failed to get price provider config', ['error' => $e->getMessage()]);
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * The fallback provider as Diagnostics shows it, with why it cannot stand
     * in when it cannot.
     */
    protected function describeFallbackSetting(string $choice): string
    {
        if ($choice === PriceProviderService::FALLBACK_NONE) {
            return 'None: cached prices are kept when the provider fails';
        }

        $whyNot = $this->priceService->unavailableAsFallback($choice);

        return (PriceProviderService::PROVIDER_LABELS[$choice] ?? $choice) . ($whyNot !== null ? " (not available: {$whyNot})" : '');
    }

    /**
     * Batch test multiple ore types
     * FIXED: Uses injected services, adds finally block to restore provider
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function testBatchPricing(Request $request)
    {
        $provider = $request->input('provider', 'seat');
        $oreCategory = $request->input('category', 'all');

        try {
            // Check if Janice API key is configured when testing Janice
            if ($provider === 'janice') {
                $pricingSettings = $this->settingsService->getPricingSettings();
                $apiKey = $pricingSettings['janice_api_key'] ?? '';

                if (empty($apiKey)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Janice API key not configured. Please set it in Settings or add MINING_MANAGER_JANICE_API_KEY to your .env file.',
                        'provider' => $provider,
                        'missing_config' => true
                    ], 400);
                }
            }

            // Check if Manager Core is installed when testing it
            if ($provider === 'manager-core') {
                if (!\MiningManager\Services\Pricing\PriceProviderService::isManagerCoreInstalled()) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Manager Core package is not installed. Install mattfalahe/manager-core to use this provider.',
                        'provider' => $provider,
                        'missing_config' => true
                    ], 400);
                }
            }

            // Get type IDs based on category
            $typeIds = [];
            switch ($oreCategory) {
                case 'moon':
                    $typeIds = TypeIdRegistry::getAllMoonOres();
                    break;
                case 'moon-materials':
                    $typeIds = TypeIdRegistry::getAllMoonMaterials();
                    break;
                case 'ice':
                    $typeIds = TypeIdRegistry::getAllIce();
                    break;
                case 'gas':
                    $typeIds = TypeIdRegistry::getAllGas();
                    break;
                case 'ore':
                    $typeIds = TypeIdRegistry::getAllRegularOres();
                    break;
                case 'essential':
                    // Essential ores + minerals for quick test
                    $typeIds = [
                        34, 35, 36, 37, 38, 39, 40,  // Minerals
                        1230, 1228, 1224,  // Veldspar, Scordite, Pyroxeres
                    ];
                    break;
                case 'all':
                default:
                    $typeIds = array_merge(
                        array_slice(TypeIdRegistry::getAllRegularOres(), 0, 10),
                        array_slice(TypeIdRegistry::getAllMoonOres(), 0, 10),
                        array_slice(TypeIdRegistry::getAllIce(), 0, 5)
                    );
                    break;
            }

            $startTime = microtime(true);

            // Asked directly, so the provider in use, its status and its alerts
            // stay as they are while the test runs.
            $test = $this->priceService->tryProvider($provider, $typeIds);
            $prices = $test['prices'];

            $endTime = microtime(true);
            $duration = round(($endTime - $startTime) * 1000, 2);

            if ($test['error'] !== null) {
                return response()->json([
                    'success' => false,
                    'error' => $test['error'],
                    'provider' => $provider,
                ]);
            }

            // Get type names
            $typeNames = DB::table('invTypes')
                ->whereIn('typeID', $typeIds)
                ->pluck('typeName', 'typeID');

            $successCount = 0;
            $totalValue = 0;
            $results = [];

            foreach ($typeIds as $typeId) {
                $price = $prices[$typeId] ?? 0;
                if ($price > 0) {
                    $successCount++;
                    $totalValue += $price;
                }
                $results[] = [
                    'type_id' => $typeId,
                    'type_name' => $typeNames[$typeId] ?? 'Unknown',
                    'price' => $price,
                    'price_formatted' => number_format($price, 2),
                ];
            }

            return response()->json([
                'success' => true,
                'provider' => $provider,
                'category' => $oreCategory,
                'duration_ms' => $duration,
                'total_items' => count($typeIds),
                'successful_items' => $successCount,
                'avg_time_per_item' => count($typeIds) > 0 ? round($duration / count($typeIds), 2) : 0,
                'total_value' => $totalValue,
                'results' => $results
            ]);

        } catch (\Exception $e) {
            Log::error('Batch price test failed', [
                'provider' => $provider,
                'category' => $oreCategory,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get price cache health statistics, judged the way the Health Checks tab
     * and diagnose-prices judge them (PriceProviderService::cacheHealth).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCacheHealth()
    {
        try {
            $health = $this->priceService->cacheHealth();

            $column = PriceProviderService::cachedPriceColumn(
                $this->settingsService->getPricingSettings()['price_type'] ?? 'sell'
            );

            // Minerals every refined value needs. Raw ore is left out on
            // purpose: plenty of it has no market at all, which is normal.
            $essentialMinerals = [
                34 => 'Tritanium',
                35 => 'Pyerite',
                36 => 'Mexallon',
                37 => 'Isogen',
            ];

            $missingEssential = [];
            foreach ($essentialMinerals as $typeId => $name) {
                if (!MiningPriceCache::where('type_id', $typeId)->where($column, '>', 0)->exists()) {
                    $missingEssential[] = ['type_id' => $typeId, 'name' => $name];
                }
            }

            $healthStatus = $health['status'];
            $issues = $health['reasons'];

            if (!empty($missingEssential)) {
                $issues[] = 'Essential mineral prices are missing from the cache.';
                if ($healthStatus === 'healthy') {
                    $healthStatus = 'warning';
                }
            }

            return response()->json([
                'success' => true,
                'health_status' => $healthStatus,
                'statistics' => [
                    'total_cached' => $health['total'],
                    'fresh_items' => $health['fresh'],
                    'keeping_older' => $health['keeping_older'],
                    'no_market' => $health['no_market'],
                    'cache_duration_minutes' => $health['cache_duration_minutes'],
                    'last_written' => $health['last_written'],
                ],
                'missing_essential' => $missingEssential,
                'issues' => $issues,
                'recommendations' => $this->getCacheRecommendations($health, $missingEssential)
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get cache health', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get cache recommendations based on health
     *
     * @param array $health from PriceProviderService::cacheHealth()
     * @param array $missingEssential
     * @return array
     */
    protected function getCacheRecommendations(array $health, array $missingEssential): array
    {
        $recommendations = [];

        if ($health['total'] === 0) {
            $recommendations[] = [
                'severity' => 'critical',
                'message' => 'Price cache is empty. Tax calculations will fail or return zero values.',
                'action' => 'Run: php artisan mining-manager:cache-prices --type=all'
            ];
        }

        if ($health['provider_failing']) {
            $fallback = $health['provider']['fallback'] ?? null;
            $recommendations[] = [
                'severity' => 'warning',
                'message' => $fallback && !empty($health['provider']['fallback_ok'])
                    ? 'Price refreshes from the price provider are failing. Prices come from ' . (PriceProviderService::PROVIDER_LABELS[$fallback] ?? $fallback) . ' until it answers again.'
                    : 'Price refreshes are failing. Cached prices stay as they are until they work again.',
                'action' => 'Check the price provider settings under Settings, Pricing'
            ];
        }

        // SeAT's prices are CCP's averages, which can be far from what
        // anything sells for. Said rather than changed for the operator.
        $configured = $this->settingsService->getPricingSettings()['price_provider'] ?? 'seat';
        if (!in_array($configured, [PriceProviderService::PROVIDER_FUZZWORK, PriceProviderService::PROVIDER_JANICE, PriceProviderService::PROVIDER_MANAGER_CORE], true)) {
            $recommendations[] = [
                'severity' => 'warning',
                'message' => "The price provider is SeAT Database: CCP's average prices across New Eden, not what ore and materials sell for at a trade hub, so values priced from them can be well off.",
                'action' => 'Pick a market provider such as Fuzzwork, free and with no key needed, under Settings, Pricing'
            ];
        }

        if ($health['refresh_overdue']) {
            $recommendations[] = [
                'severity' => 'warning',
                'message' => 'No price has been written for longer than the scheduled refresh allows.',
                'action' => 'Run: php artisan mining-manager:cache-prices'
            ];
        }

        if (!empty($missingEssential)) {
            $recommendations[] = [
                'severity' => 'warning',
                'message' => 'Essential mineral prices are missing from the cache.',
                'action' => 'Run: php artisan mining-manager:cache-prices --type=minerals'
            ];
        }

        if (empty($recommendations)) {
            $recommendations[] = [
                'severity' => 'info',
                'message' => 'Cache health looks good!',
                'action' => 'Nothing to do. The scheduled refresh keeps it current.'
            ];
        }

        return $recommendations;
    }

    /**
     * Warm up price cache with common ore types
     * FIXED: Uses injected services for provider and region ID
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function warmCache(Request $request)
    {
        try {
            $category = $request->input('category', 'essential'); // essential, ore, moon, ice, gas, all

            $typeIds = [];
            switch ($category) {
                case 'essential':
                    $typeIds = [34, 35, 36, 37, 38, 39, 40, 1230, 1228, 1229, 45506]; // Common minerals + ores
                    break;
                case 'ore':
                    $typeIds = TypeIdRegistry::getAllRegularOres();
                    break;
                case 'moon':
                    $typeIds = TypeIdRegistry::getAllMoonOres();
                    break;
                case 'ice':
                    $typeIds = TypeIdRegistry::getAllIce();
                    break;
                case 'gas':
                    $typeIds = TypeIdRegistry::getAllGas();
                    break;
                case 'all':
                    $typeIds = array_merge(
                        TypeIdRegistry::getAllRegularOres(),
                        TypeIdRegistry::getAllMoonOres(),
                        TypeIdRegistry::getAllIce(),
                        TypeIdRegistry::getAllGas(),
                        [34, 35, 36, 37, 38, 39, 40] // Common minerals
                    );
                    break;
            }

            $startTime = microtime(true);

            // Get configured provider and region from settings service
            $pricingSettings = $this->settingsService->getPricingSettings();
            $generalSettings = $this->settingsService->getGeneralSettings();
            $provider = $pricingSettings['price_provider'] ?? 'seat';
            $regionId = (int) ($generalSettings['default_region_id'] ?? 10000002);

            // Fetch prices
            $prices = $this->priceService->getPrices($typeIds);

            // A provider that failed outright hands back its fallback's prices
            // and, for what that cannot price, the cached ones. Writing the
            // cached ones back would only make stale prices look fresh, so
            // they are left out, as the scheduled refresh does.
            $standIn = $this->priceService->lastFetchStoodIn();
            if ($standIn) {
                $prices = array_diff_key($prices, array_flip($this->priceService->lastKeptTypeIds()));
            }

            // Store in cache using correct price_type column
            $stored = 0;
            $failed = 0;
            $priceType = $pricingSettings['price_type'] ?? 'sell';

            foreach ($prices as $typeId => $price) {
                if ($price > 0) {
                    try {
                        $cacheData = [
                            'cached_at' => now(),
                        ];

                        // Store price in the correct column based on price_type setting
                        if ($priceType === 'buy') {
                            $cacheData['buy_price'] = $price;
                            $cacheData['sell_price'] = $price;
                            $cacheData['average_price'] = $price;
                        } elseif ($priceType === 'average') {
                            $cacheData['average_price'] = $price;
                            $cacheData['sell_price'] = $price;
                            $cacheData['buy_price'] = $price;
                        } else {
                            // Default: sell
                            $cacheData['sell_price'] = $price;
                            $cacheData['buy_price'] = $price;
                            $cacheData['average_price'] = $price;
                        }

                        MiningPriceCache::updateOrCreate(
                            ['type_id' => $typeId, 'region_id' => $regionId],
                            $cacheData
                        );
                        $stored++;
                    } catch (\Exception $e) {
                        $failed++;
                    }
                } else {
                    $failed++;
                }
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            if ($standIn) {
                return response()->json([
                    'success' => false,
                    'error' => $this->priceService->standInNotice() . " {$stored} price(s) written.",
                    'provider' => $provider,
                ]);
            }

            return response()->json([
                'success' => true,
                'category' => $category,
                'provider' => $provider,
                'duration_ms' => $duration,
                'total_items' => count($typeIds),
                'stored' => $stored,
                'failed' => $failed,
                'message' => "Cached {$stored} prices in {$duration}ms using {$provider} provider"
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to warm cache', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate TypeID Registry against database
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validateTypeIds(Request $request)
    {
        $category = $request->input('category', 'materials'); // materials, moon, ore, ice, gas, all

        try {
            $startTime = microtime(true);

            // Get type IDs for category
            $typeIds = TypeIdRegistry::getTypeIdsByCategory($category);

            if (empty($typeIds)) {
                return response()->json([
                    'success' => false,
                    'error' => "Unknown category: {$category}"
                ], 400);
            }

            $results = [];
            $verified = 0;
            $failed = 0;

            // Batch query for better performance
            $types = DB::table('invTypes')
                ->whereIn('typeID', $typeIds)
                ->select('typeID', 'typeName', 'groupID')
                ->get()
                ->keyBy('typeID');

            foreach ($typeIds as $typeId) {
                if (isset($types[$typeId])) {
                    $type = $types[$typeId];
                    $results[] = [
                        'type_id' => $typeId,
                        'name' => $type->typeName,
                        'group_id' => $type->groupID,
                        'status' => 'success'
                    ];
                    $verified++;
                } else {
                    $results[] = [
                        'type_id' => $typeId,
                        'name' => 'NOT FOUND',
                        'group_id' => null,
                        'status' => 'failed',
                        'error' => 'Type ID not found in invTypes table'
                    ];
                    $failed++;
                }
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $totalCount = count($typeIds);

            return response()->json([
                'success' => true,
                'category' => $category,
                'duration_ms' => $duration,
                'total_items' => $totalCount,
                'verified' => $verified,
                'failed' => $failed,
                'results' => $results,
                'message' => "Validated {$verified}/{$totalCount} type IDs in {$duration}ms"
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to validate type IDs', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test webhook with simulated theft notification
     *
     * @param Request $request
     * @param int $webhookId
     * @return \Illuminate\Http\JsonResponse
     */
    public function testWebhook(Request $request, $webhookId)
    {
        try {
            $startTime = microtime(true);

            // Get webhook
            $webhook = \MiningManager\Models\WebhookConfiguration::findOrFail($webhookId);

            // Get test data from request
            $eventType = $request->input('event_type', 'theft_detected');
            $characterName = $request->input('character_name', 'Test Miner');
            $severity = $request->input('severity', 'medium');
            $oreValue = $request->input('ore_value', 50000000);
            $taxOwed = $request->input('tax_owed', 5000000);

            // (Removed: temp_role_id override.)
            //
            // The diagnostic used to read a `temp_role_id` form field and
            // mutate `$webhook->discord_role_id` in-memory before dispatch,
            // intending to let the operator test "what happens with role X
            // pinged" without persisting the change. The mutation never
            // reached the actual dispatch though — sendViaWebhooks calls
            // `WebhookConfiguration::enabled()->forEvent(...)->get()` which
            // does a fresh DB read and ignores the in-memory model. So the
            // feature lied: it reported "role X pinged" while the saved
            // role got pinged instead. Removed entirely. Operators who
            // want to test a different role should edit the webhook,
            // save, test, then revert — same number of clicks, no lie.

            // Create simulated theft incident
            // Use the webhook's corporation_id (or moon owner corp) so the query matches this webhook
            $testCorpId = $webhook->corporation_id
                ?? (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0);

            $testIncident = new \MiningManager\Models\TheftIncident([
                'character_id' => 123456789,
                'character_name' => $characterName,
                'corporation_id' => $testCorpId ?: null,
                'severity' => $severity,
                'ore_value' => $oreValue,
                'tax_owed' => $taxOwed,
                'status' => 'open',
                'detected_at' => now(),
            ]);

            // Add additional data based on event type
            $additionalData = [
                'test_mode' => true,
                'incident_url' => route('mining-manager.diagnostic.index'),
            ];

            if ($eventType === 'active_theft') {
                $additionalData['new_mining_value'] = $request->input('new_mining_value', 10000000);
                $additionalData['last_activity'] = now()->format('Y-m-d H:i:s');
                $testIncident->activity_count = $request->input('activity_count', 3);
                $testIncident->last_activity_at = now();
            } elseif ($eventType === 'incident_resolved') {
                $additionalData['resolved_by'] = 'Diagnostic Test';
                $testIncident->status = 'resolved';
                $testIncident->resolved_by = 'Test Admin';
            }

            // Send notification via NotificationService (was
            // WebhookService::sendTheftNotification before consolidation).
            $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);
            $nsResults = match ($eventType) {
                'critical_theft' => $notificationService->sendCriticalTheft($testIncident, $additionalData),
                'active_theft' => $notificationService->sendActiveTheft($testIncident, $additionalData),
                'incident_resolved' => $notificationService->sendIncidentResolved($testIncident, $additionalData),
                default => $notificationService->sendTheftDetected($testIncident, $additionalData),
            };

            // Unwrap to match the old per-webhook-id shape used by the
            // success/failure counting below. send() returns a channel-keyed
            // array; we want the Discord slot for diagnostic reporting.
            $result = [];
            foreach ($nsResults['discord']['sent'] ?? [] as $wid) {
                $result[$wid] = ['success' => true];
            }
            foreach ($nsResults['discord']['failed'] ?? [] as $fail) {
                $result[$fail['webhook_id'] ?? 'unknown'] = ['success' => false, 'error' => $fail['error'] ?? 'Unknown error'];
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            // Check if notification was successful
            $success = false;
            $error = null;
            foreach ($result as $webhookResult) {
                if ($webhookResult['success']) {
                    $success = true;
                    break;
                } else {
                    $error = $webhookResult['error'] ?? 'Unknown error';
                }
            }

            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Test notification sent successfully!',
                    'webhook_name' => $webhook->name,
                    'webhook_type' => $webhook->type,
                    'event_type' => $eventType,
                    'duration_ms' => $duration,
                    'role_mention' => $webhook->discord_role_id,
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $error,
                    'message' => 'Failed to send test notification',
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Failed to test webhook', [
                'webhook_id' => $webhookId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Exception occurred while testing webhook'
            ], 500);
        }
    }

    // ========================================================================
    // NEW DIAGNOSTIC TOOLS
    // ========================================================================

    /**
     * Settings Health: who each tax profile taxes, what every profile holds,
     * and each stored row checked against where the plugin reads it.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function settingsHealth(\MiningManager\Services\Diagnostic\SettingsHealth $health)
    {
        try {
            return response()->json([
                'success' => true,
                'report' => $health->report(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Settings health check failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tax Trace: how one account's tax was worked out over one bill's period,
     * one of the periods the account is billed on, or a calendar month. The
     * stored daily summaries, the same days built again now, the bills, and
     * whatever does not add up.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function taxDiagnostic(Request $request)
    {
        try {
            return response()->json(['success' => true] + $this->taxTrace($request));
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Exception $e) {
            Log::error('Tax diagnostic failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * The same trace as a CSV file, to keep or to send on.
     */
    public function taxDiagnosticExport(Request $request)
    {
        try {
            $trace = $this->taxTrace($request);
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Exception $e) {
            Log::error('Tax trace download failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }

        $filename = sprintf(
            'tax-trace-%s-%s-to-%s.csv',
            $trace['scope']['by'] === 'bill' ? 'bill-' . $trace['scope']['bill_id'] : $trace['character']['id'],
            $trace['period']['start'],
            $trace['period']['end']
        );

        return response()->streamDownload(function () use ($trace) {
            $out = fopen('php://output', 'w');
            foreach ($this->taxTraceRows($trace) as $row) {
                // No escape character: plain RFC 4180 quoting, and PHP 8.4
                // deprecates leaving it to the default.
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Characters to trace whose name holds the text, or the character with
     * that id.
     */
    public function taxDiagnosticCharacters(Request $request)
    {
        try {
            return response()->json([
                'success' => true,
                'characters' => app(TaxTraceTargets::class)->findCharacters((string) $request->input('q', '')),
            ]);
        } catch (\Exception $e) {
            Log::error('Tax trace character search failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'characters' => [],
            ], 500);
        }
    }

    /**
     * A character's account's bills and the periods it is billed on, to
     * trace one of.
     */
    public function taxDiagnosticPeriods(Request $request)
    {
        try {
            $characterId = (int) $request->input('character_id');
            if ($characterId <= 0) {
                return response()->json(['success' => false, 'error' => 'Pick a character first.'], 400);
            }

            $targets = app(TaxTraceTargets::class);
            $account = $this->resolveAccountInfo($characterId);
            $bills = $targets->bills($account['all_character_ids']);

            return response()->json([
                'success' => true,
                'character_id' => $characterId,
                'bills' => array_map(fn (array $bill) => array_diff_key($bill, ['notes' => true]), $bills),
                'periods' => $targets->periods($characterId, $bills),
            ]);
        } catch (\Exception $e) {
            Log::error('Tax trace periods failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Stop a trace that cannot run, with why. When a name matched several
     * characters, they come back to pick from.
     */
    private function refuseTrace(string $error, int $status = 400, array $matches = []): never
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'error' => $error,
            'matches' => $matches,
        ], $status));
    }

    /**
     * A day as YYYY-MM-DD, or null when it is not one.
     */
    private function traceDay($value): ?Carbon
    {
        if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return Carbon::parse($value)->startOfDay();
    }

    /**
     * Everything a Tax Trace shows, for the page and for the download.
     *
     * Traced by bill, the bill decides the account and the days: exactly the
     * period it was billed for. Otherwise a character, by id or by name, and
     * a period it is billed on, or a calendar month.
     */
    private function taxTrace(Request $request): array
    {
        $targets = app(TaxTraceTargets::class);
        $names = app(CharacterNames::class);
        $bill = null;

        $billAsked = trim((string) $request->input('bill', ''));
        if ($billAsked !== '') {
            $bill = $targets->findBill($billAsked);
            if (!$bill) {
                $this->refuseTrace("No bill has the id or payment code {$billAsked}.", 404);
            }
            $characterId = (int) $bill->character_id;
        } else {
            $resolved = $targets->resolveCharacter($request->input('character_id'), $request->input('character'));
            if ($resolved['character_id'] === null) {
                $status = $resolved['matches'] ? 422 : (trim((string) $request->input('character', '')) === '' ? 400 : 404);
                $this->refuseTrace($resolved['error'], $status, $resolved['matches']);
            }
            $characterId = $resolved['character_id'];
        }

        if ($bill) {
            $by = 'bill';
            $from = Carbon::parse($bill->period_start ?? $bill->month)->startOfDay();
            $to = $bill->period_end ? Carbon::parse($bill->period_end)->startOfDay() : $from->copy()->endOfMonth()->startOfDay();
        } elseif ($request->filled('period_start') || $request->filled('period_end')) {
            $by = 'period';
            $from = $this->traceDay($request->input('period_start'));
            $to = $this->traceDay($request->input('period_end'));

            // No bill period is longer than a month. A legacy week can run
            // across two months, so the month is not checked.
            if (!$from || !$to || $to->lt($from) || $from->diffInDays($to) > 30) {
                $this->refuseTrace('A tax period is its first and last day as YYYY-MM-DD, a month apart at most.');
            }
        } else {
            $by = 'month';
            $month = (string) $request->input('month', Carbon::now()->subMonthNoOverflow()->format('Y-m'));
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                $this->refuseTrace('The month is YYYY-MM.');
            }

            // From the 1st: a year and month alone take today's day, and on
            // the 31st that runs a 30 day month into the next.
            $from = Carbon::parse($month . '-01')->startOfDay();
            $to = $from->copy()->endOfMonth()->startOfDay();
        }

        // ================================================================
        // SECTION 1: Character & Account Info
        // ================================================================
        $character = DB::table('character_infos')
            ->where('character_id', $characterId)
            ->first();

        if (!$character && !$bill) {
            $hasMiningData = DB::table('mining_ledger')
                ->where('character_id', $characterId)
                ->exists();

            if (!$hasMiningData) {
                $this->refuseTrace("Character {$characterId} not found in SeAT and has no mining data", 404);
            }
        }

        $characterName = $character->name ?? $names->nameOrId($characterId);

        // Corporation
        $affiliation = DB::table('character_affiliations')
            ->where('character_id', $characterId)
            ->first();
        $corporationId = $affiliation->corporation_id ?? null;
        $corporationName = $corporationId
            ? DB::table('corporation_infos')->where('corporation_id', $corporationId)->value('name')
            : null;

        // Main account mapping: character -> refresh_tokens -> users -> main_character_id
        $accountInfo = $this->resolveAccountInfo($characterId);
        $allCharIds = $accountInfo['all_character_ids'] ?? [$characterId];

        // The bill traced, or every bill of the account over these days: two
        // in a month billed twice. Deleted bills are shown as deleted.
        if ($bill) {
            $taxBillData = $targets->describeBills([$bill]);
        } else {
            $taxBillData = array_reverse(array_values(array_filter(
                $targets->bills($allCharIds),
                fn (array $accountBill) => $accountBill['period_start'] <= $to->toDateString() && $accountBill['period_end'] >= $from->toDateString()
            )));
        }

        // ================================================================
        // SECTION 2: Daily Summaries (Stored Data)
        // Include all alts in the group so accumulated tax traces show the full picture
        // ================================================================
        $dailySummaries = MiningLedgerDailySummary::whereIn('character_id', $allCharIds)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->orderBy('date')
            ->get();

        $storedDays = [];
        $storedTotalValue = 0;
        $storedTotalTax = 0;
        $storedTotalQuantity = 0;
        $storedWarnings = [];
        $traceDays = app(TaxTraceDays::class);

        foreach ($dailySummaries as $summary) {
            $oreEntries = $summary->ore_types ?? [];
            $dayWarnings = [];
            $taxedBy = $traceDays->taxedBy((int) $summary->character_id, $summary->date);

            // Check for issues in ore entries
            foreach ($oreEntries as &$ore) {
                $warnings = [];
                if (($ore['unit_price'] ?? 0) == 0 && ($ore['quantity'] ?? 0) > 0) {
                    $warnings[] = 'Zero price — pricing may have failed';
                }
                // A zero rate is usually the tax selector doing its job. An
                // install that only taxes corp moon ore rates everything else
                // at nothing, moon ore from somebody else's moon is rated at
                // nothing under that same rule, and mining that arrives after
                // its period was invoiced is left untaxed on purpose. Warning
                // on all of those buried the one case worth reading.
                if ($this->taxedCategoryCameOutAtZero($ore, $taxedBy['selector'])) {
                    $warnings[] = 'This category is taxed and has a rate, but this ore came out at 0%. Expected on moon ore from another corporation\'s moon, or on mining that reached the ledger after its period was invoiced.';
                }
                $ore['warnings'] = $warnings;
                if (!empty($warnings)) {
                    $dayWarnings = array_merge($dayWarnings, $warnings);
                }
            }
            unset($ore);

            $dayValue = (float) $summary->total_value;
            $dayTax = (float) $summary->total_tax;

            $storedTotalValue += $dayValue;
            $storedTotalTax += $dayTax;
            $storedTotalQuantity += (float) $summary->total_quantity;

            $storedDays[] = [
                'date' => $summary->date->format('Y-m-d'),
                'character_id' => (int) $summary->character_id,
                'taxed_by' => $taxedBy['label'],
                'total_quantity' => (float) $summary->total_quantity,
                'total_value' => $dayValue,
                'total_tax' => $dayTax,
                'moon_ore_value' => (float) $summary->moon_ore_value,
                'regular_ore_value' => (float) $summary->regular_ore_value,
                'ice_value' => (float) $summary->ice_value,
                'gas_value' => (float) $summary->gas_value,
                'is_finalized' => $summary->is_finalized,
                'ore_count' => count($oreEntries),
                'ores' => $oreEntries,
                'warnings' => $dayWarnings,
            ];

            if (!empty($dayWarnings)) {
                $storedWarnings[] = [
                    'date' => $summary->date->format('Y-m-d'),
                    'issues' => $dayWarnings,
                ];
            }
        }

        // ================================================================
        // SECTION 3: The same days built again now, by the code that builds
        // them for billing, without saving
        // ================================================================
        $rebuilt = $traceDays->rebuild($allCharIds, $from, $to, $dailySummaries);

        // ================================================================
        // SECTION 4: Mismatch Detection
        // ================================================================
        $mismatches = [];

        $changed = array_values(array_filter($rebuilt['days'], fn (array $day) => $day['stored'] && abs($day['difference']) > 1));
        if ($changed) {
            $changedBy = array_sum(array_column($changed, 'difference'));
            $raised = count(array_filter($changed, fn (array $day) => $day['difference'] > 0));
            $verb = $raised === count($changed) ? 'raise' : ($raised === 0 ? 'lower' : 'change');
            $dates = array_values(array_unique(array_column($changed, 'date')));
            $mismatches[] = [
                'type' => 'stored_vs_rebuilt',
                'severity' => abs($changedBy) > 1000000 ? 'high' : 'medium',
                'message' => sprintf(
                    'Building the daily summaries again now would %s the tax on %d %s by %s ISK in total (%s). Something they are built from has changed since: settings, mining that arrived late, or the prices on the ledger.',
                    $verb,
                    count($changed),
                    count($changed) === 1 ? 'day' : 'days',
                    number_format($verb === 'change' ? $changedBy : abs($changedBy), 2),
                    implode(', ', array_slice($dates, 0, 5)) . (count($dates) > 5 ? ' and ' . (count($dates) - 5) . ' more' : '')
                ),
            ];
        }

        // Each bill against the summaries of its own period, for every
        // character of the account. A deleted bill bills nobody.
        foreach ($taxBillData as $shownBill) {
            if ($shownBill['deleted']) {
                continue;
            }

            $accountStoredTax = (float) MiningLedgerDailySummary::whereIn('character_id', $allCharIds)
                ->whereBetween('date', [$shownBill['period_start'], $shownBill['period_end']])
                ->sum('total_tax');

            $billDiff = abs($accountStoredTax - $shownBill['amount_owed']);
            if ($billDiff > 1) {
                $mismatches[] = [
                    'type' => 'summary_vs_bill',
                    'severity' => $billDiff > 1000000 ? 'high' : 'medium',
                    'message' => sprintf(
                        'The daily summaries for %s to %s add up to %s ISK across %d %s, and the bill for that period is %s ISK, %s ISK apart. The exemption threshold or the minimum bill can account for it.',
                        $shownBill['period_start'],
                        $shownBill['period_end'],
                        number_format($accountStoredTax, 2),
                        count($allCharIds),
                        count($allCharIds) === 1 ? 'character' : 'characters',
                        number_format($shownBill['amount_owed'], 2),
                        number_format($billDiff, 2)
                    ),
                ];
            }
        }

        $missingSummaryDates = array_values(array_unique(array_column(array_filter($rebuilt['days'], fn (array $day) => !$day['stored']), 'date')));
        if (!empty($missingSummaryDates)) {
            $missingMonths = array_values(array_unique(array_map(fn (string $date) => substr($date, 0, 7), $missingSummaryDates)));
            $mismatches[] = [
                'type' => 'missing_summaries',
                'severity' => 'high',
                'message' => sprintf(
                    'The ledger has mining on %d %s with no daily summary: %s. %s %s them.',
                    count($missingSummaryDates),
                    count($missingSummaryDates) === 1 ? 'day' : 'days',
                    implode(', ', array_slice($missingSummaryDates, 0, 5)) . (count($missingSummaryDates) > 5 ? ' and ' . (count($missingSummaryDates) - 5) . ' more' : ''),
                    implode(' and ', array_map(fn (string $month) => "mining-manager:update-daily-summaries --month={$month}", $missingMonths)),
                    count($missingMonths) === 1 ? 'builds' : 'build'
                ),
            ];
        }

        // Check for zero-priced ores
        $zeroPricedCount = 0;
        foreach ($storedDays as $day) {
            foreach ($day['ores'] as $ore) {
                if (($ore['unit_price'] ?? 0) == 0 && ($ore['quantity'] ?? 0) > 0) {
                    $zeroPricedCount++;
                }
            }
        }
        if ($zeroPricedCount > 0) {
            $mismatches[] = [
                'type' => 'zero_prices',
                'severity' => 'medium',
                'message' => sprintf(
                    '%d ore entries in daily summaries have zero unit price — pricing provider may have failed for these items',
                    $zeroPricedCount
                ),
            ];
        }

        // Each character's share of these days, stored and built again: what
        // a bill adds up before the exemption threshold and the minimum.
        $byCharacter = [];
        foreach ($rebuilt['days'] as $day) {
            $id = $day['character_id'];
            $byCharacter[$id] ??= ['character_id' => $id, 'days' => 0, 'stored_value' => 0.0, 'stored_tax' => 0.0, 'rebuilt_value' => 0.0, 'rebuilt_tax' => 0.0];
            $byCharacter[$id]['days']++;
            $byCharacter[$id]['stored_value'] += (float) $day['stored_value'];
            $byCharacter[$id]['stored_tax'] += (float) $day['stored_tax'];
            $byCharacter[$id]['rebuilt_value'] += (float) $day['rebuilt_value'];
            $byCharacter[$id]['rebuilt_tax'] += (float) $day['rebuilt_tax'];
        }
        usort($byCharacter, fn (array $a, array $b) => $b['stored_tax'] <=> $a['stored_tax'] ?: $a['character_id'] <=> $b['character_id']);
        $byCharacter = array_map(fn (array $row) => array_map(fn ($value) => is_float($value) ? round($value, 2) : $value, $row), $byCharacter);

        $nameIds = array_merge($allCharIds, array_column($byCharacter, 'character_id'), array_column($taxBillData, 'character_id'));
        $traceNames = array_map(fn (array $info) => $names->nameOrId($info['character_id']), $names->many($nameIds));
        $traceNames[$characterId] = $characterName;

        if ($by === 'bill') {
            $query = ['bill' => (string) $bill->id];
        } elseif ($by === 'period') {
            $query = ['character_id' => (string) $characterId, 'period_start' => $from->toDateString(), 'period_end' => $to->toDateString()];
        } else {
            $query = ['character_id' => (string) $characterId, 'month' => $from->format('Y-m')];
        }

        $wholeMonth = $from->day === 1 && $to->isSameDay($from->copy()->endOfMonth());

        return [
            // How the trace was asked for, and the query that asks for it
            // again, for the download.
            'scope' => [
                'by' => $by,
                'bill_id' => $bill ? $bill->id : null,
                'query' => $query,
            ],

            // Section 1: Character & Account
            'character' => [
                'id' => $characterId,
                'name' => $characterName,
                'corporation_id' => $corporationId,
                'corporation_name' => $corporationName ?? 'Not known yet',
            ],
            'account' => $accountInfo,
            'names' => $traceNames,
            'tax_bills' => $taxBillData,
            'by_character' => $byCharacter,

            // Section 2: Stored Daily Summaries
            'period' => [
                'month' => $from->format('Y-m'),
                'start' => $from->format('Y-m-d'),
                'end' => $to->format('Y-m-d'),
                'label' => app(TaxPeriodHelper::class)->formatPeriod($from, $to, $wholeMonth ? 'monthly' : 'weekly'),
            ],
            'stored_summaries' => [
                'days' => $storedDays,
                'totals' => [
                    'total_quantity' => round($storedTotalQuantity, 2),
                    'total_value' => round($storedTotalValue, 2),
                    'total_tax' => round($storedTotalTax, 2),
                    'effective_rate' => $storedTotalValue > 0 ? round(($storedTotalTax / $storedTotalValue) * 100, 2) : 0,
                    'days_with_data' => count($storedDays),
                ],
                'warnings' => $storedWarnings,
            ],

            // Section 3: The same days built again now
            'rebuilt' => $rebuilt,

            // Section 4: Mismatches
            'mismatches' => $mismatches,
        ];
    }

    /**
     * A trace as the rows of its CSV file: what was traced and its bills,
     * then each character's share, the days, the ores, and the issues found.
     * Amounts are plain numbers so a spreadsheet can add them up.
     *
     * @return \Generator<int, array>
     */
    private function taxTraceRows(array $trace): \Generator
    {
        // A cell a spreadsheet would read as a formula is kept as text.
        $row = fn (array $cells) => array_map(
            fn ($cell) => is_string($cell) && $cell !== '' && !is_numeric($cell) && strpos('=+-@', $cell[0]) !== false ? "'" . $cell : $cell,
            $cells
        );
        $name = fn ($id) => $trace['names'][$id] ?? 'Character ' . $id;
        $yes = fn ($value) => $value ? 'yes' : 'no';
        $by = ['bill' => 'Bill', 'period' => 'Tax period', 'month' => 'Calendar month'][$trace['scope']['by']];
        $account = $trace['account'];

        yield $row(['Mining Manager tax trace']);
        yield $row(['Traced at (UTC)', Carbon::now('UTC')->format('Y-m-d H:i')]);
        yield $row(['Traced by', $by]);
        yield $row(['Period', $trace['period']['label'], $trace['period']['start'], $trace['period']['end']]);
        yield $row(['Character', $trace['character']['name'], $trace['character']['id']]);
        yield $row(['Corporation', $trace['character']['corporation_name']]);
        if (!empty($account['main_character_id'])) {
            yield $row(['Main character', $name($account['main_character_id']), $account['main_character_id']]);
        }
        yield $row(['Characters on the account', count($account['all_character_ids'] ?? [])]);
        yield [];

        yield $row(['Bills']);
        yield $row(['Bill', 'Payment code', 'Billed to', 'Billed to ID', 'Period', 'Period type', 'From', 'To', 'Billed by', 'Amount owed', 'Amount paid', 'Let off', 'Status', 'Deleted', 'Due', 'Paid at', 'Calculated at', 'Triggered by', 'Let off at', 'Let off by', 'Reason let off', 'Notes']);
        foreach ($trace['tax_bills'] as $bill) {
            yield $row([
                $bill['id'], $bill['tax_code'], $name($bill['character_id']), $bill['character_id'], $bill['period_label'], $bill['period_type'],
                $bill['period_start'], $bill['period_end'], $bill['billed_by'], $bill['amount_owed'], $bill['amount_paid'], $bill['written_off'], $bill['status'],
                $yes($bill['deleted']), $bill['due_date'], $bill['paid_at'], $bill['calculated_at'], $bill['triggered_by'],
                $bill['written_off_at'], $bill['written_off_by'], $bill['written_off_reason'], trim((string) $bill['notes']),
            ]);
        }
        if (!$trace['tax_bills']) {
            yield $row(['No bill covers these days.']);
        }
        yield [];

        yield $row(['By character, before the exemption threshold and the minimum']);
        yield $row(['Character ID', 'Character', 'Days', 'Stored value', 'Stored tax', 'Rebuilt value', 'Rebuilt tax']);
        $totals = ['days' => 0, 'stored_value' => 0.0, 'stored_tax' => 0.0, 'rebuilt_value' => 0.0, 'rebuilt_tax' => 0.0];
        foreach ($trace['by_character'] as $share) {
            yield $row([$share['character_id'], $name($share['character_id']), $share['days'], $share['stored_value'], $share['stored_tax'], $share['rebuilt_value'], $share['rebuilt_tax']]);
            foreach ($totals as $key => $total) {
                $totals[$key] = $total + $share[$key];
            }
        }
        yield $row(['', 'Total', $totals['days'], round($totals['stored_value'], 2), round($totals['stored_tax'], 2), round($totals['rebuilt_value'], 2), round($totals['rebuilt_tax'], 2)]);
        yield [];

        $finalized = [];
        foreach ($trace['stored_summaries']['days'] as $day) {
            $finalized[$day['character_id'] . '|' . $day['date']] = $day['is_finalized'];
        }

        yield $row(['Days']);
        yield $row(['Date', 'Character ID', 'Character', 'Taxed by', 'Stored', 'Finalized', 'Stored value', 'Stored tax', 'Rebuilt value', 'Rebuilt tax', 'Difference']);
        foreach ($trace['rebuilt']['days'] as $day) {
            yield $row([
                $day['date'], $day['character_id'], $name($day['character_id']), $day['taxed_by'], $yes($day['stored']),
                $day['stored'] ? $yes($finalized[$day['character_id'] . '|' . $day['date']] ?? false) : '',
                $day['stored_value'], $day['stored_tax'], $day['rebuilt_value'], $day['rebuilt_tax'], $day['difference'],
            ]);
        }
        yield [];

        $oreHeader = ['Date', 'Character ID', 'Character', 'Type ID', 'Ore', 'Category', 'Moon rarity', 'Mined at', 'Quantity', 'Unit price', 'Value', 'Tax rate %', 'Event modifier %', 'Effective rate %', 'Tax', 'Taxable'];
        $oreRow = fn (array $day, array $ore) => [
            $day['date'], $day['character_id'], $name($day['character_id']), $ore['type_id'] ?? null, $ore['ore_name'] ?? null,
            $ore['category'] ?? null, $ore['moon_rarity'] ?? null, $ore['source'] ?? null, $ore['quantity'] ?? null, $ore['unit_price'] ?? null,
            $ore['total_value'] ?? null, $ore['tax_rate'] ?? null, $ore['event_modifier'] ?? null, $ore['effective_rate'] ?? null,
            $ore['estimated_tax'] ?? null, $yes($ore['is_taxable'] ?? false),
        ];

        yield $row(['Ores, as stored']);
        yield $row(array_merge($oreHeader, ['Warnings']));
        foreach ($trace['stored_summaries']['days'] as $day) {
            foreach ($day['ores'] as $ore) {
                yield $row(array_merge($oreRow($day, $ore), [implode(' ', $ore['warnings'] ?? [])]));
            }
        }

        $changed = array_filter($trace['rebuilt']['days'], fn (array $day) => abs($day['difference']) > 1);
        if ($changed) {
            yield [];
            yield $row(['Ores, built again now, on the days that differ']);
            yield $row($oreHeader);
            foreach ($changed as $day) {
                foreach ($day['ores'] as $ore) {
                    yield $row($oreRow($day, $ore));
                }
            }
        }
        yield [];

        yield $row(['Issues']);
        yield $row(['Severity', 'Message']);
        foreach ($trace['mismatches'] as $issue) {
            yield $row([$issue['severity'], $issue['message']]);
        }
        if (!$trace['mismatches']) {
            yield $row(['none', 'Nothing found that does not add up.']);
        }
    }

    /**
     * Moon extraction diagnostic - test fracture detection, status transitions, values
     */
    public function moonDiagnostic(Request $request)
    {
        try {
            $extractionId = (int) $request->input('extraction_id');
            $structureId = (int) $request->input('structure_id');

            if (!$extractionId && !$structureId) {
                return response()->json(['success' => false, 'error' => 'extraction_id or structure_id is required'], 400);
            }

            $extractionService = app(\MiningManager\Services\Moon\MoonExtractionService::class);
            $valueService = app(\MiningManager\Services\Moon\MoonValueCalculationService::class);

            // Find extraction(s)
            if ($extractionId) {
                $extractions = \MiningManager\Models\MoonExtraction::where('id', $extractionId)->get();
            } else {
                $extractions = \MiningManager\Models\MoonExtraction::where('structure_id', $structureId)
                    ->orderBy('extraction_start_time', 'desc')
                    ->limit(5)
                    ->get();
            }

            if ($extractions->isEmpty()) {
                return response()->json(['success' => false, 'error' => 'No extractions found'], 404);
            }

            $results = [];
            foreach ($extractions as $extraction) {
                // Status analysis
                $dbStatus = $extraction->status;
                $effectiveStatus = $extraction->getEffectiveStatus();
                $statusMismatch = $dbStatus !== $effectiveStatus;

                // Timeline
                $fractureTime = $extraction->getFractureTime();
                $unstableStart = $extraction->getUnstableStartTime();
                $expiryTime = $extraction->getExpiryTime();

                // Fracture detection test
                $fractureDetected = false;
                if (!$extraction->fractured_at && $extraction->chunk_arrival_time && $extraction->chunk_arrival_time->isPast()) {
                    $fractureDetected = $extractionService->detectFractureForExtraction($extraction);
                    if ($fractureDetected) {
                        $extraction->refresh();
                        $fractureTime = $extraction->getFractureTime();
                    }
                }

                // Jackpot check
                $jackpotOresFound = [];
                if ($extraction->chunk_arrival_time && $extraction->chunk_arrival_time->isPast()) {
                    $jackpotTypeIds = \MiningManager\Services\TypeIdRegistry::getAllJackpotOres();
                    $structureInfo = DB::table('universe_structures')
                        ->where('structure_id', $extraction->structure_id)
                        ->first();

                    if ($structureInfo) {
                        $jackpotMining = DB::table('mining_ledger')
                            ->where('solar_system_id', $structureInfo->solar_system_id)
                            ->whereIn('type_id', $jackpotTypeIds)
                            ->where('date', '>=', $extraction->chunk_arrival_time->toDateString())
                            ->where('date', '<=', ($expiryTime ?? now())->toDateString())
                            ->select('type_id', DB::raw('SUM(quantity) as total_qty'))
                            ->groupBy('type_id')
                            ->get();

                        foreach ($jackpotMining as $jm) {
                            $typeName = DB::table('invTypes')->where('typeID', $jm->type_id)->value('typeName') ?? "Type {$jm->type_id}";
                            $jackpotOresFound[] = ['type_id' => $jm->type_id, 'name' => $typeName, 'quantity' => $jm->total_qty];
                        }
                    }
                }

                // Value calculation
                $estimatedValue = null;
                if ($extraction->ore_composition) {
                    try {
                        $estimatedValue = $valueService->calculateExtractionValue($extraction);
                    } catch (\Exception $e) {
                        $estimatedValue = 'Error: ' . $e->getMessage();
                    }
                }

                $results[] = [
                    'extraction_id' => $extraction->id,
                    'structure_id' => $extraction->structure_id,
                    'structure_name' => $extraction->structure_name ?? 'Unknown',
                    'moon_name' => $extraction->moon_name ?? 'Unknown',
                    'status' => [
                        'database' => $dbStatus,
                        'effective' => $effectiveStatus,
                        'mismatch' => $statusMismatch,
                    ],
                    'timeline' => [
                        'extraction_start' => $extraction->extraction_start_time?->toIso8601String(),
                        'chunk_arrival' => $extraction->chunk_arrival_time?->toIso8601String(),
                        'fractured_at' => $extraction->fractured_at?->toIso8601String(),
                        'fractured_by' => $extraction->fractured_by,
                        'auto_fractured' => $extraction->auto_fractured,
                        'fracture_time_calculated' => $fractureTime?->toIso8601String(),
                        'unstable_start' => $unstableStart?->toIso8601String(),
                        'expiry_time' => $expiryTime?->toIso8601String(),
                    ],
                    'fracture_detection' => [
                        'had_fracture_data' => $extraction->fractured_at !== null,
                        'detected_now' => $fractureDetected,
                    ],
                    'jackpot' => [
                        'is_jackpot' => $extraction->is_jackpot,
                        'jackpot_detected_at' => $extraction->jackpot_detected_at?->toIso8601String(),
                        'jackpot_ores_in_ledger' => $jackpotOresFound,
                    ],
                    'composition' => [
                        'has_data' => !empty($extraction->ore_composition),
                        'has_notification_data' => (bool) $extraction->has_notification_data,
                        'ore_count' => is_array($extraction->ore_composition) ? count($extraction->ore_composition) : 0,
                        'estimated_value' => $estimatedValue,
                    ],
                ];
            }

            return response()->json([
                'success' => true,
                'extraction_count' => count($results),
                'extractions' => $results,
            ]);

        } catch (\Exception $e) {
            Log::error('Moon diagnostic failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Tax pipeline diagnostic - test summaries, calculation, codes, payment matching
     */
    public function taxPipelineDiagnostic(Request $request)
    {
        try {
            $month = (string) $request->input('month', \Carbon\Carbon::now()->subMonthNoOverflow()->format('Y-m'));
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                return response()->json(['success' => false, 'error' => 'The month is YYYY-MM.'], 400);
            }
            $characterId = (int) $request->input('character_id');

            // From the 1st: a year and month alone take today's day, and on
            // the 31st that runs a 30 day month into the next.
            $monthStart = \Carbon\Carbon::parse($month . '-01')->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $taxService = app(\MiningManager\Services\Tax\TaxCalculationService::class);
            $walletService = app(\MiningManager\Services\Tax\WalletTransferService::class);

            $pipeline = [];

            // Step 1: Daily summaries
            $summaryCount = \MiningManager\Models\MiningLedgerDailySummary::whereBetween('date', [$monthStart, $monthEnd])->count();
            $finalizedCount = \MiningManager\Models\MiningLedgerDailySummary::whereBetween('date', [$monthStart, $monthEnd])->where('is_finalized', true)->count();
            $uniqueChars = \MiningManager\Models\MiningLedgerDailySummary::whereBetween('date', [$monthStart, $monthEnd])->distinct('character_id')->count('character_id');

            $pipeline['daily_summaries'] = [
                'status' => $summaryCount > 0 ? 'pass' : 'warning',
                'total' => $summaryCount,
                'finalized' => $finalizedCount,
                'unique_characters' => $uniqueChars,
                'all_finalized' => $summaryCount > 0 && $summaryCount === $finalizedCount,
            ];

            // Step 2: Tax records
            $taxRecords = \MiningManager\Models\MiningTax::where('month', $monthStart->format('Y-m-01'))
                ->orWhere(function ($q) use ($monthStart, $monthEnd) {
                    $q->where('period_start', '>=', $monthStart)->where('period_start', '<=', $monthEnd);
                })
                ->get();

            $byStatus = $taxRecords->groupBy('status')->map->count();
            $totalOwed = $taxRecords->sum('amount_owed');
            $totalPaid = $taxRecords->sum('amount_paid');
            // What was waived, whole or in part, or exempted is not being
            // collected, so it is no shortfall in the rate.
            $totalWaived = $taxRecords->sum(fn ($tax) => $tax->getWrittenOffAmount());
            $toCollect = $totalOwed - $totalWaived;

            $pipeline['tax_records'] = [
                'status' => $taxRecords->isNotEmpty() ? 'pass' : 'warning',
                'total' => $taxRecords->count(),
                'by_status' => $byStatus->toArray(),
                'total_owed' => round($totalOwed, 2),
                'total_paid' => round($totalPaid, 2),
                'total_waived' => round($totalWaived, 2),
                'collection_rate' => $toCollect > 0 ? round(($totalPaid / $toCollect) * 100, 1) : 0,
            ];

            // Step 3: Tax codes
            $taxIds = $taxRecords->pluck('id')->toArray();
            $codes = \MiningManager\Models\TaxCode::whereIn('mining_tax_id', $taxIds)->get();
            $codesByStatus = $codes->groupBy('status')->map->count();

            $pipeline['tax_codes'] = [
                'status' => $codes->isNotEmpty() || $taxRecords->isEmpty() ? 'pass' : 'warning',
                'total' => $codes->count(),
                'by_status' => $codesByStatus->toArray(),
                'taxes_without_codes' => $taxRecords->count() - $codes->pluck('mining_tax_id')->unique()->count(),
            ];

            // Step 4: Pending payments
            try {
                $pending = $walletService->getPendingPayments(30);
                $pipeline['pending_payments'] = [
                    'status' => 'pass',
                    'count' => $pending->count(),
                ];
            } catch (\Exception $e) {
                $pipeline['pending_payments'] = ['status' => 'error', 'error' => $e->getMessage()];
            }

            // Step 4b: Payment reconciliation
            $pipeline['payment_reconciliation'] = $this->reconcilePayments();

            // Step 5: Overdue check
            $overdueCount = $taxRecords->filter(fn($t) => $t->isOverdue())->count();
            $pipeline['overdue'] = [
                'status' => $overdueCount === 0 ? 'pass' : 'warning',
                'count' => $overdueCount,
                'overdue_records' => $taxRecords->filter(fn($t) => $t->isOverdue())->map(fn($t) => [
                    'id' => $t->id, 'character_id' => $t->character_id, 'amount_owed' => $t->amount_owed,
                    // Paid and part waived come off what is late.
                    'left' => $t->getRemainingBalance(), 'due_date' => $t->due_date?->toDateString(),
                ])->values()->take(10)->toArray(),
            ];

            // Step 6: Exemption/minimum check
            $exemptions = $this->settingsService->getExemptions();
            $paymentSettings = $this->settingsService->getPaymentSettings();
            $minimumBehavior = $this->settingsService->getSetting('payment.minimum_tax_behavior', 'exempt');

            $pipeline['thresholds'] = [
                'exemption_enabled' => $exemptions['enabled'] ?? false,
                'exemption_threshold' => $exemptions['threshold'] ?? 0,
                'minimum_tax_amount' => $paymentSettings['minimum_tax_amount'] ?? 1000000,
                'minimum_behavior' => $minimumBehavior,
            ];

            // Optional: Character-specific calculation
            $characterCalc = null;
            if ($characterId) {
                try {
                    $figures = $taxService->accountTaxBeforeThresholds((int) $characterId, $monthStart, $monthEnd);

                    // A bill adds up the main and its alts before either
                    // threshold is applied, so both are checked against that
                    // total rather than the one character asked about.
                    $characterCalc = [
                        'character_id' => $characterId,
                        'calculated_tax' => $figures['character_tax'],
                        'account_tax' => $figures['account_tax'],
                        'account_characters' => $figures['account_characters'],
                        'above_exemption' => $figures['account_tax'] >= ($exemptions['threshold'] ?? 0),
                        'above_minimum' => $figures['account_tax'] >= ($paymentSettings['minimum_tax_amount'] ?? 1000000),
                    ];
                } catch (\Exception $e) {
                    $characterCalc = ['error' => $e->getMessage()];
                }
            }

            return response()->json([
                'success' => true,
                'period' => ['month' => $month, 'start' => $monthStart->toDateString(), 'end' => $monthEnd->toDateString()],
                'pipeline' => $pipeline,
                'character_calculation' => $characterCalc,
            ]);

        } catch (\Exception $e) {
            Log::error('Tax pipeline diagnostic failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Check that credited payments still add up, from the cutover forward.
     *
     * Every payment applied since the allocation ledger shipped writes a row
     * per invoice it touched, so an invoice's amount_paid should equal the sum
     * of its allocations. A mismatch means something credited an invoice
     * without going through the allocator, which is the failure mode this
     * whole mechanism exists to prevent.
     *
     * Deliberately scoped to invoices settled after the cutover. Older records
     * were credited by a pipeline that kept no such breakdown, so they cannot
     * be reconciled and are not something to raise alarms about now.
     */
    /**
     * Whether a zero effective rate on one ore is worth remarking on.
     *
     * Only when the category is switched on in the tax selector and carries a
     * rate above zero. Everything else is configuration, not a fault. Moon ore
     * is left out entirely while "only corporation moon ore" is set, because a
     * zero there means the ore came off somebody else's moon, which is the
     * setting working.
     */
    private function taxedCategoryCameOutAtZero(array $ore, array $taxSelector): bool
    {
        if (($ore['effective_rate'] ?? 0) != 0 || ($ore['tax_rate'] ?? 0) <= 0) {
            return false;
        }

        $category = (string) ($ore['category'] ?? '');

        if (str_starts_with($category, 'moon')) {
            if (!empty($taxSelector['only_corp_moon_ore']) || !empty($taxSelector['no_moon_ore'])) {
                return false;
            }

            return !empty($taxSelector['all_moon_ore']);
        }

        return match ($category) {
            'ore' => !empty($taxSelector['ore']),
            'ice' => !empty($taxSelector['ice']),
            'gas' => !empty($taxSelector['gas']),
            'abyssal', 'abyssal_ore' => !empty($taxSelector['abyssal_ore']),
            'triglavian', 'triglavian_ore' => !empty($taxSelector['triglavian_ore']),
            default => false,
        };
    }

    private function reconcilePayments(): array
    {
        try {
            $allocator = app(\MiningManager\Services\Tax\PaymentAllocationService::class);
            $epoch = $allocator->getDedupEpoch();

            if (!$epoch) {
                return [
                    'status' => 'warning',
                    'message' => 'No verification cutover is recorded, so nothing can be reconciled.',
                ];
            }

            // Invoices raised after the cutover only. One raised before it can
            // carry a payment the old pipeline credited without a breakdown, and
            // paying off the rest afterwards would leave that part looking
            // unexplained for ever.
            $taxes = \MiningManager\Models\MiningTax::where('created_at', '>=', $epoch)
                ->whereIn('status', ['paid', 'partial'])
                ->get(['id', 'character_id', 'amount_owed', 'amount_paid', 'status']);

            if ($taxes->isEmpty()) {
                return [
                    'status' => 'pass',
                    'cutover' => $epoch->toDateTimeString(),
                    'checked' => 0,
                    'message' => 'No invoice raised since the cutover has been paid yet.',
                ];
            }

            $allocated = \MiningManager\Models\PaymentAllocation::whereIn('mining_tax_id', $taxes->pluck('id'))
                ->selectRaw('mining_tax_id, SUM(amount) as total')
                ->groupBy('mining_tax_id')
                ->pluck('total', 'mining_tax_id');

            $discrepancies = [];

            foreach ($taxes as $tax) {
                $expected = round((float) ($allocated[$tax->id] ?? 0), 2);
                $actual = round((float) $tax->amount_paid, 2);

                // A tolerance of 1 ISK matches the settled threshold used when
                // applying payments, so decimal dust does not read as a fault.
                if (abs($expected - $actual) < 1.0) {
                    continue;
                }

                $discrepancies[] = [
                    'tax_id' => (int) $tax->id,
                    'character_id' => (int) $tax->character_id,
                    'amount_paid' => $actual,
                    'sum_of_allocations' => $expected,
                    'difference' => round($actual - $expected, 2),
                ];
            }

            $orphanClaims = \MiningManager\Models\ProcessedTransaction::where('matched_at', '>=', $epoch)
                ->whereNotIn('transaction_id', function ($query) {
                    $query->select('transaction_id')
                        ->from('mining_manager_payment_allocations')
                        ->whereNotNull('transaction_id');
                })
                ->count();

            return [
                'status' => empty($discrepancies) && $orphanClaims === 0 ? 'pass' : 'warning',
                'cutover' => $epoch->toDateTimeString(),
                'checked' => $taxes->count(),
                'discrepancies' => array_slice($discrepancies, 0, 20),
                'discrepancy_count' => count($discrepancies),
                'claims_without_allocations' => $orphanClaims,
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'error' => $e->getMessage()];
        }
    }

    /**
     * Theft detection diagnostic: the rules in force, who the next run would
     * take off the list, and why one character would or would not be
     * flagged. Records nothing; only the daily run opens and closes incidents.
     */
    public function theftDiagnostic(Request $request)
    {
        try {
            $characterId = (int) $request->input('character_id');
            $theftService = app(\MiningManager\Services\Theft\TheftDetectionService::class);
            $rules = $theftService->rules();

            // Overall statistics
            $stats = $theftService->getStatistics();

            // Unresolved incidents summary
            $unresolved = $theftService->getUnresolvedIncidents();

            // Players the next run takes off the list
            $paidCharacters = [];
            try {
                $paidCharacters = $theftService->paidUpIncidents()->map(fn($i) => [
                    'character_id' => $i->character_id, 'character_name' => $i->getCharacterName(), 'status' => $i->status,
                ])->take(10)->values()->toArray();
            } catch (\Exception $e) {
                $paidCharacters = ['error' => $e->getMessage()];
            }

            return response()->json([
                'success' => true,
                'rules' => [
                    'moon_owner_set' => (bool) $rules['moon_owner'],
                    'home_corporations' => count($rules['home']),
                    'overdue_days' => $rules['overdue_days'],
                    'guests_allowed' => $rules['guests_allowed'],
                    'guests_off_since' => $rules['guests_off_since']?->toDateString(),
                ],
                'statistics' => $stats,
                'unresolved_count' => $unresolved->count(),
                'unresolved_by_severity' => $unresolved->groupBy('severity')->map->count()->toArray(),
                'paid_characters' => $paidCharacters,
                'character_analysis' => $characterId ? $theftService->explainCharacter($characterId, $rules) : null,
            ]);

        } catch (\Exception $e) {
            Log::error('Theft diagnostic failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Event lifecycle diagnostic - test tracking, progress, leaderboards
     */
    public function eventDiagnostic(Request $request)
    {
        try {
            $eventId = (int) $request->input('event_id');
            $eventService = app(\MiningManager\Services\Events\EventManagementService::class);
            $trackingService = app(\MiningManager\Services\Events\EventTrackingService::class);

            if ($eventId) {
                // Specific event analysis
                $event = \MiningManager\Models\MiningEvent::with('participants.character')->findOrFail($eventId);

                $progress = [];
                $leaderboard = [];
                $inactive = [];
                $stats = [];

                try { $progress = $trackingService->getEventProgress($eventId); } catch (\Exception $e) { $progress = ['error' => $e->getMessage()]; }
                try { $stats = $eventService->getEventStatistics($eventId); } catch (\Exception $e) { $stats = ['error' => $e->getMessage()]; }
                try { $leaderboard = $trackingService->getDetailedLeaderboard($eventId); } catch (\Exception $e) { $leaderboard = ['error' => $e->getMessage()]; }
                try {
                    $inactiveParticipants = $trackingService->detectInactiveParticipants($eventId, 2);
                    $inactive = $inactiveParticipants->map(fn($p) => [
                        'character_id' => $p->character_id, 'character_name' => $p->character->name ?? 'Unknown',
                        'quantity_mined' => $p->quantity_mined, 'last_updated' => $p->last_updated?->toIso8601String(),
                    ])->toArray();
                } catch (\Exception $e) { $inactive = ['error' => $e->getMessage()]; }

                return response()->json([
                    'success' => true,
                    'mode' => 'single_event',
                    'checks' => $this->eventSchemaChecks(),
                    'event' => [
                        'id' => $event->id, 'name' => $event->name, 'type' => $event->type, 'status' => $event->status,
                        'start_time' => $event->start_time?->toIso8601String(), 'end_time' => $event->end_time?->toIso8601String(),
                        'participant_count' => $event->participant_count, 'total_mined' => $event->total_mined,
                        'tax_modifier' => $event->tax_modifier, 'is_active' => $event->isActive(), 'is_future' => $event->isFuture(),
                        'duration' => $event->getDuration(),
                    ],
                    'progress' => $progress,
                    'statistics' => $stats,
                    'leaderboard' => is_array($leaderboard) ? array_slice($leaderboard, 0, 10) : $leaderboard,
                    'inactive_participants' => $inactive,
                ]);
            } else {
                // Overview
                $active = $eventService->getActiveEvents();
                $upcoming = $eventService->getUpcomingEvents(7);

                $recentCompleted = \MiningManager\Models\MiningEvent::where('status', 'completed')
                    ->orderBy('end_time', 'desc')
                    ->limit(5)
                    ->get();

                return response()->json([
                    'success' => true,
                    'mode' => 'overview',
                    'checks' => $this->eventSchemaChecks(),
                    'active_events' => $active->map(fn($e) => [
                        'id' => $e->id, 'name' => $e->name, 'status' => $e->status,
                        'participant_count' => $e->participant_count, 'total_mined' => $e->total_mined,
                    ])->toArray(),
                    'upcoming_events' => $upcoming->map(fn($e) => [
                        'id' => $e->id, 'name' => $e->name, 'start_time' => $e->start_time?->toIso8601String(),
                    ])->toArray(),
                    'recent_completed' => $recentCompleted->map(fn($e) => [
                        'id' => $e->id, 'name' => $e->name, 'participant_count' => $e->participant_count,
                        'total_mined' => $e->total_mined, 'end_time' => $e->end_time?->toIso8601String(),
                    ])->toArray(),
                    'total_active' => $active->count(),
                    'total_upcoming' => $upcoming->count(),
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Event diagnostic failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Whether the database has what events need for refineries, sign-ups and
     * narrowed ore.
     */
    private function eventSchemaChecks(): array
    {
        $missing = array_values(array_filter([
            \Schema::hasColumn('mining_events', 'participation') ? null : 'mining_events.participation',
            \Schema::hasColumn('mining_events', 'members_only') ? null : 'mining_events.members_only',
            \Schema::hasColumn('mining_events', 'ore_categories') ? null : 'mining_events.ore_categories',
            \Schema::hasColumn('mining_events', 'results_sent_at') ? null : 'mining_events.results_sent_at',
            \Schema::hasColumn('event_mining_records', 'qualifies') ? null : 'event_mining_records.qualifies',
            \Schema::hasTable('mining_manager_event_moons') ? null : 'mining_manager_event_moons',
            \Schema::hasTable('mining_manager_event_signups') ? null : 'mining_manager_event_signups',
        ]));

        $missingGovernance = array_values(array_filter([
            \Schema::hasColumn('mining_events', 'applies_at') ? null : 'mining_events.applies_at',
            \Schema::hasColumn('mining_events', 'locked_at') ? null : 'mining_events.locked_at',
            \Schema::hasColumn('webhook_configurations', 'notify_event_review') ? null : 'webhook_configurations.notify_event_review',
            \Schema::hasTable('mining_manager_event_history') ? null : 'mining_manager_event_history',
        ]));

        return [[
            'label' => 'Migration 000041: event rules, refineries and sign-ups',
            'status' => $missing ? 'fail' : 'ok',
            'message' => $missing
                ? 'Missing: ' . implode(', ', $missing) . '. Run migrations. Until then events count as they used to: no narrowing to refineries or ore, and signing up changes nobody\'s rate.'
                : 'Present: events can be narrowed to refineries and ore, and can count only the people who signed up.',
        ], [
            'label' => 'Migration 000042: event history, held past events, approvals',
            'status' => $missingGovernance ? 'fail' : 'ok',
            'message' => $missingGovernance
                ? 'Missing: ' . implode(', ', $missingGovernance) . '. Run migrations. Until then nothing done to an event is recorded, events for days that have passed cannot be set up, and moon managers cannot set up events.'
                : 'Present: every event keeps its history, past events are held before they apply, events lock once final, and moon managers\' events can wait for approval.',
        ]];
    }

    /**
     * Analytics & reports diagnostic - test metrics, analytics, report generation
     */
    public function analyticsDiagnostic(Request $request)
    {
        try {
            $startDate = \Carbon\Carbon::parse($request->input('start_date', now()->subDays(30)->toDateString()));
            $endDate = \Carbon\Carbon::parse($request->input('end_date', now()->toDateString()));

            $metricsService = app(\MiningManager\Services\Analytics\DashboardMetricsService::class);
            $analyticsService = app(\MiningManager\Services\Analytics\MiningAnalyticsService::class);

            $results = [];

            // Dashboard metrics
            try {
                $results['dashboard_metrics'] = $metricsService->getSummaryMetrics();
            } catch (\Exception $e) {
                $results['dashboard_metrics'] = ['error' => $e->getMessage()];
            }

            // Tax metrics
            try {
                $results['tax_metrics'] = $metricsService->getTaxMetrics();
            } catch (\Exception $e) {
                $results['tax_metrics'] = ['error' => $e->getMessage()];
            }

            // Mining analytics
            try {
                $results['mining_summary'] = [
                    'total_volume' => $analyticsService->getTotalVolume($startDate, $endDate),
                    'total_value' => round($analyticsService->getTotalValue($startDate, $endDate), 2),
                    'unique_miners' => $analyticsService->getUniquePlayerCount($startDate, $endDate),
                ];
            } catch (\Exception $e) {
                $results['mining_summary'] = ['error' => $e->getMessage()];
            }

            // Top miners
            try {
                $topMiners = $analyticsService->getTopMiners($startDate, $endDate, 5);
                $results['top_miners'] = $topMiners->map(fn($m) => [
                    'character_id' => $m->character_id,
                    'character_name' => $m->character_name ?? DB::table('character_infos')->where('character_id', $m->character_id)->value('name') ?? "Unknown",
                    'total_quantity' => $m->total_quantity ?? $m->quantity ?? 0,
                    'total_value' => round($m->total_value ?? $m->value ?? 0, 2),
                ])->toArray();
            } catch (\Exception $e) {
                $results['top_miners'] = ['error' => $e->getMessage()];
            }

            // Ore breakdown
            try {
                $oreBreakdown = $analyticsService->getOreBreakdown($startDate, $endDate);
                $results['ore_breakdown'] = $oreBreakdown->take(10)->map(fn($o) => [
                    'type_id' => $o->type_id ?? null,
                    'ore_name' => $o->ore_name ?? $o->type_name ?? 'Unknown',
                    'total_quantity' => $o->total_quantity ?? 0,
                    'total_value' => round($o->total_value ?? 0, 2),
                ])->toArray();
            } catch (\Exception $e) {
                $results['ore_breakdown'] = ['error' => $e->getMessage()];
            }

            // Scheduled reports
            $scheduledReports = \MiningManager\Models\ReportSchedule::orderBy('next_run')->limit(5)->get();
            $results['scheduled_reports'] = $scheduledReports->map(fn($r) => [
                'id' => $r->id, 'report_type' => $r->report_type, 'frequency' => $r->frequency,
                'is_active' => $r->is_active, 'last_run' => $r->last_run?->toIso8601String(), 'next_run' => $r->next_run?->toIso8601String(),
            ])->toArray();

            // Monthly statistics
            $monthlyStats = \MiningManager\Models\MonthlyStatistic::orderBy('year', 'desc')->orderBy('month', 'desc')
                ->limit(3)
                ->get();
            $results['monthly_statistics'] = $monthlyStats->map(fn($s) => [
                'year' => $s->year, 'month' => $s->month, 'is_closed' => $s->is_closed,
                'total_value' => round($s->total_value ?? 0, 2), 'tax_owed' => round($s->tax_owed ?? 0, 2),
                'mining_days' => $s->mining_days,
            ])->toArray();

            return response()->json([
                'success' => true,
                'period' => ['start' => $startDate->toDateString(), 'end' => $endDate->toDateString()],
                'results' => $results,
            ]);

        } catch (\Exception $e) {
            Log::error('Analytics diagnostic failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Resolve account info: main character, all alts under the same SeAT user account.
     *
     * @param int $characterId
     * @return array
     */
    private function resolveAccountInfo(int $characterId): array
    {
        // Find user_id from refresh_tokens
        $userId = DB::table('refresh_tokens')
            ->where('character_id', $characterId)
            ->value('user_id');

        if (!$userId) {
            return [
                'main_character_id' => null,
                'main_character_name' => null,
                'all_character_ids' => [$characterId],
                'all_characters' => [],
                'is_registered' => false,
            ];
        }

        // Get main character from users table
        $mainCharacterId = DB::table('users')
            ->where('id', $userId)
            ->value('main_character_id');

        $mainCharacterName = $mainCharacterId
            ? DB::table('character_infos')->where('character_id', $mainCharacterId)->value('name')
            : null;

        // Get all characters under this user account
        $allCharacterIds = DB::table('refresh_tokens')
            ->where('user_id', $userId)
            ->pluck('character_id')
            ->toArray();

        $allCharacters = DB::table('character_infos')
            ->whereIn('character_id', $allCharacterIds)
            ->get(['character_id', 'name'])
            ->map(fn($c) => [
                'character_id' => $c->character_id,
                'name' => $c->name,
                'is_main' => $c->character_id == $mainCharacterId,
            ])
            ->toArray();

        return [
            'main_character_id' => $mainCharacterId,
            'main_character_name' => $mainCharacterName,
            'all_character_ids' => $allCharacterIds,
            'all_characters' => $allCharacters,
            'is_registered' => true,
        ];
    }

    /**
     * Data Integrity Scan
     * Scans for data quality problems across mining data
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function dataIntegrity()
    {
        try {
            $issues = [];
            $startTime = microtime(true);

            // 1. Mining entries with unknown type_ids
            $allKnownTypeIds = array_merge(
                TypeIdRegistry::getAllRegularOres(),
                TypeIdRegistry::getAllMoonOres(),
                TypeIdRegistry::getAllIce(),
                TypeIdRegistry::getAllGas(),
                TypeIdRegistry::MINERALS,
                TypeIdRegistry::getAllMoonMaterials(),
                TypeIdRegistry::ICE_PRODUCTS
            );

            $unknownTypeEntries = DB::table('mining_ledger')
                ->whereNotIn('type_id', $allKnownTypeIds)
                ->select('type_id', DB::raw('COUNT(*) as count'))
                ->groupBy('type_id')
                ->limit(20)
                ->get();

            if ($unknownTypeEntries->isNotEmpty()) {
                $typeNames = DB::table('invTypes')
                    ->whereIn('typeID', $unknownTypeEntries->pluck('type_id'))
                    ->pluck('typeName', 'typeID');

                $issues[] = [
                    'category' => 'Unknown Type IDs',
                    'severity' => 'warning',
                    'count' => $unknownTypeEntries->sum('count'),
                    'message' => 'Mining entries with type IDs not in TypeIdRegistry',
                    'details' => $unknownTypeEntries->map(function ($row) use ($typeNames) {
                        return [
                            'type_id' => $row->type_id,
                            'type_name' => $typeNames[$row->type_id] ?? 'Unknown',
                            'entry_count' => $row->count,
                        ];
                    }),
                ];
            }

            // 2. Mining entries with zero quantities
            $zeroQuantity = DB::table('mining_ledger')
                ->where('quantity', '<=', 0)
                ->count();

            if ($zeroQuantity > 0) {
                $issues[] = [
                    'category' => 'Zero Quantities',
                    'severity' => 'error',
                    'count' => $zeroQuantity,
                    'message' => 'Mining entries with zero or negative quantity',
                ];
            }

            // 3. Mining entries with missing character records
            $orphanedEntries = DB::table('mining_ledger')
                ->whereNotIn('character_id', function ($query) {
                    $query->select('character_id')->from('character_infos');
                })
                ->count();

            if ($orphanedEntries > 0) {
                $issues[] = [
                    'category' => 'Orphaned Entries',
                    'severity' => 'warning',
                    'count' => $orphanedEntries,
                    'message' => 'Mining entries for characters not in character_infos',
                ];
            }

            // 4. Mined ore that ends up valued short for want of a price
            //
            // Ore is valued by what it reprocesses into, so its own raw price is
            // never used: raw ore mostly has no market at all, since it is traded
            // compressed or refined, so a raw ore with no price is the true state
            // of the market rather than a fault. What undervalues a bill is a
            // refined material with no price.
            //
            // Only ore with reprocessing materials is considered. Something that
            // reprocesses into nothing and has no market cannot be valued by any
            // route, and saying so every day would be noise.
            $since = Carbon::now()->subDays(30)->toDateString();

            $unpricedCount = DB::table('invTypeMaterials as m')
                ->whereIn('m.typeID', function ($query) use ($since) {
                    $query->select('type_id')
                        ->from('mining_ledger')
                        ->where('date', '>=', $since)
                        ->whereNull('deleted_at');
                })
                ->leftJoin('mining_price_cache as pc', 'pc.type_id', '=', 'm.materialTypeID')
                ->where(function ($query) {
                    $query->whereNull('pc.type_id')
                        ->orWhere(function ($zero) {
                            $zero->where('pc.sell_price', '<=', 0)
                                ->where('pc.buy_price', '<=', 0)
                                ->where('pc.average_price', '<=', 0);
                        });
                })
                ->distinct()
                ->count('m.materialTypeID');
            $unpricedMessage = 'Refined materials that ore mined in the last 30 days breaks down into have no price, so that ore is valued short';

            if ($unpricedCount > 0) {
                $issues[] = [
                    'category' => 'Zero Price Cache',
                    'severity' => 'warning',
                    'count' => $unpricedCount,
                    'message' => $unpricedMessage,
                ];
            }

            // 5. Tax records with negative amounts
            $negativeTaxes = DB::table('mining_taxes')
                ->where('amount_owed', '<', 0)
                ->count();

            if ($negativeTaxes > 0) {
                $issues[] = [
                    'category' => 'Negative Taxes',
                    'severity' => 'error',
                    'count' => $negativeTaxes,
                    'message' => 'Tax records with negative amount_owed',
                ];
            }

            // 5b. Mining ledger entries with negative tax_amount
            $negativeLedgerTax = DB::table('mining_ledger')
                ->where('tax_amount', '<', 0)
                ->count();

            if ($negativeLedgerTax > 0) {
                $issues[] = [
                    'category' => 'Negative Ledger Tax',
                    'severity' => 'error',
                    'count' => $negativeLedgerTax,
                    'message' => 'Mining ledger entries with negative tax_amount',
                ];
            }

            // 6. Tax records for non-existent characters
            $orphanedTaxes = DB::table('mining_taxes')
                ->whereNotIn('character_id', function ($query) {
                    $query->select('character_id')->from('character_infos');
                })
                ->count();

            if ($orphanedTaxes > 0) {
                $issues[] = [
                    'category' => 'Orphaned Taxes',
                    'severity' => 'warning',
                    'count' => $orphanedTaxes,
                    'message' => 'Tax records for characters not in character_infos',
                ];
            }

            // 7. Duplicate mining entries from the same source
            //
            // Two rows for one character, day, ore and system are normal: the
            // character endpoint and the observer endpoint both report the same
            // mining, and cross-source dedup keeps the personal row for the
            // remainder rather than deleting it. They are told apart by
            // observer_id, so that belongs in the grouping. The rows dedup did
            // resolve are soft deleted, and are not duplicates of anything.
            $duplicates = DB::table('mining_ledger')
                ->whereNull('deleted_at')
                ->select('character_id', 'date', 'type_id', 'solar_system_id', 'observer_id', DB::raw('COUNT(*) as dupe_count'))
                ->groupBy('character_id', 'date', 'type_id', 'solar_system_id', 'observer_id')
                ->havingRaw('COUNT(*) > 1')
                ->count();

            if ($duplicates > 0) {
                $issues[] = [
                    'category' => 'Duplicate Entries',
                    'severity' => 'warning',
                    'count' => $duplicates,
                    'message' => 'Duplicate mining ledger entries from one source (same character+date+type+system+observer)',
                ];
            }

            // 8. Settings table health
            $corruptSettings = Setting::whereNull('key')
                ->orWhere('key', '')
                ->count();

            if ($corruptSettings > 0) {
                $issues[] = [
                    'category' => 'Corrupt Settings',
                    'severity' => 'error',
                    'count' => $corruptSettings,
                    'message' => 'Settings entries with empty or null keys',
                ];
            }

            // 9. Metenox cargo subsystem (v2.0.1) — only run when the latch
            // table exists. Missing table = migration 000017 hasn't run yet;
            // that's a System Validation finding, not a Data Integrity one.
            if (\Schema::hasTable('metenox_cargo_alert_state')) {
                // Stale alert latches: rows where the drill was alerted more
                // than 60 days ago. Typically means the drill was deleted or
                // is permanently empty post-pull; the row is harmless but
                // worth flagging so operators can prune if they want.
                $staleLatches = DB::table('metenox_cargo_alert_state')
                    ->where('last_alerted_at', '<', Carbon::now()->subDays(60))
                    ->count();
                if ($staleLatches > 0) {
                    $issues[] = [
                        'category' => 'Stale Metenox Cargo Alert Latches',
                        'severity' => 'warning',
                        'count' => $staleLatches,
                        'message' => 'Cargo-full alert latch rows older than 60 days. Safe to leave; consider pruning if the drill was decommissioned.',
                    ];
                }

                // Orphan latches: rows referencing structures no longer in
                // corporation_structures (Metenox unanchored, scope dropped,
                // etc). These never re-fire so they're cosmetic clutter.
                $orphanLatches = DB::table('metenox_cargo_alert_state as mas')
                    ->leftJoin('corporation_structures as cs', 'cs.structure_id', '=', 'mas.structure_id')
                    ->whereNull('cs.structure_id')
                    ->count();
                if ($orphanLatches > 0) {
                    $issues[] = [
                        'category' => 'Orphan Metenox Cargo Alert Latches',
                        'severity' => 'warning',
                        'count' => $orphanLatches,
                        'message' => 'Latch rows for structures no longer present in corporation_structures (drill unanchored or scope dropped).',
                    ];
                }
            }

            // 10. MoonMaterialBay assets pointing at non-Metenox structures.
            // Shouldn't happen given CCP's location_flag semantics, but a
            // good sanity probe (catches SeAT corp-assets poll bugs or
            // operator data-import accidents).
            $orphanCargoRows = DB::table('corporation_assets as ca')
                ->leftJoin('corporation_structures as cs', 'cs.structure_id', '=', 'ca.location_id')
                ->where('ca.location_flag', \MiningManager\Services\Moon\MetenoxCargoService::MOON_MATERIAL_BAY_FLAG)
                ->where(function ($q) {
                    $q->whereNull('cs.structure_id')
                      ->orWhere('cs.type_id', '!=', \MiningManager\Services\Moon\MetenoxCargoService::METENOX_TYPE_ID);
                })
                ->count();
            if ($orphanCargoRows > 0) {
                $issues[] = [
                    'category' => 'Orphan MoonMaterialBay Asset Rows',
                    'severity' => 'warning',
                    'count' => $orphanCargoRows,
                    'message' => 'corporation_assets rows with location_flag=MoonMaterialBay but the parent structure is missing or not a Metenox (type 81826).',
                ];
            }

            // 11. Account balances that cannot be right: less than nothing left,
            // or more left than was ever banked.
            if (\Schema::hasTable('mining_manager_payment_credits')) {
                $impossibleBalances = DB::table('mining_manager_payment_credits')
                    ->where(function ($q) {
                        $q->where('remaining', '<', 0)
                          ->orWhereColumn('remaining', '>', 'amount');
                    })
                    ->count();
                if ($impossibleBalances > 0) {
                    $issues[] = [
                        'category' => 'Impossible Account Balances',
                        'severity' => 'error',
                        'count' => $impossibleBalances,
                        'message' => 'Held balance rows with a remaining amount below zero or above what was banked.',
                    ];
                }
            }

            // 12. Refunds whose balance row is gone. The Balances tab lists
            // refunds under their balance, so these would never be shown.
            if (\Schema::hasTable('mining_manager_payment_refunds') && \Schema::hasTable('mining_manager_payment_credits')) {
                $orphanRefunds = DB::table('mining_manager_payment_refunds as r')
                    ->leftJoin('mining_manager_payment_credits as c', 'c.id', '=', 'r.credit_id')
                    ->whereNotNull('r.credit_id')
                    ->whereNull('c.id')
                    ->count();
                if ($orphanRefunds > 0) {
                    $issues[] = [
                        'category' => 'Orphan Refunds',
                        'severity' => 'warning',
                        'count' => $orphanRefunds,
                        'message' => 'Refund rows whose account balance row no longer exists, so the Balances tab cannot show them.',
                    ];
                }
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            // Summary
            $totalIssues = array_sum(array_column($issues, 'count'));
            $errorCount = count(array_filter($issues, fn($i) => $i['severity'] === 'error'));
            $warningCount = count(array_filter($issues, fn($i) => $i['severity'] === 'warning'));

            return response()->json([
                'success' => true,
                'duration_ms' => $duration,
                'health_status' => $errorCount > 0 ? 'error' : ($warningCount > 0 ? 'warning' : 'healthy'),
                'summary' => [
                    'total_issues' => $totalIssues,
                    'error_categories' => $errorCount,
                    'warning_categories' => $warningCount,
                    'total_mining_entries' => DB::table('mining_ledger')->count(),
                    'total_tax_records' => DB::table('mining_taxes')->count(),
                    'total_price_cache' => MiningPriceCache::count(),
                    'total_characters' => DB::table('character_infos')->count(),
                ],
                'issues' => $issues,
            ]);

        } catch (\Exception $e) {
            Log::error('Data integrity scan failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Valuation Test
     * Step-by-step trace of how a specific ore type_id + quantity is valued
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function valuationTest(Request $request)
    {
        try {
            $typeId = (int) $request->input('type_id');
            $quantity = (int) $request->input('quantity', 1000);

            if (!$typeId) {
                return response()->json([
                    'success' => false,
                    'error' => 'type_id is required'
                ], 400);
            }

            // Get type info
            $typeInfo = DB::table('invTypes')
                ->where('typeID', $typeId)
                ->select('typeID', 'typeName', 'groupID', 'volume')
                ->first();

            if (!$typeInfo) {
                return response()->json([
                    'success' => false,
                    'error' => "Type ID {$typeId} not found in invTypes"
                ], 404);
            }

            // Identify category
            $isMoonOre = TypeIdRegistry::isMoonOre($typeId);
            $isIce = TypeIdRegistry::isIce($typeId);
            $isGas = TypeIdRegistry::isGas($typeId);
            $isRegularOre = TypeIdRegistry::isRegularOre($typeId);
            $rarity = $isMoonOre ? TypeIdRegistry::getMoonOreRarity($typeId) : null;
            $isJackpot = $isMoonOre ? in_array($typeId, TypeIdRegistry::getAllJackpotOres()) : false;

            $category = 'unknown';
            if ($isMoonOre) $category = 'moon_ore';
            elseif ($isIce) $category = 'ice';
            elseif ($isGas) $category = 'gas';
            elseif ($isRegularOre) $category = 'ore';

            // Load settings
            $pricingSettings = $this->settingsService->getPricingSettings();
            $generalSettings = $this->settingsService->getGeneralSettings();
            $steps = [];

            // Step 1: Ore identification
            $steps[] = [
                'step' => 1,
                'action' => 'Ore Identification',
                'result' => [
                    'type_id' => $typeId,
                    'type_name' => $typeInfo->typeName,
                    'category' => $category,
                    'rarity' => $rarity,
                    'is_jackpot' => $isJackpot,
                    'volume_per_unit' => $typeInfo->volume,
                ],
            ];

            // Step 2: Settings loaded
            $steps[] = [
                'step' => 2,
                'action' => 'Settings Loaded',
                'result' => [
                    'price_provider' => $pricingSettings['price_provider'] ?? 'seat',
                    'price_type' => $pricingSettings['price_type'] ?? 'sell',
                    'refining_efficiency' => $pricingSettings['refining_efficiency'] ?? 87.5,
                    'valuation_method' => $this->valuationService->valuationMethodFor(),
                ],
            ];

            // Step 3: the price, asked for now, and who gave it. The ledger
            // reads its prices from the price cache, so the cached one is
            // listed beside it rather than passed off as the source.
            $unitPrice = 0.0;
            $priceSource = 'none';
            $standIn = null;
            try {
                $unitPrice = (float) ($this->priceService->getPrice($typeId) ?? 0);
                $priceSource = $this->priceSourceFor($typeId, $unitPrice, $pricingSettings);
                if ($this->priceService->lastFetchStoodIn()) {
                    $standIn = $this->priceService->standInNotice();
                }
            } catch (\Exception $e) {
                $priceSource = 'error: ' . $e->getMessage();
            }

            $cacheEntry = MiningPriceCache::where('type_id', $typeId)
                ->where('region_id', (int) ($generalSettings['default_region_id'] ?? PriceProviderService::DEFAULT_REGION_ID))
                ->latest('cached_at')
                ->first();
            $cachedPrice = $cacheEntry
                ? (float) $cacheEntry->{PriceProviderService::cachedPriceColumn($pricingSettings['price_type'] ?? 'sell')}
                : 0.0;

            $priceResult = [
                'unit_price' => round($unitPrice, 2),
                'price_source' => $priceSource,
            ];
            if ($standIn !== null) {
                $priceResult['provider_status'] = $standIn;
            }
            $priceResult['cached_price'] = $cachedPrice > 0
                ? number_format($cachedPrice, 2) . ' ISK' . ($cacheEntry->cached_at ? ', saved ' . $cacheEntry->cached_at->diffForHumans() : '')
                : 'none saved';

            $steps[] = [
                'step' => 3,
                'action' => 'Price Fetch',
                'result' => $priceResult,
            ];

            // Step 4: Value calculation
            $totalValue = ($unitPrice ?? 0) * $quantity;

            $steps[] = [
                'step' => 4,
                'action' => 'Value Calculation',
                'result' => [
                    'formula' => "unit_price ({$unitPrice}) x quantity ({$quantity})",
                    'total_value' => round($totalValue, 2),
                    'total_volume' => round($typeInfo->volume * $quantity, 2),
                ],
            ];

            // Step 5: what each tax profile charges on it. The figure up top is
            // the Moon Owner's, which taxes its members at its refineries.
            $rateKey = $isMoonOre && $rarity ? "moon_ore.{$rarity}" : ($isIce ? 'ice' : ($isGas ? 'gas' : ($isRegularOre ? 'ore' : null)));
            $moonOwner = (int) $this->settingsService->getSettingForCorporation('general.moon_owner_corporation_id', null) ?: null;
            $profiles = $this->settingsService->taxProfiles();
            $configured = count($profiles) > 1;
            $headline = in_array($moonOwner, $profiles, true) ? $moonOwner : null;
            $tickers = DB::table('corporation_infos')->whereIn('corporation_id', array_filter($profiles))->pluck('ticker', 'corporation_id');

            $taxRate = 0;
            $taxAmount = 0;
            $byProfile = ['rate' => $rateKey ?? 'none, as the ore is not in a taxed category'];
            foreach ($profiles as $profile) {
                $selector = $this->settingsService->taxSelectorFor($profile);
                $rate = $rateKey === null ? 0.0 : (float) data_get($this->settingsService->taxRatesFor($profile), $rateKey, 0);

                if ($rateKey === null) {
                    $taxed = false;
                } elseif ($isMoonOre) {
                    $taxed = empty($selector['no_moon_ore']) && (!empty($selector['only_corp_moon_ore']) || ($selector['all_moon_ore'] ?? true));
                } else {
                    // Non-members' own mining is never taxed.
                    $taxed = !($profile === null && $configured) && !empty($selector[$rateKey]);
                }

                $amount = $taxed ? round($totalValue * ($rate / 100), 2) : 0;
                $name = $profile === null ? 'Global' : (isset($tickers[$profile]) ? "[{$tickers[$profile]}]" : "Corporation {$profile}");
                $byProfile[$name . ($profile === $headline ? ' (shown above)' : '')] = $taxed
                    ? "{$rate}% = " . number_format($amount, 2) . ' ISK'
                    : 'not taxed';

                if ($profile === $headline) {
                    $taxRate = $taxed ? $rate : 0;
                    $taxAmount = $amount;
                }
            }

            $steps[] = [
                'step' => 5,
                'action' => 'Tax by Profile',
                'result' => $byProfile,
            ];

            // Step 6: Price modifier (if applicable)
            $priceModifier = (float) ($generalSettings['price_modifier'] ?? 0);
            $modifiedValue = $totalValue;
            if ($priceModifier != 0) {
                $modifiedValue = $totalValue * (1 + ($priceModifier / 100));
            }

            $steps[] = [
                'step' => 6,
                'action' => 'Price Modifier',
                'result' => [
                    'modifier' => $priceModifier . '%',
                    'original_value' => round($totalValue, 2),
                    'modified_value' => round($modifiedValue, 2),
                    'applied' => $priceModifier != 0,
                ],
            ];

            return response()->json([
                'success' => true,
                'type' => [
                    'type_id' => $typeId,
                    'type_name' => $typeInfo->typeName,
                    'quantity' => $quantity,
                    'category' => $category,
                ],
                'final_result' => [
                    'unit_price' => round($unitPrice ?? 0, 2),
                    'total_value' => round($totalValue, 2),
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                ],
                'steps' => $steps,
            ]);

        } catch (\Exception $e) {
            Log::error('Valuation test failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'debug' => [
                    'file' => basename($e->getFile()),
                    'line' => $e->getLine(),
                ],
            ], 500);
        }
    }

    /**
     * Who gave the price service's last fetch its price for this type: the
     * provider, the provider at Jita, the fallback provider standing in, a
     * cached price kept while the provider is down, or SeAT's own price.
     */
    protected function priceSourceFor(int $typeId, float $price, array $pricingSettings): string
    {
        $labels = PriceProviderService::PROVIDER_LABELS;
        $provider = $labels[$pricingSettings['price_provider'] ?? ''] ?? $labels[PriceProviderService::PROVIDER_SEAT];
        $among = fn (array $typeIds) => in_array($typeId, array_map('intval', $typeIds), true);

        if ($this->priceService->lastFetchStoodIn()) {
            if ($among($this->priceService->lastKeptTypeIds())) {
                return "cached price, kept while {$provider} is not answering";
            }
            if ($among($this->priceService->lastSeatStandInTypeIds())) {
                return "SeAT's market price, as {$provider} is not answering and nothing had priced it before";
            }
            $fallback = $this->priceService->lastFallbackProvider();
            if ($price > 0 && $fallback !== null) {
                return ($labels[$fallback] ?? $fallback) . ", standing in while {$provider} is not answering";
            }

            return "none: {$provider} is not answering and nothing could stand in";
        }

        if ($price <= 0) {
            return "none: {$provider} has no price for it";
        }

        if ($among($this->priceService->getLastJitaFallbackTypeIds())) {
            $market = $this->priceService->getLastFallbackSummary()['configured_market'] ?? null;

            return "{$provider} at Jita, as " . ($market ? PriceProviderService::marketLabel($market) : 'its market') . ' had no price for it';
        }

        return "{$provider}, asked just now";
    }

    /**
     * System Status diagnostic — daily summaries, multi-corp, scheduled jobs.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function systemStatus(Request $request)
    {
        $section = $request->input('section', 'all');

        // Load individual sections — JS calls each independently for progressive loading
        try {
            $result = match ($section) {
                'daily_summaries' => $this->systemStatusDailySummaries(),
                'multi_corp' => $this->systemStatusMultiCorp(),
                'price_cache' => $this->systemStatusPriceCache(),
                'scheduled_jobs' => $this->systemStatusScheduledJobs(),
                'data_counts' => $this->systemStatusDataCounts(),
                default => [
                    'sections' => ['daily_summaries', 'multi_corp', 'price_cache', 'scheduled_jobs', 'data_counts'],
                ],
            };

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'error' => $e->getMessage()], 500);
        }
    }

    private function systemStatusDailySummaries(): array
    {
        $stats = [];
        $stats['total'] = DB::table('mining_ledger_daily_summaries')->count();
        $stats['today'] = DB::table('mining_ledger_daily_summaries')
            ->whereDate('date', Carbon::today())->count();
        $stats['yesterday'] = DB::table('mining_ledger_daily_summaries')
            ->whereDate('date', Carbon::yesterday())->count();

        $minersToday = DB::table('mining_ledger')
            ->whereDate('date', Carbon::today())
            ->whereNotNull('processed_at')
            ->distinct()->pluck('character_id')->toArray();
        $summariesToday = DB::table('mining_ledger_daily_summaries')
            ->whereDate('date', Carbon::today())
            ->distinct()->pluck('character_id')->toArray();
        $stats['missing_today'] = count(array_diff($minersToday, $summariesToday));
        $stats['miners_today'] = count($minersToday);

        $latest = DB::table('mining_ledger_daily_summaries')
            ->orderByDesc('updated_at')->value('updated_at');
        $stats['last_updated'] = $latest;
        $stats['last_updated_ago'] = $latest ? Carbon::parse($latest)->diffForHumans() : 'never';
        $stats['finalized_months'] = DB::table('mining_ledger_monthly_summaries')
            ->where('is_finalized', true)->count();
        $stats['status'] = $stats['missing_today'] === 0 ? 'healthy' : 'warning';

        return $stats;
    }

    private function systemStatusMultiCorp(): array
    {
        $moved = $this->settingsService->usesTaxProfiles();
        $moonOwner = (int) $this->settingsService->getSettingForCorporation('general.moon_owner_corporation_id', null) ?: null;
        $configured = $moved ? $this->settingsService->getHomeCorporationIds() : [];
        $names = DB::table('corporation_infos')
            ->whereIn('corporation_id', array_filter(array_merge($configured, [$moonOwner])))
            ->get(['corporation_id', 'name', 'ticker'])
            ->keyBy('corporation_id');
        $label = fn (int $id) => isset($names[$id]) ? "[{$names[$id]->ticker}] {$names[$id]->name}" : "Corporation {$id}";

        // Global, the Moon Owner, then the rest by name, as on the Tax
        // profiles page.
        $ordered = $configured;
        usort($ordered, fn (int $a, int $b) => ($a === $moonOwner ? 0 : 1) <=> ($b === $moonOwner ? 0 : 1)
            ?: strcasecmp($names[$a]->name ?? '', $names[$b]->name ?? ''));

        $profiles = [];
        foreach (array_merge([null], $ordered) as $profile) {
            $taxRates = $this->settingsService->taxRatesFor($profile);
            $taxSelector = $this->settingsService->taxSelectorFor($profile);

            $profiles[] = [
                'name' => $profile === null ? 'Global' : $label($profile),
                'taxes' => $profile === null ? ($configured ? 'Non-members' : 'Everyone') : ($profile === $moonOwner ? 'Moon Owner members' : 'Its members'),
                // Non-members' own mining is never taxed, only their mining
                // at our refineries.
                'others_unused' => $profile === null && !empty($configured),
                'moon_rates' => collect(['r4', 'r8', 'r16', 'r32', 'r64'])->map(fn (string $rarity) => (float) ($taxRates['moon_ore'][$rarity] ?? 0))->all(),
                'moon_choice' => !empty($taxSelector['no_moon_ore']) ? 'none' : (!empty($taxSelector['only_corp_moon_ore']) ? 'ours' : (($taxSelector['all_moon_ore'] ?? true) ? 'all' : 'none')),
                'ore' => ['taxed' => (bool) ($taxSelector['ore'] ?? true), 'rate' => (float) ($taxRates['ore'] ?? 0)],
                'ice' => ['taxed' => (bool) ($taxSelector['ice'] ?? true), 'rate' => (float) ($taxRates['ice'] ?? 0)],
                'gas' => ['taxed' => (bool) ($taxSelector['gas'] ?? false), 'rate' => (float) ($taxRates['gas'] ?? 0)],
                'abyssal' => ['taxed' => (bool) ($taxSelector['abyssal_ore'] ?? false), 'rate' => (float) ($taxRates['abyssal_ore'] ?? 0)],
                'triglavian' => ['taxed' => (bool) ($taxSelector['triglavian_ore'] ?? false), 'rate' => (float) ($taxRates['triglavian_ore'] ?? 0)],
            ];
        }

        return [
            'moved' => $moved,
            'moved_at' => $moved ? $this->settingsService->getSettingForCorporation(\MiningManager\Services\Configuration\SettingsTransfer::DONE_KEY, null) : null,
            'configured_corporations' => count($configured),
            'moon_owner' => $moonOwner ? $label($moonOwner) : null,
            'profiles' => $profiles,
            'status' => $moved && $moonOwner ? 'healthy' : 'warning',
            'manager_core_installed' => \MiningManager\Services\Pricing\PriceProviderService::isManagerCoreInstalled(),
        ];
    }

    private function systemStatusPriceCache(): array
    {
        $pricingSettings = $this->settingsService->getPricingSettings();
        $health = $this->priceService->cacheHealth();

        $result = [
            'total_cached' => $health['total'],
            'fresh' => $health['fresh'],
            'keeping_older' => $health['keeping_older'],
            'no_market' => $health['no_market'],
            'last_written' => $health['last_written'],
            'cache_duration_minutes' => $health['cache_duration_minutes'],
            'status' => $health['status'],
            'reasons' => $health['reasons'],
            'provider' => $pricingSettings['price_provider'] ?? 'seat',
        ];

        if (($pricingSettings['price_provider'] ?? 'seat') === 'manager-core'
            && \MiningManager\Services\Pricing\PriceProviderService::isManagerCoreInstalled()) {
            try {
                // Source of truth for MM's market is MC's per-plugin pricing
                // preference. SettingsManagerService::getPricingSettings()
                // already resolves this via the bridge — see
                // SettingsManagerService::resolveMcPreference.
                $mcMarket = $pricingSettings['manager_core_market'];
                $result['manager_core'] = [
                    'market' => $mcMarket,
                    'total_prices' => DB::table('manager_core_market_prices')->where('market', $mcMarket)->count(),
                    'last_updated_ago' => Carbon::parse(
                        DB::table('manager_core_market_prices')->where('market', $mcMarket)->max('updated_at')
                    )->diffForHumans(),
                ];
            } catch (\Exception $e) {
                $result['manager_core'] = ['error' => $e->getMessage()];
            }
        }

        return $result;
    }

    private function systemStatusScheduledJobs(): array
    {
        // Read actual schedule configuration from SeAT's schedules table
        $schedules = DB::table('schedules')
            ->where('command', 'like', 'mining-manager:%')
            ->get();

        $jobs = [];
        foreach ($schedules as $schedule) {
            // Parse cron expression to human-readable and calculate next run
            $nextRun = null;
            try {
                $cron = new \Cron\CronExpression($schedule->expression);
                $nextRun = $cron->getNextRunDate()->format('Y-m-d H:i');
            } catch (\Exception $e) {
                $nextRun = 'parse error';
            }

            // Categorize the command
            $category = 'other';
            $cmd = $schedule->command;
            if (str_contains($cmd, 'process-ledger') || str_contains($cmd, 'import-character') || str_contains($cmd, 'update-ledger') || str_contains($cmd, 'update-daily') || str_contains($cmd, 'cache-prices')) {
                $category = 'data';
            } elseif (str_contains($cmd, 'calculate-taxes') || str_contains($cmd, 'generate-invoices') || str_contains($cmd, 'verify-payments') || str_contains($cmd, 'send-reminders') || str_contains($cmd, 'generate-tax') || str_contains($cmd, 'finalize')) {
                $category = 'tax';
            } elseif (str_contains($cmd, 'metenox')) {
                // v2.0.1 — metenox cargo scanner cron. Separate category so
                // it stands out in the Scheduled Jobs list (not just lumped
                // under "moon"), since the Metenox cargo subsystem is its
                // own pipeline (alert state + threshold + dedup latch).
                $category = 'metenox';
            } elseif (str_contains($cmd, 'validate-lifecycle-integrity')) {
                // v2.0.2 — daily moon_extractions status audit. Separate
                // category so a failing daily run stands out on Health Checks
                // (a divergence here is a data-integrity signal, not a
                // routine extraction op).
                $category = 'integrity';
            } elseif (str_contains($cmd, 'extract') || str_contains($cmd, 'jackpot') || str_contains($cmd, 'archive')) {
                $category = 'moon';
            } elseif (str_contains($cmd, 'theft') || str_contains($cmd, 'detect-theft')) {
                $category = 'theft';
            } elseif (str_contains($cmd, 'report') || str_contains($cmd, 'stats')) {
                $category = 'reports';
            }

            $jobs[] = [
                'command' => $schedule->command,
                'expression' => $schedule->expression,
                'next_run' => $nextRun,
                'allow_overlap' => (bool) $schedule->allow_overlap,
                'category' => $category,
            ];
        }

        // Sort by next run time
        usort($jobs, function ($a, $b) {
            return ($a['next_run'] ?? '9999') <=> ($b['next_run'] ?? '9999');
        });

        return [
            'total_scheduled' => count($jobs),
            'jobs' => $jobs,
        ];
    }

    private function systemStatusDataCounts(): array
    {
        // Metenox cargo subsystem counts (v2.0.1). Guarded against schema
        // skew on installs that haven't yet run migration 000017 — the
        // latch table won't exist, so we probe Schema::hasTable first.
        $metenoxStructures   = DB::table('corporation_structures')
            ->where('type_id', \MiningManager\Services\Moon\MetenoxCargoService::METENOX_TYPE_ID)
            ->count();
        $metenoxCargoRows    = DB::table('corporation_assets')
            ->where('location_flag', \MiningManager\Services\Moon\MetenoxCargoService::MOON_MATERIAL_BAY_FLAG)
            ->count();
        $metenoxAlertLatches = \Schema::hasTable('metenox_cargo_alert_state')
            ? DB::table('metenox_cargo_alert_state')->count()
            : 0;

        // Payments and the moon planner, guarded the same way for installs
        // part way through their migrations.
        $paymentAllocations = \Schema::hasTable('mining_manager_payment_allocations')
            ? DB::table('mining_manager_payment_allocations')->count()
            : 0;
        $balancesHeld = \Schema::hasTable('mining_manager_payment_credits')
            ? DB::table('mining_manager_payment_credits')->where('remaining', '>', 0)->count()
            : 0;
        $refundsPending = \Schema::hasTable('mining_manager_payment_refunds')
            ? DB::table('mining_manager_payment_refunds')->where('status', 'pending')->count()
            : 0;
        $plannedPulls = \Schema::hasTable('moon_extraction_plans')
            ? DB::table('moon_extraction_plans')->whereIn('status', ['planned', 'confirmed'])->count()
            : 0;
        $moonClaims = \Schema::hasTable('mining_manager_moon_claims')
            ? DB::table('mining_manager_moon_claims')->whereNull('cleared_at')->count()
            : 0;
        $watchedMoons = \Schema::hasTable('mining_manager_moon_watchlist')
            ? DB::table('mining_manager_moon_watchlist')->count()
            : 0;

        return [
            'mining_ledger' => DB::table('mining_ledger')->count(),
            'mining_taxes' => DB::table('mining_taxes')->count(),
            'daily_summaries' => DB::table('mining_ledger_daily_summaries')->count(),
            'monthly_summaries' => DB::table('mining_ledger_monthly_summaries')->count(),
            'price_cache' => MiningPriceCache::count(),
            'moon_extractions' => DB::table('moon_extractions')->count(),
            'webhooks' => DB::table('webhook_configurations')->count(),
            'metenox_structures'    => $metenoxStructures,
            'metenox_cargo_rows'    => $metenoxCargoRows,
            'metenox_alert_latches' => $metenoxAlertLatches,
            'payment_allocations'   => $paymentAllocations,
            'balances_held'         => $balancesHeld,
            'refunds_pending'       => $refundsPending,
            'planned_pulls'         => $plannedPulls,
            'moon_claims'           => $moonClaims,
            'watched_moons'         => $watchedMoons,
        ];
    }

    // ========================================================================
    // NOTIFICATION TESTING
    // ========================================================================

    /**
     * Fire a REAL notification through the full NotificationService pipeline.
     *
     * Unlike testNotification() which does a single-webhook preview POST,
     * this routes through the actual convenience wrappers (sendTaxReminder,
     * sendMoonArrival, sendTheftDetected, etc.) so everything gets exercised:
     * per-type enable/disable toggles, corp-scoped webhook filtering, all
     * subscribed webhooks (not just one), retry logic on transient failures,
     * and the mining_notification_log audit trail.
     *
     * Useful for end-to-end verification without having to wait for a real
     * tax calculation, moon extraction, theft detection, or report generation
     * to happen organically.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function fireLiveNotification(Request $request)
    {
        $logs = [];
        $startTime = microtime(true);
        $this->addLog($logs, 'info', '=== Live Notification Fire Started ===');

        $type = $request->input('notification_type', 'tax_reminder');
        $characterId = (int) $request->input('character_id', 0);
        $characterName = $request->input('character_name', 'Test Character');

        if ($characterId === 0) {
            $characterId = 123456789;
            $this->addLog($logs, 'warn', 'No character_id provided — using fake ID 123456789. Tax-individual notifications may not ping a real user.');
        } else {
            $charInfo = DB::table('character_infos')->where('character_id', $characterId)->first();
            if ($charInfo) {
                $characterName = $charInfo->name;
                $this->addLog($logs, 'ok', "Target character: {$characterName} ({$characterId})");
            } else {
                $this->addLog($logs, 'warn', "Character ID {$characterId} not found in character_infos — falling back to provided name: {$characterName}");
            }
        }

        $this->addLog($logs, 'info', "Notification type: {$type}");
        $this->addLog($logs, 'warn', '⚠️  This will fire through the FULL pipeline — every subscribed, enabled webhook will receive the notification. Scope filters apply.');

        try {
            $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);
            $testData = $this->buildTestNotificationData($request, $type, $characterId, $characterName);

            $results = $this->dispatchLiveByType($notificationService, $type, $characterId, $characterName, $testData, $request);

            $this->addLog($logs, 'ok', 'Wrapper returned: ' . json_encode($this->summariseLiveResults($results)));

            $this->summariseLiveChannels($logs, $results);
        } catch (\Exception $e) {
            $this->addLog($logs, 'error', 'Live fire failed: ' . $e->getMessage());
            $this->addLog($logs, 'error', 'Stack: ' . $e->getTraceAsString());
        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $this->addLog($logs, 'info', "=== Live Fire Complete ({$duration}ms) ===");

        return response()->json([
            'success' => true,
            'logs' => $logs,
            'duration_ms' => $duration,
        ]);
    }

    /**
     * Route a live notification fire to the right NotificationService wrapper
     * for its type. Builds the fake domain model where the wrapper needs one
     * (MiningEvent / TheftIncident / MiningReport).
     */
    protected function dispatchLiveByType(
        \MiningManager\Services\Notification\NotificationService $ns,
        string $type,
        int $characterId,
        string $characterName,
        array $data,
        Request $request
    ): array {
        return match ($type) {
            'tax_reminder' => $ns->sendTaxReminder(
                $characterId,
                (float) ($data['amount'] ?? 5000000),
                \Carbon\Carbon::parse($data['due_date'] ?? now()->addDays(7)),
                (int) ($data['days_remaining'] ?? 7)
            ),
            'tax_overdue' => $ns->sendTaxOverdue(
                $characterId,
                (float) ($data['amount'] ?? 5000000),
                \Carbon\Carbon::parse($data['due_date'] ?? now()->subDays(3)),
                (int) ($data['days_overdue'] ?? 3)
            ),
            'tax_generated' => $ns->sendTaxGenerated(
                $data['period_label'] ?? now()->subMonth()->format('F Y'),
                (int) ($data['tax_count'] ?? 15),
                (float) ($data['total_amount'] ?? 75000000),
                $data['period_type'] ?? 'monthly',
                $data['due_date'] ?? null
            ),
            'tax_announcement' => $ns->sendTaxAnnouncement(
                $data['period_label'] ?? now()->subMonth()->format('F Y'),
                $data['period_type'] ?? 'monthly',
                $data['due_date'] ?? null
            ),
            'tax_invoice' => $this->fireLiveTaxInvoice($ns, $characterId, $data),
            'event_created' => $ns->sendEventCreated($this->buildFakeMiningEvent($data)),
            'event_started' => $ns->sendEventStarted($this->buildFakeMiningEvent($data), []),
            'event_completed' => $ns->sendEventCompleted($this->buildFakeMiningEvent($data), []),
            'event_review' => $ns->sendEventReview($this->buildFakeMiningEvent($data), 'awaiting_approval', ['by' => 'Test Moon Manager']),
            'price_provider' => $ns->sendPriceProviderStatus(array_merge([
                'provider' => 'Janice',
                'failing' => true,
                'error' => 'Janice refused the request with HTTP 429 (too many requests)',
                'advice' => 'Check the provider on the Diagnostics page, under Price Provider, or pick another one under Settings, Pricing.',
                'fallback' => 'Fuzzwork, Jita buy',
                'fallback_ok' => true,
                'since' => now()->subHours(4)->format('Y-m-d H:i'),
                'last_success' => now()->subHours(8)->format('Y-m-d H:i'),
            ], $data)),
            'moon_ready' => $ns->sendMoonArrival($data),
            'jackpot_detected' => $ns->sendJackpotDetected($data),
            'moon_chunk_unstable' => $ns->sendMoonChunkUnstable($data),
            'extraction_started' => $ns->sendExtractionStarted(array_merge($data, [
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'started_by' => $data['started_by'] ?? 'Diagnostic Pilot (main: Diagnostic Main)',
                'chunk_arrival_time' => $data['chunk_arrival_time'] ?? now()->addDays(6)->format('Y-m-d H:i'),
                'time_until_arrival' => $data['time_until_arrival'] ?? '6 days',
                'estimated_value' => (int) ($data['estimated_value'] ?? 1200000000),
            ])),
            'schedule_mismatch' => $ns->sendScheduleMismatch(array_merge($data, [
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'planned_arrival_time' => $data['planned_arrival_time'] ?? now()->addDays(7)->format('Y-m-d H:i'),
                'actual_arrival_time' => $data['actual_arrival_time'] ?? now()->addDays(7)->subHours(3)->format('Y-m-d H:i'),
                'offset_hours' => $data['offset_hours'] ?? 3.0,
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
            ])),
            'refinery_gone' => $ns->sendRefineryGone(array_merge($data, [
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'system_name' => $data['system_name'] ?? 'Perimeter',
                'reason' => $data['reason'] ?? 'Unanchored, as reported by the game',
                'missing_since' => $data['missing_since'] ?? now()->subHours(26)->format('Y-m-d H:i'),
                'pulls_removed' => (int) ($data['pulls_removed'] ?? 6),
                'blueprints' => $data['blueprints'] ?? 'Standard fortnight, Mon Wed Fri',
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
            ])),
            'extraction_cancelled' => $ns->sendExtractionCancelled(array_merge($data, [
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'cancelled_by' => $data['cancelled_by'] ?? 'Diagnostic Director',
                'chunk_arrival_time' => $data['chunk_arrival_time'] ?? now()->addDays(4)->format('Y-m-d H:i'),
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
            ])),
            'moon_not_rescheduled' => $ns->sendMoonNotRescheduled(array_merge($data, [
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'arrived_at' => $data['arrived_at'] ?? now()->subHours(50)->format('Y-m-d H:i'),
                'hours_since' => (int) ($data['hours_since'] ?? 50),
                'next_planned' => $data['next_planned'] ?? now()->addHours(10)->format('Y-m-d H:i'),
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
            ])),
            'moon_scan_missing' => $ns->sendMoonScanMissing($data),
            'plugin_health' => $ns->sendPluginHealth($data['findings'] ?? []),
            'schedule_needs_filling' => $ns->sendScheduleNeedsFilling(array_merge($data, [
                'refineries' => $data['refineries'] ?? ['Perimeter: Diagnostic Athanor (R32), nothing planned', 'Jita: Diagnostic Tatara (R16), 1 of 2 planned'],
                'more_count' => (int) ($data['more_count'] ?? 0),
                'total' => (int) ($data['total'] ?? 2),
                'target' => (int) ($data['target'] ?? 1),
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
            ])),
            'next_extraction_planned' => $ns->sendNextExtractionPlanned(array_merge($data, [
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'planned_arrival_time' => $data['planned_arrival_time'] ?? now()->addDays(7)->format('Y-m-d H:i'),
                'cadence_label' => $data['cadence_label'] ?? '~7 days',
                'source' => $data['source'] ?? 'auto',
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
            ])),
            'metenox_cargo_full' => $ns->sendMetenoxCargoFull(array_merge($data, [
                'structure_id'   => $data['structure_id']   ?? 1041000000001,
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Metenox',
                'system_name'    => $data['system_name']    ?? 'Jita',
                'corporation_id' => (int) ($data['corporation_id']
                    ?? $this->settingsService->getSetting('general.moon_owner_corporation_id', 0)),
                'fill_pct'       => $data['fill_pct']    ?? 92.4,
                'total_units'    => $data['total_units'] ?? 9000000,
                'total_m3'       => $data['total_m3']    ?? 450000,
                'capacity_m3'    => $data['capacity_m3'] ?? 500000,
                'estimated_value' => (int) ($data['estimated_value'] ?? 850000000),
            ])),
            'extraction_at_risk' => $ns->sendExtractionAtRisk(array_merge($data, [
                'alert_flavor' => $data['alert_flavor'] ?? 'fuel_critical',
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'system_name' => $data['system_name'] ?? 'J-Space Test',
                'days_remaining' => $data['days_remaining'] ?? 2.4,
                'hours_remaining' => $data['hours_remaining'] ?? 57.6,
                'fuel_expires' => $data['fuel_expires'] ?? now()->addDays(2)->addHours(14)->format('Y-m-d H:i') . ' UTC',
                'estimated_value' => (int) ($data['estimated_value'] ?? 1200000000),
                'structure_corporation_id' => (int) ($data['structure_corporation_id'] ?? 98000001),
            ])),
            'extraction_lost' => $ns->sendExtractionLost(array_merge($data, [
                'moon_name' => $data['moon_name'] ?? 'Test Moon IV - Moon 3',
                'structure_name' => $data['structure_name'] ?? 'Diagnostic Athanor',
                'system_name' => $data['system_name'] ?? 'J-Space Test',
                'destroyed_at' => $data['destroyed_at'] ?? now()->subMinutes(30)->format('Y-m-d H:i') . ' UTC',
                'detection_source' => $data['detection_source'] ?? 'notification',
                'final_timer_result' => $data['final_timer_result'] ?? 'Defended and lost',
                'chunk_value' => (int) ($data['chunk_value'] ?? 1200000000),
                'killmail_url' => $data['killmail_url'] ?? 'https://zkillboard.com/',
                'structure_corporation_id' => (int) ($data['structure_corporation_id'] ?? 98000001),
            ])),
            'theft_detected' => $ns->sendTheftDetected($this->buildFakeTheftIncident($data), [
                'incident_url' => $data['incident_url'] ?? route('mining-manager.theft.index'),
            ]),
            'critical_theft' => $ns->sendCriticalTheft($this->buildFakeTheftIncident(array_merge($data, ['severity' => 'critical'])), [
                'incident_url' => $data['incident_url'] ?? route('mining-manager.theft.index'),
            ]),
            'active_theft' => $ns->sendActiveTheft($this->buildFakeTheftIncident($data), [
                'incident_url' => $data['incident_url'] ?? route('mining-manager.theft.index'),
                'new_mining_value' => (float) ($data['new_mining_value'] ?? 10000000),
                'last_activity' => $data['last_activity'] ?? now()->format('Y-m-d H:i:s'),
            ]),
            'incident_resolved' => $ns->sendIncidentResolved($this->buildFakeTheftIncident(array_merge($data, ['status' => 'resolved'])), [
                'incident_url' => $data['incident_url'] ?? route('mining-manager.theft.index'),
                'resolved_by' => $data['resolved_by'] ?? 'Diagnostic Test',
            ]),
            'report_generated' => $ns->sendReportGenerated($this->buildFakeMiningReport($data), $data),
            default => ['error' => "Unknown notification type: {$type}"],
        };
    }

    /**
     * Tax invoice requires a TaxInvoice model — build a fake unsaved one
     * and call sendTaxInvoice.
     */
    protected function fireLiveTaxInvoice(
        \MiningManager\Services\Notification\NotificationService $ns,
        int $characterId,
        array $data
    ): array {
        // TaxInvoice uses `expires_at` as its deadline (no `due_date` column on
        // the model — that lives on mining_taxes). `due_date` would be silently
        // dropped by the mass-assignment filter since it's not in $fillable.
        $invoice = new \MiningManager\Models\TaxInvoice([
            'character_id' => $characterId,
            'amount' => (float) ($data['amount'] ?? 5000000),
            'expires_at' => \Carbon\Carbon::parse($data['due_date'] ?? now()->addDays(7)),
        ]);
        $invoice->id = 99999;
        return $ns->sendTaxInvoice($invoice);
    }

    /**
     * Build an unsaved MiningEvent model from test data for event_* dispatches.
     */
    protected function buildFakeMiningEvent(array $data): \MiningManager\Models\MiningEvent
    {
        $event = new \MiningManager\Models\MiningEvent([
            'name' => $data['event_name'] ?? 'Diagnostic Test Event',
            'type' => $data['event_type_key'] ?? 'mining_op',
            'tax_modifier' => 1.0,
            'location_scope' => 'any',
            'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            'status' => 'active',
            'total_mined' => (float) ($data['total_mined'] ?? 150000000),
            'total_mined_value' => (float) ($data['total_mined'] ?? 150000000),
            'participant_count' => (int) ($data['participants'] ?? 12),
            'start_time' => \Carbon\Carbon::parse($data['start_date'] ?? now()),
            'end_time' => \Carbon\Carbon::parse($data['end_date'] ?? now()->addHours(4)),
        ]);
        $event->id = 99999;
        return $event;
    }

    /**
     * Build an unsaved TheftIncident for theft_* dispatches.
     */
    protected function buildFakeTheftIncident(array $data): \MiningManager\Models\TheftIncident
    {
        $incident = new \MiningManager\Models\TheftIncident([
            'character_id' => (int) ($data['character_id'] ?? 123456789),
            'character_name' => $data['character_name'] ?? 'Test Miner',
            'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            'severity' => $data['severity'] ?? 'medium',
            'ore_value' => (float) ($data['ore_value'] ?? 50000000),
            'tax_owed' => (float) ($data['tax_owed'] ?? 5000000),
            'status' => $data['status'] ?? 'detected',
            'incident_date' => now(),
            'activity_count' => (int) ($data['activity_count'] ?? 1),
        ]);
        $incident->id = 99999;
        return $incident;
    }

    /**
     * Build an unsaved MiningReport for report_generated dispatches.
     */
    protected function buildFakeMiningReport(array $data): \MiningManager\Models\MiningReport
    {
        $period = $data['period'] ?? [];
        $start = isset($period['start']) ? \Carbon\Carbon::parse($period['start']) : now()->subMonth()->startOfMonth();
        $end = isset($period['end']) ? \Carbon\Carbon::parse($period['end']) : now()->subMonth()->endOfMonth();

        $report = new \MiningManager\Models\MiningReport([
            'report_type' => $data['report_type'] ?? 'monthly',
            'start_date' => $start,
            'end_date' => $end,
            'format' => $data['format'] ?? 'json',
            'generated_at' => now(),
            'generated_by' => $data['generated_by'] ?? 'Diagnostic Test',
        ]);
        $report->id = 99999;
        return $report;
    }

    /**
     * Compact the full channel-keyed result map into a logger-friendly shape.
     */
    protected function summariseLiveResults(array $results): array
    {
        if (isset($results['error'])) {
            return ['error' => $results['error']];
        }
        if (isset($results['skipped'])) {
            return ['skipped' => true, 'reason' => $results['reason'] ?? 'unknown'];
        }

        $summary = [];
        foreach ($results as $channel => $channelResult) {
            if (!is_array($channelResult)) {
                $summary[$channel] = $channelResult;
                continue;
            }
            if (isset($channelResult['skipped']) && $channelResult['skipped']) {
                // Common cause: no webhook has notify_{type}=true yet.
                // Surface the reason explicitly so the user knows this isn't
                // a bug — they just need to subscribe a webhook.
                $reason = $channelResult['reason'] ?? 'no subscribed webhooks';
                $summary[$channel] = "skipped ({$reason})";
                continue;
            }
            if (isset($channelResult['sent']) && is_array($channelResult['sent'])) {
                $summary[$channel] = [
                    'sent' => count($channelResult['sent']),
                    'failed' => count($channelResult['failed'] ?? []),
                ];
            } elseif (isset($channelResult['success'])) {
                $summary[$channel] = $channelResult['success'] ? 'ok' : 'failed';
            } elseif (isset($channelResult['error'])) {
                $summary[$channel] = 'error: ' . $channelResult['error'];
            } else {
                $summary[$channel] = 'unknown';
            }
        }
        return $summary;
    }

    /**
     * Emit per-channel + per-webhook log lines from a live-dispatch result map.
     */
    protected function summariseLiveChannels(array &$logs, array $results): void
    {
        if (isset($results['error'])) {
            $this->addLog($logs, 'error', 'Dispatcher error: ' . $results['error']);
            return;
        }

        if (isset($results['skipped'])) {
            $reason = $results['reason'] ?? 'unknown';
            $this->addLog($logs, 'warn', "Dispatcher SKIPPED the notification. Reason: {$reason}");
            return;
        }

        foreach ($results as $channel => $channelResult) {
            if (!is_array($channelResult)) continue;

            $label = strtoupper($channel);

            if (isset($channelResult['error'])) {
                $this->addLog($logs, 'warn', "{$label}: {$channelResult['error']}");
                continue;
            }
            if (isset($channelResult['skipped']) && $channelResult['skipped']) {
                $this->addLog($logs, 'skip', "{$label}: skipped");
                continue;
            }

            $sent = $channelResult['sent'] ?? [];
            $failed = $channelResult['failed'] ?? [];

            if (is_array($sent) && is_array($failed)) {
                $this->addLog($logs, count($sent) > 0 ? 'ok' : 'warn',
                    "{$label}: " . count($sent) . " sent, " . count($failed) . " failed"
                );
                foreach ($sent as $webhookId) {
                    $this->addLog($logs, 'info', "  → webhook #{$webhookId}: delivered");
                }
                foreach ($failed as $fail) {
                    $wid = $fail['webhook_id'] ?? 'unknown';
                    $err = $fail['error'] ?? 'unknown error';
                    $this->addLog($logs, 'warn', "  → webhook #{$wid}: {$err}");
                }
            } elseif (isset($channelResult['success'])) {
                $ok = $channelResult['success'];
                $this->addLog($logs, $ok ? 'ok' : 'warn',
                    "{$label}: " . ($ok ? 'sent successfully' : ('failed — ' . ($channelResult['error'] ?? 'unknown')))
                );
            }
        }
    }

    /**
     * Test notification pipeline with detailed step-by-step logging
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function testNotification(Request $request)
    {
        $logs = [];
        $summary = ['channels_tested' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
        $startTime = microtime(true);

        $this->addLog($logs, 'info', '=== Notification Test Started ===');

        // 1. Parse inputs
        $notificationType = $request->input('notification_type', 'tax_reminder');
        $channels = $request->input('channels', []);
        $characterId = (int) $request->input('character_id', 0);
        $characterName = $request->input('character_name', 'Test Character');
        $webhookId = $request->input('webhook_id');
        $customWebhookUrl = $request->input('custom_webhook_url');
        $customSlackUrl = $request->input('custom_slack_url');

        // Sender settings for EVE Mail
        $senderMode = $request->input('sender_mode', 'settings'); // settings or character
        $senderCharacterId = (int) $request->input('sender_character_id', 0);

        // Discord ping test override
        $testPing = (bool) $request->input('test_ping', false);

        if (empty($channels)) {
            $this->addLog($logs, 'error', 'No channels selected. Please select at least one channel.');
            return response()->json([
                'success' => false,
                'logs' => $logs,
                'summary' => $summary,
            ]);
        }

        $typeLabels = [
            'tax_generated' => 'Mining Taxes Summary (General)',
            'tax_announcement' => 'New Invoices Announcement (General)',
            'tax_reminder' => 'Tax Payment Reminder (Individual)',
            'tax_invoice' => 'Tax Invoice Created (Individual)',
            'tax_overdue' => 'Tax Payment Overdue (Individual)',
            'event_created' => 'Mining Event Created',
            'event_started' => 'Mining Event Started',
            'event_completed' => 'Mining Event Completed',
            'event_review' => 'Event Review',
            'price_provider' => 'Price Provider Trouble',
            'moon_scan_missing' => 'Moon Scan Missing (moons with no scan)',
            'plugin_health' => 'Plugin Health Report',
            'moon_ready' => 'Moon Extraction Ready',
            'jackpot_detected' => 'Jackpot Detected',
            'moon_chunk_unstable' => 'Moon Chunk Unstable (capital safety)',
            'extraction_started' => 'Extraction Started (new chunk)',
            'next_extraction_planned' => 'Next Extraction Planned (planner nudge)',
            'schedule_mismatch' => 'Moon Scheduled Off-Plan (planner mismatch)',
            'refinery_gone' => 'Refinery Gone (planned pulls removed)',
            'extraction_cancelled' => 'Moon Extraction Cancelled',
            'moon_not_rescheduled' => 'Moon Not Rescheduled (reminder)',
            'schedule_needs_filling' => 'Moons Need Planning (one list)',
            'metenox_cargo_full' => 'Metenox Cargo Bay Full (yield-stopping)',
            'extraction_at_risk' => 'Extraction at Risk (fuel / attack / reinforced)',
            'extraction_lost' => 'Extraction Lost (structure destroyed)',
            'theft_detected' => 'Theft Detected',
            'critical_theft' => 'Critical Theft',
            'active_theft' => 'Active Theft in Progress',
            'incident_resolved' => 'Incident Resolved',
            'report_generated' => 'Report Generated',
        ];

        $this->addLog($logs, 'info', 'Notification Type: ' . ($typeLabels[$notificationType] ?? $notificationType));
        $this->addLog($logs, 'info', 'Channels: ' . implode(', ', array_map('strtoupper', $channels)));

        // 2. Resolve character
        if ($characterId > 0) {
            $charInfo = DB::table('character_infos')->where('character_id', $characterId)->first();
            if ($charInfo) {
                $characterName = $charInfo->name;
                $this->addLog($logs, 'ok', "Target character: {$characterName} ({$characterId})");
            } else {
                $this->addLog($logs, 'warn', "Character ID {$characterId} not found in database, using name: {$characterName}");
            }
        } else {
            $characterId = 123456789;
            $this->addLog($logs, 'info', "Using test character: {$characterName} ({$characterId})");
        }

        // 3. Build test data based on type
        $testData = $this->buildTestNotificationData($request, $notificationType, $characterId, $characterName);
        $this->addLog($logs, 'info', 'Test data prepared: ' . json_encode(array_intersect_key($testData, array_flip(['formatted_amount', 'due_date', 'event_name', 'structure_id']))));

        // 4. Get notification settings
        $notificationSettings = $this->settingsService->getNotificationSettings();
        $this->addLog($logs, 'info', 'Loaded notification settings from database');

        // 5. Process each channel
        foreach ($channels as $channel) {
            $this->addLog($logs, 'info', '');
            $this->addLog($logs, 'info', "--- Testing " . strtoupper($channel) . " Channel ---");
            $summary['channels_tested']++;

            try {
                switch ($channel) {
                    case 'esi':
                        $this->testEsiChannel($logs, $summary, $notificationType, $testData, $characterId, $notificationSettings, $senderMode, $senderCharacterId);
                        break;

                    case 'discord':
                        $this->testDiscordChannel($logs, $summary, $notificationType, $testData, $characterId, $characterName, $webhookId, $customWebhookUrl, $notificationSettings, $testPing);
                        break;

                    case 'slack':
                        $this->testSlackChannel($logs, $summary, $notificationType, $testData, $customSlackUrl, $notificationSettings);
                        break;

                    default:
                        $this->addLog($logs, 'error', "Unknown channel: {$channel}");
                        $summary['failed']++;
                }
            } catch (\Exception $e) {
                $this->addLog($logs, 'error', "Exception in {$channel} channel: " . $e->getMessage());
                $summary['failed']++;
            }
        }

        // 6. Summary
        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $this->addLog($logs, 'info', '');
        $this->addLog($logs, 'info', "=== Test Complete ({$duration}ms) ===");
        $this->addLog($logs, 'info', "Channels: {$summary['channels_tested']} | Sent: {$summary['sent']} | Failed: {$summary['failed']} | Skipped: {$summary['skipped']}");

        return response()->json([
            'success' => $summary['failed'] === 0,
            'logs' => $logs,
            'summary' => $summary,
            'duration_ms' => $duration,
        ]);
    }

    /**
     * Test EVE Mail (ESI) channel — dry run only
     */
    protected function testEsiChannel(array &$logs, array &$summary, string $type, array $data, int $characterId, array $settings, string $senderMode = 'settings', int $senderCharacterId = 0): void
    {
        // Check if EVE mail is enabled
        if (!($settings['evemail_enabled'] ?? false)) {
            $this->addLog($logs, 'warn', 'EVE Mail is disabled in settings (testing anyway)');
        } else {
            $this->addLog($logs, 'ok', 'EVE Mail is enabled');
        }

        // Check type filter
        $typeKey = str_replace('TYPE_', '', $type);
        $evemailTypes = $settings['evemail_types'] ?? [];
        if (!($evemailTypes[$typeKey] ?? true)) {
            $this->addLog($logs, 'warn', "Notification type '{$type}' is disabled for EVE Mail (testing anyway)");
        } else {
            $this->addLog($logs, 'ok', "Notification type '{$type}' is enabled for EVE Mail");
        }

        // Resolve sender based on mode
        $senderId = null;

        switch ($senderMode) {
            case 'character':
                // Use the character specified in the test form
                if ($senderCharacterId > 0) {
                    $senderId = $senderCharacterId;
                    $this->addLog($logs, 'info', "Sender mode: Character (from test form)");
                } else {
                    $this->addLog($logs, 'error', 'Sender mode is "Character" but no character selected.');
                    $summary['failed']++;
                    return;
                }
                break;

            default: // 'settings' - use configured sender from notification settings
                $this->addLog($logs, 'info', 'Sender mode: From Settings');

                $senderOverride = $settings['evemail_sender_character_override'] ?? null;
                $senderDropdown = $settings['evemail_sender_character_id'] ?? null;
                $senderId = $senderOverride ?: $senderDropdown;

                if (!$senderId) {
                    $this->addLog($logs, 'error', 'No sender character configured. Set one in Settings > Notifications.');
                    $summary['failed']++;
                    return;
                }

                $this->addLog($logs, 'info', 'Using sender from settings' . ($senderOverride ? ' [manual override]' : ' [dropdown]'));
                break;
        }

        $senderInfo = DB::table('character_infos')->where('character_id', $senderId)->first();
        $senderName = $senderInfo ? $senderInfo->name : "Unknown (ID: {$senderId})";
        $this->addLog($logs, 'info', "Sender character: {$senderName} ({$senderId})");

        // Check token
        $token = DB::table('refresh_tokens')
            ->where('character_id', $senderId)
            ->first();

        if (!$token) {
            $this->addLog($logs, 'error', "No refresh token found for sender character {$senderId}");
            $summary['failed']++;
            return;
        }

        $hasMailScope = $token->scopes && str_contains($token->scopes, 'esi-mail.send_mail.v1');
        if (!$hasMailScope) {
            $this->addLog($logs, 'error', "Sender character {$senderName} does not have esi-mail.send_mail.v1 scope");
            $summary['failed']++;
            return;
        }
        $this->addLog($logs, 'ok', 'Sender has valid token with mail scope');

        // Format message
        $notificationService = app(NotificationService::class);
        $typeConst = match ($type) {
            'tax_generated' => NotificationService::TYPE_TAX_GENERATED,
            'tax_announcement' => NotificationService::TYPE_TAX_ANNOUNCEMENT,
            'tax_reminder' => NotificationService::TYPE_TAX_REMINDER,
            'tax_invoice' => NotificationService::TYPE_TAX_INVOICE,
            'tax_overdue' => NotificationService::TYPE_TAX_OVERDUE,
            'event_created' => NotificationService::TYPE_EVENT_CREATED,
            'event_started' => NotificationService::TYPE_EVENT_STARTED,
            'event_completed' => NotificationService::TYPE_EVENT_COMPLETED,
            'event_review' => NotificationService::TYPE_EVENT_REVIEW,
            'moon_ready' => NotificationService::TYPE_MOON_READY,
            'extraction_started' => NotificationService::TYPE_EXTRACTION_STARTED,
            'next_extraction_planned' => NotificationService::TYPE_NEXT_EXTRACTION_PLANNED,
            'schedule_mismatch' => NotificationService::TYPE_SCHEDULE_MISMATCH,
            'refinery_gone' => NotificationService::TYPE_REFINERY_GONE,
            'extraction_cancelled' => NotificationService::TYPE_EXTRACTION_CANCELLED,
            'moon_not_rescheduled' => NotificationService::TYPE_MOON_NOT_RESCHEDULED,
            'schedule_needs_filling' => NotificationService::TYPE_SCHEDULE_NEEDS_FILLING,
            'price_provider' => NotificationService::TYPE_PRICE_PROVIDER,
            'moon_scan_missing' => NotificationService::TYPE_MOON_SCAN_MISSING,
            'plugin_health' => NotificationService::TYPE_PLUGIN_HEALTH,
            'metenox_cargo_full' => NotificationService::TYPE_METENOX_CARGO_FULL,
            default => NotificationService::TYPE_CUSTOM,
        };

        try {
            // formatMessageForESI is public — preview can call directly.
            $message = $notificationService->formatMessageForESI($typeConst, $data);

            $this->addLog($logs, 'info', "Subject: {$message['subject']}");
            $this->addLog($logs, 'info', 'Body length: ' . strlen($message['body']) . ' characters');
            $this->addLog($logs, 'info', "Would send FROM {$senderName} TO character {$characterId}");
        } catch (\Exception $e) {
            $this->addLog($logs, 'warn', 'Could not format ESI message: ' . $e->getMessage());
        }

        $this->addLog($logs, 'ok', 'EVE Mail test completed (DRY RUN — no ESI call made)');
        $this->addLog($logs, 'info', 'To avoid ESI rate limits, mail was not actually sent. Pipeline validated successfully.');
        $summary['sent']++;
    }

    /**
     * Test Discord channel — sends real webhook
     */
    protected function testDiscordChannel(array &$logs, array &$summary, string $type, array $data, int $characterId, string $characterName, $webhookId, $customWebhookUrl, array $settings, bool $testPing = false): void
    {
        // Resolve webhook URL
        $webhook = null;
        $webhookUrl = null;
        $webhookName = 'Custom URL';

        if ($customWebhookUrl) {
            $webhookUrl = $customWebhookUrl;
            $this->addLog($logs, 'info', 'Using custom webhook URL');
        } elseif ($webhookId) {
            $webhook = WebhookConfiguration::find($webhookId);
            if (!$webhook) {
                $this->addLog($logs, 'error', "Webhook ID {$webhookId} not found");
                $summary['failed']++;
                return;
            }
            $webhookUrl = $webhook->webhook_url;
            $webhookName = $webhook->name;
            $this->addLog($logs, 'ok', "Using webhook: {$webhookName} (ID: {$webhookId})");
        } else {
            // Try to find any enabled Discord webhook
            $webhook = WebhookConfiguration::enabled()->where('type', 'discord')->first();
            if ($webhook) {
                $webhookUrl = $webhook->webhook_url;
                $webhookName = $webhook->name;
                $this->addLog($logs, 'info', "Auto-selected webhook: {$webhookName}");
            } else {
                $this->addLog($logs, 'error', 'No Discord webhook available. Select one or provide a custom URL.');
                $summary['failed']++;
                return;
            }
        }

        // Format Discord embed — all surfaces (theft/moon/report/tax/event)
        // now live in NotificationService. We still reflect
        // into the protected formatter to build the preview without actually
        // sending to any webhook.
        $isMoonType = in_array($type, ['moon_ready', 'jackpot_detected', 'moon_chunk_unstable', 'extraction_at_risk', 'extraction_lost']);
        $isTheftType = in_array($type, ['theft_detected', 'critical_theft', 'active_theft', 'incident_resolved']);
        $isReportType = $type === 'report_generated';
        $message = null;

        if ($isTheftType) {
            // Theft notifications live in NotificationService.
            try {
                $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);
                $testIncident = new \MiningManager\Models\TheftIncident([
                    'character_id' => $data['character_id'] ?? 123456789,
                    'character_name' => $data['character_name'] ?? 'Test Miner',
                    'severity' => $data['severity'] ?? 'medium',
                    'ore_value' => $data['ore_value'] ?? 50000000,
                    'tax_owed' => $data['tax_owed'] ?? 5000000,
                    'status' => $type === 'incident_resolved' ? 'resolved' : 'open',
                    'incident_date' => now(),
                ]);
                if ($type === 'active_theft') {
                    $testIncident->activity_count = $data['activity_count'] ?? 3;
                    $testIncident->last_activity_at = now();
                }
                $additionalData = array_intersect_key($data, array_flip([
                    'incident_url', 'test_mode', 'new_mining_value', 'last_activity', 'resolved_by',
                ]));

                // buildTheftData + formatMessageForDiscord + getDiscordRoleMention
                // are all public on NotificationService — call directly.
                $previewData = $notificationService->buildTheftData($testIncident, $additionalData);

                $typeConst = match ($type) {
                    'critical_theft' => \MiningManager\Services\Notification\NotificationService::TYPE_CRITICAL_THEFT,
                    'active_theft' => \MiningManager\Services\Notification\NotificationService::TYPE_ACTIVE_THEFT,
                    'incident_resolved' => \MiningManager\Services\Notification\NotificationService::TYPE_INCIDENT_RESOLVED,
                    default => \MiningManager\Services\Notification\NotificationService::TYPE_THEFT_DETECTED,
                };

                $message = $notificationService->formatMessageForDiscord($typeConst, $previewData);
                $embed = $message['embeds'][0] ?? [];

                // Add role mention via the trait helper (also on NotificationService).
                if ($webhook) {
                    $roleMention = $notificationService->getDiscordRoleMention($type, $webhook);
                    if ($roleMention) {
                        $message['content'] = $roleMention;
                    }
                }

                $this->addLog($logs, 'ok', 'Discord theft embed formatted via NotificationService: ' . ($embed['title'] ?? 'N/A'));
            } catch (\Exception $e) {
                $this->addLog($logs, 'warn', 'Could not format theft Discord embed: ' . $e->getMessage());
            }
        } elseif ($isReportType) {
            // Report notifications live in NotificationService. Build the same $data shape
            // the consolidated formatter expects, then run it through the
            // formatter for the preview. (formatMessageForDiscord is public.)
            try {
                $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);

                // Minimal $data compatible with the TYPE_REPORT_GENERATED
                // branch of formatFieldsForDiscord / formatMessageForDiscord.
                $previewData = array_merge([
                    'report_id' => $data['report_id'] ?? 99999,
                    'report_type' => $data['report_type'] ?? 'monthly',
                    'period_str' => $data['period_str']
                        ?? ((isset($data['period']['start'], $data['period']['end']))
                            ? ($data['period']['start'] . ' to ' . $data['period']['end'])
                            : 'N/A'),
                    'period' => $data['period'] ?? [],
                    'unique_miners' => $data['unique_miners'] ?? ($data['summary']['unique_miners'] ?? 0),
                    'total_value' => $data['total_value'] ?? ($data['summary']['total_value'] ?? 0),
                    'is_current_month' => $data['is_current_month'] ?? ($data['taxes']['is_current_month'] ?? false),
                    'estimated_tax' => $data['estimated_tax'] ?? ($data['taxes']['estimated_tax'] ?? 0),
                    'total_paid' => $data['total_paid'] ?? ($data['taxes']['total_paid'] ?? 0),
                    'unpaid' => $data['unpaid'] ?? ($data['taxes']['unpaid'] ?? 0),
                    'collection_rate' => $data['collection_rate'] ?? ($data['taxes']['collection_rate'] ?? null),
                    'description' => $data['description'] ?? 'Preview: sample report notification.',
                    'footer_extra' => $data['footer_extra'] ?? '',
                ], $data);

                $message = $notificationService->formatMessageForDiscord(\MiningManager\Services\Notification\NotificationService::TYPE_REPORT_GENERATED, $previewData);
                $embed = $message['embeds'][0] ?? [];
                $this->addLog($logs, 'ok', 'Discord report embed formatted via NotificationService: ' . ($embed['title'] ?? 'N/A'));
            } catch (\Exception $e) {
                $this->addLog($logs, 'warn', 'Could not format report Discord embed: ' . $e->getMessage());
            }
        } elseif ($isMoonType) {
            // Moon notifications live in NotificationService. formatMessageForDiscord
            // is public — call directly.
            try {
                $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);

                $nsType = match ($type) {
                    'jackpot_detected' => \MiningManager\Services\Notification\NotificationService::TYPE_JACKPOT_DETECTED,
                    'moon_chunk_unstable' => \MiningManager\Services\Notification\NotificationService::TYPE_MOON_CHUNK_UNSTABLE,
                    'extraction_at_risk' => \MiningManager\Services\Notification\NotificationService::TYPE_EXTRACTION_AT_RISK,
                    'extraction_lost' => \MiningManager\Services\Notification\NotificationService::TYPE_EXTRACTION_LOST,
                    default => \MiningManager\Services\Notification\NotificationService::TYPE_MOON_READY,
                };

                // Provide a sensible description for the preview when the
                // caller didn't supply one.
                $previewData = $data;
                // Seed reasonable defaults for extraction_at_risk preview so
                // the Discord embed title resolver can pick the right flavor.
                if ($type === 'extraction_at_risk' && !isset($previewData['alert_flavor'])) {
                    $previewData['alert_flavor'] = 'fuel_critical';
                }
                if (!isset($previewData['description'])) {
                    $previewData['description'] = match ($nsType) {
                        \MiningManager\Services\Notification\NotificationService::TYPE_JACKPOT_DETECTED
                            => isset($previewData['reported_by'])
                                ? 'A jackpot moon extraction has been reported by a fleet member. Will be verified automatically when mining data arrives.'
                                : 'A jackpot moon extraction has been confirmed! Miners found +100% variant ores in the belt.',
                        \MiningManager\Services\Notification\NotificationService::TYPE_MOON_CHUNK_UNSTABLE
                            => '⚠️ This chunk will enter **unstable state** soon. Capital ship pilots (Rorquals, Orcas) should dock up or warp to safety — unstable chunks are known hotspots for hostile activity.',
                        \MiningManager\Services\Notification\NotificationService::TYPE_EXTRACTION_AT_RISK
                            => '🔥 **Preview** — refinery running an active extraction is under threat. Flavor can be fuel_critical / shield_reinforced / armor_reinforced / hull_reinforced.',
                        \MiningManager\Services\Notification\NotificationService::TYPE_EXTRACTION_LOST
                            => '☠️ **Preview** — refinery destroyed mid-extraction. Chunk lost. Tax reconciliation and miner comms recommended.',
                        default => 'A moon chunk is ready for mining!',
                    };
                }

                $message = $notificationService->formatMessageForDiscord($nsType, $previewData);
                $embed = $message['embeds'][0] ?? [];
                $this->addLog($logs, 'ok', 'Discord moon embed formatted via NotificationService: ' . ($embed['title'] ?? 'N/A'));
            } catch (\Exception $e) {
                $this->addLog($logs, 'warn', 'Could not format moon Discord embed: ' . $e->getMessage());
            }
        }

        if (!$message) {
            // Tax/event notifications use NotificationService
            $notificationService = app(NotificationService::class);
            $typeConst = match ($type) {
                'tax_generated' => NotificationService::TYPE_TAX_GENERATED,
                'tax_announcement' => NotificationService::TYPE_TAX_ANNOUNCEMENT,
                'tax_reminder' => NotificationService::TYPE_TAX_REMINDER,
                'tax_invoice' => NotificationService::TYPE_TAX_INVOICE,
                'tax_overdue' => NotificationService::TYPE_TAX_OVERDUE,
                'event_created' => NotificationService::TYPE_EVENT_CREATED,
                'event_started' => NotificationService::TYPE_EVENT_STARTED,
                'event_completed' => NotificationService::TYPE_EVENT_COMPLETED,
                'event_review' => NotificationService::TYPE_EVENT_REVIEW,
                'moon_ready' => NotificationService::TYPE_MOON_READY,
                'extraction_started' => NotificationService::TYPE_EXTRACTION_STARTED,
                'next_extraction_planned' => NotificationService::TYPE_NEXT_EXTRACTION_PLANNED,
                'schedule_mismatch' => NotificationService::TYPE_SCHEDULE_MISMATCH,
                'refinery_gone' => NotificationService::TYPE_REFINERY_GONE,
                'extraction_cancelled' => NotificationService::TYPE_EXTRACTION_CANCELLED,
                'moon_not_rescheduled' => NotificationService::TYPE_MOON_NOT_RESCHEDULED,
                'schedule_needs_filling' => NotificationService::TYPE_SCHEDULE_NEEDS_FILLING,
                'price_provider' => NotificationService::TYPE_PRICE_PROVIDER,
                'moon_scan_missing' => NotificationService::TYPE_MOON_SCAN_MISSING,
                'plugin_health' => NotificationService::TYPE_PLUGIN_HEALTH,
                'metenox_cargo_full' => NotificationService::TYPE_METENOX_CARGO_FULL,
                default => NotificationService::TYPE_CUSTOM,
            };

            try {
                $message = $notificationService->formatMessageForDiscord($typeConst, $data);
                $this->addLog($logs, 'ok', 'Discord embed formatted: ' . ($message['embeds'][0]['title'] ?? 'N/A'));
            } catch (\Exception $e) {
                $this->addLog($logs, 'warn', 'Could not format Discord embed: ' . $e->getMessage());
                $message = [
                    'embeds' => [[
                        'title' => 'Test Notification',
                        'description' => 'Test notification from Mining Manager diagnostic tools.',
                        'color' => 3447003,
                        'timestamp' => now()->toIso8601String(),
                        'footer' => ['text' => 'Mining Manager - Test'],
                    ]]
                ];
            }
        }

        // Check Discord pinging (tax types only — moon notifications don't ping individuals)
        $isTaxType = in_array($type, ['tax_reminder', 'tax_invoice', 'tax_overdue']);
        $pingingEnabled = (bool) ($settings['type_settings'][$type]['ping_user'] ?? false);
        $doPing = ($testPing || $pingingEnabled) && $isTaxType;

        if ($doPing) {
            if ($testPing && !$pingingEnabled) {
                $this->addLog($logs, 'info', 'Discord pinging is disabled in settings, but testing anyway (test override)');
            } else {
                $this->addLog($logs, 'info', 'Discord pinging is enabled, checking seat-connector...');
            }

            if (Schema::hasTable('seat_connector_users')) {
                try {
                    // Try to resolve via seat-connector
                    $discordId = DB::table('seat_connector_users')
                        ->where('connector_type', 'discord')
                        ->where('character_id', $characterId)
                        ->value('connector_id');

                    if (!$discordId) {
                        // Try via user_id lookup
                        $userId = DB::table('refresh_tokens')
                            ->where('character_id', $characterId)
                            ->value('user_id');

                        if ($userId) {
                            $discordId = DB::table('seat_connector_users')
                                ->where('connector_type', 'discord')
                                ->where('user_id', $userId)
                                ->value('connector_id');
                        }
                    }

                    if ($discordId) {
                        $this->addLog($logs, 'ok', "Resolved Discord user ID: {$discordId}");
                        $showAmount = $settings['type_settings'][$type]['show_amount'] ?? true;
                        $mention = "<@{$discordId}>";

                        // Use production-matching action messages
                        $action = match ($type) {
                            'tax_reminder' => 'You have a tax payment coming due.',
                            'tax_invoice' => 'A new tax invoice has been created for you.',
                            'tax_overdue' => 'Your tax payment is overdue!',
                            default => 'You have a pending tax notification.',
                        };

                        if ($showAmount && isset($data['formatted_amount']) && ($data['show_amount'] ?? true)) {
                            $message['content'] = "{$mention} — {$action} Amount: {$data['formatted_amount']}";
                        } else {
                            $message['content'] = "{$mention} — {$action}";
                        }
                        $this->addLog($logs, 'ok', 'Ping content added to message');
                    } else {
                        $this->addLog($logs, 'warn', "Could not resolve Discord user ID for character {$characterId} — no seat-connector mapping found");
                    }
                } catch (\Exception $e) {
                    $this->addLog($logs, 'warn', 'Pinging resolution failed: ' . $e->getMessage());
                }
            } else {
                $this->addLog($logs, 'skip', 'seat-connector not installed (seat_connector_users table not found), pinging skipped');
            }
        } elseif ($isTaxType) {
            $this->addLog($logs, 'skip', 'Discord pinging is disabled (enable in settings or check "Test Discord Ping")');
        }

        // Send to Discord
        $this->addLog($logs, 'info', 'Sending to Discord webhook...');
        try {
            $response = Http::timeout(10)->post($webhookUrl, $message);

            if ($response->successful() || $response->status() === 204) {
                $this->addLog($logs, 'ok', "Discord webhook responded: HTTP {$response->status()} — Notification delivered!");
                $summary['sent']++;
            } else {
                $this->addLog($logs, 'error', "Discord webhook returned HTTP {$response->status()}: {$response->body()}");
                $summary['failed']++;
            }
        } catch (\Exception $e) {
            $this->addLog($logs, 'error', 'Discord request failed: ' . $e->getMessage());
            $summary['failed']++;
        }
    }

    /**
     * Test Slack channel — sends real webhook
     */
    protected function testSlackChannel(array &$logs, array &$summary, string $type, array $data, $customSlackUrl, array $settings): void
    {
        // Resolve webhook URL
        $webhookUrl = $customSlackUrl ?: ($settings['slack_webhook_url'] ?? '');

        if (!$webhookUrl) {
            $this->addLog($logs, 'error', 'No Slack webhook URL configured. Set one in Settings > Notifications or provide a custom URL.');
            $summary['failed']++;
            return;
        }

        if ($customSlackUrl) {
            $this->addLog($logs, 'info', 'Using custom Slack webhook URL');
        } else {
            $this->addLog($logs, 'ok', 'Using configured Slack webhook URL');
        }

        // Check if Slack is enabled (skip check if using custom URL)
        if (!$customSlackUrl && !($settings['slack_enabled'] ?? false)) {
            $this->addLog($logs, 'warn', 'Slack is disabled in settings, but testing anyway with configured URL');
        }

        // Check type filter
        $slackTypes = $settings['slack_types'] ?? [];
        $typeKey = str_replace('TYPE_', '', $type);
        if (!($slackTypes[$typeKey] ?? true)) {
            $this->addLog($logs, 'warn', "Notification type '{$type}' is disabled for Slack, but sending test anyway");
        }

        // Format message — all surfaces now live in NotificationService.
        // The branches below stay type-specialised because some
        // surfaces (moon, report) build inline field layouts in this preview
        // rather than reflecting into protected formatters.
        $isMoonType = in_array($type, ['moon_ready', 'jackpot_detected', 'moon_chunk_unstable', 'extraction_at_risk', 'extraction_lost']);
        $isTheftType = in_array($type, ['theft_detected', 'critical_theft', 'active_theft', 'incident_resolved']);
        $isReportType = $type === 'report_generated';
        $message = null;

        if ($isTheftType) {
            // Theft Slack formatting now goes through NotificationService
            // (Phase D). The rich Block Kit layout used by the old WebhookService
            // has been replaced with the simpler attachments-style output that
            // matches the other surfaces.
            try {
                $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);
                $testIncident = new \MiningManager\Models\TheftIncident([
                    'character_id' => $data['character_id'] ?? 123456789,
                    'character_name' => $data['character_name'] ?? 'Test Miner',
                    'severity' => $data['severity'] ?? 'medium',
                    'ore_value' => $data['ore_value'] ?? 50000000,
                    'tax_owed' => $data['tax_owed'] ?? 5000000,
                    'status' => $type === 'incident_resolved' ? 'resolved' : 'open',
                    'incident_date' => now(),
                ]);
                if ($type === 'active_theft') {
                    $testIncident->activity_count = $data['activity_count'] ?? 3;
                    $testIncident->last_activity_at = now();
                }
                $additionalData = array_intersect_key($data, array_flip([
                    'incident_url', 'test_mode', 'new_mining_value', 'last_activity', 'resolved_by',
                ]));

                $previewData = $notificationService->buildTheftData($testIncident, $additionalData);

                $typeConst = match ($type) {
                    'critical_theft' => \MiningManager\Services\Notification\NotificationService::TYPE_CRITICAL_THEFT,
                    'active_theft' => \MiningManager\Services\Notification\NotificationService::TYPE_ACTIVE_THEFT,
                    'incident_resolved' => \MiningManager\Services\Notification\NotificationService::TYPE_INCIDENT_RESOLVED,
                    default => \MiningManager\Services\Notification\NotificationService::TYPE_THEFT_DETECTED,
                };

                $message = $notificationService->formatMessageForSlack($typeConst, $previewData);
                $title = $notificationService->getEventTitle($type);
                $this->addLog($logs, 'ok', "Slack theft message formatted via NotificationService: {$title}");
            } catch (\Exception $e) {
                $this->addLog($logs, 'warn', 'Could not format theft Slack message: ' . $e->getMessage());
            }
        } elseif ($isReportType) {
            // Report notifications live in NotificationService (Phase B).
            try {
                $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);
                $title = $notificationService->getEventTitle('report_generated');

                $summary_data = $data['summary'] ?? [];
                $taxes = $data['taxes'] ?? [];
                $period = $data['period'] ?? [];
                $periodStr = isset($period['start'], $period['end']) ? "{$period['start']} to {$period['end']}" : 'N/A';

                $fields = [
                    ['type' => 'mrkdwn', 'text' => "*Report Type:*\n" . ucfirst($data['report_type'] ?? 'monthly')],
                    ['type' => 'mrkdwn', 'text' => "*Period:*\n{$periodStr}"],
                    ['type' => 'mrkdwn', 'text' => "*Total Miners:*\n" . number_format($summary_data['unique_miners'] ?? 0)],
                    ['type' => 'mrkdwn', 'text' => "*Total Value Mined:*\n" . number_format($summary_data['total_value'] ?? 0, 0) . ' ISK'],
                ];

                $message = [
                    'text' => $title,
                    'blocks' => [
                        ['type' => 'header', 'text' => ['type' => 'plain_text', 'text' => $title]],
                        ['type' => 'section', 'fields' => $fields],
                    ],
                ];
                $this->addLog($logs, 'ok', "Slack report message formatted: {$title}");
            } catch (\Exception $e) {
                $this->addLog($logs, 'warn', 'Could not format report Slack message: ' . $e->getMessage());
            }
        } elseif ($isMoonType) {
            // Build Slack moon payload matching production format (previously in
            // WebhookService, now ported into NotificationService::formatFieldsForSlack
            // TYPE_MOON_READY / TYPE_JACKPOT_DETECTED branches). Kept inline here
            // to avoid reflection.
            $moonEventType = $type === 'jackpot_detected' ? 'jackpot_detected' : 'moon_arrival';
            $fields = [];
            if (isset($data['moon_name'])) {
                $fields[] = ['type' => 'mrkdwn', 'text' => "*Moon:*\n{$data['moon_name']}"];
            }
            if (isset($data['structure_name'])) {
                $fields[] = ['type' => 'mrkdwn', 'text' => "*Structure:*\n{$data['structure_name']}"];
            }

            if ($moonEventType === 'jackpot_detected') {
                if (isset($data['detected_by'])) {
                    $fields[] = ['type' => 'mrkdwn', 'text' => "*Detected By:*\n{$data['detected_by']}"];
                }
                if (isset($data['jackpot_percentage'])) {
                    $fields[] = ['type' => 'mrkdwn', 'text' => "*Jackpot:*\n{$data['jackpot_percentage']}% +100% ores"];
                }
            } else {
                if (isset($data['chunk_arrival_time'])) {
                    $fields[] = ['type' => 'mrkdwn', 'text' => "*Arrived:*\n{$data['chunk_arrival_time']}"];
                }
                if (isset($data['auto_fracture_time'])) {
                    $fields[] = ['type' => 'mrkdwn', 'text' => "*Est. Auto Fracture:*\n{$data['auto_fracture_time']}"];
                }
                if (isset($data['estimated_value'])) {
                    $fields[] = ['type' => 'mrkdwn', 'text' => "*Value:*\n" . number_format($data['estimated_value'], 0) . ' ISK'];
                }
                if (isset($data['extraction_url'])) {
                    $fields[] = ['type' => 'mrkdwn', 'text' => "*Details:*\n<{$data['extraction_url']}|View Extraction>"];
                }
            }

            $title = app(\MiningManager\Services\Notification\NotificationService::class)->getEventTitle($moonEventType);

            $message = [
                'text' => $title,
                'blocks' => [
                    ['type' => 'header', 'text' => ['type' => 'plain_text', 'text' => $title]],
                    ['type' => 'section', 'fields' => $fields],
                ],
            ];
            $this->addLog($logs, 'ok', "Slack moon message formatted via NotificationService: {$title}");
        }

        if (!$message) {
            $notificationService = app(NotificationService::class);
            $typeConst = match ($type) {
                'tax_generated' => NotificationService::TYPE_TAX_GENERATED,
                'tax_announcement' => NotificationService::TYPE_TAX_ANNOUNCEMENT,
                'tax_reminder' => NotificationService::TYPE_TAX_REMINDER,
                'tax_invoice' => NotificationService::TYPE_TAX_INVOICE,
                'tax_overdue' => NotificationService::TYPE_TAX_OVERDUE,
                'event_created' => NotificationService::TYPE_EVENT_CREATED,
                'event_started' => NotificationService::TYPE_EVENT_STARTED,
                'event_completed' => NotificationService::TYPE_EVENT_COMPLETED,
                'event_review' => NotificationService::TYPE_EVENT_REVIEW,
                'moon_ready' => NotificationService::TYPE_MOON_READY,
                'extraction_started' => NotificationService::TYPE_EXTRACTION_STARTED,
                'next_extraction_planned' => NotificationService::TYPE_NEXT_EXTRACTION_PLANNED,
                'schedule_mismatch' => NotificationService::TYPE_SCHEDULE_MISMATCH,
                'refinery_gone' => NotificationService::TYPE_REFINERY_GONE,
                'extraction_cancelled' => NotificationService::TYPE_EXTRACTION_CANCELLED,
                'moon_not_rescheduled' => NotificationService::TYPE_MOON_NOT_RESCHEDULED,
                'schedule_needs_filling' => NotificationService::TYPE_SCHEDULE_NEEDS_FILLING,
                'price_provider' => NotificationService::TYPE_PRICE_PROVIDER,
                'moon_scan_missing' => NotificationService::TYPE_MOON_SCAN_MISSING,
                'plugin_health' => NotificationService::TYPE_PLUGIN_HEALTH,
                'metenox_cargo_full' => NotificationService::TYPE_METENOX_CARGO_FULL,
                default => NotificationService::TYPE_CUSTOM,
            };

            try {
                $message = $notificationService->formatMessageForSlack($typeConst, $data);
                $this->addLog($logs, 'ok', 'Slack message formatted');
            } catch (\Exception $e) {
                $this->addLog($logs, 'warn', 'Could not format Slack message: ' . $e->getMessage());
                $message = ['text' => 'Test notification from Mining Manager diagnostic tools.'];
            }
        }

        // Send to Slack
        $this->addLog($logs, 'info', 'Sending to Slack webhook...');
        try {
            $response = Http::timeout(10)->post($webhookUrl, $message);

            if ($response->successful()) {
                $this->addLog($logs, 'ok', "Slack webhook responded: HTTP {$response->status()} — Notification delivered!");
                $summary['sent']++;
            } else {
                $this->addLog($logs, 'error', "Slack webhook returned HTTP {$response->status()}: {$response->body()}");
                $summary['failed']++;
            }
        } catch (\Exception $e) {
            $this->addLog($logs, 'error', 'Slack request failed: ' . $e->getMessage());
            $summary['failed']++;
        }
    }

    /**
     * Build test notification data based on type
     */
    protected function buildTestNotificationData(Request $request, string $type, int $characterId, string $characterName): array
    {
        $amount = $request->input('test_amount', 5000000);
        $dueDate = $request->input('test_due_date', now()->addDays(7)->format('Y-m-d'));
        $daysRemaining = $request->input('test_days_remaining', 7);
        $daysOverdue = $request->input('test_days_overdue', 3);

        // Get show_amount setting and URLs to match production notifications
        $showAmount = (bool) ($this->settingsService->getNotificationSettings()['type_settings']['tax_reminder']['show_amount'] ?? true);
        $baseUrl = rtrim(config('app.url', ''), '/');
        $myTaxesUrl = $baseUrl . '/mining-manager/tax/my-taxes';
        $helpUrl = $baseUrl . '/mining-manager/help#how-to-pay';

        $base = [
            'character_id' => $characterId,
            'character_name' => $characterName,
            'amount' => $amount,
            'formatted_amount' => number_format($amount, 2) . ' ISK',
            'due_date' => $dueDate,
            'show_amount' => $showAmount,
            'my_taxes_url' => $myTaxesUrl,
            'help_url' => $helpUrl,
        ];

        $corpName = $this->settingsService->getSetting('general.moon_owner_corporation_id')
            ? (\Seat\Eveapi\Models\Corporation\CorporationInfo::where('corporation_id', $this->settingsService->getSetting('general.moon_owner_corporation_id'))->value('name') ?? 'Test Corporation')
            : 'Test Corporation';

        return match ($type) {
            'tax_generated' => [
                'period_label' => now()->subMonth()->format('F Y'),
                'period_type' => 'monthly',
                'tax_count' => 15,
                'total_amount' => $amount * 15,
                'formatted_amount' => number_format($amount * 15, 2) . ' ISK',
                'due_date' => $dueDate,
                'corp_name' => $corpName,
                'wallet_division' => $this->settingsService->getWalletDivisionName(),
                'my_taxes_url' => $myTaxesUrl,
                'help_url' => $helpUrl,
                'collect_url' => $baseUrl . '/mining-manager/help#how-to-collect',
                'wallet_url' => $baseUrl . '/mining-manager/tax/wallet',
            ],
            'tax_announcement' => [
                'period_label' => now()->subMonth()->format('F Y'),
                'period_type' => 'monthly',
                'due_date' => $dueDate,
                'corp_name' => $corpName,
                'my_taxes_url' => $myTaxesUrl,
                'help_url' => $helpUrl,
            ],
            'tax_reminder' => array_merge($base, [
                'days_remaining' => $daysRemaining,
            ]),
            'tax_invoice' => array_merge($base, [
                'invoice_id' => 99999,
            ]),
            'tax_overdue' => array_merge($base, [
                'days_overdue' => $daysOverdue,
            ]),
            'event_created', 'event_started' => [
                'event_id' => 99999,
                'event_name' => $request->input('test_event_name', 'Test Mining Event'),
                'event_type' => $request->input('test_event_type', 'Mining Op'),
                'event_type_key' => 'mining_op',
                'start_date' => now()->format('Y-m-d H:i'),
                'end_date' => now()->addHours(4)->format('Y-m-d H:i'),
                'tax_modifier' => 1.0,
                'tax_modifier_label' => 'Normal (100%)',
                'location' => $request->input('test_location', 'Jita'),
            ],
            'event_completed' => [
                'event_id' => 99999,
                'event_name' => $request->input('test_event_name', 'Test Mining Event'),
                'event_type' => $request->input('test_event_type', 'Mining Op'),
                'total_mined' => $request->input('test_total_mined', 150000000),
                'participants' => $request->input('test_participants', 12),
                'tax_modifier' => 1.0,
                'tax_modifier_label' => 'Normal (100%)',
                'location' => $request->input('test_location', 'Jita'),
            ],
            'event_review' => [
                'event_id' => 99999,
                'event_name' => $request->input('test_event_name', 'Test Mining Event'),
                'review' => 'awaiting_approval',
                'by' => 'Test Moon Manager',
                'when' => now()->addDay()->format('D j M') . ' to ' . now()->addDays(3)->format('D j M') . ', whole EVE days',
                'location' => $request->input('test_location', 'Jita'),
                'ore' => 'R4 Ubiquitous, R8 Common, R16 Uncommon, R32 Rare, R64 Exceptional',
                'tax_modifier_label' => 'Tax Free',
                'who' => 'Everyone',
                'sign_up' => 'Everyone who mines within the rules gets the rate',
                'description' => 'A moon manager set up this event. It is not announced and counts nothing until a director approves it on the event page. Not approved before it starts, it does not run.',
            ],
            'moon_ready' => [
                'structure_id' => $request->input('test_structure_id', 1000000000001),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'ready_time' => now()->addHours(2)->format('Y-m-d H:i'),
                'chunk_arrival_time' => now()->addHours(2)->format('Y-m-d H:i'),
                'auto_fracture_time' => now()->addHours(5)->format('Y-m-d H:i'),
                'time_until_ready' => '2 hours from now',
                'estimated_value' => 250000000,
                'ore_summary' => "Monazite — 15,000 m³ (45%)\nXenotime — 8,500 m³ (25%)\nCoesite — 5,200 m³ (15%)\nBitumite — 4,800 m³ (15%)",
                'extraction_id' => 1,
                'extraction_url' => $baseUrl . '/mining-manager/moon/1',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'jackpot_detected' => [
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'system_name' => 'Perimeter',
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'detected_by' => 'Mining Ledger Analysis',
                'estimated_value' => 2500000000,
                'ore_summary' => "Glistening Sylvite: 45.0% (12,000 m³)\nShimmering Sperrylite: 30.0% (8,000 m³)\nGlistening Coesite: 25.0% (6,500 m³)",
                'extraction_id' => 1,
                'extraction_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/1',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'moon_chunk_unstable' => [
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'natural_decay_time' => now()->addHours(2)->format('Y-m-d H:i') . ' UTC',
                'time_until_unstable' => '1h 57m',
                'estimated_value' => 250000000,
                'extraction_id' => 1,
                'extraction_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/1',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'extraction_started' => [
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'started_by' => 'Test Pilot (main: Test Main)',
                'chunk_arrival_time' => now()->addDays(6)->format('Y-m-d H:i'),
                'time_until_arrival' => '6 days',
                'estimated_value' => 250000000,
                'extraction_id' => 1,
                'extraction_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/1',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'next_extraction_planned' => [
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'planned_arrival_time' => now()->addDays(7)->format('Y-m-d H:i'),
                'cadence_label' => '~7 days',
                'source' => 'auto',
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'schedule_mismatch' => [
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'planned_arrival_time' => now()->addDays(7)->format('Y-m-d H:i') . ' EVE',
                'actual_arrival_time' => now()->addDays(7)->subHours(3)->format('Y-m-d H:i') . ' EVE',
                'offset_hours' => 3.0,
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'refinery_gone' => [
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'system_name' => 'Perimeter',
                'reason' => 'Unanchored, as reported by the game',
                'missing_since' => now()->subHours(26)->format('Y-m-d H:i'),
                'pulls_removed' => 6,
                'blueprints' => 'Standard fortnight, Mon Wed Fri',
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'extraction_cancelled' => [
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'cancelled_by' => 'Diagnostic Director',
                'chunk_arrival_time' => now()->addDays(4)->format('Y-m-d H:i'),
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'moon_not_rescheduled' => [
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'arrived_at' => now()->subHours(50)->format('Y-m-d H:i'),
                'hours_since' => 50,
                'next_planned' => now()->addHours(10)->format('Y-m-d H:i'),
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'schedule_needs_filling' => [
                'refineries' => ['Perimeter: Athanor - Test Moon (R32), nothing planned', 'Jita: Tatara - Test Moon (R16), 1 of 2 planned'],
                'more_count' => 0,
                'total' => 2,
                'target' => 1,
                'planner_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/planner',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'moon_scan_missing' => [
                'moons' => [
                    'Perimeter: ' . $request->input('test_moon_name', 'Perimeter I - Moon 1') . ' (' . $request->input('test_structure_name', 'Athanor - Test Moon') . '), chunk due ' . now()->addDays(5)->format('Y-m-d H:i') . ' EVE, no value yet',
                    'Jita: Jita IV - Moon 4 (Tatara - Test Moon), 2 pulls planned, next ' . now()->addDays(9)->format('Y-m-d H:i') . ' EVE',
                ],
                'more_count' => 0,
                'total' => 2,
                'reminder' => false,
                'moons_url' => rtrim(config('app.url', ''), '/') . '/tools/moons',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'plugin_health' => (function () {
                $findings = [
                    [
                        'key' => 'types_reach_nobody:jackpot_detected,moon_chunk_unstable',
                        'severity' => \MiningManager\Services\Notification\PluginHealth::SEVERITY_WARN,
                        'title' => '2 alerts reach nobody',
                        'detail' => 'These are switched on but bound to no webhook that would get them, so they are detected and then go nowhere: Jackpot Detected, Moon Chunk Unstable.',
                        'action' => 'Settings, Webhooks to bind them, or Settings, Notifications to switch them off',
                    ],
                    [
                        'key' => 'webhook_failing:0',
                        'severity' => \MiningManager\Services\Notification\PluginHealth::SEVERITY_WARN,
                        'title' => 'Webhook "Diagnostic Webhook" is refusing messages',
                        'detail' => 'Its last delivery failed 3 hours ago, and nothing has got through since 2 days ago. Last error: Discord returned status 404: {"message": "Unknown Webhook", "code": 10015}',
                        'action' => 'Settings, Webhooks: check the URL is still valid, then use Test',
                    ],
                ];

                return [
                    'findings' => $findings,
                    'count' => count($findings),
                    'needs_decision' => false,
                    'description' => 'Nothing here is urgent, but these are not doing what you would expect.',
                ];
            })(),
            'metenox_cargo_full' => [
                // Default sample for the metenox_cargo_full live-fire preview.
                // Operators can override via test_* inputs to preview a
                // specific drill or fill state. Defaults assume the test
                // data SM's CreateTestMetenoxCommand creates (~90% fill).
                'structure_id'   => (int) $request->input('test_structure_id', 9999999999),
                'structure_name' => $request->input('test_structure_name', 'Diagnostic Metenox - Test Moon'),
                'system_name'    => $request->input('test_system_name', 'Jita'),
                'fill_pct'       => (float) $request->input('test_fill_pct', 92.4),
                'total_units'    => (int) $request->input('test_total_units', 9000000),
                'total_m3'       => (int) $request->input('test_total_m3', 450000),
                'capacity_m3'    => 500000,
                'estimated_value' => (int) $request->input('test_estimated_value', 850000000),
                'cargo_url'      => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/metenox-cargo',
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'extraction_at_risk' => [
                // Default flavor for the Fire Live / Fire ALL preview. Operators
                // can override via test_* inputs if they want to preview a
                // specific threat flavor (shield_reinforced, armor_reinforced,
                // hull_reinforced).
                'alert_flavor' => $request->input('test_alert_flavor', 'fuel_critical'),
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'system_name' => $request->input('test_system_name', 'Perimeter'),
                'days_remaining' => (float) $request->input('test_days_remaining', 2.4),
                'hours_remaining' => (float) $request->input('test_hours_remaining', 57.6),
                'fuel_expires' => now()->addDays(2)->addHours(14)->format('Y-m-d H:i') . ' UTC',
                'timer_ends_at' => now()->addHours(24)->format('Y-m-d H:i') . ' UTC',
                'estimated_value' => (int) $request->input('test_estimated_value', 1200000000),
                'extraction_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/1',
                'structure_corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'extraction_lost' => [
                'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
                'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
                'system_name' => $request->input('test_system_name', 'Perimeter'),
                'destroyed_at' => now()->subMinutes(30)->format('Y-m-d H:i') . ' UTC',
                'detection_source' => $request->input('test_detection_source', 'notification'),
                'final_timer_result' => $request->input('test_final_timer_result', 'Defended and lost'),
                'chunk_value' => (int) $request->input('test_chunk_value', 1200000000),
                'killmail_url' => 'https://zkillboard.com/',
                'extraction_url' => rtrim(config('app.url', ''), '/') . '/mining-manager/moon/1',
                'structure_corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            'theft_detected', 'critical_theft', 'active_theft', 'incident_resolved' => $this->buildTheftTestData($request, $type, $characterId, $characterName),
            'report_generated' => [
                'report_type' => 'monthly',
                'period' => [
                    'start' => now()->subMonth()->startOfMonth()->format('Y-m-d'),
                    'end' => now()->subMonth()->endOfMonth()->format('Y-m-d'),
                ],
                'summary' => [
                    'unique_miners' => 42,
                    'total_value' => 15000000000,
                    'total_tax' => 1500000000,
                ],
                'taxes' => [
                    'total_invoices' => 42,
                    'total_paid' => 35,
                    'total_outstanding' => 7,
                ],
                'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
            ],
            default => $base,
        };
    }

    /**
     * Build test data for theft notification types
     */
    protected function buildTheftTestData(Request $request, string $type, int $characterId, string $characterName): array
    {
        $baseUrl = rtrim(config('app.url', ''), '/');
        $severity = $request->input('test_severity', 'medium');
        $oreValue = (float) $request->input('test_ore_value', 50000000);
        $taxOwed = (float) $request->input('test_tax_owed', 5000000);

        $data = [
            'character_id' => $characterId,
            'character_name' => $characterName,
            'severity' => $severity,
            'ore_value' => $oreValue,
            'formatted_ore_value' => number_format($oreValue, 0) . ' ISK',
            'tax_owed' => $taxOwed,
            'formatted_tax_owed' => number_format($taxOwed, 0) . ' ISK',
            'moon_name' => $request->input('test_moon_name', 'Perimeter I - Moon 1'),
            'structure_name' => $request->input('test_structure_name', 'Athanor - Test Moon'),
            'detected_at' => now()->format('Y-m-d H:i:s'),
            'incident_url' => $baseUrl . '/mining-manager/diagnostic',
            'test_mode' => true,
            'corporation_id' => (int) $this->settingsService->getSetting('general.moon_owner_corporation_id', 0),
        ];

        if ($type === 'active_theft') {
            $data['new_mining_value'] = (float) $request->input('test_new_mining_value', 10000000);
            $data['formatted_new_mining_value'] = number_format($data['new_mining_value'], 0) . ' ISK';
            $data['activity_count'] = (int) $request->input('test_activity_count', 3);
            $data['last_activity'] = now()->format('Y-m-d H:i:s');
        } elseif ($type === 'incident_resolved') {
            $data['resolved_by'] = 'Diagnostic Test';
            $data['status'] = 'resolved';
        }

        return $data;
    }

    /**
     * Add a timestamped log entry
     */
    protected function addLog(array &$logs, string $level, string $message): void
    {
        $logs[] = [
            'time' => now()->format('H:i:s.v'),
            'level' => $level,
            'message' => $message,
        ];
    }
}
