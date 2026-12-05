@extends('web::layouts.grids.12')

@section('title', trans('mining-manager::dashboard.member_dashboard'))
@section('page_header', trans('mining-manager::dashboard.member_dashboard'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/mining-manager-dashboard.css') }}?v=11">
<style>
/* ULTRA-AGGRESSIVE CSS OVERRIDES - INLINE TO BEAT EVERYTHING */
.mining-dashboard .tab-content {
    background-color: #0f1115 !important;
}

.mining-dashboard .card-body,
.mining-dashboard .card-dark .card-body,
.mining-dashboard .card.card-dark .card-body,
.mining-dashboard div.card-body {
    background-color: #161922 !important;
    color: #e8e8e8 !important;
}

.mining-dashboard .card.card-dark,
.mining-dashboard .card-dark {
    background-color: #161922 !important;
    border-color: #2c3138 !important;
}

.mining-dashboard .card-dark .card-header,
.mining-dashboard .card.card-dark .card-header {
    background-color: #1a1d24 !important;
    border-bottom: 1px solid #2c3138 !important;
}

.mining-dashboard .table {
    color: #e8e8e8 !important;
}

.mining-dashboard .table thead th {
    background-color: #1a1d24 !important;
    color: #ffffff !important;
}

.mining-dashboard canvas {
    background-color: rgba(26, 29, 36, 0.5) !important;
}
</style>
@endpush

@section('full')
@include('mining-manager::partials.toastr')
<div class="mining-dashboard member-dashboard">
    @include('mining-manager::dashboard.partials._tax_banner')
    
    {{-- CURRENT TAX PERIOD AND CURRENT MONTH STATISTICS: an account billed twice a month has each half billed on its own, so the half we are in comes first. A monthly account only sees the month. --}}
    @php
        $statSections = [];
        if (!empty($currentPeriodStats)) {
            $statSections[] = ['title' => trans('mining-manager::dashboard.current_period_stats') . ' - ' . $currentPeriodLabel, 'icon' => 'fa-hourglass-half', 'stats' => $currentPeriodStats];
        }
        $statSections[] = ['title' => trans('mining-manager::dashboard.current_month_stats') . ' - ' . now()->format('F Y'), 'icon' => 'fa-calendar-alt', 'stats' => $currentMonthStats];
    @endphp
    @foreach($statSections as $section)
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas {{ $section['icon'] }}"></i>
                        {{ $section['title'] }}
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-success">
                            <i class="fas fa-sync-alt"></i> {{ trans('mining-manager::dashboard.live') }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        {{-- Total Mined Quantity --}}
                        <div class="col-lg-3 col-md-6">
                            <div class="info-box bg-gradient-warning">
                                <span class="info-box-icon">
                                    <i class="fas fa-gem"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::dashboard.total_mined_quantity') }}</span>
                                    <span class="info-box-number">{{ number_format($section['stats']['total_quantity'], 0) }}</span>
                                    <small>{{ trans('mining-manager::dashboard.units') }}</small>
                                </div>
                            </div>
                        </div>

                        {{-- Total Mined Volume --}}
                        <div class="col-lg-3 col-md-6">
                            <div class="info-box bg-gradient-info">
                                <span class="info-box-icon">
                                    <i class="fas fa-cube"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::dashboard.total_mined_volume') }}</span>
                                    <span class="info-box-number">{{ number_format($section['stats']['total_volume'], 2) }}</span>
                                    <small>m³</small>
                                </div>
                            </div>
                        </div>

                        {{-- Total Mined ISK --}}
                        <div class="col-lg-3 col-md-6">
                            <div class="info-box bg-gradient-success">
                                <span class="info-box-icon">
                                    <i class="fas fa-coins"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::dashboard.total_mined_isk') }}</span>
                                    <span class="info-box-number">{{ number_format($section['stats']['total_isk'], 0) }}</span>
                                    <small>ISK</small>
                                </div>
                            </div>
                        </div>

                        {{-- Total Tax ISK --}}
                        <div class="col-lg-3 col-md-6">
                            <div class="info-box bg-gradient-danger">
                                <span class="info-box-icon">
                                    <i class="fas fa-receipt"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">{{ trans('mining-manager::dashboard.estimated_tax') }}</span>
                                    <span class="info-box-number">{{ number_format($section['stats']['tax_isk'], 0) }}</span>
                                    <small>ISK</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endforeach

    {{-- LAST 12 MONTHS STATISTICS --}}
    <div class="row">
        <div class="col-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-line"></i>
                        {{ trans('mining-manager::dashboard.last_12_months_stats') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-3 col-md-6">
                            <div class="small-box bg-primary">
                                <div class="inner">
                                    <h3>{{ number_format($last12MonthsStats['total_quantity'], 0) }}</h3>
                                    <p>{{ trans('mining-manager::dashboard.total_quantity') }}</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-gem"></i>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>{{ number_format($last12MonthsStats['total_value'], 0) }}</h3>
                                    <p>{{ trans('mining-manager::dashboard.total_value') }} ISK</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-coins"></i>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>{{ number_format($last12MonthsStats['total_volume'], 2) }}</h3>
                                    <p>{{ trans('mining-manager::dashboard.total_volume') }} m³</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-cube"></i>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>{{ number_format($last12MonthsStats['avg_per_month'], 0) }}</h3>
                                    <p>{{ trans('mining-manager::dashboard.avg_per_month') }} ISK</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TOP MINER RANKINGS - LAST 12 MONTHS --}}
    <div class="row">
        <div class="col-lg-6">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-trophy"></i>
                        {{ trans('mining-manager::dashboard.top_miners_all_ore') }} — {{ trans('mining-manager::dashboard.last_12_months') }}
                    </h3>
                    @if($userRank12mAllOre)
                    <div class="card-tools">
                        <span class="badge badge-info">
                            {{ trans('mining-manager::dashboard.your_rank') }}: #{{ $userRank12mAllOre }}
                        </span>
                    </div>
                    @endif
                </div>
                <div class="card-body p-0">
                    @include('mining-manager::dashboard.partials.ranking-table', ['miners' => $topMiners12mAllOre])
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-moon"></i>
                        {{ trans('mining-manager::dashboard.top_miners_moon_ore') }} — {{ trans('mining-manager::dashboard.last_12_months') }}
                    </h3>
                    @if($userRank12mMoonOre)
                    <div class="card-tools">
                        <span class="badge badge-info">
                            {{ trans('mining-manager::dashboard.your_rank') }}: #{{ $userRank12mMoonOre }}
                        </span>
                    </div>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if(!$hasMoons)
                        <div class="text-center text-muted p-4">
                            <i class="fas fa-moon mr-1"></i> Your corporation doesn't have any moons.
                        </div>
                    @else
                        @include('mining-manager::dashboard.partials.ranking-table', ['miners' => $topMiners12mMoonOre])
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- TOP MINER RANKINGS - CURRENT MONTH --}}
    <div class="row">
        <div class="col-lg-6">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-trophy"></i>
                        {{ trans('mining-manager::dashboard.top_miners_all_ore') }} — {{ now()->format('F Y') }}
                    </h3>
                    @if($userRankMonthAllOre)
                    <div class="card-tools">
                        <span class="badge badge-info">
                            {{ trans('mining-manager::dashboard.your_rank') }}: #{{ $userRankMonthAllOre }}
                        </span>
                    </div>
                    @endif
                </div>
                <div class="card-body p-0">
                    @include('mining-manager::dashboard.partials.ranking-table', ['miners' => $topMinersMonthAllOre])
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-moon"></i>
                        {{ trans('mining-manager::dashboard.top_miners_moon_ore') }} — {{ now()->format('F Y') }}
                    </h3>
                    @if($userRankMonthMoonOre)
                    <div class="card-tools">
                        <span class="badge badge-info">
                            {{ trans('mining-manager::dashboard.your_rank') }}: #{{ $userRankMonthMoonOre }}
                        </span>
                    </div>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if(!$hasMoons)
                        <div class="text-center text-muted p-4">
                            <i class="fas fa-moon mr-1"></i> Your corporation doesn't have any moons.
                        </div>
                    @else
                        @include('mining-manager::dashboard.partials.ranking-table', ['miners' => $topMinersMonthMoonOre])
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- CHARTS ROW 1 --}}
    <div class="row">
        {{-- Mining Performance Chart --}}
        <div class="col-lg-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-area"></i>
                        {{ trans('mining-manager::dashboard.mining_performance_last_12_months') }}
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" onclick="refreshChart('mining_performance')">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="miningPerformanceChart"></canvas>
                    </div>
                    <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> {{ trans('mining-manager::dashboard.note_mining_performance') }}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- CHARTS ROW 2 --}}
    <div class="row">
        {{-- Mining by Group (Doughnut - ISK) --}}
        <div class="col-lg-6">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-pie"></i>
                        {{ trans('mining-manager::dashboard.mining_by_group') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="miningVolumeChart"></canvas>
                    </div>
                    <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> {{ trans('mining-manager::dashboard.note_mining_by_group') }}</small>
                </div>
            </div>
        </div>

        {{-- Mining by Type (Top 10 Ores) --}}
        <div class="col-lg-6">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-gem"></i>
                        {{ trans('mining-manager::dashboard.mining_by_type') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="miningByTypeChart"></canvas>
                    </div>
                    <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> {{ trans('mining-manager::dashboard.note_mining_by_type') }}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- CHARTS ROW 3 --}}
    @php
        // Tax-related 12-month chart uses calendar-month aggregation regardless
        // of period type. On biweekly setups the Event Bonus series sums both
        // H1 and H2 event discounts for each month — which is correct, but
        // worth flagging so miners don't wonder why a month has more than one
        // period's worth of savings.
        $__chartPeriodType = app(\MiningManager\Services\Tax\TaxPeriodHelper::class)->periodTypeForViewer();
    @endphp
    <div class="row">
        {{-- Mining Income Chart --}}
        <div class="col-lg-12">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-bar"></i>
                        {{ trans('mining-manager::dashboard.mining_income_last_12_months') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="miningIncomeChart"></canvas>
                    </div>
                    <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> {{ trans('mining-manager::dashboard.note_mining_income') }}</small>
                    @if($__chartPeriodType !== 'monthly')
                        <small class="text-muted d-block mt-1"><i class="fas fa-calendar-alt"></i>
                            <strong>{{ ucfirst($__chartPeriodType) }} setup:</strong>
                            taxes and event bonuses from all periods within each calendar month are summed into that month's bar.
                        </small>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

@push('javascript')
<script src="{{ asset('vendor/mining-manager/js/vendor/chart.min.js') }}"></script>
<script>
// Chart.js default configuration
Chart.defaults.color = '#fff';
Chart.defaults.borderColor = '#444';

// ISK formatting helper
function formatISK(value) {
    if (value >= 1e9) return (value / 1e9).toFixed(1) + 'B';
    if (value >= 1e6) return (value / 1e6).toFixed(1) + 'M';
    if (value >= 1e3) return (value / 1e3).toFixed(1) + 'K';
    return value.toFixed(0);
}

// Group color mapping
var groupColors = {
    'Moon Ore': 'rgba(255, 206, 86, 0.8)',
    'Regular Ore': 'rgba(54, 162, 235, 0.8)',
    'Ice': 'rgba(75, 192, 192, 0.8)',
    'Gas': 'rgba(153, 102, 255, 0.8)',
    'Abyssal': 'rgba(255, 99, 132, 0.8)',
    'Triglavian': 'rgba(220, 53, 69, 0.8)'
};

// Chart data from backend
const chartData = {
    miningPerformance: @json($miningPerformanceChart),
    miningVolume: @json($miningVolumeByGroupChart),
    miningByType: @json($miningByTypeChart),
    miningIncome: @json($miningIncomeChart)
};

// Mining Performance Chart
const miningPerformanceCtx = document.getElementById('miningPerformanceChart').getContext('2d');
const miningPerformanceChart = new Chart(miningPerformanceCtx, {
    type: 'bar',
    data: {
        labels: chartData.miningPerformance.labels,
        datasets: [{
            label: '{{ trans("mining-manager::dashboard.volume_of") }}',
            data: chartData.miningPerformance.data,
            backgroundColor: 'rgba(161, 198, 60, 0.8)',
            borderColor: 'rgba(161, 198, 60, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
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
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Mining by Group Chart (Doughnut - ISK values)
var miningVolumeColors = chartData.miningVolume.labels.map(function(label) {
    return groupColors[label] || 'rgba(201, 203, 207, 0.8)';
});

const miningVolumeCtx = document.getElementById('miningVolumeChart').getContext('2d');
const miningVolumeChart = new Chart(miningVolumeCtx, {
    type: 'doughnut',
    data: {
        labels: chartData.miningVolume.labels,
        datasets: [{
            data: chartData.miningVolume.data,
            backgroundColor: miningVolumeColors,
            borderColor: '#1a1d24',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'right'
            },
            tooltip: {
                callbacks: {
                    label: function(ctx) {
                        var total = ctx.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                        var pct = ((ctx.raw / total) * 100).toFixed(1);
                        return ctx.label + ': ' + formatISK(ctx.raw) + ' ISK (' + pct + '%)';
                    }
                }
            }
        }
    }
});

// Mining by Type Chart (Horizontal Bar - Top 10)
const miningByTypeCtx = document.getElementById('miningByTypeChart').getContext('2d');
const miningByTypeChart = new Chart(miningByTypeCtx, {
    type: 'bar',
    data: {
        labels: chartData.miningByType.labels,
        datasets: [{
            label: 'Value (ISK)',
            data: chartData.miningByType.data,
            backgroundColor: chartData.miningByType.colors,
            borderWidth: 1
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(ctx) {
                        return formatISK(ctx.raw) + ' ISK';
                    }
                }
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) { return formatISK(value); }
                }
            },
            y: {
                ticks: { font: { size: 11 } },
                grid: { display: false }
            }
        }
    }
});

// Mining Income Chart (Stacked Bar)
const miningIncomeCtx = document.getElementById('miningIncomeChart').getContext('2d');
const miningIncomeChart = new Chart(miningIncomeCtx, {
    type: 'bar',
    data: {
        labels: chartData.miningIncome.labels,
        datasets: [
            {
                label: '{{ trans("mining-manager::dashboard.refined_value") }}',
                data: chartData.miningIncome.refined_value,
                backgroundColor: 'rgba(0, 210, 255, 0.8)',
                borderColor: 'rgba(0, 210, 255, 1)',
                borderWidth: 1
            },
            {
                label: '{{ trans("mining-manager::dashboard.tax_paid") }}',
                data: chartData.miningIncome.tax_paid,
                backgroundColor: 'rgba(255, 0, 132, 0.8)',
                borderColor: 'rgba(255, 0, 132, 1)',
                borderWidth: 1
            },
            {
                label: '{{ trans("mining-manager::dashboard.tax_waived") }}',
                data: chartData.miningIncome.tax_waived || [],
                backgroundColor: 'rgba(160, 160, 160, 0.7)',
                borderColor: 'rgba(160, 160, 160, 1)',
                borderWidth: 1
            },
            {
                label: '{{ trans("mining-manager::dashboard.event_bonus") }}',
                data: chartData.miningIncome.event_bonus,
                backgroundColor: 'rgba(161, 198, 60, 0.8)',
                borderColor: 'rgba(161, 198, 60, 1)',
                borderWidth: 1
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            },
            tooltip: {
                mode: 'index',
                intersect: false,
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + context.parsed.y.toLocaleString() + ' ISK';
                    }
                }
            }
        },
        scales: {
            x: {
                stacked: true
            },
            y: {
                stacked: true,
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Refresh chart function
function refreshChart(chartType) {
    $.ajax({
        url: '{{ route("mining-manager.dashboard.live-data") }}',
        data: { chart_type: chartType },
        success: function(response) {
            if (response.success) {
                // Update chart data
                if (chartType === 'mining_performance') {
                    miningPerformanceChart.data.labels = response.data.labels;
                    miningPerformanceChart.data.datasets[0].data = response.data.data;
                    miningPerformanceChart.update();
                }
                
                toastr.success('{{ trans("mining-manager::dashboard.chart_updated") }}');
            }
        }
    });
}

// Auto-refresh every 5 minutes
setInterval(function() {
    refreshChart('mining_performance');
}, 300000);
</script>
@endpush
@endsection
