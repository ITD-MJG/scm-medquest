<?php

namespace App\Livewire\TemperatureHumidities;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use App\Models\Location;
use App\Models\Room;
use App\Models\TemperatureHumidity;
use App\Support\Temperature\SheetAccess;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Session;
use Livewire\Component;

class Index extends Component
{
    use Toasts, WithTable;

    private const CREATORS = ['Super Admin', 'Supply Chain Officer', 'Security'];

    public string $locationFilter = '';

    public string $roomFilter = '';

    public string $periodFilter = '';

    /** @var list<string> Room and Serial Number start hidden, as in Filament. */
    #[Session]
    public array $visibleColumns = [
        'date', 'period', 'location',
        'time_0200', 'time_0500', 'time_0800', 'time_1100', 'time_1400', 'time_1700', 'time_2000', 'time_2300',
        'reviewed_by', 'acknowledged_by',
    ];

    /** What the Filter dropdown holds until "Apply Filter". */
    public string $pendingLocation = '';

    public string $pendingRoom = '';

    public string $pendingPeriod = '';

    public function updatedPendingLocation(): void
    {
        $this->pendingRoom = '';
    }

    public function applyFilters(): void
    {
        $this->locationFilter = $this->pendingLocation;
        $this->roomFilter = $this->pendingRoom;
        $this->periodFilter = $this->pendingPeriod;
        $this->resetTable();
    }

    public function resetFilters(): void
    {
        $this->reset('locationFilter', 'roomFilter', 'periodFilter', 'pendingLocation', 'pendingRoom', 'pendingPeriod');
        $this->resetTable();
    }

    public function delete(int $id): void
    {
        $sheet = SheetAccess::query(auth()->user())->findOrFail($id);
        abort_unless(SheetAccess::canRowModify(auth()->user(), $sheet), 403);

        DB::transaction(fn () => $sheet->delete());

        $this->resetTable();
        $this->toast('Temperature Humidity deleted successfully');
    }

    public function deleteSelected(): void
    {
        DB::transaction(fn () => SheetAccess::query(auth()->user())->whereKey($this->selected)->get()->each->delete());

        $this->resetTable();
        $this->toast('Selected Temperature Humidity deleted successfully');
    }

    public function render(): View
    {
        $user = auth()->user();

        $sheets = $this->filtered()
            ->with('location', 'room', 'serialNumber', 'temperatureDeviations', 'roomTemperature')
            ->orderByDesc('date')->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($this->pageSize());

        return view('livewire.temperature-humidities.index', [
            'columns' => $this->columns(),
            'sheets' => $sheets,
            'locations' => Location::whereIn('location_code', ['BP1', 'BP2'])->orderBy('location_name')->pluck('location_name', 'id'),
            'activeFilterCount' => count(array_filter(
                [$this->locationFilter, $this->roomFilter, $this->periodFilter],
                fn (string $value) => $value !== '',
            )),
            'rooms' => $this->pendingLocation !== ''
                ? Room::where('location_id', $this->pendingLocation)->orderBy('room_name')->pluck('room_name', 'id')
                : collect(),
            'modifiable' => $sheets->getCollection()
                ->filter(fn ($sheet) => SheetAccess::canRowModify($user, $sheet))->modelKeys(),
            'canCreate' => $user->hasRole(self::CREATORS),
            'showWarning' => $user->hasRole(['Supply Chain Officer', 'Security']),
        ])->layout('components.layouts.app', ['title' => 'All Temperature & Humidity']);
    }

    /** @return array<string, string> in table order */
    private function columns(): array
    {
        $slots = [];

        foreach (TemperatureHumidity::TIME_SLOTS as $slot) {
            $slots["time_{$slot}"] = substr($slot, 0, 2).':'.substr($slot, 2);
        }

        return [
            'date' => 'Date', 'period' => 'Period', 'location' => 'Location', 'room' => 'Room', 'serial' => 'Serial Number',
            ...$slots,
            'reviewed_by' => 'Reviewed By', 'acknowledged_by' => 'Acknowledged By',
        ];
    }

    private function filtered(): Builder
    {
        $query = SheetAccess::query(auth()->user());

        // Every word must match some column.
        foreach (preg_split('/\s+/', $this->search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = "%{$word}%";
            $query->where(fn (Builder $query) => $query
                ->where('date', 'like', $like)
                ->orWhere('period', 'like', $like)
                ->orWhere('reviewed_by', 'like', $like)
                ->orWhere('acknowledged_by', 'like', $like)
                ->orWhereHas('room', fn (Builder $room) => $room->where('room_name', 'like', $like))
                ->orWhereHas('serialNumber', fn (Builder $serial) => $serial->where('serial_number', 'like', $like)));
        }

        if ($this->locationFilter !== '') {
            $query->where('location_id', $this->locationFilter)
                ->when($this->roomFilter !== '', fn (Builder $query) => $query->where('room_id', $this->roomFilter));
        }

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->periodFilter)) {
            $month = Carbon::parse($this->periodFilter.'-01');
            $query->whereBetween('period', [$month->toDateString(), $month->endOfMonth()->toDateString()]);
        }

        return $query;
    }
}
