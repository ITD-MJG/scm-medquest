<?php

namespace App\Livewire\NotificationSettings;

use App\Livewire\MasterData\ResourceForm;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class Form extends ResourceForm
{
    protected function model(): string
    {
        return NotificationSetting::class;
    }

    protected function singular(): string
    {
        return 'notification setting';
    }

    protected function routeName(): string
    {
        return 'app.notification-settings';
    }

    protected array $roles = ['Super Admin'];

    protected function sections(): array
    {
        return [
            'event' => ['title' => 'Event Configuration', 'description' => 'General configuration for this notification event.'],
            'recipients' => ['title' => 'Recipients', 'description' => 'Choose how to identify recipients for this notification.'],
        ];
    }

    protected function fields(): array
    {
        return [
            'event_key' => [
                'label' => 'Event Key', 'type' => 'text', 'section' => 'event', 'createOnly' => true,
                'rules' => ['required', 'string', 'max:255', Rule::unique('notification_settings', 'event_key')->ignore($this->editing?->getKey())],
            ],
            'event_name' => ['label' => 'Event Name', 'type' => 'text', 'section' => 'event', 'rules' => ['required', 'string', 'max:255']],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'section' => 'event', 'wide' => true, 'rules' => ['nullable', 'string', 'max:65535']],
            'roles' => [
                'label' => 'By Roles', 'type' => 'multiselect', 'section' => 'recipients', 'rules' => ['array', 'exists:roles,id'],
                'options' => Role::orderBy('name')->pluck('name', 'id')->all(), 'help' => 'All users with these roles will receive the notification.',
            ],
            'users' => [
                'label' => 'By Users', 'type' => 'multiselect', 'section' => 'recipients', 'rules' => ['array', 'exists:users,id'],
                'options' => User::orderBy('name')->pluck('name', 'id')->all(), 'help' => 'These specific users will receive the notification.',
            ],
        ];
    }

    protected function values(Model $record): array
    {
        return [...$record->attributesToArray(), 'roles' => $record->roles->modelKeys(), 'users' => $record->users->modelKeys()];
    }

    protected function persist(array $data): Model
    {
        ['roles' => $roles, 'users' => $users] = $data;
        unset($data['roles'], $data['users']);

        $setting = parent::persist($data);
        $setting->roles()->sync($roles ?? []);
        $setting->users()->sync($users ?? []);

        return $setting;
    }

    protected function viewData(): array
    {
        return ['below' => $this->editing ? 'livewire.notification-settings._delete' : null];
    }

    public function delete(): void
    {
        abort_unless($this->editing !== null, 404);

        DB::transaction(fn () => $this->editing->delete());

        $this->flashToast('Deleted');
        $this->redirectRoute('app.notification-settings.index');
    }
}
