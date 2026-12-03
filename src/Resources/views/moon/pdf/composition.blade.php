@if(!$row['moon_id'])
    <span class="muted">Moon not known</span>
@elseif(!$row['scanned'])
    <span class="muted">Not scanned</span>
@else
    @foreach($row['composition'] as $ore)
        {{ $ore['name'] }} {{ rtrim(rtrim(number_format($ore['percent'], 1), '0'), '.') }}%<br>
    @endforeach
@endif
