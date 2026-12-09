<?php

namespace MiningManager\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use MiningManager\Models\MiningLedger;
use MiningManager\Models\MoonExtraction;
use MiningManager\Services\Moon\MoonDrillingRigs;
use MiningManager\Models\CorporationObserverMining;
use MiningManager\Services\Pricing\PriceProviderService;
use MiningManager\Services\Pricing\OreValuationService;
use MiningManager\Services\Configuration\SettingsManagerService;
use MiningManager\Services\TypeIdRegistry;
use MiningManager\Services\Tax\ClassificationEpoch;
use MiningManager\Services\Tax\InvoiceCoverage;
use MiningManager\Services\Ledger\LateMining;
use MiningManager\Http\Controllers\DashboardController;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use MiningManager\Services\OreClassifier;
use MiningManager\Services\Structure\StructureTransfers;
use Seat\Eveapi\Models\Universe\UniverseStructure;

class ProcessMiningLedgerCommand extends Command
{
    protected $signature = 'mining-manager:process-ledger
                            {--observer_id= : Process specific observer/structure}
                            {--character_id= : Process specific character ID}
                            {--days=30 : Number of days to process}
                            {--recalculate : Recalculate prices and taxes for existing entries}';

    protected $description = 'Process corporation observer mining data for COMPLETE moon mining tracking';

