<?php

namespace App\Livewire\Rooms;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use App\Livewire\MasterData\ResourceIndex;
use App\Models\Room;
use App\Models\RoomTemperature;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Temperature standards of one room; every id is looked up through the room. */
class Temperatures extends Component
{
    use Toasts, WithTable;

    #[Locked]
    public Room $room;

    public bool $formOpen = false;

    #[Locked]
    public ?int $editing = null;

    public $temperature_start = null;

    public $temperature_end = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(ResourceIndex::ROLES), 403);
    }

    public function create(): void
    {
        $this->closeForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $standard = $this->standard($id);

        $this->resetValidation();
        $this->editing = $standard->id;
        $this->temperature_start = $standard->temperature_start;
        $this->temperature_end = $standard->temperature_end;
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->reset('formOpen', 'editing', 'temperature_start', 'temperature_end');
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'temperature_start' => ['required', 'numeric'],
            'temperature_end' => ['required', 'numeric'],
        ], attributes: ['temperature_start' => 'temperature start', 'temperature_end' => 'temperature end']);

        $standard = $this->editing ? $this->standard($this->editing) : null;

        DB::transaction(fn () => $standard
            ? $standard->update($data)
            : $this->room->roomTemperatures()->create([...$data, 'roomTemperatureId' => (string) Str::orderedUuid()]));

        $this->closeForm();
        $this->toast($standard ? 'Saved' : 'Created');
    }

    public function delete(int $id): void
    {
        $standard = $this->standard($id);

        DB::transaction(fn () => $standard->delete());

        $this->closeForm();
        $this->resetTable();
        $this->toast('Deleted');
    }

    public function deleteSelected(): void
    {
        DB::transaction(fn () => $this->room->roomTemperatures()->whereKey($this->selected)->get()->each->delete());

        $this->closeForm();
        $this->resetTable();
        $this->toast('Deleted');
    }

    private function standard(int $id): RoomTemperature
    {
        return $this->room->roomTemperatures()->find($id) ?? abort(404);
    }

    public function render(): View
    {
        $query = $this->room->roomTemperatures();

        if (in_array($this->sortColumn, ['created_at', 'updated_at'], true)) {
            $query->orderBy($this->sortColumn, $this->sortOrder());
        }

        return view('livewire.rooms.temperatures', ['rows' => $query->orderBy('id')->paginate($this->pageSize())]);
    }
}
