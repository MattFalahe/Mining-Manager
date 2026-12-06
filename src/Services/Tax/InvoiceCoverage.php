<?php

namespace MiningManager\Services\Tax;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MiningManager\Models\MiningTax;

/**
 * Is a ledger row already accounted for on an invoice somebody has been sent?
 *
 * Several places need to know this and they must all agree, so the rule lives
 * here once rather than being re-expressed as a slightly different query each
 * time. An invoice counts as issued when a payment code has been generated for
 * it, money has arrived against it, part of it was waived, or its status
 * already says paid, partial or let off -- the same conditions
 * TaxCalculationService::invoiceFreezeReason() applies at the invoice level.
 *
 * An invoice belongs to a player rather than to the character that mined. Tax
 * is worked out per account and stored under the main, so an alt's mining sits
 * on an invoice carrying a different character id. Coverage therefore looks
 * across every character on the row's SeAT user, the same ownership rule
 * ResolvesCharacterOwnership uses. Matching on the row's own character alone
 * would never treat an alt's mining as billed.
 *
 * A row that is covered is evidence of what somebody was billed. It does not
 * get deleted, shrunk, re-rated or reclassified, whatever else the pipeline
 * would normally do to it.
 */
class InvoiceCoverage
{
    /**
     * characterId => list of [start, end] date strings for issued invoices.
     * Loaded once per character; process-ledger walks many rows per character,
     * so this keeps the row-level check off the database.
     */
    private static array $ranges = [];

    private static ?string $lastCovered = null;
    private static int $lastCoveredAt = 0;

    /**
     * The last day any issued invoice covers, on anybody's account, as a date
     * string, or null while none has been issued. A day up to here keeps
     * what it was billed for somebody, so nothing can change it for everyone.
     * Read again after a minute, since bill runs move it.
     */
    public static function lastCoveredDay(): ?string
    {
        if (self::$lastCoveredAt > 0 && time() - self::$lastCoveredAt < 60) {
            return self::$lastCovered;
        }

        try {
            $day = DB::table('mining_taxes as t')
                ->leftJoin('mining_tax_codes as c', 'c.mining_tax_id', '=', 't.id')
                ->where(fn ($q) => self::issued($q))
                ->selectRaw('MAX(COALESCE(t.period_end, LAST_DAY(COALESCE(t.period_start, t.month)))) as last_day')
                ->value('last_day');

            self::$lastCovered = $day ? Carbon::parse($day)->toDateString() : null;
        } catch (\Throwable $e) {
            // As with a single row: when it cannot be told, every day up to
            // yesterday counts as billed.
            Log::warning('Mining Manager: could not read the last invoiced day, treating every day before today as billed', [
                'error' => $e->getMessage(),
            ]);
            self::$lastCovered = Carbon::yesterday()->toDateString();
        }

        self::$lastCoveredAt = time();

        return self::$lastCovered;
    }

    /**
     * Whether an issued invoice covers this character's mining on this date.
     *
     * @param mixed $date
     */
    public static function coversRow(int $characterId, $date): bool
    {
        if ($date === null || $date === '') {
            return false;
        }

        try {
            $day = Carbon::parse($date)->toDateString();
        } catch (\Throwable $e) {
            // An unreadable date is not something to make deletion decisions on.
            return true;
        }

        foreach (self::rangesFor($characterId) as [$start, $end]) {
            if ($day >= $start && $day <= $end) {
                return true;
            }
        }

        return false;
    }

