@php($deleteWarning = 'This cannot be undone.')

<section class="min-w-0 rounded-xl border border-border bg-card p-4">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Steps</h2>
        <button type="button" class="btn" data-variant="primary" wire:click="create">
            <x-ui-icon name="plus" /> New step
        </button>
    </div>

    @if ($formOpen)
        <form wire:submit="save" class="mb-4 grid items-start gap-3 rounded-lg border border-border p-4 sm:grid-cols-2" novalidate>
            <div class="field sm:col-span-2" data-invalid="{{ $errors->has('label') ? 'true' : 'false' }}">
                <label for="label">Label</label>
                <input id="label" type="text" class="input" wire:model="label" aria-invalid="{{ $errors->has('label') ? 'true' : 'false' }}">
                @error('label') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="field" data-invalid="{{ $errors->has('sequence') ? 'true' : 'false' }}">
                <label for="sequence">Sequence</label>
                <input id="sequence" type="number" class="input" wire:model="sequence" aria-invalid="{{ $errors->has('sequence') ? 'true' : 'false' }}">
                @error('sequence') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="field" data-invalid="{{ $errors->has('role_name') ? 'true' : 'false' }}">
                <label for="role_name">Required Role</label>
                <select id="role_name" class="input" wire:model="role_name" aria-invalid="{{ $errors->has('role_name') ? 'true' : 'false' }}">
                    <option value="">Select an option</option>
                    @foreach ($roleNames as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>
                @error('role_name') <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex gap-2 sm:col-span-2">
                <button type="submit" class="btn" data-variant="primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                <button type="button" class="btn" data-variant="outline" wire:click="closeForm">Cancel</button>
            </div>
        </form>
    @endif

    <div class="field mb-3 w-full max-w-sm">
        <label for="step-search" class="sr-only">Search steps</label>
        <input id="step-search" type="search" class="input" placeholder="Search..." wire:model.live.debounce.300ms="search">
    </div>

    @if ($selected !== [])
        <div class="mb-3">
            <x-confirm-dialog action="deleteSelected" title="Delete selected steps?" :description="$deleteWarning"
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
                    <x-sort-header column="sequence" label="Sequence" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                    <th scope="col" class="px-3 py-2">Label</th>
                    <x-sort-header column="role_name" label="Required Role" :sort-column="$sortColumn" :sort-direction="$sortDirection" />
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="step-{{ $row->id }}" class="border-b border-border last:border-0 hover:bg-muted/50">
                        <td class="px-3 py-2 align-top">
                            <input type="checkbox" class="input" value="{{ $row->id }}" wire:model.live="selected"
                                aria-label="Select step {{ $row->id }}">
                        </td>
                        <td class="px-3 py-2 align-top">{{ $row->sequence }}</td>
                        <td class="px-3 py-2 align-top">{{ $row->label }}</td>
                        <td class="px-3 py-2 align-top"><span class="badge" data-variant="secondary">{{ $row->role_name }}</span></td>
                        <td class="whitespace-nowrap px-3 py-2 text-right align-top">
                            <button type="button" class="btn" data-variant="ghost" data-size="sm" wire:click="edit({{ $row->id }})">
                                <x-ui-icon name="pencil" /> Edit
                            </button>
                            <x-confirm-dialog action="delete({{ $row->id }})" title="Delete this step?"
                                :description="$deleteWarning" confirm="Delete" data-variant="destructive" data-size="sm">
                                <x-ui-icon name="trash" /> Delete
                            </x-confirm-dialog>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-8 text-center text-muted-foreground">No steps found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-table-pagination :paginator="$rows" :per-page="$perPage" position="bottom" />
</section>
