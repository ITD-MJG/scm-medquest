@props(['alt' => 'Medquest'])

<img
    src="{{ asset('images/medquest-logo.png') }}"
    alt="{{ $alt }}"
    width="2094"
    height="496"
    {{ $attributes->merge(['class' => 'h-8 w-auto']) }}
>
