<?php

namespace App\Livewire\Locations;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;

class Index extends ResourceIndex
{
    protected bool $viewable = true;

    protected bool $rowDelete = false;

    protected string $deleteWarning = 'Its rooms, temperature sheets, deviations, receipts and stock batches are deleted too, and its users lose their location.';

    protected function model(): string
    {
        return Location::class;
    }

    protected function title(): string
    {
        return 'Locations';
    }

    protected function singular(): string
    {
        return 'location';
    }

    protected function routeName(): string
    {
        return 'app.locations';
    }

    protected function defaultSort(Builder $query): void
    {
        $query->orderByDesc('location_name');
    }

    protected function columns(): array
    {
        return [
            'location_code' => ['label' => 'Location Code', 'value' => fn (Location $location) => $location->location_code, 'search' => 'location_code'],
            'location_name' => ['label' => 'Location Name', 'value' => fn (Location $location) => $location->location_name, 'search' => 'location_name'],
        ];
    }
}
