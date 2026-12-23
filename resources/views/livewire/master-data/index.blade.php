<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        <div class="flex flex-wrap gap-2">
            @if ($actions)
                @include($actions)
            @endif
            @if ($creatable)
                <a href="{{ route("{$routeName}.create") }}" class="btn" data-variant="primary">
                    <x-ui-icon name="plus" /> New {{ $singular }}
                </a>
            @endif
        </div>
    </div>

    <section class="min-w-0 rounded-xl border border-border bg-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="field w-full max-w-sm">
                <label for="search" class="sr-only">Search {{ $plural }}</label>
                <input id="search" type="search" class="input" placeholder="Search..." wire:model.live.debounce.300ms="search">
            </div>
            @if ($filters)
                @include($filters)
            @endif
        </div>

        @php($selectable = $bulkDelete || $bulkActions)

        @if ($selected !== [])
            <div class="mb-3 flex flex-wrap gap-2">
                @if ($bulkActions)
                    @include($bulkActions)
                @endif
                @if ($bulkDelete)
                    <x-confirm-dialog action="deleteSelected" title="Delete selected {{ $plural }}?" :description="$deleteWarning"
                        confirm="Delete" data-variant="destructive" data-size="sm">
                        <x-ui-icon name="trash" /> Delete selected ({{ count($selected) }})
                    </x-confirm-dialog>
                @endif
            </div>
        @endif

        <x-table-pagination :paginator="$rows" :per-page="$perPage" position="top" />

        <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    <tr>
                        @if ($selectable)
                            <th scope="col" class="w-10 px-3 py-2">
                                <input type="checkbox" class="input" aria-label="Select all on this page"
                                    wire:click="toggleSelectPage(@js($rows->getCollection()->modelKeys()))"
                                    @checked($rows->isNotEmpty() && array_diff(array_map(strval(...), $rows->getCollection()->modelKeys()), $selected) === [])>
                            </th>
                        @endif
                        @foreach ($columns as $key => $column)
                            @if (isset($column['sort']))
                                <x-sort-header :column="$key" :label="$column['label']" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                            @else
                                <th scope="col" class="px-3 py-2">{{ $column['label'] }}</th>
                            @endif
                        @endforeach
                        <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr wire:key="row-{{ $row->getKey() }}"
                            @if ($viewable) data-row-href="{{ route("{$routeName}.show", $row) }}" @endif
                            @class(['border-b border-border last:border-0 hover:bg-muted/50', 'cursor-pointer' => $viewable])>
                            @if ($selectable)
                                <td class="px-3 py-2 align-top">
                                    <input type="checkbox" class="input" value="{{ $row->getKey() }}" wire:model.live="selected"
                                        aria-label="Select {{ $singular }} {{ $row->getKey() }}">
                                </td>
                            @endif
                            @foreach ($columns as $column)
                                @php($value = $column['value']($row))
                                <td class="px-3 py-2 align-top">
                                    @switch($column['type'] ?? 'text')
                                        @case('boolean')
                                            <x-ui-icon :name="$value ? 'check' : 'x'" @class(['size-4', 'text-destructive' => ! $value]) />
                                            <span class="sr-only">{{ $value ? 'Yes' : 'No' }}</span>
                                            @break
                                        @case('badge')
                                            <span class="badge" data-variant="{{ isset($column['variant']) ? $column['variant']($row) : 'secondary' }}">{{ $value }}</span>
                                            @break
                                        @case('badges')
                                            <div class="flex flex-wrap gap-1">
                                                @forelse ($value as $item)
                                                    <span class="badge" data-variant="secondary">{{ $item }}</span>
                                                @empty
                                                    -
                                                @endforelse
                                            </div>
                                            @break
                                        @default
                                            {{ filled($value) ? $value : '-' }}
                                    @endswitch
                                </td>
                            @endforeach
                            <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                                {{-- Extra actions wrap so Edit and Delete stay on screen. --}}
                                <div @class(['inline-flex justify-end', 'w-72 flex-wrap' => $rowActions === 'livewire.users._row-actions'])>
                                    @if ($viewable)
                                        <a href="{{ route("{$routeName}.show", $row) }}" class="btn" data-variant="ghost" data-size="sm">
                                            <x-ui-icon name="eye" /> View
                                        </a>
                                    @endif
                                    @if ($rowActions)
                                        @include($rowActions)
                                    @endif
                                    @if ($editable)
                                        <a href="{{ route("{$routeName}.edit", $row) }}" class="btn" data-variant="ghost" data-size="sm">
                                            <x-ui-icon name="pencil" /> Edit
                                        </a>
                                    @endif
                                    @if ($rowDelete)
                                        <x-confirm-dialog action="delete({{ $row->getKey() }})" title="Delete this {{ $singular }}?"
                                            :description="$deleteWarning" confirm="Delete" data-variant="destructive" data-size="sm">
                                            <x-ui-icon name="trash" /> Delete
                                        </x-confirm-dialog>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + ($selectable ? 2 : 1) }}" class="px-3 py-8 text-center text-muted-foreground">No {{ $plural }} found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$rows" :per-page="$perPage" position="bottom" />
    </section>
</div>
