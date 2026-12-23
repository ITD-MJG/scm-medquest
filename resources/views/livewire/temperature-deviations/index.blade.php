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
        <div class="mb-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="field">
                <label for="search">Search</label>
                <input id="search" type="search" class="input" wire:model.live.debounce.300ms="search">
            </div>
            @foreach (['locationFilter' => ['Location', $locations], 'roomFilter' => ['Room', $rooms]] as $field => [$label, $options])
                <div class="field">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <select id="{{ $field }}" class="input" wire:model.live="{{ $field }}">
                        <option value="">All</option>
                        @foreach ($options as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="field">
                <label for="periodFilter">Period</label>
                <input id="periodFilter" type="month" class="input" wire:model.live="periodFilter">
            </div>
        </div>

        <div class="mb-3 flex flex-wrap items-center gap-4 text-sm">
            <button type="button" class="btn" data-variant="ghost" data-size="sm" wire:click="resetFilters">Reset filters</button>
            @if ($selected !== [])
                <x-confirm-dialog action="deleteSelected" title="Delete selected deviations?" description="This cannot be undone."
                    confirm="Delete" data-variant="destructive" data-size="sm">
                    <x-ui-icon name="trash" /> Delete selected ({{ count($selected) }})
                </x-confirm-dialog>
            @endif
        </div>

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
                        <x-sort-header column="date" label="Date (Tanggal)" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                        <x-sort-header column="location_id" label="Location / Room / Temp" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                        <x-sort-header column="time" label="Time (Jam)" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                        @foreach (['Temperature Deviation (°C)', 'Reason for Deviation', 'Length of Temperature Deviation (Menit/Jam)', 'PIC (SCM)', 'Risk Analysis of impact deviation', 'Analyzed by (QA)', 'Reviewed by', 'Acknowledged by'] as $label)
                            <th scope="col" class="px-3 py-2">{{ $label }}</th>
                        @endforeach
                        <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deviations as $row)
                        <tr wire:key="deviation-{{ $row->id }}" class="border-b border-border last:border-0">
                            <td class="px-3 py-2 align-top">
                                <input type="checkbox" class="input" value="{{ $row->id }}" wire:model.live="selected"
                                    aria-label="Select deviation of {{ $row->room?->room_name }}, {{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}">
                            </td>
                            <td class="px-3 py-2 align-top">{{ \Carbon\Carbon::parse($row->date)->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">
                                {{ $row->location?->location_name }}<br>{{ $row->room?->room_name }}<br>{{ $row->roomTemperature?->temperature_start }}°C to {{ $row->roomTemperature?->temperature_end }}°C
                            </td>
                            <td class="px-3 py-2 align-top">{{ \Carbon\Carbon::parse($row->time)->format('H:i') }}</td>
                            <td class="px-3 py-2 align-top">{{ $row->temperature_deviation }}</td>
                            <td class="min-w-48 px-3 py-2 align-top">{{ $row->deviation_reason }}</td>
                            <td class="px-3 py-2 align-top">{{ $row->length_temperature_deviation }}</td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->pic }}</td>
                            <td class="min-w-48 px-3 py-2 align-top">{{ $row->risk_analysis }}</td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->analyzer_pic }}</td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->reviewed_by }}</td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">{{ $row->acknowledged_by }}</td>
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
                            <td colspan="13" class="px-3 py-8 text-center text-muted-foreground">No temperature deviations found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$deviations" :per-page="$perPage" position="bottom" />
    </section>

    <livewire:pdf-export-status />
</div>
