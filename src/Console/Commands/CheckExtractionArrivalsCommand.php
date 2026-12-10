<?php

namespace MiningManager\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MiningManager\Models\MoonExtraction;
use MiningManager\Services\Moon\MoonExtractionService;
use MiningManager\Services\Moon\MoonDrillingRigs;
use MiningManager\Services\Configuration\SettingsManagerService;
use MiningManager\Services\Notification\AlertDelivery;
use MiningManager\Services\Notification\NotificationService;
use Carbon\Carbon;

/**
 * Fires moon_arrival webhook notifications based on the stored
 * chunk_arrival_time — NOT on ESI state changes.
 *
 * Rationale: the previous ESI-polling-based notification path was
 * fragile. The import loop's determineStatus() would set status
 * directly to 'ready' whenever chunk_arrival_time had passed,
 * bypassing the transition-detection code that fired notifications.
 *
 * This command takes a simpler approach: any extraction whose
 * chunk_arrival_time has passed and hasn't been notified yet gets
 * a notification fired. Idempotent via notification_sent flag.
 *
 * Runs every minute so notifications arrive within ~60s of the
 * actual chunk arrival time, regardless of when ESI refreshes.
 */
class CheckExtractionArrivalsCommand extends Command
{
    protected $signature = 'mining-manager:check-extraction-arrivals
                            {--hours-back=72 : Only consider arrivals within this many hours (prevents spam on historical data)}
                            {--limit=50 : Maximum notifications to dispatch per run}
                            {--unstable-warning-hours=2 : Fire moon_chunk_unstable this many hours before the chunk turns unstable}
                            {--dry-run : Show what would be notified without firing}';

    protected $description = 'Fire moon_arrival + moon_chunk_unstable notifications based on stored timestamps';

    /**
     * How long a start is left to Manager Core fast-poll before this pass
     * announces it. ESI caches notifications for ten minutes, so fast-poll can
     * see a start that late, and the row can turn up in SeAT before then.
     */
    private const FAST_POLL_HEAD_START_MINUTES = 15;

    /**
     * From when an arrival that went out without its Next Extraction Planned
     * is gone back to. Set on the first run that looks, so an update never
     * sends one for a chunk that arrived before it.
     */
    public const NEXT_PLANNED_OWED_SINCE = 'notifications.next_planned_owed_since';

    protected MoonExtractionService $extractionService;
    protected SettingsManagerService $settingsService;

    public function __construct(
        MoonExtractionService $extractionService,
        SettingsManagerService $settingsService
    ) {
        parent::__construct();
        $this->extractionService = $extractionService;
        $this->settingsService = $settingsService;
    }

