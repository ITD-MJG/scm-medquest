<div class="space-y-4">
    <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>

    <form wire:submit="save" class="space-y-4" novalidate>
        @foreach (collect($fields)->groupBy(fn (array $field) => $field['section'] ?? '', preserveKeys: true) as $section => $group)
            <section class="space-y-4 rounded-xl border border-border bg-card p-5" wire:key="section-{{ $section }}">
                @isset($sections[$section])
                    <div>
                        <h2 class="text-lg font-semibold">{{ $sections[$section]['title'] }}</h2>
                        @isset($sections[$section]['description'])
                            <p class="text-sm text-muted-foreground">{{ $sections[$section]['description'] }}</p>
                        @endisset
                    </div>
                @endisset
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($group as $key => $field)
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
                                    @elseif ($field['type'] === 'multiselect')
                                        <div id="{{ $key }}" role="group" aria-label="{{ $field['label'] }}"
                                            class="flex max-h-56 flex-col gap-2 overflow-y-auto rounded-md border border-border p-3">
                                            @foreach ($field['options'] as $value => $label)
                                                <label class="flex items-center gap-2 text-sm font-normal" wire:key="{{ $key }}-{{ $value }}">
                                                    <input type="checkbox" class="input" value="{{ $value }}" wire:model="data.{{ $key }}" @disabled($disabled)>
                                                    {{ $label }}
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif ($field['type'] === 'select')
                                        <select id="{{ $key }}" class="input" {{ ($field['live'] ?? false) ? 'wire:model.live' : 'wire:model' }}="data.{{ $key }}" aria-invalid="{{ $invalid }}" @disabled($disabled)>
                                            <option value="">Select an option</option>
                                            @foreach ($field['options'] as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input id="{{ $key }}" type="{{ $field['type'] }}" class="input" wire:model="data.{{ $key }}"
                                            @if ($field['type'] === 'password') autocomplete="new-password" @endif
                                            aria-invalid="{{ $invalid }}" @disabled($disabled)>
                                    @endif
                                    @isset($field['help'])
                                        <p class="text-sm text-muted-foreground">{{ $field['help'] }}</p>
                                    @endisset
                                    @error("{$error}.*") <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                                    @error($error) <p class="text-sm text-destructive" role="alert">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="flex gap-2">
            <button type="submit" class="btn" data-variant="primary" wire:loading.attr="disabled" wire:target="save">Save</button>
            <a href="{{ route("{$routeName}.index") }}" class="btn" data-variant="outline">Cancel</a>
        </div>
    </form>

    @if ($below)
        @include($below)
    @endif
</div>
