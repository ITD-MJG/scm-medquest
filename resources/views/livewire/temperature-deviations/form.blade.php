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
            <h2 class="font-semibold">Date & Time</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['date' => ['Date', 'date', ! $deviationId], 'time' => ['Time', 'time', false]] as $field => [$label, $type, $readonly])
                    <div class="field" data-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" type="{{ $type }}" class="input read-only:bg-muted read-only:text-muted-foreground"
                            wire:model="{{ $field }}" required @readonly($readonly)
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

        @foreach ([
            ['Temperature Deviation & Reason (Filled by Staff / Security)', $writesDeviation, [
                'temperature_deviation' => ['Temperature deviation (°C)', false],
                'deviation_reason' => ['Reason for deviation', true],
            ]],
            ['Length of Temperature Deviation & Risk Analysis (Filled by QA Staff / Supervisor)', $writesAnalysis, [
                'length_temperature_deviation' => ['Length Temperature deviation (Minutes/Hours)', false],
                'risk_analysis' => ['Risk Analysis', true],
            ]],
        ] as [$heading, $writable, $fields])
            <section class="space-y-4 rounded-xl border border-border bg-card p-5">
                <h2 class="font-semibold">{{ $heading }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($fields as $field => [$label, $long])
                        <div class="field" data-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                            <label for="{{ $field }}">{{ $label }}</label>
                            @if ($long)
                                <textarea id="{{ $field }}" class="textarea" rows="3" maxlength="255" wire:model="{{ $field }}" @disabled(! $writable)
                                    aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"></textarea>
                            @else
                                <input id="{{ $field }}" type="text" class="input" wire:model="{{ $field }}" @disabled(! $writable)
                                    @if ($field === 'temperature_deviation') inputmode="decimal" @else maxlength="50" @endif
                                    aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                            @endif
                            @error($field) <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="flex gap-2">
            <button type="submit" class="btn" data-variant="primary" wire:loading.attr="disabled" wire:target="save">Save</button>
            <a href="{{ route('filament.dashboard.resources.temperature-deviations.index') }}" class="btn" data-variant="outline">Cancel</a>
        </div>
    </form>
</div>
