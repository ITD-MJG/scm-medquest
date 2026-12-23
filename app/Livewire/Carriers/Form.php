<?php

namespace App\Livewire\Carriers;

use App\Livewire\MasterData\ResourceForm;
use App\Models\Carrier;

class Form extends ResourceForm
{
    protected ?string $uuidColumn = 'carrierId';

    protected function model(): string
    {
        return Carrier::class;
    }

    protected function singular(): string
    {
        return 'carrier';
    }

    protected function routeName(): string
    {
        return 'app.carriers';
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => ['required', 'max:255']],
            'is_active' => ['label' => 'Active', 'type' => 'toggle', 'rules' => ['boolean'], 'default' => true],
        ];
    }
}
