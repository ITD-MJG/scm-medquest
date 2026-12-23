@props([
    'name',
    'label',
    'options' => [],
    'value' => '',
    'placeholder' => 'All',
    'disabled' => false,
])

@php
    $id = "field-{$name}";
    $value = (string) $value;
    $options = collect($options);
@endphp

<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    {{-- Basecoat builds its option list once, so new options or a new value need a new element. --}}
    <div class="combobox w-full" data-auto-highlight="true" wire:key="{{ $id }}-{{ md5($value.$disabled.$options->toJson()) }}">
        <input id="{{ $id }}" type="text" role="combobox" value="{{ $options->get($value, '') }}" placeholder="{{ $placeholder }}"
            autocomplete="off" autocorrect="off" spellcheck="false" aria-autocomplete="list" aria-expanded="false"
            aria-controls="{{ $id }}-listbox" @disabled($disabled)>
        <x-ui-icon name="chevron-down" class="combobox-trigger-icon" />
        <div id="{{ $id }}-popover" data-popover aria-hidden="true">
            <div id="{{ $id }}-listbox" role="listbox" aria-orientation="vertical">
                <div role="option" data-value="" aria-selected="{{ $value === '' ? 'true' : 'false' }}">{{ $placeholder }}</div>
                @foreach ($options as $optionValue => $optionLabel)
                    <div role="option" data-value="{{ $optionValue }}" aria-selected="{{ $value === (string) $optionValue ? 'true' : 'false' }}">{{ $optionLabel }}</div>
                @endforeach
            </div>
        </div>
        <input type="hidden" name="{{ $name }}" value="{{ $value }}" {{ $attributes->whereStartsWith('wire:') }}>
    </div>
</div>
