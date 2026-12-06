<?php

namespace MiningManager\Services\Tax;

use Carbon\Carbon;
use MiningManager\Models\MiningTax;
use MiningManager\Models\PaymentAllocation;

/**
 * The money figures the tax pages put in their summary cards.
 *
 * Every card used to ask its own question of mining_taxes by status, and every
 * one of them left part-paid bills out: "owed" was the bill total of unpaid
 * bills only, "collected" was fully paid bills only. A member who had paid
 * anything on a bill vanished from both, which is how Tax Overview could show
 * nothing owed for somebody with three quarters of a billion outstanding.
 */
class TaxTotals
{
    /**
     * What a set of bills still has to pay, split into late and not yet late.
     *
     * Sums what is left on each bill rather than what it was for. A part-paid
     * bill keeps status Partial however late it gets, so it is counted as late
     * once isOverdue() says so: the same rule as the red badge Tax Overview
     * shows beside it and the overdue wording the reminders use.
     *
     * Each half also says what its bills were for, how much of that was
     * waived and how much already paid, so a card can show how what is left
     * came about: billed, less waived, less paid.
     *
     * @param \Illuminate\Database\Eloquent\Builder $bills already scoped to whoever is looking
     * @return array{owed: float, owed_count: int, owed_billed: float, owed_waived: float, owed_paid: float, overdue: float, overdue_count: int, overdue_billed: float, overdue_waived: float, overdue_paid: float}
     */
    public static function outstanding($bills): array
    {
        $totals = [];
        foreach (['owed', 'overdue'] as $key) {
            $totals += [$key => 0.0, $key . '_count' => 0, $key . '_billed' => 0.0, $key . '_waived' => 0.0, $key . '_paid' => 0.0];
        }

        $open = (clone $bills)->outstanding()
            ->get(array_merge(['id', 'status', 'due_date', 'period_end', 'month'], MiningTax::moneyColumns()));

        foreach ($open as $bill) {
            $late = $bill->status === 'overdue'
                || ($bill->status === 'partial' && $bill->isOverdue());

            $key = $late ? 'overdue' : 'owed';
            $totals[$key] += $bill->getRemainingBalance();
            $totals[$key . '_count']++;
            $totals[$key . '_billed'] += (float) $bill->amount_owed;
            $totals[$key . '_waived'] += $bill->getPartWaived();
            $totals[$key . '_paid'] += min((float) ($bill->amount_paid ?? 0), $bill->getAmountDue());
        }

        foreach ($totals as $name => $value) {
            if (is_float($value)) {
                $totals[$name] = round($value, 2);
            }
        }

        return $totals;
    }

    /**
     * Money credited to a set of bills during this calendar month.
     *
     * Read from the allocation ledger, which records every payment on its own
     * line with the day it landed, so a bill paid in instalments counts each
     * instalment in the month it arrived. The bill row only remembers its most
     * recent payment, and its status says nothing until the last one.
     *
     * Every way money reaches a bill writes an allocation since the payment
     * cutover: wallet matches, cascades, account balance, Mark Paid and a
     * status change to Paid.
     *
     * @param \Illuminate\Database\Eloquent\Builder $bills already scoped to whoever is looking
     * @return array{amount: float, bills: int}
     */
    public static function collectedThisMonth($bills): array
    {
        return self::collectedBetween($bills, Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth());
    }

    /**
     * Money credited to a set of bills between two moments, from the same
     * allocation ledger, and how many bills it went to.
     *
     * @param \Illuminate\Database\Eloquent\Builder $bills already scoped to whoever is looking
     * @return array{amount: float, bills: int}
     */
    public static function collectedBetween($bills, Carbon $from, Carbon $to): array
    {
        $allocations = PaymentAllocation::whereIn('mining_tax_id', (clone $bills)->select('id'))
            ->whereBetween('allocated_at', [$from, $to]);

        return [
            'amount' => round((float) (clone $allocations)->sum('amount'), 2),
            'bills' => (int) (clone $allocations)->distinct()->count('mining_tax_id'),
        ];
    }

    /**
     * What was let off on a set of bills during this calendar month, waived
     * whole or in part, or exempted, and on how many bills. Counted in the
     * month it was let off, as Collected counts a payment in the month it
     * arrived. A bill let off before that was recorded has no date, so it is
     * in no month.
     *
     * @param \Illuminate\Database\Eloquent\Builder $bills already scoped to whoever is looking
     * @return array{amount: float, bills: int}
     */
    public static function writtenOffThisMonth($bills): array
    {
        if (!MiningTax::recordsWriteOff()) {
            return ['amount' => 0.0, 'bills' => 0];
        }

        $partWaiver = MiningTax::recordsPartWaiver();

        $letOff = (clone $bills)
            ->where(function ($q) use ($partWaiver) {
                $q->whereIn('status', MiningTax::WRITTEN_OFF_STATUSES);

                if ($partWaiver) {
                    $q->orWhere('waived_amount', '>', 0);
                }
            })
            ->whereBetween('written_off_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->get(array_merge(['id', 'status'], MiningTax::moneyColumns()));

        return [
            'amount' => round($letOff->sum(fn (MiningTax $bill) => $bill->getWrittenOffAmount()), 2),
            'bills' => $letOff->count(),
        ];
    }
}
