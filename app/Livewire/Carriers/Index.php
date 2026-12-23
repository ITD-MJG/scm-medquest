<?php

namespace App\Livewire\Carriers;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Carrier;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return Carrier::class;
    }

    protected function title(): string
    {
        return 'Carriers';
    }

    protected function singular(): string
    {
        return 'carrier';
    }

    protected function routeName(): string
    {
        return 'app.carriers';
    }

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Name', 'value' => fn (Carrier $carrier) => $carrier->name, 'search' => 'name', 'sort' => 'name'],
            'is_active' => ['label' => 'Active', 'value' => fn (Carrier $carrier) => $carrier->is_active, 'type' => 'boolean'],
        ];
    }
}
