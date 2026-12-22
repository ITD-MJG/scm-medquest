<div class="space-y-8">
    <div class="mx-auto max-w-3xl space-y-2 pt-4 text-center">
        <h1 class="!mb-4 text-3xl font-semibold tracking-tight sm:text-4xl">Welcome back, {{ auth()->user()->name }} {{ $emoji }}</h1>
        <p class="text-lg text-muted-foreground sm:text-xl">{{ $message }}</p>
    </div>

    @foreach ([
        ['Temperature & Humidity', 'temperature-humidities', $humidityStats],
        ['Temperature Deviation', 'temperature-deviations', $deviationStats],
    ] as [$heading, $resource, $stats])
        <section class="space-y-3">
            <h2 class="text-lg font-semibold">{{ $heading }}</h2>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ([
                    ['Total Data (this month)', $stats['total'], 'index', 'database', 'text-primary', 'bg-primary/5 dark:bg-primary/10'],
                    ['Pending Review', $stats['review'], 'reviewed', 'search', 'text-amber-600 dark:text-amber-400', 'bg-amber-50 dark:bg-amber-950/25'],
                    ['Pending Acknowledged', $stats['acknowledge'], 'acknowledged', 'check', 'text-sky-600 dark:text-sky-400', 'bg-sky-50 dark:bg-sky-950/25'],
                ] as [$label, $value, $page, $icon, $iconClass, $bgClass])
                    <a href="{{ route($resource === 'temperature-humidities' && $page === 'index' ? 'app.temperature-humidities.index' : "filament.dashboard.resources.$resource.$page") }}" class="flex min-h-24 flex-col justify-between gap-4 rounded-xl border border-border {{ $bgClass }} p-4 transition-colors hover:border-ring">
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-3xl leading-none font-semibold tracking-tight tabular-nums">{{ number_format($value) }}</span>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background/70 dark:bg-background/30 {{ $iconClass }}">
                                <x-ui-icon :name="$icon" class="size-5" />
                            </span>
                        </div>
                        <p class="font-medium">{{ $label }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="grid gap-6 2xl:grid-cols-2">
        @foreach ([
            ['Recent Temperature & Humidity', 'temperature-humidities', $recentHumidities, false],
            ['Recent Temperature Deviations', 'temperature-deviations', $recentDeviations, true],
        ] as [$heading, $resource, $rows, $isDeviation])
            <section class="min-w-0 rounded-xl border border-border bg-card text-card-foreground">
                <h2 class="border-b border-border px-4 py-3 font-semibold">{{ $heading }}</h2>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                @if ($isDeviation)
                                    <th>Time</th>
                                @endif
                                <th>Location</th>
                                <th>Room</th>
                                @if ($isDeviation)
                                    <th>Deviation</th>
                                @endif
                                <th>Reviewed</th>
                                <th>Acknowledged</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr wire:key="{{ $resource }}-{{ $row->id }}">
                                    <td><a class="font-medium text-primary underline-offset-4 hover:underline" href="{{ route($isDeviation ? "filament.dashboard.resources.$resource.view" : 'app.temperature-humidities.show', $row) }}">{{ \Illuminate\Support\Carbon::parse($row->date)->format('d M Y') }}</a></td>
                                    @if ($isDeviation)
                                        <td>{{ \Illuminate\Support\Carbon::parse($row->time)->format('H:i') }}</td>
                                    @endif
                                    <td>{{ $row->location?->location_name }}</td>
                                    <td>{{ $row->room?->room_name }}</td>
                                    @if ($isDeviation)
                                        <td>{{ $row->temperature_deviation }}°C</td>
                                    @endif
                                    <td>{{ $row->is_reviewed ? 'Yes' : 'No' }}</td>
                                    <td>{{ $row->is_acknowledged ? 'Yes' : 'No' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isDeviation ? 7 : 5 }}" class="text-center text-muted-foreground">No records yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
</div>
