<?php

namespace App\Livewire\TemperatureHumidities;

use App\Exports\AllLocationsTemperatureHumidityExport;
use App\Exports\TemperatureHumidityExport;
use App\Jobs\ExportTemperaturePdf;
use App\Livewire\Concerns\Toasts;
use App\Models\Location;
use App\Models\Room;
use App\Models\TemperatureHumidity;
use App\Support\TemperaturePdfExport;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The export dialogs of the All list. */
class Export extends Component
{
    use Toasts;

    private const ALL_LOCATIONS_EXPORTERS = ['Supply Chain Manager', 'QA Manager'];

    private const MONTH_TYPES = ['this_month', 'choose'];

    private const PDF_LIMIT = 1000;

    public string $location_id = '';

    /** @var list<string> */
    public array $room_ids = [];

    public string $month_type = 'this_month';

    public string $chosen_month = '';

    public string $month_type_all = 'this_month';

    public string $chosen_month_all = '';

    public function updatedLocationId(): void
    {
        $this->room_ids = [];
    }

    public function exportExcel(): ?BinaryFileResponse
    {
        $records = $this->sheets()->with('location', 'room', 'serialNumber', 'roomTemperature')->get();

        if ($records->isEmpty()) {
            $this->toast('No data is found', 'warning');

            return null;
        }

        $location = Location::findOrFail($this->location_id);
        $parts = [$location->location_name];

        if (count($this->room_ids) === 1) {
            $parts[] = Room::findOrFail($this->room_ids[0])->room_name;
        }

        $this->dispatch('export-done');

        return Excel::download(
            new TemperatureHumidityExport($records, $location->location_name),
            $this->filename($parts, $this->month($this->month_type, $this->chosen_month)),
        );
    }

    public function exportPdf(): void
    {
        $query = $this->sheets();
        $total = $query->count();

        if ($total === 0) {
            $this->toast('No data is found', 'warning');

            return;
        }

        if ($total > self::PDF_LIMIT) {
            $this->toast('Data export limit', 'warning', "Your selection has {$total} records. Only the first 1,000 will be exported for performance.", persistent: true);
        }

        $token = (string) Str::uuid();

        ExportTemperaturePdf::dispatch($token, TemperaturePdfExport::HUMIDITY, $query->limit(self::PDF_LIMIT)->pluck('id')->all(), auth()->id());

        $this->dispatch('pdf-export-started', token: $token);
        $this->dispatch('export-done');
        $this->toast('Export started', 'info', 'Your PDF is being generated in the background. A preview will appear when it is ready.');
    }

    public function exportAll(): ?BinaryFileResponse
    {
        abort_unless($this->canExportAll(), 403);

        $this->validate(
            $this->monthRules('month_type_all', 'chosen_month_all'),
            attributes: ['month_type_all' => 'month type', 'chosen_month_all' => 'month'],
        );

        $month = $this->month($this->month_type_all, $this->chosen_month_all);
        $data = [];

        foreach (Location::all() as $location) {
            $records = TemperatureHumidity::query()
                ->where('location_id', $location->id)
                ->whereBetween('period', $this->bounds($month))
                ->with('location', 'room', 'serialNumber', 'roomTemperature')
                ->get();

            if ($records->isNotEmpty()) {
                $data[$location->id] = [
                    'records' => $records,
                    'location' => $location,
                    'location_name' => $location->location_name,
                ];
            }
        }

        if ($data === []) {
            $this->toast('No data is found', 'warning');

            return null;
        }

        $this->dispatch('export-done');

        return Excel::download(new AllLocationsTemperatureHumidityExport($data), $this->filename(['ALL'], $month));
    }

    public function render(): View
    {
        return view('livewire.temperature-humidities.export', [
            'locations' => $this->locations()->pluck('location_name', 'id'),
            'rooms' => $this->location_id !== ''
                ? Room::where('location_id', $this->location_id)->orderBy('room_name')->pluck('room_name', 'id')
                : collect(),
            'canExportAll' => $this->canExportAll(),
        ]);
    }

    /** The validated selection; also used by the PDF export. */
    private function sheets(): Builder
    {
        $this->validate([
            'location_id' => ['required', Rule::in($this->locations()->pluck('id')->all())],
            'room_ids' => ['required', 'array'],
            'room_ids.*' => [Rule::in(Room::where('location_id', (int) $this->location_id)->pluck('id')->all())],
            ...$this->monthRules('month_type', 'chosen_month'),
        ], attributes: [
            'location_id' => 'location',
            'room_ids' => 'rooms',
            'room_ids.*' => 'room',
            'chosen_month' => 'month',
        ]);

        return TemperatureHumidity::query()
            ->where('location_id', $this->location_id)
            ->whereIn('room_id', $this->room_ids)
            ->whereBetween('period', $this->bounds($this->month($this->month_type, $this->chosen_month)));
    }

    private function locations(): Builder
    {
        $own = auth()->user()->location_id;

        return Location::query()->when($own, fn (Builder $query) => $query->whereKey($own))->orderBy('location_name');
    }

    private function canExportAll(): bool
    {
        return auth()->user()->location_id === null && auth()->user()->hasRole(self::ALL_LOCATIONS_EXPORTERS);
    }

    private function monthRules(string $type, string $chosen): array
    {
        return [
            $type => ['required', Rule::in(self::MONTH_TYPES)],
            $chosen => ["required_if:{$type},choose", 'nullable', 'date_format:Y-m'],
        ];
    }

    private function month(string $type, string $chosen): Carbon
    {
        return ($type === 'choose' ? Carbon::parse($chosen.'-01') : Carbon::now())->startOfMonth();
    }

    /** @return array{string, string} */
    private function bounds(Carbon $month): array
    {
        return [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()];
    }

    /** @param  list<string>  $parts */
    private function filename(array $parts, Carbon $month): string
    {
        $slugs = array_map(fn (string $part) => strtoupper(str_replace([' ', '/', '\\'], '_', $part)), $parts);

        return 'TemperatureHumidity_'.implode('_', $slugs).'_'.strtoupper($month->format('M')).$month->year.'.xlsx';
    }
}
