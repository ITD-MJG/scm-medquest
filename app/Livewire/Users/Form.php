<?php

namespace App\Livewire\Users;

use App\Livewire\MasterData\ResourceForm;
use App\Models\Location;
use App\Models\User;
use App\Support\Username;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class Form extends ResourceForm
{
    protected function model(): string
    {
        return User::class;
    }

    protected function singular(): string
    {
        return 'user';
    }

    protected function routeName(): string
    {
        return 'app.users';
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
            'initial' => ['label' => 'Initial', 'type' => 'text', 'rules' => ['required', 'string', 'max:3']],
            'email' => ['label' => 'Email', 'type' => 'email', 'rules' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editing?->getKey())]],
            'location_id' => [
                'label' => 'Location', 'type' => 'combobox', 'rules' => ['nullable', 'exists:locations,id'],
                'options' => Location::orderBy('location_name')->pluck('location_name', 'id')->all(),
                'help' => 'Assign user to a specific location. Leave empty for admin users who can access all locations.',
            ],
            'role' => [
                'label' => 'Roles', 'type' => 'select', 'wide' => true, 'rules' => ['nullable', 'exists:roles,id'],
                'options' => Role::orderBy('name')->pluck('name', 'id')->all(),
            ],
            'password_change_required' => [
                'label' => 'Require Password Change', 'type' => 'toggle', 'rules' => ['boolean'], 'default' => true,
                'help' => 'User will be forced to change password on first login', 'createOnly' => true, 'hideOnEdit' => true,
            ],
        ];
    }

    protected function record(string $key): ?Model
    {
        return User::whereKeyNot(1)->find($key);
    }

    protected function values(Model $record): array
    {
        return [...$record->attributesToArray(), 'role' => (string) $record->roles->first()?->id];
    }

    protected function persist(array $data): Model
    {
        $role = $data['role'];
        unset($data['role']);

        if ($user = $this->editing) {
            // One select: leave any extra roles alone unless the choice changed.
            $changed = (string) $role !== (string) $user->roles->first()?->id;
            $user->update($data);
        } else {
            $changed = true;
            $user = User::create([
                ...$data,
                'userId' => (string) Str::orderedUuid(),
                'username' => Username::for($data['name']),
                'password' => 'Scm2025!',
            ]);
        }

        if ($changed) {
            $user->syncRoles($role ? [Role::findById((int) $role)] : []);
        }

        return $user;
    }
}
