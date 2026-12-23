<?php

namespace App\Livewire\NotificationLogs;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return NotificationLog::class;
    }

    protected function title(): string
    {
        return 'Notification Logs';
    }

    protected function singular(): string
    {
        return 'notification log';
    }

    protected function routeName(): string
    {
        return 'app.notification-logs';
    }

    public const TYPES = [
        'temperature_deviation' => 'Temperature Deviation',
        'high_priority_deviation' => 'High Priority Deviation',
        'inventory_alert' => 'Inventory Alert',
    ];

    protected bool $creatable = false;

    protected bool $editable = false;

    protected bool $rowDelete = false;

    protected bool $bulkDelete = false;

    protected bool $viewable = true;

    public string $typeFilter = '';

    public string $statusFilter = '';

    public string $successFilter = '';

    public string $pendingType = '';

    public string $pendingStatus = '';

    public string $pendingSuccess = '';

    protected function columns(): array
    {
        return [
            'notification_type' => ['label' => 'Notification Type', 'value' => fn (NotificationLog $log) => Str::title(str_replace('_', ' ', $log->notification_type)), 'search' => 'notification_type', 'sort' => 'notification_type'],
            'mailable_class' => ['label' => 'Mailable Class', 'value' => fn (NotificationLog $log) => $log->mailable_class, 'search' => 'mailable_class'],
            'recipient_email' => ['label' => 'Recipient Email', 'value' => fn (NotificationLog $log) => Str::limit($log->recipient_email, 40), 'search' => 'recipient_email'],
            'status' => [
                'label' => 'Status', 'value' => fn (NotificationLog $log) => $log->status, 'sort' => 'status', 'type' => 'badge',
                'variant' => fn (NotificationLog $log) => match ($log->status) {
                    'sent' => 'primary',
                    'failed' => 'destructive',
                    default => 'secondary',
                },
            ],
            'sent_at' => ['label' => 'Sent At', 'value' => fn (NotificationLog $log) => $log->sent_at?->format('M j, Y H:i:s'), 'sort' => 'sent_at'],
        ];
    }

    protected function query(): Builder
    {
        // There is no was_successful column; Success Status reads the status.
        return NotificationLog::query()
            ->when($this->typeFilter !== '', fn (Builder $query) => $query->where('notification_type', $this->typeFilter))
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->when($this->successFilter !== '', fn (Builder $query) => $query->where('status', $this->successFilter === '1' ? 'sent' : 'failed'));
    }

    protected function viewData(): array
    {
        return [
            'filters' => 'livewire.notification-logs._filters',
            'activeFilterCount' => count(array_filter([$this->typeFilter, $this->statusFilter, $this->successFilter], fn (string $value) => $value !== '')),
        ];
    }

    public function applyFilters(): void
    {
        $this->typeFilter = $this->pendingType;
        $this->statusFilter = $this->pendingStatus;
        $this->successFilter = $this->pendingSuccess;
        $this->resetTable();
    }

    public function resetFilters(): void
    {
        $this->reset('typeFilter', 'statusFilter', 'successFilter', 'pendingType', 'pendingStatus', 'pendingSuccess');
        $this->resetTable();
    }
}
