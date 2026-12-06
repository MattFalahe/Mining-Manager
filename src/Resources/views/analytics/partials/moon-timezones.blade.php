{{-- MOON ANALYTICS: BY TIMEZONE VIEW --}}

@push('head')
<style>
    .analytics-moons-page .mm-tz-note {
        border-left: 4px solid #667eea;
        border-radius: 6px;
        background: rgba(102, 126, 234, 0.15);
        color: #e2e8f0;
        padding: 0.5rem 0.9rem;
        margin-bottom: 0.75rem;
        font-size: 0.9rem;
    }
    .analytics-moons-page .mm-tz-note-warn { border-left-color: #f59e0b; background: rgba(245, 158, 11, 0.15); }
    .analytics-moons-page .mm-tz-zones { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem; }
    .analytics-moons-page .mm-tz-zone {
        flex: 1 1 180px;
        background: rgba(30, 41, 59, 0.9);
        border-left: 4px solid #667eea;
        border-radius: 8px;
        padding: 0.6rem 0.9rem;
        color: #e2e8f0;
    }
    .analytics-moons-page .mm-tz-zone .mm-tz-big { font-size: 1.3rem; font-weight: 600; color: #fff; }
    .analytics-moons-page .mm-tz-zone small { color: #cbd5e1; }
    .analytics-moons-page .mm-tz-dot { display: inline-block; width: 0.7em; height: 0.7em; border-radius: 50%; margin-right: 4px; }
    .analytics-moons-page .mm-tz-table td, .analytics-moons-page .mm-tz-table th { white-space: nowrap; }
</style>
@endpush

@php
    $iskM = fn ($value) => number_format(((float) $value) / 1000000, 0) . 'M';
    $pctOf = fn ($value) => $value === null ? null : $value . '%';
    // Chunks from before values were kept add 0; a bucket holding only those
    // reads as not valued rather than as worth 0.
    $noValue = fn ($bucket) => ($bucket['count'] ?? 0) > 0 && ($bucket['valued'] ?? null) === 0;
@endphp

@if(!$data)
    <div class="mm-tz-note mm-tz-note-warn">
        No <strong>Moon Owner Corporation</strong> is configured yet. Set one in
        <a href="{{ route('mining-manager.settings.index') }}#setup">Settings &rsaquo; Setup</a>
        and this view shows what its chunks were worth.
    </div>
@else
    @php
        $columns = $data['columns'];
        $byCycle = $data['group_by'] === 'cycle';
        $periodHead = ['month' => 'Month', 'week' => 'Week (Mon to Sun)', 'cycle' => 'Cycle'][$data['group_by']] ?? 'Period';
    @endphp

    <div class="mm-tz-note">
        Real chunks only: what each was worth when it arrived and how much of it was mined,
        @if($data['split'])
            counted in the timezone its chunk arrived in (EVE time).
        @else
            in one column, as the timezone split is switched off in Settings &rsaquo; Features.
        @endif
        A refinery counts once it has had two arrivals, so the time between its moons is real.
        Mined % is how much of each chunk was taken, as the extraction pages count it: each chunk at most 100%,
        so one mined past its estimate never hides one left half full.
        @if($byCycle)
            Grouped by the cycles this blueprint planned: a chunk counts in the cycle of the planned pull it kept.
        @endif
    </div>

    @if($byCycle && empty($tzBlueprints))
        <div class="mm-tz-note mm-tz-note-warn">
            There are no blueprints yet, so there are no cycles to group by. Build one on the
            <a href="{{ route('mining-manager.moon.blueprints') }}">Blueprints</a> tab of the Moon Planner.
        </div>
    @elseif($byCycle && $data['not_in_blueprint'] > 0)
        <div class="mm-tz-note">
            {{ $data['not_in_blueprint'] }} {{ $data['not_in_blueprint'] === 1 ? 'chunk was' : 'chunks were' }}
            not planned by this blueprint and {{ $data['not_in_blueprint'] === 1 ? 'is' : 'are' }} left out.
        </div>
    @endif

    @if(($data['unvalued'] ?? 0) > 0)
        <div class="mm-tz-note">
            {{ $data['unvalued'] }} {{ $data['unvalued'] === 1 ? 'chunk has' : 'chunks have' }} no value on record,
            from before Mining Manager valued chunks. {{ $data['unvalued'] === 1 ? 'It counts' : 'They count' }}
            as arrivals and for the days between them, but not in the ISK figures.
        </div>
    @endif

    @if(!empty($data['waiting']))
        <div class="mm-tz-note mm-tz-note-warn">
            Waiting for a second arrival, so not counted yet: {{ implode(', ', $data['waiting']) }}.
        </div>
    @endif

    @if(empty($data['periods']))
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-globe fa-4x text-muted mb-3"></i>
                <h4>Nothing to show yet</h4>
                <p class="text-muted mb-0">
                    @if($byCycle)
                        No chunk from this blueprint's pulls has arrived yet on a refinery with two arrivals.
                    @else
                        No chunk arrived in these months on a refinery with two arrivals.
                    @endif
                </p>
            </div>
        </div>
    @else
        {{-- TIMEZONE TOTALS --}}
        <div class="mm-tz-zones">
            @foreach($columns as $column)
                @php $zone = $data['totals']['zones'][$column['key']] ?? ['count' => 0, 'value' => 0, 'mined' => 0, 'mined_pct' => null]; @endphp
                <div class="mm-tz-zone" style="border-left-color: {{ $column['colour'] }};">
                    <div>
                        <strong>{{ $column['name'] }}</strong>
                        @if($column['from'])
                            <small>{{ $column['from'] }} to {{ $column['to'] }} EVE</small>
                        @endif
                    </div>
                    <div class="mm-tz-big">
                        @if($noValue($zone))
                            <span class="text-muted" title="No value on record">&ndash;</span>
                        @else
                            {{ $iskM($zone['value']) }} ISK
                        @endif
                    </div>
                    <small>
                        {{ $zone['count'] }} {{ $zone['count'] === 1 ? 'chunk' : 'chunks' }},
                        {{ $noValue($zone) ? 'no value on record' : $iskM($zone['mined']) . ' mined' . ($zone['mined_pct'] !== null ? ' (' . $zone['mined_pct'] . '%)' : '') }}
                    </small>
                </div>
            @endforeach
            @if($data['split'])
                <div class="mm-tz-zone" style="border-left-color: #764ba2;">
                    <div><strong>All timezones</strong></div>
                    <div class="mm-tz-big">
                        @if($noValue($data['totals']))
                            <span class="text-muted" title="No value on record">&ndash;</span>
                        @else
                            {{ $iskM($data['totals']['value']) }} ISK
                        @endif
                    </div>
                    <small>
                        {{ $data['totals']['count'] }} {{ $data['totals']['count'] === 1 ? 'chunk' : 'chunks' }},
                        {{ $noValue($data['totals']) ? 'no value on record' : $iskM($data['totals']['mined']) . ' mined' . ($data['totals']['mined_pct'] !== null ? ' (' . $data['totals']['mined_pct'] . '%)' : '') }}
                    </small>
                </div>
            @endif
        </div>

        {{-- PER PERIOD --}}
        <div class="card card-info card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-bar"></i>
                    Chunk value per {{ $byCycle ? 'cycle' : $data['group_by'] }}
                </h3>
            </div>
            <div class="card-body">
                <div class="chart-container mb-3">
                    <canvas id="mmTimezoneChart"></canvas>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-dark table-striped mm-tz-table mb-0">
                        <thead>
                            <tr>
                                <th>{{ $periodHead }}</th>
                                @foreach($columns as $column)
                                    <th class="text-right"><span class="mm-tz-dot" style="background: {{ $column['colour'] }};"></span>{{ $column['name'] }}</th>
                                @endforeach
                                <th class="text-right">Total</th>
                                <th class="text-right">Mined</th>
                                <th class="text-right">Mined %</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['periods'] as $period)
                                <tr>
                                    <td>{{ $period['label'] }}</td>
                                    @foreach($columns as $column)
                                        @php $zone = $period['zones'][$column['key']] ?? ['count' => 0, 'value' => 0]; @endphp
                                        <td class="text-right">
                                            @if($noValue($zone))
                                                <span class="text-muted" title="No value on record">&ndash;</span> <small class="text-muted">({{ $zone['count'] }})</small>
                                            @elseif($zone['count'])
                                                {{ $iskM($zone['value']) }} <small class="text-muted">({{ $zone['count'] }})</small>
                                            @else
                                                <span class="text-muted">&ndash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    @if($noValue($period))
                                        <td class="text-right text-muted" title="No value on record">&ndash;</td>
                                        <td class="text-right text-muted">&ndash;</td>
                                    @else
                                        <td class="text-right"><strong>{{ $iskM($period['value']) }}</strong></td>
                                        <td class="text-right">{{ $iskM($period['mined']) }}</td>
                                    @endif
                                    <td class="text-right">{{ $pctOf($period['mined_pct']) ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- PER REFINERY --}}
        <div class="card card-info card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-industry"></i>
                    Per refinery
                </h3>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Days between arrivals is the real time from one chunk to the next, idle days included: the time
                    from a chunk arriving until the next extraction was started. ISK per day is the chunk value over
                    those days, so a refinery that sits idle earns less per day than its extractions suggest.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm table-dark table-striped mm-tz-table mb-0">
                        <thead>
                            <tr>
                                <th>Refinery</th>
                                <th class="text-right">Chunks</th>
                                <th class="text-right">Days between arrivals</th>
                                <th class="text-right">Of which idle</th>
                                <th class="text-right">ISK per day</th>
                                <th class="text-right">Value</th>
                                <th class="text-right">Mined %</th>
                                @if($data['split'])
                                    @foreach($columns as $column)
                                        <th class="text-right"><span class="mm-tz-dot" style="background: {{ $column['colour'] }};"></span>{{ $column['name'] }}</th>
                                    @endforeach
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['refineries'] as $row)
                                <tr>
                                    <td>
                                        {{ $row['structure_name'] }}
                                        @if($row['moon_name'])
                                            <br><small class="text-muted">{{ $row['moon_name'] }}</small>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ $row['count'] }}</td>
                                    <td class="text-right">{{ $row['avg_interval_days'] !== null ? $row['avg_interval_days'] . ' d' : '' }}</td>
                                    <td class="text-right">{{ $row['avg_idle_days'] !== null ? $row['avg_idle_days'] . ' d' : '' }}</td>
                                    <td class="text-right">{{ $row['isk_per_day'] !== null ? $iskM($row['isk_per_day']) : '' }}</td>
                                    <td class="text-right">
                                        @if($noValue($row))
                                            <span class="text-muted" title="No value on record">&ndash;</span>
                                        @else
                                            {{ $iskM($row['value']) }}
                                        @endif
                                    </td>
                                    <td class="text-right">{{ $pctOf($row['mined_pct']) ?? '' }}</td>
                                    @if($data['split'])
                                        @foreach($columns as $column)
                                            <td class="text-right">{{ ($row['zones'][$column['key']] ?? 0) ?: '' }}</td>
                                        @endforeach
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @push('javascript')
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('mmTimezoneChart');
            if (!el || typeof Chart === 'undefined') { return; }

            const periods = @json($data['periods']);
            const columns = @json($columns);
            const millions = v => Math.round((Number(v) || 0) / 1e6).toLocaleString() + 'M';

            const datasets = columns.map(c => ({
                label: c.name,
                data: periods.map(p => (p.zones[c.key] || {}).value || 0),
                backgroundColor: c.colour,
                stack: 'value',
                order: 2,
            }));
            datasets.push({
                type: 'line',
                label: 'Mined',
                data: periods.map(p => p.mined || 0),
                borderColor: '#e2e8f0',
                backgroundColor: '#e2e8f0',
                stack: 'mined',
                order: 1,
            });

            new Chart(el.getContext('2d'), {
                type: 'bar',
                data: { labels: periods.map(p => p.label), datasets: datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { stacked: true, ticks: { color: '#cbd5e1' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                        y: { stacked: true, ticks: { color: '#cbd5e1', callback: millions }, grid: { color: 'rgba(255,255,255,0.08)' } },
                    },
                    plugins: {
                        legend: { labels: { color: '#e2e8f0' } },
                        tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': ' + millions(ctx.raw) + ' ISK' } },
                    },
                },
            });
        });
        </script>
        @endpush
    @endif
@endif
