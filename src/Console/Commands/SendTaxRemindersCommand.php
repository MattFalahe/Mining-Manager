<?php

namespace MiningManager\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MiningManager\Models\MiningTax;
use MiningManager\Models\PaymentAllocation;
use MiningManager\Services\Notification\NotificationService;
use MiningManager\Services\Configuration\SettingsManagerService;
use MiningManager\Services\Tax\TaxCalculationService;
use Carbon\Carbon;

class SendTaxRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mining-manager:send-reminders
                            {--overdue-only : Only send reminders for overdue taxes}
                            {--days-overdue=7 : Days overdue before sending reminder}
                            {--dry-run : Show what would be sent without sending}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send tax payment reminders to characters with unpaid taxes';

    /**
     * @var NotificationService
     */
    protected $notificationService;

    /**
     * @var SettingsManagerService
     */
    protected $settingsService;

    /**
     * @var TaxCalculationService
     */
    protected $taxService;

    /**
     * Create a new command instance.
     */
    public function __construct(
        NotificationService $notificationService,
        SettingsManagerService $settingsService,
        TaxCalculationService $taxService
    ) {
        parent::__construct();
        $this->notificationService = $notificationService;
        $this->settingsService = $settingsService;
        $this->taxService = $taxService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $lock = Cache::lock('mining-manager:send-reminders', 600);
        if (!$lock->get()) {
            $this->warn('Another instance of this command is already running. Skipping.');
            return Command::SUCCESS;
        }

        try {
        $this->info('Starting tax reminder process...');

        // Check if reminders are enabled in settings
        $remindersEnabled = (bool) $this->settingsService->getSetting('tax_rates.send_tax_reminders', true);
        if (!$remindersEnabled) {
            $this->info('Tax reminders are disabled in settings. Exiting.');
            return Command::SUCCESS;
        }

        $dryRun = $this->option('dry-run');
        $overdueOnly = $this->option('overdue-only');
        $daysOverdue = $this->option('days-overdue');

        // Refresh tax statuses BEFORE selecting reminder targets.
        // CalculateMonthlyTaxesCommand does this earlier each day; doing it
        // again here catches bills whose lag buffer has run out since, so
        // they get the overdue wording rather than the unpaid one.
        // updateOverdueTaxes() respects the ESI Wallet Lag Buffer
        // (payment.grace_period_hours, default 24h) so legitimate payers
        // don't get false-positive overdue alerts while ESI is still
        // catching up to their wallet journal.
        if (!$dryRun) {
            try {
                $flipped = $this->taxService->updateOverdueTaxes();
                if ($flipped > 0) {
                    $this->info("Refreshed tax statuses: {$flipped} record(s) flipped unpaid → overdue.");
                }
            } catch (\Throwable $e) {
                $this->warn("Failed to refresh tax statuses: {$e->getMessage()}");
                Log::warning("SendTaxRemindersCommand: updateOverdueTaxes failed", ['error' => $e->getMessage()]);
            }
        }

        // Get the configured reminder days before deadline
        $reminderDaysBefore = (int) $this->settingsService->getSetting('tax_rates.tax_reminder_days', 3);

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No notifications will be sent');
        }

        // Include both 'unpaid' (pre-grace-period) and 'overdue' (post-grace-period)
        // statuses. Querying only 'unpaid' would mean:
        //   (a) taxes past due but still within the 7-day grace period get
        //       tax_reminder spam with "Days Remaining: 0" every day.
        //   (b) taxes past the grace period (status flipped to 'overdue' by
        //       TaxCalculationService::updateOverdueTaxes) fall out of the
        //       query entirely and get NO notifications at all.
        // The per-character loop below branches between
        // sendTaxReminder and sendTaxOverdue based on each character's
        // earliest due date vs today.
        // 'partial' belongs here alongside unpaid and overdue. An invoice
        // settled in part still has a balance owing, and omitting it meant a
        // member who paid half was never chased for the rest - the invoice just
        // went quiet. Harmless when partial payments barely worked; now that
        // instalments, cascades and account balance all produce them, a partly
        // paid invoice is a normal state rather than an oddity.
        $query = MiningTax::outstanding()
            ->where('amount_owed', '>', 0);

        if ($overdueOnly) {
            $overdueDate = Carbon::now()->subDays($daysOverdue);
            $query->where(function ($q) use ($overdueDate) {
                // Use due_date if set
                $q->where(function ($inner) use ($overdueDate) {
                    $inner->whereNotNull('due_date')->where('due_date', '<', $overdueDate);
                })->orWhere(function ($inner) use ($overdueDate) {
                    // Fallback for records without due_date: period_end + grace
                    $inner->whereNull('due_date')
                          ->whereNotNull('period_end')
                          ->where('period_end', '<', $overdueDate);
                });
            });
            $this->info("Sending reminders for taxes overdue by {$daysOverdue}+ days");
        } else {
            // Send reminders for taxes whose due date is within the reminder window or already past
            $reminderThreshold = Carbon::now()->addDays($reminderDaysBefore);
            $query->where(function ($q) use ($reminderThreshold) {
                $q->where(function ($inner) use ($reminderThreshold) {
                    $inner->whereNotNull('due_date')->where('due_date', '<=', $reminderThreshold);
                })->orWhere(function ($inner) use ($reminderThreshold) {
                    // Fallback for records without due_date
                    $inner->whereNull('due_date')
                          ->whereNotNull('period_end')
                          ->where('period_end', '<', Carbon::now()->startOfDay());
                });
            });
            $this->info("Sending reminders for taxes due within {$reminderDaysBefore} days (or overdue)");
        }

        $unpaidTaxes = $query->get();

        if ($unpaidTaxes->isEmpty()) {
            $this->warn('No unpaid/overdue taxes found needing notifications');
            return Command::SUCCESS;
        }

        $this->info("Found {$unpaidTaxes->count()} tax record(s) eligible for notification");

        // Group by character to send one notification per character
        $taxesByCharacter = $unpaidTaxes->groupBy('character_id');

        // How much of an invoice has to be paid for a late one to still get the
        // gentler wording. Read once rather than per character.
        $paidThreshold = (float) ($this->settingsService->getPaymentSettings()['overdue_paid_threshold_pct'] ?? 95);

        $sentReminder = 0;
        $sentOverdue = 0;
        $errors = 0;

        foreach ($taxesByCharacter as $characterId => $taxes) {
            try {
                // What is still owed, not what was originally charged. Summing
                // amount_owed chases a member for money they have already paid
                // on a partly settled invoice.
                $totalOwed = round($taxes->sum(fn ($t) => $t->getRemainingBalance()), 2);
                $taxCount = $taxes->count();

                // Nothing left to ask for; the statuses just have not caught up.
                if ($totalOwed <= 0) {
                    continue;
                }

                // How much of this balance was already met from money we were
                // holding, so the notification can explain a figure that is
                // smaller than the invoice the member remembers.
                $creditApplied = round((float) PaymentAllocation::whereIn('mining_tax_id', $taxes->pluck('id'))
                    ->where('source', PaymentAllocation::SOURCE_CREDIT)
                    ->sum('amount'), 2);

                // Find the earliest due date among this character's outstanding taxes
                $earliestDueDate = $taxes->min('due_date');
                $dueDate = Carbon::parse($earliestDueDate);
                $dueDateOnly = $dueDate->copy()->startOfDay();

                // Branch on STATUS (not raw date) so we stay aligned with
                // TaxCalculationService::updateOverdueTaxes — which flips
                // the status only after the ESI Wallet Lag Buffer has
                // elapsed. A tax whose due_date is past but whose status is
                // still 'unpaid' (because ESI might still be delivering a
                // payment) correctly gets a reminder, not a premature
                // overdue notice.
                $isOverdue = $taxes->contains(fn($t) => $t->status === 'overdue');

                // A partly paid invoice never reaches status 'overdue', because
                // updateOverdueTaxes() only promotes 'unpaid'. Left there, a
                // token payment buys permanent immunity from the overdue
                // wording: 1m against a 1b invoice reads as "partial" forever,
                // however late it gets. MiningTax::isOverdue() has always known
                // better - it works off the due date and only excludes paid and
                // waived - so ask it, and let the operator decide how much of an
                // invoice counts as a genuine near-miss.
                if (!$isOverdue && $paidThreshold > 0) {
                    $isOverdue = $taxes->contains(function ($t) use ($paidThreshold) {
                        if ($t->status !== 'partial' || !$t->isOverdue()) {
                            return false;
                        }

                        // Of what is due, so a part waived does not count as
                        // unpaid.
                        $owed = $t->getAmountDue();

                        if ($owed <= 0) {
                            return false;
                        }

                        return (((float) ($t->amount_paid ?? 0)) / $owed) * 100 < $paidThreshold;
                    });
                }

                $today = Carbon::now()->startOfDay();

                if ($isOverdue) {
                    // Signed diff from due-date to today. If today > dueDate
                    // (the normal overdue case), this is positive = days past
                    // due. max(0, ...) is defensive — should never be negative
                    // when status='overdue' but guards against clock skew.
                    $daysOverdueForChar = max(0, (int) $dueDateOnly->diffInDays($today, false));

                    if ($dryRun) {
                        $this->line("Would send OVERDUE to character {$characterId}:");
                        $this->line("  - Total owed: " . number_format($totalOwed, 2) . " ISK");
                        $this->line("  - Outstanding records: {$taxCount}");
                        $this->line("  - Earliest due: " . $dueDate->format('Y-m-d') . " ({$daysOverdueForChar} days overdue)");
                        $sentOverdue++;
                        continue;
                    }

                    $result = $this->notificationService->sendTaxOverdue(
                        (int) $characterId,
                        (float) $totalOwed,
                        $dueDate,
                        $daysOverdueForChar,
                        ['credit_applied' => $creditApplied] + NotificationService::partWaivedContext($taxes)
                    );

                    if ($result) {
                        DB::transaction(function () use ($taxes) {
                            foreach ($taxes as $tax) {
                                $tax->update([
                                    'last_reminder_sent' => Carbon::now(),
                                    'reminder_count' => ($tax->reminder_count ?? 0) + 1,
                                ]);
                            }
                        });

                        $this->line("Sent OVERDUE to character {$characterId}: " .
                                   number_format($totalOwed, 2) . " ISK owed, due " . $dueDate->format('Y-m-d') .
                                   " ({$daysOverdueForChar} days overdue)");
                        $sentOverdue++;
                    } else {
                        $this->warn("Failed to send overdue notification to character {$characterId}");
                        $errors++;
                    }
                } else {
                    // Use SIGNED diff so dates in the past return negative,
                    // then clamp to 0. Without `false` Carbon returns
                    // abs($a - $b) which (1) goes positive again past the
                    // due date and (2) grows by one each day — produces
                    // bogus "Days Remaining: 5" pings when actually 5 days
                    // past due. The real overdue path is in the if-branch
                    // above; this else-branch only fires for unpaid taxes
                    // still within the ESI grace period (typically 24h
                    // post due date), where 0 is the correct display.
                    $daysRemaining = max(0, (int) $today->diffInDays($dueDateOnly, false));

                    if ($dryRun) {
                        $this->line("Would send REMINDER to character {$characterId}:");
                        $this->line("  - Total owed: " . number_format($totalOwed, 2) . " ISK");
                        $this->line("  - Outstanding records: {$taxCount}");
                        $this->line("  - Earliest due: " . $dueDate->format('Y-m-d') . " ({$daysRemaining} days remaining)");
                        $sentReminder++;
                        continue;
                    }

                    $result = $this->notificationService->sendTaxReminder(
                        (int) $characterId,
                        (float) $totalOwed,
                        $dueDate,
                        $daysRemaining,
                        ['credit_applied' => $creditApplied] + NotificationService::partWaivedContext($taxes)
                    );

                    if ($result) {
                        DB::transaction(function () use ($taxes) {
                            foreach ($taxes as $tax) {
                                $tax->update([
                                    'last_reminder_sent' => Carbon::now(),
                                    'reminder_count' => ($tax->reminder_count ?? 0) + 1,
                                ]);
                            }
                        });

                        $this->line("Sent REMINDER to character {$characterId}: " .
                                   number_format($totalOwed, 2) . " ISK owed, due " . $dueDate->format('Y-m-d') .
                                   " ({$daysRemaining} days remaining)");
                        $sentReminder++;
                    } else {
                        $this->warn("Failed to send reminder to character {$characterId}");
                        $errors++;
                    }
                }

            } catch (\Exception $e) {
                $this->error("Error sending notification to character {$characterId}: {$e->getMessage()}");
                $errors++;
            }
        }

        $this->info("\nNotification process complete!");
        $this->info("Reminders sent: {$sentReminder}");
        $this->info("Overdue notices sent: {$sentOverdue}");
        if ($errors > 0) {
            $this->warn("Errors: {$errors}");
        }

        if ($dryRun && ($sentReminder + $sentOverdue) > 0) {
            $this->info("\nRun without --dry-run to actually send these notifications");
        }

        return Command::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
