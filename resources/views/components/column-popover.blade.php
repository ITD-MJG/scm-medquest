@props([
    'name',
    'columns',
])

{{-- wire:ignore.self keeps the dropdown open while the table updates. --}}
<div class="popover">
    <button id="{{ $name }}-column-trigger" type="button" class="btn w-fit" data-variant="outline" data-size="lg"
        aria-expanded="false" aria-controls="{{ $name }}-column-popover" wire:ignore.self>
        <x-ui-icon name="columns" />
        <span>Column</span>
    </button>
    <div id="{{ $name }}-column-popover" class="w-64 max-w-[calc(100vw-2rem)]" data-popover data-align="end"
        aria-hidden="true" inert wire:ignore.self>
        <fieldset class="flex max-h-72 flex-col gap-2 overflow-y-auto">
            <legend class="sr-only">Visible columns</legend>
            @foreach ($columns as $key => $label)
                <label class="flex items-center gap-2 text-sm" wire:key="{{ $name }}-column-{{ $key }}">
                    <input type="checkbox" class="input" value="{{ $key }}" wire:model.live="visibleColumns"> {{ $label }}
                </label>
            @endforeach
        </fieldset>
    </div>
</div>
