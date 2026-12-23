@php
    $details = [
        'Notification Type' => \Illuminate\Support\Str::title(str_replace('_', ' ', $log->notification_type)),
        'Mailable Class' => $log->mailable_class,
        'Recipient Email' => $log->recipient_email,
        'Status' => ucfirst($log->status),
        'Sent At' => $log->sent_at?->format('M j, Y H:i:s') ?? '-',
    ];
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">View Notification Log</h1>
        <a href="{{ route('app.notification-logs.index') }}" class="btn" data-variant="outline">
            <x-ui-icon name="arrow-left" /> Back to Logs
        </a>
    </div>

    <section class="rounded-xl border border-border bg-card p-5">
        <h2 class="mb-4 text-lg font-semibold">Notification Details</h2>
        <dl class="grid gap-4 md:grid-cols-2 lg:grid-cols-5">
            @foreach ($details as $label => $value)
                <div>
                    <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                    <dd class="break-words">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="rounded-xl border border-border bg-card p-5">
        <h2 class="mb-4 text-lg font-semibold">Error Log</h2>
        <dl class="grid gap-4 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <dt class="text-sm text-muted-foreground">Error Message</dt>
                <dd class="break-words">{{ $log->error_message ?: '-' }}</dd>
            </div>
            <div class="min-w-0 lg:col-span-3">
                <dt class="text-sm text-muted-foreground">Data Payload</dt>
                <dd><pre class="overflow-x-auto text-sm">{{ $log->data ? json_encode($log->data, JSON_PRETTY_PRINT) : '{}' }}</pre></dd>
            </div>
        </dl>
    </section>
</div>
