@props(['title' => null, 'breadcrumbs' => []])

@php
    $appName = config('app.name');
    $user = auth()->user();
    $displayName = $user->name;
    $displayEmail = $user->email;
    $userInitials = \Illuminate\Support\Str::upper(collect(preg_split('/\s+/', trim($displayName)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''));

    if (filled($title)) {
        $breadcrumbs = $title === 'Dashboard'
            ? [['label' => 'Dashboard']]
            : [['label' => 'Dashboard', 'url' => route('app.dashboard')], ...$breadcrumbs, ['label' => $title]];
    }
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

        <script>
            if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-dvh bg-background text-foreground antialiased">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-primary focus:px-3 focus:py-2 focus:text-sm focus:font-medium focus:text-primary-foreground"
        >
            Skip to content
        </a>

        <x-app-sidebar />

        <div class="flex min-h-dvh min-w-0 flex-col">
            <header class="sticky top-0 z-30 border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80">
                <div class="mx-auto flex h-14 w-full max-w-[1600px] items-center gap-2 px-4 lg:px-6">
                <button
                    type="button"
                    class="btn md:hidden"
                    data-variant="ghost"
                    data-size="icon"
                    data-sidebar-toggle="app-sidebar"
                    aria-controls="app-sidebar"
                    aria-expanded="false"
                    aria-label="Open navigation"
                >
                    <x-ui-icon name="menu" />
                </button>

                <nav aria-label="Breadcrumb" class="breadcrumb min-w-0 flex-1">
                    @if ($breadcrumbs !== [])
                        <ol class="flex-nowrap gap-2 overflow-hidden text-sm">
                            @foreach ($breadcrumbs as $crumb)
                                @if (! $loop->first)
                                    <li aria-hidden="true" @class(['hidden sm:inline-flex' => ! $loop->last])>
                                        <span aria-hidden="true" class="text-muted-foreground">
                                            <x-ui-icon name="chevron-right" class="size-3.5" />
                                        </span>
                                    </li>
                                @endif
                                <li @class([
                                    'min-w-0',
                                    'hidden sm:inline-flex' => ! $loop->last,
                                ]) @if ($loop->last) aria-current="page" @endif>
                                    @if (filled($crumb['url'] ?? null))
                                        <a href="{{ $crumb['url'] }}" class="truncate text-muted-foreground transition-colors hover:text-foreground" @if ($loop->last) aria-current="page" @endif>
                                            {{ $crumb['label'] }}
                                        </a>
                                    @else
                                        <span @class([
                                            'truncate',
                                            'font-semibold text-foreground' => $loop->last,
                                            'text-muted-foreground' => ! $loop->last,
                                        ])>
                                            {{ $crumb['label'] }}
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </nav>

                <button
                    type="button"
                    class="btn"
                    data-variant="ghost"
                    data-size="icon-lg"
                    data-theme-toggle
                    aria-label="Toggle theme"
                >
                    <x-ui-icon name="sun" class="size-5 shrink-0 hidden dark:block" />
                    <x-ui-icon name="moon" class="size-5 shrink-0 dark:hidden" />
                </button>

                <div class="dropdown-menu">
                    <button
                        type="button"
                        id="account-menu-trigger"
                        class="btn h-auto gap-2 px-2 text-sm"
                        data-variant="ghost"
                        data-size="lg"
                        aria-haspopup="menu"
                        aria-controls="account-menu"
                        aria-expanded="false"
                    >
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                            {{ $userInitials }}
                        </span>
                        <span class="hidden max-w-40 truncate font-medium sm:inline">{{ $displayName }}</span>
                        <x-ui-icon name="chevron-down" class="size-4 shrink-0 text-muted-foreground" />
                    </button>
                    <div
                        id="account-menu-popover"
                        class="w-72 max-w-[calc(100vw-2rem)] overflow-hidden! p-0!"
                        data-popover
                        data-align="end"
                        aria-hidden="true"
                    >
                        <div role="menu" id="account-menu" class="flex flex-col" aria-labelledby="account-menu-trigger">
                            <div class="flex items-center gap-3 border-b border-border bg-muted/30 px-4 py-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary">
                                    {{ $userInitials }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold">{{ $displayName }}</p>
                                    <p class="truncate text-xs text-muted-foreground">{{ $displayEmail }}</p>
                                </div>
                            </div>
                            <div class="p-1.5">
                                <a
                                    role="menuitem"
                                    tabindex="-1"
                                    href="{{ route('app.profile') }}"
                                    class="flex items-center gap-2.5 rounded-md px-3 py-2 text-sm text-foreground transition-colors hover:bg-muted focus:bg-muted focus:outline-none"
                                >
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                                        <x-ui-icon name="user" class="size-4" />
                                    </span>
                                    <span class="flex-1">Profile</span>
                                    <x-ui-icon name="chevron-right" class="size-4 text-muted-foreground/70" />
                                </a>
                            </div>
                            <div class="border-t border-border p-1.5">
                                <form method="POST" action="{{ route('app.logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        role="menuitem"
                                        tabindex="-1"
                                        class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-left text-sm text-destructive transition-colors hover:bg-destructive/10 focus:bg-destructive/10 focus:outline-none"
                                    >
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-destructive/10 text-destructive">
                                            <x-ui-icon name="log-out" class="size-4" />
                                        </span>
                                        <span class="flex-1">Log out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </header>

            <main id="main-content" class="mx-auto w-full max-w-[1600px] flex-1 p-4 lg:p-6">
                {{ $slot }}
            </main>
        </div>

        <x-toaster>
            <x-signature-reminder />
        </x-toaster>

        @livewireScripts
    </body>
</html>
