<div class="space-y-4">
    <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>

    <form wire:submit="save" class="space-y-4" novalidate>
        <section class="space-y-4 rounded-xl border border-border bg-card p-5">
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($fields as $key => $field)
                    @php
                        $error = "data.{$key}";
                        $disabled = $editing && ($field['createOnly'] ?? false);
                        $invalid = $errors->has($error) ? 'true' : 'false';
                    @endphp
                    <div @class(['md:col-span-2' => $field['wide'] ?? false]) wire:key="input-{{ $key }}">
                        @if ($field['type'] === 'combobox')
                            <x-combobox :name="$key" :label="$field['label']" :options="$field['options']" :value="$data[$key] ?? ''"
                                :error="$error" :disabled="$disabled" placeholder="Select an option" wire:model="data.{{ $key }}" />
                        @else
                            <div class="field" data-invalid="{{ $invalid }}">
                                <label for="{{ $key }}">{{ $field['label'] }}</label>
                                @if ($field['type'] === 'textarea')
                                    <textarea id="{{ $key }}" class="textarea" rows="3" wire:model="data.{{ $key }}"
                                        aria-invalid="{{ $invalid }}" @disabled($disabled)></textarea>
                                @elseif ($field['type'] === 'toggle')
                                    <input id="{{ $key }}" type="checkbox" role="switch" class="input" wire:model="data.{{ $key }}" @disabled($disabled)>
                                @elseif ($field['type'] === 'select')
                                    <select id="{{ $key }}" class="input" wire:model="data.{{ $key }}" aria-invalid="{{ $invalid }}" @disabled($disabled)>
                                        <option value="">Select an option</option>
                                        @foreach ($field['options'] as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input id="{{ $key }}" type="text" class="input" wire:model="data.{{ $key }}"
                                        aria-invalid="{{ $invalid }}" @disabled($disabled)>
                                @endif
                                @error($error) <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex gap-2">
            <button type="submit" class="btn" data-variant="primary" wire:loading.attr="disabled" wire:target="save">Save</button>
            <a href="{{ route("{$routeName}.index") }}" class="btn" data-variant="outline">Cancel</a>
        </div>
    </form>

    @if ($below)
        @include($below)
    @endif
</div>
