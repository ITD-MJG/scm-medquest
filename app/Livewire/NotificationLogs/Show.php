<?php

namespace App\Livewire\NotificationLogs;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\NotificationLog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public NotificationLog $log;

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(ResourceIndex::ROLES), 403);
    }

    public function mount(string $record): void
    {
        $this->log = NotificationLog::findOrFail($record);
    }

    public function render(): View
    {
        return view('livewire.notification-logs.show')->layout('components.layouts.app', [
            'title' => 'View Notification Log',
            'breadcrumbs' => [['label' => 'Notification Logs', 'url' => route('app.notification-logs.index')]],
        ]);
    }
}
