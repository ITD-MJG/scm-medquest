<?php

namespace App\Livewire\SerialNumbers;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Room;
use App\Models\SerialNumber;
use Illuminate\Database\Eloquent\Builder;

class Index extends ResourceIndex
{
    protected string $deleteWarning = 'Temperature sheets and deviations that use it are deleted too.';

    protected function model(): string
    {
        return SerialNumber::class;
    }

    protected function title(): string
    {
        return 'Serial Numbers';
    }

    protected function singular(): string
    {
        return 'serial number';
    }

    protected function routeName(): string
    {
        return 'app.serial-numbers';
    }

    protected function query(): Builder
    {
        return SerialNumber::query()->with('room');
    }

    protected function columns(): array
    {
        return [
            'room' => [
                'label' => 'Room',
                'value' => fn (SerialNumber $serial) => $serial->room?->room_name,
                'search' => 'room.room_name',
                'sort' => Room::select('room_name')->whereColumn('rooms.id', 'serial_numbers.room_id'),
            ],
            'serial_number' => ['label' => 'Serial Number', 'value' => fn (SerialNumber $serial) => $serial->serial_number, 'search' => 'serial_number', 'sort' => 'serial_number'],
        ];
    }
}
