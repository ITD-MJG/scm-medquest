<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">All Temperature & Humidity</h1>
        <div class="flex flex-wrap gap-2">
            <livewire:temperature-humidities.export />
            @if ($canCreate)
                <a href="{{ route('app.temperature-humidities.create') }}" class="btn" data-variant="primary">
                    <x-ui-icon name="plus" /> New Temperature & Humidity
                </a>
            @endif
        </div>
    </div>

    @if ($showWarning)
        <p class="rounded-lg border border-border bg-amber-50 px-4 py-3 text-sm font-medium dark:bg-amber-950/25" role="note">
            *** Untuk update data: cari nama ruangan lalu scroll ke kanan, setelah itu klik tombol edit. Jangan membuat data baru untuk menghindari duplikasi data! ***
        </p>
    @endif

    <section class="min-w-0 rounded-xl border border-border bg-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="field w-full max-w-sm">
                <label for="search" class="sr-only">Search temperature & humidity</label>
                <input id="search" type="search" class="input" placeholder="Search..." wire:model.live.debounce.300ms="search">
            </div>

            {{-- wire:ignore.self keeps the dropdown open while the room list updates. --}}
            <div class="popover ml-auto">
                <button id="sheet-filter-trigger" type="button" class="btn w-fit" data-variant="outline" data-size="lg"
                    aria-expanded="false" aria-controls="sheet-filter-popover" wire:ignore.self>
                    <x-ui-icon name="filter" />
                    <span>Filter</span>
                    @if ($activeFilterCount > 0)
                        <span class="badge" data-variant="secondary" data-filter-count="{{ $activeFilterCount }}">{{ $activeFilterCount }}</span>
                    @endif
                </button>
                <div id="sheet-filter-popover" class="w-72 max-w-[calc(100vw-2rem)] overflow-visible!" data-popover
                    data-align="end" aria-hidden="true" inert wire:ignore.self>
                    <form class="flex flex-col gap-3" wire:submit.prevent="applyFilters">
                        <x-combobox name="pendingLocation" label="Location" :options="$locations" :value="$pendingLocation"
                            placeholder="All locations" wire:model.live="pendingLocation" />

                        <x-combobox name="pendingRoom" label="Room" :options="$rooms" :value="$pendingRoom"
                            placeholder="All rooms" :disabled="$pendingLocation === ''" wire:model.live="pendingRoom" />

                        <div class="field">
                            <label for="periodFilter">Period</label>
                            <input id="periodFilter" type="month" class="input" wire:model="pendingPeriod">
                        </div>

                        <button type="button" class="btn w-full" data-variant="primary" wire:click="applyFilters"
                            onclick="this.closest('.popover')?.querySelector(':scope > button')?.click()">
                            <x-ui-icon name="filter" />
                            <span>Apply Filter</span>
                        </button>

                        @if ($activeFilterCount > 0 || $pendingLocation !== '' || $pendingPeriod !== '')
                            <button type="button" class="btn w-full" data-variant="ghost" wire:click="resetFilters">
                                <x-ui-icon name="refresh-cw" />
                                <span>Reset filters</span>
                            </button>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <div class="mb-3 flex flex-wrap items-center gap-4 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" class="input" wire:model.live="showRoom"> Room column</label>
            <label class="flex items-center gap-2"><input type="checkbox" class="input" wire:model.live="showSerial"> Serial Number column</label>
            @if ($selected !== [])
                <x-confirm-dialog action="deleteSelected" title="Delete selected sheets?"
                    description="Their temperature deviations are deleted too."
                    confirm="Delete" data-variant="destructive" data-size="sm">
                    <x-ui-icon name="trash" /> Delete selected ({{ count($selected) }})
                </x-confirm-dialog>
            @endif
        </div>

        <x-table-pagination :paginator="$sheets" :per-page="$perPage" position="top" />

        <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    <tr>
                        <th scope="col" class="w-10 px-3 py-2">
                            <input type="checkbox" class="input" aria-label="Select all on this page"
                                wire:click="toggleSelectPage(@js($sheets->getCollection()->modelKeys()))"
                                @checked($sheets->isNotEmpty() && $sheets->getCollection()->every(fn ($sheet) => in_array((string) $sheet->id, $selected, true)))>
                        </th>
                        <th scope="col" class="px-3 py-2">Date</th>
                        <th scope="col" class="px-3 py-2">Period</th>
                        <th scope="col" class="px-3 py-2">Location</th>
                        @if ($showRoom) <th scope="col" class="px-3 py-2" data-column="room">Room</th> @endif
                        @if ($showSerial) <th scope="col" class="px-3 py-2" data-column="serial">Serial Number</th> @endif
                        @foreach (\App\Models\TemperatureHumidity::TIME_SLOTS as $slot)
                            <th scope="col" class="px-3 py-2">{{ substr($slot, 0, 2) }}:{{ substr($slot, 2) }}</th>
                        @endforeach
                        <th scope="col" class="px-3 py-2">Reviewed By</th>
                        <th scope="col" class="px-3 py-2">Acknowledged By</th>
                        <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sheets as $sheet)
                        <tr wire:key="sheet-{{ $sheet->id }}" class="border-b border-border last:border-0">
                            <td class="px-3 py-2 align-top">
                                <input type="checkbox" class="input" value="{{ $sheet->id }}" wire:model.live="selected"
                                    aria-label="Select sheet of {{ $sheet->room?->room_name }}, {{ \Carbon\Carbon::parse($sheet->date)->format('d M Y') }}">
                            </td>
                            <td class="px-3 py-2 align-top">{{ \Carbon\Carbon::parse($sheet->date)->format('d') }}</td>
                            <td class="px-3 py-2 align-top">
                                {{ strtoupper(\Carbon\Carbon::parse($sheet->period)->format('M')) }}<br>{{ \Carbon\Carbon::parse($sheet->period)->format('Y') }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">
                                {{ $sheet->location?->location_name }}<br>{{ $sheet->room?->room_name }}<br>{{ $sheet->serialNumber?->serial_number }}
                            </td>
                            @if ($showRoom) <td class="px-3 py-2 align-top">{{ $sheet->room?->room_name }}</td> @endif
                            @if ($showSerial) <td class="px-3 py-2 align-top">{{ $sheet->serialNumber?->serial_number }}</td> @endif
                            @foreach (\App\Models\TemperatureHumidity::TIME_SLOTS as $slot)
                                @include('livewire.temperature-humidities._cell', ['cell' => \App\Support\Temperature\SheetCells::for($sheet, $slot)])
                            @endforeach
                            <td class="whitespace-nowrap px-3 py-2 align-top">{{ $sheet->reviewed_by ?: '-' }}</td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">{{ $sheet->acknowledged_by ?: '-' }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                                <a href="{{ route('app.temperature-humidities.show', $sheet->id) }}" class="btn" data-variant="ghost" data-size="sm">
                                    <x-ui-icon name="eye" /> View
                                </a>
                                @if (in_array($sheet->id, $modifiable, true))
                                    <a href="{{ route('app.temperature-humidities.edit', $sheet->id) }}" class="btn" data-variant="ghost" data-size="sm">
                                        <x-ui-icon name="pencil" /> Edit
                                    </a>
                                    <x-confirm-dialog action="delete({{ $sheet->id }})" title="Delete this sheet?"
                                        description="Its temperature deviations are deleted too."
                                        confirm="Delete" data-variant="destructive" data-size="sm">
                                        <x-ui-icon name="trash" /> Delete
                                    </x-confirm-dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="17" class="px-3 py-8 text-center text-muted-foreground">No temperature & humidity records found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$sheets" :per-page="$perPage" position="bottom" />
    </section>

    <livewire:pdf-export-status />
</div>
