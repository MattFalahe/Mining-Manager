@extends('web::layouts.grids.12')

@section('title', trans('mining-manager::taxes.my_taxes'))
@section('page_header', trans('mining-manager::menu.tax_management'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/mining-manager-dashboard.css') }}?v=11">
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/tax-management.css') }}?v=2">
@endpush

@section('full')
@include('mining-manager::partials.toastr')
<div class="mining-manager-wrapper mining-dashboard taxes-my-taxes-page">

@include('mining-manager::taxes.partials.tab-navigation')


<div class="my-taxes">

    {{-- TAX METHOD BANNER --}}
    <div class="row">
        <div class="col-12">
            @if($taxMethod === 'account')
            <div class="alert alert-info" style="border-left: 4px solid #17a2b8;">
                <div class="d-flex align-items-center">
                    <i class="fas fa-users fa-2x mr-3"></i>
                    <div>
                        <strong>Account-Based Taxation</strong> - All your characters' mining is combined into a single tax.
                        You receive 1 tax code for the total amount.
                        <br>
                        <small class="text-muted">
                            Characters:
                            @foreach($accountCharacters as $charInfo)
                                <img src="https://images.evetech.net/characters/{{ $charInfo['character_id'] }}/portrait?size=32"
                                     class="img-circle" style="width:20px;height:20px;margin-right:2px;"
                                     title="{{ $charInfo['name'] }}">
                                {{ $charInfo['name'] }}@if(!$loop->last), @endif
                            @endforeach
                        </small>
                    </div>
                </div>
            </div>
            @else
            <div class="alert alert-info" style="border-left: 4px solid #17a2b8;">
                <div class="d-flex align-items-center">
                    <i class="fas fa-user fa-2x mr-3"></i>
                    <div>
                        <strong>Per-Character Taxation</strong> - Each character is taxed individually with its own tax code.
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- ACCOUNT BALANCE - only when we are actually holding money for them.
         Someone who overpays has no other way of knowing the surplus was kept
         rather than swallowed, and no way of knowing their next invoice is
         already covered. --}}
    @if(($creditBalance ?? 0) > 0)
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-piggy-bank"></i>
                        {{ trans('mining-manager::taxes.account_balance') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-lg-4 col-md-6">
                            <div class="info-box bg-gradient-success">
                                <span class="info-box-icon"><i class="fas fa-coins"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::taxes.balance_available') }}</span>
                                    <span class="info-box-number">{{ number_format($creditBalance, 2) }}</span>
                                    <span class="info-box-text">ISK</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8 col-md-6">
                            <p class="mb-1">{{ trans('mining-manager::taxes.balance_explained') }}</p>
                            @if(($creditRecords ?? collect())->count() > 1)
                                <small class="text-muted">
                                    {{ trans('mining-manager::taxes.balance_from_payments', ['count' => $creditRecords->count()]) }}
                                </small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- CURRENT TAX STATUS --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        {{ trans('mining-manager::taxes.current_status') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        {{-- Current Balance --}}
                        <div class="col-lg-4 col-md-6">
                            <div class="info-box {{ $currentTax && $currentTax->status === 'paid' ? 'bg-gradient-success' : 'bg-gradient-warning' }}">
                                <span class="info-box-icon">
                                    <i class="fas {{ $currentTax && $currentTax->status === 'paid' ? 'fa-check-circle' : 'fa-exclamation-circle' }}"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::taxes.current_balance') }}</span>
                                    <span class="info-box-number">{{ number_format($currentTax ? $currentTax->getRemainingBalance() : 0, 2) }}</span>
                                    <small>
                                        @if($currentTax && $currentTax->status !== 'paid' && ((float) $currentTax->amount_paid > 0 || $currentTax->isPartWaived()))
                                            {{ trans('mining-manager::taxes.left_of_billed', ['owed' => number_format($currentTax->amount_owed, 2), 'period' => $currentTax->formatted_period]) }}
                                        @else
                                            ISK {{ trans('mining-manager::taxes.for') }}
                                            {{ $currentTax ? $currentTax->formatted_period : ($currentPeriodLabel ?? now()->format('F Y')) }}
                                        @endif
                                    </small>
                                    @if($currentTax && $currentTax->isPartWaived())
                                        <small class="d-block">{{ trans('mining-manager::taxes.part_waived_line', ['share' => $currentTax->getPartWaivedShare(), 'amount' => number_format($currentTax->getPartWaived(), 2)]) }}</small>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Amount Paid --}}
                        <div class="col-lg-4 col-md-6">
                            <div class="info-box bg-gradient-info">
                                <span class="info-box-icon">
                                    <i class="fas fa-coins"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::taxes.paid_so_far') }}</span>
                                    <span class="info-box-number">{{ number_format($currentTax->amount_paid ?? 0, 2) }}</span>
                                    <small>ISK</small>
                                </div>
                            </div>
                        </div>

                        {{-- Due Date --}}
                        <div class="col-lg-4 col-md-6">
                            <div class="info-box {{ $currentTax && $currentTax->due_date && $currentTax->isOverdue() ? 'bg-gradient-danger' : 'bg-gradient-secondary' }}">
                                <span class="info-box-icon">
                                    <i class="fas fa-calendar-alt"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::taxes.due_date') }}</span>
                                    <span class="info-box-number">
                                        {{ $currentTax && $currentTax->due_date ? \Carbon\Carbon::parse($currentTax->due_date)->format('M d') : 'N/A' }}
                                    </span>
                                    <small>
                                        @if($currentTax && $currentTax->due_date && $currentTax->status !== 'paid')
                                            {{ $currentTax->dueCountdown() }}
                                        @elseif($currentTax && $currentTax->due_date)
                                            {{ \Carbon\Carbon::parse($currentTax->due_date)->diffForHumans() }}
                                        @else
                                            -
                                        @endif
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($currentTax && $currentTax->status !== 'paid')
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-info">
                                <h5><i class="icon fas fa-info-circle"></i> {{ trans('mining-manager::taxes.payment_instructions') }}</h5>
                                <p>{{ trans('mining-manager::taxes.payment_info_text') }}</p>
                                @if((float) $currentTax->amount_paid > 0)
                                <p class="mb-2">
                                    <i class="fas fa-adjust"></i>
                                    {{ trans('mining-manager::taxes.part_paid_received', ['paid' => number_format($currentTax->amount_paid, 2), 'owed' => number_format($currentTax->amount_owed, 2)]) }}
                                </p>
                                @endif

                                @php
                                    $activeTaxCode = $currentTax->taxCodes->where('status', 'active')->first();
                                @endphp

                                <div class="card bg-dark border-info mt-2 mb-2">
                                    <div class="card-header bg-dark border-info">
                                        <h6 class="mb-0"><i class="fas fa-list-ol"></i> How to Pay Your Mining Tax</h6>
                                    </div>
                                    <div class="card-body">
                                        <ol class="mb-0">
                                            <li class="mb-2">
                                                In game, right-click <strong>{{ $corpName ?? "your corporation's name" }}</strong> and choose <strong>"Give Money"</strong>
                                                <br><small class="text-muted">"Give ISK" in your own wallet can't send to a corporation</small>
                                            </li>
                                            @if(($walletDivision ?? 1) !== 1)
                                            <li class="mb-2">
                                                If it asks for a wallet division, choose: <strong>{{ $walletDivisionName ?? 'Master Wallet' }}</strong>
                                                <br><small class="text-muted">If it doesn't, the ISK goes to the Master Wallet, which is also accepted</small>
                                            </li>
                                            @endif
                                            <li class="mb-2">
                                                Enter the amount: <strong>{{ number_format($currentTax->getRemainingBalance(), 2) }} ISK</strong>
                                                {{-- Copied to the cent: EVE's Transfer ISK takes cents even
                                                     with the wallet set to hide them. --}}
                                                <button type="button" class="btn btn-xs btn-outline-primary ml-2" onclick="copyToClipboard('{{ number_format($currentTax->getRemainingBalance(), 2, '.', '') }}', 'ISK amount')">
                                                    <i class="fas fa-copy"></i> Copy
                                                </button>
                                                <br><small class="text-muted">{{ trans('mining-manager::taxes.within_one_isk') }}</small>
                                            </li>
                                            <li class="mb-2">
                                                In the <strong>"Reason"</strong> field, paste your tax code:
                                                <br>
                                                <code class="text-warning" style="font-size: 1.1em;">{{ $activeTaxCode ? $activeTaxCode->getFullCode() : trans('mining-manager::taxes.code_pending') }}</code>
                                                @if($activeTaxCode)
                                                <button type="button" class="btn btn-xs btn-outline-primary ml-2" onclick="copyTaxCode('{{ $activeTaxCode->getFullCode() }}')">
                                                    <i class="fas fa-copy"></i> Copy
                                                </button>
                                                @endif
                                            </li>
                                            <li class="mb-0">
                                                Confirm the transfer, and your payment is matched automatically
                                            </li>
                                        </ol>
                                        @if($acceptsAlts ?? false)
                                        <p class="small text-muted mt-2 mb-0">You can send it from any character on your account.</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-2">
                                    <a href="{{ route('mining-manager.taxes.details', $currentTax->id) }}" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> {{ trans('mining-manager::taxes.view_details') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    @elseif($currentTax && $currentTax->status === 'paid')
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-success">
                                <h5><i class="icon fas fa-check-circle"></i> {{ trans('mining-manager::taxes.all_paid_up') }}</h5>
                                <p>{{ trans('mining-manager::taxes.thank_you_payment') }}</p>
                                <small>{{ trans('mining-manager::taxes.paid_on') }}: {{ $currentTax->paid_at ? \Carbon\Carbon::parse($currentTax->paid_at)->format('F d, Y') : 'N/A' }}</small>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                {{ trans('mining-manager::taxes.no_tax_this_month') }}
                                @if(($periodType ?? 'monthly') !== 'monthly' && isset($currentPeriodLabel))
                                    &mdash; <span class="text-muted">{{ $currentPeriodLabel }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Multi-period unpaid list: bi-weekly or weekly setups
                         often have more than one outstanding period. The
                         Current Balance card above shows just the most
                         urgent one; this block lists them all so the miner
                         sees every period with an open balance. --}}
                    @if(isset($unpaidTaxes) && $unpaidTaxes->count() > 1)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card card-outline card-warning">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-list-ul"></i>
                                        All Unpaid Periods ({{ $unpaidTaxes->count() }})
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm table-dark mb-0">
                                        <thead>
                                            <tr>
                                                <th>Period</th>
                                                <th class="text-right">{{ trans('mining-manager::taxes.left_to_pay') }}</th>
                                                <th>Due</th>
                                                <th>Status</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($unpaidTaxes as $unpaidTax)
                                            <tr>
                                                <td>{{ $unpaidTax->formatted_period }}</td>
                                                <td class="text-right">
                                                    {{ number_format($unpaidTax->getRemainingBalance(), 2) }} ISK
                                                    @if((float) $unpaidTax->amount_paid > 0 || $unpaidTax->isPartWaived())
                                                        <br><small class="text-muted">of {{ number_format($unpaidTax->amount_owed, 2) }}</small>
                                                    @endif
                                                    @if($unpaidTax->isPartWaived())
                                                        <br><small class="text-muted">{{ trans('mining-manager::taxes.part_waived_line', ['share' => $unpaidTax->getPartWaivedShare(), 'amount' => number_format($unpaidTax->getPartWaived(), 2)]) }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($unpaidTax->due_date)
                                                        {{ \Carbon\Carbon::parse($unpaidTax->due_date)->format('M d') }}
                                                        <br><small class="text-muted">{{ $unpaidTax->dueCountdown() }}</small>
                                                    @else
                                                        &mdash;
                                                    @endif
                                                </td>
                                                <td>
                                                    {{-- Red once it is late, whatever the status says: a part-paid
                                                         bill keeps status Partial however late it gets. --}}
                                                    <span class="badge badge-{{ $unpaidTax->isOverdue() ? 'danger' : 'warning' }}">
                                                        {{ strtoupper($unpaidTax->status) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('mining-manager.taxes.details', $unpaidTax->id) }}" class="btn btn-xs btn-info">
                                                        <i class="fas fa-eye"></i> Details
                                                    </a>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- EVENT DISCOUNT BANNER — matches whichever period the breakdown is showing --}}
    @php
        $monthEventDiscount = collect($currentMonthBreakdown)->sum('event_discount_total');
    @endphp
    @if($monthEventDiscount > 0)
    <div class="row">
        <div class="col-12">
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="fas fa-gift fa-2x mr-3 text-warning"></i>
                <div>
                    <strong>Event discount applied this {{ ($periodType ?? 'monthly') === 'monthly' ? 'month' : 'period' }}
                        @if(isset($currentPeriodLabel)) ({{ $currentPeriodLabel }}) @endif:
                    </strong>
                    <span class="h5 mb-0 ml-2">{{ number_format($monthEventDiscount, 0) }} ISK saved</span>
                    <br>
                    <small class="text-muted">
                        Reduced tax from active mining events has already been subtracted from your tax bill below.
                        Per-ore savings are shown in the breakdown table.
                    </small>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- WAIVED TAX BANNER: everything let off on the account's bills, and what is left on the ones still collected --}}
    @php
        $waivedBills = $waivedBills ?? collect();
        $waivedTotal = $waivedBills->sum(fn ($bill) => $bill->getWrittenOffAmount());
        $waivedOpenBills = $waivedBills->filter(fn ($bill) => $bill->isPartWaived() && in_array($bill->status, \MiningManager\Models\MiningTax::OUTSTANDING_STATUSES, true));
    @endphp
    @if($waivedBills->isNotEmpty())
    <div class="row">
        <div class="col-12">
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fas fa-hand-holding-usd fa-2x mr-3"></i>
                <div>
                    <strong>{{ trans('mining-manager::taxes.banner_waived_title') }}</strong>
                    <span class="h5 mb-0 ml-2">{{ number_format($waivedTotal, 0) }} ISK</span>
                    <small class="ml-1">{{ trans_choice('mining-manager::taxes.banner_waived_bills', $waivedBills->count(), ['count' => $waivedBills->count()]) }}</small>
                    @foreach($waivedOpenBills as $waivedBill)
                        <br>{{ trans('mining-manager::taxes.banner_waived_open', ['period' => $waivedBill->formatted_period, 'share' => $waivedBill->getPartWaivedShare(), 'amount' => number_format($waivedBill->getPartWaived(), 0), 'left' => number_format($waivedBill->getRemainingBalance(), 0)]) }}
                    @endforeach
                    <br>
                    <small class="text-muted">{{ trans('mining-manager::taxes.banner_waived_note') }}</small>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- CURRENT PERIOD MINING BREAKDOWN --}}
    @if(!empty($currentMonthBreakdown))
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-gem"></i>
                        Mining Breakdown &mdash; {{ $currentPeriodLabel ?? now()->format('F Y') }}
                        @if(($periodType ?? 'monthly') !== 'monthly')
                            <small class="text-muted">
                                ({{ ucfirst($periodType) }} period)
                            </small>
                        @endif
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    @foreach($currentMonthBreakdown as $charId => $charBreakdown)
                    <div class="breakdown-character-section">
                        <div class="p-3 bg-secondary d-flex align-items-center">
                            <img src="https://images.evetech.net/characters/{{ $charId }}/portrait?size=64"
                                 class="img-circle mr-3" style="width:48px;height:48px;">
                            <div>
                                <strong class="d-block">{{ $charBreakdown['character_name'] }}</strong>
                                <small class="text-muted">Character ID: {{ $charId }}</small>
                            </div>
                            <div class="ml-auto text-right">
                                <span class="badge badge-primary" style="font-size: 0.9em;">
                                    {{ number_format($charBreakdown['total_value'], 0) }} ISK mined
                                </span>
                                <br>
                                <span class="badge badge-danger mt-1" style="font-size: 0.9em;">
                                    {{ number_format($charBreakdown['total_tax'], 0) }} ISK tax
                                </span>
                            </div>
                        </div>
                        <table class="table table-dark table-striped table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Ore Type</th>
                                    <th>Category</th>
                                    <th class="text-right">Quantity</th>
                                    <th class="text-right">Value (ISK)</th>
                                    <th class="text-right">Tax Rate</th>
                                    <th class="text-right">Tax (ISK)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($charBreakdown['breakdown'] as $ore)
                                <tr>
                                    <td>
                                        {{ $ore['name'] }}
                                        @if($ore['rarity'])
                                            <span class="badge {{ \MiningManager\Services\Moon\MoonOreHelper::rarityBadgeClass($ore['rarity']) }}">
                                                {{ strtoupper($ore['rarity']) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ ucfirst(str_replace('_', ' ', $ore['category'])) }}</small>
                                    </td>
                                    <td class="text-right">{{ number_format($ore['quantity'], 0) }}</td>
                                    <td class="text-right">{{ number_format($ore['value'], 0) }}</td>
                                    <td class="text-right">
                                        {{ number_format($ore['effective_rate'], 1) }}%
                                        @if($ore['event_modifier'] != 0)
                                            <br><small class="text-{{ $ore['event_modifier'] < 0 ? 'success' : 'danger' }}">
                                                ({{ $ore['event_modifier'] > 0 ? '+' : '' }}{{ $ore['event_modifier'] }}% event)
                                            </small>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        {{ number_format($ore['tax'], 0) }}
                                        @if(($ore['event_discount_amount'] ?? 0) > 0)
                                            <br><small class="text-success" title="Tax saved from event modifier on qualifying mining">
                                                <i class="fas fa-gift"></i>
                                                saved {{ number_format($ore['event_discount_amount'], 0) }}
                                            </small>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-dark">
                                <tr>
                                    <td colspan="3"><strong>Subtotal - {{ $charBreakdown['character_name'] }}</strong></td>
                                    <td class="text-right"><strong>{{ number_format($charBreakdown['total_value'], 0) }} ISK</strong></td>
                                    <td></td>
                                    <td class="text-right"><strong>{{ number_format($charBreakdown['total_tax'], 0) }} ISK</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @endforeach

                    {{-- Grand Total --}}
                    @php
                        $grandTotalValue = collect($currentMonthBreakdown)->sum('total_value');
                        $grandTotalTax = collect($currentMonthBreakdown)->sum('total_tax');
                    @endphp
                    <table class="table table-dark mb-0">
                        <tfoot class="bg-primary">
                            <tr>
                                <td colspan="3"><strong>Grand Total</strong></td>
                                <td class="text-right"><strong>{{ number_format($grandTotalValue, 0) }} ISK</strong></td>
                                <td></td>
                                <td class="text-right"><strong>{{ number_format($grandTotalTax, 0) }} ISK</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- TAX HISTORY --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>
                        {{ trans('mining-manager::taxes.tax_history') }}
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
                            <i class="fas fa-print"></i> {{ trans('mining-manager::taxes.print') }}
                        </button>
                        @php $features = app(\MiningManager\Services\Configuration\SettingsManagerService::class)->getFeatureFlags(); @endphp
                        @if($features['allow_export_data'] ?? true)
                        <a href="{{ route('mining-manager.taxes.export-personal') }}" class="btn btn-sm btn-info">
                            <i class="fas fa-download"></i> {{ trans('mining-manager::taxes.export') }}
                        </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    {{-- Summary Stats --}}
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <div class="small-box bg-primary">
                                <div class="inner">
                                    <h3>{{ number_format($totalTaxPaid, 0) }}</h3>
                                    <p>{{ trans('mining-manager::taxes.total_paid') }} (ISK)</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-coins"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ $onTimePayments }}</h3>
                                    <p>{{ trans('mining-manager::taxes.on_time_payments') }}</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ $latePayments }}</h3>
                                    <p>{{ trans('mining-manager::taxes.late_payments') }}</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ $taxHistory->count() }}</h3>
                                    <p>{{ trans('mining-manager::taxes.total_months') }}</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-calendar"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- History Table --}}
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    @if($taxMethod === 'character')
                                    <th>Character</th>
                                    @endif
                                    <th class="text-right">{{ trans('mining-manager::taxes.amount_owed') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.amount_paid') }}</th>
                                    <th class="text-right">{{ trans('mining-manager::taxes.left_to_pay') }}</th>
                                    <th>{{ trans('mining-manager::taxes.status') }}</th>
                                    <th>{{ trans('mining-manager::taxes.payment_date') }}</th>
                                    <th>{{ trans('mining-manager::taxes.tax_code') }}</th>
                                    <th class="text-center">{{ trans('mining-manager::taxes.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($taxHistory as $tax)
                                <tr>
                                    <td>
                                        <strong>{{ $tax->formatted_period ?? \Carbon\Carbon::parse($tax->month)->format('F Y') }}</strong>
                                    </td>
                                    @if($taxMethod === 'character')
                                    <td>
                                        <img src="https://images.evetech.net/characters/{{ $tax->character_id }}/portrait?size=32"
                                             class="img-circle mr-1" style="width:20px;height:20px;">
                                        {{ $tax->character_name }}
                                    </td>
                                    @endif
                                    <td class="text-right">
                                        {{ number_format($tax->amount_owed, 2) }} ISK
                                    </td>
                                    <td class="text-right">
                                        {{ number_format($tax->amount_paid, 2) }} ISK
                                        @if($tax->amount_paid > 0 && (float) $tax->amount_paid < $tax->getAmountDue())
                                            {{-- Of what is due, so a part waived does not read as unpaid. --}}
                                            @php $paidShare = $tax->getPaymentPercentage(); @endphp
                                            {{-- A token payment rounds to 0.0%, which reads as nothing paid. --}}
                                            <br><small class="text-warning">({{ $paidShare < 0.1 ? '<0.1' : number_format($paidShare, 1) }}%)</small>
                                        @endif
                                        @if($tax->isWrittenOff())
                                            <br><small class="text-muted">{{ trans('mining-manager::taxes.amount_waived', ['amount' => number_format($tax->getWrittenOffAmount(), 2)]) }}</small>
                                        @elseif($tax->isPartWaived())
                                            <br><small class="text-muted">{{ trans('mining-manager::taxes.part_waived_line', ['share' => $tax->getPartWaivedShare(), 'amount' => number_format($tax->getPartWaived(), 2)]) }}</small>
                                        @endif
                                    </td>
                                    @php $leftToPay = in_array($tax->status, \MiningManager\Models\MiningTax::OUTSTANDING_STATUSES) ? $tax->getRemainingBalance() : 0; @endphp
                                    <td class="text-right">
                                        @if($leftToPay > 0)
                                        {{ number_format($leftToPay, 2) }} ISK
                                        <button type="button"
                                                class="btn btn-xs btn-link"
                                                onclick="copyToClipboard('{{ number_format($leftToPay, 2, '.', '') }}', 'ISK amount')"
                                                data-toggle="tooltip"
                                                title="{{ trans('mining-manager::taxes.copy') }} ISK">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        @else
                                        <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @switch($tax->status)
                                            @case('paid')
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check"></i> {{ trans('mining-manager::taxes.paid') }}
                                                </span>
                                                @break
                                            @case('unpaid')
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-clock"></i> {{ trans('mining-manager::taxes.unpaid') }}
                                                </span>
                                                @break
                                            @case('overdue')
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-exclamation-triangle"></i> {{ trans('mining-manager::taxes.overdue') }}
                                                </span>
                                                @break
                                            @case('partial')
                                                <span class="badge badge-info">
                                                    <i class="fas fa-adjust"></i> {{ trans('mining-manager::taxes.partial') }}
                                                </span>
                                                @break
                                            @case('exempted')
                                            @case('waived')
                                                <span class="badge badge-secondary">
                                                    <i class="fas fa-minus-circle"></i> {{ trans('mining-manager::taxes.' . $tax->status) }}
                                                </span>
                                                @break
                                        @endswitch
                                    </td>
                                    <td>
                                        @if($tax->paid_at)
                                            {{ \Carbon\Carbon::parse($tax->paid_at)->format('Y-m-d') }}
                                            @if($tax->due_date && \Carbon\Carbon::parse($tax->paid_at)->gt(\Carbon\Carbon::parse($tax->due_date)->endOfDay()))
                                                <br><small class="text-warning">({{ trans('mining-manager::taxes.late') }})</small>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $taxCode = $tax->taxCodes->where('status', 'active')->first()
                                                     ?? $tax->taxCodes->where('status', 'used')->first();
                                        @endphp
                                        @if($taxCode)
                                            <code>{{ $taxCode->getFullCode() }}</code>
                                            <button type="button"
                                                    class="btn btn-xs btn-link"
                                                    onclick="copyTaxCode('{{ $taxCode->getFullCode() }}')"
                                                    data-toggle="tooltip"
                                                    title="{{ trans('mining-manager::taxes.copy') }}">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('mining-manager.taxes.details', $tax->id) }}"
                                           class="btn btn-sm btn-info"
                                           data-toggle="tooltip"
                                           title="{{ trans('mining-manager::taxes.view_details') }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if($tax->status === 'paid')
                                        <button type="button"
                                                class="btn btn-sm btn-primary download-receipt"
                                                data-tax-id="{{ $tax->id }}"
                                                data-toggle="tooltip"
                                                title="{{ trans('mining-manager::taxes.download_receipt') }}">
                                            <i class="fas fa-file-invoice"></i>
                                        </button>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ $taxMethod === 'character' ? 9 : 8 }}" class="text-center text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3 mt-3"></i>
                                        <p>{{ trans('mining-manager::taxes.no_history') }}</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            @if($taxHistory->count() > 0)
                            <tfoot class="bg-secondary">
                                <tr>
                                    <td><strong>{{ trans('mining-manager::taxes.totals') }}</strong></td>
                                    @if($taxMethod === 'character')
                                    <td></td>
                                    @endif
                                    <td class="text-right"><strong>{{ number_format($taxHistory->sum('amount_owed'), 0) }} ISK</strong></td>
                                    <td class="text-right"><strong>{{ number_format($taxHistory->sum('amount_paid'), 0) }} ISK</strong></td>
                                    <td class="text-right"><strong>{{ number_format($taxHistory->sum(fn ($t) => in_array($t->status, \MiningManager\Models\MiningTax::OUTSTANDING_STATUSES) ? $t->getRemainingBalance() : 0), 0) }} ISK</strong></td>
                                    <td colspan="{{ $taxMethod === 'character' ? 4 : 4 }}"></td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>

                    @if($taxHistory instanceof \Illuminate\Pagination\LengthAwarePaginator && $taxHistory->hasPages())
                    <div class="mt-3">
                        {{ $taxHistory->links() }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- TAX TREND CHART --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-line"></i>
                        {{ trans('mining-manager::taxes.tax_trend') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="taxTrendChart"></canvas>
                    </div>
                    <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> {{ trans('mining-manager::taxes.note_tax_trend') }}</small>
                </div>
            </div>
        </div>
    </div>

</div>

@push('javascript')
<script src="{{ asset('vendor/mining-manager/js/vendor/chart.min.js') }}"></script>
<script>
// Initialize tooltips
$('[data-toggle="tooltip"]').tooltip();

// Copy to clipboard (generic)
function copyToClipboard(text, label) {
    navigator.clipboard.writeText(text).then(function() {
        toastr.success((label || 'Value') + ' copied: ' + text);
    }, function(err) {
        toastr.error('Failed to copy to clipboard');
    });
}

// Copy tax code function
function copyTaxCode(code) {
    navigator.clipboard.writeText(code).then(function() {
        toastr.success('{{ trans("mining-manager::taxes.code_copied") }}: ' + code);
    }, function(err) {
        toastr.error('{{ trans("mining-manager::taxes.code_copy_failed") }}');
    });
}

// Download receipt
$('.download-receipt').on('click', function() {
    const taxId = $(this).data('tax-id');
    window.location.href = '{{ route("mining-manager.taxes.download-receipt", ":id") }}'.replace(':id', taxId);
});

// Tax Trend Chart — full 12-month timeline, aggregate by calendar month, zeros for missing months
@if($taxHistory->count() > 0)
@php
    // Group existing records by month
    $monthlyTotals = $taxHistory->groupBy(fn($t) => \Carbon\Carbon::parse($t->month)->format('Y-m'))
        ->map(fn($group) => [
            'owed' => $group->sum('amount_owed'),
            'paid' => $group->sum('amount_paid'),
            'waived' => $group->sum(fn($t) => $t->getWrittenOffAmount()),
        ]);

    // Build complete 12-month timeline with zeros for missing months
    $chartData = collect();
    for ($i = 11; $i >= 0; $i--) {
        $m = \Carbon\Carbon::now()->startOfMonth()->subMonths($i);
        $key = $m->format('Y-m');
        $chartData->put($key, [
            'label' => $m->format('M Y'),
            'owed'  => $monthlyTotals->get($key)['owed'] ?? 0,
            'paid'  => $monthlyTotals->get($key)['paid'] ?? 0,
            'waived' => $monthlyTotals->get($key)['waived'] ?? 0,
        ]);
    }
@endphp
const taxTrendCtx = document.getElementById('taxTrendChart').getContext('2d');
const taxTrendData = {
    labels: @json($chartData->pluck('label')->values()),
    datasets: [
        {
            label: '{{ trans("mining-manager::taxes.amount_owed") }}',
            data: @json($chartData->pluck('owed')->values()),
            borderColor: 'rgba(255, 159, 64, 1)',
            backgroundColor: 'rgba(255, 159, 64, 0.2)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        },
        {
            label: '{{ trans("mining-manager::taxes.amount_paid") }}',
            data: @json($chartData->pluck('paid')->values()),
            borderColor: 'rgba(0, 210, 255, 1)',
            backgroundColor: 'rgba(0, 210, 255, 0.2)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        },
        {
            label: '{{ trans("mining-manager::taxes.amount_waived_label") }}',
            data: @json($chartData->pluck('waived')->values()),
            borderColor: 'rgba(160, 160, 160, 1)',
            backgroundColor: 'rgba(160, 160, 160, 0.2)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }
    ]
};

const taxTrendChart = new Chart(taxTrendCtx, {
    type: 'line',
    data: taxTrendData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    color: '#fff'
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + context.parsed.y.toLocaleString() + ' ISK';
                    }
                }
            }
        },
        scales: {
            x: {
                ticks: { color: '#fff' },
                grid: { color: '#444' }
            },
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#fff',
                    callback: function(value) {
                        return value.toLocaleString();
                    }
                },
                grid: { color: '#444' }
            }
        }
    }
});
@endif

// Print styles
window.onbeforeprint = function() {
    $('.card-tools').hide();
    $('.btn').hide();
};

window.onafterprint = function() {
    $('.card-tools').show();
    $('.btn').show();
};
</script>
@endpush

    </div>{{-- /.card-body --}}
</div>{{-- /.card-tabs --}}

</div>{{-- /.mining-manager-wrapper --}}
@endsection
