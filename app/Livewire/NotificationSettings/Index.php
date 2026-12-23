<?php

namespace App\Livewire\NotificationSettings;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\NotificationSetting;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Session;

class Index extends ResourceIndex
{
    protected array $roles = ['Super Admin'];

    protected function model(): string
    {
        return NotificationSetting::class;
    }

    protected function title(): string
    {
        return 'Notification Settings';
    }

    protected function singular(): string
    {
        return 'notification setting';
    }

    protected function routeName(): string
    {
        return 'app.notification-settings';
    }

    protected bool $rowDelete = false;

    /** @var list<string> "Last Updated" starts hidden. */
    #[Session]
    public array $visibleColumns = [];

    protected function columns(): array
    {
        $columns = [
            'event_name' => ['label' => 'Event', 'value' => fn (NotificationSetting $row) => $row->event_name, 'search' => 'event_name', 'sort' => 'event_name'],
            'event_key' => ['label' => 'Key', 'value' => fn (NotificationSetting $row) => $row->event_key, 'search' => 'event_key'],
            'roles' => ['label' => 'Recipient Roles', 'value' => fn (NotificationSetting $row) => $row->roles->pluck('name')->all(), 'search' => 'roles.name', 'type' => 'badges'],
            'users' => ['label' => 'Recipient Users', 'value' => fn (NotificationSetting $row) => $row->users->pluck('name')->all(), 'search' => 'users.name', 'type' => 'badges'],
        ];

        if (in_array('updated_at', $this->visibleColumns, true)) {
            $columns['updated_at'] = ['label' => 'Last Updated', 'value' => fn (NotificationSetting $row) => $row->updated_at?->format('M j, Y H:i:s'), 'sort' => 'updated_at'];
        }

        return $columns;
    }

    protected function query(): Builder
    {
        return NotificationSetting::query()->with(['roles', 'users']);
    }

    protected function viewData(): array
    {
        return ['filters' => 'livewire.notification-settings._columns'];
    }
}
