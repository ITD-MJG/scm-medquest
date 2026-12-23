<aside id="app-sidebar" class="sidebar" data-side="left" data-breakpoint="768" aria-hidden="false">
    <nav aria-label="Primary navigation">
        <header class="border-b border-sidebar-border">
            <div class="relative flex items-center justify-center gap-2">
                <a href="{{ route('app.dashboard') }}" class="flex min-w-0 flex-col items-center gap-1 rounded-md px-1 py-1 text-center outline-hidden focus-visible:ring-2 focus-visible:ring-sidebar-ring">
                    <x-brand-logo class="h-7 w-auto" />
                    <span class="truncate text-sm font-semibold">{{ config('app.name') }}</span>
                </a>
                <button type="button" class="btn absolute top-1/2 right-0 -translate-y-1/2 md:hidden" data-variant="ghost" data-size="icon-sm" aria-label="Close navigation">
                    <x-ui-icon name="x" />
                </button>
            </div>
        </header>

        <section>
            <div role="group">
                <ul>
                    <li>
                        <a href="{{ route('app.dashboard') }}" @if (request()->routeIs('app.dashboard')) aria-current="page" @endif>
                            <x-ui-icon name="layout-dashboard" />
                            <span>Dashboard</span>
                        </a>
                    </li>
                    @foreach (\App\Support\Navigation::for(auth()->user()) as $group)
                        <li>
                            <details @if (collect($group['items'])->contains('active', true)) open @endif>
                                <summary><x-ui-icon :name="$group['icon']" /><span>{{ $group['label'] }}</span></summary>
                                <ul>
                                    @foreach ($group['items'] as $item)
                                        <li>
                                            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>
                                                <x-ui-icon :name="$item['icon']" />
                                                <span>{{ $item['label'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <footer class="mt-auto border-t border-sidebar-border">
            <p class="px-2 py-1 text-xs text-muted-foreground">Medquest SCM</p>
        </footer>
    </nav>
</aside>
