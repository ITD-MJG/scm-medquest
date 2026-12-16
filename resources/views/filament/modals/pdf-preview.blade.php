@props(['url'])

<div x-data="{ loading: true }" class="relative" style="height: 75vh;">
    <div
        x-show="loading"
        class="absolute inset-0 flex items-center justify-center gap-2 text-sm text-gray-500 dark:text-gray-400"
    >
        <x-filament::loading-indicator class="h-5 w-5" />
        Generating PDF…
    </div>

    <iframe
        src="{{ $url }}"
        title="PDF preview"
        class="h-full w-full rounded-lg border border-gray-200 dark:border-white/10"
        x-on:load="loading = false"
    ></iframe>
</div>
