<?php

namespace MiningManager;

use Seat\Services\AbstractSeatPlugin;
use MiningManager\Console\Commands\ProcessMiningLedgerCommand;
use MiningManager\Console\Commands\ReconcilePersonalMiningCommand;
use MiningManager\Console\Commands\BackfillOreTypeFlagsCommand;
use MiningManager\Console\Commands\CalculateMonthlyTaxesCommand;
use MiningManager\Console\Commands\CalculateMonthlyStatisticsCommand;
use MiningManager\Console\Commands\GenerateTaxInvoicesCommand;
use MiningManager\Console\Commands\UpdateMiningEventsCommand;
use MiningManager\Console\Commands\GenerateReportsCommand;
use MiningManager\Console\Commands\VerifyWalletPaymentsCommand;
use MiningManager\Console\Commands\SendTaxRemindersCommand;
use MiningManager\Console\Commands\SendOutstandingDigestCommand;
use MiningManager\Console\Commands\PluginHealthCommand;
use MiningManager\Console\Commands\UpdateMoonExtractionsCommand;
use MiningManager\Console\Commands\CheckExtractionArrivalsCommand;
use MiningManager\Console\Commands\BackfillExtractionHistoryCommand;
use MiningManager\Console\Commands\BackfillEventRecordsCommand;
use MiningManager\Console\Commands\DetectJackpotsCommand;
use MiningManager\Console\Commands\ScanMoonExtractionEventsCommand;
use MiningManager\Console\Commands\ScanMetenoxCargoFillCommand;
use MiningManager\Console\Commands\ValidateLifecycleIntegrityCommand;
use MiningManager\Console\Commands\InitializeCommand;
use MiningManager\Console\Commands\CachePriceDataCommand;
use MiningManager\Console\Commands\DiagnosePricesCommand;
use MiningManager\Console\Commands\DiagnoseAffiliationCommand;
use MiningManager\Console\Commands\ResolveCharactersCommand;
use MiningManager\Console\Commands\DiagnoseCharacterCommand;
use MiningManager\Console\Commands\DiagnoseMoonExtractionsCommand;
use MiningManager\Console\Commands\DiagnoseTypeIdsCommand;
use MiningManager\Console\Commands\GenerateTestDataCommand;
use MiningManager\Console\Commands\RecalculateExtractionValuesCommand;
use MiningManager\Console\Commands\ArchiveOldExtractionsCommand;
use MiningManager\Console\Commands\BackfillExtractionNotificationsCommand;
use MiningManager\Console\Commands\DetectMoonTheftCommand;
use MiningManager\Console\Commands\MonitorActiveTheftsCommand;
use MiningManager\Console\Commands\FinalizeMonthCommand;
use MiningManager\Console\Commands\UpdateLedgerPricesCommand;
use MiningManager\Console\Commands\UpdateDailySummariesCommand;
use MiningManager\Console\Commands\ImportCharacterMiningCommand;
use MiningManager\Console\Commands\GenerateTaxCodesCommand;
use MiningManager\Console\Commands\BackupDataCommand;
use MiningManager\Console\Commands\RestoreDataCommand;
use MiningManager\Console\Commands\SettingsTransferCommand;
use MiningManager\Database\Seeders\ScheduleSeeder;
use Illuminate\Support\Facades\Event;

