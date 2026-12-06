@extends('web::layouts.grids.12')

@section('title', trans('mining-manager::taxes.tax_details'))
@section('page_header', trans('mining-manager::taxes.tax_details') . ' - ' . ($tax->character_info['name'] ?? $tax->character_name))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/mining-manager-dashboard.css') }}?v=11">
@include('mining-manager::taxes.partials.datatables-styles')
@endpush

@section('full')
@include('mining-manager::partials.toastr')
@php
    $percent = fn ($rate) => rtrim(rtrim(number_format((float) $rate, 2), '0'), '.') . '%';
    $breakdownTax = (float) ($breakdown['tax'] ?? 0);
@endphp
<div class="mining-manager-wrapper mining-dashboard taxes-details-page">

@include('mining-manager::taxes.partials.tab-navigation')

<div class="tax-details">

    {{-- Breadcrumb --}}
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb bg-dark">
                    <li class="breadcrumb-item"><a href="{{ route('mining-manager.taxes.index') }}">{{ trans('mining-manager::taxes.tax_overview') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('mining-manager.taxes.my-taxes') }}">{{ trans('mining-manager::taxes.my_taxes') }}</a></li>
                    <li class="breadcrumb-item active">{{ trans('mining-manager::taxes.details') }}</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- Tax Method Indicator --}}
    @if(($taxCalculationMethod ?? 'individually') === 'accumulated')
    <div class="row">
        <div class="col-12">
            <div class="alert alert-info alert-sm">
                <i class="fas fa-users"></i> This tax is calculated using <strong>account-based taxation</strong> (all characters combined).
            </div>
        </div>
    </div>
    @endif

    {{-- Character & Tax Info --}}
    <div class="row">
        <div class="col-md-4">
            <div class="card card-dark card-outline">
                <div class="card-header">
                    <h3 class="card-title">{{ trans('mining-manager::taxes.character_info') }}</h3>
                </div>
                <div class="card-body box-profile">
                    <div class="text-center">
                        <img class="profile-user-img img-fluid img-circle"
                             src="https://images.evetech.net/characters/{{ $tax->character_id }}/portrait?size=128">
                    </div>
                    <h3 class="profile-username text-center">{{ $tax->character_info['name'] ?? $tax->character_name }}</h3>
                    <p class="text-muted text-center">{{ $tax->character_info['corporation_name'] ?? $tax->affiliation->corporation_name ?? 'Unknown' }}</p>

                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item bg-dark">
                            <b>Period</b>
                            <span class="float-right">{{ $tax->formatted_period ?? \Carbon\Carbon::parse($tax->month)->format('F Y') }}</span>
                        </li>
                        <li class="list-group-item bg-dark">
                            <b>{{ trans('mining-manager::taxes.status') }}</b>
                            <span class="float-right">
                                @switch($tax->status)
                                    @case('paid')
                                        <span class="badge badge-success">{{ trans('mining-manager::taxes.paid') }}</span>
                                        @break
                                    @case('unpaid')
                                        <span class="badge badge-warning">{{ trans('mining-manager::taxes.unpaid') }}</span>
                                        @break
                                    @case('overdue')
                                        <span class="badge badge-danger">{{ trans('mining-manager::taxes.overdue') }}</span>
                                        @break
                                    @case('partial')
                                        <span class="badge badge-info">{{ trans('mining-manager::taxes.partial') }}</span>
                                        @break
                                    @case('exempted')
                                    @case('waived')
                                        <span class="badge badge-secondary">{{ trans('mining-manager::taxes.' . $tax->status) }}</span>
                                        @break
                                @endswitch
                            </span>
                        </li>
                        <li class="list-group-item bg-dark">
                            <b>{{ trans('mining-manager::taxes.tax_code') }}</b>
                            <span class="float-right">
                                @php
                                    $activeTaxCode = $tax->taxCodes->where('status', 'active')->first()
                                                   ?? $tax->taxCodes->where('status', 'used')->first();
                                @endphp
                                @if($activeTaxCode)
                                    <code>{{ $activeTaxCode->getFullCode() }}</code>
                                    <button type="button" class="btn btn-xs btn-link p-0 ml-1" onclick="copyToClipboard('{{ $activeTaxCode->getFullCode() }}', 'Tax code')" data-toggle="tooltip" title="Copy tax code">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </span>
                        </li>
                    </ul>

                    <button class="btn btn-info btn-block" onclick="window.print()">
                        <i class="fas fa-print"></i> {{ trans('mining-manager::taxes.print') }}
                    </button>

                    @if(auth()->user()->can('mining-manager.admin'))
                    <hr>
                    @if(in_array($tax->status, \MiningManager\Models\MiningTax::OUTSTANDING_STATUSES, true))
                    <button class="btn btn-success btn-block" data-toggle="modal" data-target="#markPaidModal">
                        <i class="fas fa-check"></i> Mark as Paid
                    </button>
                    <button class="btn btn-secondary btn-block mt-2" data-toggle="modal" data-target="#waiveModal">
                        <i class="fas fa-hand-holding-usd"></i> {{ trans('mining-manager::taxes.waive') }}
                    </button>
                    @endif
                    <div class="form-group mt-2">
                        <label class="text-muted"><small>Change Status</small></label>
                        <select class="form-control form-control-sm" id="statusSelect">
                            <option value="" disabled selected>-- Select --</option>
                            <option value="unpaid" {{ $tax->status === 'unpaid' ? 'disabled' : '' }}>Unpaid</option>
                            <option value="paid" {{ $tax->status === 'paid' || $tax->isWrittenOff() ? 'disabled' : '' }}>Paid</option>
                            <option value="overdue" {{ $tax->status === 'overdue' ? 'disabled' : '' }}>Overdue</option>
                            <option value="exempted" {{ $tax->status === 'exempted' ? 'disabled' : '' }}>Exempted</option>
                        </select>
                    </div>
                    @if($tax->status !== 'paid')
                    <button class="btn btn-danger btn-block mt-2" id="deleteTaxBtn">
                        <i class="fas fa-trash"></i> Delete Record
                    </button>
                    @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">{{ trans('mining-manager::taxes.tax_summary') }}</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-box bg-gradient-primary">
                                <span class="info-box-icon"><i class="fas fa-calculator"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::taxes.taxed_value') }}</span>
                                    <span class="info-box-number">{{ number_format($breakdown['taxed_value'] ?? 0, 0) }}</span>
                                    <small>ISK</small>
                                    <small class="d-block">{{ trans('mining-manager::taxes.of_mined', ['amount' => number_format($miningTotal ?? 0, 0)]) }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box bg-gradient-danger">
                                <span class="info-box-icon"><i class="fas fa-receipt"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::taxes.amount_owed') }}</span>
                                    @php $leftToPay = in_array($tax->status, \MiningManager\Models\MiningTax::OUTSTANDING_STATUSES) ? $tax->getRemainingBalance() : 0; @endphp
                                    <span class="info-box-number">
                                        {{ number_format($tax->amount_owed, 2) }}
                                        @if($leftToPay > 0)
                                        <button type="button" class="btn btn-xs btn-link text-white p-0 ml-1" onclick="copyToClipboard('{{ number_format($leftToPay, 2, '.', '') }}', 'ISK amount')" data-toggle="tooltip" title="Copy ISK amount">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        @endif
                                    </span>
                                    <small>ISK</small>
                                    @if($tax->isPartWaived())
                                        <small class="d-block">{{ trans('mining-manager::taxes.part_waived_line', ['share' => $tax->getPartWaivedShare(), 'amount' => number_format($tax->getPartWaived(), 2)]) }}</small>
                                    @endif
                                    @if($leftToPay > 0 && ((float) $tax->amount_paid > 0 || $tax->isPartWaived()))
                                        <small class="d-block">{{ trans('mining-manager::taxes.left_to_pay_amount', ['amount' => number_format($leftToPay, 2)]) }}</small>
                                    @endif
                                    @if($leftToPay > 0)
                                        <small class="d-block">{{ trans('mining-manager::taxes.within_one_isk') }}</small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($tax->status === 'paid')
                    <div class="mm-notice mm-notice-success">
                        <h5><i class="fas fa-check-circle"></i> {{ trans('mining-manager::taxes.payment_confirmed') }}</h5>
                        <p>{{ trans('mining-manager::taxes.paid_on') }}: {{ $tax->paid_at ? \Carbon\Carbon::parse($tax->paid_at)->format('F d, Y') : 'N/A' }}</p>
                    </div>
                    @endif

                    @if($tax->isWrittenOff())
                    <div class="mm-notice mm-notice-secondary">
                        <h5><i class="fas fa-hand-holding-usd"></i> {{ trans('mining-manager::taxes.written_off_heading', ['status' => trans('mining-manager::taxes.' . $tax->status)]) }}</h5>
                        <p class="mb-1">
                            {{ trans('mining-manager::taxes.written_off_amount', ['amount' => number_format($tax->getWrittenOffAmount(), 2)]) }}
                            @if((float) $tax->amount_paid > 0)
                                {{ trans('mining-manager::taxes.written_off_paid_before', ['amount' => number_format((float) $tax->amount_paid, 2)]) }}
                            @endif
                        </p>
                        @if($tax->written_off_at)
                            <p class="mb-1"><small>{{ trans('mining-manager::taxes.written_off_when', ['date' => $tax->written_off_at->format('F d, Y H:i'), 'name' => $writtenOffBy ?? trans('mining-manager::taxes.written_off_by_unknown')]) }}</small></p>
                        @endif
                        @if($tax->written_off_reason)
                            <p class="mb-0"><small>{{ trans('mining-manager::taxes.written_off_reason', ['reason' => $tax->written_off_reason]) }}</small></p>
                        @endif
                    </div>
                    @endif

                    @if($tax->isPartWaived())
                    <div class="mm-notice mm-notice-secondary">
                        <h5><i class="fas fa-hand-holding-usd"></i> {{ trans('mining-manager::taxes.part_waived_heading', ['share' => $tax->getPartWaivedShare()]) }}</h5>
                        <p class="mb-1">
                            {{ trans('mining-manager::taxes.part_waived_amount', ['amount' => number_format($tax->getPartWaived(), 2), 'due' => number_format($tax->getAmountDue(), 2)]) }}
                            @if($tax->getRemainingBalance() > 0)
                                {{ trans('mining-manager::taxes.part_waived_left', ['amount' => number_format($tax->getRemainingBalance(), 2)]) }}
                            @else
                                {{ trans('mining-manager::taxes.part_waived_rest_paid') }}
                            @endif
                        </p>
                        @if($tax->written_off_at)
                            <p class="mb-1"><small>{{ trans('mining-manager::taxes.written_off_when', ['date' => $tax->written_off_at->format('F d, Y H:i'), 'name' => $writtenOffBy ?? trans('mining-manager::taxes.written_off_by_unknown')]) }}</small></p>
                        @endif
                        @if($tax->written_off_reason)
                            <p class="mb-0"><small>{{ trans('mining-manager::taxes.written_off_reason', ['reason' => $tax->written_off_reason]) }}</small></p>
                        @endif
                    </div>
                    @endif

                    {{-- An invoice that arrives already part-paid looks like an
                         error unless we say where the money came from. --}}
                    @if(($creditApplied ?? 0) > 0)
                    <div class="mm-notice">
                        <h5><i class="fas fa-piggy-bank"></i> {{ trans('mining-manager::taxes.account_balance') }}</h5>
                        <p class="mb-0">
                            @if($creditApplied >= $tax->getAmountDue())
                                {{ trans('mining-manager::taxes.balance_covered_full') }}
                            @else
                                {{ trans('mining-manager::taxes.balance_covered_this', ['amount' => number_format($creditApplied, 2)]) }}
                            @endif
                        </p>
                    </div>
                    @endif

                    {{-- Triggered By --}}
                    @if($tax->triggered_by)
                    <div class="mm-notice mm-notice-secondary">
                        <h5><i class="fas fa-user-clock"></i> Triggered By</h5>
                        <p class="mb-0">{{ $tax->triggered_by }} &mdash; {{ $tax->calculated_at ? \Carbon\Carbon::parse($tax->calculated_at)->format('F d, Y H:i') : '' }}</p>
                    </div>
                    @endif

                    {{-- Notes (shows alt breakdown for accumulated taxes) --}}
                    @if($tax->notes)
                    <div class="mm-notice">
                        <h5><i class="fas fa-info-circle"></i> Notes</h5>
                        <pre class="mb-0">{{ $tax->notes }}</pre>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Payments received. An invoice can be settled in several instalments,
         and the invoice row itself only remembers the most recent one. --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-coins mr-1"></i> {{ trans('mining-manager::taxes.payment_history') }}
                    </h3>
                </div>
                <div class="card-body p-0">
                    @if(($paymentHistory ?? collect())->isEmpty())
                        <p class="text-muted p-3 mb-0">{{ trans('mining-manager::taxes.payment_history_empty') }}</p>
                    @else
                    <table class="table table-dark table-striped mb-0">
                        <thead>
                            <tr>
                                <th>{{ trans('mining-manager::taxes.date') }}</th>
                                <th class="text-right">{{ trans('mining-manager::taxes.amount') }}</th>
                                <th>{{ trans('mining-manager::taxes.payment_source') }}</th>
                                <th>{{ trans('mining-manager::taxes.notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($paymentHistory as $payment)
                            <tr>
                                <td>{{ $payment->allocated_at ? $payment->allocated_at->format('Y-m-d H:i') : '-' }}</td>
                                <td class="text-right">{{ number_format($payment->amount, 2) }} ISK</td>
                                <td><span class="badge badge-secondary">{{ $payment->source_label }}</span></td>
                                <td><small class="text-muted">{{ $payment->notes ?: '-' }}</small></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- What the bill taxed, by kind of ore with moon ore by rarity --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-layer-group mr-1"></i> {{ trans('mining-manager::taxes.tax_by_category') }}</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">{{ trans('mining-manager::taxes.tax_by_category_hint') }}</p>
                    @if(empty($breakdown['kinds']))
                        <p class="text-muted mb-0">{{ trans('mining-manager::taxes.nothing_taxed') }}</p>
                    @else
                    <div class="table-responsive">
                        <table class="table table-dark table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>{{ trans('mining-manager::taxes.category') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.tax_rate') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.taxed_value') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.tax_amount') }}</th>
                                    <th class="text-right" style="width: 18%;">{{ trans('mining-manager::taxes.share_of_tax') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($breakdown['kinds'] as $kind)
                                    {{-- Moon ore gets a line of its own, with its rarities under it --}}
                                    @if($kind['kind'] === 'moon')
                                        @php
                                            $kindShare = $breakdownTax > 0 ? $kind['tax'] / $breakdownTax * 100 : 0;
                                        @endphp
                                        <tr class="font-weight-bold">
                                            <td>{{ trans('mining-manager::ledger.moon_ore') }}</td>
                                            <td></td>
                                            <td class="text-right">{{ number_format($kind['value'], 0) }} ISK</td>
                                            <td class="text-right">{{ number_format($kind['tax'], 0) }} ISK</td>
                                            <td class="text-right">{{ number_format($kindShare, 1) }}%</td>
                                        </tr>
                                    @endif
                                    @foreach($kind['classes'] as $row)
                                        @php
                                            $rowShare = $breakdownTax > 0 ? $row['tax'] / $breakdownTax * 100 : 0;
                                        @endphp
                                        <tr>
                                            <td class="{{ $kind['kind'] === 'moon' ? 'pl-4' : '' }}">
                                                @include('mining-manager::partials.ore-class-badge', ['oreClass' => $row['class']])
                                                <small class="d-block text-muted">{{ implode(', ', $row['ores']) }}</small>
                                            </td>
                                            <td class="text-right">{{ $percent($row['rate']) }}</td>
                                            <td class="text-right">{{ number_format($row['value'], 0) }} ISK</td>
                                            <td class="text-right">
                                                {{ number_format($row['tax'], 0) }} ISK
                                                @if($row['discount'] >= 1)
                                                    <small class="d-block text-success">{{ trans('mining-manager::taxes.event_discount_amount', ['amount' => number_format($row['discount'], 0)]) }}</small>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                {{ number_format($rowShare, 1) }}%
                                                <div class="progress mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-info" role="progressbar" style="width: {{ number_format($rowShare, 1, '.', '') }}%;"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="2">{{ trans('mining-manager::taxes.total') }}</th>
                                    <th class="text-right">{{ number_format($breakdown['taxed_value'], 0) }} ISK</th>
                                    <th class="text-right">{{ number_format($breakdownTax, 0) }} ISK</th>
                                    <th class="text-right">100%</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @endif

                    {{-- The rows come from the daily figures; say so when they and the bill part ways --}}
                    @if(abs((float) $tax->amount_owed - $breakdownTax) >= 1)
                        <div class="mm-notice mm-notice-secondary mt-3 mb-0">
                            <p class="mb-0">
                                <i class="fas fa-info-circle"></i>
                                {{ trans('mining-manager::taxes.breakdown_differs', ['billed' => number_format((float) $tax->amount_owed, 2), 'rows' => number_format($breakdownTax, 0)]) }}
                                @foreach($breakdownNotes ?? [] as $breakdownNote)
                                    {{ $breakdownNote }}
                                @endforeach
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Mining Breakdown: only what was taxed --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">{{ trans('mining-manager::taxes.mining_breakdown') }}</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small">{{ trans('mining-manager::taxes.mining_breakdown_hint') }}</p>
                    <div class="table-responsive">
                        <table class="table table-dark table-striped" id="breakdownTable">
                            <thead>
                                <tr>
                                    <th>{{ trans('mining-manager::taxes.character') }}</th>
                                    <th>{{ trans('mining-manager::taxes.ore_type') }}</th>
                                    <th>{{ trans('mining-manager::taxes.category') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.quantity') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.total_value') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.tax_rate') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.tax_amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($miningBreakdown ?? [] as $ore)
                                <tr>
                                    <td>{{ $ore['character_name'] }}</td>
                                    <td>{{ $ore['name'] }}</td>
                                    <td data-order="{{ $ore['class'] }}">@include('mining-manager::partials.ore-class-badge', ['oreClass' => $ore['class']])</td>
                                    <td class="text-right" data-order="{{ $ore['quantity'] }}">{{ number_format($ore['quantity'], 0) }}</td>
                                    <td class="text-right" data-order="{{ $ore['value'] }}">{{ number_format($ore['value'], 0) }} ISK</td>
                                    <td class="text-right" data-order="{{ $ore['rate'] }}">{{ $percent($ore['rate']) }}</td>
                                    <td class="text-right" data-order="{{ $ore['tax'] }}">
                                        {{ number_format($ore['tax'], 0) }} ISK
                                        @if($ore['discount'] >= 1)
                                            <small class="d-block text-success">{{ trans('mining-manager::taxes.event_discount_amount', ['amount' => number_format($ore['discount'], 0)]) }}</small>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">{{ trans('mining-manager::taxes.nothing_taxed') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            @if(!empty($miningBreakdown))
                            <tfoot class="bg-secondary">
                                <tr>
                                    <td colspan="4"><strong>{{ trans('mining-manager::taxes.total') }}</strong></td>
                                    <td class="text-right"><strong>{{ number_format($breakdown['taxed_value'], 0) }} ISK</strong></td>
                                    <td></td>
                                    <td class="text-right"><strong>{{ number_format($breakdownTax, 0) }} ISK</strong></td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

    </div>{{-- /.card-body --}}
</div>{{-- /.card-tabs --}}

</div>{{-- /.mining-manager-wrapper --}}

@push('javascript')
<script src="{{ asset('vendor/mining-manager/js/vendor/jquery.dataTables.min.js') }}"></script>
<script>
function copyToClipboard(text, label) {
    navigator.clipboard.writeText(text).then(function() {
        toastr.success((label || 'Value') + ' copied: ' + text);
    }, function(err) {
        toastr.error('Failed to copy to clipboard');
    });
}

$(document).ready(function() {
    $('[data-toggle="tooltip"]').tooltip();

    if ($('#breakdownTable tbody tr').length > 0 && !$('#breakdownTable tbody tr td[colspan]').length) {
        $('#breakdownTable').DataTable({
            paging: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            ordering: true,
            order: [[6, 'desc']],
            info: true,
            searching: true,
            autoWidth: false,
            language: {
                search: "Filter:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ ore entries",
                emptyTable: "No mining data available"
            },
            columnDefs: [
                { targets: [3, 4, 5, 6], type: 'num' }
            ],
            dom: '<"row"<"col-sm-6"l><"col-sm-6"f>>rtip'
        });
    }
});
</script>
@endpush

@if(auth()->user()->can('mining-manager.admin'))
{{-- Mark as Paid Modal --}}
<div class="modal fade" id="markPaidModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-dark">
            <div class="modal-header">
                <h5 class="modal-title">Mark as Paid</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                @include('mining-manager::taxes.partials.mark-paid-notice')
                <div class="form-group">
                    <label>Amount Paid (ISK)</label>
                    <input type="number" step="any" class="form-control" id="detailAmountPaid" value="{{ number_format($tax->getRemainingBalance(), 2, '.', '') }}">
                </div>
                <div class="form-group">
                    <label>Payment Date</label>
                    <input type="date" class="form-control" id="detailPaymentDate" value="{{ now()->format('Y-m-d') }}">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea class="form-control" id="detailNotes" rows="3" placeholder="e.g. Paid via external plugin, manual verification..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmDetailMarkPaid">
                    <i class="fas fa-check"></i> Confirm Payment
                </button>
            </div>
        </div>
    </div>
</div>

@if(in_array($tax->status, \MiningManager\Models\MiningTax::OUTSTANDING_STATUSES, true))
{{-- Waive Modal --}}
@php
    $partShare = $tax->getPartWaivedShare();
    $waiveShares = \MiningManager\Models\MiningTax::recordsPartWaiver()
        ? array_merge(\MiningManager\Models\MiningTax::PART_WAIVE_SHARES, [100])
        : [100];
@endphp
<div class="modal fade" id="waiveModal" tabindex="-1"
     data-owed="{{ number_format((float) $tax->amount_owed, 2, '.', '') }}"
     data-paid="{{ number_format((float) $tax->amount_paid, 2, '.', '') }}"
     data-part-waived="{{ number_format($tax->getPartWaived(), 2, '.', '') }}">
    <div class="modal-dialog">
        <div class="modal-content bg-dark">
            <div class="modal-header">
                <h5 class="modal-title">{{ trans('mining-manager::taxes.waive_title') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                @if(count($waiveShares) > 1)
                    <div class="form-group">
                        <label class="d-block">{{ trans('mining-manager::taxes.waive_share') }}</label>
                        <div class="btn-group btn-group-toggle btn-group-sm" data-toggle="buttons">
                            @foreach($waiveShares as $share)
                                <label class="btn btn-outline-light {{ $share === 100 ? 'active' : '' }} {{ $share === $partShare ? 'disabled' : '' }}">
                                    <input type="radio" name="waiveShare" value="{{ $share }}" {{ $share === 100 ? 'checked' : '' }} {{ $share === $partShare ? 'disabled' : '' }}> {{ $share }}%
                                </label>
                            @endforeach
                            @if($partShare)
                                <label class="btn btn-outline-light">
                                    <input type="radio" name="waiveShare" value="0"> {{ trans('mining-manager::taxes.waive_share_none') }}
                                </label>
                            @endif
                        </div>
                        <small class="form-text text-muted">
                            {{ $partShare ? trans('mining-manager::taxes.waive_share_now', ['share' => $partShare]) : trans('mining-manager::taxes.waive_share_help') }}
                        </small>
                    </div>
                @endif
                {{-- Inside a modal moved to <body>, so Bootstrap's alert rather than the wrapper-scoped mm-notice. --}}
                <div class="alert alert-secondary py-2 px-3 small" id="waivePreview">
                    {{ trans('mining-manager::taxes.waive_explain', ['amount' => number_format((float) $tax->amount_owed, 2)]) }}
                    @if((float) $tax->amount_paid > 0)
                        {{ trans('mining-manager::taxes.waive_paid_to_balance', ['amount' => number_format((float) $tax->amount_paid, 2)]) }}
                    @endif
                </div>
                <div class="form-group mb-0">
                    <label for="waiveReason">{{ trans('mining-manager::taxes.waive_reason') }}</label>
                    <textarea class="form-control" id="waiveReason" rows="3" maxlength="255" placeholder="{{ trans('mining-manager::taxes.waive_reason_placeholder') }}"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="confirmWaive">
                    <i class="fas fa-hand-holding-usd"></i> {{ trans('mining-manager::taxes.waive_confirm') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endif

@push('javascript')
<script>
$(document).ready(function() {
    // Modal stacking fix (v2.0.2): SeAT's AdminLTE wrapper creates a CSS
    // stacking context that traps Bootstrap's modal-backdrop ABOVE the
    // modal-dialog when the modal is rendered inside the page content.
    // Visually the dialog still appears, but every click lands on the
    // backdrop and the form looks frozen ("blocked"). The fix is to
    // reparent the modal element to <body> on first show so its z-index
    // works against the body-level backdrop. Delegated via show.bs.modal
    // so the fix also covers Bootstrap's declarative data-toggle="modal"
    // triggers (which don't go through $.fn.modal('show') and can't be
    // patched at the call site).
    $(document).on('show.bs.modal', '#markPaidModal, #waiveModal', function () {
        if (!$(this).parent().is('body')) {
            $(this).appendTo('body');
        }
    });

    // Mark as Paid
    $('#confirmDetailMarkPaid').on('click', function() {
        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        $.ajax({
            url: '{{ route("mining-manager.taxes.mark-paid") }}',
            method: 'POST',
            data: {
                tax_id: {{ $tax->id }},
                amount_paid: $('#detailAmountPaid').val(),
                payment_date: $('#detailPaymentDate').val(),
                notes: $('#detailNotes').val()
            },
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
                toastr.success(response.message || 'Marked as paid');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                toastr.error(xhr.responseJSON?.message || 'Error marking as paid');
                $('#confirmDetailMarkPaid').prop('disabled', false).html('<i class="fas fa-check"></i> Confirm Payment');
            }
        });
    });

    // Waive: say what the share picked does to this bill before it is saved,
    // by the same sums the server does. A share is of the whole bill.
    {{-- Built first: Blade's json directive splits a literal array on its commas. --}}
    @php
        $waiveText = [
            'whole' => trans('mining-manager::taxes.waive_explain'),
            'wholePaid' => trans('mining-manager::taxes.waive_paid_to_balance'),
            'part' => trans('mining-manager::taxes.waive_preview_part'),
            'none' => trans('mining-manager::taxes.waive_preview_none'),
            'left' => trans('mining-manager::taxes.waive_preview_left'),
            'covered' => trans('mining-manager::taxes.waive_preview_covered'),
            'extra' => trans('mining-manager::taxes.waive_preview_extra'),
        ];
    @endphp
    var waiveText = @json($waiveText);

    function waiveIsk(value) {
        return value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function waiveFill(text, values) {
        Object.keys(values).forEach(function (key) {
            text = text.split(':' + key).join(values[key]);
        });
        return text;
    }

    function waivePreview() {
        var $modal = $('#waiveModal');
        var owed = parseFloat($modal.data('owed')) || 0;
        var paid = parseFloat($modal.data('paid')) || 0;
        var share = parseInt($('input[name="waiveShare"]:checked').val() || '100', 10);
        var text;

        if (share === 100) {
            text = waiveFill(waiveText.whole, { amount: waiveIsk(owed) })
                + (paid > 0 ? ' ' + waiveFill(waiveText.wholePaid, { amount: waiveIsk(paid) }) : '');
        } else {
            var waived = share > 0 ? Math.round(owed * share) / 100 : 0;
            var due = Math.round((owed - waived) * 100) / 100;
            var left = Math.round((due - paid) * 100) / 100;

            text = share > 0
                ? waiveFill(waiveText.part, { share: share, waived: waiveIsk(waived), due: waiveIsk(due) })
                : waiveFill(waiveText.none, { waived: waiveIsk(parseFloat($modal.data('part-waived')) || 0), due: waiveIsk(due) });

            if (left < 1) {
                text += ' ' + waiveText.covered;
                if (-left >= 1) {
                    text += ' ' + waiveFill(waiveText.extra, { extra: waiveIsk(-left) });
                }
            } else if (paid > 0) {
                // With nothing paid yet, what is left is what the member owes,
                // which the sentence before has just said.
                text += ' ' + waiveFill(waiveText.left, { left: waiveIsk(left) });
            }
        }

        $('#waivePreview').text(text);
    }

    $(document).on('change', 'input[name="waiveShare"]', waivePreview);

    $('#confirmWaive').on('click', function() {
        var reason = $.trim($('#waiveReason').val());
        if (!reason) {
            toastr.error(@json(trans('mining-manager::taxes.waive_reason_required')));
            return;
        }

        var $btn = $(this);
        var label = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        $.ajax({
            url: @json(route('mining-manager.taxes.waive', $tax->id)),
            method: 'POST',
            data: { reason: reason, share: $('input[name="waiveShare"]:checked').val() || 100 },
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
                toastr.success(response.message);
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                toastr.error(xhr.responseJSON?.message || @json(trans('mining-manager::taxes.error_waiving')));
                $btn.prop('disabled', false).html(label);
            }
        });
    });

    // Change Status
    $('#statusSelect').on('change', function() {
        var newStatus = $(this).val();
        if (!newStatus) return;

        if (confirm('Change status to "' + newStatus + '"?')) {
            $.ajax({
                url: '{{ url("mining-manager/tax") }}/{{ $tax->id }}/status',
                method: 'POST',
                data: { status: newStatus },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    toastr.success(response.message || 'Status updated');
                    setTimeout(() => location.reload(), 1000);
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Error updating status');
                    $('#statusSelect').val('');
                }
            });
        } else {
            $(this).val('');
        }
    });

    // Delete Tax Record
    $('#deleteTaxBtn').on('click', function() {
        if (confirm('Delete this tax record for {{ $tax->character_info["name"] ?? "Unknown" }} ({{ $tax->formatted_period ?? \Carbon\Carbon::parse($tax->month)->format("F Y") }})?\n\nThis action cannot be undone.')) {
            $.ajax({
                url: '{{ url("mining-manager/tax") }}/{{ $tax->id }}',
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    toastr.success(response.message || 'Tax record deleted');
                    setTimeout(() => window.location.href = '{{ route("mining-manager.taxes.index") }}', 1000);
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Cannot delete this tax record');
                }
            });
        }
    });
});
</script>
@endpush
@endif
@endsection