    public function handle(): int
    {
        $lock = Cache::lock('mining-manager:check-extraction-arrivals', 600);
        if (!$lock->get()) {
            $this->warn('Another instance of this command is already running. Skipping.');
            return Command::SUCCESS;
        }

        try {
            // Respect the feature flag — same check as update-extractions
            $features = $this->settingsService->getFeatureFlags();
            if (!($features['enable_moon_tracking'] ?? true)) {
                $this->info('Moon tracking feature disabled in settings. Skipping.');
                return Command::SUCCESS;
            }

            $now = Carbon::now();
            $hoursBack = (int) $this->option('hours-back');
            $limit = (int) $this->option('limit');
            $dryRun = (bool) $this->option('dry-run');
            $windowStart = $now->copy()->subHours($hoursBack);

            // Find extractions that have arrived but haven't been notified yet.
            // Filters:
            //  - chunk_arrival_time has passed (<= now)
            //  - within the hours-back window (prevents notifying for ancient data)
            //  - notification_sent = false (idempotent — already-notified rows skipped),
            //    or announced with the Next Extraction Planned that follows it
            //    still owed: refused or held earlier, or the arrival went out
            //    from the two-hourly import, which sends the arrival alone
            //  - corporation_id matches moon owner (safety: don't notify for other corps)
            $moonOwnerCorpId = $this->settingsService->getTaxProgramCorporationId();
            $owedSince = $this->nextPlannedOwedSince(!$dryRun) ?? $now;
            $delivery = app(AlertDelivery::class);

            $query = MoonExtraction::query()
                ->where('chunk_arrival_time', '<=', $now)
                ->where('chunk_arrival_time', '>=', $windowStart)
                ->where(function ($owed) use ($owedSince) {
                    $owed->where('notification_sent', false)
                        ->orWhere(function ($nextPlanned) use ($owedSince) {
                            $nextPlanned->where('next_planned_sent', false)
                                ->where('chunk_arrival_time', '>=', $owedSince);
                        });
                })
                // Skip cancelled extractions — detectCancellations() (called from
                // updateExtractionStatuses via the update-extractions cron) marks
                // rows whose director cancelled them in-game. No point firing a
                // "moon chunk ready" notification for a cancelled extraction.
                ->whereNotIn('status', \MiningManager\Models\MoonExtraction::NEVER_PULLED);

            if ($moonOwnerCorpId !== null) {
                $query->where('corporation_id', $moonOwnerCorpId);
            }

            $extractions = $query
                ->orderBy('chunk_arrival_time', 'asc')
                ->limit($limit)
                ->get();

            // Most minutes nothing has arrived, which is no reason to stop here:
            // the unstable warning, which nothing else sends, and the
            // extraction-started pass below have to run every minute too.
            if ($extractions->isEmpty()) {
                $this->info("No extraction arrivals pending notification (checked window: last {$hoursBack}h).");
            } else {
                $this->info("Found {$extractions->count()} extraction(s) needing arrival notification:");
            }

            $dispatched = 0;
            $failed = 0;
            $waiting = 0;

            foreach ($extractions as $extraction) {
                $moonLabel = $extraction->moon_name ?? "Moon {$extraction->moon_id}";
                $owesArrival = !$extraction->notification_sent;

                // An arrival alert held past the chunk's expiry would only
                // mislead, and so would the Next Extraction Planned behind it.
                if ($owesArrival && $extraction->isExpired()) {
                    continue;
                }

                // Waiting on a refusal or a switched-off webhook: nothing to
                // read or price for it until it can go.
                $wait = $delivery->waiting(AlertDelivery::key(
                    $owesArrival ? NotificationService::TYPE_MOON_READY : NotificationService::TYPE_NEXT_EXTRACTION_PLANNED,
                    $extraction->id
                ));
                if ($wait !== null) {
                    $waiting++;
                    continue;
                }

                $this->line("  #{$extraction->id} — {$moonLabel} — arrived {$extraction->chunk_arrival_time->diffForHumans()}"
                    . ($owesArrival ? '' : ', Next Extraction Planned still owed'));

                if ($dryRun) {
                    $dispatched++;
                    continue;
                }

                try {
                    if (!$owesArrival) {
                        $outcome = $this->extractionService->sendNextExtractionPlannedNotification($extraction);
                        $this->line("    Next Extraction Planned: {$outcome}");
                        continue;
                    }

                    // The chunk is here: read its ore again, from the Chunk
                    // Arrived notice once SeAT has it, and price it now, so the
                    // snapshot and the notification both carry today's figure.
                    $this->extractionService->refreshChunk($extraction);

                    // Snapshot the value at arrival — ONCE. This is the arrival-time
                    // price of the chunk, locked in at the moment the chunk became
                    // minable. Separate from estimated_value which tracks current
                    // running value (may drift as prices change).
                    //
                    // Idempotent: only snapshots if not already set. The every-minute
                    // cron will typically hit this ≤ 60s after actual arrival, so the
                    // snapshot is essentially arrival-time pricing. Once set, no
                    // recalculation overrides it (see RecalculateExtractionValuesCommand).
                    if ($extraction->estimated_value_pre_arrival === null && $extraction->estimated_value > 0) {
                        $extraction->update([
                            'estimated_value_pre_arrival' => $extraction->estimated_value,
                        ]);
                        Log::info("CheckExtractionArrivalsCommand: snapshotted arrival value for extraction {$extraction->id}: " . number_format($extraction->estimated_value) . " ISK");
                    }

                    // Reuse the existing dispatch method (canonical notification
                    // builder used by updateExtractionStatuses too). Safer than
                    // duplicating the embed code.
                    //
                    // The service handles the notification_sent latch atomically
                    // (compare-and-swap UPDATE WHERE flag=false), and rolls it
                    // back when every channel refuses the alert. We MUST NOT set
                    // the flag here: setting it post-dispatch would override that
                    // rollback, leaving notifications silently lost on transient
                    // errors.
                    $outcome = $this->extractionService->sendMoonArrivalNotification($extraction);

                    if (in_array($outcome, [AlertDelivery::HELD, AlertDelivery::RETRYING], true)) {
                        $waiting++;
                        continue;
                    }

                    if ($outcome === AlertDelivery::REFUSED) {
                        $failed++;
                        $this->error('    Every channel refused it, trying again later.');
                        continue;
                    }

                    // Planner nudge: now that this chunk is ready, announce the
                    // refinery's NEXT planned pull. Only once the arrival is
                    // announced, so it only ever follows the moon-ready ping,
                    // per the planner contract. Has its own next_planned_sent
                    // latch so it fires at most once per arrival; no-ops
                    // silently when there's no plan/projection to point at.
                    if (MoonExtraction::where('id', $extraction->id)->value('notification_sent')) {
                        $this->extractionService->sendNextExtractionPlannedNotification($extraction);
                    }

                    $dispatched++;

                    Log::info("CheckExtractionArrivalsCommand: fired moon_arrival notification for extraction {$extraction->id}", [
                        'moon_id' => $extraction->moon_id,
                        'moon_name' => $extraction->moon_name,
                        'structure_id' => $extraction->structure_id,
                        'chunk_arrival_time' => $extraction->chunk_arrival_time->toIso8601String(),
                        'minutes_late' => (int) $extraction->chunk_arrival_time->diffInMinutes($now, true),
                        'outcome' => $outcome,
                    ]);
                } catch (\Exception $e) {
                    $failed++;
                    $this->error("  Failed: {$e->getMessage()}");
                    Log::error("CheckExtractionArrivalsCommand: failed to fire notification for extraction {$extraction->id}", [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }

            // ================================================================
            // PASS 2: fire moon_chunk_unstable SAFETY warnings for capital
            // pilots. Fires N hours (default 2) BEFORE the chunk enters
            // the plugin's UNSTABLE state (fracture + the chunk's mining
            // window, 48h or 72 / 96h with a moon rig, which is
            // MoonExtraction::getUnstableStartTime()). Gives Rorqual / Orca
            // pilots time to dock up before hostile gangs arrive.
            //
            // IMPORTANT: uses the PLUGIN's lifecycle model, not ESI's
            // natural_decay_time. The plugin defines:
            //   chunk arrives → fractured_at → mining window (48h, 72h or 96h)
            //   → 2h unstable → expired
            // Raw ESI natural_decay_time is the auto-fracture mark (3h after
            // arrival, longer with a rig), which is a totally different point in the
            // lifecycle and NOT the right trigger for this warning.
            //
            // SQL broadens the candidate set (anything with a recent
            // fracture OR recent chunk arrival); PHP narrows using the
            // plugin's getUnstableStartTime() helper which correctly
            // handles fractured_at + auto_fractured + fallback cases.
            // ================================================================
            $warningHours = (float) $this->option('unstable-warning-hours');

            $unstableQuery = MoonExtraction::query()
                // Broad bound: anything that COULD have its unstable phase
                // within the next warningHours hours. Pre-fracture rows use
                // chunk_arrival as the fallback base in getFractureTime();
                // post-fracture rows use fractured_at. Either way the chunk is
                // gone within LONGEST_CHUNK_HOURS of arrival, rig included.
                ->where('chunk_arrival_time', '<=', $now)
                ->where('chunk_arrival_time', '>=', $now->copy()->subHours(MoonDrillingRigs::LONGEST_CHUNK_HOURS + 2))
                ->where('unstable_warning_sent', false)
                ->whereNotIn('status', [...\MiningManager\Models\MoonExtraction::NEVER_PULLED, 'expired'])
                // A chunk that arrived before its refinery changed hands is
                // the new owner's to warn about.
                ->notHandedOver();

            if ($moonOwnerCorpId !== null) {
                $unstableQuery->where('corporation_id', $moonOwnerCorpId);
            }

            $unstableCandidates = $unstableQuery
                ->orderBy('chunk_arrival_time', 'asc')
                ->limit($limit * 2)  // over-fetch — we'll filter in PHP
                ->get()
                // Filter to rows where the plugin's unstable_start is within
                // the warning window. Uses the model's helper so fracture-
                // time resolution stays consistent with the rest of the code.
                ->filter(function (MoonExtraction $extraction) use ($now, $warningHours) {
                    $unstableStart = $extraction->getUnstableStartTime();
                    if (!$unstableStart) {
                        return false;
                    }
                    // Must still be in the stable window (haven't entered
                    // unstable yet) AND within the warning lead time.
                    if ($unstableStart->lte($now)) {
                        return false; // already unstable or expired — too late
                    }
                    $hoursUntilUnstable = $now->diffInMinutes($unstableStart) / 60;
                    return $hoursUntilUnstable <= $warningHours;
                })
                ->take($limit)
                ->values();

            if ($unstableCandidates->isEmpty()) {
                $this->info("No chunks approaching unstable state within the next {$warningHours}h.");
            } else {
                $this->info("Found {$unstableCandidates->count()} chunk(s) approaching unstable state:");

                $warned = 0;
                $warningFailed = 0;

                foreach ($unstableCandidates as $extraction) {
                    $moonLabel = $extraction->moon_name ?? "Moon {$extraction->moon_id}";
                    $unstableStart = $extraction->getUnstableStartTime();
                    $timeLeft = $now->diffForHumans($unstableStart, [
                        'parts' => 2,
                        'syntax' => Carbon::DIFF_ABSOLUTE,
                    ]);
                    $this->line("  #{$extraction->id} — {$moonLabel} — goes unstable in {$timeLeft}");

                    if ($dryRun) {
                        $warned++;
                        continue;
                    }

                    try {
                        // Delegates to MoonExtractionService — that method
                        // handles the flag flip + dispatch + logging in one
                        // place so both the command and any future caller
                        // stay consistent.
                        $this->extractionService->sendMoonChunkUnstableNotification($extraction);
                        $warned++;
                    } catch (\Exception $e) {
                        $warningFailed++;
                        $this->error("  Failed: {$e->getMessage()}");
                        Log::error("CheckExtractionArrivalsCommand: failed to fire unstable warning for extraction {$extraction->id}", [
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                    }
                }

                if (!$dryRun) {
                    $this->info("Unstable warnings dispatched: {$warned}" . ($warningFailed > 0 ? ", Failed: {$warningFailed}" : ''));
                }
            }

            // ================================================================
            // PASS 3: fire extraction_started for freshly-started extractions
            // (chunk forming, arrival still in the future). Driven off the
            // stored extraction_start_time, NOT ESI state polling — same
            // robustness rationale as the arrival pass. Idempotent via
            // extraction_started_sent.
            //
            // Window-bounded on extraction_start_time (not created_at) so a
            // history backfill or a fresh deploy doesn't fire for extractions
            // that started long ago — only genuinely recent starts notify.
            //
            // When Manager Core fast-poll is on it announces a start first,
            // about two minutes after the drill is lit and well before the
            // row exists, and leaves a record of it. This pass then only
            // marks that row as announced. It still announces a start with
            // no record: one Manager Core never delivered, or one whose alert
            // reached no channel. Fast-poll gets a head start, so a start it
            // is about to announce is not announced here as well.
            // ================================================================
            $fastPoll = \MiningManager\Integrations\MoonFastPollIntegration::isFastPollEnabled();
            $announced = app(\MiningManager\Services\Moon\AnnouncedStarts::class);

            $startedQuery = MoonExtraction::query()
                ->where('status', 'extracting')
                ->where('chunk_arrival_time', '>', $now)
                ->where('extraction_start_time', '>=', $windowStart)
                ->where('extraction_started_sent', false);

            // Set on the first run in either mode, so a start made after the
            // update is caught whichever mode is on when it comes up.
            $since = $announced->since(!$dryRun) ?? $now;

            if ($fastPoll) {
                // Fast-poll announced the starts before the update without
                // leaving a record; the net only covers the ones after it.
                $startedQuery
                    ->where('extraction_start_time', '>=', $since)
                    ->where('extraction_start_time', '<=', $now->copy()->subMinutes(self::FAST_POLL_HEAD_START_MINUTES));
            }

            if ($moonOwnerCorpId !== null) {
                $startedQuery->where('corporation_id', $moonOwnerCorpId);
            }

            $started = $startedQuery->orderBy('extraction_start_time')->limit($limit)->get();

            if ($started->isEmpty()) {
                $this->info('No newly-started extractions pending notification.');
            } else {
                $this->info("Found {$started->count()} newly-started extraction(s):");
                $startedDispatched = 0;
                $startedFailed = 0;
                $startedWaiting = 0;

                foreach ($started as $extraction) {
                    $moonLabel = $extraction->moon_name ?? "Moon {$extraction->moon_id}";
                    $this->line("  #{$extraction->id} — {$moonLabel} — arrives {$extraction->chunk_arrival_time->diffForHumans()}");

                    // Announced already, from the in-game notification. The
                    // record is looked for in either mode, so switching to
                    // SeAT-native never announces a recent start again.
                    if ($announced->covers($extraction)) {
                        $this->line('    Announced by Manager Core fast-poll already.');

                        if (!$dryRun) {
                            MoonExtraction::where('id', $extraction->id)
                                ->where('extraction_started_sent', false)
                                ->update(['extraction_started_sent' => true]);
                        }

                        continue;
                    }

                    if ($dryRun) {
                        $startedDispatched++;
                        continue;
                    }

                    try {
                        $outcome = $this->extractionService->sendExtractionStartedNotification($extraction);

                        if ($outcome === 'waiting') {
                            $startedWaiting++;
                            $this->line('    Waiting for the in-game notification that names who started it.');
                        } elseif ($outcome === AlertDelivery::HELD) {
                            $startedWaiting++;
                            $this->line('    Held: the webhooks bound to it are switched off.');
                        } elseif ($outcome === AlertDelivery::RETRYING) {
                            $startedWaiting++;
                            $this->line('    Refused last time, trying again shortly.');
                        } elseif ($outcome === 'failed') {
                            $startedFailed++;
                        } else {
                            $startedDispatched++;
                        }
                    } catch (\Exception $e) {
                        $startedFailed++;
                        $this->error("  Failed: {$e->getMessage()}");
                        Log::error("CheckExtractionArrivalsCommand: failed to fire extraction_started for extraction {$extraction->id}", [
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                if (!$dryRun) {
                    $this->info("Extraction-started dispatched: {$startedDispatched}"
                        . ($startedFailed > 0 ? ", Failed: {$startedFailed}" : '')
                        . ($startedWaiting > 0 ? ", Waiting: {$startedWaiting}" : ''));
                }
            }

            if ($dryRun) {
                $this->warn("DRY RUN — no notifications fired, no flags updated.");
            } else {
                $this->info("Arrival dispatched: {$dispatched}"
                    . ($failed > 0 ? ", Failed: {$failed}" : '')
                    . ($waiting > 0 ? ", Waiting: {$waiting}" : ''));
            }

            return Command::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    /**
     * See NEXT_PLANNED_OWED_SINCE. Pass $start = false to read it without
     * setting it.
     */
    private function nextPlannedOwedSince(bool $start): ?Carbon
    {
        $stored = $this->settingsService->getSettingForCorporation(self::NEXT_PLANNED_OWED_SINCE, null, null);

        if (is_numeric($stored) && (int) $stored > 0) {
            return Carbon::createFromTimestamp((int) $stored);
        }

        if (!$start) {
            return null;
        }

        $now = Carbon::now();
        $this->settingsService->updateGlobalSetting(self::NEXT_PLANNED_OWED_SINCE, $now->getTimestamp());

        return $now;
    }
}
