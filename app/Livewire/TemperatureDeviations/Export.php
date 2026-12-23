<?php

namespace App\Livewire\TemperatureDeviations;

use App\Exports\TemperatureDeviationExport;
use App\Jobs\ExportTemperaturePdf;
use App\Livewire\Concerns\ChoosesMonth;
use App\Livewire\Concerns\Toasts;
use App\Models\Location;
use App\Models\Room;
use App\Support\Temperature\DeviationAccess;
use App\Support\Temperature\SheetAccess;
use App\Support\TemperaturePdfExport;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The export dialog of the All list. */
class Export extends Component
{
    use ChoosesMonth, Toasts;

    private const PDF_LIMIT = 1000;

    public string $location_id = '';

    /** @var list<string> */
    public array $room_ids = [];

    public string $month_type = 'this_month';

    public string $chosen_month = '';

    public function updatedLocationId(): void
    {
        $this->room_ids = [];
    }

    public function exportExcel(): ?BinaryFileResponse
    {
        $records = $this->deviations(roomsRequired: false)->with('location', 'room', 'serialNumber', 'roomTemperature')->get();

        if ($records->isEmpty()) {
            $this->toast('No data is found', 'warning');

            return null;
        }

        $parts = [Location::findOrFail($this->location_id)->location_name];

        if (count($this->room_ids) === 1) {
            $parts[] = Room::findOrFail($this->room_ids[0])->room_name;
        }

        $this->dispatch('export-done');

        return Excel::download(new TemperatureDeviationExport($records), $this->filename($parts));
    }

    public function exportPdf(): void
    {
        $query = $this->deviations(roomsRequired: true);
        $total = $query->count();

        if ($total === 0) {
            $this->toast('No data is found', 'warning');

            return;
        }

        if ($total > self::PDF_LIMIT) {
            $this->toast('Data export limit', 'warning', "Your selection has {$total} records. Only the first 1,000 will be exported for performance.", persistent: true);
        }

        $token = (string) Str::uuid();

        ExportTemperaturePdf::dispatch($token, TemperaturePdfExport::DEVIATION, $query->limit(self::PDF_LIMIT)->pluck('id')->all(), auth()->id());

        $this->dispatch('pdf-export-started', token: $token);
        $this->dispatch('export-done');
        $this->toast('Export started', 'info', 'Your PDF is being generated in the background. A preview will appear when it is ready.');
    }

    public function render(): View
    {
        return view('livewire.temperature-deviations.export', [
            'locations' => $this->locations()->pluck('location_name', 'id'),
            'rooms' => $this->location_id !== ''
                ? Room::where('location_id', $this->location_id)->orderBy('room_name')->pluck('room_name', 'id')
                : collect(),
        ]);
    }

    /** The validated selection. */
    private function deviations(bool $roomsRequired): Builder
    {
        $this->validate([
            'location_id' => ['required', Rule::in($this->locations()->pluck('id')->all())],
            'room_ids' => [$roomsRequired ? 'required' : 'present', 'array'],
            'room_ids.*' => [Rule::in(Room::where('location_id', (int) $this->location_id)->pluck('id')->all())],
            ...$this->monthRules('month_type', 'chosen_month'),
        ], attributes: [
            'location_id' => 'location',
            'room_ids' => 'rooms',
            'room_ids.*' => 'room',
            'chosen_month' => 'month',
        ]);

        return DeviationAccess::query(auth()->user())
            ->where('location_id', $this->location_id)
            ->when($this->room_ids !== [], fn (Builder $query) => $query->whereIn('room_id', $this->room_ids))
            ->whereBetween('date', $this->bounds($this->month($this->month_type, $this->chosen_month)));
    }

    private function locations(): Builder
    {
        $user = auth()->user();

        return Location::query()
            ->unless($user->hasRole(SheetAccess::ALL_LOCATIONS), fn (Builder $query) => $query->whereKey($user->location_id ?? 0))
            ->orderBy('location_name');
    }

    /** @param  list<string>  $parts */
    private function filename(array $parts): string
    {
        $slugs = array_map(fn (string $part) => strtoupper(str_replace([' ', '/', '\\'], '_', $part)), $parts);
        $month = $this->month($this->month_type, $this->chosen_month);

        return 'TemperatureDeviation_'.implode('_', $slugs).'_'.strtoupper($month->format('M')).$month->year.'.xlsx';
    }
}
