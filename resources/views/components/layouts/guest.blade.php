@props(['title' => null])

@php
    $appName = config('app.name', 'Medquest SCM');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ filled($title) ? $title.' · '.$appName : $appName }}</title>

        <link rel="icon" type="image/png" href="{{ asset('images/medquest-favicon.png') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/medquest-favicon.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-dvh bg-background text-foreground antialiased">
        {{ $slot }}

        @livewireScripts
    </body>
</html>
