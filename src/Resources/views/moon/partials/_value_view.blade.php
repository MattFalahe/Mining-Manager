{{--
    Draws a value projection from ValueProjection: per timezone, per week, per
    day, and for a blueprint per cycle and weekday, with the resources the
    pulls come to. The planner, the Blueprints tab and the apply dialog all
    draw with this, so the three never read differently.

    The planner and the Blueprints tab include this and so does the apply
    dialog they share, so it renders once however often it is included. It
    brings its own Chart.js, so a page that includes it must not load it again.
--}}
@once
@push('head')
<style>
    .mm-value-view { color: #e2e8f0; }
    .mm-value-view .mm-vv-zones { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem; }
    .mm-value-view .mm-vv-zone {
        flex: 1 1 160px;
        background: rgba(30, 41, 59, 0.85);
        border-left: 4px solid #667eea;
        border-radius: 6px;
        padding: 0.5rem 0.75rem;
    }
    .mm-value-view .mm-vv-zone .mm-vv-big { font-size: 1.15rem; font-weight: 600; color: #fff; }
    .mm-value-view .mm-vv-zone small,
    .mm-value-view .mm-vv-muted { color: #cbd5e1; }
    .mm-value-view .mm-vv-dot { display: inline-block; width: 0.7em; height: 0.7em; border-radius: 50%; margin-right: 4px; }
    .mm-value-view h6 { color: #f3f4f6; margin: 1rem 0 0.4rem; font-weight: 600; }
    .mm-value-view table { margin-bottom: 0.5rem; }
    .mm-value-view table td, .mm-value-view table th { white-space: nowrap; }
    .mm-value-view .mm-vv-num { text-align: right; }
    .mm-value-view .mm-vv-day { cursor: pointer; }
    .mm-value-view .mm-vv-day:hover td { background: rgba(102, 126, 234, 0.18); }
    .mm-value-view .mm-vv-detail > td { background: rgba(17, 24, 39, 0.9); padding: 0.4rem 0.75rem; }
    .mm-value-view .mm-vv-chart { position: relative; height: 260px; margin-bottom: 0.75rem; }
    .mm-value-view .mm-vv-note {
        border-left: 4px solid #667eea;
        border-radius: 6px;
        background: rgba(102, 126, 234, 0.15);
        color: #e2e8f0;
        font-size: 0.85rem;
        padding: 0.45rem 0.8rem;
        margin-bottom: 0.5rem;
    }
    .mm-value-view .mm-vv-note-warn { border-left-color: #f59e0b; background: rgba(245, 158, 11, 0.15); }
    .mm-value-view .mm-vv-kind { font-size: 0.75rem; padding: 0 6px; border-radius: 10px; border: 1px solid #4b5563; color: #e2e8f0; }
    .mm-value-view .mm-vv-kind-running { border-color: #10b981; color: #a7f3d0; }
    .mm-value-view .mm-vv-kind-arrived { border-color: #6b7280; color: #d1d5db; }
    .mm-value-view .mm-vv-kind-planned { border-color: #667eea; color: #c7d2fe; }
</style>
@endpush

@push('javascript')
<script src="{{ asset('vendor/mining-manager/js/vendor/chart.min.js') }}"></script>
<script>
window.MoonValueView = (function () {
    const SOURCES = {
        scan: 'moon scan',
        chunk: 'its last real chunk',
        real: 'its own chunk',
        none: 'not valued',
    };
    const KINDS = { planned: 'planned', running: 'running in game', arrived: 'arrived' };
    const charts = {};

    const esc = value => $('<div>').text(value == null ? '' : String(value)).html();

    function isk(value) {
        const v = Number(value) || 0;
        const a = Math.abs(v);
        if (a >= 1e12) { return (v / 1e12).toFixed(2) + 'T'; }
        if (a >= 1e9) { return (v / 1e9).toFixed(2) + 'B'; }
        if (a >= 1e6) { return (v / 1e6).toFixed(1) + 'M'; }
        if (a >= 1e3) { return Math.round(v / 1e3) + 'k'; }
        return String(Math.round(v));
    }

    function iskCell(value) {
        return '<span title="' + Math.round(Number(value) || 0).toLocaleString() + ' ISK">' + isk(value) + '</span>';
    }

    function m3(value) {
        const v = Number(value) || 0;
        return v >= 1e6 ? (v / 1e6).toFixed(2) + 'M m³' : Math.round(v).toLocaleString() + ' m³';
    }

    function qty(value) {
        return Math.floor(Number(value) || 0).toLocaleString();
    }

    function localTime(hhmm) {
        if (!hhmm) { return ''; }
        const [h, m] = hhmm.split(':').map(Number);
        const d = new Date();
        d.setUTCHours(h, m, 0, 0);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function hours(column) {
        if (!column.from) { return ''; }
        return column.from + ' to ' + column.to + ' EVE';
    }

    // Pulls nobody could value add 0 to a bucket; one holding only those
    // says so instead of showing a total of 0.
    function bucketValue(bucket) {
        if (bucket.count && bucket.valued === 0) {
            return '<span class="mm-vv-muted" title="Not valued: no moon scan and no real chunk on record">&ndash;</span>';
        }
        return iskCell(bucket.value);
    }

    function zoneCell(bucket, key) {
        const zone = (bucket.zones || {})[key] || { value: 0, count: 0 };
        if (!zone.count) { return '<td class="mm-vv-num mm-vv-muted">&ndash;</td>'; }
        return '<td class="mm-vv-num">' + bucketValue(zone) + ' <small class="mm-vv-muted">(' + zone.count + ')</small></td>';
    }

    function header(columns, extra) {
        return '<thead><tr>' + extra.first + columns.map(c =>
            '<th class="mm-vv-num"><span class="mm-vv-dot" style="background:' + esc(c.colour) + '"></span>' + esc(c.name) + '</th>'
        ).join('') + extra.last + '</tr></thead>';
    }

    function zoneBoxes(data) {
        const boxes = data.columns.map(c => {
            const zone = data.totals.zones[c.key] || { value: 0, volume: 0, count: 0 };
            const local = c.from ? ' title="Your time: ' + esc(localTime(c.from) + ' to ' + localTime(c.to)) + '"' : '';
            return '<div class="mm-vv-zone" style="border-left-color:' + esc(c.colour) + '"' + local + '>' +
                '<div><strong>' + esc(c.name) + '</strong> <small>' + esc(hours(c)) + '</small></div>' +
                '<div class="mm-vv-big">' + bucketValue(zone) + (zone.count && zone.valued === 0 ? '' : ' ISK') + '</div>' +
                '<small>' + m3(zone.volume) + ', ' + zone.count + ' pull' + (zone.count === 1 ? '' : 's') + '</small>' +
                '</div>';
        });
        if (data.split) {
            boxes.push('<div class="mm-vv-zone" style="border-left-color:#764ba2">' +
                '<div><strong>All timezones</strong></div>' +
                '<div class="mm-vv-big">' + bucketValue(data.totals) + (data.totals.count && data.totals.valued === 0 ? '' : ' ISK') + '</div>' +
                '<small>' + m3(data.totals.volume) + ', ' + data.totals.count + ' pull' + (data.totals.count === 1 ? '' : 's') + '</small>' +
                '</div>');
        }
        return '<div class="mm-vv-zones">' + boxes.join('') + '</div>';
    }

    function bucketTable(rows, columns, labelOf, first) {
        let html = '<div class="table-responsive"><table class="table table-sm table-dark table-striped">' +
            header(columns, { first: '<th>' + first + '</th>', last: '<th class="mm-vv-num">Total</th><th class="mm-vv-num">m³</th>' }) + '<tbody>';
        rows.forEach(row => {
            html += '<tr><td>' + esc(labelOf(row)) + '</td>' + columns.map(c => zoneCell(row, c.key)).join('') +
                '<td class="mm-vv-num"><strong>' + bucketValue(row) + '</strong></td><td class="mm-vv-num">' + m3(row.volume) + '</td></tr>';
        });
        return html + '</tbody></table></div>';
    }

    function pullRow(pull, columns, withCycle) {
        const column = columns.find(c => c.key === pull.zone) || columns[0];
        let length = pull.days === null ? '&ndash;' : pull.days.toFixed(1) + ' d';
        if (pull.capped) { length += ' <span class="text-warning" title="The gap is longer than the longest extraction, so the drill sits idle for the rest">(longest)</span>'; }
        if (pull.short) { length += ' <span class="text-warning" title="Less time than the shortest extraction: counted as 6 days">(shortest)</span>'; }
        return '<tr>' + (withCycle ? '<td>' + (pull.cycle || '') + '</td>' : '') +
            '<td>' + esc(pull.arrival) + '</td>' +
            '<td>' + esc(pull.structure_name) + (pull.moon_name ? '<br><small class="mm-vv-muted">' + esc(pull.moon_name) + '</small>' : '') + '</td>' +
            '<td><span class="mm-vv-dot" style="background:' + esc(column.colour) + '"></span>' + esc(column.name) + '</td>' +
            '<td><span class="mm-vv-kind mm-vv-kind-' + esc(pull.kind) + '">' + esc(KINDS[pull.kind] || pull.kind) + '</span></td>' +
            '<td class="mm-vv-num">' + length + '</td>' +
            '<td class="mm-vv-num">' + m3(pull.volume) + '</td>' +
            '<td class="mm-vv-num">' + (pull.source === 'none' ? '<span class="mm-vv-muted">&ndash;</span>' : iskCell(pull.value)) + '</td>' +
            '<td><small class="mm-vv-muted">' + esc(SOURCES[pull.source] || pull.source) + '</small></td></tr>';
    }

    function pullTable(pulls, columns, withCycle) {
        return '<div class="table-responsive"><table class="table table-sm table-dark table-striped mb-0"><thead><tr>' +
            (withCycle ? '<th>Cycle</th>' : '') +
            '<th>Arrival (EVE)</th><th>Refinery</th><th>Timezone</th><th>Pull</th><th class="mm-vv-num">Length</th>' +
            '<th class="mm-vv-num">m³</th><th class="mm-vv-num">Value</th><th>Valued from</th></tr></thead><tbody>' +
            pulls.map(p => pullRow(p, columns, withCycle)).join('') + '</tbody></table></div>';
    }

    function daysTable(data, id) {
        let html = '<div class="table-responsive"><table class="table table-sm table-dark mb-0" id="' + id + '-days">' +
            header(data.columns, { first: '<th>Day (EVE)</th>', last: '<th class="mm-vv-num">Total</th><th class="mm-vv-num">m³</th>' }) + '<tbody>';
        data.days.forEach((day, i) => {
            html += '<tr class="mm-vv-day" data-day="' + i + '" title="Show the pulls"><td><i class="fas fa-caret-right mm-vv-muted"></i> ' + esc(day.label) + '</td>' +
                data.columns.map(c => zoneCell(day, c.key)).join('') +
                '<td class="mm-vv-num"><strong>' + bucketValue(day) + '</strong></td><td class="mm-vv-num">' + m3(day.volume) + '</td></tr>';
        });
        return html + '</tbody></table></div>';
    }

    function resourcesTables(resources) {
        if (!resources || (!resources.ores.length && !resources.materials.length)) {
            return '<p class="small mm-vv-muted mb-0">Nothing to show: none of these pulls could be valued.</p>';
        }
        const ores = '<table class="table table-sm table-dark table-striped"><thead><tr><th>Ore</th><th class="mm-vv-num">Units</th><th class="mm-vv-num">m³</th><th class="mm-vv-num">Refined value</th></tr></thead><tbody>' +
            resources.ores.map(o => '<tr><td>' + esc(o.name) + '</td><td class="mm-vv-num">' + qty(o.quantity) + '</td><td class="mm-vv-num">' + m3(o.volume) + '</td><td class="mm-vv-num">' + iskCell(o.value) + '</td></tr>').join('') +
            '</tbody></table>';
        const materials = '<table class="table table-sm table-dark table-striped"><thead><tr><th>Refines into</th><th class="mm-vv-num">Units</th><th class="mm-vv-num">Value</th></tr></thead><tbody>' +
            resources.materials.map(m => '<tr><td>' + esc(m.name) + '</td><td class="mm-vv-num">' + qty(m.quantity) + '</td><td class="mm-vv-num">' + iskCell(m.value) + '</td></tr>').join('') +
            '</tbody></table>';
        return '<div class="row"><div class="col-lg-6 table-responsive">' + ores + '</div><div class="col-lg-6 table-responsive">' + materials + '</div></div>';
    }

    function notes(data) {
        let html = '';
        if (data.unvalued && data.unvalued.length) {
            html += '<div class="mm-vv-note mm-vv-note-warn">Not valued, as their moon has no scan and their refinery no real chunk on record yet: ' +
                esc(data.unvalued.join(', ')) + '. Their pulls are still counted.</div>';
        }
        const capped = data.pulls.filter(p => p.capped).length;
        if (capped) {
            html += '<div class="mm-vv-note mm-vv-note-warn">' + capped + ' pull(s) come more than 56 days after the one before. ' +
                'An extraction can\'t run longer, so they are valued at 56 days and the drill sits idle for the rest.</div>';
        }
        const rigged = Object.keys(data.yield_rigs || {});
        if (rigged.length) {
            html += '<div class="mm-vv-note">Valued with the yield rig fitted on ' + esc(rigged.join(', ')) + '.</div>';
        }
        return html;
    }

    function drawChart(canvasId, data) {
        if (typeof Chart === 'undefined' || !data.weeks.length) { return; }
        if (charts[canvasId]) { charts[canvasId].destroy(); }
        const el = document.getElementById(canvasId);
        if (!el) { return; }
        charts[canvasId] = new Chart(el.getContext('2d'), {
            type: 'bar',
            data: {
                labels: data.weeks.map(w => w.label.replace('Week of ', '')),
                datasets: data.columns.map(c => ({
                    label: c.name,
                    data: data.weeks.map(w => (w.zones[c.key] || {}).value || 0),
                    backgroundColor: c.colour,
                    stack: 'value',
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true, ticks: { color: '#cbd5e1' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                    y: { stacked: true, ticks: { color: '#cbd5e1', callback: v => isk(v) }, grid: { color: 'rgba(255,255,255,0.08)' } },
                },
                plugins: {
                    legend: { labels: { color: '#e2e8f0' } },
                    tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': ' + isk(ctx.raw) + ' ISK' } },
                },
            },
        });
    }

    function wireDays($root, data, id) {
        $root.on('click', '#' + id + '-days .mm-vv-day', function () {
            const $row = $(this);
            const $next = $row.next('.mm-vv-detail');
            $row.find('i').toggleClass('fa-caret-right fa-caret-down');
            if ($next.length) { $next.remove(); return; }
            const day = data.days[parseInt($row.data('day'), 10)];
            const pulls = day.pulls.map(i => data.pulls[i]);
            $row.after('<tr class="mm-vv-detail"><td colspan="' + (data.columns.length + 3) + '">' + pullTable(pulls, data.columns, false) + '</td></tr>');
        });
    }

    /**
     * The planner's panel: the window the calendar shows.
     */
    function renderPlanner($root, data) {
        const id = 'mmvv-planner';
        if (!data.pulls.length) {
            $root.html('<p class="mm-vv-muted mb-0">Nothing planned, running or arrived in these three months yet.</p>');
            return;
        }
        $root.off('click').html(
            zoneBoxes(data) + notes(data) +
            '<h6>Per week</h6><div class="mm-vv-chart"><canvas id="' + id + '-chart"></canvas></div>' +
            bucketTable(data.weeks, data.columns, w => w.label, 'Week (Mon to Sun)') +
            '<h6>Per day <small class="mm-vv-muted">click a day for its pulls</small></h6>' + daysTable(data, id) +
            '<h6>Resources</h6>' + resourcesTables(data.resources)
        );
        drawChart(id + '-chart', data);
        wireDays($root, data, id);
    }

    /**
     * The Blueprints tab: every cycle the projection covers.
     */
    function renderBlueprint($root, data) {
        const id = 'mmvv-blueprint';
        if (!data.pulls.length) {
            $root.html('<p class="mm-vv-muted mb-0">' + (data.skipped && data.skipped.length
                ? 'None of these pulls can be planned from that start date. Pick a later one.'
                : 'Add pulls to the pattern to see what it would be worth.') + '</p>');
            return;
        }

        const cycles = data.cycles.map(c => ({ label: 'Cycle ' + c.cycle, value: c.value, volume: c.volume, count: c.count, valued: c.valued, zones: c.zones }));
        const last = data.cycles[data.cycles.length - 1];
        const weekdays = data.weekdays.days.filter(d => d.count);

        let resources = '<select class="form-control form-control-sm d-inline-block w-auto mb-2" id="' + id + '-res">' +
            data.cycles.map(c => '<option value="' + c.cycle + '"' + (c === last ? ' selected' : '') + '>Cycle ' + c.cycle + '</option>').join('') +
            '<option value="all">Every cycle</option></select><div id="' + id + '-res-body"></div>';

        let skipped = '';
        if (data.skipped && data.skipped.length) {
            skipped = '<div class="mm-vv-note mm-vv-note-warn">' + data.skipped.length + ' pull(s) left out: ' +
                data.skipped.slice(0, 6).map(s => esc(s.structure_name + ', ' + s.arrival + ', ' + s.reason)).join('; ') +
                (data.skipped.length > 6 ? '; and ' + (data.skipped.length - 6) + ' more' : '') + '.</div>';
        }

        $root.off('click change').html(
            zoneBoxes(data) + notes(data) + skipped +
            '<h6>Per cycle</h6>' + bucketTable(cycles, data.columns, c => c.label, 'Cycle') +
            (data.cycles.length > 1
                ? '<p class="small mm-vv-muted">Cycle 1 starts from when each moon last arrived, so it can differ. From cycle 2 each pull runs the length of the blueprint.</p>'
                : '') +
            '<h6>Per weekday, cycle ' + data.weekdays.cycle + '</h6>' +
            bucketTable(weekdays, data.columns, d => d.label, 'Day') +
            '<h6>Per week</h6><div class="mm-vv-chart"><canvas id="' + id + '-chart"></canvas></div>' +
            bucketTable(data.weeks, data.columns, w => w.label, 'Week (Mon to Sun)') +
            '<h6>Resources</h6>' + resources +
            '<h6>Every pull</h6>' + pullTable(data.pulls, data.columns, true)
        );

        function showResources() {
            const pick = $('#' + id + '-res').val();
            const cycle = data.cycles.find(c => String(c.cycle) === pick);
            $('#' + id + '-res-body').html(resourcesTables(cycle ? cycle.resources : data.resources));
        }
        $root.on('change', '#' + id + '-res', showResources);
        showResources();
        drawChart(id + '-chart', data);
    }

    /**
     * The apply dialog: what the cycles about to be written are worth.
     */
    function renderApply($root, data) {
        if (!data.pulls.length) { $root.empty(); return; }
        const cycles = data.cycles.map(c => ({ label: 'Cycle ' + c.cycle, value: c.value, volume: c.volume, count: c.count, valued: c.valued, zones: c.zones }));
        $root.html('<h6 class="mt-2">What these cycles are worth</h6>' + notes(data) +
            bucketTable(cycles, data.columns, c => c.label, 'Cycle') +
            '<p class="small mm-vv-muted mb-2">From the moon scans, or each refinery\'s last real chunk where a moon has no scan. ' +
            'Cycle 1 starts from when each moon last arrived. The Blueprints tab has the full breakdown.</p>');
    }

    return { isk: isk, renderPlanner: renderPlanner, renderBlueprint: renderBlueprint, renderApply: renderApply };
})();
</script>
@endpush
@endonce
