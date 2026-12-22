<?php

namespace App\Livewire\RoomTemperatures;

use App\Livewire\Concerns\Toasts;
use App\Models\Room;
use App\Models\RoomTemperature;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;

class Form extends Component
{
    use Toasts;

    public ?RoomTemperature $record = null;

    public $room_id = null;

    public $temperature_start = null;

    public $temperature_end = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(Index::ROLES), 403);
    }

    public function mount(?RoomTemperature $roomTemperature = null): void
    {
        if ($roomTemperature?->exists) {
            $this->record = $roomTemperature;
            $this->fill($roomTemperature->only('room_id', 'temperature_start', 'temperature_end'));
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'temperature_start' => ['required', 'numeric'],
            'temperature_end' => ['required', 'numeric'],
        ], attributes: [
            'room_id' => 'room',
            'temperature_start' => 'temperature start',
            'temperature_end' => 'temperature end',
        ]);

        DB::transaction(fn () => $this->record
            ? $this->record->update($data)
            : RoomTemperature::create([...$data, 'roomTemperatureId' => (string) Str::orderedUuid()]));

        $this->flashToast($this->record ? 'Saved' : 'Created');
        $this->redirectRoute('app.room-temperatures.index');
    }

    public function delete(): void
    {
        abort_unless($this->record !== null, 404);

        DB::transaction(fn () => $this->record->delete());

        $this->record = null;
        $this->flashToast('Deleted');
        $this->redirectRoute('app.room-temperatures.index');
    }

    public function render(): View
    {
        $title = $this->record ? 'Edit Room Temperature' : 'Create Room Temperature';

        return view('livewire.room-temperatures.form', [
            'rooms' => Room::orderBy('room_name')->pluck('room_name', 'id'),
            'title' => $title,
        ])->layout('components.layouts.app', [
            'title' => $title,
            'breadcrumbs' => [['label' => 'Room Temperatures', 'url' => route('app.room-temperatures.index')]],
        ]);
    }
}
