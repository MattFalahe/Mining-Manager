@extends('web::layouts.grids.12')

@section('title', trans('mining-manager::analytics.moon_analytics'))
@section('page_header', trans('mining-manager::menu.analytics'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/mining-manager-dashboard.css') }}?v=11">
<style>
    .moon-stat-card {
        border-radius: 10px;
        padding: 20px;
        color: white;
        text-align: center;
        transition: transform 0.3s;
    }
    .moon-stat-card:hover { transform: translateY(-3px); }
    .moon-stat-card h3 { font-size: 2rem; margin: 0; font-weight: bold; }
    .moon-stat-card p { margin: 5px 0 0; opacity: 0.9; }
    .chart-container { height: 350px; position: relative; }
    .analytics-moons-page .mm-rig-mark {
        display: inline-block;
        margin-left: 4px;
        padding: 0 6px;
        border-radius: 10px;
        font-size: 0.75rem;
        line-height: 1.5;
        white-space: nowrap;
        cursor: help;
        background: rgba(102, 126, 234, 0.2);
        border: 1px solid rgba(102, 126, 234, 0.6);
        color: #c3cdf7 !important;
    }
    .analytics-moons-page .mm-rig-line { color: #c3cdf7 !important; }
</style>
@endpush

@section('full')
<div class="mining-manager-wrapper mining-dashboard analytics-moons-page">

{{-- TAB NAVIGATION --}}
<div class="card card-dark card-tabs">
    <div class="card-header p-0 pt-1">
        <ul class="nav nav-tabs">
            {{-- A moon manager can open this page and nothing else in Analytics,
                 so the other tabs are only offered to directors. --}}
            @can('mining-manager.director')
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/analytics') && !Request::is('*/analytics/*') ? 'active' : '' }}" href="{{ route('mining-manager.analytics.index') }}">
                    <i class="fas fa-chart-area"></i> {{ trans('mining-manager::menu.analytics_overview') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/analytics/charts') ? 'active' : '' }}" href="{{ route('mining-manager.analytics.charts') }}">
                    <i class="fas fa-chart-line"></i> {{ trans('mining-manager::menu.performance_charts') }}
                </a>
            </li>
            @endcan
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/analytics/moons') ? 'active' : '' }}" href="{{ route('mining-manager.analytics.moons') }}">
                    <i class="fas fa-moon"></i> {{ trans('mining-manager::analytics.moon_analytics') }}
                </a>
            </li>
            @can('mining-manager.director')
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/analytics/tables') ? 'active' : '' }}" href="{{ route('mining-manager.analytics.tables') }}">
                    <i class="fas fa-table"></i> {{ trans('mining-manager::menu.data_tables') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('*/analytics/compare') ? 'active' : '' }}" href="{{ route('mining-manager.analytics.compare') }}">
                    <i class="fas fa-balance-scale"></i> {{ trans('mining-manager::menu.comparative_analysis') }}
                </a>
            </li>
            @endcan
        </ul>
    </div>
    <div class="card-body">

{{-- CONTROLS --}}
<div class="row mb-3">
    <div class="col-12">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-sliders-h"></i>
                    {{ trans('mining-manager::analytics.moon_analytics_settings') }}
                </h3>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('mining-manager.analytics.moons') }}" class="form-inline">
                    {{-- View Mode Toggle --}}
                    <div class="btn-group btn-group-toggle mr-3 mb-2" data-toggle="buttons">
                        <label class="btn btn-outline-primary {{ ($viewMode ?? 'monthly') === 'monthly' ? 'active' : '' }}">
                            <input type="radio" name="view_mode" value="monthly" {{ ($viewMode ?? 'monthly') === 'monthly' ? 'checked' : '' }} onchange="this.form.submit()">
                            <i class="fas fa-calendar-alt"></i> {{ trans('mining-manager::analytics.monthly_view') }}
                        </label>
                        <label class="btn btn-outline-primary {{ ($viewMode ?? 'monthly') === 'extraction' ? 'active' : '' }}">
                            <input type="radio" name="view_mode" value="extraction" {{ ($viewMode ?? 'monthly') === 'extraction' ? 'checked' : '' }} onchange="toggleExtractionPicker()">
                            <i class="fas fa-crosshairs"></i> {{ trans('mining-manager::analytics.per_extraction') }}
                        </label>
                        <label class="btn btn-outline-primary {{ ($viewMode ?? 'monthly') === 'timezones' ? 'active' : '' }}">
                            <input type="radio" name="view_mode" value="timezones" {{ ($viewMode ?? 'monthly') === 'timezones' ? 'checked' : '' }} onchange="this.form.submit()">
                            <i class="fas fa-globe"></i> {{ trans(($tzSplit ?? true) ? 'mining-manager::analytics.by_timezone' : 'mining-manager::analytics.chunk_history') }}
                        </label>
                    </div>

                    {{-- Grouping and range (By Timezone). A cycle belongs to a
                         blueprint, so grouping by cycle swaps the months for
                         the blueprint picker. --}}
                    @if(($viewMode ?? 'monthly') === 'timezones')
                        <div class="form-group mr-3 mb-2 tz-control">
                            <label class="mr-2" for="tz-group-by">Group by:</label>
                            <select name="group_by" id="tz-group-by" class="form-control" onchange="this.form.submit()">
                                <option value="month" {{ ($tzGroupBy ?? 'month') === 'month' ? 'selected' : '' }}>Month</option>
                                <option value="week" {{ ($tzGroupBy ?? 'month') === 'week' ? 'selected' : '' }}>Week</option>
                                <option value="cycle" {{ ($tzGroupBy ?? 'month') === 'cycle' ? 'selected' : '' }}>Blueprint cycle</option>
                            </select>
                        </div>
                        @if(($tzGroupBy ?? 'month') === 'cycle')
                            <div class="form-group mr-3 mb-2 tz-control">
                                <label class="mr-2" for="tz-blueprint">Blueprint:</label>
                                <select name="blueprint_id" id="tz-blueprint" class="form-control" onchange="this.form.submit()">
                                    @forelse($tzBlueprints ?? [] as $bp)
                                        <option value="{{ $bp['id'] }}" {{ ($tzBlueprintId ?? null) === $bp['id'] ? 'selected' : '' }}>{{ $bp['name'] }}</option>
                                    @empty
                                        <option value="">No blueprints yet</option>
                                    @endforelse
                                </select>
                            </div>
                        @else
                            <div class="form-group mr-3 mb-2 tz-control">
                                <label class="mr-2" for="tz-from">From:</label>
                                <input type="month" name="from" id="tz-from" class="form-control mr-2" value="{{ $tzFrom->format('Y-m') }}" onchange="this.form.submit()">
                                <label class="mr-2" for="tz-to">to:</label>
                                <input type="month" name="to" id="tz-to" class="form-control" value="{{ $tzTo->format('Y-m') }}" onchange="this.form.submit()">
                            </div>
                        @endif
                    @endif

                    {{-- Month Picker (monthly mode) --}}
                    <div id="monthPicker" class="form-group mr-3 mb-2" style="{{ ($viewMode ?? 'monthly') !== 'monthly' ? 'display:none' : '' }}">
                        <label class="mr-2">{{ trans('mining-manager::analytics.month') }}:</label>
                        <input type="month" name="month" class="form-control" value="{{ ($month ?? now())->format('Y-m') }}" onchange="this.form.submit()">
                    </div>

                    {{-- Extraction Picker (extraction mode) --}}
                    <div id="extractionPicker" class="form-group mr-3 mb-2" style="{{ ($viewMode ?? 'monthly') !== 'extraction' ? 'display:none' : '' }}">
                        <label class="mr-2">{{ trans('mining-manager::analytics.select_extraction') }}:</label>
                        <select name="extraction_id" class="form-control" onchange="this.form.submit()">
                            <option value="">-- {{ trans('mining-manager::analytics.choose_extraction') }} --</option>
                            @foreach(($availableExtractions ?? collect()) as $ext)
                                <option value="{{ $ext->id }}" {{ ($selectedExtraction ?? '') == $ext->id ? 'selected' : '' }}>
                                    {{ $ext->label }}
                                </option>
                            @endforeach
                        </select>
                        {{-- No hidden month field here. There used to be one, to
                             "keep month in sync", but the visible picker above is
                             only hidden with CSS and still submits its value in
                             both modes, so this was a second input with the same
                             name in the same form. PHP keeps the LAST one, which
                             was this server-rendered copy of the month the page
                             already had, so picking a new month submitted it and
                             then overwrote it with the old one. The page always
                             came back on the month you started from. --}}
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if(($viewMode ?? 'monthly') === 'monthly')
    @include('mining-manager::analytics.partials.moon-monthly', [
        'summary' => $summary ?? [],
        'utilization' => $utilization ?? collect(),
        'popularity' => $popularity ?? collect(),
        'orePopularity' => $orePopularity ?? collect(),
    ])
@elseif(($viewMode ?? 'monthly') === 'timezones')
    @include('mining-manager::analytics.partials.moon-timezones', [
        'data' => $timezoneData ?? null,
    ])
@elseif(isset($extractionData) && $extractionData)
    @include('mining-manager::analytics.partials.moon-extraction', [
        'data' => $extractionData,
    ])
@else
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-moon fa-5x text-muted mb-3"></i>
                    <h4>{{ trans('mining-manager::analytics.select_extraction_prompt') }}</h4>
                    <p class="text-muted">{{ trans('mining-manager::analytics.select_extraction_description') }}</p>
                </div>
            </div>
        </div>
    </div>
@endif

    </div>{{-- /.card-body --}}
</div>{{-- /.card-tabs --}}
</div>{{-- /.mining-manager-wrapper --}}

@push('javascript')
<script src="{{ asset('vendor/mining-manager/js/vendor/chart.min.js') }}"></script>
<script>
function toggleExtractionPicker() {
    // Hiding is not the same as disabling: the month input keeps submitting
    // from inside the hidden div, which is exactly what carries the month
    // through into extraction mode. Do not "fix" this by adding a second
    // month field.
    document.getElementById('monthPicker').style.display = 'none';
    document.getElementById('extractionPicker').style.display = '';
    document.querySelectorAll('.tz-control').forEach(el => { el.style.display = 'none'; });
}
</script>
@endpush

@endsection
