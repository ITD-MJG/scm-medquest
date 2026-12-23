<button type="button" class="btn" data-variant="ghost" data-size="sm" wire:click="test({{ $row->getKey() }})"
    wire:loading.attr="disabled" wire:target="test">
    <x-ui-icon name="refresh-cw" /> Test
</button>
