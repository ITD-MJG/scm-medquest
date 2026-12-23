<div class="ml-auto flex gap-2">
    <x-filter-popover name="user" :count="$activeFilterCount"
        :resettable="$pendingRole !== '' || $pendingStatus !== '' || $pendingPasswordChange !== ''">
        <x-combobox name="pendingRole" label="Roles" :options="$roleOptions" :value="$pendingRole" wire:model.live="pendingRole" />
        <x-combobox name="pendingStatus" label="User Status" :options="['1' => 'Active', '0' => 'Inactive']" :value="$pendingStatus"
            placeholder="All users" wire:model.live="pendingStatus" />
        <x-combobox name="pendingPasswordChange" label="First Time Password Change" :options="['1' => 'Required', '0' => 'Not Required']"
            :value="$pendingPasswordChange" placeholder="All users" wire:model.live="pendingPasswordChange" />
    </x-filter-popover>
</div>
