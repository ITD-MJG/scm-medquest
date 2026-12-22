<td class="whitespace-nowrap px-3 py-2 align-top text-xs">
    <div @class(['font-semibold text-destructive' => $cell['alert']]) @if ($cell['alert']) data-alert @endif>
        <div>Time: {{ $cell['time'] }}</div>
        <div>Temp: {{ $cell['temp'] }} °C</div>
        <div>Humidity: {{ $cell['rh'] }}%</div>
        <div>PIC: {{ $cell['pic'] }}</div>
    </div>
    @if ($cell['deviationUrl'])
        <a href="{{ $cell['deviationUrl'] }}" class="btn mt-1" data-variant="destructive" data-size="sm">{{ $linkLabel ?? 'View Deviation' }}</a>
    @endif
</td>
