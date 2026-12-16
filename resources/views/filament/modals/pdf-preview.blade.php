@props(['url'])

{{-- Inline styles on purpose: Tailwind only emits utilities it has seen at build time, so a new view must not rely on them. --}}
<div x-data="{ loading: true }" style="position: relative; height: 75vh; width: 100%;">
    <div
        x-show="loading"
        style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; gap: 0.5rem; font-size: 0.875rem; opacity: 0.7;"
    >
        <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem;" />
        Generating PDF…
    </div>

    <iframe
        src="{{ $url }}"
        title="PDF preview"
        style="position: relative; display: block; width: 100%; height: 100%; border: 1px solid rgba(128, 128, 128, 0.3); border-radius: 0.5rem; background: transparent;"
        x-on:load="loading = false"
    ></iframe>
</div>
