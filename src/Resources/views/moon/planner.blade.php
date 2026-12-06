@extends('web::layouts.grids.12')

@section('title', trans('mining-manager::menu.moon_planner'))
@section('page_header', trans('mining-manager::menu.moon_planner'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/mining-manager-dashboard.css') }}?v=11">
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/vendor/fullcalendar.min.css') }}">
<style>
    /* Event backgrounds must be set (not just a left border) or FullCalendar's
       default blue wins and the legend doesn't match what's on the grid. */
    .fc-event.mm-plan-auto   { background-color:#8e44ad !important; border-color:#6c3483 !important; color:#fff !important; }
    .fc-event.mm-plan-manual { background-color:#16a085 !important; border-color:#0e6655 !important; color:#fff !important; }
    .fc-event.mm-plan-actual { background-color:#5d6670 !important; border-color:#454b52 !important; color:#e9ecef !important; }
    /* Locked = set in-game / reconciled — dashed edge signals "can't edit here". */
    .fc-event.mm-plan-locked { border-style:dashed !important; cursor:not-allowed !important; }
    .fc-event.mm-plan-locked .fc-event-title { font-style:italic; }
    /* Scheduled off-plan — the in-game timer diverged from the plan. */
    .fc-event.mm-plan-mismatch { background-color:#c0392b !important; border-color:#922b21 !important; color:#fff !important; }
    /* A refinery's last planned pull, set in game or not. */
    .fc-event.mm-plan-final { background-color:#6e3b0b !important; border-color:#e67e22 !important; border-width:2px !important; color:#fff !important; }
    .moon-planner-page .mm-final-badge { background:#6e3b0b; color:#fff; border:1px solid #e67e22; }
    /* Not started in game in time. Still shown, so the gap it left is visible,
       but struck through so nobody reads it as a pull that is coming. */
    .fc-event.mm-plan-missed { background-color:#3b2626 !important; border-color:#e74c3c !important; color:#f5b7b1 !important; }
    .fc-event.mm-plan-missed .mm-cal-title { text-decoration:line-through; }

    /* ---- calendar polish ---- */
    .mm-planner-month { margin-bottom: 1rem; border:1px solid rgba(255,255,255,0.06); border-radius:8px; overflow:hidden; }
    .mm-planner-month .fc-col-header-cell { background: rgba(255,255,255,0.04); }
    .mm-planner-month .fc-col-header-cell-cushion { text-transform:uppercase; font-size:0.7rem; letter-spacing:0.04em; color:#9aa4b2; padding:6px 4px; }
    .mm-planner-month .fc-daygrid-day-number { font-size:0.75rem; color:#8a94a3; padding:4px 6px; }
    /* The same amber the extraction calendar uses. A 10% blue tint on a blue-grey
       grid was invisible, and today is the one cell you look for first. */
    .mm-planner-month .fc-day-today { background: rgba(243,156,18,0.15) !important; }
    .mm-planner-month .fc-day-today .fc-daygrid-day-number { color:#f39c12; font-weight:700; }
    .mm-planner-month .fc-event { border-radius:4px; padding:1px 4px; font-size:0.72rem; margin:1px 2px; box-shadow:0 1px 2px rgba(0,0,0,0.25); }
    .mm-planner-month .fc-event:hover { filter:brightness(1.12); }
    .mm-planner-month .fc-daygrid-event { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    /* One event reads left to right as time, moon tier, refinery. The badge is
       the same family as the Blueprints grid and the sidebar cards, so a rich
       moon looks the same everywhere it appears. */
    .mm-planner-month .mm-cal-event { display:flex; align-items:center; gap:4px; min-width:0; }
    .mm-planner-month .mm-cal-time { flex:none; font-weight:600; }
    .mm-planner-month .mm-cal-tier { flex:none; font-size:0.62rem; padding:1px 4px; line-height:1.25; }
    .mm-planner-month .mm-cal-title { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    /* Why a refinery cannot pull, on hover: yellow while it is still there and
       could change back, red once it is gone. Same mark as the Blueprints grid. */
    .moon-planner-page .mm-flag { display:inline-block; flex:none; width:1.1em; height:1.1em; line-height:1.1em; border-radius:50%; text-align:center; font-weight:700; cursor:help; }
    .moon-planner-page .mm-flag-warn { background:#ffc107; color:#212529; }
    .moon-planner-page .mm-flag-gone { background:#dc3545; color:#fff; box-shadow:0 0 0 1px #fff; }
    .mm-month-heading { display:flex; align-items:center; gap:8px; font-weight:600; color:#cfd6df; }
    .mm-month-heading .mm-month-pill { font-size:0.65rem; background:rgba(255,255,255,0.06); color:#9aa4b2; padding:1px 8px; border-radius:10px; }

    /* ---- dark tinted callouts ----
       Bootstrap's .alert-warning renders as a solid light amber panel, which
       on this dark theme leaves muted text and outline buttons unreadable
       (the documented low-contrast tinted-box + text-muted cascade bug).
       These are dark 12%-opacity tints with near-white text instead. */
    .mm-note { border-radius:6px; padding:12px 16px; margin-bottom:1rem; border:1px solid; border-left-width:4px; }
    .mm-note h6 { font-weight:700; margin-bottom:6px; color:#f9fafb; }
    .mm-note p, .mm-note li { color:#f3f4f6; }
    .mm-note strong { color:#ffffff; }
    .mm-note .mm-note-sub { color:#d1d5db; opacity:0.95; font-size:0.85em; }
    .mm-note-info { background:rgba(23,162,184,0.12); border-color:rgba(23,162,184,0.45); border-left-color:#17a2b8; }
    .mm-note-info .mm-note-icon { color:#4dd4e8; }
    .mm-note-warn { background:rgba(255,193,7,0.12); border-color:rgba(255,193,7,0.45); border-left-color:#ffc107; }
    .mm-note-warn h6 { color:#ffd75e; }
    .mm-note-warn .mm-note-icon { color:#ffc107; }
    .mm-note-warn ul { margin-bottom:0; padding-left:1.1rem; }
    .mm-note-missed { background:rgba(231,76,60,0.12); border-color:rgba(231,76,60,0.45); border-left-color:#e74c3c; }
    .mm-note-missed h6 { color:#f5b7b1; }
    .mm-note-missed .mm-note-icon { color:#e74c3c; }
    .mm-note-missed ul { margin-bottom:0; padding-left:1.1rem; }
    .mm-offset-badge { background:#ffc107; color:#1a1d24; font-weight:700; }
    /* High-contrast mismatch buttons: outline-secondary washes out on a tint. */
    .btn-mismatch-action { background:transparent; border:1px solid #ffc107; color:#ffd75e; }
    .btn-mismatch-action:hover { background:#ffc107; color:#1a1d24; }
    .mm-refinery-card { font-size: 0.85rem; }
    .mm-refinery-card .mm-proj { font-weight: 600; }
    .mm-conflict-row { padding: 6px 10px; border-radius: 4px; background: rgba(255,193,7,0.12); margin-bottom: 6px; }
</style>
@endpush

@section('full')
<div class="mining-manager-wrapper mining-dashboard moon-planner-page">

{{-- TAB NAVIGATION (the Moon Planner section) --}}
<div class="card card-dark card-tabs">
    <div class="card-header p-0 pt-1">
        @include('mining-manager::moon.partials._planning_tabs', ['active' => 'planner'])
    </div>
    <div class="card-body">

    @if(!$corporationId)
        <div class="mm-note mm-note-warn">
            <i class="fas fa-exclamation-triangle mm-note-icon"></i>
            <span style="color:#f3f4f6;">
                No <strong>Moon Owner Corporation</strong> is configured yet. Set one in
                <a href="{{ route('mining-manager.settings.index') }}#setup">Settings &rsaquo; Setup</a>
                so the planner knows which refineries to schedule.
            </span>
        </div>
    @else

    {{-- Toolbar --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-calendar-check text-primary"></i> Moon Extraction Planner</h4>
            <small class="text-muted">
                Stagger your refinery pulls so chunks don't clump. Minimum gap before a warning:
                <strong>{{ $minGapHours }}h</strong>.
                All times shown in <strong>EVE (UTC)</strong> — moons are set in EVE time in-game.
            </small>
        </div>
        <div class="btn-group">
            <button type="button" class="btn btn-sm btn-success" id="btn-add-pull">
                <i class="fas fa-plus"></i> Add Planned Pull
            </button>
            <form method="POST" action="{{ route('mining-manager.moon.planner.auto-fill') }}" class="d-inline ml-1" id="autofill-form">
                @csrf
                <input type="hidden" name="month" value="{{ $anchor->format('Y-m') }}">
                <input type="hidden" name="spread" value="1">
                <button type="submit" class="btn btn-sm btn-outline-primary"
                        title="Project each refinery's next pull across all three months and stagger to honour the gap">
                    <i class="fas fa-magic"></i> Auto-fill from History
                </button>
            </form>
            <button type="button" class="btn btn-sm btn-outline-primary ml-1" id="btn-plan-blueprint"
                    title="Lay a repeating pattern of pulls over the calendar from a date you choose">
                <i class="fas fa-drafting-compass"></i> Plan from Blueprint
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary ml-1" id="btn-next-pull-notices"
                    title="Send Next Extraction Planned again for every refinery whose chunk has arrived and has not been started since">
                <i class="fas fa-paper-plane"></i> Resend Next-Pull Notices
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary ml-1" id="btn-history"
                    title="Who changed what on the planner">
                <i class="fas fa-history"></i> History
            </button>
        </div>
    </div>

    {{-- EVE-time banner — moons are scheduled in EVE (UTC) in-game, so the
         planner works in the same clock the EVE structure scheduler uses. --}}
    <div class="mm-note mm-note-info d-flex align-items-center">
        <i class="fas fa-clock fa-lg mr-2 mm-note-icon"></i>
        <div>
            <strong>All times are EVE time (UTC).</strong>
            <span style="color:#f3f4f6;">
                This is the clock EVE's in-game structure scheduler uses when you set a moon drill —
                plan here in EVE time and the modal confirms your local time.
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('error') }}
        </div>
    @endif

    {{-- SCHEDULE-MISMATCH WARNINGS — a plan and the real in-game pull for the
         same moon are more than the tolerance apart. --}}
    @if(!empty($warnings))
        <div class="mm-note mm-note-warn">
            <h6><i class="fas fa-exclamation-triangle mm-note-icon"></i> Scheduling mismatches ({{ count($warnings) }})</h6>
            <div class="mm-note-sub mb-2">These moons are scheduled in-game at a materially different time than planned. Check whether the drill was fired on the wrong timer, then realign the plan to the in-game time or ignore the offset.</div>
            <ul style="font-size: 0.88em;">
                @foreach($warnings as $w)
                    <li class="mb-1">
                        <strong>{{ $w['moon_name'] }}</strong> ({{ $w['structure_name'] }}) —
                        planned <strong>{{ $w['planned'] }}</strong>, in-game <strong>{{ $w['actual'] }}</strong>
                        <span class="badge mm-offset-badge">{{ $w['offset_hours'] }}h off</span>
                        <button type="button" class="btn btn-xs ml-1 btn-mismatch-action"
                                data-action="realign"
                                data-plan-id="{{ $w['plan_id'] }}"
                                data-label="{{ $w['moon_name'] }} ({{ $w['structure_name'] }})"
                                data-planned="{{ $w['planned'] }}"
                                data-actual="{{ $w['actual'] }}"
                                title="Move this plan to the in-game time">
                            <i class="fas fa-clock"></i> Realign
                        </button>
                        <button type="button" class="btn btn-xs ml-1 btn-mismatch-action"
                                data-action="ignore"
                                data-plan-id="{{ $w['plan_id'] }}"
                                data-label="{{ $w['moon_name'] }} ({{ $w['structure_name'] }})"
                                data-planned="{{ $w['planned'] }}"
                                data-actual="{{ $w['actual'] }}"
                                title="Keep the plan's time and clear this warning">
                            <i class="fas fa-check"></i> Ignore
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Planned pulls nobody started in game in time, while their arrival
         is still ahead. The calendar keeps every one, marked. --}}
    @if(!empty($missedPulls))
        <div class="mm-note mm-note-missed">
            <h6><i class="fas fa-times-circle mm-note-icon"></i> Missed pulls ({{ count($missedPulls) }})</h6>
            <div class="mm-note-sub mb-2">Nobody started these in game in time. An extraction takes at least {{ \MiningManager\Services\Moon\MoonPlannerService::MIN_EXTRACTION_DAYS }} days, so they can no longer arrive as planned. They stay on the calendar, marked as missed. Set each moon for its next planned pull instead.</div>
            <ul style="font-size: 0.88em;">
                @foreach($missedPulls as $m)
                    <li class="mb-1">
                        <strong>{{ $m['moon_name'] }}</strong> ({{ $m['structure_name'] }}):
                        planned <strong>{{ $m['planned'] }}</strong>{{ $m['was_final'] ? ' (final pull)' : '' }},
                        had to be started by {{ $m['deadline'] }}.
                        @if($m['next_running'])
                            Next: <strong>{{ $m['next'] }}</strong>{{ $m['next_is_final'] ? ' (final pull)' : '' }}, already running in game.
                        @elseif($m['running'])
                            A drill is already running in game on another timer, chunk due <strong>{{ $m['running'] }}</strong>, so check the planner.
                            @if($m['next'])
                                Next planned: <strong>{{ $m['next'] }}</strong>{{ $m['next_is_final'] ? ' (final pull)' : '' }}, start it by {{ $m['next_start_by'] }}.
                            @endif
                        @elseif($m['next'])
                            Next: <strong>{{ $m['next'] }}</strong>{{ $m['next_is_final'] ? ' (final pull)' : '' }}, start it by {{ $m['next_start_by'] }}.
                        @else
                            Nothing else is planned: plan its next pull.
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Pulls on one refinery closer together than an extraction allows,
         however they got onto the calendar. --}}
    @if(!empty($tightPairs))
        <div class="mm-note mm-note-warn">
            <h6><i class="fas fa-exclamation-triangle mm-note-icon"></i> Pulls too close together ({{ count($tightPairs) }})</h6>
            <div class="mm-note-sub mb-2">These refineries have pulls less than {{ $spacingLabel }} apart. An extraction takes at least 6 days, and the next one can only be started once the chunk is in, so one pull of each pair is unlikely to happen as planned. Move one of them, or leave it if the timing really works.</div>
            <ul style="font-size: 0.88em;">
                @foreach($tightPairs as $pair)
                    <li class="mb-1">
                        @if(!empty($pair['moon_name']))
                            <strong>{{ $pair['moon_name'] }}</strong> ({{ $pair['structure_name'] }}):
                        @else
                            <strong>{{ $pair['structure_name'] }}</strong>:
                        @endif
                        {{ $pair['first'] }}, then {{ $pair['second'] }}
                        <span class="badge mm-offset-badge">{{ $pair['gap'] }} apart</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        {{-- CALENDAR --}}
        <div class="col-lg-9">
            <div class="card">
                <div class="card-body">
                    <div class="mm-status-legend mb-2">
                        <div class="mm-status-legend-item"><div class="mm-status-legend-color" style="background:#8e44ad"></div> Planned (auto)</div>
                        <div class="mm-status-legend-item"><div class="mm-status-legend-color" style="background:#16a085"></div> Planned (manual)</div>
                        <div class="mm-status-legend-item"><div class="mm-status-legend-color" style="background:#5d6670"></div> <i class="fas fa-lock" style="font-size:0.75em;"></i> Actual / extracting (locked)</div>
                        <div class="mm-status-legend-item"><div class="mm-status-legend-color" style="background:#d9534f"></div> <i class="fas fa-exclamation-triangle" style="font-size:0.75em;"></i> Scheduled off-plan</div>
                        <div class="mm-status-legend-item"><div class="mm-status-legend-color" style="background:#3b2626; border:1px solid #e74c3c;"></div> <i class="fas fa-times-circle" style="font-size:0.75em;"></i> Missed (not started in time)</div>
                    </div>

                    {{-- 3-month window nav (EVE/UTC) --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="btn-group">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('mining-manager.moon.planner', ['month' => $anchor->copy()->subMonth()->format('Y-m')]) }}">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('mining-manager.moon.planner') }}">Today</a>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('mining-manager.moon.planner', ['month' => $anchor->copy()->addMonth()->format('Y-m')]) }}">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                        <strong>{{ $months[0]->format('M Y') }} – {{ $months[2]->format('M Y') }} <span class="text-muted">(EVE / UTC)</span></strong>
                    </div>

                    @foreach($months as $m)
                        <h5 class="mt-3 mb-2 mm-month-heading">
                            <i class="fas fa-calendar-day text-primary"></i> {{ $m->format('F Y') }}
                            @if($m->isSameMonth(\Carbon\Carbon::now()))
                                <span class="mm-month-pill">current</span>
                            @endif
                        </h5>
                        <div class="mm-planner-month" data-month="{{ $m->format('Y-m-d') }}"></div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- REFINERIES SIDEBAR --}}
        <div class="col-lg-3">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-industry"></i> Refineries</h3>
                    <div class="card-tools"><span class="badge badge-primary">{{ count($refinerySummaries) }}</span></div>
                </div>
                <div class="card-body p-2" style="max-height: 640px; overflow-y: auto;">
                    @forelse($refinerySummaries as $r)
                        <div class="mm-sidebar-item mm-refinery-card mb-2">
                            <div class="mm-structure-name d-flex justify-content-between align-items-start">
                                <span>
                                    <i class="fas fa-building text-primary"></i> {{ $r['structure_name'] }}
                                    @if(!empty($refineryFlags[$r['structure_id']]))
                                        @php $flag = $refineryFlags[$r['structure_id']]; @endphp
                                        <span class="mm-flag {{ $flag === 'gone' ? 'mm-flag-gone' : 'mm-flag-warn' }}"
                                              title="{{ \MiningManager\Services\Moon\RefineryService::FLAG_LABELS[$flag] ?? '' }}">!</span>
                                    @endif
                                </span>
                                @if(!empty($r['rarity']))
                                    <span class="badge ml-1 {{ \MiningManager\Services\Moon\MoonOreHelper::rarityBadgeClass($r['rarity']) }}"
                                          title="Highest ore tier on this moon">{{ $r['rarity'] }}</span>
                                @endif
                            </div>
                            @if($r['moon_name'])
                                <div class="text-muted" style="font-size: 0.8em;">
                                    <i class="fas fa-moon"></i> {{ $r['moon_name'] }}
                                </div>
                            @endif

                            {{-- A refinery whose last pull is planned shows that instead of
                                 its coverage, and cannot be planned until it is resumed. --}}
                            @php $final = $finalPulls[$r['structure_id']] ?? null; @endphp

                            {{-- Coverage: how many upcoming pulls are planned (0 = skipped). --}}
                            @if($final)
                                <div class="mt-1">
                                    <span class="badge mm-final-badge" title="The last pull planned for this refinery">
                                        &#127937; {{ $final['arrived'] ? 'Final pull done' : 'Final pull' }}: {{ $final['when'] }}
                                    </span>
                                    @if($final['restarted'])
                                        <span class="mm-flag mm-flag-warn" title="An extraction was started after the final pull, due {{ $final['restarted'] }}">!</span>
                                    @endif
                                </div>
                            @elseif($r['future_plan_count'] === 0)
                                <div class="mt-1"><span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i> Not planned</span></div>
                            @elseif($r['future_plan_count'] === 1)
                                <div class="mt-1"><span class="badge badge-info">Planned 1&times;</span></div>
                            @else
                                <div class="mt-1"><span class="badge badge-success">Planned {{ $r['future_plan_count'] }}&times;</span></div>
                            @endif

                            @if($final)
                                <button type="button" class="btn btn-xs btn-outline-warning mt-1 btn-resume-refinery"
                                        data-structure-id="{{ $r['structure_id'] }}"
                                        data-structure-name="{{ $r['structure_name'] }}">
                                    <i class="fas fa-play"></i> Resume normal operations
                                </button>
                            @elseif($r['has_history'])
                                <div style="font-size: 0.8em;">
                                    <i class="fas fa-history text-muted"></i>
                                    Cadence ~{{ $r['cadence_days'] }}d ({{ $r['arrival_count'] }} arrivals)
                                </div>
                                <div class="mm-proj" style="font-size: 0.8em;">
                                    <i class="fas fa-arrow-right text-success"></i>
                                    Next: {{ $r['projected_next'] ?? '—' }}
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-success mt-1 btn-plan-refinery"
                                        data-structure-id="{{ $r['structure_id'] }}"
                                        data-moon-id="{{ $r['moon_id'] }}"
                                        data-structure-name="{{ $r['structure_name'] }}"
                                        data-projected="{{ $r['projected_iso'] }}">
                                    <i class="fas fa-plus"></i> Plan this pull
                                </button>
                            @else
                                <div class="text-muted" style="font-size: 0.8em;">
                                    <i class="fas fa-question-circle"></i>
                                    Not enough history (need 2+ arrivals) — place manually.
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-secondary mt-1 btn-plan-refinery"
                                        data-structure-id="{{ $r['structure_id'] }}"
                                        data-moon-id="{{ $r['moon_id'] }}"
                                        data-structure-name="{{ $r['structure_name'] }}"
                                        data-projected="">
                                    <i class="fas fa-plus"></i> Plan manually
                                </button>
                            @endif
                        </div>
                    @empty
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-industry fa-2x mb-2"></i>
                            <p class="mb-0">No Athanor or Tatara with a moon drill fitted found for this corporation.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card card-dark mt-3">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-globe"></i>
                {{ ($valueProjection['split'] ?? true) ? 'Value by timezone' : 'Value of the pulls' }}
                <small class="text-muted ml-1">{{ $anchor->format('F') }} to {{ $anchor->copy()->addMonths(2)->format('F Y') }}</small>
            </h3>
        </div>
        <div class="card-body">
            @if($valueProjection === null)
                <p class="text-muted mb-0">Could not work out the values for these months. The log has the reason.</p>
            @else
                <p class="small text-muted">
                    Every pull on the calendar, planned, running or arrived, counted on the EVE day its chunk
                    {{ $valueProjection['split'] ? 'arrives and in the timezone that arrival falls in.' : 'arrives.' }}
                    A planned pull is valued from its moon scan for the time it gets to run, with the refinery's yield rig;
                    a moon with no scan falls back to that refinery's last real chunk. Running and arrived pulls use their own chunk.
                    @if($valueProjection['split'])
                        The timezones are set in
                        <a href="{{ route('mining-manager.settings.index') }}#features">Settings &rsaquo; Features</a>.
                    @endif
                </p>
                <div class="mm-value-view" id="mm-value-projection"></div>
            @endif
        </div>
    </div>

    @endif

    </div>
</div>{{-- /.card-tabs --}}
</div>{{-- /.mining-manager-wrapper --}}

{{-- ADD / EDIT MODAL --}}
<div class="modal fade" id="planModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-calendar-plus"></i> <span id="planModalTitle">Plan Pull</span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="plan-id" value="">
                <div class="form-group" id="refinery-select-group">
                    <label>Refinery</label>
                    <select class="form-control" id="plan-structure-id"></select>
                </div>
                <div class="form-group">
                    <label>Planned arrival <span class="badge badge-info">EVE / UTC</span></label>
                    <input type="datetime-local" class="form-control" id="plan-arrival">
                    <small class="form-text text-muted">
                        Enter the time in <strong>EVE (UTC)</strong> — the same time you set the drill to in-game.
                        <span id="plan-local-confirm"></span>
                    </small>
                </div>
                <div class="form-group">
                    <label>Notes <small class="text-muted">(optional)</small></label>
                    <input type="text" class="form-control" id="plan-notes" maxlength="500" placeholder="e.g. shifted to Tuesday for evening fleet">
                </div>
                <div id="plan-final-note" class="alert alert-warning py-2 mb-2" style="display:none;">
                    &#127937; This is this refinery's final pull. Nothing can be planned after it.
                    <a href="#" class="alert-link link-resume-final">Resume normal operations</a>
                </div>
                <div id="plan-error" class="text-danger" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger mr-auto" id="btn-delete-plan" style="display:none;">
                    <i class="fas fa-trash"></i> Remove
                </button>
                <button type="button" class="btn btn-outline-warning btn-mark-final" id="btn-mark-final" style="display:none;">
                    &#127937; Mark as final pull
                </button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="btn-save-plan"><i class="fas fa-save"></i> Save</button>
            </div>
        </div>
    </div>
</div>

{{-- CONFLICT CONFIRM MODAL --}}
<div class="modal fade" id="conflictModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Arrivals too close together</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="conflict-gap-block">
                    <p>This pull lands within the <strong id="conflict-gap"></strong>-hour minimum gap of:</p>
                    <div id="conflict-list"></div>
                    <p class="text-muted"><small>Chunks not mined promptly can be wasted.</small></p>
                </div>
                <div id="conflict-spacing-block">
                    <p>
                        It is less than <strong id="conflict-spacing"></strong> from another pull on this refinery.
                        An extraction takes at least 6 days, and the next one can only be started once the chunk is in:
                    </p>
                    <div id="conflict-spacing-list" class="mb-3"></div>
                </div>
                <p class="text-muted mb-0"><small>Plan it this way anyway?</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Pick another time</button>
                <button type="button" class="btn btn-warning" id="btn-confirm-conflict">
                    <i class="fas fa-check"></i> Plan anyway
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MARK A FINAL PULL: lists what planned after it would be taken off. --}}
<div class="modal fade" id="finalModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">&#127937; Mark as this refinery's final pull</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p>These pulls are planned after it for <strong id="final-structure"></strong>, and will be removed from the planner:</p>
                <ul id="final-later" class="mb-2"></ul>
                <p class="mb-0 small">
                    After its last chunk arrives, the planner stops reminding anyone to plan or restart this refinery.
                    Arrival, fracture, jackpot and unstable alerts carry on as usual.
                </p>
                <div id="final-error" class="text-danger mt-2" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="btn-confirm-final">&#127937; Remove them and mark it final</button>
            </div>
        </div>
    </div>
</div>

{{-- RESUME A REFINERY whose last pull was marked final. --}}
<div class="modal fade" id="resumeModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-play text-success"></i> Resume normal operations?</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Is <strong id="resume-structure"></strong> carrying on after all?</p>
                <p class="mb-0 small">
                    Its final mark is cleared, so it can be planned again and the planner reminders start again.
                    Pulls that were removed when it was marked are not brought back.
                </p>
                <div id="resume-error" class="text-danger mt-2" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="btn-confirm-resume"><i class="fas fa-play"></i> Resume</button>
            </div>
        </div>
    </div>
</div>

{{-- LOCKED-ENTRY INFO MODAL --}}
<div class="modal fade" id="lockedModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-lock text-muted"></i> Set in-game — can't be changed here</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="locked-body"></div>
                <div id="locked-final-note" class="alert alert-warning py-2 mt-2 mb-0" style="display:none;">
                    &#127937; This is this refinery's final pull. Nothing can be planned after it.
                    <a href="#" class="alert-link link-resume-final">Resume normal operations</a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-warning mr-auto btn-mark-final" id="btn-mark-final-locked" style="display:none;">
                    &#127937; Mark as final pull
                </button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- SETTLE A SCHEDULING MISMATCH. Realign and Ignore share it: both need a
     reason, which goes into the planner history with who gave it. --}}
<div class="modal fade" id="mismatchModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle text-warning"></i> <span id="mismatch-title"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p id="mismatch-summary" class="mb-2"></p>
                <p id="mismatch-effect" class="text-muted small"></p>
                <div class="form-group mb-0">
                    <label for="mismatch-reason">Reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="mismatch-reason" rows="2" maxlength="300"
                              placeholder="e.g. fired early to beat downtime"></textarea>
                    <small class="form-text text-muted">Saved to the planner history with your name.</small>
                </div>
                <div id="mismatch-error" class="text-danger mt-2" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="btn-mismatch-confirm"></button>
            </div>
        </div>
    </div>
</div>

{{-- CHANGE-HISTORY MODAL --}}
<div class="modal fade" id="historyModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-history"></i> Planner change history</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="history-body">
                    <div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Loading…</div>
                </div>
            </div>
            <div class="modal-footer">
                <small class="text-muted mr-auto">Most recent 100 changes. Times shown in your local zone.</small>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="noticesModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-paper-plane"></i> Resend next-pull notices</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    Next Extraction Planned goes out again, one message each, for every refinery whose chunk has
                    arrived and has not been started since, to the webhooks that take it. A pull planned more than
                    {{ \MiningManager\Services\Moon\MoonPlannerService::MAX_EXTRACTION_DAYS }} days ahead says from
                    when it can be started.
                </p>
                <div id="notices-summary"></div>
                <div id="notices-body"></div>
            </div>
            <div class="modal-footer">
                <small class="text-muted mr-auto">Times in EVE (UTC), as the messages print them.</small>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="btn-send-notices" disabled>
                    <i class="fas fa-paper-plane"></i> <span>Send</span>
                </button>
            </div>
        </div>
    </div>
</div>
@include('mining-manager::moon.partials._value_view')
@include('mining-manager::moon.partials._blueprint_apply', ['blueprints' => $blueprintList ?? []])

<div class="modal fade" id="noBlueprintModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content bg-dark text-light">
            <div class="modal-header">
                <h5 class="modal-title text-danger"><i class="fas fa-exclamation-triangle"></i> No blueprint yet</h5>
                <button type="button" class="close text-light" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="mm-note mm-note-warn mb-0">
                    <p class="mb-2">
                        A blueprint is the repeating pattern you plan from: which refinery, which weekday,
                        what EVE time, over one to eight weeks. There are none saved yet, so there is
                        nothing to lay over the calendar.
                    </p>
                    <p class="mb-0">Build one on the <strong>Blueprints</strong> tab, then come back here.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                <a class="btn btn-sm btn-success" href="{{ route('mining-manager.moon.blueprints') }}">
                    <i class="fas fa-drafting-compass"></i> Create a blueprint
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('javascript')
<script src="{{ asset('vendor/mining-manager/js/vendor/fullcalendar.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF = $('meta[name="csrf-token"]').attr('content');
    const calendarData = @json($calendar ?? []);
    const refineries = @json($refinerySummaries ?? []);
    const refineryFlags = @json((object) ($refineryFlags ?? []));
    const FLAG_LABELS = @json(\MiningManager\Services\Moon\RefineryService::FLAG_LABELS);
    const FINALS = @json((object) ($finalPulls ?? []));
    const TIGHT = @json((object) ($tightMarks ?? []));
    const minGap = {{ $minGapHours }};
    const routes = {
        store: '{{ route('mining-manager.moon.planner.store') }}',
        update: '{{ url('mining-manager/moon/planner') }}',
        destroy: '{{ url('mining-manager/moon/planner') }}',
        checkConflicts: '{{ route('mining-manager.moon.planner.check-conflicts') }}',
        history: '{{ route('mining-manager.moon.planner.history') }}',
        base: '{{ url('mining-manager/moon/planner') }}',
        final: '{{ route('mining-manager.moon.planner.final') }}',
        resume: '{{ route('mining-manager.moon.planner.resume') }}',
        nextPullNotices: '{{ route('mining-manager.moon.planner.next-pull-notices') }}',
        sendNextPullNotices: '{{ route('mining-manager.moon.planner.next-pull-notices.send') }}',
    };

    // Settle a scheduling mismatch: move the plan to the in-game time, or keep
    // it and ignore the offset. Either way a reason is required.
    const MISMATCH_ACTIONS = {
        realign: {
            title: 'Realign the plan to the in-game time',
            effect: 'The plan moves to the in-game time. Later planned pulls for this refinery stay where they are.',
            button: '<i class="fas fa-clock"></i> Realign',
            path: 'realign',
        },
        ignore: {
            title: 'Keep the plan and ignore the offset',
            effect: 'The plan keeps its time, the pull is recorded as having gone ahead off-plan, and the warning clears. Later planned pulls for this refinery stay where they are.',
            button: '<i class="fas fa-check"></i> Ignore offset',
            path: 'ignore-offset',
        },
    };
    let pendingMismatch = null;

    $('.btn-mismatch-action').on('click', function () {
        const $btn = $(this);
        const action = MISMATCH_ACTIONS[$btn.data('action')];
        if (!action) return;

        pendingMismatch = { planId: $btn.data('plan-id'), action: action };
        $('#mismatch-title').text(action.title);
        $('#mismatch-summary').text($btn.data('label') + ': planned ' + $btn.data('planned') + ', in-game ' + $btn.data('actual') + '.');
        $('#mismatch-effect').text(action.effect);
        $('#mismatch-reason').val('');
        $('#mismatch-error').hide().text('');
        $('#btn-mismatch-confirm').html(action.button).prop('disabled', false);
        $('#mismatchModal').appendTo('body').modal('show');
    });

    $('#btn-mismatch-confirm').on('click', function () {
        if (!pendingMismatch) return;

        const reason = $('#mismatch-reason').val().trim();
        if (!reason) {
            $('#mismatch-error').show().text('Give a reason. It is saved to the planner history.');
            return;
        }

        const $btn = $(this).prop('disabled', true);
        $.ajax({
            url: routes.base + '/' + pendingMismatch.planId + '/' + pendingMismatch.action.path,
            method: 'POST',
            data: { _token: CSRF, reason: reason },
        }).done(() => window.location.reload())
          .fail(xhr => {
              $btn.prop('disabled', false);
              $('#mismatch-error').show().text(failureText(xhr, 'Could not save that.'));
          });
    });

    const RARITY_CLASS = { R4: 'badge-r4', R8: 'badge-r8', R16: 'badge-r16', R32: 'badge-r32', R64: 'badge-r64' };

    // The tier of each refinery's moon is already on the page for the sidebar
    // cards, so the calendar costs nothing extra to label. A refinery the corp
    // no longer owns is not in that list and simply goes unbadged.
    const rarityByStructure = {};
    refineries.forEach(r => { if (r.rarity) { rarityByStructure[r.structure_id] = r.rarity; } });

    // ---- Build FullCalendar events from the day-grouped payload ----
    const events = [];
    for (const [day, entries] of Object.entries(calendarData)) {
        entries.forEach(e => {
            if (e.kind === 'plan') {
                // A plan reconciled to a live extraction is locked — it's a
                // record of reality now, not an editable intent. So is a
                // missed one: the record that it did not happen.
                const locked = e.status === 'confirmed' || e.missed;
                let cls = e.source === 'auto' ? 'mm-plan-auto' : 'mm-plan-manual';
                if (e.missed) cls = 'mm-plan-missed';
                if (locked) cls += ' mm-plan-locked';
                if (e.final) cls += ' mm-plan-final';
                events.push({
                    id: 'plan-' + e.id,
                    title: (e.final ? '🏁 ' : '') + (e.missed ? '❌ ' : (locked ? '🔒 ' : '')) + (e.structure_name || 'Refinery'),
                    start: e.iso,
                    className: cls,
                    extendedProps: { type: 'plan', raw: e, locked: locked, missed: !!e.missed },
                });
            } else {
                // Actual extraction — set in-game, can't be changed here.
                // A mismatch flag means the in-game timer diverged from a plan.
                let cls = 'mm-plan-actual mm-plan-locked';
                if (e.mismatch) cls = 'mm-plan-mismatch mm-plan-locked';
                if (e.final) cls += ' mm-plan-final';
                events.push({
                    id: 'actual-' + e.id,
                    title: (e.final ? '🏁 ' : '') + (e.mismatch ? '⚠ ' : '🔒 ') + (e.structure_name || 'Refinery'),
                    start: e.iso,
                    className: cls,
                    extendedProps: { type: 'actual', raw: e, locked: true, mismatch: !!e.mismatch },
                });
            }
        });
    }

    function renderEvent(arg) {
        const raw = arg.event.extendedProps.raw || {};
        const wrap = document.createElement('div');
        wrap.className = 'mm-cal-event';
        wrap.title = raw.structure_name + (raw.moon_name ? ' (' + raw.moon_name + ')' : '');

        // Marked on every plan, and on a real pull still to come. A pull
        // already done is history, whatever became of the refinery since. A
        // plan too close to another pull on its refinery shares the mark.
        const flag = refineryFlags[raw.structure_id];
        const upcoming = arg.event.start && arg.event.start.getTime() > Date.now();
        const flagged = flag && (arg.event.extendedProps.type === 'plan' || (!raw.archived && upcoming));
        const tight = arg.event.extendedProps.type === 'plan' ? TIGHT[raw.id] : null;
        if (flagged || tight) {
            const mark = document.createElement('span');
            mark.className = 'mm-flag ' + (flagged && flag === 'gone' ? 'mm-flag-gone' : 'mm-flag-warn');
            mark.title = [flagged ? (FLAG_LABELS[flag] || '') : '', tight || ''].filter(Boolean).join('\n');
            mark.textContent = '!';
            wrap.appendChild(mark);
        }

        if (arg.timeText) {
            const time = document.createElement('span');
            time.className = 'mm-cal-time';
            time.textContent = arg.timeText;
            wrap.appendChild(time);
        }

        const tier = rarityByStructure[raw.structure_id];
        if (tier) {
            const badge = document.createElement('span');
            badge.className = 'badge mm-cal-tier ' + (RARITY_CLASS[tier] || 'badge-secondary');
            badge.textContent = tier;
            wrap.appendChild(badge);
        }

        const title = document.createElement('span');
        title.className = 'mm-cal-title';
        title.textContent = arg.event.title;
        wrap.appendChild(title);

        return { domNodes: [wrap] };
    }

    function onEventClick(info) {
        info.jsEvent.preventDefault();
        const p = info.event.extendedProps;
        // Locked entries (live/completed extractions + reconciled plans) are
        // set in-game — explain why they can't be edited instead of doing nothing.
        if (p.type === 'actual' || p.locked) {
            showLockedInfo(p.raw, p.mismatch ? 'mismatch' : (p.missed ? 'missed' : (p.type === 'actual' ? 'actual' : 'confirmed')));
            return;
        }
        openEditModal(p.raw);
    }

    // Render one dayGridMonth per visible month. timeZone:'UTC' makes every
    // event time render in EVE time (what moons are set to in-game) rather
    // than the browser's local zone.
    document.querySelectorAll('.mm-planner-month').forEach(function (el) {
        const cal = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            initialDate: el.dataset.month,
            timeZone: 'UTC',
            headerToolbar: false,
            events: events,
            firstDay: 1,
            showNonCurrentDates: false,
            fixedWeekCount: false,
            height: 'auto',
            eventDisplay: 'block',
            dayMaxEvents: 4,
            eventContent: renderEvent,
            eventClick: onEventClick,
        });
        cal.render();
    });

    // ---- Modal helpers ----
    function fillRefinerySelect(selectedId) {
        const $sel = $('#plan-structure-id').empty();
        // By system, then by name inside it. The cards down the side are in
        // attention order, which is no use when you are hunting for one rig in
        // a list. A refinery whose system we don't know sorts to the bottom.
        const ordered = refineries.slice().sort((a, b) => {
            const keyA = (a.system_name || '￿') + ' ' + (a.structure_name || '');
            const keyB = (b.system_name || '￿') + ' ' + (b.structure_name || '');
            return keyA.localeCompare(keyB, undefined, { numeric: true, sensitivity: 'base' });
        });
        ordered.forEach(r => {
            const label = r.structure_name + (r.moon_name ? ' — ' + r.moon_name : '');
            $sel.append($('<option>').val(r.structure_id).text(label));
        });
        if (selectedId) $sel.val(selectedId);
    }

    // Convert an ISO string to the value a datetime-local input expects (UTC, no seconds).
    function isoToLocalInput(iso) {
        if (!iso) return '';
        const d = new Date(iso);
        return d.getUTCFullYear() + '-' +
            String(d.getUTCMonth() + 1).padStart(2, '0') + '-' +
            String(d.getUTCDate()).padStart(2, '0') + 'T' +
            String(d.getUTCHours()).padStart(2, '0') + ':' +
            String(d.getUTCMinutes()).padStart(2, '0');
    }

    // datetime-local value (treated as UTC) → ISO string for the server.
    function inputToIso(val) {
        if (!val) return null;
        return val + ':00Z';
    }

    // Live "that's HH:MM your local time" confirmation under the EVE input.
    function updateLocalConfirm() {
        const val = $('#plan-arrival').val();
        if (!val) { $('#plan-local-confirm').text(''); return; }
        try {
            const d = new Date(val + ':00Z');
            $('#plan-local-confirm').html(
                '<br><i class="fas fa-user-clock"></i> That\'s <strong>' +
                d.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }) +
                '</strong> your local time.'
            );
        } catch (e) { $('#plan-local-confirm').text(''); }
    }
    $(document).on('input change', '#plan-arrival', updateLocalConfirm);

    function openAddModal(structureId, projectedIso) {
        $('#btn-mark-final, #plan-final-note').hide();
        editingPlan = null;
        $('#planModalTitle').text('Plan Pull');
        $('#plan-id').val('');
        $('#refinery-select-group').show();
        fillRefinerySelect(structureId);
        $('#plan-arrival').val(isoToLocalInput(projectedIso) || isoToLocalInput(new Date().toISOString()));
        $('#plan-notes').val('');
        $('#btn-delete-plan').hide();
        $('#plan-error').hide().text('');
        updateLocalConfirm();
        $('#planModal').appendTo('body').modal('show');
    }

    // The pull the modal is open on, kept so a save or a delete can offer to
    // carry to the rest of its blueprint.
    let editingPlan = null;

    function openEditModal(raw) {
        editingPlan = raw;
        $('#planModalTitle').text('Edit Planned Pull');
        $('#plan-id').val(raw.id);
        $('#refinery-select-group').hide();
        fillRefinerySelect(raw.structure_id);
        $('#plan-arrival').val(isoToLocalInput(raw.iso));
        $('#plan-notes').val(raw.notes || '');
        $('#btn-delete-plan').show().data('id', raw.id);
        $('#btn-mark-final').toggle(!raw.final).data('target', { plan_id: raw.id, structure_id: raw.structure_id, structure_name: raw.structure_name });
        $('#plan-final-note').toggle(!!raw.final).find('.link-resume-final').data('target', { structure_id: raw.structure_id, structure_name: raw.structure_name });
        $('#plan-error').hide().text('');
        updateLocalConfirm();
        $('#planModal').appendTo('body').modal('show');
    }

    // Render an ISO instant in the browser's local zone (confirmation only).
    function localFromIso(iso) {
        if (!iso) return '';
        try { return new Date(iso).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }); }
        catch (e) { return ''; }
    }

    // Explain why a locked entry can't be edited from the planner.
    function showLockedInfo(raw, kind) {
        // Structure names are player-set, so they go in as text.
        const moon = $('<div>').text(raw.moon_name || ('Moon ' + (raw.moon_id || ''))).html();
        const structure = $('<div>').text(raw.structure_name || 'Refinery').html();
        const when = raw.iso ? new Date(raw.iso) : null;
        const eveStr = when
            ? when.getUTCFullYear() + '-' + String(when.getUTCMonth() + 1).padStart(2, '0') + '-' +
              String(when.getUTCDate()).padStart(2, '0') + ' ' +
              String(when.getUTCHours()).padStart(2, '0') + ':' + String(when.getUTCMinutes()).padStart(2, '0') + ' EVE'
            : '';
        const localStr = localFromIso(raw.iso);
        let lead;
        if (kind === 'mismatch') {
            lead = '⚠️ This extraction is scheduled in-game at a <strong>different time than planned</strong>. Check whether the drill was fired on the wrong timer — the in-game time below is what EVE will actually run. Realign or ignore it from the banner at the top of the page.';
        } else if (kind === 'actual') {
            lead = 'This is a <strong>live / completed extraction</strong> — it was set in-game and reflects what EVE actually scheduled.';
        } else if (kind === 'missed') {
            lead = '❌ This pull was <strong>not started in game in time</strong>. It had to be started by ' + $('<div>').text(raw.start_deadline || '').html() +
                ', since an extraction takes at least {{ \MiningManager\Services\Moon\MoonPlannerService::MIN_EXTRACTION_DAYS }} days. It stays on the calendar as a record of the missed pull. Set the moon for the refinery\'s next planned pull instead, or plan a new one.';
        } else {
            lead = 'This planned pull has been <strong>confirmed against a real extraction</strong>, so it now records what actually happened.';
        }
        $('#locked-body').html(
            lead + ' It can\'t be moved or removed from the planner.' +
            '<div class="mt-2"><i class="fas fa-moon text-info"></i> ' + moon + '<br>' +
            '<i class="fas fa-building text-primary"></i> ' + structure +
            (eveStr ? '<br><i class="fas fa-clock"></i> ' + eveStr : '') +
            (localStr ? '<br><small class="text-muted"><i class="fas fa-user-clock"></i> ' + localStr + ' your time</small>' : '') +
            '</div>'
        );
        // A missed pull cannot be anyone's last.
        const target = kind === 'missed'
            ? null
            : (kind === 'confirmed'
                ? { plan_id: raw.id }
                : (raw.archived ? null : { extraction_id: raw.id }));
        if (target) {
            Object.assign(target, { structure_id: raw.structure_id, structure_name: structure });
        }
        $('#btn-mark-final-locked').toggle(!!target && !raw.final).data('target', target);
        $('#locked-final-note').toggle(!!raw.final).find('.link-resume-final').data('target', { structure_id: raw.structure_id, structure_name: structure });
        $('#lockedModal').appendTo('body').modal('show');
    }

    $('#btn-add-pull').on('click', () => openAddModal(null, null));

    // Plan from a blueprint without leaving the calendar. With none saved, say
    // so and offer the way to make one rather than opening an empty dialog.
    $('#btn-plan-blueprint').on('click', function () {
        if (BlueprintApply.count() === 0) {
            $('#noBlueprintModal')
                .appendTo('body')
                .addClass('mining-manager-wrapper mining-dashboard moon-planner-page')
                .modal('show');
            return;
        }
        BlueprintApply.open(null);
    });
    $('.btn-plan-refinery').on('click', function () {
        openAddModal($(this).data('structure-id'), $(this).data('projected') || null);
    });

    // ---- Change history ----
    const ACTION_META = {
        created:    { icon: 'fa-plus-circle text-success',   label: 'created' },
        moved:      { icon: 'fa-arrows-alt-h text-info',     label: 'moved' },
        deleted:    { icon: 'fa-trash text-danger',          label: 'removed' },
        autofilled: { icon: 'fa-magic text-primary',         label: 'auto-filled' },
        realigned:  { icon: 'fa-clock text-warning',         label: 'realigned to in-game' },
        offset_ignored: { icon: 'fa-check text-warning',     label: 'ignored offset' },
        marked_final: { icon: 'fa-flag-checkered text-warning', label: 'marked final' },
        resumed:    { icon: 'fa-play text-success',          label: 'resumed normal operations' },
        missed:     { icon: 'fa-times-circle text-danger',   label: 'missed' },
    };

    function fmtLocal(iso) {
        if (!iso) return '';
        try { return new Date(iso).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }); }
        catch (e) { return ''; }
    }

    $('#btn-history').on('click', function () {
        $('#history-body').html('<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Loading…</div>');
        $('#historyModal').appendTo('body').modal('show');
        $.getJSON(routes.history)
            .done(function (res) {
                const rows = (res.entries || []);
                if (!rows.length) {
                    $('#history-body').html('<p class="text-muted mb-0">No changes recorded yet.</p>');
                    return;
                }
                let html = '<table class="table table-sm table-dark mb-0"><thead><tr>' +
                    '<th>When</th><th>Who</th><th>Action</th><th>Detail</th></tr></thead><tbody>';
                rows.forEach(function (e) {
                    const meta = ACTION_META[e.action] || { icon: 'fa-circle', label: e.action };
                    // Escape server text (structure names are player-set).
                    let detail = $('<div>').text(e.detail || '').html();
                    if ((e.action === 'moved' || e.action === 'realigned') && e.old_arrival && e.new_arrival) {
                        detail += ' <span class="text-muted">(' + fmtLocal(e.old_arrival) + ' → ' + fmtLocal(e.new_arrival) + ')</span>';
                    } else if (e.action === 'offset_ignored' && e.old_arrival && e.new_arrival) {
                        detail += ' <span class="text-muted">(planned ' + fmtLocal(e.old_arrival) + ', in-game ' + fmtLocal(e.new_arrival) + ')</span>';
                    }
                    html += '<tr>' +
                        '<td class="text-muted" style="white-space:nowrap;">' + fmtLocal(e.when) + '</td>' +
                        '<td>' + $('<div>').text(e.actor || 'System').html() + '</td>' +
                        '<td><i class="fas ' + meta.icon + '"></i> ' + meta.label + '</td>' +
                        '<td style="font-size:0.85em;">' + detail + '</td>' +
                        '</tr>';
                });
                html += '</tbody></table>';
                $('#history-body').html(html);
            })
            .fail(function () {
                $('#history-body').html('<p class="text-danger mb-0">Could not load history.</p>');
            });
    });

    // ---- Resend next-pull notices ----
    // The list comes first, so it is clear who gets a message before any is
    // sent; after sending, each row says whether its message went anywhere.
    const MAX_EXTRACTION_DAYS = {{ \MiningManager\Services\Moon\MoonPlannerService::MAX_EXTRACTION_DAYS }};

    function noticeRow(e) {
        // Structure names are player-set, so everything from the server is escaped.
        const esc = function (t) { return $('<div>').text(t || '').html(); };
        let next;
        if (e.skip) {
            next = '<span class="text-muted">Left out: ' + esc(e.skip) + '</span>';
        } else {
            next = esc(e.planned_at) + ' EVE' +
                (e.projected ? ' <span class="badge badge-secondary">projected</span>' : '') +
                (e.next_is_final ? ' <span class="badge badge-warning">final pull</span>' : '');
            if (e.startable_from) {
                next += '<br><small class="text-warning"><i class="fas fa-hourglass-half"></i> More than ' +
                    MAX_EXTRACTION_DAYS + ' days ahead: can be started from ' + esc(e.startable_from) + ' EVE</small>';
            }
        }
        let outcome = '';
        if (e.delivered === true) {
            outcome = '<span class="text-success"><i class="fas fa-check"></i> sent</span>';
        } else if (e.delivered === false) {
            outcome = '<span class="text-danger"><i class="fas fa-times"></i> ' + esc(e.reason || 'not sent') + '</span>';
        }
        return '<tr>' +
            '<td>' + esc(e.structure_name) + (e.moon_name ? '<br><small class="text-muted">' + esc(e.moon_name) + '</small>' : '') + '</td>' +
            '<td style="white-space:nowrap;">' + esc(e.arrived_at) + ' EVE</td>' +
            '<td>' + next + '</td>' +
            '<td style="white-space:nowrap;">' + outcome + '</td>' +
            '</tr>';
    }

    function renderNotices(entries) {
        if (!entries.length) {
            $('#notices-body').html('<p class="text-muted mb-0">No refinery is waiting: every one whose chunk has arrived has its next extraction running.</p>');
            return 0;
        }
        let html = '<table class="table table-sm table-dark mb-0"><thead><tr>' +
            '<th>Refinery</th><th>Chunk arrived</th><th>Next pull</th><th></th></tr></thead><tbody>';
        entries.forEach(function (e) { html += noticeRow(e); });
        html += '</tbody></table>';
        $('#notices-body').html(html);
        return entries.filter(function (e) { return !e.skip; }).length;
    }

    $('#btn-next-pull-notices').on('click', function () {
        const $send = $('#btn-send-notices').prop('disabled', true);
        $send.find('span').text('Send');
        $('#notices-summary').empty();
        $('#notices-body').html('<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Loading…</div>');
        $('#noticesModal').appendTo('body').modal('show');
        $.getJSON(routes.nextPullNotices)
            .done(function (res) {
                const count = renderNotices(res.entries || []);
                $send.prop('disabled', count === 0);
                $send.find('span').text(count === 1 ? 'Send 1 notice' : 'Send ' + count + ' notices');
            })
            .fail(function () {
                $('#notices-body').html('<p class="text-danger mb-0">Could not load the list.</p>');
            });
    });

    $('#btn-send-notices').on('click', function () {
        const $send = $(this).prop('disabled', true);
        $send.find('span').text('Sending…');
        $.ajax({ url: routes.sendNextPullNotices, method: 'POST', data: { _token: CSRF } })
            .done(function (res) {
                renderNotices(res.entries || []);
                $send.find('span').text('Sent');
                const sent = res.sent === 1 ? '1 notice sent' : res.sent + ' notices sent';
                $('#notices-summary').html(res.undelivered > 0
                    ? '<div class="alert alert-warning py-2">' + sent + ', ' + res.undelivered + ' went nowhere. The list says why.</div>'
                    : '<div class="alert alert-success py-2">' + sent + '.</div>');
            })
            .fail(function (xhr) {
                $send.prop('disabled', false).find('span').text('Send');
                const message = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not send the notices.';
                $('#notices-summary').html('<div class="alert alert-danger py-2">' + $('<div>').text(message).html() + '</div>');
            });
    });

    // ---- Save (create or update), with the gap-confirm flow ----
    let pendingPayload = null; // stashed across the conflict modal

    function postPlan(payload, isUpdate, planId) {
        const url = isUpdate ? (routes.update + '/' + planId) : routes.store;
        const method = isUpdate ? 'PUT' : 'POST';
        return $.ajax({
            url: url,
            method: method,
            data: Object.assign({ _token: CSRF }, payload),
        });
    }

    function submitPlan(confirmed) {
        const planId = $('#plan-id').val();
        const isUpdate = planId !== '';
        const iso = inputToIso($('#plan-arrival').val());
        if (!iso) { $('#plan-error').show().text('Pick a planned arrival time.'); return; }

        // A pull from a blueprint can take the rest of its moon's pulls with
        // it. Only worth asking when the time actually moved and there is
        // something later to move.
        let cascade = 0;
        // Compared as instants: the value built here and the one the calendar
        // handed over are the same moment written two different ways.
        const moved = editingPlan && new Date(iso).getTime() !== new Date(editingPlan.iso).getTime();
        if (isUpdate && moved && editingPlan.rotation_id && editingPlan.later_in_series > 0) {
            cascade = confirm(
                'This pull comes from a blueprint and has ' + editingPlan.later_in_series +
                ' later pull(s) for this moon.\n\n' +
                'OK: move those by the same amount, keeping the pattern.\n' +
                'Cancel: move only this one.'
            ) ? 1 : 0;
        }

        const payload = {
            structure_id: $('#plan-structure-id').val(),
            planned_arrival_time: iso,
            notes: $('#plan-notes').val(),
            confirmed: confirmed ? 1 : 0,
            cascade: cascade,
        };
        pendingPayload = { payload, isUpdate, planId };

        postPlan(payload, isUpdate, planId)
            .done(() => window.location.reload())
            .fail(xhr => {
                if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.requires_confirmation) {
                    showConflicts(xhr.responseJSON);
                } else {
                    $('#plan-error').show().text(failureText(xhr, 'Save failed.'));
                }
            });
    }

    function showConflicts(data) {
        // Structure names are player-set, so everything from the server goes
        // in as text.
        const esc = value => $('<div>').text(value == null ? '' : String(value)).html();
        const conflicts = data.conflicts || [];
        const tooClose = data.too_close || [];

        $('#conflict-gap').text(data.min_gap_hours);
        $('#conflict-gap-block').toggle(conflicts.length > 0);
        const $list = $('#conflict-list').empty();
        conflicts.forEach(c => {
            $list.append(
                '<div class="mm-conflict-row">' +
                '<strong>' + esc(c.moon_name) + '</strong> (' + esc(c.structure_name) + ')<br>' +
                '<small>' + esc(c.arrival) + ' (' + (c.type === 'actual' ? 'live extraction' : 'planned') +
                ', ' + Math.abs(c.gap_hours) + 'h apart)</small></div>'
            );
        });

        $('#conflict-spacing').text(data.spacing || '');
        $('#conflict-spacing-block').toggle(tooClose.length > 0);
        const $close = $('#conflict-spacing-list').empty();
        tooClose.forEach(c => {
            $close.append(
                '<div class="mm-conflict-row"><small>' + esc(c.arrival) + ' (' +
                (c.type === 'actual' ? 'set in game' : 'planned') + ', ' + esc(c.gap) + ' ' +
                (c.before ? 'before' : 'after') + ' this one)</small></div>'
            );
        });

        $('#planModal').modal('hide');
        $('#conflictModal').appendTo('body').modal('show');
    }

    $('#btn-save-plan').on('click', () => submitPlan(false));
    $('#btn-confirm-conflict').on('click', function () {
        $('#conflictModal').modal('hide');
        if (pendingPayload) {
            postPlan(Object.assign({}, pendingPayload.payload, { confirmed: 1 }),
                     pendingPayload.isUpdate, pendingPayload.planId)
                .done(() => window.location.reload())
                .fail(xhr => alert(failureText(xhr, 'Save failed.')));
        }
    });

    // ---- Final pulls ----
    let pendingFinal = null;

    // A 419 is a page whose sign-in token went stale: signed in again in
    // another tab, or left open past the session. Only a reload fixes it.
    function failureText(xhr, fallback) {
        if (xhr.status === 419) {
            return 'This page has expired, so nothing was saved. Reload the page and try again.';
        }
        return (xhr.responseJSON && (xhr.responseJSON.error
            || Object.values(xhr.responseJSON.errors || {})[0])) || fallback;
    }

    function markFinal(target, confirmed) {
        const data = { _token: CSRF, confirmed: confirmed ? 1 : 0 };
        if (target.plan_id) { data.plan_id = target.plan_id; } else { data.extraction_id = target.extraction_id; }

        return $.ajax({ url: routes.final, method: 'POST', data: data })
            .done(() => window.location.reload())
            .fail(xhr => {
                if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.requires_confirmation) {
                    pendingFinal = target;
                    $('.modal').modal('hide');
                    $('#final-structure').text(target.structure_name || 'this refinery');
                    const $list = $('#final-later').empty();
                    (xhr.responseJSON.later || []).forEach(when => $list.append($('<li>').text(when)));
                    $('#final-error').hide().text('');
                    $('#finalModal').appendTo('body').modal('show');
                    return;
                }
                const msg = failureText(xhr, 'Could not mark that pull final.');
                if ($('#finalModal').hasClass('show')) {
                    $('#final-error').show().text(msg);
                } else {
                    alert(msg);
                }
            });
    }

    $('.btn-mark-final').on('click', function () {
        const target = $(this).data('target');
        if (target) { markFinal(target, false); }
    });

    $('#btn-confirm-final').on('click', function () {
        if (pendingFinal) { markFinal(pendingFinal, true); }
    });

    let pendingResume = null;

    function askResume(target) {
        pendingResume = target;
        $('.modal').modal('hide');
        $('#resume-structure').text(target.structure_name || 'this refinery');
        $('#resume-error').hide().text('');
        $('#resumeModal').appendTo('body').modal('show');
    }

    $('.btn-resume-refinery').on('click', function () {
        askResume({ structure_id: $(this).data('structure-id'), structure_name: $(this).data('structure-name') });
    });

    $('.link-resume-final').on('click', function (event) {
        event.preventDefault();
        const target = $(this).data('target');
        if (target) { askResume(target); }
    });

    $('#btn-confirm-resume').on('click', function () {
        if (!pendingResume) { return; }
        $.ajax({ url: routes.resume, method: 'POST', data: { _token: CSRF, structure_id: pendingResume.structure_id } })
            .done(() => window.location.reload())
            .fail(xhr => $('#resume-error').show().text(failureText(xhr, 'Could not resume that refinery.')));
    });

    $('#btn-delete-plan').on('click', function () {
        const id = $(this).data('id');
        let cascade = 0;

        if (editingPlan && editingPlan.rotation_id && editingPlan.later_in_series > 0) {
            const answer = confirm(
                'This pull comes from a blueprint and has ' + editingPlan.later_in_series +
                ' later pull(s) for this moon.\n\n' +
                'OK: remove this one and those.\n' +
                'Cancel: remove only this one.'
            );
            cascade = answer ? 1 : 0;
        } else if (!confirm('Remove this planned pull?')) {
            return;
        }

        $.ajax({
            url: routes.destroy + '/' + id,
            method: 'DELETE',
            data: { _token: CSRF, cascade: cascade },
        }).done(() => window.location.reload()).fail(xhr => alert(failureText(xhr, 'Delete failed.')));
    });

    @if($valueProjection)
        MoonValueView.renderPlanner($('#mm-value-projection'), @json($valueProjection));
    @endif
});
</script>
@endpush
