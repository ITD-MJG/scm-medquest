<?php

namespace App\Livewire\Roles;

use App\Livewire\MasterData\ResourceForm;
use Closure;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class Form extends ResourceForm
{
    protected function model(): string
    {
        return Role::class;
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

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Role Name', 'type' => 'text', 'rules' => [
                'required', 'max:255',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->editing?->getKey()),
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->editing?->name === 'Super Admin' && $value !== 'Super Admin') {
                        $fail('The Super Admin role cannot be renamed.');
                    }
                },
            ]],
        ];
    }
}
