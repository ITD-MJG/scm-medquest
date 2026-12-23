<div x-data class="flex flex-wrap gap-2">
    <button type="button" class="btn" data-variant="outline" x-on:click="$refs.export.showModal()">
        <x-ui-icon name="download" /> Export
    </button>
    {{-- wire:ignore.self keeps the dialog open across updates. --}}
    <dialog x-ref="export" wire:ignore.self x-on:export-done.window="$el.close()" aria-labelledby="export-title"
        class="m-auto max-h-[90dvh] w-[min(32rem,calc(100vw-2rem))] overflow-y-auto rounded-xl border border-border bg-card p-5 text-left text-card-foreground shadow-lg backdrop:bg-black/50">
        <h2 id="export-title" class="text-lg font-semibold">Export Temperature Deviations</h2>
        <div class="mt-4 space-y-4">
            <div class="field" data-invalid="{{ $errors->has('location_id') ? 'true' : 'false' }}">
                <label for="export-location">Location</label>
                <select id="export-location" class="input" wire:model.live="location_id">
                    <option value="">Select an option</option>
                    @foreach ($locations as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('location_id') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
            </div>

            <fieldset class="space-y-2">
                <legend class="text-sm font-medium">Rooms</legend>
                <p class="text-sm text-muted-foreground">Leave all unticked for every room (XLSX only).</p>
                <div class="grid max-h-48 gap-2 overflow-y-auto sm:grid-cols-2">
                    @forelse ($rooms as $id => $name)
                        <label class="flex items-center gap-2 text-sm" wire:key="export-room-{{ $id }}">
                            <input type="checkbox" class="input" value="{{ $id }}" wire:model="room_ids"> {{ $name }}
                        </label>
                    @empty
                        <p class="text-sm text-muted-foreground">Choose a location first.</p>
                    @endforelse
                </div>
                @error('room_ids') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                @error('room_ids.*') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <div class="field">
                <label for="export-month-type">Month Type</label>
                <select id="export-month-type" class="input" wire:model.live="month_type">
                    <option value="this_month">This Month</option>
                    <option value="choose">Choose Month</option>
                </select>
            </div>
            @if ($month_type === 'choose')
                <div class="field" data-invalid="{{ $errors->has('chosen_month') ? 'true' : 'false' }}">
                    <label for="export-month">Choose Month</label>
                    <input id="export-month" type="month" class="input" wire:model="chosen_month">
                    @error('chosen_month') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                </div>
            @endif
        </div>

        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <button type="button" class="btn" data-variant="outline" x-on:click="$refs.export.close()">Cancel</button>
            <button type="button" class="btn" data-variant="outline" wire:click="exportPdf" wire:loading.attr="disabled">
                <x-ui-icon name="file-down" /> Export to PDF
            </button>
            <button type="button" class="btn" data-variant="primary" wire:click="exportExcel" wire:loading.attr="disabled">
                <x-ui-icon name="file-spreadsheet" /> Export to XLSX
            </button>
        </div>
    </dialog>
</div>
