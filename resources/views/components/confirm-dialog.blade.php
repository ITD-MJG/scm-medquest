@props(['action', 'title', 'description' => null, 'confirm' => 'Confirm'])

<div x-data class="inline-flex">
    <button type="button" x-on:click="$refs.dialog.showModal()"
        {{ $attributes->class('btn')->merge(['data-variant' => 'outline']) }}>{{ $slot }}</button>

    <dialog x-ref="dialog" aria-label="{{ $title }}"
        class="m-auto w-[min(28rem,calc(100vw-2rem))] rounded-xl border border-border bg-card p-5 text-left text-card-foreground shadow-lg backdrop:bg-black/50">
        <h2 class="text-lg font-semibold">{{ $title }}</h2>
        @if ($description)
            <p class="mt-2 text-sm text-muted-foreground">{{ $description }}</p>
        @endif
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="btn" data-variant="outline" x-on:click="$refs.dialog.close()">Cancel</button>
            <button type="button" class="btn" data-variant="{{ $attributes->get('data-variant') === 'destructive' ? 'destructive' : 'primary' }}"
                wire:click="{{ $action }}" x-on:click="$refs.dialog.close()">{{ $confirm }}</button>
        </div>
    </dialog>
</div>
