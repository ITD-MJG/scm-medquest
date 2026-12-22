<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        @if ($record)
            <x-confirm-dialog action="delete" title="Delete this room temperature?"
                description="Temperature sheets and deviations that use it are deleted too."
                confirm="Delete" data-variant="destructive">
                <x-ui-icon name="trash" /> Delete
            </x-confirm-dialog>
        @endif
    </div>

    <form wire:submit="save" class="space-y-4" novalidate>
        <section class="space-y-4 rounded-xl border border-border bg-card p-5">
            <h2 class="font-semibold">Room Temperature</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <div class="field" data-invalid="{{ $errors->has('room_id') ? 'true' : 'false' }}">
                    <label for="room_id">Room</label>
                    <select id="room_id" class="input" wire:model="room_id" aria-invalid="{{ $errors->has('room_id') ? 'true' : 'false' }}">
                        <option value="">Select an option</option>
                        @foreach ($rooms as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('room_id') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                </div>
                @foreach (['temperature_start' => 'Temperature Start (°C)', 'temperature_end' => 'Temperature End (°C)'] as $field => $label)
                    <div class="field" data-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" type="number" step="any" class="input" wire:model="{{ $field }}"
                            aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                        @error($field) <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex gap-2">
            <button type="submit" class="btn" data-variant="primary" wire:loading.attr="disabled">Save</button>
            <a href="{{ route('app.room-temperatures.index') }}" class="btn" data-variant="outline">Cancel</a>
        </div>
    </form>
</div>
