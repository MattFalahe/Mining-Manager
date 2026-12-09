@extends('web::layouts.grids.12')

@section('title', trans('mining-manager::moons.extraction_details'))
@section('page_header', trans('mining-manager::menu.moon_extractions'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/mining-manager-dashboard.css') }}?v=11">
<script src="{{ asset('vendor/mining-manager/js/eve-time.js') }}?v=1" defer></script>
<script src="{{ asset('vendor/mining-manager/js/eve-countdown.js') }}?v=1" defer></script>
@endpush

@section('full')
<div class="mining-manager-wrapper mining-dashboard moon-show-page">

{{-- TAB NAVIGATION --}}
<div class="card card-dark card-tabs">
    <div class="card-header p-0 pt-1">
        <ul class="nav nav-tabs">
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/moon') && !Request::is('*/moon/*') ? 'active' : '' }}" href="{{ route('mining-manager.moon.index') }}">
                    <i class="fas fa-list"></i> {{ trans('mining-manager::menu.all_extractions') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/moon/active') ? 'active' : '' }}" href="{{ route('mining-manager.moon.active') }}">
                    <i class="fas fa-hourglass-half"></i> {{ trans('mining-manager::menu.active_extractions') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/moon/calendar') ? 'active' : '' }}" href="{{ route('mining-manager.moon.calendar') }}">
                    <i class="fas fa-calendar-alt"></i> {{ trans('mining-manager::menu.extraction_calendar') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/moon/compositions') ? 'active' : '' }}" href="{{ route('mining-manager.moon.compositions') }}">
                    <i class="fas fa-chart-bar"></i> {{ trans('mining-manager::menu.moon_compositions') }}
                </a>
            </li>
            @can('mining-manager.director')
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/moon/metenox-cargo') ? 'active' : '' }}" href="{{ route('mining-manager.moon.metenox-cargo') }}">
                    <i class="fas fa-box-open"></i> {{ trans('mining-manager::menu.metenox_cargo') }}
                    <span class="badge badge-info ml-1" style="font-size: 0.6em;">Director</span>
                </a>
            </li>
            @endcan
        </ul>
    </div>
    <div class="card-body">


<div class="extraction-details">
    
    {{-- BACK BUTTON --}}
    <div class="row mb-3">
        <div class="col-12">
            <a href="{{ route('mining-manager.moon.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> {{ trans('mining-manager::moons.back_to_list') }}
            </a>
            @can('mining-manager.director')
            <form action="{{ route('mining-manager.moon.update', $extraction->id) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sync-alt"></i> {{ trans('mining-manager::moons.refresh_data') }}
                </button>
            </form>
            @endcan

            {{-- An event on this refinery, over the days the chunk's belt can last; moon managers too, when the Events settings let them --}}
            @if (!in_array($extraction->status, \MiningManager\Models\MoonExtraction::NEVER_PULLED, true) && $extraction->chunk_arrival_time && app(\MiningManager\Services\Events\EventAccess::class)->canCreate(auth()->user()))
                <a href="{{ route('mining-manager.events.create', ['refinery' => $extraction->structure_id, 'arrival' => $extraction->chunk_arrival_time->toDateString()]) }}" class="btn btn-mm-primary">
                    <i class="fas fa-calendar-plus"></i> {{ trans('mining-manager::events.make_event') }}
                </a>
            @endif

            {{-- Report Jackpot Button (only for ready/fractured extractions — chunk must have arrived) --}}
            @if(!$extraction->is_jackpot && in_array($extraction->getEffectiveStatus(), ['ready', 'unstable']))
                <form action="{{ route('mining-manager.moon.report-jackpot', $extraction->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure this is a jackpot extraction? This will notify all configured webhooks.');">
                    @csrf
                    <button type="submit" class="btn mm-jackpot">
                        <i class="fas fa-star"></i> Report Jackpot
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Jackpot Status --}}
    @if($extraction->is_jackpot)
    <div class="row mb-3">
        <div class="col-12">
            <div class="alert mb-0 mm-jackpot-alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-star fa-2x mr-3"></i>
                    <div>
                        <h5 class="mb-1"><strong>JACKPOT EXTRACTION</strong></h5>
                        @if($extraction->jackpot_reported_by)
                            @php
                                $reporterName = app(\MiningManager\Services\Character\CharacterNames::class)->name($extraction->jackpot_reported_by);
                            @endphp
                            <span>Reported by <strong>{{ $reporterName }}</strong>
                            on <span class="eve-time" data-eve-time="{{ $extraction->jackpot_detected_at->toIso8601String() }}">{{ $extraction->jackpot_detected_at->format('M d, Y H:i') }} EVE</span></span>
                            <br>
                            @if($extraction->jackpot_verified === true)
                                <span class="badge badge-success mt-1"><i class="fas fa-check-circle"></i> Verified by mining data
                                    @if($extraction->jackpot_verified_at)
                                        <span class="eve-time" data-eve-time="{{ $extraction->jackpot_verified_at->toIso8601String() }}">{{ $extraction->jackpot_verified_at->format('M d, H:i') }} EVE</span>
                                    @endif
                                </span>
                            @elseif($extraction->jackpot_verified === false)
                                <span class="badge badge-danger mt-1"><i class="fas fa-times-circle"></i> Could not verify — no jackpot ores found in mining data</span>
                            @else
                                <span class="badge badge-secondary mt-1"><i class="fas fa-hourglass-half"></i> Awaiting verification from mining data</span>
                            @endif
                        @else
                            <span>Detected automatically on <span class="eve-time" data-eve-time="{{ $extraction->jackpot_detected_at->toIso8601String() }}">{{ $extraction->jackpot_detected_at->format('M d, Y H:i') }} EVE</span></span>
                            <span class="badge badge-success mt-1 ml-2"><i class="fas fa-check-circle"></i> Verified</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- MAIN INFORMATION --}}
    <div class="row">
        <div class="col-md-8">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        {{ trans('mining-manager::moons.extraction_information') }}
                    </h3>
                    <div class="card-tools">
                        @if($extraction->is_jackpot)
                            <span class="badge mr-1 mm-jackpot-badge" title="Confirmed jackpot moon — all moon ore in this chunk is the +100% variant">
                                <i class="fas fa-star"></i> JACKPOT
                            </span>
                        @endif
                        @php $effectiveStatus = $extraction->getEffectiveStatus(); @endphp
                        <span class="badge badge-{{
                            $effectiveStatus === 'extracting' ? 'warning' :
                            ($effectiveStatus === 'ready' ? 'success' :
                            ($effectiveStatus === 'unstable' ? 'warning mm-badge-unstable' : 'secondary'))
                        }}">
                            {{ trans('mining-manager::moons.' . $effectiveStatus) }}
                        </span>
                        @if($effectiveStatus === 'transferred')
                            @php $handedOver = app(\MiningManager\Services\Structure\StructureTransfers::class)->describeHandOver($extraction); @endphp
                            @if($handedOver)
                                <small class="text-muted d-block mt-1"><i class="fas fa-exchange-alt"></i> {{ $handedOver }}</small>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>{{ trans('mining-manager::moons.structure') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                <i class="fas fa-building text-primary"></i>
                                {{ $extraction->structure_name ?? 'Unknown' }}
                            </p>

                            <p><strong>{{ trans('mining-manager::moons.moon') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                <i class="fas fa-moon text-info"></i>
                                {{ $extraction->moon_name ?? 'Unknown' }}
                            </p>

                            <p><strong>{{ trans('mining-manager::moons.corporation') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                {{ $extraction->corporation->name ?? 'Unknown' }}
                            </p>

                            <p><strong>{{ trans('mining-manager::moons.status') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                @php $effectiveStatus = $extraction->getEffectiveStatus(); @endphp
                                <span class="badge badge-lg badge-{{
                                    $effectiveStatus === 'extracting' ? 'warning' :
                                    ($effectiveStatus === 'ready' ? 'success' :
                                    ($effectiveStatus === 'unstable' ? 'warning mm-badge-unstable' : 'secondary'))
                                }}">
                                    {{ trans('mining-manager::moons.' . $effectiveStatus) }}
                                </span>
                            </p>

                            @if(!empty($chunkBonuses))
                            <p><strong>{{ trans('mining-manager::moons.moon_rigs') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                @if($chunkBonuses['timer_rig'])
                                    <i class="fas fa-cog text-info"></i> {{ $chunkBonuses['timer_rig'] }}<br>
                                    <small class="text-muted">{{ trans('mining-manager::moons.rig_window', ['hours' => $chunkBonuses['window_hours']]) }}</small><br>
                                @else
                                    <span class="text-muted">{{ trans('mining-manager::moons.rig_no_timer', ['hours' => $chunkBonuses['window_hours']]) }}</span><br>
                                @endif
                                @if($chunkBonuses['yield'] === null)
                                    <small class="text-muted">{{ trans('mining-manager::moons.rig_yield_unknown') }}</small>
                                @elseif($chunkBonuses['yield'] > 0)
                                    <i class="fas fa-plus-circle text-success"></i> {{ $chunkBonuses['yield_rig'] }}<br>
                                    <small class="text-muted">{{ trans('mining-manager::moons.rig_yield_extra', [
                                        'bonus' => rtrim(rtrim(number_format($chunkBonuses['yield'], 1), '0'), '.'),
                                        'm3' => number_format($chunkBonuses['extra_m3'] ?? 0, 0),
                                        'isk' => number_format($chunkBonuses['extra_value'] ?? 0, 0),
                                    ]) }}</small>
                                @else
                                    <small class="text-muted">{{ trans('mining-manager::moons.rig_no_yield') }}</small>
                                @endif
                            </p>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <p><strong>{{ trans('mining-manager::moons.extraction_started') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                <span class="eve-time" data-eve-time="{{ $extraction->extraction_start_time->toIso8601String() }}" data-show-local>{{ $extraction->extraction_start_time->format('M d, Y H:i') }} EVE</span><br>
                                <small class="text-muted">
                                    <span class="eve-countdown" data-target="{{ $extraction->extraction_start_time->toIso8601String() }}">
                                        {{ $extraction->extraction_start_time->diffForHumans() }}
                                    </span>
                                </small>
                            </p>

                            <p><strong>{{ trans('mining-manager::moons.chunk_arrival') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                <span class="eve-time" data-eve-time="{{ $extraction->chunk_arrival_time->toIso8601String() }}" data-show-local>{{ $extraction->chunk_arrival_time->format('M d, Y H:i') }} EVE</span><br>
                                <small class="text-muted">
                                    <span class="eve-countdown" data-target="{{ $extraction->chunk_arrival_time->toIso8601String() }}">
                                        {{ $extraction->chunk_arrival_time->diffForHumans() }}
                                    </span>
                                </small>
                            </p>

                            @if($extraction->fractured_at)
                            <p><strong>Fractured:</strong></p>
                            <p class="ml-3 mb-3">
                                <span class="eve-time" data-eve-time="{{ $extraction->fractured_at->toIso8601String() }}" data-show-local>{{ $extraction->fractured_at->format('M d, Y H:i') }} EVE</span><br>
                                <small class="text-muted">
                                    <span class="eve-countdown" data-target="{{ $extraction->fractured_at->toIso8601String() }}">
                                        {{ $extraction->fractured_at->diffForHumans() }}
                                    </span>
                                    @if($extraction->fractured_by)
                                        &mdash; by {{ $extraction->fractured_by }}
                                    @elseif($extraction->auto_fractured)
                                        &mdash; auto-fracture
                                    @endif
                                </small>
                            </p>
                            @endif

                            <p><strong>{{ trans('mining-manager::moons.auto_fracture') }}:</strong></p>
                            <p class="ml-3 mb-3">
                                @php
                                    // EVE's own auto-fracture time already carries the rig.
                                    $autoFractureMinutes = (int) round($extraction->getAutoFractureDelayMinutes());
                                    $autoFractureTime = $extraction->natural_decay_time
                                        ? $extraction->natural_decay_time->copy()
                                        : $extraction->chunk_arrival_time->copy()->addMinutes($autoFractureMinutes);
                                    $autoFractureAfter = intdiv($autoFractureMinutes, 60) . 'h' . ($autoFractureMinutes % 60 ? ' ' . ($autoFractureMinutes % 60) . 'm' : '');
                                @endphp
                                <span class="eve-time" data-eve-time="{{ $autoFractureTime->toIso8601String() }}" data-show-local>{{ $autoFractureTime->format('M d, Y H:i') }} EVE</span><br>
                                <small class="text-muted">
                                    <span class="eve-countdown" data-target="{{ $autoFractureTime->toIso8601String() }}">
                                        {{ $autoFractureTime->diffForHumans() }}
                                    </span>
                                    &mdash; chunk arrival + {{ $autoFractureAfter }}
                                </small>
                            </p>

                            @if($extraction->getExpiryTime())
                            <p><strong>{{ trans('mining-manager::moons.belt_expires') ?? 'Belt Expires' }}:</strong></p>
                            <p class="ml-3 mb-3">
                                <span class="eve-time" data-eve-time="{{ $extraction->getExpiryTime()->toIso8601String() }}" data-show-local>{{ $extraction->getExpiryTime()->format('M d, Y H:i') }} EVE</span><br>
                                <small class="text-muted">
                                    <span class="eve-countdown" data-target="{{ $extraction->getExpiryTime()->toIso8601String() }}">
                                        {{ $extraction->getExpiryTime()->diffForHumans() }}
                                    </span>
                                </small>
                                @if($extraction->isUnstable())
                                    <br><span class="badge badge-warning">{{ trans('mining-manager::moons.unstable') }}</span>
                                @endif
                            </p>
                            @endif

                            @if($estimatedValue)
                            <p><strong>{{ trans('mining-manager::moons.estimated_value') }}:</strong>
                                @if($extraction->is_jackpot)
                                    <span class="badge ml-2 mm-jackpot-badge" title="Value doubled because this chunk's +100% variants reprocess to ~2x minerals">
                                        <i class="fas fa-star"></i> 2x JACKPOT
                                    </span>
                                @endif
                            </p>
                            <p class="ml-3 mb-3">
                                <span class="h4 text-success">{{ number_format($estimatedValue, 0) }} ISK</span>
                                @if($extraction->is_jackpot && $extraction->estimated_value > 0)
                                    <br>
                                    <small class="text-muted">Base: {{ number_format($extraction->estimated_value, 0) }} ISK × 2.0 jackpot multiplier</small>
                                @endif
                            </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- COUNTDOWN TIMERS --}}
        <div class="col-md-4">
            @if($timeUntilArrival !== null && $timeUntilArrival > 0)
            <div class="card card-warning card-outline mb-3">
                <div class="card-body p-0">
                    <div class="mm-timer-box mm-timer-arrival">
                        <p class="mb-2">{{ trans('mining-manager::moons.chunk_arrives_in') }}</p>
                        <h2><span class="eve-countdown" data-target="{{ $extraction->chunk_arrival_time->toIso8601String() }}">{{ floor($timeUntilArrival / 24) }}d {{ $timeUntilArrival % 24 }}h</span></h2>
                        <small><span class="eve-time" data-eve-time="{{ $extraction->chunk_arrival_time->toIso8601String() }}">{{ $extraction->chunk_arrival_time->format('M d, H:i') }} EVE</span></small>
                    </div>
                </div>
            </div>
            @endif

            {{-- Order during ready phase: "Ready to Mine!" first (current state),
                 then "Unstable in N" countdown (future warning). The current
                 state is the most actionable info — operator immediately knows
                 they can mine. The countdown below tells them how long that
                 window stays open.

                 During unstable phase, the Ready card is hidden and the
                 mm-timer-unstable box renders alone (deep purple urgency). --}}

            @if($extraction->getEffectiveStatus() === 'ready')
            <div class="card card-success card-outline mb-3">
                <div class="card-body p-0">
                    <div class="mm-timer-box mm-timer-ready">
                        <i class="fas fa-gem fa-3x mb-2"></i>
                        <h4 class="mb-2">{{ trans('mining-manager::moons.ready_to_mine') }}!</h4>
                        <p>{{ trans('mining-manager::moons.chunk_available') }}</p>
                    </div>
                </div>
            </div>
            @endif

            @if($extraction->isUnstable() && $timeUntilDecay !== null && $timeUntilDecay > 0)
            {{-- Unstable phase: show time until belt expires --}}
            <div class="card card-warning card-outline">
                <div class="card-body p-0">
                    <div class="mm-timer-box mm-timer-unstable">
                        <span class="badge badge-dark mb-2">{{ trans('mining-manager::moons.unstable') }}</span>
                        <p class="mb-2">{{ trans('mining-manager::moons.expires_in') }}</p>
                        @if($extraction->getExpiryTime())
                        <h2><span class="eve-countdown" data-target="{{ $extraction->getExpiryTime()->toIso8601String() }}">{{ floor($timeUntilDecay / 24) }}d {{ $timeUntilDecay % 24 }}h</span></h2>
                        @else
                        <h2>{{ floor($timeUntilDecay / 24) }}d {{ $timeUntilDecay % 24 }}h</h2>
                        @endif
                        @if($extraction->fractured_at)
                            <small>Fractured: <span class="eve-time" data-eve-time="{{ $extraction->fractured_at->toIso8601String() }}">{{ $extraction->fractured_at->format('M d, H:i') }} EVE</span>{{ $extraction->fractured_by ? ' by ' . $extraction->fractured_by : '' }}</small>
                        @else
                            <small>@if($extraction->getExpiryTime())<span class="eve-time" data-eve-time="{{ $extraction->getExpiryTime()->toIso8601String() }}">{{ $extraction->getExpiryTime()->format('M d, H:i') }} EVE</span>@endif</small>
                        @endif
                    </div>
                </div>
            </div>
            @elseif(($timeUntilUnstable ?? null) !== null && $timeUntilUnstable > 0)
            {{-- Ready phase: show time until unstable --}}
            <div class="card card-danger card-outline">
                <div class="card-body p-0">
                    <div class="mm-timer-box mm-timer-fracture">
                        <p class="mb-2">{{ trans('mining-manager::moons.unstable_in') }}</p>
                        @php
                            $unstableTarget = $extraction->getUnstableStartTime()
                                ?? $extraction->chunk_arrival_time->copy()->addHours($extraction->getReadyDurationHours());
                        @endphp
                        <h2><span class="eve-countdown" data-target="{{ $unstableTarget->toIso8601String() }}">{{ floor($timeUntilUnstable / 24) }}d {{ $timeUntilUnstable % 24 }}h</span></h2>
                        @if($extraction->fractured_at)
                            <small>Fractured: <span class="eve-time" data-eve-time="{{ $extraction->fractured_at->toIso8601String() }}">{{ $extraction->fractured_at->format('M d, H:i') }} EVE</span>{{ $extraction->fractured_by ? ' by ' . $extraction->fractured_by : '' }}</small>
                        @else
                            <small>@if($extraction->getExpiryTime())<span class="eve-time" data-eve-time="{{ $extraction->getExpiryTime()->toIso8601String() }}">{{ $extraction->getExpiryTime()->format('M d, H:i') }} EVE</span>@endif</small>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- ORE COMPOSITION --}}
    @if($extraction->ore_composition)
    <div class="row">
        <div class="col-12">
            <div class="card card-success card-outline">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-gem"></i>
                        {{ trans('mining-manager::moons.ore_composition') }}
                        @if($extraction->is_jackpot)
                            <span class="badge ml-2 mm-jackpot-badge" title="This is a jackpot moon — every moon ore shown is the +100% variant, even though ESI stores the base ore type IDs (which is why the names below say e.g. 'Sylvite' rather than 'Glistening Sylvite')">
                                <i class="fas fa-star"></i> JACKPOT
                            </span>
                        @endif
                    </h3>
                </div>
                <div class="card-body">
                    {{-- The scan is the first source for a moon's ore. Without one the
                         chunk is built from the game's notices, so say so plainly. --}}
                    @if(!($moonScanned ?? true))
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-satellite-dish"></i>
                            <strong>{{ trans('mining-manager::moons.moon_not_scanned_title') }}</strong>
                            {{ trans('mining-manager::moons.moon_not_scanned') }}
                            <a href="{{ url('/tools/moons') }}" target="_blank" rel="noopener" class="alert-link">{{ trans('mining-manager::moons.moon_not_scanned_link') }}</a>
                        </div>
                    @endif
                    @if($extraction->is_jackpot)
                        <div class="alert mb-3" style="background: rgba(255, 215, 0, 0.1); border-left: 4px solid #ffd700; color: #ffd700;">
                            <i class="fas fa-info-circle"></i>
                            <strong>Jackpot moon —</strong> values shown below already include the 2.0× jackpot multiplier.
                            ESI stores the base ore type IDs in the chunk's predicted composition, so you'll see names
                            like "Sylvite" rather than "Glistening Sylvite", but every unit mined here will be the
                            +100% variant.
                        </div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-dark table-striped">
                            <thead>
                                <tr>
                                    <th>{{ trans('mining-manager::moons.ore_type') }}</th>
                                    <th style="width: 35%;">{{ trans('mining-manager::moons.percentage') }}</th>
                                    <th class="text-right">Quantity (Units)</th>
                                    <th class="text-right">Volume (m³)</th>
                                    <th class="text-right">
                                        {{ trans('mining-manager::moons.value') }}
                                        @if($extraction->is_jackpot)
                                            <small class="text-warning d-block" style="font-size: 0.7em;"><i class="fas fa-star"></i> 2x jackpot</small>
                                        @endif
                                    </th>
                                    <th class="text-center">Refines To</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $composition = is_string($extraction->ore_composition)
                                        ? json_decode($extraction->ore_composition, true)
                                        : $extraction->ore_composition;
                                    $colors = ['#e74c3c', '#3498db', '#2ecc71', '#f39c12', '#9b59b6', '#1abc9c', '#e67e22', '#34495e'];
                                    $colorIndex = 0;
                                @endphp
                                @foreach($composition as $oreType => $data)
                                <tr>
                                    <td>
                                        <i class="fas fa-cube" style="color: {{ $colors[$colorIndex % count($colors)] }}"></i>
                                        {{ $oreType }}
                                    </td>
                                    <td>
                                        <div class="mm-progress-wrap">
                                            <div class="progress" style="height: 25px;">
                                                <div class="ore-bar progress-bar"
                                                     style="width: {{ max($data['percentage'], 1) }}%; background-color: {{ $colors[$colorIndex % count($colors)] }};"></div>
                                            </div>
                                            <span class="mm-pct-label">{{ number_format($data['percentage'], 2) }}%</span>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <strong>{{ number_format($data['quantity'] ?? 0, 0) }}</strong> units
                                    </td>
                                    <td class="text-right text-info">
                                        {{ number_format($data['volume_m3'] ?? 0, 0) }} m³
                                    </td>
                                    <td class="text-right text-success">
                                        @php
                                            // Apply jackpot multiplier per-row so the column sums
                                            // match the jackpot-adjusted Total Value in the footer.
                                            // ore_composition JSON stores base values from the ESI
                                            // prediction at chunk arrival; jackpot status is unknown
                                            // at that point, so the +100% bonus is applied here.
                                            $rowValue = (float) ($data['value'] ?? 0);
                                            if ($extraction->is_jackpot && $rowValue > 0) {
                                                $rowValue = $extraction->calculateValueWithJackpotBonus($rowValue);
                                            }
                                        @endphp
                                        {{ number_format($rowValue, 0) }} ISK
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-xs btn-outline-warning"
                                                data-toggle="collapse"
                                                data-target="#minerals-{{ $colorIndex }}">
                                            <i class="fas fa-atom"></i> View Minerals
                                        </button>
                                    </td>
                                </tr>
                                <tr class="collapse" id="minerals-{{ $colorIndex }}">
                                    <td colspan="6" class="bg-dark">
                                        <div class="p-2">
                                            <strong>Refined Minerals from {{ number_format($data['quantity'] ?? 0, 0) }} units of {{ $oreType }}:</strong>
                                            <table class="table table-sm table-bordered mt-2">
                                                <thead>
                                                    <tr>
                                                        <th>Mineral</th>
                                                        <th class="text-right">Quantity</th>
                                                        <th class="text-right">Unit Price</th>
                                                        <th class="text-right">Total Value</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        // Get refined minerals for this ore
                                                        $minerals = \MiningManager\Services\Moon\MoonOreHelper::getRefinedMinerals($data['type_id'], $data['quantity'] ?? 0);
                                                    @endphp
                                                    @if(!empty($minerals))
                                                        @foreach($minerals as $mineral)
                                                        <tr>
                                                            <td><i class="fas fa-flask text-warning"></i> {{ $mineral['name'] }}</td>
                                                            <td class="text-right">{{ number_format($mineral['quantity'], 0) }}</td>
                                                            <td class="text-right">{{ number_format($mineral['price'], 2) }} ISK</td>
                                                            <td class="text-right text-success">{{ number_format($mineral['value'], 0) }} ISK</td>
                                                        </tr>
                                                        @endforeach
                                                    @else
                                                        <tr>
                                                            <td colspan="4" class="text-muted text-center">No mineral data available</td>
                                                        </tr>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                                @php $colorIndex++; @endphp
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold">
                                    <td colspan="3" class="text-right">{{ trans('mining-manager::moons.total_value') }}:</td>
                                    <td class="text-right text-success h5">
                                        {{ number_format($estimatedValue ?? 0, 0) }} ISK
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if(!empty($volumeChecks))
                    <div class="mt-3">
                        <h6>{{ trans('mining-manager::moons.volume_checks') }}</h6>
                        @php $firstTotal = $volumeChecks[0]['total_m3']; @endphp
                        <ul class="list-unstyled small mb-1">
                            @foreach($volumeChecks as $check)
                                @php
                                    $change = $firstTotal > 0 ? ($check['total_m3'] - $firstTotal) / $firstTotal * 100 : 0;
                                    $changeText = abs($change) < 0.005
                                        ? trans('mining-manager::moons.volume_check_same')
                                        : trans('mining-manager::moons.volume_check_changed', ['change' => sprintf('%+.2f%%', $change)]);
                                @endphp
                                <li>
                                    <strong>{{ $check['label'] }}</strong>,
                                    <span class="eve-time" data-eve-time="{{ $check['at']->toIso8601String() }}">{{ $check['at']->format('M d, H:i') }} EVE</span>:
                                    {{ number_format($check['total_m3'], 0) }} m³
                                    @if(!$loop->first)
                                        <span class="text-muted">({{ $changeText }})</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <small class="text-muted">{{ trans('mining-manager::moons.volume_checks_help') }}</small>
                    </div>
                    @endif

                    {{-- Composition Visualization --}}
                    <div class="mt-4">
                        <h5>{{ trans('mining-manager::moons.composition_breakdown') }}</h5>
                        <div class="composition-chart">
                            <canvas id="compositionChart"></canvas>
                        </div>
                        <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> {{ trans('mining-manager::moons.note_composition') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
    <div class="row">
        <div class="col-12">
            <div class="card card-warning">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-exclamation-triangle"></i>
                        {{ trans('mining-manager::moons.no_composition_data') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> How to Get Moon Composition Data:</h5>
                        <ol>
                            <li><strong>Scan the Moon:</strong> Use a Survey Scanner probe in-game to scan this moon</li>
                            <li><strong>Copy the Report:</strong> Copy the moon scan results from your in-game survey window</li>
                            <li><strong>Submit to SeAT:</strong> Paste the scan report into the <a href="{{ url('/tools/moons') }}" target="_blank" rel="noopener">SeAT Moons Reporter tool</a></li>
                            <li><strong>Update This Page:</strong> Composition will appear with the next extraction update, or click the "Refresh Data" button above</li>
                        </ol>
                    </div>
                    <p class="text-muted">
                        <i class="fas fa-moon"></i> <strong>Moon:</strong> {{ $extraction->moon_name ?? 'Unknown' }}<br>
                        <i class="fas fa-hashtag"></i> <strong>Moon ID:</strong> {{ $extraction->moon_id ?? 'N/A' }}
                    </p>
                    <p class="text-muted">
                        The ore composition and estimated value appear here once the moon is scanned, or once the game's first notice about this extraction comes in.
                    </p>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- EXTRACTION HISTORY --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>
                        {{ trans('mining-manager::moons.extraction_history') }}
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('mining-manager.moon.extractions', $extraction->structure_id) }}" class="btn btn-sm btn-info">
                            <i class="fas fa-list"></i> {{ trans('mining-manager::moons.view_all') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if(isset($history) && $history->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-dark table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Extraction Date</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th class="text-right" title="Value of the chunk when it became ready to mine">Value at Arrival</th>
                                        <th class="text-right">Actual Mined</th>
                                        <th class="text-center">Completion</th>
                                        <th>Ore Composition</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($history as $record)
                                    @php
                                        $histStart = \Carbon\Carbon::parse($record->extraction_start_time);
                                    @endphp
                                    <tr>
                                        <td>
                                            <i class="fas fa-calendar-alt text-info"></i>
                                            <span class="eve-time" data-eve-time="{{ $histStart->toIso8601String() }}">{{ $histStart->format('M d, Y') }} EVE</span>
                                            <br>
                                            <small class="text-muted"><span class="eve-countdown" data-target="{{ $histStart->toIso8601String() }}">{{ $histStart->diffForHumans() }}</span></small>
                                        </td>
                                        <td>
                                            <i class="fas fa-clock text-warning"></i>
                                            {{ $record->duration_days }} days
                                        </td>
                                        <td>
                                            @if($record->final_status === 'cancelled')
                                                <span class="badge badge-dark" title="Director cancelled this extraction before chunk arrival">
                                                    <i class="fas fa-ban"></i> Cancelled
                                                </span>
                                            @elseif($record->final_status === 'transferred')
                                                <span class="badge badge-dark" title="{{ trans('mining-manager::moons.handed_over_title') }}">
                                                    <i class="fas fa-exchange-alt"></i> {{ trans('mining-manager::moons.transferred') }}
                                                </span>
                                            @else
                                                <span class="badge badge-{{
                                                    $record->final_status === 'ready' ? 'success' :
                                                    ($record->final_status === 'expired' ? 'secondary' :
                                                    ($record->final_status === 'fractured' ? 'danger' : 'warning'))
                                                }}">
                                                    {{ ucfirst($record->final_status) }}
                                                </span>
                                            @endif
                                            @if($record->is_jackpot)
                                            <span class="badge badge-warning ml-1">
                                                <i class="fas fa-gem"></i> Jackpot
                                            </span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @php
                                                // Prefer arrival-time snapshot over "value at archive time"
                                                // Archive rows have estimated_value_at_arrival; live rows have estimated_value_pre_arrival
                                                // Backfilled rows may have neither (historical prices unrecoverable) → N/A
                                                $arrivalValue = $record->estimated_value_at_arrival
                                                    ?? $record->estimated_value_pre_arrival
                                                    ?? $record->final_estimated_value
                                                    ?? null;
                                            @endphp
                                            @if($arrivalValue)
                                                <span class="text-success font-weight-bold">
                                                    {{ number_format($arrivalValue, 0) }} ISK
                                                </span>
                                            @else
                                                <span class="text-muted" title="Historical price data unavailable">N/A</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @if($record->actual_mined_value)
                                                <span class="text-info font-weight-bold">
                                                    {{ number_format($record->actual_mined_value, 0) }} ISK
                                                </span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($record->completion_percentage > 0)
                                                <div class="mm-progress-wrap">
                                                    <div class="progress" style="height: 20px; min-width: 80px;">
                                                        <div class="progress-bar bg-{{ $record->completion_percentage >= 80 ? 'success' : ($record->completion_percentage >= 50 ? 'warning' : 'danger') }}"
                                                             style="width: {{ min($record->completion_percentage, 100) }}%"></div>
                                                    </div>
                                                    <span class="mm-pct-label">{{ number_format($record->completion_percentage, 1) }}%</span>
                                                </div>
                                                <small class="text-muted">{{ $record->total_miners }} miners</small>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($record->ore_composition)
                                                @php
                                                    $oreComp = is_string($record->ore_composition)
                                                        ? json_decode($record->ore_composition, true)
                                                        : $record->ore_composition;
                                                @endphp
                                                <button class="btn btn-xs btn-outline-info"
                                                        data-toggle="collapse"
                                                        data-target="#ore-details-{{ $record->id }}">
                                                    <i class="fas fa-eye"></i> View Ores
                                                </button>
                                                <div id="ore-details-{{ $record->id }}" class="collapse mt-2">
                                                    <table class="table table-sm table-bordered">
                                                        <thead>
                                                            <tr>
                                                                <th>Ore</th>
                                                                <th class="text-right">Quantity</th>
                                                                <th class="text-right">Value (Refined)</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($oreComp as $oreName => $oreData)
                                                            <tr>
                                                                <td>{{ $oreName }}</td>
                                                                <td class="text-right">{{ number_format($oreData['quantity'] ?? 0, 0) }}</td>
                                                                <td class="text-right text-success">{{ number_format($oreData['value'] ?? 0, 0) }} ISK</td>
                                                            </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @else
                                                <span class="text-muted">No data</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            No other extractions found for this structure.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

@push('javascript')
<script src="{{ asset('vendor/mining-manager/js/vendor/chart.min.js') }}"></script>
<script>
@if($extraction->ore_composition)
// Composition Chart
const ctx = document.getElementById('compositionChart');
const composition = @json($composition ?? []);

const labels = Object.keys(composition);
const data = labels.map(ore => composition[ore].percentage);
const backgroundColors = ['#e74c3c', '#3498db', '#2ecc71', '#f39c12', '#9b59b6', '#1abc9c', '#e67e22', '#34495e'];

new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: labels,
        datasets: [{
            data: data,
            backgroundColor: backgroundColors,
            borderColor: '#343a40',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    color: '#fff',
                    font: {
                        size: 12
                    }
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const label = context.label || '';
                        const value = context.parsed || 0;
                        return label + ': ' + value.toFixed(2) + '%';
                    }
                }
            }
        }
    }
});
@endif
</script>
@endpush

    </div>
</div>{{-- /.card-tabs --}}

</div>{{-- /.mining-manager-wrapper --}}
@endsection
