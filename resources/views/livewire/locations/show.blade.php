<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">View Location</h1>
        <a href="{{ route('app.locations.edit', $location) }}" class="btn" data-variant="primary">
            <x-ui-icon name="pencil" /> Edit
        </a>
    </div>

    <section class="rounded-xl border border-border bg-card p-5">
        <dl class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <dt class="text-sm text-muted-foreground">Location Name</dt>
                <dd>{{ $location->location_name }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">Location Code</dt>
                <dd>{{ $location->location_code ?: '-' }}</dd>
            </div>
        </dl>
    </section>
</div>
