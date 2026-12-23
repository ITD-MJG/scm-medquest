<div class="ml-auto flex gap-2">
    <x-filter-popover name="log" :count="$activeFilterCount"
        :resettable="$pendingType !== '' || $pendingStatus !== '' || $pendingSuccess !== ''">
        <x-combobox name="pendingType" label="Notification Type" :options="\App\Livewire\NotificationLogs\Index::TYPES" :value="$pendingType"
            wire:model.live="pendingType" />
        <x-combobox name="pendingStatus" label="Status" :options="['sent' => 'Sent', 'failed' => 'Failed', 'pending' => 'Pending']"
            :value="$pendingStatus" wire:model.live="pendingStatus" />
        <x-combobox name="pendingSuccess" label="Success Status" :options="['1' => 'Successful', '0' => 'Failed']" :value="$pendingSuccess"
            wire:model.live="pendingSuccess" />
    </x-filter-popover>
</div>
