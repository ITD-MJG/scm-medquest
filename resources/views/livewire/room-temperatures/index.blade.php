<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">Room Temperatures</h1>
        <a href="{{ route('app.room-temperatures.create') }}" class="btn" data-variant="primary">
            <x-ui-icon name="plus" /> New room temperature
        </a>
    </div>

    <section class="rounded-xl border border-border bg-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                @if ($selected !== [])
                    <x-confirm-dialog action="deleteSelected" title="Delete selected room temperatures?"
                        description="Temperature sheets and deviations that use them are deleted too."
                        confirm="Delete" data-variant="destructive" data-size="sm">
                        <x-ui-icon name="trash" /> Delete selected ({{ count($selected) }})
                    </x-confirm-dialog>
                @endif
            </div>
            <input type="search" class="input w-full sm:w-64" placeholder="Search" aria-label="Search"
                wire:model.live.debounce.300ms="search">
        </div>

        <x-table-pagination :paginator="$records" :per-page="$perPage" position="top" />

        <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border">
                    <tr>
                        <th scope="col" class="w-10 px-3 py-2">
                            <input type="checkbox" class="input" aria-label="Select all on this page"
                                wire:click="toggleSelectPage(@js($records->pluck('id')))"
                                @checked($records->isNotEmpty() && $records->pluck('id')->every(fn ($id) => in_array((string) $id, $selected, true)))>
                        </th>
                        <x-sort-header label="Room" column="room" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                        <x-sort-header label="Temperature Range" column="range" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                        <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr wire:key="row-{{ $record->id }}" class="border-b border-border last:border-0">
                            <td class="px-3 py-2">
                                <input type="checkbox" class="input" value="{{ $record->id }}" wire:model.live="selected"
                                    aria-label="Select {{ $record->room?->room_name }}">
                            </td>
                            <td class="px-3 py-2">{{ $record->room?->room_name }}</td>
                            <td class="px-3 py-2">{{ $record->temperature_start }}°C to {{ $record->temperature_end }}°C</td>
                            <td class="px-3 py-2 text-right">
                                <a href="{{ route('app.room-temperatures.edit', $record) }}" class="btn" data-variant="ghost" data-size="sm">
                                    <x-ui-icon name="pencil" /> Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-8 text-center text-muted-foreground">No room temperatures found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$records" :per-page="$perPage" position="bottom" />
    </section>
</div>
