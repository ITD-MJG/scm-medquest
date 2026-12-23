@php
    $details = [
        'Name' => $connection->name, 'Driver' => $connection->driver, 'Host' => $connection->host, 'Port' => $connection->port,
        'Database' => $connection->database ?: '-', 'Username' => $connection->username, 'Password' => '••••••••',
        'Active' => $connection->is_active ? 'Yes' : 'No',
    ];
    $lastTest = [
        'Status' => $connection->last_test_status ?? 'never tested',
        'Tested At' => $connection->last_tested_at?->format('M j, Y H:i:s') ?? '-',
        'Message' => $connection->last_test_message ?: '-',
    ];
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">View SAP Connection</h1>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn" data-variant="outline" wire:click="test" wire:loading.attr="disabled" wire:target="test">
                <x-ui-icon name="refresh-cw" /> Test Connection
            </button>
            <a href="{{ route('app.sap-connections.edit', $connection) }}" class="btn" data-variant="primary">
                <x-ui-icon name="pencil" /> Edit
            </a>
        </div>
    </div>

    @foreach (['Connection Details' => $details, 'Last Connection Test' => $lastTest] as $heading => $values)
        <section class="rounded-xl border border-border bg-card p-5">
            <h2 class="mb-4 text-lg font-semibold">{{ $heading }}</h2>
            <dl class="grid gap-4 md:grid-cols-2">
                @foreach ($values as $label => $value)
                    <div>
                        <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                        <dd class="break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endforeach
</div>
