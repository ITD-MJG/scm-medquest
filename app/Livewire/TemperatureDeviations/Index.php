<?php

namespace App\Livewire\TemperatureDeviations;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use App\Models\Location;
use App\Models\Room;
use App\Support\Temperature\DeviationAccess;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Session;
use Livewire\Component;

class Index extends Component
{
    use Toasts, WithTable;

    private const CREATORS = ['Supply Chain Officer', 'Security'];

    private const MODIFIERS = ['Supply Chain Officer', 'QA Staff', 'QA Supervisor'];

    /** In table order. */
    private const COLUMNS = [
        'date' => 'Date (Tanggal)',
        'location_id' => 'Location / Room / Temp',
        'time' => 'Time (Jam)',
        'temperature_deviation' => 'Temperature Deviation (°C)',
        'deviation_reason' => 'Reason for Deviation',
        'length_temperature_deviation' => 'Length of Temperature Deviation (Menit/Jam)',
        'pic' => 'PIC (SCM)',
        'risk_analysis' => 'Risk Analysis of impact deviation',
        'analyzer_pic' => 'Analyzed by (QA)',
        'reviewed_by' => 'Reviewed by',
        'acknowledged_by' => 'Acknowledged by',
    ];

    private const SORTABLE = ['date', 'location_id', 'time'];

    /** @var list<string> */
    #[Session]
    public array $visibleColumns = [
        'date', 'location_id', 'time', 'temperature_deviation', 'deviation_reason', 'length_temperature_deviation',
        'pic', 'risk_analysis', 'analyzer_pic', 'reviewed_by', 'acknowledged_by',
    ];

    public string $locationFilter = '';

    public string $roomFilter = '';

    public string $periodFilter = '';

    /** What the Filter dropdown holds until "Apply Filter". */
    public string $pendingLocation = '';

    public string $pendingRoom = '';

    public string $pendingPeriod = '';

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
        $deviation = DeviationAccess::query(auth()->user())->findOrFail($id);
        abort_unless(auth()->user()->hasRole(self::MODIFIERS), 403);

        DB::transaction(fn () => $deviation->delete());

        $this->resetTable();
        $this->toast('Temperature Deviation deleted successfully');
    }

    public function deleteSelected(): void
    {
        DB::transaction(fn () => DeviationAccess::query(auth()->user())->whereKey($this->selected)->get()->each->delete());

        $this->resetTable();
        $this->toast('Selected Temperature Deviation(s) deleted successfully');
    }

    public function render(): View
    {
        $user = auth()->user();
        $query = $this->filtered()->with('location', 'room', 'roomTemperature');

        if (in_array($this->sortColumn, self::SORTABLE, true)) {
            $query->orderBy($this->sortColumn, $this->sortOrder());
        }

        return view('livewire.temperature-deviations.index', [
            'columns' => self::COLUMNS,
            'deviations' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate($this->pageSize()),
            'locations' => Location::whereIn('location_code', ['BP1', 'BP2'])->orderBy('location_name')->pluck('location_name', 'id'),
            'rooms' => Room::orderBy('room_name')->pluck('room_name', 'id'),
            'activeFilterCount' => count(array_filter(
                [$this->locationFilter, $this->roomFilter, $this->periodFilter],
                fn (string $value) => $value !== '',
            )),
            'canCreate' => $user->hasRole(self::CREATORS),
            'canModify' => $user->hasRole(self::MODIFIERS),
        ])->layout('components.layouts.app', ['title' => 'All Temperature Deviations']);
    }

    private function filtered(): Builder
    {
        $query = DeviationAccess::query(auth()->user());

        // Every word must match some column.
        foreach (preg_split('/\s+/', $this->search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = "%{$word}%";
            $query->where(fn (Builder $query) => $query
                ->where('date', 'like', $like)
                ->orWhere('time', 'like', $like)
                ->orWhereHas('location', fn (Builder $location) => $location->where('location_name', 'like', $like))
                ->orWhereHas('room', fn (Builder $room) => $room->where('room_name', 'like', $like)));
        }

        $query->when($this->locationFilter !== '', fn (Builder $query) => $query->where('location_id', $this->locationFilter))
            ->when($this->roomFilter !== '', fn (Builder $query) => $query->where('room_id', $this->roomFilter));

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->periodFilter)) {
            $month = Carbon::parse($this->periodFilter.'-01');
            $query->whereBetween('date', [$month->toDateString(), $month->endOfMonth()->toDateString()]);
        }

        return $query;
    }
}
