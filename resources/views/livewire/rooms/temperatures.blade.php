@php($deleteWarning = 'Temperature sheets and deviations that use it are deleted too.')

<section class="min-w-0 rounded-xl border border-border bg-card p-4">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Room Temperatures</h2>
        <button type="button" class="btn" data-variant="primary" wire:click="create">
            <x-ui-icon name="plus" /> New room temperature
        </button>
    </div>

    @if ($formOpen)
        <form wire:submit="save" class="mb-4 grid items-start gap-3 rounded-lg border border-border p-4 sm:grid-cols-2" novalidate>
            @foreach (['temperature_start' => 'Temperature Start', 'temperature_end' => 'Temperature End'] as $key => $label)
                <div class="field" data-invalid="{{ $errors->has($key) ? 'true' : 'false' }}">
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input id="{{ $key }}" type="number" step="any" class="input" wire:model="{{ $key }}"
                        aria-invalid="{{ $errors->has($key) ? 'true' : 'false' }}">
                    @error($key) <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <div class="flex gap-2 sm:col-span-2">
                <button type="submit" class="btn" data-variant="primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                <button type="button" class="btn" data-variant="outline" wire:click="closeForm">Cancel</button>
            </div>
        </form>
    @endif

    @if ($selected !== [])
        <div class="mb-3">
            <x-confirm-dialog action="deleteSelected" title="Delete selected room temperatures?" :description="$deleteWarning"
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
                    <th scope="col" class="px-3 py-2">Temperature Start</th>
                    <th scope="col" class="px-3 py-2">Temperature End</th>
                    <x-sort-header column="created_at" label="Created At" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                    <x-sort-header column="updated_at" label="Updated At" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="temperature-{{ $row->id }}" class="border-b border-border last:border-0 hover:bg-muted/50">
                        <td class="px-3 py-2 align-top">
                            <input type="checkbox" class="input" value="{{ $row->id }}" wire:model.live="selected"
                                aria-label="Select room temperature {{ $row->id }}">
                        </td>
                        <td class="px-3 py-2 align-top">{{ $row->temperature_start }}°C</td>
                        <td class="px-3 py-2 align-top">{{ $row->temperature_end }}°C</td>
                        <td class="px-3 py-2 align-top">{{ $row->created_at?->format('M j, Y H:i:s') }}</td>
                        <td class="px-3 py-2 align-top">{{ $row->updated_at?->format('M j, Y H:i:s') }}</td>
                        <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                            <button type="button" class="btn" data-variant="ghost" data-size="sm" wire:click="edit({{ $row->id }})">
                                <x-ui-icon name="pencil" /> Edit
                            </button>
                            <x-confirm-dialog action="delete({{ $row->id }})" title="Delete this room temperature?"
                                :description="$deleteWarning" confirm="Delete" data-variant="destructive" data-size="sm">
                                <x-ui-icon name="trash" /> Delete
                            </x-confirm-dialog>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-muted-foreground">No room temperatures found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-table-pagination :paginator="$rows" :per-page="$perPage" position="bottom" />
</section>
