<?php

namespace App\Livewire\Locations;

use App\Livewire\MasterData\ResourceForm;
use App\Models\Location;

class Form extends ResourceForm
{
    protected ?string $uuidColumn = 'locationId';

    protected function model(): string
    {
        return Location::class;
    }

    protected function singular(): string
    {
        return 'location';
    }

    protected function routeName(): string
    {
        return 'app.locations';
    }

    protected function fields(): array
    {
        return [
            'location_name' => ['label' => 'Location Name', 'type' => 'text', 'rules' => ['required', 'max:255'], 'wide' => true],
            'location_code' => ['label' => 'Location Code', 'type' => 'text', 'rules' => ['nullable', 'max:3']],
        ];
    }
}
