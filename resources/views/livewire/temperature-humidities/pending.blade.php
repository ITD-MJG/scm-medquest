<div class="space-y-4">
    <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>

    <section class="min-w-0 rounded-xl border border-border bg-card p-4">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                @if ($canSign && $selected !== [])
                    <x-confirm-dialog action="signSelected" :title="$signLabel" description="Are you sure you would like to do this?" data-size="sm">
                        <x-ui-icon name="check" /> {{ $signLabel }} ({{ count($selected) }})
                    </x-confirm-dialog>
                @endif
            </div>
            <input type="search" class="input w-full sm:w-64" placeholder="Search" aria-label="Search"
                wire:model.live.debounce.300ms="search">
        </div>

        <x-table-pagination :paginator="$sheets" :per-page="$perPage" position="top" />

        <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    <tr>
                        @if ($canSign)
                            <th scope="col" class="w-10 px-3 py-2">
                                <input type="checkbox" class="input" aria-label="Select all on this page"
                                    wire:click="toggleSelectPage(@js($sheets->getCollection()->modelKeys()))"
                                    @checked($sheets->isNotEmpty() && $sheets->getCollection()->every(fn ($sheet) => in_array((string) $sheet->id, $selected, true)))>
                            </th>
                        @endif
                        <th scope="col" class="px-3 py-2">Date</th>
                        <th scope="col" class="px-3 py-2">Period</th>
                        <th scope="col" class="px-3 py-2">Location</th>
                        @foreach (\App\Models\TemperatureHumidity::TIME_SLOTS as $slot)
                            <th scope="col" class="px-3 py-2">{{ substr($slot, 0, 2) }}:{{ substr($slot, 2) }}</th>
                        @endforeach
                        <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sheets as $sheet)
                        <tr wire:key="sheet-{{ $sheet->id }}" data-row-href="{{ route('app.temperature-humidities.show', $sheet->id) }}"
                            class="cursor-pointer border-b border-border last:border-0 hover:bg-muted/50">
                            @if ($canSign)
                                <td class="px-3 py-2 align-top">
                                    <input type="checkbox" class="input" value="{{ $sheet->id }}" wire:model.live="selected"
                                        aria-label="Select sheet of {{ $sheet->room?->room_name }}, {{ \Carbon\Carbon::parse($sheet->date)->format('d M Y') }}">
                                </td>
                            @endif
                            <td class="px-3 py-2 align-top">{{ \Carbon\Carbon::parse($sheet->date)->format('d') }}</td>
                            <td class="px-3 py-2 align-top">
                                {{ strtoupper(\Carbon\Carbon::parse($sheet->period)->format('M')) }}<br>{{ \Carbon\Carbon::parse($sheet->period)->format('Y') }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 align-top">
                                {{ $sheet->location?->location_name }}<br>{{ $sheet->room?->room_name }}<br>{{ $sheet->serialNumber?->serial_number }}
                            </td>
                            @foreach (\App\Models\TemperatureHumidity::TIME_SLOTS as $slot)
                                @include('livewire.temperature-humidities._cell', ['cell' => \App\Support\Temperature\SheetCells::for($sheet, $slot, strictDeviation: true)])
                            @endforeach
                            <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                                <a href="{{ route('app.temperature-humidities.show', $sheet->id) }}" class="btn" data-variant="ghost" data-size="sm">
                                    <x-ui-icon name="eye" /> View
                                </a>
                                @if ($canSign)
                                    <x-confirm-dialog action="sign({{ $sheet->id }})" :title="$signLabel"
                                        description="Are you sure you would like to do this?" data-size="sm">
                                        <x-ui-icon name="check" /> {{ $signLabel }}
                                    </x-confirm-dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="px-3 py-8 text-center text-muted-foreground">{{ $emptyText }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$sheets" :per-page="$perPage" position="bottom" />
    </section>
</div>
