<?php

namespace MiningManager\Services\Tax;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use MiningManager\Models\MiningTax;
use MiningManager\Models\TaxCode;

/**
 * Let a bill off, whole or in part: the corporation will not collect it, or
 * will collect only the rest.
 *
 * Mark as Paid was the only way to close a bill nobody was going to pay, and
 * it recorded ISK that never reached the wallet, so Collected ran ahead of
 * what the corporation actually took in. A waived bill records nothing as
 * collected, and whatever was paid on it moves to the member's balance, where
 * the next wallet check pays their oldest open bill with it. A payment made
 * before the waive so ends up where one made after it does.
 *
 * A share is of the whole bill, not of what is left on it, so 100% is the
 * whole waive and a part waive treats what was paid the same way: the member
 * owes the rest of the bill, and anything they paid beyond that moves to
 * their balance. While the bill is still open the share can be changed either
 * way, or taken off.
 *
 * The bill's payment code stays as it is. A payment quoting it later goes to
 * the member's other open bills and then their balance, as for any bill let
 * off, so what was let off never changes afterwards.
 */
class TaxWaiver
{
    /**
     * @param int $share percent of the whole bill: 100, one of
     *                   MiningTax::PART_WAIVE_SHARES, or 0 to take a part
     *                   waiver off
     *
     * @return array{tax: MiningTax, share: int, waived: float, moved: float, stays: float, left: float}
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \DomainException when the bill cannot be waived as asked
     */
    public function waive(int $taxId, string $reason, ?int $userId, string $userName, ?int $actorId = null, int $share = 100): array
    {
        $reason = trim($reason);

        if ($share !== 100 && $share !== 0 && !in_array($share, MiningTax::PART_WAIVE_SHARES, true)) {
            throw new \DomainException(trans('mining-manager::taxes.waive_share_invalid'));
        }

        if ($share !== 100 && !MiningTax::recordsPartWaiver()) {
            throw new \DomainException(trans('mining-manager::taxes.waive_part_not_ready'));
        }

        return DB::transaction(function () use ($taxId, $reason, $userId, $userName, $actorId, $share) {
            // Locked like Mark as Paid locks it: a wallet payment landing
            // meanwhile would otherwise be let off with the rest.
            $tax = MiningTax::where('id', $taxId)->lockForUpdate()->firstOrFail();

            if (!in_array($tax->status, MiningTax::OUTSTANDING_STATUSES, true)) {
                $key = $share !== 100 && $tax->isPartWaived()
                    ? 'mining-manager::taxes.waive_part_closed'
                    : 'mining-manager::taxes.waive_not_owed';

                throw new \DomainException(trans($key, [
                    'status' => trans('mining-manager::taxes.' . $tax->status),
                ]));
            }

            return $share === 100
                ? $this->waiveWhole($tax, $reason, $userId, $userName, $actorId)
                : $this->waivePart($tax, $share, $reason, $userId, $userName, $actorId);
        });
    }

    private function waiveWhole(MiningTax $tax, string $reason, ?int $userId, string $userName, ?int $actorId): array
    {
        $paid = round((float) ($tax->amount_paid ?? 0), 2);
        $moved = $paid > 0
            ? app(PaymentAllocationService::class)->holdPaymentsOfLetOffBill(
                $tax,
                $actorId ?? $userId,
                "Taken off bill #{$tax->id} when {$userName} waived it"
            )
            : 0.0;
        $stays = $tax->takeOffPaid($moved);

        $tax->status = 'waived';

        if (MiningTax::recordsPartWaiver()) {
            $tax->waived_amount = null;
        }

        $waived = $tax->getWrittenOffAmount();

        $note = Carbon::now()->format('Y-m-d H:i') . " - Waived by {$userName}: "
            . number_format($waived, 0) . ' ISK let off.'
            . ($moved > 0 ? ' ' . number_format($moved, 0) . " ISK paid on it moved to the member's balance." : '')
            . ($stays > 0 ? ' ' . number_format($stays, 0) . ' ISK credited before payments were recorded one by one stays on it.' : '')
            . "\nReason: {$reason}";

        $tax->notes = $tax->notes ? $tax->notes . "\n\n" . $note : $note;

        if (MiningTax::recordsWriteOff()) {
            $tax->written_off_at = Carbon::now();
            $tax->written_off_by = $userId;
            $tax->written_off_reason = $reason;
        }

        $tax->save();

        return ['tax' => $tax, 'share' => 100, 'waived' => $waived, 'moved' => $moved, 'stays' => $stays, 'left' => 0.0];
    }

