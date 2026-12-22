<div x-data @if ($pending) wire:poll.3s="check" @endif>
    <dialog x-ref="preview" wire:ignore.self aria-labelledby="pdf-preview-title"
        x-on:pdf-preview-open.window="$el.showModal()" x-on:close="$wire.close()"
        class="m-auto w-[min(80rem,calc(100vw-1rem))] rounded-xl border border-border bg-card p-4 text-left text-card-foreground shadow-lg backdrop:bg-black/50">
        <h2 id="pdf-preview-title" class="text-lg font-semibold">Preview PDF</h2>
        @if ($readyToken)
            <p class="mt-1 break-all text-sm text-muted-foreground">{{ $filename }}</p>
            <div wire:key="pdf-{{ $readyToken }}" x-data="{ loading: true }" class="relative mt-3 h-[75vh] w-full">
                <p x-show="loading" class="absolute inset-0 flex items-center justify-center gap-2 text-sm text-muted-foreground">
                    <x-ui-icon name="refresh-cw" class="size-4 animate-spin" /> Generating PDF…
                </p>
                <iframe src="{{ route('pdf-exports.preview', ['token' => $readyToken]) }}" title="PDF preview"
                    class="relative block h-full w-full rounded-lg border border-border" x-on:load="loading = false"></iframe>
            </div>
        @endif
        <div class="mt-3 flex justify-end">
            <button type="button" class="btn" data-variant="outline" x-on:click="$refs.preview.close()">Close</button>
        </div>
    </dialog>
</div>
