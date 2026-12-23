<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">All Temperature Deviations</h1>
        <div class="flex flex-wrap gap-2">
            <livewire:temperature-deviations.export />
            @if ($canCreate)
                <a href="{{ route('app.temperature-deviations.create') }}" class="btn" data-variant="primary">
                    <x-ui-icon name="plus" /> New Temperature Deviation
                </a>
            @endif
        </div>
    </div>

    <section class="min-w-0 rounded-xl border border-border bg-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="field w-full max-w-sm">
                <label for="search" class="sr-only">Search temperature deviations</label>
                <input id="search" type="search" class="input" placeholder="Search..." wire:model.live.debounce.300ms="search">
            </div>

            <div class="ml-auto flex gap-2">
            <x-filter-popover name="deviation" :count="$activeFilterCount"
                :resettable="$pendingLocation !== '' || $pendingRoom !== '' || $pendingPeriod !== ''">
                <x-combobox name="pendingLocation" label="Location" :options="$locations" :value="$pendingLocation"
                    placeholder="All locations" wire:model.live="pendingLocation" />

                <x-combobox name="pendingRoom" label="Room" :options="$rooms" :value="$pendingRoom"
                    placeholder="All rooms" wire:model.live="pendingRoom" />

                <div class="field">
                    <label for="periodFilter">Period</label>
                    <input id="periodFilter" type="month" class="input" wire:model="pendingPeriod">
                </div>
            </x-filter-popover>
            <x-column-popover name="deviation" :columns="$columns" />
            </div>
        </div>

        @if ($selected !== [])
            <div class="mb-3">
                <x-confirm-dialog action="deleteSelected" title="Delete selected deviations?" description="This cannot be undone."
                    confirm="Delete" data-variant="destructive" data-size="sm">
                    <x-ui-icon name="trash" /> Delete selected ({{ count($selected) }})
                </x-confirm-dialog>
            </div>
        @endif

        <x-table-pagination :paginator="$deviations" :per-page="$perPage" position="top" />

        <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    <tr>
                        <th scope="col" class="w-10 px-3 py-2">
                            <input type="checkbox" class="input" aria-label="Select all on this page"
                                wire:click="toggleSelectPage(@js($deviations->getCollection()->modelKeys()))"
                                @checked($deviations->isNotEmpty() && $deviations->getCollection()->every(fn ($row) => in_array((string) $row->id, $selected, true)))>
                        </th>
                        @foreach ($columns as $key => $label)
                            @continue(! in_array($key, $visibleColumns, true))
                            @if (in_array($key, ['date', 'location_id', 'time'], true))
                                <x-sort-header :column="$key" :label="$label" :sort-column="$sortColumn" :sort-direction="$sortDirection" data-column="{{ $key }}" />
                            @else
                                <th scope="col" class="px-3 py-2" data-column="{{ $key }}">{{ $label }}</th>
                            @endif
                        @endforeach
                        <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deviations as $row)
                        <tr wire:key="deviation-{{ $row->id }}" data-row-href="{{ route('app.temperature-deviations.show', $row->id) }}"
                            class="cursor-pointer border-b border-border last:border-0 hover:bg-muted/50">
                            <td class="px-3 py-2 align-top">
                                <input type="checkbox" class="input" value="{{ $row->id }}" wire:model.live="selected"
                                    aria-label="Select deviation of {{ $row->room?->room_name }}, {{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}">
                            </td>
                            @if (in_array('date', $visibleColumns, true))
                                <td class="px-3 py-2 align-top">{{ \Carbon\Carbon::parse($row->date)->format('d/m/Y') }}</td>
                            @endif
                            @if (in_array('location_id', $visibleColumns, true))
                                <td class="whitespace-nowrap px-3 py-2 align-top">
                                    {{ $row->location?->location_name }}<br>{{ $row->room?->room_name }}<br>{{ $row->roomTemperature?->temperature_start }}°C to {{ $row->roomTemperature?->temperature_end }}°C
                                </td>
                            @endif
                            @if (in_array('time', $visibleColumns, true))
                                <td class="px-3 py-2 align-top">{{ \Carbon\Carbon::parse($row->time)->format('H:i') }}</td>
                            @endif
                            @if (in_array('temperature_deviation', $visibleColumns, true))
                                <td class="px-3 py-2 align-top">{{ $row->temperature_deviation }}</td>
                            @endif
                            @if (in_array('deviation_reason', $visibleColumns, true))
                                <td class="min-w-48 px-3 py-2 align-top">{{ $row->deviation_reason }}</td>
                            @endif
                            @if (in_array('length_temperature_deviation', $visibleColumns, true))
                                <td class="px-3 py-2 align-top">{{ $row->length_temperature_deviation }}</td>
                            @endif
                            @if (in_array('pic', $visibleColumns, true))
                                <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->pic }}</td>
                            @endif
                            @if (in_array('risk_analysis', $visibleColumns, true))
                                <td class="min-w-48 px-3 py-2 align-top">{{ $row->risk_analysis }}</td>
                            @endif
                            @if (in_array('analyzer_pic', $visibleColumns, true))
                                <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->analyzer_pic }}</td>
                            @endif
                            @if (in_array('reviewed_by', $visibleColumns, true))
                                <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->reviewed_by }}</td>
                            @endif
                            @if (in_array('acknowledged_by', $visibleColumns, true))
                                <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->acknowledged_by }}</td>
                            @endif
                            <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                                <a href="{{ route('app.temperature-deviations.show', $row->id) }}" class="btn" data-variant="ghost" data-size="sm">
                                    <x-ui-icon name="eye" /> View
                                </a>
                                @if ($canModify)
                                    <a href="{{ route('app.temperature-deviations.edit', $row->id) }}" class="btn" data-variant="ghost" data-size="sm">
                                        <x-ui-icon name="pencil" /> Edit
                                    </a>
                                    <x-confirm-dialog action="delete({{ $row->id }})" title="Delete this deviation?" description="This cannot be undone."
                                        confirm="Delete" data-variant="destructive" data-size="sm">
                                        <x-ui-icon name="trash" /> Delete
                                    </x-confirm-dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + 2 }}" class="px-3 py-8 text-center text-muted-foreground">No temperature deviations found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$deviations" :per-page="$perPage" position="bottom" />
    </section>

    <livewire:pdf-export-status />
</div>
