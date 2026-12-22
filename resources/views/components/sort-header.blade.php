@props(['label', 'column', 'sortColumn' => '', 'sortDirection' => 'asc', 'align' => 'left'])

@php($active = $sortColumn === $column)

<th scope="col" aria-sort="{{ $active ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}"
    {{ $attributes->class(['px-3 py-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground', "text-{$align}"]) }}>
    <button type="button" class="inline-flex items-center gap-1 uppercase hover:text-foreground" wire:click="sortBy('{{ $column }}')">
        {{ $label }}
        <x-ui-icon :name="$active ? ($sortDirection === 'asc' ? 'chevron-up' : 'chevron-down') : 'arrow-up-down'" class="size-3.5" />
    </button>
</th>
