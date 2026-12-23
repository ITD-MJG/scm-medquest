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

        <x-table-pagination :paginator="$deviations" :per-page="$perPage" position="top" />

        <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-border text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    <tr>
                        @if ($canSign)
                            <th scope="col" class="w-10 px-3 py-2">
                                <input type="checkbox" class="input" aria-label="Select all on this page"
                                    wire:click="toggleSelectPage(@js($deviations->getCollection()->modelKeys()))"
                                    @checked($deviations->isNotEmpty() && $deviations->getCollection()->every(fn ($row) => in_array((string) $row->id, $selected, true)))>
                            </th>
                        @endif
                        <x-sort-header column="date" label="Date (Tanggal)" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                        <th scope="col" class="px-3 py-2">Location / Room / Temp</th>
                        <x-sort-header column="time" label="Time (Jam)" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                        @foreach (['Temperature Deviation (°C)', 'Reason for Deviation', 'Length of Temperature Deviation (Menit/Jam)', 'PIC (SCM)', 'Risk Analysis of impact deviation', 'Analyzed by (QA)'] as $label)
                            <th scope="col" class="px-3 py-2">{{ $label }}</th>
                        @endforeach
                        <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deviations as $row)
                        <tr wire:key="deviation-{{ $row->id }}" data-row-href="{{ route('app.temperature-deviations.show', $row->id) }}"
                            class="cursor-pointer border-b border-border last:border-0 hover:bg-muted/50">
                            @if ($canSign)
                                <td class="px-3 py-2 align-top">
                                    <input type="checkbox" class="input" value="{{ $row->id }}" wire:model.live="selected"
                                        aria-label="Select deviation of {{ $row->room?->room_name }}, {{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}">
                                </td>
                            @endif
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
                            <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                                <a href="{{ route('app.temperature-deviations.show', $row->id) }}" class="btn" data-variant="ghost" data-size="sm">
                                    <x-ui-icon name="eye" /> View
                                </a>
                                @if ($canSign)
                                    <x-confirm-dialog action="sign({{ $row->id }})" :title="$signLabel"
                                        description="Are you sure you would like to do this?" data-size="sm">
                                        <x-ui-icon name="check" /> {{ $signLabel }}
                                    </x-confirm-dialog>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-3 py-8 text-center text-muted-foreground">{{ $emptyText }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table-pagination :paginator="$deviations" :per-page="$perPage" position="bottom" />
    </section>
</div>
