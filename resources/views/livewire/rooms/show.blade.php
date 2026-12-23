<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">View Room</h1>
        <a href="{{ route('app.rooms.edit', $room) }}" class="btn" data-variant="primary">
            <x-ui-icon name="pencil" /> Edit
        </a>
    </div>

    <section class="rounded-xl border border-border bg-card p-5">
        <dl class="grid gap-4 md:grid-cols-2">
            <div>
                <dt class="text-sm text-muted-foreground">Location</dt>
                <dd>{{ $room->location?->location_name ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">Room Name</dt>
                <dd>{{ $room->room_name }}</dd>
            </div>
        </dl>
    </section>

    <livewire:rooms.temperatures :room="$room" />
</div>
