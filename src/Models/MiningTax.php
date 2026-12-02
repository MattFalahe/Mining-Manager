<?php

namespace MiningManager\Models;

use MiningManager\Models\Concerns\HasCharacterName;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use MiningManager\Integrations\ManagerCoreEvents;
use MiningManager\Services\Tax\PartPaymentEpoch;
use MiningManager\Services\Tax\TaxPeriodHelper;
use Seat\Eveapi\Models\Character\CharacterInfo;
use Seat\Eveapi\Models\Character\CharacterAffiliation;

class MiningTax extends Model
{
    use SoftDeletes;
    use HasCharacterName;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mining_taxes';

    /**
     * Statuses that still have money owing on them.
     *
     * A part-paid bill is one of them however late it gets. Its status records
     * how much is covered, not whether it is settled; lateness is worked out from
     * the due date instead (see isOverdue()).
     */
    public const OUTSTANDING_STATUSES = ['unpaid', 'partial', 'overdue'];

    /**
     * Statuses of a bill a director let off. Nothing is owed on it, it never
     * goes overdue, and it counts as never billed.
     */
    public const WRITTEN_OFF_STATUSES = ['waived', 'exempted'];

    /**
     * Shares of a bill, in percent, that can be waived while the rest is
     * still collected. Waiving 100% is a whole waive: status waived.
     */
    public const PART_WAIVE_SHARES = [25, 50, 75];

    /**
     * tax_profile on a bill billed by the Global profile. A bill billed by a
     * configured corporation's profile holds that corporation's id, and one
     * from before tax profiles holds nothing.
     */
    public const GLOBAL_PROFILE = 'global';

    private static bool $recordsTaxProfile = false;
    private static int $recordsTaxProfileCheckedAt = 0;

    private static bool $recordsWriteOff = false;
    private static int $recordsWriteOffCheckedAt = 0;

    private static bool $recordsPartWaiver = false;
    private static int $recordsPartWaiverCheckedAt = 0;

