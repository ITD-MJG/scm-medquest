<?php

namespace App\Livewire\RoomTemperatures;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use App\Models\Room;
use App\Models\RoomTemperature;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Index extends Component
{
    use Toasts, WithTable;

    public const ROLES = ['Super Admin', 'Admin'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(self::ROLES), 403);
    }

    public function deleteSelected(): void
    {
        DB::transaction(fn () => RoomTemperature::whereKey($this->selected)->get()->each->delete());

        $this->resetTable();
        $this->toast('Deleted');
    }

    public function render(): View
    {
        $records = RoomTemperature::query()
            ->with('room')
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('temperature_start', 'like', "%{$this->search}%")
                ->orWhereHas('room', fn (Builder $room) => $room->where('room_name', 'like', "%{$this->search}%"))))
            ->when($this->sortColumn === 'room', fn (Builder $query) => $query->orderBy(
                Room::select('room_name')->whereColumn('rooms.id', 'room_temperatures.room_id'),
                $this->sortOrder(),
            ))
            ->when($this->sortColumn === 'range', fn (Builder $query) => $query->orderBy('temperature_start', $this->sortOrder()))
            ->orderBy('id')
            ->paginate($this->pageSize());

        return view('livewire.room-temperatures.index', ['records' => $records])
            ->layout('components.layouts.app', ['title' => 'Room Temperatures']);
    }
}
