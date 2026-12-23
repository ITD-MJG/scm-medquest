<?php

namespace App\Livewire\Permissions;

use App\Livewire\MasterData\ResourceIndex;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return Permission::class;
    }

    protected function title(): string
    {
        return 'Permissions';
    }

    protected function singular(): string
    {
        return 'permission';
    }

    protected function routeName(): string
    {
        return 'app.permissions';
    }

    protected array $roles = ['Super Admin'];

    protected bool $bulkDelete = false;

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Permission Name', 'value' => fn (Permission $permission) => $permission->name, 'search' => 'name', 'sort' => 'name'],
            'created_at' => ['label' => 'Created At', 'value' => fn (Permission $permission) => $permission->created_at?->format('M j, Y H:i:s'), 'sort' => 'created_at'],
        ];
    }

    protected function defaultSort(Builder $query): void
    {
        $query->orderBy('name');
    }
}
