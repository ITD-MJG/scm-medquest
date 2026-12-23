<?php

namespace App\Livewire\Rooms;

use App\Livewire\MasterData\ResourceForm;
use App\Models\Location;
use App\Models\Room;

class Form extends ResourceForm
{
    protected ?string $uuidColumn = 'roomId';

    protected function model(): string
    {
        return Room::class;
    }

    protected function singular(): string
    {
        return 'room';
    }

    protected function routeName(): string
    {
        return 'app.rooms';
    }

    protected function viewData(): array
    {
        return ['below' => $this->editing ? 'livewire.rooms._temperatures' : null];
    }

    protected function fields(): array
    {
        return [
            'location_id' => ['label' => 'Location', 'type' => 'select', 'rules' => ['required', 'exists:locations,id'],
                'options' => Location::orderBy('location_name')->pluck('location_name', 'id')],
            'room_name' => ['label' => 'Room Name', 'type' => 'text', 'rules' => ['required', 'max:255']],
        ];
    }
}
