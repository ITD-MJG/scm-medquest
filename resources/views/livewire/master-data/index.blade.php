<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        <div class="flex flex-wrap gap-2">
            @if ($actions)
                @include($actions)
            @endif
            <a href="{{ route("{$routeName}.create") }}" class="btn" data-variant="primary">
                <x-ui-icon name="plus" /> New {{ $singular }}
            </a>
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

        @if ($selected !== [])
            <div class="mb-3">
                <x-confirm-dialog action="deleteSelected" title="Delete selected {{ $plural }}?" :description="$deleteWarning"
                    confirm="Delete" data-variant="destructive" data-size="sm">
                    <x-ui-icon name="trash" /> Delete selected ({{ count($selected) }})
                </x-confirm-dialog>
            </div>
        @endif

        <x-table-pagination :paginator="$rows" :per-page="$perPage" position="top" />

        <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    <tr>
                        <th scope="col" class="w-10 px-3 py-2">
                            <input type="checkbox" class="input" aria-label="Select all on this page"
                                wire:click="toggleSelectPage(@js($rows->getCollection()->modelKeys()))"
                                @checked($rows->isNotEmpty() && array_diff(array_map(strval(...), $rows->getCollection()->modelKeys()), $selected) === [])>
                        </th>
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
                            <td class="px-3 py-2 align-top">
                                <input type="checkbox" class="input" value="{{ $row->getKey() }}" wire:model.live="selected"
                                    aria-label="Select {{ $singular }} {{ $row->getKey() }}">
                            </td>
                            @foreach ($columns as $column)
                                @php($value = $column['value']($row))
                                <td class="px-3 py-2 align-top">
                                    @switch($column['type'] ?? 'text')
                                        @case('boolean')
                                            <x-ui-icon :name="$value ? 'check' : 'x'" @class(['size-4', 'text-destructive' => ! $value]) />
                                            <span class="sr-only">{{ $value ? 'Yes' : 'No' }}</span>
                                            @break
                                        @case('badge')
                                            <span class="badge" data-variant="secondary">{{ $value }}</span>
                                            @break
                                        @default
                                            {{ filled($value) ? $value : '-' }}
                                    @endswitch
                                </td>
                            @endforeach
                            <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                                @if ($viewable)
                                    <a href="{{ route("{$routeName}.show", $row) }}" class="btn" data-variant="ghost" data-size="sm">
                                        <x-ui-icon name="eye" /> View
                                    </a>
                                @endif
                                <a href="{{ route("{$routeName}.edit", $row) }}" class="btn" data-variant="ghost" data-size="sm">
                                    <x-ui-icon name="pencil" /> Edit
                                </a>
                                @if ($rowDelete)
                                    <x-confirm-dialog action="delete({{ $row->getKey() }})" title="Delete this {{ $singular }}?"
                                        :description="$deleteWarning" confirm="Delete" data-variant="destructive" data-size="sm">
                                        <x-ui-icon name="trash" /> Delete
                                    </x-confirm-dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + 2 }}" class="px-3 py-8 text-center text-muted-foreground">No {{ $plural }} found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$rows" :per-page="$perPage" position="bottom" />
    </section>
</div>
