<div class="ml-auto flex gap-2">
    <x-filter-popover name="product" :count="$sourceFilter !== '' ? 1 : 0" :resettable="$pendingSource !== ''">
        <x-combobox name="pendingSource" label="Source" :options="$sources" :value="$pendingSource"
            placeholder="All sources" wire:model.live="pendingSource" />
    </x-filter-popover>
</div>