    /**
     * Exclude covered rows from a mining_ledger query.
     *
     * @param \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder $query
     */
    public static function excludeFrom($query, string $table = 'mining_ledger'): void
    {
        $statuses = self::issuedStatuses();
        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $partWaived = MiningTax::recordsPartWaiver() ? ' OR t.waived_amount > 0' : '';

        $query->whereRaw("NOT EXISTS (
            SELECT 1
            FROM mining_taxes t
            LEFT JOIN mining_tax_codes c
                   ON c.mining_tax_id = t.id
            WHERE (
                    t.character_id = {$table}.character_id
                    OR t.character_id IN (
                        SELECT rt_alt.character_id
                        FROM refresh_tokens rt_self
                        JOIN refresh_tokens rt_alt
                          ON rt_alt.user_id = rt_self.user_id
                        WHERE rt_self.character_id = {$table}.character_id
                    )
                  )
              AND {$table}.date >= COALESCE(t.period_start, t.month)
              AND {$table}.date <= COALESCE(
                    t.period_end,
                    LAST_DAY(COALESCE(t.period_start, t.month))
                  )
              AND (t.status IN ({$placeholders}) OR t.amount_paid > 0 OR c.id IS NOT NULL{$partWaived})
        )", $statuses);
    }

    /**
     * Statuses that pin an invoice on their own: paid or part paid, and let
     * off, since what was let off is the bill less what was paid on it.
     *
     * @return array<int, string>
     */
    public static function issuedStatuses(): array
    {
        return array_merge(['paid', 'partial'], MiningTax::WRITTEN_OFF_STATUSES);
    }

    /**
     * The issued-invoice condition on mining_taxes as t joined to its codes
     * as c: an issued status, money on it, a code, or a share waived, since
     * that share is of the bill as it stands.
     *
     * @param \Illuminate\Database\Query\Builder $q
     */
    private static function issued($q): void
    {
        $q->whereIn('t.status', self::issuedStatuses())
          ->orWhere('t.amount_paid', '>', 0)
          ->orWhereNotNull('c.id');

        if (MiningTax::recordsPartWaiver()) {
            $q->orWhere('t.waived_amount', '>', 0);
        }
    }

    /**
     * Issued-invoice periods covering one character's mining, loaded once.
     *
     * period_start/period_end are the modern columns; older records carry only
     * `month`, so fall back to that month's span.
     *
     * @return array<int, array{0:string,1:string}>
     */
    private static function rangesFor(int $characterId): array
    {
        if (array_key_exists($characterId, self::$ranges)) {
            return self::$ranges[$characterId];
        }

        $ranges = [];

        try {
            $rows = DB::table('mining_taxes as t')
                ->leftJoin('mining_tax_codes as c', 'c.mining_tax_id', '=', 't.id')
                ->where(function ($q) use ($characterId) {
                    $q->where('t.character_id', $characterId)
                      ->orWhereIn('t.character_id', function ($account) use ($characterId) {
                          $account->select('rt_alt.character_id')
                              ->from('refresh_tokens as rt_self')
                              ->join('refresh_tokens as rt_alt', 'rt_alt.user_id', '=', 'rt_self.user_id')
                              ->where('rt_self.character_id', $characterId);
                      });
                })
                ->where(fn ($q) => self::issued($q))
                ->select('t.period_start', 't.period_end', 't.month')
                ->distinct()
                ->get();

            foreach ($rows as $row) {
                $start = $row->period_start ?? $row->month;

                if (! $start) {
                    continue;
                }

                $start = Carbon::parse($start);
                $end = $row->period_end
                    ? Carbon::parse($row->period_end)
                    : $start->copy()->endOfMonth();

                $ranges[] = [$start->toDateString(), $end->toDateString()];
            }
        } catch (\Throwable $e) {
            // If we cannot tell, assume covered. Skipping a cleanup is
            // recoverable; deleting a row behind a paid invoice is not.
            Log::warning('Mining Manager: could not read invoice coverage, treating mining as covered', [
                'character_id' => $characterId,
                'error' => $e->getMessage(),
            ]);

            return self::$ranges[$characterId] = [['0000-01-01', '9999-12-31']];
        }

        return self::$ranges[$characterId] = $ranges;
    }

    /**
     * Drop the memo. Long-running commands should call this between runs so a
     * newly generated invoice is seen.
     */
    public static function flush(): void
    {
        self::$ranges = [];
        self::$lastCoveredAt = 0;
    }
}