    public function handle()
    {
        $lock = Cache::lock('mining-manager:process-ledger', 900);
        if (!$lock->get()) {
            $this->warn('Another instance of this command is already running. Skipping.');
            return self::SUCCESS;
        }

        try {
        // Check feature flag
        $settingsService = app(SettingsManagerService::class);
        $features = $settingsService->getFeatureFlags();
        if (!($features['auto_process_ledger'] ?? true)) {
            $this->info('Feature disabled in settings. Skipping.');
            return Command::SUCCESS;
        }

        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║   Mining Manager - Corporation Observer Processing         ║');
        $this->info('║   Tracking ALL miners at your structures - not just SeAT!  ║');
        $this->info('╚════════════════════════════════════════════════════════════╝');
        $this->line('');

        $observerId = $this->option('observer_id');
        $characterId = $this->option('character_id');
        $days = $this->option('days');
        $recalculate = $this->option('recalculate');
        $cutoffDate = Carbon::now()->subDays($days);

        // Refineries that changed hands. The mining up to each transfer that
        // the refinery never reported is settled from the pilots' own ledgers
        // (see StructureTransfers) and taxed below with the refinery's reports.
        $transfers = app(StructureTransfers::class);
        try {
            $settledNow = $transfers->settleDue();
            if ($settledNow > 0) {
                $this->info('🔁 Settled ' . number_format($settledNow) . ' units mined at refineries before they changed hands');
            }
        } catch (\Throwable $e) {
            Log::warning('Mining Manager: settling refineries that changed hands failed: ' . $e->getMessage());
        }
        $settledMining = $transfers->settledMining($cutoffDate);
        $settledSeen = [];

        // Use corporation settings for tax rates (per structure-owner corporation)
        $settingsService = app(SettingsManagerService::class);
        $this->info("💰 Tax rates: per structure-owner corporation from settings (multi-corp support)");

        // Build query for observer data (eager-load observer for corporation_id resolution)
        $query = CorporationObserverMining::with(['character', 'type', 'structure', 'observer'])
            ->where('last_updated', '>=', $cutoffDate);

        if ($observerId) {
            $query->where('observer_id', $observerId);
            $this->info("🔍 Processing observer ID: {$observerId}");
        } else {
            $this->info("🔍 Processing ALL corporation observers");
        }

        if ($characterId) {
            $query->where('character_id', $characterId);
            $this->info("👤 Filtering for character ID: {$characterId}");
        }

        $totalEntries = $query->count();

        if ($totalEntries === 0 && !$settledMining) {
            $this->warn('⚠️  No observer mining data found for the specified criteria.');
            $this->line('');
            $this->info('Make sure:');
            $this->info('  • Your corporation has structures with mining observers');
            $this->info('  • SeAT has fetched recent observer data');
            $this->info('  • Mining activity has occurred at your structures');
            return Command::SUCCESS;
        }

        $this->info("📊 Found {$totalEntries} observer mining entries");
        $this->line('');

        // Check price cache freshness before processing
        try {
            $priceService = app(PriceProviderService::class);
            // Spot-check a common ore type (Veldspar = 1230) for cache freshness
            $regionId = (int) $settingsService->getSetting('general.default_region_id', 10000002);
            if (!$priceService->isCacheFresh(1230, $regionId)) {
                $this->warn('⚠️  Price cache is STALE — prices may be outdated. Run mining-manager:cache-prices first.');
                Log::warning('Mining Manager: ProcessMiningLedgerCommand running with stale price cache');
            } else {
                $this->info('✅ Price cache is fresh');
            }
        } catch (\Exception $e) {
            $this->warn('⚠️  Could not verify price cache freshness: ' . $e->getMessage());
        }
        $this->line('');

        $processed = 0;
        $updated = 0;
        $billedSkips = 0;
        $lateArrivals = 0;
        $skipped = 0;
        $errors = 0;

        // Track unique observers, miners, quantities for summary
        $uniqueObserverIds = collect();
        $uniqueCharacterIds = collect();
        $totalQuantity = 0;
        $touchedPairsMap = collect();
        $jackpotCheckEntries = collect();

        // Get distinct observer count for display
        $observerCount = (clone $query)->distinct('observer_id')->count('observer_id');
        $this->info("🏗️  Processing {$observerCount} structures");
        $this->line('');

        $progressBar = $this->output->createProgressBar($totalEntries);
        $progressBar->start();

        // No outer DB::beginTransaction.
        //
        // Do NOT wrap the chunk loop in a single transaction. For active corps
        // that's tens of thousands of observer records — it would hold
        // row-level locks on `mining_ledger` for minutes. With Cache::lock=900s on this command and ESI
        // refreshes happening on their own schedules, any concurrent writer
        // (the import-character-mining cron at :20/:50 vs this one at :15/:45,
        // or the dashboard's auto-refresh queries) could hit MySQL's
        // innodb_lock_wait_timeout (default 50s) and fail with confusing
        // deadlock errors.
        //
        // The inner per-entry work is naturally idempotent:
        //   - `MiningLedger::updateOrCreate` is the canonical Eloquent
        //     idempotent insert/update.
        //   - `$existing->update` only fires when the observer quantity
        //     grows (cumulative semantics) or `--recalculate` is set.
        //   - The personal-ESI dedup (`$personalDupe->update/delete`) is
        //     idempotent on its own.
        //
        // A partial failure mid-chunk leaves the DB consistent: the rows
        // that did update have valid data, the rows that didn't get picked
        // up by the next cron run (every 30min). The inner try/catch on
        // line ~286 already handles per-entry failures by incrementing
        // $errors and continuing.
        //
        // The fatal-error catch block at the bottom is preserved (without
        // the now-meaningless DB::rollBack) so a crashing chunk callback
        // still cleanly releases the Cache::lock and reports the error.
        //
        // Capture the singleton's active corp BEFORE the loop so we can
        // restore it in `finally` regardless of how this method exits.
        // Without this, the loop's setActiveCorporation calls leak context to
        // the next caller in the same PHP process — invisible on web
        // requests (each request gets a fresh container) but real on
        // queue workers (Laravel's persistent worker reuses the process
        // across many jobs sequentially).
        $previousActiveCorp = $settingsService->getActiveCorporation();
        $summaries = app(\MiningManager\Services\Ledger\LedgerSummaryService::class);
        try {
            // Process entries in chunks, grouped by observer within each chunk.
            // A refinery has many reports, and a sort left with ties is free to
            // order them differently for each page, so without the id a run
            // reads some reports twice and never reaches others.
            $processChunk = function ($chunk) use (
                $settingsService, $summaries, $recalculate, $cutoffDate, $settledMining,
                &$processed, &$updated, &$skipped, &$errors,
                &$uniqueObserverIds, &$uniqueCharacterIds, &$totalQuantity,
                &$touchedPairsMap, &$jackpotCheckEntries, &$billedSkips, &$lateArrivals,
                &$settledSeen, $progressBar
            ) {
            // By refinery and by the corporation that read each report, which
            // is the corporation that owned the refinery when it reported.
            $byObserver = $chunk->groupBy(fn ($entry) => $entry->observer_id . '|' . $entry->corporation_id);

            foreach ($byObserver as $obsId => $entries) {
                // Resolve structure owner corporation from observer relationship
                $structureCorpId = $entries->first()->corporation_id; // via getCorporationIdAttribute accessor

                // Switch settings context to this structure owner's corporation
                if ($structureCorpId) {
                    $settingsService->setActiveCorporation((int) $structureCorpId);
                } else {
                    $settingsService->setActiveCorporation(null);
                }
                $taxSelector = $settingsService->getTaxSelector();

                foreach ($entries as $entry) {
                // Event ore, quest ore and Mutanite never enter the ledger.
                // Observer data comes from moon drilling and should not carry
                // any, but both import paths make the same check so they cannot
                // drift apart.
                if (OreClassifier::isIgnored((int) $entry->type_id)) {
                    $progressBar->advance();
                    continue;
                }

                // A refinery that changed hands reports at least what the
                // pilots' own ledgers showed up to the transfer, settled by
                // StructureTransfers, where its report came to less.
                $settledKey = $entry->observer_id . '|' . $entry->character_id . '|'
                    . Carbon::parse($entry->last_updated)->toDateString() . '|' . $entry->type_id;
                if (isset($settledMining[$settledKey]) && !isset($settledSeen[$settledKey])
                    && (int) $settledMining[$settledKey]->corporation_id === (int) $entry->corporation_id) {
                    $entry->quantity = max((int) $entry->quantity, $settledMining[$settledKey]->quantity);
                    $settledSeen[$settledKey] = true;
                }

                // Track aggregates for summary
                $uniqueObserverIds->push($entry->observer_id);
                $uniqueCharacterIds->push($entry->character_id);
                $totalQuantity += $entry->quantity;

                // Track for daily summary generation
                $pairKey = $entry->character_id . '|' . Carbon::parse($entry->last_updated)->toDateString();
                if (!$touchedPairsMap->has($pairKey)) {
                    $touchedPairsMap->put($pairKey, [
                        'character_id' => $entry->character_id,
                        'date' => Carbon::parse($entry->last_updated)->toDateString(),
                    ]);
                }

                // Collect jackpot-relevant entries (moon ores only, lightweight)
                if (\MiningManager\Services\TypeIdRegistry::isMoonOre($entry->type_id)) {
                    $jackpotCheckEntries->push($entry);
                }
                try {
                    // Get structure's solar system
                    $solarSystemId = $entry->structure->solar_system_id ?? null;

                    // Calculate ore values using OreValuationService (daily session pricing)
                    $valuationService = app(OreValuationService::class);
                    $values = $valuationService->calculateOreValue($entry->type_id, $entry->quantity, ['mining_date' => $entry->last_updated]);

                    $unitPrice = $values['unit_price'] ?? 0;
                    $oreValue = $values['ore_value'] ?? 0;
                    $mineralValue = $values['mineral_value'] ?? 0;
                    $totalValue = $values['total_value'] ?? 0;

                    // Classify ore type (must be before tax rate lookup)
                    $isMoonOre = TypeIdRegistry::isMoonOre($entry->type_id);
                    $isIce = TypeIdRegistry::isIce($entry->type_id);
                    $isGas = TypeIdRegistry::isGas($entry->type_id);
                    $isAbyssal = OreClassifier::isAbyssal($entry->type_id);
                    $isTriglavian = TypeIdRegistry::isTriglavianOre($entry->type_id);
                    $oreCategory = $this->classifyOreCategory($entry->type_id);

                    // The rate the daily summaries charge this row. Days taxed
                    // before tax profiles keep the structure owner's settings.
                    $taxRate = $summaries->profileRateFor(
                        (int) $entry->character_id,
                        Carbon::parse($entry->last_updated),
                        (int) $entry->type_id,
                        $structureCorpId ? (int) $structureCorpId : null
                    ) ?? $this->getTaxRateFromSettings($settingsService, $entry->type_id, $isMoonOre, $isIce, $isGas, $isAbyssal, $isTriglavian, $taxSelector, $structureCorpId);
                    $taxAmount = $totalValue * ($taxRate / 100);

                    // Prepare data
                    $data = [
                        'quantity' => $entry->quantity,
                        'solar_system_id' => $solarSystemId,
                        'unit_price' => $unitPrice,
                        'ore_value' => $oreValue,
                        'mineral_value' => $mineralValue,
                        'total_value' => $totalValue,
                        'tax_rate' => $taxRate,
                        'tax_amount' => $taxAmount,
                        'ore_type' => $oreCategory,
                        'corporation_id' => $structureCorpId,
                        'is_taxable' => true,
                        'is_moon_ore' => $isMoonOre,
                        'is_ice' => $isIce,
                        'is_gas' => $isGas,
                        'is_abyssal' => $isAbyssal,
                        'is_triglavian' => $isTriglavian,
                        'ore_category' => $oreCategory,
                        'processed_at' => Carbon::now(),
                    ];

                    // Whether an issued invoice already covers this day. Mining
                    // that turns up for it now was never on that bill and never
                    // will be: the invoice is pinned, so charging for it would
                    // mean re-opening something the member has settled. It is
                    // recorded, but not taxed, and says why.
                    $billed = InvoiceCoverage::coversRow(
                        (int) $entry->character_id,
                        Carbon::parse($entry->last_updated)->toDateString()
                    );

                    // Unique key columns for updateOrCreate
                    $uniqueKey = [
                        'character_id' => $entry->character_id,
                        'date' => Carbon::parse($entry->last_updated)->toDateString(),
                        'type_id' => $entry->type_id,
                        'solar_system_id' => $solarSystemId,
                        'observer_id' => $entry->observer_id,
                    ];

                    // Check if already processed (for skip vs update logic)
                    $existing = MiningLedger::where('character_id', $entry->character_id)
                        ->whereDate('date', Carbon::parse($entry->last_updated)->toDateString())
                        ->where('type_id', $entry->type_id)
                        ->where('observer_id', $entry->observer_id)
                        ->first();

                    // A report another corporation read first stays with it:
                    // that one owned the refinery when the mining was reported.
                    // Only a refinery handed between two corporations SeAT
                    // follows is read by both.
                    if ($existing && $existing->corporation_id && $structureCorpId
                        && (int) $existing->corporation_id !== (int) $structureCorpId) {
                        $skipped++;
                        $progressBar->advance();
                        continue;
                    }

                    if ($existing && $billed) {
                        // This row was on the bill, so the value and tax it was
                        // billed at stay put, whatever --recalculate asks for.
                        // Observer data is cumulative, though, and can still be
                        // catching up: only what it has added since is recorded,
                        // at today's value, with a note that it was not taxed.
                        if ($entry->quantity > $existing->quantity) {
                            $extraValues = $valuationService->calculateOreValue(
                                $entry->type_id,
                                (int) $entry->quantity - (int) $existing->quantity,
                                ['mining_date' => $entry->last_updated]
                            );
                            $existing->update(LateMining::growth($existing, (int) $entry->quantity, $extraValues) + [
                                'processed_at' => Carbon::now(),
                            ]);
                            $updated++;
                            $lateArrivals++;
                        } elseif ($recalculate) {
                            $billedSkips++;
                        } else {
                            $skipped++;
                        }
                    } elseif ($existing) {
                        // Mining from before the classification cutover keeps the
                        // rate and categories it was given at the time. Quantity
                        // and value still update, because observer data is
                        // cumulative, but the rate they are multiplied by does
                        // not move under a member retrospectively.
                        if (ClassificationEpoch::existedBeforeCutover($existing->created_at)) {
                            $frozenRate = (float) $existing->tax_rate;
                            $data['tax_rate'] = $frozenRate;
                            $data['tax_amount'] = $totalValue * ($frozenRate / 100);
                            unset(
                                $data['is_moon_ore'],
                                $data['is_ice'],
                                $data['is_gas'],
                                $data['is_abyssal'],
                                $data['is_triglavian'],
                                $data['ore_category']
                            );
                        }

                        // Observer data is CUMULATIVE — quantity grows as miners mine more.
                        // Always update if quantity increased or if recalculating prices.
                        if ($recalculate || $entry->quantity > $existing->quantity) {
                            $existing->update($data);
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        if ($billed) {
                            $data['tax_rate'] = 0;
                            $data['tax_amount'] = 0;
                            $data['is_taxable'] = false;
                            $data['notes'] = LateMining::NEW_ROW_NOTE;
                            $lateArrivals++;
                        }

                        // Cross-source dedup: adjust personal ESI record if it exists
                        // Character ESI combines ALL mining of a type in a system into one entry,
                        // so if a character mined at both a corp moon and non-corp moon,
                        // we subtract the observer quantity and keep the remainder as untaxed.
                        //
                        // The personal row is the one in the refinery's own system. The
                        // same ore mined in another system that day has a row of its own,
                        // and reducing that one instead left both wrong: mining that never
                        // happened kept as personal mining, and the real refinery mining
                        // counted twice. Where SeAT has not resolved the refinery's system
                        // the day's row is taken as before.
                        $personalDupe = MiningLedger::where('character_id', $entry->character_id)
                            ->whereDate('date', Carbon::parse($entry->last_updated)->toDateString())
                            ->where('type_id', $entry->type_id)
                            ->whereNull('observer_id')
                            ->when($solarSystemId, fn ($query) => $query->where('solar_system_id', $solarSystemId))
                            ->first();

                        // Dedup is a correction, and a correction to mining that
                        // has already been billed is a change to the bill's
                        // evidence. Leave those rows exactly as they were.
                        if ($personalDupe && InvoiceCoverage::coversRow(
                            (int) $personalDupe->character_id,
                            $personalDupe->date
                        )) {
                            $billedSkips++;
                            Log::info('Mining Manager: left a personal ledger row alone, an issued invoice covers it', [
                                'character_id' => $personalDupe->character_id,
                                'date' => (string) $personalDupe->date,
                                'type_id' => $personalDupe->type_id,
                            ]);
                            $personalDupe = null;
                        }

                        if ($personalDupe) {
                            $remainder = $personalDupe->quantity - $entry->quantity;
                            if ($remainder <= 0) {
                                // Observer covers all or more — remove the character entry
                                $personalDupe->delete();
                                Log::debug("Mining Manager: Replaced personal ESI record with observer data for character {$entry->character_id}, type {$entry->type_id}");
                            } else {
                                // Character mined more than observer shows — keep remainder as non-corp mining
                                $valuationService = app(OreValuationService::class);
                                $remainderValues = $valuationService->calculateOreValue($entry->type_id, $remainder, ['mining_date' => $personalDupe->date]);
                                $personalDupe->update([
                                    'quantity' => $remainder,
                                    'unit_price' => $remainderValues['unit_price'] ?? 0,
                                    'ore_value' => $remainderValues['ore_value'] ?? 0,
                                    'mineral_value' => $remainderValues['mineral_value'] ?? 0,
                                    'total_value' => $remainderValues['total_value'] ?? 0,
                                    'tax_rate' => 0,
                                    'tax_amount' => 0,
                                    'processed_at' => Carbon::now(),
                                ]);
                                Log::debug("Mining Manager: Adjusted personal ESI record for character {$entry->character_id}, type {$entry->type_id}: kept {$remainder} units as non-corp mining");
                            }
                        }

                        $ledgerEntry = MiningLedger::updateOrCreate($uniqueKey, $data);
                        $processed++;
                    }

                    $progressBar->advance();

                } catch (\Exception $e) {
                    $this->error("\n❌ Error processing entry for character {$entry->character_id}: {$e->getMessage()}");
                    $errors++;
                    $progressBar->advance();
                }
                } // end inner foreach (entries per observer)
            } // end outer foreach (observers in chunk)
            }; // end chunk callback

            $query->orderBy('observer_id')->orderBy('id')->chunk(500, $processChunk);

            // Settled mining with no report left for that pilot, day and ore
            // goes in as one: either the refinery never reported it, or SeAT
            // has deleted its reports since, which it does once the refinery
            // leaves the corporation's list. A row that already holds more is
            // left as it is, even by --recalculate.
            $unreported = collect();
            foreach ($settledMining as $settledKey => $line) {
                if (isset($settledSeen[$settledKey])
                    || ($observerId && (int) $line->observer_id !== (int) $observerId)
                    || ($characterId && (int) $line->character_id !== (int) $characterId)) {
                    continue;
                }
                $settledSeen[$settledKey] = true;

                $holds = MiningLedger::where('observer_id', $line->observer_id)
                    ->where('character_id', $line->character_id)
                    ->where('date', $line->date)
                    ->where('type_id', $line->type_id)
                    ->value('quantity');
                if ($holds !== null && (int) $holds > (int) $line->quantity) {
                    continue;
                }

                $entry = new CorporationObserverMining();
                $entry->setRawAttributes([
                    'corporation_id' => (int) $line->corporation_id,
                    'observer_id' => (int) $line->observer_id,
                    'character_id' => (int) $line->character_id,
                    'type_id' => (int) $line->type_id,
                    'last_updated' => $line->date . ' 00:00:00',
                    'quantity' => (int) $line->quantity,
                ]);
                $structure = new UniverseStructure();
                $structure->setRawAttributes([
                    'structure_id' => (int) $line->observer_id,
                    'solar_system_id' => (int) $line->solar_system_id,
                ]);
                $entry->setRelation('structure', $structure);
                $unreported->push($entry);
            }
            if ($unreported->isNotEmpty()) {
                $processChunk($unreported);
            }

            // (No DB::commit — per the no-outer-transaction comment above,
            // each per-entry write committed independently as it ran. The
            // inner per-entry try/catch already prevented any single failure
            // from poisoning the rest of the chunk.)
            $progressBar->finish();

            $this->line('');
            $this->line('');
            $this->info('✅ Processing complete!');
            $this->line('');
            
            $this->table(
                ['Status', 'Count'],
                [
                    ['🆕 New entries created', $processed],
                    ['🔄 Existing entries updated', $updated],
                    ['📌 Arrived after invoicing, not taxed', $lateArrivals],
                    ['🔒 Left alone, already invoiced', $billedSkips],
                    ['⏭️  Entries skipped', $skipped],
                    ['❌ Errors', $errors],
                ]
            );

            // Show mining summary
            if ($processed > 0 || $updated > 0) {
                $this->line('');
                $this->info('📈 Mining Summary:');

                $uniqueMiners = $uniqueCharacterIds->unique()->count();
                $uniqueStructures = $uniqueObserverIds->unique()->count();
                // Sum actual per-entry tax amounts from database instead of using a flat rate
                $totalTaxes = MiningLedger::where('character_id', '>', 0)
                    ->whereIn('character_id', $uniqueCharacterIds->unique())
                    ->where('date', '>=', $cutoffDate->toDateString())
                    ->sum('tax_amount');

                $this->line("   • Unique miners tracked: {$uniqueMiners} (including non-registered)");
                $this->line("   • Structures: {$uniqueStructures}");
                $this->line("   • Total quantity: " . number_format($totalQuantity) . " units");
                $this->line("   • Total est. taxes (per settings): " . number_format($totalTaxes, 0) . " ISK");
            }

            // Check for jackpot ores in observer entries.
            //
            // BUG FIX 2026-04-27: previously gated on `$processed > 0` which
            // only counted brand-new mining_ledger inserts. After the first
            // run that ingests a chunk's mining, every subsequent run sees
            // the same cumulative observer quantities and takes the "skipped"
            // path → $processed stays 0 → checkForJackpotOres never ran →
            // jackpot alerts never fired even though jackpot ore type IDs
            // were sitting right there in $jackpotCheckEntries.
            //
            // The check function is idempotent (only marks not-yet-flagged
            // extractions, only verifies pending manual reports), so re-running
            // it on every cron tick is safe and free. Cost: one query per
            // unique observer in the entries collection, only when jackpot
            // type IDs are actually present.
            if ($jackpotCheckEntries->isNotEmpty()) {
                $this->checkForJackpotOres($jackpotCheckEntries);
            }

            // No second pass over personal rows here, on purpose. A personal
            // row is reduced once, above, the first time it meets an observer
            // row, and PersonalMiningReconciler works out each night what it
            // should hold from SeAT's full figure. Taking the observer quantity
            // off again on every run removed the part of a pilot's mining that
            // came off somebody else's moon.

            // Auto-generate daily summaries for all dates that were touched
            if ($processed > 0 || $updated > 0) {
                $this->line('');
                $this->info('📊 Updating daily summaries for processed dates...');

                try {
                    $summaryService = app(\MiningManager\Services\Ledger\LedgerSummaryService::class);

                    $summaryCount = 0;
                    foreach ($touchedPairsMap as $pair) {
                        $summaryService->generateDailySummary($pair['character_id'], $pair['date']);
                        $summaryCount++;
                    }

                    $this->info("   Updated {$summaryCount} daily summaries.");
                } catch (\Exception $e) {
                    $this->warn("   ⚠️  Daily summary update failed: {$e->getMessage()}");
                    Log::warning('Mining Manager: Auto daily summary update failed', ['error' => $e->getMessage()]);
                }

                // Where non-members may not mine, their mining is theft the
                // moment it is imported, not on the next nightly run.
                try {
                    $opened = app(\MiningManager\Services\Theft\TheftDetectionService::class)->checkAfterImport();
                    $notifier = app(\MiningManager\Services\Notification\TheftNotificationService::class);

                    foreach ($opened as $incident) {
                        $incident->severity === 'critical'
                            ? $notifier->notifyCriticalTheft($incident)
                            : $notifier->notifyTheftDetected($incident);
                    }

                    if ($opened->isNotEmpty()) {
                        $this->info("   Opened {$opened->count()} theft incident(s) for non-members mining here.");
                    }
                } catch (\Throwable $e) {
                    Log::warning('Mining Manager: theft check after the import failed', ['error' => $e->getMessage()]);
                }
            }

            // Clear dashboard cache so new data shows immediately
            \MiningManager\Http\Controllers\DashboardController::clearDashboardCache();

            // Errors are reported last. A row that failed waits for the next
            // run, and every row that went in still gets the jackpot check,
            // its day summaries and the theft check above. Stopping at the
            // first error held all three back for every row, and one row that
            // keeps failing would have held them back on every run.
            if ($errors > 0) {
                $this->line('');
                $this->warn("⚠️  Completed with {$errors} errors. Check logs for details. Dashboard cache cleared.");
                return Command::FAILURE;
            }

            $this->info("\n✅ Processing complete. Dashboard cache cleared.");

            return Command::SUCCESS;

        } catch (\Exception $e) {
            // No DB::rollBack — there's no outer transaction to roll back
            // (see the no-outer-transaction comment above). Per-entry writes
            // that succeeded before this fatal error stay committed; the
            // next cron tick will re-process anything that didn't land
            // (updateOrCreate is idempotent).
            $progressBar->finish();
            $this->line('');
            $this->line('');
            $this->error("❌ Fatal error: {$e->getMessage()}");
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        } finally {
            // Restore the previous singleton context regardless of how the
            // try block exited. Without this, Laravel's persistent queue
            // worker (which reuses the same PHP process across multiple
            // jobs) would carry the last observer's corp context into the
            // next job, causing settings reads in subsequent jobs to
            // return the wrong corp's values.
            $settingsService->setActiveCorporation($previousActiveCorp);
        }
        } finally {
            $lock->release();
        }
    }

    /**
     * Get tax rate for an ore type from corporation settings.
     * Returns 0 if no corporation is configured or ore type is not taxable.
     *
     * @param SettingsManagerService $settingsService
     * @param int $typeId
     * @param bool $isMoonOre
     * @param bool $isIce
     * @param bool $isGas
     * @param bool $isAbyssal
     * @param bool $isTriglavian
     * @param array $taxSelector
     * @param int|null $structureCorpId
     * @return float Tax rate percentage (0-100)
     */
    private function getTaxRateFromSettings(
        SettingsManagerService $settingsService,
        int $typeId,
        bool $isMoonOre,
        bool $isIce,
        bool $isGas,
        bool $isAbyssal,
        bool $isTriglavian,
        array $taxSelector,
        ?int $structureCorpId
    ): float {
        // No corporation resolved for this structure → 0% tax (statistics only)
        if (!$structureCorpId) {
            return 0.0;
        }

        // Get tax rates from settings (respects active corporation context)
        $taxRates = $settingsService->getTaxRates();

        // Check taxability via tax selector
        if ($isMoonOre) {
            if (!empty($taxSelector['no_moon_ore'])) {
                return 0.0;
            }
            if (empty($taxSelector['all_moon_ore']) && empty($taxSelector['only_corp_moon_ore'])) {
                return 0.0;
            }
            // Get rarity-specific rate
            $rarity = TypeIdRegistry::getMoonOreRarity($typeId);
            if ($rarity) {
                $rarityKey = strtolower($rarity);
                return (float) ($taxRates['moon_ore'][$rarityKey] ?? $taxRates['moon_ore']['r4'] ?? 5.0);
            }
            return (float) ($taxRates['moon_ore']['r4'] ?? 5.0);
        }

        if ($isIce) {
            return ($taxSelector['ice'] ?? true) ? (float) ($taxRates['ice'] ?? 10.0) : 0.0;
        }

        if ($isGas) {
            return ($taxSelector['gas'] ?? false) ? (float) ($taxRates['gas'] ?? 10.0) : 0.0;
        }

        if ($isAbyssal) {
            return ($taxSelector['abyssal_ore'] ?? false) ? (float) ($taxRates['abyssal_ore'] ?? 15.0) : 0.0;
        }

        if ($isTriglavian) {
            return ($taxSelector['triglavian_ore'] ?? false) ? (float) ($taxRates['triglavian_ore'] ?? 10.0) : 0.0;
        }

        // Regular ore
        return ($taxSelector['ore'] ?? true) ? (float) ($taxRates['ore'] ?? 10.0) : 0.0;
    }

    /**
     * Classify ore into a category string for statistics.
     *
     * @param int $typeId
     * @return string
     */
    private function classifyOreCategory(int $typeId): string
    {
        return OreClassifier::category($typeId);
    }

    /**
     * Check if any processed entries contain jackpot ores and flag extractions
     *
     * @param \Illuminate\Support\Collection $observerEntries
     * @return void
     */
    /**
     * Real-time jackpot detection hook — runs at the tail of every
     * process-ledger run (every 30 minutes via the cron).
     *
     * Two paths, same data check:
     *
     *   AUTO-DETECT — extraction was not yet flagged as jackpot. Mark it
     *                 jackpot, mark verified, fire the jackpot_detected
     *                 notification.
     *
     *   USER-REPORT VERIFICATION — extraction was manually reported via the
     *                              "Report Jackpot" button (is_jackpot=true,
     *                              jackpot_verified=null). Real mining data
     *                              IS the verification — flip verified to
     *                              true silently. The user's report already
     *                              fired its own notification when submitted.
     *
     * Window matching (BUG FIX 2026-04-24): uses the plugin's full mining-
     * window expiry (MoonExtraction::getExpiryTime(): fracture + the chunk's
     * mining window + the 2h tail). The previous implementation used
     * natural_decay_time which is the auto-fracture mark (~3h after chunk
     * arrival), so the lookup missed essentially every chunk where mining
     * happened on a day other than chunk-arrival day — including all the
     * normal cases where mining starts after fracture.
     */
    private function checkForJackpotOres($observerEntries)
    {
        try {
            $jackpotTypeIds = TypeIdRegistry::getAllJackpotOres();

            $jackpotEntries = $observerEntries->filter(function ($entry) use ($jackpotTypeIds) {
                return in_array($entry->type_id, $jackpotTypeIds);
            });

            if ($jackpotEntries->isEmpty()) {
                return;
            }

            $this->line('');
            $this->info('⭐ Jackpot ores detected in mining data!');

            // Group by observer/structure
            $byObserver = $jackpotEntries->groupBy('observer_id');
            $jackpotsFound = 0;
            $reportsVerified = 0;

            foreach ($byObserver as $observerId => $entries) {
                // Find extraction for this structure whose mining window
                // includes the entry's date.
                //
                // Loose SQL bound: chunk_arrival within the longest a chunk can
                // last before the entry date, rig included. Tight PHP filter
                // then uses the model's getExpiryTime() helper for the
                // canonical lifecycle-aware end-of-window check.
                $lookback = MoonDrillingRigs::LONGEST_CHUNK_HOURS + 2;
                //
                // Match BOTH paths in one query:
                //   - is_jackpot=false                    → auto-detect
                //   - is_jackpot=true + verified=null +
                //     jackpot_reported_by set             → user-report verify
                // Use the LATEST mining day at this observer instead of an
                // arbitrary first() pick. Corp observer entries are keyed
                // (character_id, observer_id, type_id, last_updated) — when
                // a structure has mining across multiple days (e.g. continuing
                // through midnight UTC), groupBy('observer_id') merges all
                // those days into one collection. first() returned whichever
                // row happened to be first in iteration order; if that was an
                // older day, the SQL filter `chunk_arrival_time <= entryDate->endOfDay()`
                // could exclude today's chunk and the match silently failed.
                //
                // Using max() guarantees we always anchor on the most recent
                // mining day at this structure, which is the day most likely
                // to fall within the currently-active chunk's window. Same
                // semantics as first() in the simple case (single date),
                // strictly better in the multi-date case.
                $entryDate = $entries->max(fn($e) => Carbon::parse($e->last_updated));
                if (!$entryDate) {
                    continue; // defensive — shouldn't happen with valid data
                }

                $candidates = MoonExtraction::where('structure_id', $observerId)
                    ->where('chunk_arrival_time', '<=', $entryDate->copy()->endOfDay())
                    ->where('chunk_arrival_time', '>=', $entryDate->copy()->subHours($lookback)->startOfDay())
                    ->whereNotIn('status', [...\MiningManager\Models\MoonExtraction::NEVER_PULLED, 'expired'])
                    ->where(function ($q) {
                        $q->where('is_jackpot', false)
                          ->orWhere(function ($q2) {
                              $q2->where('is_jackpot', true)
                                 ->whereNull('jackpot_verified')
                                 ->whereNotNull('jackpot_reported_by');
                          });
                    })
                    ->orderBy('chunk_arrival_time', 'desc')
                    ->get();

                $extraction = $candidates->first(function (MoonExtraction $e) use ($entryDate) {
                    $expiry = $e->getExpiryTime();
                    return $expiry && $entryDate->lessThanOrEqualTo($expiry);
                });

                if (!$extraction) {
                    // Diagnostic: jackpot ores detected in observer data but no
                    // matching MoonExtraction. Run a broader query to figure out
                    // WHY the match failed so the operator can correct the
                    // underlying state issue (most common: extraction not yet
                    // imported, chunk arrived outside the look-back window, or the
                    // chunk is already flagged + verified).
                    $diag = MoonExtraction::where('structure_id', $observerId)
                        ->orderByDesc('chunk_arrival_time')
                        ->limit(3)
                        ->get(['id', 'chunk_arrival_time', 'fractured_at', 'status', 'is_jackpot', 'jackpot_verified', 'jackpot_reported_by']);

                    if ($diag->isEmpty()) {
                        $this->warn("  ⚠️  Jackpot ores at structure {$observerId} but NO MoonExtraction row exists for this structure. Run mining-manager:update-extractions to import it.");
                        Log::warning("ProcessMiningLedgerCommand: jackpot ores detected at structure {$observerId} but no MoonExtraction tracked for it");
                    } else {
                        $latest = $diag->first();
                        $reason = match (true) {
                            in_array($latest->status, [...MoonExtraction::NEVER_PULLED, 'expired'], true)
                                => "latest extraction status={$latest->status} (chunk_arrival={$latest->chunk_arrival_time})",
                            $latest->is_jackpot && $latest->jackpot_verified === true
                                => "already flagged + verified jackpot — no re-broadcast",
                            $latest->is_jackpot && $latest->jackpot_verified === false
                                => "previously marked as not-jackpot via DetectJackpotsCommand — run --rerun-failed if this is wrong",
                            ($entryDate->copy()->subHours($lookback)->startOfDay()->gt($latest->chunk_arrival_time))
                                => "latest chunk_arrival ({$latest->chunk_arrival_time}) is older than the {$lookback}h window from entry date ({$entryDate->toDateString()})",
                            default => "no extraction within active mining window for this entry date",
                        };
                        $this->warn("  ⚠️  Jackpot ores at structure {$observerId} but no auto-detect match: {$reason}");
                        Log::info("ProcessMiningLedgerCommand: jackpot ores at structure {$observerId} but no match — {$reason}", [
                            'observer_id' => $observerId,
                            'entry_date' => $entryDate->toIso8601String(),
                            'window_start' => $entryDate->copy()->subHours($lookback)->startOfDay()->toIso8601String(),
                            'window_end' => $entryDate->copy()->endOfDay()->toIso8601String(),
                            'latest_extraction' => $latest?->only(['id', 'chunk_arrival_time', 'status', 'is_jackpot', 'jackpot_verified']),
                        ]);
                    }

                    continue;
                }

                // Real mining data IS the verification. Both paths land here
                // so the daily DetectJackpotsCommand backstop has nothing to
                // do for this extraction.
                //
                // An extraction nobody has marked yet is claimed in one
                // statement, the way a member's Report Jackpot claims it. That
                // report or the daily scan can land between the read above and
                // this write, and only whoever flips the flag sends the ping,
                // so one jackpot is never announced twice.
                $wasAutoDetected = !$extraction->is_jackpot && MoonExtraction::where('id', $extraction->id)
                    ->where('is_jackpot', false)
                    ->update([
                        'is_jackpot' => true,
                        'jackpot_detected_at' => $extraction->jackpot_detected_at ?? now(),
                        'jackpot_verified' => true,
                        'jackpot_verified_at' => now(),
                    ]) === 1;

                $boreOut = false;
                if (!$wasAutoDetected) {
                    // Marked already, by a member's report or another run: the
                    // mark stands, and the mining bears it out.
                    $boreOut = MoonExtraction::where('id', $extraction->id)
                        ->whereNull('jackpot_verified')
                        ->update([
                            'jackpot_verified' => true,
                            'jackpot_verified_at' => now(),
                        ]) === 1;
                }

                $extraction->refresh();

                // Manager Core hears of it once, from whichever of the writes
                // above changed the extraction.
                if ($wasAutoDetected || $boreOut) {
                    \MiningManager\Integrations\ManagerCoreEvents::jackpotDetected($extraction);
                }

                if ($wasAutoDetected) {
                    $jackpotsFound++;
                    $this->info("  ⭐ JACKPOT (auto-detected): {$extraction->moon_name} (Structure {$observerId})");
                } else {
                    $reportsVerified++;
                    $this->info("  ✅ JACKPOT (user-report verified): {$extraction->moon_name} (Structure {$observerId})");
                }

                // Notification fires for AUTO-DETECT only. User-reported jackpots
                // already triggered sendJackpotDetected when the user clicked
                // "Report Jackpot" — re-firing here would double-notify the
                // channel for the same chunk.
                if (!$wasAutoDetected) {
                    continue;
                }

                // Get details for notification
                $structureName = DB::table('universe_structures')
                    ->where('structure_id', $observerId)
                    ->value('name') ?? "Structure {$observerId}";

                $systemName = DB::table('universe_structures')
                    ->join('solar_systems', 'universe_structures.solar_system_id', '=', 'solar_systems.system_id')
                    ->where('universe_structures.structure_id', $observerId)
                    ->value('solar_systems.name') ?? 'Unknown System';

                // First miner who mined jackpot ore
                $firstEntry = $entries->first();
                $names = app(\MiningManager\Services\Character\CharacterNames::class);
                $names->lookUpNow([$firstEntry->character_id]);
                $detectedBy = $names->nameOrId($firstEntry->character_id);

                // Build the same ore-summary format used by moon_ready
                // notifications. Since a jackpot chunk has +100% variants
                // for ALL its moon ore (binary, not partial), showing the
                // full chunk composition is more useful than showing only
                // mined-so-far quantities.
                $oreSummary = $extraction->buildOreSummary();

                $baseUrl = rtrim(config('app.url', ''), '/');
                $extractionUrl = $baseUrl . '/mining-manager/moon/' . $extraction->id;

                // Send webhook notification
                try {
                    $notificationService = app(\MiningManager\Services\Notification\NotificationService::class);
                    // Jackpot-adjusted value — base estimated_value is computed
                    // from ESI's pre-jackpot ore_composition. calculateValueWithJackpotBonus
                    // applies the ~2.0x multiplier for a confirmed jackpot
                    // (every +100% variant reprocesses to ~2x mineral content).
                    $jackpotValue = (int) round(
                        $extraction->calculateValueWithJackpotBonus((float) ($extraction->estimated_value ?? 0))
                    );

                    $notificationService->sendJackpotDetected([
                        'moon_name' => $extraction->moon_name ?? 'Unknown Moon',
                        'structure_name' => $structureName,
                        'system_name' => $systemName,
                        'detected_by' => $detectedBy,
                        'estimated_value' => $jackpotValue,
                        'ore_summary' => $oreSummary,
                        'extraction_id' => $extraction->id,
                        'extraction_url' => $extractionUrl,
                    ]);

                    $this->info("  📡 Jackpot notification sent!");
                } catch (\Exception $e) {
                    $this->warn("  ⚠️ Failed to send jackpot notification: {$e->getMessage()}");
                }
            }

            if ($jackpotsFound > 0) {
                $this->info("💎 Found {$jackpotsFound} new auto-detected jackpot(s)!");
            }
            if ($reportsVerified > 0) {
                $this->info("✅ Verified {$reportsVerified} user-reported jackpot(s) in real-time!");
            }
        } catch (\Exception $e) {
            $this->warn("⚠️ Error checking for jackpot ores: {$e->getMessage()}");
        }
    }
}