    /**
     * Waive a share of the bill, change the share, or take it off (share 0).
     * The bill stays open for the rest, unless what was paid already covers
     * it, and then it is paid.
     */
    private function waivePart(MiningTax $tax, int $share, string $reason, ?int $userId, string $userName, ?int $actorId): array
    {
        $owed = round((float) $tax->amount_owed, 2);
        $before = $tax->getPartWaived();
        $waived = $share > 0 ? round($owed * $share / 100, 2) : 0.0;

        if ($share > 0 && $owed <= 0) {
            throw new \DomainException(trans('mining-manager::taxes.waive_not_owed', [
                'status' => trans('mining-manager::taxes.' . $tax->status),
            ]));
        }

        if (abs($waived - $before) < 0.01) {
            throw new \DomainException($share > 0
                ? trans('mining-manager::taxes.waive_part_same', ['share' => $share])
                : trans('mining-manager::taxes.waive_part_none'));
        }

        // What the member paid beyond the share they still owe goes to their
        // balance, the way all of it does when the whole bill is waived.
        $due = round($owed - $waived, 2);
        $excess = round((float) ($tax->amount_paid ?? 0) - $due, 2);
        $moved = $excess >= PaymentAllocationService::SETTLED_TOLERANCE
            ? app(PaymentAllocationService::class)->holdExcessOfPartWaivedBill(
                $tax,
                $excess,
                $actorId ?? $userId,
                "Paid beyond what is due on bill #{$tax->id} after {$userName} waived {$share}% of it"
            )
            : 0.0;

        if ($moved > 0) {
            $tax->takeOffPaid($moved);
        }

        $tax->waived_amount = $waived > 0 ? $waived : null;
        $left = $tax->getRemainingBalance();

        if ($left < PaymentAllocationService::SETTLED_TOLERANCE) {
            // Under the tolerance a payment is settled too, so nothing is
            // left to ask for.
            $left = 0.0;
            $tax->status = 'paid';
            $tax->paid_at = $tax->paid_at ?? Carbon::now();

            TaxCode::where('mining_tax_id', $tax->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'used',
                    'used_at' => Carbon::now(),
                ]);
        }

        $stamp = Carbon::now()->format('Y-m-d H:i');
        $note = ($waived > 0
                ? "{$stamp} - {$share}% of the bill waived by {$userName}: " . number_format($waived, 0) . ' ISK let off'
                    . ($before > 0 ? ' (was ' . number_format($before, 0) . ' ISK)' : '') . ', '
                : "{$stamp} - Waiver taken off by {$userName}: " . number_format($before, 0) . ' ISK back on the bill, ')
            . number_format($left, 0) . ' ISK left to pay.'
            . ($moved > 0 ? ' ' . number_format($moved, 0) . " ISK paid beyond that moved to the member's balance." : '')
            . "\nReason: {$reason}";

        $tax->notes = $tax->notes ? $tax->notes . "\n\n" . $note : $note;

        if (MiningTax::recordsWriteOff()) {
            $tax->written_off_at = $waived > 0 ? Carbon::now() : null;
            $tax->written_off_by = $waived > 0 ? $userId : null;
            $tax->written_off_reason = $waived > 0 ? $reason : null;
        }

        $tax->save();

        return ['tax' => $tax, 'share' => $share, 'waived' => $waived, 'moved' => $moved, 'stays' => 0.0, 'left' => $left];
    }
}
