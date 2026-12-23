@php
    $entry = fn ($value) => filled($value) ? $value : '-';
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">View Temperature & Humidity</h1>
        <div class="flex flex-wrap gap-2">
            @if ($canEdit)
                <a href="{{ route('app.temperature-humidities.edit', $sheet->id) }}" class="btn" data-variant="primary">
                    <x-ui-icon name="pencil" /> Edit
                </a>
            @endif
            @if ($deviation)
                <a href="{{ route('app.temperature-deviations.show', $deviation->id) }}" class="btn" data-variant="outline">
                    <x-ui-icon name="triangle-alert" /> View Deviations
                </a>
            @endif
            @if ($canReview)
                <x-confirm-dialog action="review" title="Mark as Reviewed" description="Are you sure you would like to do this?">
                    <x-ui-icon name="check" /> Mark as Reviewed
                </x-confirm-dialog>
            @endif
            @if ($canAcknowledge)
                <x-confirm-dialog action="acknowledge" title="Mark as Acknowledged" description="Are you sure you would like to do this?">
                    <x-ui-icon name="check" /> Mark as Acknowledged
                </x-confirm-dialog>
            @endif
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ([
            'Location & Storage Temperature Standards' => [4, [
                'Location' => $entry($sheet->location?->location_name),
                'Room' => $entry($sheet->room?->room_name),
                'Serial Number' => $entry($sheet->serialNumber?->serial_number),
                'Storage Temperature Standards' => $sheet->roomTemperature
                    ? $sheet->roomTemperature->temperature_start.'°C to '.$sheet->roomTemperature->temperature_end.'°C'
                    : '-',
            ]],
            'Date & Period' => [2, [
                'Date' => \Carbon\Carbon::parse($sheet->date)->format('d/m/Y'),
                'Period' => strtoupper(\Carbon\Carbon::parse($sheet->period)->format('M Y')),
            ]],
            'Reviewed & Acknowledged' => [2, [
                'Reviewed By' => $entry($sheet->reviewed_by),
                'Acknowledged By' => $entry($sheet->acknowledged_by),
            ]],
        ] as $heading => [$columns, $entries])
            <section @class(['space-y-3 rounded-xl border border-border bg-card p-5', 'lg:col-span-2' => $columns === 4])>
                <h2 class="font-semibold">{{ $heading }}</h2>
                <dl @class(['grid gap-4', 'sm:grid-cols-2' => $columns === 2, 'sm:grid-cols-2 lg:grid-cols-4' => $columns === 4])>
                    @foreach ($entries as $label => $value)
                        <div>
                            <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                            <dd class="text-sm font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>

    <section class="space-y-3 rounded-xl border border-border bg-card p-5">
        <h2 class="font-semibold">Time Range</h2>
        <div class="grid gap-3 xl:grid-cols-2">
            @foreach (\App\Models\TemperatureHumidity::TIME_SLOTS as $slot)
                <div class="space-y-2 rounded-lg border border-border p-3">
                    <h3 class="text-sm font-semibold">{{ substr($slot, 0, 2) }}:{{ substr($slot, 2) }}</h3>
                    <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        @foreach ([
                            'Time' => $sheet->{"time_{$slot}"} ? \Carbon\Carbon::parse($sheet->{"time_{$slot}"})->format('H:i') : '-',
                            'Temperature' => $sheet->{"temp_{$slot}"} !== null ? $sheet->{"temp_{$slot}"}.' °C' : '-',
                            'Humidity' => $sheet->{"rh_{$slot}"} !== null ? $sheet->{"rh_{$slot}"}.'%' : 'N/A',
                            'PIC' => $entry($sheet->{"pic_{$slot}"}),
                        ] as $label => $value)
                            <div>
                                <dt class="text-muted-foreground">{{ $label }}</dt>
                                <dd class="font-medium">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endforeach
        </div>
    </section>
</div>
