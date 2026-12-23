<?php

namespace App\Livewire\Permissions;

use App\Livewire\MasterData\ResourceForm;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class Form extends ResourceForm
{
    protected function model(): string
    {
        return Permission::class;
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

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Permission Name', 'type' => 'text', 'rules' => [
                'required', 'max:255',
                Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($this->editing?->getKey()),
            ]],
        ];
    }
}