class MiningManagerServiceProvider extends AbstractSeatPlugin
{
    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot()
    {
        // Check if routes are cached before loading
        if (!$this->app->routesAreCached()) {
            include __DIR__ . '/Http/routes.php';
        }
        
        $this->loadTranslationsFrom(__DIR__ . '/Resources/lang/', 'mining-manager');
        $this->loadViewsFrom(__DIR__ . '/Resources/views/', 'mining-manager');

        $this->loadMigrationsFrom(__DIR__ . '/Database/migrations/');

        // Register Blade directives for consistent formatting
        \Illuminate\Support\Facades\Blade::directive('isk', function ($expression) {
            return "<?php
                \$__isk_val = (float)($expression);
                if (\$__isk_val >= 1000000000) {
                    echo number_format(\$__isk_val / 1000000000, 2) . 'B ISK';
                } elseif (\$__isk_val >= 1000000) {
                    echo number_format(\$__isk_val / 1000000, 2) . 'M ISK';
                } else {
                    echo number_format(\$__isk_val, 0) . ' ISK';
                }
            ?>";
        });

        // Standard date format: "Jan 15, 2026 14:30"
        \Illuminate\Support\Facades\Blade::directive('miningDate', function ($expression) {
            return "<?php echo ($expression) ? \Carbon\Carbon::parse($expression)->format('M d, Y H:i') : '-'; ?>";
        });

        // Short date format: "Jan 15, 2026"
        \Illuminate\Support\Facades\Blade::directive('miningDateShort', function ($expression) {
            return "<?php echo ($expression) ? \Carbon\Carbon::parse($expression)->format('M d, Y') : '-'; ?>";
        });

        // Decide whether the tax section shows a Balances tab. Done here rather
        // than in each controller because the tab lives in a partial that every
        // tax page includes, and threading one boolean through six actions to
        // hide one link is not worth it.
        $this->registerBalancesTabComposer();

        // Register event listeners
        $this->registerEventListeners();

        // Register Manager Core capability + EventBus subscription for
        // Structure Manager's `structure.alert.*` threat events. No-op if
        // either MC or SM is missing — plugin still works standalone.
        $this->registerCrossPluginStructureAlerts();

        // Mining and tax questions other plugins ask through Manager Core.
        // Unlike the alerts above, they don't need Structure Manager.
        $this->registerMiningQueryCapabilities();

        // Register MM's moon notification handler with Manager Core's ESI
        // fast-poll registry so `MoonminingExtractionStarted` is detected in
        // ~2 min instead of waiting on the corp moon-extraction endpoint's
        // ~30 min cache. Unconditional (queue workers must register it too);
        // no-ops when MC is absent or the operator forced SeAT-native. When
        // active, CheckExtractionArrivalsCommand's extraction_started pass
        // only catches the starts fast-poll did not announce.
        \MiningManager\Integrations\MoonFastPollIntegration::registerHandler();

        // Follow Manager Core's pricing: a market the operator changes on
        // its Pricing Preferences page, and each refresh of that market's
        // prices. Subscribed whenever MC is installed; the handlers decide
        // whether an event is for Mining Manager.
        $this->registerPricingPreferenceSubscription();

        // Idempotently re-register MM's pricing type subscriptions with
        // Manager Core when MC is the chosen provider. Without this,
        // subscriptions only ever happen on the settings-save path, so
        // installing MC AFTER MM (a common ops sequence) leaves MC's
        // scheduler with zero MM type IDs to fetch. No-op when MC is
        // absent, when the chosen provider isn't 'manager-core', or when
        // anything throws — the plugin continues to function standalone.
        $this->registerCrossPluginPricingSubscription();

        // Tells Manager Core which build runs here, in every process. Guarded
        // on Ecosystem itself, which a Manager Core older than 1.2.1 lacks.
        if (class_exists(\ManagerCore\Ecosystem::class)) {
            \ManagerCore\Ecosystem::announce('mining-manager');
        }

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                ProcessMiningLedgerCommand::class,
                ReconcilePersonalMiningCommand::class,
                BackfillOreTypeFlagsCommand::class,
                CalculateMonthlyTaxesCommand::class,
                CalculateMonthlyStatisticsCommand::class,
                GenerateTaxInvoicesCommand::class,
                UpdateMiningEventsCommand::class,
                GenerateReportsCommand::class,
                VerifyWalletPaymentsCommand::class,
                SendTaxRemindersCommand::class,
                SendOutstandingDigestCommand::class,
                PluginHealthCommand::class,
                UpdateMoonExtractionsCommand::class,
                CheckExtractionArrivalsCommand::class,
                DetectJackpotsCommand::class,
                ScanMoonExtractionEventsCommand::class,
                ScanMetenoxCargoFillCommand::class,
                ValidateLifecycleIntegrityCommand::class,
                CachePriceDataCommand::class,
                DiagnosePricesCommand::class,
                DiagnoseAffiliationCommand::class,
                ResolveCharactersCommand::class,
                DiagnoseCharacterCommand::class,
                DiagnoseMoonExtractionsCommand::class,
                DiagnoseTypeIdsCommand::class,
                GenerateTestDataCommand::class,
                RecalculateExtractionValuesCommand::class,
                ArchiveOldExtractionsCommand::class,
                BackfillExtractionNotificationsCommand::class,
                BackfillExtractionHistoryCommand::class,
                BackfillEventRecordsCommand::class,
                DetectMoonTheftCommand::class,
                MonitorActiveTheftsCommand::class,
                FinalizeMonthCommand::class,
                UpdateLedgerPricesCommand::class,
                UpdateDailySummariesCommand::class,
                ImportCharacterMiningCommand::class,
                GenerateTaxCodesCommand::class,
                InitializeCommand::class,
                BackupDataCommand::class,
                RestoreDataCommand::class,
                SettingsTransferCommand::class,
            ]);
        }

        // Add publications
        $this->add_publications();
    }

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
        // Register sidebar configuration (SeAT 5.x method)
        $this->mergeConfigFrom(
            __DIR__ . '/Config/Menu/package.sidebar.php',
            'package.sidebar'
        );

        // Register permissions - FIXED: Use correct file in Permissions subfolder
        // SeAT v5 expects permissions to be in /Config/Permissions/ folder
        $this->registerPermissions(
            __DIR__ . '/Config/Permissions/mining-manager.permissions.php',
            'mining-manager'
        );

        // Register config
        $this->mergeConfigFrom(
            __DIR__ . '/Config/mining-manager.config.php',
            'mining-manager'
        );

        // Register service singletons for consistent state across the request lifecycle
        // SettingsManagerService holds activeCorporationId state, so must be singleton
        $this->app->singleton(
            \MiningManager\Services\Configuration\SettingsManagerService::class
        );

        // Shared so the controller, the wallet service and the tax calculator
        // all talk to the same allocator, and therefore the same corporation
        // context, within a request.
        $this->app->singleton(
            \MiningManager\Services\Tax\PaymentAllocationService::class
        );

        // Shared so the in-progress notice on a page sees the characters the
        // controllers asked for while building it.
        $this->app->singleton(
            \MiningManager\Services\Character\AffiliationResolutionService::class
        );

        // Names one request or one queued job has looked up, so a page names
        // everything it shows in one batch, and a long-running worker never
        // carries yesterday's names into today's jobs.
        $this->app->scoped(
            \MiningManager\Services\Character\CharacterNames::class
        );

        // Who mines for a corporation, worked out once a request.
        $this->app->scoped(
            \MiningManager\Services\Character\CorporationMembers::class
        );

        $this->app->singleton(
            \MiningManager\Services\Pricing\PriceProviderService::class
        );

        $this->app->singleton(
            \MiningManager\Services\Pricing\MarketDataService::class
        );

        $this->app->singleton(
            \MiningManager\Services\Pricing\OreValuationService::class
        );

        // Add database seeders
        $this->add_database_seeders();
    }

    /**
     * Show the Balances tab only when it would have something to say.
     *
     * Either someone is already holding a balance, or upfront payments are
     * switched on and members could start creating one. On a fresh install with
     * neither, an empty tab just looks broken.
     *
     * The visibility query is cached briefly: this runs on every tax page load,
     * and the answer changes rarely.
     */
    private function registerBalancesTabComposer(): void
    {
        \Illuminate\Support\Facades\View::composer(
            'mining-manager::taxes.partials.tab-navigation',
            function ($view) {
                $visible = false;

                try {
                    $visible = \Illuminate\Support\Facades\Cache::remember(
                        'mining_manager_balances_tab_visible',
                        300,
                        function () {
                            if (\MiningManager\Models\PaymentCredit::where('remaining', '>', 0)->exists()) {
                                return true;
                            }

                            $settings = app(\MiningManager\Services\Configuration\SettingsManagerService::class);

                            return (bool) ($settings->getFeatureFlags()['enable_upfront_payments'] ?? false);
                        }
                    );
                } catch (\Exception $e) {
                    // Before migrations have run the table does not exist yet.
                    // A missing tab is a better failure than a broken tax page.
                    $visible = false;
                }

                $view->with('balancesTabVisible', $visible);
            }
        );
    }

    /**
     * Hooks into SeAT's own jobs and events.
     *
     * Nothing is registered here any more. The hooks this used to hold were
     * bound to names SeAT never uses, so none of them ever ran, and a scheduled
     * command covers each one. The notes stay so they do not come back as they
     * were.
     *
     * @return void
     */
    private function registerEventListeners()
    {
        // Personal mining is imported by mining-manager:import-character-mining
        // on its schedule. There used to be a Queue::after hook here that queued
        // an import each time SeAT finished a character's mining job, but it
        // matched Seat\Eveapi\Jobs\Character\Industry\Mining and the job is
        // Seat\Eveapi\Jobs\Industry\Character\Mining, so it never fired once.
        // Removed rather than repointed. It asked for seven days, and the
        // scheduled run keeps to two so that mining which has already been
        // billed, and its daily summaries, stay as they were. Every import run
        // also takes the same lock, so one queued per character would mostly
        // skip and could make the scheduled run skip too.

        // Tax payments are matched by mining-manager:verify-payments on its
        // schedule. There used to be a listener bound to
        // Seat\Eveapi\Events\CharacterWalletJournalUpdated here, but SeAT has
        // no such event, so it never fired once. It also read the character
        // wallet journal, which is the wrong side of a donation. Removed
        // rather than repointed: the corp journal is what the scheduled run
        // reads, and there is no SeAT event for that either.
    }

    /**
     * Register Mining Manager as a subscriber to Structure Manager's
     * `structure.alert.*` events via Manager Core's EventBus. Powers the
     * extraction_at_risk + extraction_lost notifications.
     *
     * No-op if either Manager Core or Structure Manager is missing —
     * Mining Manager continues to function standalone; the relevant
     * notification toggles in settings/webhooks just grey out with a
     * banner so users know what's required.
     *
     * Idempotent: registerCapability is per-request (in-memory), subscribe
     * is persistent via updateOrCreate so repeated boots don't duplicate.
     *
     * @return void
     */
    private function registerCrossPluginStructureAlerts()
    {
        if (!class_exists('ManagerCore\\Services\\PluginBridge')
            || !class_exists('ManagerCore\\Services\\EventBus')
            || !class_exists('StructureManager\\Helpers\\FuelCalculator')) {
            // Silent no-op — not an error, just means the feature isn't available
            return;
        }

        try {
            $bridge = $this->app->make(\ManagerCore\Services\PluginBridge::class);

            // Note: previously called bridge.requireMinimumVersion('1.0.0')
            // here as a diagnostic warning. Removed because the check has no
            // signal — MC starts at 1.0.0, no older version exists, so the
            // check always passes. The class_exists() guard at the top of
            // this method is the real "is MC available?" gate. MC's
            // bridge.requireMinimumVersion capability is still registered
            // for any future major-rework scenario where it becomes useful.

            // Expose our handler as a PluginBridge capability so MC's
            // EventBus can dispatch to it via the standard capability
            // resolution path. Handler is resolved via service container
            // (auto-wires NotificationService dep).
            $bridge->registerCapability(
                'mining-manager',
                'structure.notify_alert',
                function (string $eventName, string $publisher, array $payload) {
                    $handler = $this->app->make(\MiningManager\Services\Structure\StructureAlertHandler::class);
                    $handler->handle($eventName, $publisher, $payload);
                }
            );

            // Metenox drill cargo readout — exposed for cross-plugin use so
            // Structure Manager (or future consumers) can render the moon-ore
            // sitting in a Metenox's MoonMaterialBay on its structure detail
            // page without having to round-trip through MM's UI.
            //
            // Contract: $structureId is the Metenox's structure_id.
            // Returns array<int,int> mapping type_id => quantity for every
            // moon ore stack in the bay. Returns:
            //   - []     when the structure is a known Metenox but the bay
            //            is empty (caller can distinguish "drill just pulled"
            //            from "unknown structure")
            //   - null   when the structure is not a Metenox (type_id != 81826)
            //            or doesn't exist in corporation_structures at all
            //
            // No corp permission gate here — capability resolution is
            // peer-plugin level. The caller is expected to enforce its own
            // visibility before invoking (the same way HR's tax-status
            // capability call assumes HR's middleware vetted the request).
            $bridge->registerCapability(
                'mining-manager',
                'mining.metenox.cargoSnapshot',
                function (int $structureId): ?array {
                    try {
                        return $this->app
                            ->make(\MiningManager\Services\Moon\MetenoxCargoService::class)
                            ->cargoSnapshot($structureId);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning(
                            '[MM] mining.metenox.cargoSnapshot failed',
                            ['structure_id' => $structureId, 'error' => $e->getMessage()]
                        );
                        return null;
                    }
                }
            );

            // Persistent subscription — survives restarts. updateOrCreate
            // semantics so repeated boots are safe.
            $eventBus = $this->app->make(\ManagerCore\Services\EventBus::class);
            $eventBus->subscribe(
                'mining-manager',
                'structure.alert.*',
                'structure.notify_alert',
                [
                    'queued' => false,    // Sync dispatch — event volume is tiny (per-structure poll)
                    'priority' => 10,     // Above default 0; threat alerts should fire early
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                '[MM] Cross-plugin structure alert subscription failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * Read-only questions other plugins can ask Mining Manager about a
     * character's mining and tax, a player's moon mining, and each refinery's
     * miners and chunk, answered as small arrays with stable field names so
     * the tables behind them can change.
     *
     * They read only Mining Manager's own tables, so Manager Core is all they
     * need.
     *
     * @return void
     */
    private function registerMiningQueryCapabilities()
    {
        if (!class_exists('ManagerCore\\Services\\PluginBridge')) {
            return;
        }

        try {
            $bridge = $this->app->make(\ManagerCore\Services\PluginBridge::class);

            $bridge->registerCapability(
                'mining-manager',
                'mining.getCharacterTaxStatus',
                function (int $characterId, ?string $period = null): ?array {
                    try {
                        $query = \MiningManager\Models\MiningTax::where('character_id', $characterId);
                        if ($period !== null) {
                            // Accept 'YYYY-MM' or 'YYYY-MM-DD' or any string Carbon can parse;
                            // store by canonical first-of-month for the comparison.
                            try {
                                $monthDate = \Carbon\Carbon::parse($period)->startOfMonth()->toDateString();
                                $query->whereDate('month', $monthDate);
                            } catch (\Throwable $e) {
                                $query->where('month', $period); // fallback to literal match
                            }
                        } else {
                            $query->orderBy('period_end', 'desc');
                        }
                        $tax = $query->first();
                        if (!$tax) {
                            return null;
                        }
                        return [
                            'character_id' => (int) $tax->character_id,
                            'period'       => optional($tax->month)->toDateString(),
                            'period_start' => optional($tax->period_start)->toDateString(),
                            'period_end'   => optional($tax->period_end)->toDateString(),
                            'amount_owed'  => (float) $tax->amount_owed,
                            'amount_paid'  => (float) $tax->amount_paid,
                            // Owed less paid is wrong once part of a bill is waived.
                            'outstanding'  => $tax->getRemainingBalance(),
                            'status'       => $tax->status,
                            'due_date'     => optional($tax->due_date)->toDateString(),
                        ];
                    } catch (\Throwable $e) {
                        return null;
                    }
                }
            );

            $bridge->registerCapability(
                'mining-manager',
                'mining.getCharacterRecentMining',
                function (int $characterId, int $daysBack = 30): array {
                    try {
                        $cutoff = now()->subDays(max(1, min(365, $daysBack)));
                        $row = \MiningManager\Models\MiningLedger::where('character_id', $characterId)
                            ->where('date', '>=', $cutoff->toDateString())
                            ->selectRaw('SUM(quantity) as total_quantity, SUM(total_value) as total_isk_value, COUNT(DISTINCT date) as session_days')
                            ->first();
                        return [
                            'character_id'    => $characterId,
                            'days_back'       => (int) $daysBack,
                            'since'           => $cutoff->toDateString(),
                            'total_quantity'  => (int) ($row->total_quantity ?? 0),
                            'total_isk_value' => (float) ($row->total_isk_value ?? 0),
                            'session_days'    => (int) ($row->session_days ?? 0),
                        ];
                    } catch (\Throwable $e) {
                        return [
                            'character_id' => $characterId,
                            'days_back'    => (int) $daysBack,
                            'error'        => 'unavailable',
                        ];
                    }
                }
            );

            // Moon mining for one player: pass every character of theirs.
            $bridge->registerCapability(
                'mining-manager',
                'mining.getCharacterMoonMining',
                function ($characterIds, int $daysBack = 30): array {
                    try {
                        return \MiningManager\Integrations\MoonQueries::characterMoonMining($characterIds, $daysBack);
                    } catch (\Throwable $e) {
                        return ['days_back' => $daysBack, 'error' => 'unavailable'];
                    }
                }
            );

            $bridge->registerCapability(
                'mining-manager',
                'mining.getRefineryMiners',
                function ($structureIds, int $daysBack = 30): array {
                    try {
                        return \MiningManager\Integrations\MoonQueries::refineryMiners($structureIds, $daysBack);
                    } catch (\Throwable $e) {
                        return ['days_back' => $daysBack, 'error' => 'unavailable'];
                    }
                }
            );

            $bridge->registerCapability(
                'mining-manager',
                'mining.getRefineryChunkState',
                function ($structureIds): array {
                    try {
                        return \MiningManager\Integrations\MoonQueries::refineryChunkState($structureIds);
                    } catch (\Throwable $e) {
                        return ['error' => 'unavailable'];
                    }
                }
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                '[MM] Registering the mining query capabilities failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * Subscribe to MC's `pricing.preference_changed`, so a market the
     * operator changes on MC's Pricing Preferences page is subscribed and
     * fetched there at once, and to `pricing.market_refreshed`, so Mining
     * Manager copies a market's prices as soon as MC has fetched them
     * rather than at its own next scheduled refresh.
     *
     * Subscribed unconditionally when MC is installed — the
     * PricingPreferenceChangedHandler filters internally for events whose
     * plugin_key payload field equals 'mining-manager'. This keeps the
     * subscription wired even when MM is currently using a non-MC provider
     * (Fuzzwork etc.), so a later operator switch to MC takes effect
     * without requiring a container restart.
     *
     * Persistence: EventBus::subscribe is updateOrCreate keyed on
     * (subscriber_plugin, event_pattern), safe to run on every boot.
     *
     * Failure mode: any exception is caught and logged at warning. No-op
     * gracefully — worst case operator sees stale prices until next
     * scheduled refresh.
     */
    private function registerPricingPreferenceSubscription()
    {
        if (!class_exists('ManagerCore\\Services\\PluginBridge')
            || !class_exists('ManagerCore\\Services\\EventBus')) {
            return;
        }

        try {
            $bridge = $this->app->make(\ManagerCore\Services\PluginBridge::class);

            // Register the handler as a PluginBridge capability so MC's
            // EventBus can dispatch to it via the standard capability
            // resolution path. The closure is a one-line bounce into the
            // PricingPreferenceChangedHandler service-container binding so
            // the handler stays testable in isolation.
            $bridge->registerCapability(
                'mining-manager',
                'pricing.preference_changed_handler',
                function (string $eventName, string $publisher, array $payload) {
                    $handler = $this->app->make(\MiningManager\Services\Pricing\PricingPreferenceChangedHandler::class);
                    $handler->handle($eventName, $publisher, $payload);
                }
            );

            // Persistent subscription — survives restarts. updateOrCreate
            // semantics so repeated boots are safe.
            $eventBus = $this->app->make(\ManagerCore\Services\EventBus::class);
            $eventBus->subscribe(
                'mining-manager',
                'pricing.preference_changed',
                'pricing.preference_changed_handler',
                [
                    'queued' => false,    // Sync dispatch: it only re-points a subscription
                    'priority' => 5,
                ]
            );

            // Manager Core saying a market's prices are in. Queued, because
            // the copy that follows can be a live fetch through Manager Core
            // when a provider override is set, and that takes a while.
            $bridge->registerCapability(
                'mining-manager',
                'pricing.market_refreshed_handler',
                function (string $eventName, string $publisher, array $payload) {
                    $this->app->make(\MiningManager\Services\Pricing\MarketRefreshedHandler::class)
                        ->handle($eventName, $publisher, $payload);
                }
            );

            $eventBus->subscribe(
                'mining-manager',
                'pricing.market_refreshed',
                'pricing.market_refreshed_handler',
                [
                    'queued' => true,
                    'timeout_seconds' => 300,
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                '[MM] pricing.preference_changed subscription failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * Boot-time idempotent re-subscribe of MM's mining-related type IDs to
     * Manager Core's pricing service.
     *
     * Why this is needed:
     *
     *   If the only caller of `subscribeToManagerCore()` were
     *   `SettingsController::updatePricing()` — i.e. the admin clicking
     *   "Save" on the pricing tab with provider=manager-core — then:
     *
     *     - Installing MC AFTER MM was already configured with provider=
     *       manager-core left MC with zero MM subscriptions. MC's
     *       update-prices cron had nothing to fetch for moon ores / fuel
     *       / ice, and MM's reads from `manager_core_market_prices` came
     *       back empty (cascading to all-zero prices in tax invoices,
     *       payouts, ledger valuations).
     *
     *     - Restoring MC's database from a backup older than the last
     *       MM settings-save silently dropped the subscription rows
     *       and the same failure mode kicked in.
     *
     *   Now: every boot, if MC is installed AND the configured provider is
     *   'manager-core', we call `subscribeToManagerCore` with
     *   `$immediateRefresh = false`. The MC-side persistence is
     *   `updateOrCreate` keyed on (plugin_name, type_id, market) so this is
     *   safe to run on every request — duplicate inserts can't happen, and
     *   the cost is one DB write per type per boot which is negligible.
     *
     * Why $immediateRefresh = false here specifically:
     *
     *   With true, MC synchronously fetches prices for any newly-subscribed
     *   types at the moment the registerTypes call returns. For the boot
     *   path (every PHP-FPM request that touches the plugin), that would
     *   mean N synchronous HTTP calls to ESI on every page load. We pick
     *   up new prices via MC's existing 4-hourly `manager-core:update-prices`
     *   cron instead. The settings-save path keeps `$immediateRefresh = true`
     *   so admins clicking "Save" get prices populated by the time the
     *   pricing tab reloads.
     *
     * Failure mode: any exception is caught and logged at warning. The
     * plugin continues to function — the worst case is that we fall back
     * to whichever provider the user has Jita-fallback configured for
     * (typically Fuzzwork or SeAT's own market_prices table).
     *
     * @return void
     */
    private function registerCrossPluginPricingSubscription()
    {
        if (!class_exists('ManagerCore\\Services\\PricingService')) {
            return;
        }

        try {
            $settingsService = $this->app->make(\MiningManager\Services\Configuration\SettingsManagerService::class);
            $pricingSettings = $settingsService->getPricingSettings();

            $provider = $pricingSettings['price_provider'] ?? null;
            if ($provider !== \MiningManager\Services\Pricing\PriceProviderService::PROVIDER_MANAGER_CORE) {
                // Not using MC for pricing — nothing to re-subscribe.
                return;
            }

            $market = $pricingSettings['manager_core_market'] ?? 'jita';

            // Pre-compute a stable signature of "what we'd subscribe right
            // now" and short-circuit when the MC table already matches.
            //
            // Without it, this method would call subscribeToManagerCore on
            // EVERY boot (every PHP-FPM request), UPSERTing hundreds of rows
            // into manager_core_type_subscriptions every single time.
            // Even with $immediateRefresh=false (so MC doesn't dispatch a
            // refresh job), that's N row-existence DB writes per request
            // — 50-300ms of extra work for active corps with config-tab
            // loads, dashboard loads, every "view my taxes" page, etc.
            //
            // Now: signature is `<market>:<count>:<hash of typeIds>`. If
            // the cached signature matches what's already in the DB,
            // skip the per-row UPSERT entirely. Re-validates once per
            // hour (Cache TTL) so stale-cache risk is bounded — if MC's
            // table got reset or a registry change shipped that changed
            // the typeId list, the next run after the cache window will
            // re-subscribe naturally.
            $typeIds = \MiningManager\Services\TypeIdRegistry::getTypeIdsByCategory('all');
            $signature = $market . ':' . count($typeIds) . ':' . md5(implode(',', $typeIds));
            $cacheKey = 'mining-manager:mc-subscription-signature';

            if (\Illuminate\Support\Facades\Cache::get($cacheKey) === $signature) {
                // Signature cached and matches → MC table is in sync,
                // no work to do. Cheapest fast-path on every request.
                return;
            }

            // Defensive: also verify the actual count matches what we'd
            // expect, in case MC's table got reset since we cached. This
            // catches the "operator wiped MC and reinstalled with empty
            // table" scenario without waiting an hour for the cache TTL.
            $actualCount = \Illuminate\Support\Facades\DB::table('manager_core_type_subscriptions')
                ->where('plugin_name', 'mining-manager')
                ->where('market', $market)
                ->count();

            if ($actualCount === count($typeIds)) {
                // Counts match — assume the rows are in sync (we don't
                // hash every row's typeId on every request; the upstream
                // signature check + the periodic full re-subscribe via
                // the settings save path catch any drift).
                \Illuminate\Support\Facades\Cache::put($cacheKey, $signature, 3600);
                return;
            }

            // Drift detected (or first boot after install) — do the full
            // subscribe and cache the signature for the next hour.
            $priceProvider = $this->app->make(\MiningManager\Services\Pricing\PriceProviderService::class);
            $priceProvider->subscribeToManagerCore($market, false); // false = no synchronous refresh

            // Also seed MM's pricing preference into MC's
            // manager_core_pricing_preferences table. The preference is the
            // single source of truth for "what market + price_type does MM
            // want" — the operator changes it in MC's Pricing Preferences
            // page and MM's reads (CachePriceDataCommand) honor the change
            // automatically.
            //
            // pricing.registerPreference is registerDefault on the MC side
            // — it respects admin_overridden=true so operator edits never
            // get trampled by this boot-time call. The price_type comes
            // from MM's existing local setting so an install that was
            // configured with 'buy' before this code shipped doesn't
            // silently switch to 'sell'.
            try {
                if (class_exists(\ManagerCore\Services\PluginBridge::class)) {
                    $priceType = $pricingSettings['local_price_type'] ?? 'sell';
                    $bridge = $this->app->make(\ManagerCore\Services\PluginBridge::class);
                    $bridge->call(
                        'ManagerCore',
                        'pricing.registerPreference',
                        'mining-manager',
                        $market,
                        $priceType,
                        'Mining Manager — tax + payout calculations'
                    );
                }
            } catch (\Throwable $prefEx) {
                // Older MC version that doesn't have registerPreference, or
                // bridge call failed for some other reason. Not fatal —
                // operator can manually configure via MC's Pricing
                // Preferences page.
                \Illuminate\Support\Facades\Log::warning(
                    '[MM] Boot-time MC preference seeding failed: ' . $prefEx->getMessage()
                );
            }

            \Illuminate\Support\Facades\Cache::put($cacheKey, $signature, 3600);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                '[MM] Boot-time MC pricing subscription failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * Add content which must be published.
     */
    private function add_publications()
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/Config/mining-manager.config.php' => config_path('mining-manager.php'),
        ], ['config', 'seat']);
        
        // Publish assets
        $this->publishes([
            __DIR__ . '/Resources/assets' => public_path('vendor/mining-manager'),
        ], ['public', 'seat']);
    }

    /**
     * Register database seeders
     */
    private function add_database_seeders()
    {
        $this->registerDatabaseSeeders([
            ScheduleSeeder::class,
        ]);
    }

    /**
     * Get the plugin name.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'Mining Manager';
    }

    /**
     * Get the plugin repository URL.
     *
     * @return string
     */
    public function getPackageRepositoryUrl(): string
    {
        return 'https://github.com/MattFalahe/mining-manager';
    }

    /**
     * Get the packagist package name.
     *
     * @return string
     */
    public function getPackagistPackageName(): string
    {
        return 'mining-manager';
    }

    /**
     * Get the packagist vendor name.
     *
     * @return string
     */
    public function getPackagistVendorName(): string
    {
        return 'mattfalahe';
    }
}
