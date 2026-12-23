<?php

namespace App\Livewire\SerialNumbers;

use App\Livewire\MasterData\ResourceForm;
use App\Models\Room;
use App\Models\SerialNumber;
use Illuminate\Validation\Rule;

class Form extends ResourceForm
{
    protected ?string $uuidColumn = 'serialNumberId';

    protected function model(): string
    {
        return SerialNumber::class;
    }

    protected function singular(): string
    {
        return 'serial number';
    }

    protected function routeName(): string
    {
        return 'app.serial-numbers';
    }

    protected function fields(): array
    {
        return [
            'room_id' => ['label' => 'Room', 'type' => 'combobox', 'rules' => ['required', 'exists:rooms,id'],
                'options' => Room::orderBy('room_name')->pluck('room_name', 'id')],
            'serial_number' => ['label' => 'Serial Number', 'type' => 'text',
                'rules' => ['required', 'max:255', Rule::unique('serial_numbers', 'serial_number')->ignore($this->editing?->getKey())]],
        ];
    }
}
