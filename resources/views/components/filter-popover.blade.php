@props([
    'name',
    'count' => 0,
    'resettable' => false,
])

{{-- wire:ignore.self keeps the dropdown open while its options update. --}}
<div class="popover ml-auto">
    <button id="{{ $name }}-filter-trigger" type="button" class="btn w-fit" data-variant="outline" data-size="lg"
        aria-expanded="false" aria-controls="{{ $name }}-filter-popover" wire:ignore.self>
        <x-ui-icon name="filter" />
        <span>Filter</span>
        @if ($count > 0)
            <span class="badge" data-variant="secondary" data-filter-count="{{ $count }}">{{ $count }}</span>
        @endif
    </button>
    <div id="{{ $name }}-filter-popover" class="w-72 max-w-[calc(100vw-2rem)] overflow-visible!" data-popover data-align="end"
        aria-hidden="true" inert wire:ignore.self>
        <form class="flex flex-col gap-3" wire:submit.prevent="applyFilters">
            {{ $slot }}

            <button type="button" class="btn w-full" data-variant="primary" wire:click="applyFilters"
                onclick="this.closest('.popover')?.querySelector(':scope > button')?.click()">
                <x-ui-icon name="filter" />
                <span>Apply Filter</span>
            </button>

            @if ($count > 0 || $resettable)
                <button type="button" class="btn w-full" data-variant="ghost" wire:click="resetFilters">
                    <x-ui-icon name="refresh-cw" />
                    <span>Reset filters</span>
                </button>
            @endif
        </form>
    </div>
</div>
