<?php

namespace App\Livewire\Departments;

use App\Livewire\MasterData\ResourceForm;
use App\Models\Department;
use Illuminate\Validation\Rule;

class Form extends ResourceForm
{
    protected function model(): string
    {
        return Department::class;
    }

    protected function singular(): string
    {
        return 'department';
    }

    protected function routeName(): string
    {
        return 'app.departments';
    }

    protected function fields(): array
    {
        return [
            'code' => ['label' => 'Code', 'type' => 'text', 'rules' => ['required', 'max:3', Rule::unique('departments', 'code')->ignore($this->editing?->getKey())]],
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => ['required', 'max:255']],
            'is_active' => ['label' => 'Active', 'type' => 'toggle', 'rules' => ['boolean'], 'default' => true],
        ];
    }
}
