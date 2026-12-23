@php
    $entry = fn ($value) => filled($value) ? $value : '-';
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">View Temperature Deviation</h1>
        <div class="flex flex-wrap gap-2">
            @role(['Supply Chain Officer', 'QA Staff', 'QA Supervisor'])
                <a href="{{ route('app.temperature-deviations.edit', $deviation) }}" class="btn" data-variant="outline">
                    <x-ui-icon name="pencil" /> Edit
                </a>
            @endrole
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
                'Location' => $entry($deviation->location?->location_name),
                'Room' => $entry($deviation->room?->room_name),
                'Serial Number' => $entry($deviation->serialNumber?->serial_number),
                'Storage Temperature Standards' => $deviation->roomTemperature
                    ? $deviation->roomTemperature->temperature_start.'°C to '.$deviation->roomTemperature->temperature_end.'°C'
                    : '-',
            ]],
            'Date & Time' => [2, [
                'Date' => \Carbon\Carbon::parse($deviation->date)->format('d/m/Y'),
                'Time' => \Carbon\Carbon::parse($deviation->time)->format('H:i'),
            ]],
            'Reviewed & Acknowledged' => [2, [
                'Reviewed By' => $entry($deviation->reviewed_by),
                'Acknowledged By' => $entry($deviation->acknowledged_by),
            ]],
            'Temperature Deviation & Reason' => [2, [
                'Temperature Deviation' => $entry($deviation->temperature_deviation),
                'Reason for Deviation' => $entry($deviation->deviation_reason),
            ]],
            'Length of Temperature Deviation & Risk Analysis' => [2, [
                'Length of Temperature Deviation' => $entry($deviation->length_temperature_deviation),
                'Risk Analysis' => $entry($deviation->risk_analysis),
            ]],
        ] as $heading => [$columns, $entries])
            <section @class(['space-y-3 rounded-xl border border-border bg-card p-5', 'lg:col-span-2' => $columns === 4])>
                <h2 class="font-semibold">{{ $heading }}</h2>
                <dl @class(['grid gap-4', 'sm:grid-cols-2' => $columns === 2, 'sm:grid-cols-2 lg:grid-cols-4' => $columns === 4])>
                    @foreach ($entries as $label => $value)
                        <div>
                            <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                            <dd class="text-sm font-medium break-words">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
</div>
