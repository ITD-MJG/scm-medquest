<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        <div class="flex flex-wrap gap-2">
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

    <form wire:submit="save" class="space-y-4" novalidate>
        @if ($errors->any())
            <p class="rounded-lg border border-destructive/50 bg-destructive/10 px-3 py-2 text-sm text-destructive" role="alert">
                Not saved. Check the marked fields.
            </p>
        @endif

        <section class="space-y-4 rounded-xl border border-border bg-card p-5">
            <h2 class="font-semibold">Date & Period</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['date' => ['Date', 'date'], 'period' => ['Period', 'month']] as $field => [$label, $type])
                    <div class="field" data-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" type="{{ $type }}" class="input" wire:model="{{ $field }}" required
                            aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                        @error($field) <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </section>

        <section class="space-y-4 rounded-xl border border-border bg-card p-5">
            <h2 class="font-semibold">Location & Storage Temperature Standards</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    'location_id' => ['Location', $locations, false],
                    'room_id' => ['Room', $rooms, ! $location_id],
                    'serial_number_id' => ['Serial Number', $serialNumbers, ! $room_id],
                    'room_temperature_id' => ['Room Temperature Standards', $standards, ! $room_id],
                ] as $field => [$label, $options, $disabled])
                    <div class="field" data-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <select id="{{ $field }}" class="input" wire:model.live="{{ $field }}" required @disabled($disabled)
                            aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                            <option value="">Select an option</option>
                            @foreach ($options as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error($field) <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </section>

        <section class="space-y-3 rounded-xl border border-border bg-card p-5">
            <h2 class="font-semibold">Time</h2>
            @foreach ($open as $slot => $isOpen)
                <fieldset class="rounded-lg border border-border p-3" wire:key="slot-{{ $slot }}">
                    <legend class="px-1 text-sm font-semibold">
                        {{ substr($slot, 0, 2) }}:{{ substr($slot, 2) }}
                        @unless ($isOpen) <span class="font-normal text-muted-foreground">(closed)</span> @endunless
                    </legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach (['time' => 'Time', 'temp' => 'Temperature (°C)', 'rh' => 'Humidity (%)'] as $name => $label)
                            @php($field = "{$name}_{$slot}")
                            <div class="field" data-invalid="{{ $errors->has("readings.{$field}") ? 'true' : 'false' }}">
                                <label for="{{ $field }}">{{ $label }}</label>
                                <input id="{{ $field }}" class="input read-only:bg-muted read-only:text-muted-foreground"
                                    type="{{ $name === 'time' ? 'time' : 'number' }}"
                                    @if ($name !== 'time') step="{{ $name === 'temp' ? '0.01' : 'any' }}" max="100" inputmode="decimal" @endif
                                    wire:model="readings.{{ $field }}" @readonly(! $isOpen)
                                    aria-invalid="{{ $errors->has("readings.{$field}") ? 'true' : 'false' }}">
                                @error("readings.{$field}") <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </section>

        <div class="flex gap-2">
            <button type="submit" class="btn" data-variant="primary" wire:loading.attr="disabled" wire:target="save">Save</button>
            <a href="{{ route('app.temperature-humidities.index') }}" class="btn" data-variant="outline">Cancel</a>
        </div>
    </form>
</div>
