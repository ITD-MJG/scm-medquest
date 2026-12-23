<?php

namespace App\Livewire\Principals;

use App\Livewire\MasterData\ResourceForm;
use App\Models\Principal;
use Illuminate\Validation\Rule;

class Form extends ResourceForm
{
    protected ?string $uuidColumn = 'principalId';

    protected function model(): string
    {
        return Principal::class;
    }

    protected function singular(): string
    {
        return 'principal';
    }

    protected function routeName(): string
    {
        return 'app.principals';
    }

    protected function fields(): array
    {
        return [
            'code' => ['label' => 'Code', 'type' => 'text', 'rules' => ['required', 'max:255', Rule::unique('principals', 'code')->ignore($this->editing?->getKey())]],
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => ['required', 'max:255']],
            'is_active' => ['label' => 'Active', 'type' => 'toggle', 'rules' => ['boolean'], 'default' => true],
        ];
    }
}