    protected static function booted(): void
    {
        // When and by whom a bill was let off goes with the status however
        // it gets there: Waive, Change Status, or anything else that saves
        // the bill. A bill open again was not let off, so what said it was
        // comes off with the status.
        static::saving(function (MiningTax $tax) {
            if (!$tax->isDirty('status') || !self::recordsWriteOff()) {
                return;
            }

            $writtenOff = in_array($tax->status, self::WRITTEN_OFF_STATUSES, true);
            $wasWrittenOff = in_array($tax->getOriginal('status'), self::WRITTEN_OFF_STATUSES, true);

            if ($writtenOff && !$wasWrittenOff) {
                // A bill waived in part already says who waived that part,
                // when and why. Letting off the whole bill is a new decision,
                // so it takes the place of those unless the caller set them.
                $tax->written_off_at = $tax->isDirty('written_off_at') ? $tax->written_off_at : Carbon::now();
                $tax->written_off_by = $tax->isDirty('written_off_by') ? $tax->written_off_by : (auth()->check() ? auth()->id() : null);

                if (!$tax->isDirty('written_off_reason')) {
                    $tax->written_off_reason = null;
                }

                // The part waived is inside the whole bill let off now.
                if (self::recordsPartWaiver()) {
                    $tax->waived_amount = null;
                }
            } elseif (!$writtenOff && $wasWrittenOff) {
                $tax->written_off_at = null;
                $tax->written_off_by = null;
                $tax->written_off_reason = null;
            }
        });

        // A bill paid off is announced once, when its status turns paid,
        // however the money came: the wallet, held credit, Mark as Paid,
        // Change Status or the bulk mark. A bill let off is announced when
        // it turns waived or exempted, and one that was either and is open
        // again when it turns unpaid, partial or overdue. All of them save
        // the bill.
        static::updated(function (MiningTax $tax) {
            if (!$tax->wasChanged('status')) {
                return;
            }

            $was = $tax->getOriginal('status');

            if ($tax->status === 'paid') {
                ManagerCoreEvents::taxPaid($tax);
            } elseif (in_array($tax->status, self::WRITTEN_OFF_STATUSES, true)) {
                ManagerCoreEvents::taxWrittenOff($tax);
            } elseif (($was === 'paid' || in_array($was, self::WRITTEN_OFF_STATUSES, true))
                && in_array($tax->status, ['unpaid', 'partial', 'overdue'], true)) {
                ManagerCoreEvents::taxReopened($tax, (string) $was);
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'character_id',
        'month',
        'period_type',
        'period_start',
        'period_end',
        'amount_owed',
        'amount_paid',
        'status',
        'calculated_at',
        'paid_at',
        'last_reminder_sent',
        'reminder_count',
        'transaction_id',
        'notes',
        'due_date',
        'triggered_by',
        'tax_profile',
        'written_off_at',
        'written_off_by',
        'written_off_reason',
        'waived_amount',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'month' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'due_date' => 'date',
        'amount_owed' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'calculated_at' => 'datetime',
        'paid_at' => 'datetime',
        'last_reminder_sent' => 'datetime',
        'reminder_count' => 'integer',
        'written_off_at' => 'datetime',
        'waived_amount' => 'decimal:2',
    ];

    /**
     * Get the character that owns the tax record.
     */
    public function character()
    {
        return $this->belongsTo(CharacterInfo::class, 'character_id', 'character_id');
    }

    /**
     * Whether bills record the tax profile that made them yet. A queue worker
     * can start on the new code before the update's migrations have added
     * tax_profile, so a "no" is asked again after a while. A "yes" stays.
     */
    public static function recordsTaxProfile(): bool
    {
        if (!self::$recordsTaxProfile && time() - self::$recordsTaxProfileCheckedAt >= 30) {
            self::$recordsTaxProfileCheckedAt = time();

            try {
                self::$recordsTaxProfile = Schema::hasColumn('mining_taxes', 'tax_profile');
            } catch (\Throwable $e) {
                self::$recordsTaxProfile = false;
            }
        }

        return self::$recordsTaxProfile;
    }

    /**
     * Whether bills record who let them off yet, asked again after a while
     * for the same reason as recordsTaxProfile().
     */
    public static function recordsWriteOff(): bool
    {
        if (!self::$recordsWriteOff && time() - self::$recordsWriteOffCheckedAt >= 30) {
            self::$recordsWriteOffCheckedAt = time();

            try {
                self::$recordsWriteOff = Schema::hasColumn('mining_taxes', 'written_off_at');
            } catch (\Throwable $e) {
                self::$recordsWriteOff = false;
            }
        }

        return self::$recordsWriteOff;
    }

    /**
     * Whether bills can be waived in part yet, asked again after a while for
     * the same reason as recordsTaxProfile().
     */
    public static function recordsPartWaiver(): bool
    {
        if (!self::$recordsPartWaiver && time() - self::$recordsPartWaiverCheckedAt >= 30) {
            self::$recordsPartWaiverCheckedAt = time();

            try {
                self::$recordsPartWaiver = Schema::hasColumn('mining_taxes', 'waived_amount');
            } catch (\Throwable $e) {
                self::$recordsPartWaiver = false;
            }
        }

        return self::$recordsPartWaiver;
    }

    /**
     * The money columns a bill needs loaded to say what is due and what is
     * left on it, for queries that pick their columns.
     *
     * @return array<int, string>
     */
    public static function moneyColumns(): array
    {
        return self::recordsPartWaiver()
            ? ['amount_owed', 'amount_paid', 'waived_amount']
            : ['amount_owed', 'amount_paid'];
    }

    /**
     * getAmountDue() as SQL, for sums the database does: what a bill is for
     * less any part waived.
     */
    public static function amountDueSql(string $table = ''): string
    {
        $prefix = $table !== '' ? $table . '.' : '';

        return self::recordsPartWaiver()
            ? "({$prefix}amount_owed - COALESCE({$prefix}waived_amount, 0))"
            : "{$prefix}amount_owed";
    }

    /**
     * Whether the bill was let off, waived or exempted.
     */
    public function isWrittenOff(): bool
    {
        return in_array($this->status, self::WRITTEN_OFF_STATUSES, true);
    }

    /**
     * What was let off on the bill, whole or in part.
     *
     * Let off whole: the bill less what is still paid on it. Letting a bill
     * off moves what was paid to the member's balance, so that is usually
     * the whole bill. A payment quoting a let-off bill's code goes to the
     * member's balance, not the bill, so this never moves afterwards.
     *
     * Waived in part: the part waived. The rest is still being collected.
     */
    public function getWrittenOffAmount(): float
    {
        if ($this->isWrittenOff()) {
            return max(0.0, round((float) $this->amount_owed - (float) ($this->amount_paid ?? 0), 2));
        }

        return $this->getPartWaived();
    }

    /**
     * ISK of the bill waived while the rest is still collected. Nothing on a
     * bill let off whole: all of it is let off there.
     */
    public function getPartWaived(): float
    {
        if ($this->isWrittenOff()) {
            return 0.0;
        }

        return min((float) $this->amount_owed, max(0.0, round((float) ($this->waived_amount ?? 0), 2)));
    }

    /**
     * Whether part of the bill was waived and the rest is still collected.
     */
    public function isPartWaived(): bool
    {
        return $this->getPartWaived() > 0;
    }

    /**
     * The share of the bill waived in part, in whole percent, or null when
     * none was.
     */
    public function getPartWaivedShare(): ?int
    {
        $owed = (float) $this->amount_owed;
        $waived = $this->getPartWaived();

        if ($waived <= 0 || $owed <= 0) {
            return null;
        }

        return (int) round($waived / $owed * 100);
    }

    /**
     * What the member is asked to pay on the bill: what it was for less any
     * part waived. Everything that decides whether a bill is settled, and
     * how much a payment can put on it, goes by this rather than amount_owed.
     */
    public function getAmountDue(): float
    {
        return max(0.0, round((float) $this->amount_owed - $this->getPartWaived(), 2));
    }

    /**
     * Take $moved off what is paid on the bill, without saving it, and say
     * what is left paid. A bill with nothing left paid has no payment date
     * or payment either.
     */
    public function takeOffPaid(float $moved): float
    {
        $left = round(max(0.0, (float) ($this->amount_paid ?? 0) - $moved), 2);

        $this->amount_paid = $left;

        if ($left <= 0) {
            $this->paid_at = null;
            $this->transaction_id = null;
        }

        return $left;
    }

    /**
     * Members' bills: billed by a configured corporation's profile, or for a
     * bill from before tax profiles, whose main is in one now.
     *
     * @param array<int, int> $memberCorporationIds
     */
    public function scopeBilledToMembers($query, array $memberCorporationIds)
    {
        $inMemberCorporationNow = fn ($bills) => $bills->whereIn('character_id', fn ($members) => $members
            ->select('character_id')
            ->from('character_affiliations')
            ->whereIn('corporation_id', $memberCorporationIds));

        if (!self::recordsTaxProfile()) {
            return $query->where($inMemberCorporationNow);
        }

        return $query->where(function ($bills) use ($inMemberCorporationNow) {
            $bills->where(fn ($billed) => $billed->whereNotNull('tax_profile')->where('tax_profile', '!=', self::GLOBAL_PROFILE))
                ->orWhere(fn ($older) => $inMemberCorporationNow($older->whereNull('tax_profile')));
        });
    }

    /**
     * Non-members' bills: billed by the Global profile, or for a bill from
     * before tax profiles, whose main is outside the configured corporations
     * now.
     *
     * @param array<int, int> $memberCorporationIds
     */
    public function scopeBilledToNonMembers($query, array $memberCorporationIds)
    {
        $outsideMemberCorporationsNow = fn ($bills) => $bills->whereIn('character_id', fn ($others) => $others
            ->select('character_id')
            ->from('character_affiliations')
            ->whereNotIn('corporation_id', $memberCorporationIds));

        if (!self::recordsTaxProfile()) {
            return $query->where($outsideMemberCorporationsNow);
        }

        return $query->where(function ($bills) use ($outsideMemberCorporationsNow) {
            $bills->where('tax_profile', self::GLOBAL_PROFILE)
                ->orWhere(fn ($older) => $outsideMemberCorporationsNow($older->whereNull('tax_profile')));
        });
    }

    /**
     * Whether this is a member's bill, by the same rule as billedToMembers().
     *
     * @param array<int, int> $memberCorporationIds
     */
    public function isBilledToMember(array $memberCorporationIds): bool
    {
        if ($this->tax_profile !== null) {
            return $this->tax_profile !== self::GLOBAL_PROFILE;
        }

        return in_array($this->corporation_id, $memberCorporationIds, true);
    }

    /**
     * Get the character affiliation (contains corporation_id).
     */
    public function affiliation()
    {
        return $this->belongsTo(CharacterAffiliation::class, 'character_id', 'character_id');
    }

    /**
     * Get the corporation ID for this tax record's character.
     *
     * Current corporation lives in character_affiliations — SeAT dropped
     * the corporation_id column from character_infos in 2019, so any
     * previous fallback reading $this->character->corporation_id was a
     * dead branch (isset() on an Eloquent dynamic attribute with no
     * backing column is always false).
     *
     * @return int|null
     */
    public function getCorporationIdAttribute(): ?int
    {
        if ($this->affiliation && $this->affiliation->corporation_id) {
            return $this->affiliation->corporation_id;
        }

        return null;
    }

    /**
     * Get the formatted period label for display.
     * Monthly: "March 2026", Biweekly: "Mar 1-14, 2026", Weekly: "Mar 3-9, 2026"
     *
     * @return string
     */
    public function getFormattedPeriodAttribute(): string
    {
        $type = $this->period_type ?? 'monthly';
        $start = $this->period_start ?? $this->month;
        $end = $this->period_end;

        if (!$start) {
            return 'Unknown';
        }

        if (!$end) {
            return Carbon::parse($start)->format('F Y');
        }

        $start = Carbon::parse($start);
        $end = Carbon::parse($end);

        return match ($type) {
            'biweekly' => $start->format('M j') . '-' . $end->format('j, Y'),
            'weekly' => $start->format('M j') . '-' . (
                $start->month === $end->month
                    ? $end->format('j, Y')
                    : $end->format('M j, Y')
            ),
            default => $start->format('F Y'),
        };
    }

    /**
     * Get the tax invoices for this tax record.
     */
    public function taxInvoices()
    {
        return $this->hasMany(TaxInvoice::class, 'mining_tax_id');
    }

    /**
     * Get the tax codes for this tax record.
     */
    public function taxCodes()
    {
        return $this->hasMany(TaxCode::class, 'mining_tax_id');
    }

    /**
     * Scope a query to bills with money still owing on them, part-paid included.
     */
    public function scopeOutstanding($query)
    {
        return $query->whereIn('status', self::OUTSTANDING_STATUSES);
    }

    /**
     * Scope a query to the bills theft detection treats as unpaid.
     *
     * Unpaid and overdue, always. A part-paid bill joins them only if it was
     * raised after the part-payment cutover: before it, any payment at all took
     * a bill off this list, and bills raised then keep that rule so upgrading
     * does not open incidents over debts nobody was chasing. A bill with no
     * created_at counts as raised before.
     */
    public function scopeUnpaidForTheft($query)
    {
        $epoch = PartPaymentEpoch::get();

        return $query->where(function ($q) use ($epoch) {
            $q->whereIn('status', ['unpaid', 'overdue']);

            if ($epoch !== null) {
                $q->orWhere(function ($partPaid) use ($epoch) {
                    $partPaid->where('status', 'partial')
                        ->where('created_at', '>=', $epoch);
                });
            }
        });
    }

    /**
     * Scope a query to only include unpaid taxes.
     */
    public function scopeUnpaid($query)
    {
        return $query->where('status', 'unpaid');
    }

    /**
     * Scope a query to only include overdue taxes.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }

    /**
     * Scope a query to only include paid taxes.
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope a query to filter by calendar month (for charts and backward compat).
     */
    public function scopeForMonth($query, $month)
    {
        return $query->where('month', $month);
    }

    /**
     * Scope a query to filter by period start date.
     */
    public function scopeForPeriod($query, $periodStart)
    {
        return $query->where('period_start', $periodStart);
    }

    /**
     * Scope a query to filter by period type.
     */
    public function scopeOfType($query, string $periodType)
    {
        return $query->where('period_type', $periodType);
    }

    /**
     * Check if tax is overdue.
     * Uses period_end + grace period (or due_date if set).
     *
     * The due date is a day, not a moment: paying any time on it is on time,
     * so the bill only becomes late once that day is over.
     */
    public function isOverdue()
    {
        if ($this->status === 'paid' || in_array($this->status, self::WRITTEN_OFF_STATUSES, true)) {
            return false;
        }

        return now()->greaterThan($this->effectiveDueDate()->copy()->endOfDay());
    }

    /**
     * The date payment is due by. Records made before due dates were stored
     * fall back to the end of their period plus the grace period.
     */
    public function effectiveDueDate(): Carbon
    {
        if ($this->due_date) {
            return Carbon::parse($this->due_date);
        }

        $settingsService = app(\MiningManager\Services\Configuration\SettingsManagerService::class);
        $gracePeriod = (int) $settingsService->getSetting('exemptions.grace_period_days',
            config('mining-manager.tax_payment.grace_period_days', 7));
        $periodEnd = $this->period_end ?? $this->month->copy()->endOfMonth();

        return Carbon::parse($periodEnd)->addDays($gracePeriod);
    }

    /**
     * Whole days from today to the due date: positive while there is time left,
     * 0 on the day itself, negative once it has passed.
     *
     * Counted in calendar days rather than hours, so "2 days left" does not
     * become "1 day left" halfway through the afternoon.
     */
    public function daysUntilDue(): int
    {
        $today = now()->startOfDay();
        $due = $this->effectiveDueDate()->copy()->startOfDay();

        // Rounded rather than floored so a clock change in a non-UTC install
        // cannot turn a 23 hour day into zero days.
        return (int) round(($due->getTimestamp() - $today->getTimestamp()) / 86400);
    }

    /**
     * The countdown in words: days left to pay, due today, or days late.
     */
    public function dueCountdown(): string
    {
        $days = $this->daysUntilDue();

        if ($days > 0) {
            return trans_choice('mining-manager::taxes.due_in_days', $days, ['count' => $days]);
        }

        if ($days === 0) {
            return trans('mining-manager::taxes.due_today');
        }

        return trans_choice('mining-manager::taxes.days_late', -$days, ['count' => -$days]);
    }

    /**
     * What is still to pay: what is due on the bill less everything paid
     * against it.
     *
     * Never negative. Anything paid beyond the bill is held as account credit,
     * not owed back on the bill.
     */
    public function getRemainingBalance(): float
    {
        return max(0.0, round($this->getAmountDue() - (float) ($this->amount_paid ?? 0), 2));
    }

    /**
     * Check if fully paid.
     */
    public function isFullyPaid()
    {
        return (float) $this->amount_paid >= $this->getAmountDue();
    }

    /**
     * How much of what is due has been paid, in percent.
     */
    public function getPaymentPercentage()
    {
        $due = $this->getAmountDue();

        if ($due <= 0) {
            return 100;
        }

        return ((float) $this->amount_paid / $due) * 100;
    }
}
