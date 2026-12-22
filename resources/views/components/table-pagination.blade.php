@props(['paginator', 'perPage', 'position' => 'bottom', 'perPageOptions' => [10, 20, 50, 100]])

@if ($paginator->total() > 0)
    @php($page = $paginator->getPageName())
    <div @class([
        'grid items-center gap-3 border-border lg:grid-cols-[1fr_auto_1fr]',
        'mb-3 border-b pb-3' => $position === 'top',
        'mt-3 border-t pt-3' => $position !== 'top',
    ])>
        <p class="text-sm text-muted-foreground">
            Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} results
        </p>

        <div class="flex items-center gap-2 text-sm">
            <label for="per-page-{{ $position }}">Rows per page</label>
            <select id="per-page-{{ $position }}" class="input h-8 w-auto py-1 text-sm" wire:model.live="perPage">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>

        <nav class="flex flex-wrap items-center gap-1 lg:justify-end" aria-label="Pagination">
            <button type="button" class="btn" data-variant="outline" data-size="sm"
                wire:click="previousPage('{{ $page }}')" @disabled($paginator->onFirstPage())>Previous</button>
            @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
                @if ($link['url'] === null)
                    <span class="px-1 text-muted-foreground">…</span>
                @else
                    <button type="button" class="btn" data-size="sm" data-variant="{{ $link['active'] ? 'primary' : 'ghost' }}"
                        wire:click="gotoPage({{ (int) $link['label'] }}, '{{ $page }}')"
                        @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</button>
                @endif
            @endforeach
            <button type="button" class="btn" data-variant="outline" data-size="sm"
                wire:click="nextPage('{{ $page }}')" @disabled(! $paginator->hasMorePages())>Next</button>
        </nav>
    </div>
@endif
