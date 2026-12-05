{{-- How a card's left-to-pay total came about, once any of it was waived or paid: billed, less waived, less paid. --}}
@if(($breakdown['waived'] ?? 0) > 0 || ($breakdown['paid'] ?? 0) > 0)
    <small class="d-block text-white-75 mt-1">{{ trans('mining-manager::taxes.left_of_billed_total', ['amount' => number_format($breakdown['billed'], 0)]) }}</small>
    @if(($breakdown['waived'] ?? 0) > 0)
        <small class="d-block text-white-75" title="{{ trans('mining-manager::taxes.owed_waived_help') }}">
            <i class="fas fa-hand-holding-usd"></i>
            {{ trans('mining-manager::taxes.amount_waived', ['amount' => number_format($breakdown['waived'], 0)]) }}
        </small>
    @endif
    @if(($breakdown['paid'] ?? 0) > 0)
        <small class="d-block text-white-75">
            <i class="fas fa-coins"></i>
            {{ trans('mining-manager::taxes.amount_paid_already', ['amount' => number_format($breakdown['paid'], 0)]) }}
        </small>
    @endif
@endif
