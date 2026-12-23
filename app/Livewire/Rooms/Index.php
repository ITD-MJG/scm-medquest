<?php

namespace App\Livewire\Rooms;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Location;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;

class Index extends ResourceIndex
{
    protected bool $viewable = true;

    protected bool $rowDelete = false;

    protected string $deleteWarning = 'Its serial numbers, temperature standards, sheets and deviations are deleted too.';

    protected function model(): string
    {
        return Room::class;
    }

    protected function title(): string
    {
        return 'Rooms';
    }

    protected function singular(): string
    {
        return 'room';
    }

    protected function routeName(): string
    {
        return 'app.rooms';
    }

    protected function query(): Builder
    {
        return Room::query()->with('location');
    }

    protected function columns(): array
    {
        return [
            'room_name' => ['label' => 'Room Name', 'value' => fn (Room $room) => $room->room_name, 'search' => 'room_name', 'sort' => 'room_name'],
            'location' => [
                'label' => 'Location',
                'value' => fn (Room $room) => $room->location?->location_name,
                'search' => 'location.location_name',
                'sort' => Location::select('location_name')->whereColumn('locations.id', 'rooms.location_id'),
            ],
        ];
    }
}
