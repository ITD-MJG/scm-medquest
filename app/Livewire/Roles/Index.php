<?php

namespace App\Livewire\Roles;

use App\Livewire\MasterData\ResourceIndex;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return Role::class;
    }

    protected function title(): string
    {
        return 'Roles';
    }

    protected function singular(): string
    {
        return 'role';
    }

    protected function routeName(): string
    {
        return 'app.roles';
    }

    protected array $roles = ['Super Admin'];

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Role Name', 'value' => fn (Role $role) => $role->name, 'search' => 'name'],
        ];
    }

    protected function blockedReason(Model $record): ?string
    {
        return $record->name === 'Super Admin' ? 'The Super Admin role cannot be deleted.' : null;
    }
}
