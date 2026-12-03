<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    @php
        $corporation = $data['corporation_name'] ?: ('Corporation ' . $data['corporation_id']);
        $refineries = array_values(array_filter($data['rows'], fn ($row) => $row['kind'] === 'refinery'));
        $drills = array_values(array_filter($data['rows'], fn ($row) => $row['kind'] === 'metenox'));
        $isk = fn ($value) => $value === null ? '' : number_format($value / 1000000, 1);
        $days = $data['days'];
        $assumed = $data['assumed_rig_tier'] === 1 ? 'Tech I' : 'Tech II';
        $fuel = $data['fuel'];
        $fuelNote = null;
        if ($data['include_metenox'] && $fuel) {
            $fuelNote = match ($fuel['status']) {
                'unavailable' => 'Fuel needs Manager Core and Structure Manager 2.0.5 or newer, neither of which answered, so fuel and profit are left empty.',
                'disabled' => 'Economics is switched off in Structure Manager, so fuel has no price and fuel and profit are left empty.',
                'unpriced' => 'Structure Manager has no price for the fuel yet, so fuel and profit are left empty.',
                default => 'Fuel is priced by Structure Manager\'s Fuel Economics: ' . number_format($fuel['blocks'][$days[0]]) . ' fuel blocks and '
                    . number_format($fuel['magmatic_gas'][$days[0]]) . ' Magmatic Gas over ' . $days[0] . ' days.',
            };
        }
        $generated = $data['generated_at']->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' EVE';
        $prices = $data['prices_updated_at'] ? \Carbon\Carbon::parse($data['prices_updated_at'])->format('Y-m-d H:i') . ' EVE' : 'never';
    @endphp
    <title>Moons of {{ $corporation }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 7px; color: #333; line-height: 1.35; padding: 12px; }
        .report-header { border-bottom: 3px solid #667eea; padding-bottom: 8px; margin-bottom: 10px; }
        .report-header h1 { font-size: 16px; color: #2c3e50; margin-bottom: 3px; }
        .report-header .meta { font-size: 8px; color: #7f8c8d; }
        h2 { font-size: 11px; color: #2c3e50; margin: 10px 0 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; page-break-inside: auto; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; page-break-after: auto; }
        th { background: #2c3e50; color: #fff; padding: 4px 4px; text-align: left; font-size: 6.5px; text-transform: uppercase; letter-spacing: 0.2px; vertical-align: bottom; }
        th.num, td.num { text-align: right; white-space: nowrap; }
        td { padding: 3px 4px; border-bottom: 1px solid #e3e6ea; vertical-align: top; }
        tr:nth-child(even) td { background: #f7f8fa; }
        .muted { color: #95a5a6; }
        .rig-yes { color: #1e8449; font-weight: bold; }
        .rig-no { color: #b9770e; font-weight: bold; }
        .rig-unknown { color: #7f8c8d; font-weight: bold; }
        .loss { color: #c0392b; }
        .notes { font-size: 7px; color: #555; margin-top: 6px; }
        .notes li { margin-left: 12px; margin-bottom: 2px; }
        .footer { text-align: center; font-size: 6.5px; color: #95a5a6; border-top: 1px solid #e3e6ea; padding-top: 5px; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="report-header">
        <h1>Moons of {{ $corporation }}</h1>
        <div class="meta">
            Generated {{ $generated }} &middot; Prices from {{ $prices }} &middot;
            Refined at {{ rtrim(rtrim(number_format($data['refining_efficiency'], 1), '0'), '.') }}% &middot; Values in millions of ISK
        </div>
    </div>

    @if(count($refineries) > 0)
        <h2>Refineries ({{ count($refineries) }})</h2>
        <table>
            <thead>
                <tr>
                    <th>Region</th>
                    <th>System</th>
                    <th>Planet</th>
                    <th>Moon</th>
                    <th>Full moon name</th>
                    <th>Structure</th>
                    <th>Composition</th>
                    <th>Yield rig</th>
                    @foreach($days as $d)
                        <th class="num">{{ $d }}d no rig</th>
                    @endforeach
                    @foreach($days as $d)
                        <th class="num">{{ $d }}d with rig</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($refineries as $row)
                    @php
                        $rig = $row['rig'];
                        $rigClass = 'rig-' . $rig['fitted'];
                        $rigLabel = match ($rig['fitted']) {
                            'yes' => 'Fitted',
                            'no' => 'None fitted',
                            default => 'Not visible',
                        };
                    @endphp
                    <tr>
                        <td>{{ $row['region'] }}</td>
                        <td>{{ $row['system'] }}</td>
                        <td>{{ $row['planet'] }}</td>
                        <td>{{ $row['moon'] }}</td>
                        <td>{{ $row['moon_name'] }}</td>
                        <td>{{ $row['structure'] }}<br><span class="muted">{{ $row['structure_type'] }}</span></td>
                        <td>
                            @include('mining-manager::moon.pdf.composition', ['row' => $row])
                        </td>
                        <td>
                            <span class="{{ $rigClass }}">{{ $rigLabel }}</span><br>
                            <span class="muted">{{ $rig['fitted_name'] ?? ($rig['valued_name'] . ' assumed') }}</span>
                        </td>
                        @foreach($days as $d)
                            <td class="num">{{ $isk($row['value'][$d]) }}</td>
                        @endforeach
                        @foreach($days as $d)
                            <td class="num">{{ $isk($row['value_with_rig'][$d]) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($data['include_metenox'])
        <h2>Metenox Moon Drills ({{ count($drills) }})</h2>
        @if(count($drills) > 0)
            <table>
                <thead>
                    <tr>
                        <th>Region</th>
                        <th>System</th>
                        <th>Planet</th>
                        <th>Moon</th>
                        <th>Full moon name</th>
                        <th>Structure</th>
                        <th>Composition</th>
                        @foreach($days as $d)
                            <th class="num">{{ $d }}d bay value</th>
                        @endforeach
                        @foreach($days as $d)
                            <th class="num">{{ $d }}d fuel</th>
                        @endforeach
                        @foreach($days as $d)
                            <th class="num">{{ $d }}d profit</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($drills as $row)
                        <tr>
                            <td>{{ $row['region'] }}</td>
                            <td>{{ $row['system'] }}</td>
                            <td>{{ $row['planet'] }}</td>
                            <td>{{ $row['moon'] }}</td>
                            <td>{{ $row['moon_name'] }}</td>
                            <td>{{ $row['structure'] }}</td>
                            <td>
                                @include('mining-manager::moon.pdf.composition', ['row' => $row])
                            </td>
                            @foreach($days as $d)
                                <td class="num">{{ $isk($row['value'][$d]) }}</td>
                            @endforeach
                            @foreach($days as $d)
                                <td class="num">{{ $isk($row['fuel'][$d]) }}</td>
                            @endforeach
                            @foreach($days as $d)
                                <td class="num {{ ($row['profit'][$d] ?? 0) < 0 ? 'loss' : '' }}">{{ $isk($row['profit'][$d]) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">SeAT lists no Metenox Moon Drill for this corporation.</p>
        @endif
    @endif

    <ul class="notes">
        <li>Each value is one extraction of that length, refined, at the prices above. A chunk is rarely mined out, so what members actually take is usually less.</li>
        <li>With rig uses the yield rig seen fitted. Where none is seen, or SeAT cannot see the refinery's rig slots, it assumes a {{ $assumed }} one ({{ $assumed === 'Tech I' ? '+2%' : '+2.4%' }}), so the two columns show what fitting one would add.</li>
        @if($data['include_metenox'])
            <li>A Metenox keeps only the moon materials, reprocessed at 40%, and fits no rig. Profit is the bay value less fuel; a Metenox pays no tax.</li>
            @if($fuelNote)
                <li>{{ $fuelNote }}</li>
            @endif
        @endif
    </ul>

    <div class="footer">Mining Manager &middot; {{ $generated }}</div>
</body>
</html>
