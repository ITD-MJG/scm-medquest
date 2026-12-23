<?php

namespace App\Livewire\Departments;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Department;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return Department::class;
    }

    protected function title(): string
    {
        return 'Departments';
    }

    protected function singular(): string
    {
        return 'department';
    }

    protected function routeName(): string
    {
        return 'app.departments';
    }

    protected function columns(): array
    {
        return [
            'code' => ['label' => 'Code', 'value' => fn (Department $department) => $department->code, 'search' => 'code', 'sort' => 'code'],
            'name' => ['label' => 'Name', 'value' => fn (Department $department) => $department->name, 'search' => 'name', 'sort' => 'name'],
            'is_active' => ['label' => 'Active', 'value' => fn (Department $department) => $department->is_active, 'type' => 'boolean'],
        ];
    }
}
