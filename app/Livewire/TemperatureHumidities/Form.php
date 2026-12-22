<?php

namespace App\Livewire\TemperatureHumidities;

use App\Livewire\Concerns\Toasts;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\TemperatureHumidity;
use App\Support\Temperature\SheetAccess;
use App\Support\Temperature\SheetSignoff;
use App\Support\Temperature\TimeWindow;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use Toasts;

    private const PARENTS = ['location_id', 'room_id', 'serial_number_id', 'room_temperature_id'];

    private const NO_DEFAULT_LOCATION = ['Super Admin', 'Admin', 'Supply Chain Manager', 'QA Manager'];

    #[Locked]
    public ?int $sheetId = null;

    /** Values as loaded, so only what the user changed is written. */
    #[Locked]
    public array $original = [];

    public $date = null;

    public $period = null;

    public $location_id = null;

    public $room_id = null;

    public $serial_number_id = null;

    public $room_temperature_id = null;

    /** @var array<string, mixed> keyed time_0200, temp_0200, rh_0200, ... */
    public array $readings = [];

    public function mount($sheet = null): void
    {
        $user = auth()->user();

        if ($sheet !== null) {
            $this->sheetId = (int) ($sheet instanceof Model ? $sheet->getKey() : $sheet);
            $record = $this->sheet();
            $this->date = Carbon::parse($record->date)->toDateString();
            $this->period = Carbon::parse($record->period)->format('Y-m');
            $this->fill($record->only(self::PARENTS));
        } else {
            $record = null;
            $this->date = now()->toDateString();
            $this->period = now()->format('Y-m');
            $this->location_id = $user->hasRole(self::NO_DEFAULT_LOCATION) ? null : $user->location_id;
        }

        foreach (TemperatureHumidity::TIME_SLOTS as $slot) {
            $time = $record?->{"time_{$slot}"};
            $this->readings["time_{$slot}"] = $time ? Carbon::parse($time)->format('H:i') : null;
            $this->readings["temp_{$slot}"] = $record?->{"temp_{$slot}"};
            $this->readings["rh_{$slot}"] = $record?->{"rh_{$slot}"};
        }

        $this->original = [...$this->readings, ...($record?->only(self::PARENTS) ?? [])];
    }

    public function updatedLocationId(): void
    {
        $this->reset('room_id', 'serial_number_id', 'room_temperature_id');
    }

    public function updatedRoomId(): void
    {
        $this->reset('serial_number_id', 'room_temperature_id');

        $taken = $this->room_id && TemperatureHumidity::where('room_id', $this->room_id)
            ->whereDate('date', now())
            ->when($this->sheetId, fn (Builder $query) => $query->whereKeyNot($this->sheetId))
            ->exists();

        if ($taken) {
            $this->toast('⚠️ A record for this location already exists today.', 'failed');
        }
    }

    public function save(): void
    {
        $record = $this->sheetId ? $this->sheet() : null;

        $data = $this->validate($this->rules(), attributes: $this->attributeNames());
        $attributes = [
            'date' => $data['date'],
            'period' => $data['period'].'-01',
            ...array_intersect_key($data, array_flip(self::PARENTS)),
            ...$this->changedReadings(),
        ];

        $record = DB::transaction(function () use ($record, $attributes) {
            if ($record === null) {
                return TemperatureHumidity::create([...$attributes, 'temperatureId' => (string) Str::orderedUuid()]);
            }

            $record->update($attributes);

            return $record;
        });

        $this->flashToast('Temperature & Humidity successfully '.($this->sheetId ? 'updated' : 'created'));
        $this->redirect($this->nextPage($record->refresh(), created: $this->sheetId === null));
    }

    public function review(): void
    {
        $this->sign(SheetSignoff::REVIEWERS, SheetSignoff::review(...), 'reviewed');
    }

    public function acknowledge(): void
    {
        $this->sign(SheetSignoff::ACKNOWLEDGERS, SheetSignoff::acknowledge(...), 'acknowledged');
    }

    public function render(): View
    {
        $user = auth()->user();
        $record = $this->sheetId ? $this->sheet() : null;
        $title = $record ? 'Edit Temperature & Humidity' : 'Create Temperature & Humidity';

        return view('livewire.temperature-humidities.form', [
            'title' => $title,
            'locations' => $this->locations()->orderBy('location_name')->pluck('location_name', 'id'),
            'rooms' => $this->location_id ? $this->rooms()->orderBy('room_name')->pluck('room_name', 'id') : collect(),
            'serialNumbers' => $this->room_id ? $this->serialNumbers()->pluck('serial_number', 'id') : collect(),
            'standards' => $this->room_id
                ? $this->standards()->get()->mapWithKeys(fn (RoomTemperature $standard) => [
                    $standard->id => "{$standard->temperature_start}°C to {$standard->temperature_end}°C",
                ])
                : collect(),
            'open' => collect(TemperatureHumidity::TIME_SLOTS)
                ->mapWithKeys(fn (string $slot) => [$slot => TimeWindow::isOpen($slot, $user)]),
            'canReview' => $record && ! $record->is_reviewed && $user->hasRole(SheetSignoff::REVIEWERS),
            'canAcknowledge' => $record && ! $record->is_acknowledged && $user->hasRole(SheetSignoff::ACKNOWLEDGERS),
        ])->layout('components.layouts.app', [
            'title' => $title,
            'breadcrumbs' => [['label' => 'Temperature & Humidity', 'url' => route('app.temperature-humidities.index')]],
        ]);
    }

    private function sheet(): TemperatureHumidity
    {
        return SheetAccess::query(auth()->user())->findOrFail($this->sheetId);
    }

    private function locations(): Builder
    {
        $ids = SheetAccess::locationIds(auth()->user());

        return Location::query()->when($ids !== [], fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->whereIn('id', $ids)->orWhere('id', $this->original['location_id'] ?? 0)
        ));
    }

    private function rooms(): Builder
    {
        return $this->childrenOf(Room::query(), 'location_id', 'room_id');
    }

    private function serialNumbers(): Builder
    {
        return $this->childrenOf(SerialNumber::query(), 'room_id', 'serial_number_id');
    }

    private function standards(): Builder
    {
        return $this->childrenOf(RoomTemperature::query(), 'room_id', 'room_temperature_id');
    }

    /** Rows under the chosen parent, plus the stored choice while the parent is unchanged. */
    private function childrenOf(Builder $query, string $parent, string $field): Builder
    {
        $keep = ($this->original[$parent] ?? null) == $this->{$parent} ? ($this->original[$field] ?? 0) : 0;

        return $query->where(fn (Builder $query) => $query->where($parent, $this->{$parent})->orWhere('id', $keep));
    }

    private function rules(): array
    {
        $rules = [
            'date' => ['required', 'date'],
            'period' => ['required', 'date_format:Y-m'],
            'location_id' => ['required', Rule::in($this->locations()->pluck('id')->all())],
            'room_id' => ['required', Rule::in($this->rooms()->pluck('id')->all())],
            'serial_number_id' => ['required', Rule::in($this->serialNumbers()->pluck('id')->all())],
            'room_temperature_id' => ['required', Rule::in($this->standards()->pluck('id')->all())],
        ];

        foreach (TemperatureHumidity::TIME_SLOTS as $slot) {
            // Lower bounds only keep absurd input out of the database columns.
            $rules["readings.time_{$slot}"] = ['nullable', 'date_format:H:i'];
            $rules["readings.temp_{$slot}"] = ['nullable', 'numeric', 'min:-999', 'max:100'];
            $rules["readings.rh_{$slot}"] = ['nullable', 'numeric', 'min:-999', 'max:100'];
        }

        return $rules;
    }

    private function attributeNames(): array
    {
        $names = [
            'location_id' => 'location',
            'room_id' => 'room',
            'serial_number_id' => 'serial number',
            'room_temperature_id' => 'room temperature standards',
        ];

        foreach (TemperatureHumidity::TIME_SLOTS as $slot) {
            $at = substr($slot, 0, 2).':00';
            $names["readings.time_{$slot}"] = "{$at} time";
            $names["readings.temp_{$slot}"] = "{$at} temperature";
            $names["readings.rh_{$slot}"] = "{$at} humidity";
        }

        return $names;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException when a closed slot was changed
     */
    private function changedReadings(): array
    {
        $changed = $errors = [];

        foreach (TemperatureHumidity::TIME_SLOTS as $slot) {
            foreach (["time_{$slot}", "temp_{$slot}", "rh_{$slot}"] as $field) {
                $value = filled($this->readings[$field] ?? null) ? $this->readings[$field] : null;
                $before = $this->original[$field] ?? null;
                $same = $value === null || $before === null
                    ? $value === $before
                    : (str_starts_with($field, 'time_') ? $value === $before : (float) $value === (float) $before);

                if ($same) {
                    continue;
                }

                if (! TimeWindow::isOpen($slot, auth()->user())) {
                    $errors["readings.{$field}"] = 'The '.substr($slot, 0, 2).':00 entry window is closed.';
                    // Its input is now read-only, so put the stored value back or no later save can pass.
                    $this->readings[$field] = $before;

                    continue;
                }

                $changed[$field] = $value;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $changed;
    }

    private function nextPage(TemperatureHumidity $sheet, bool $created): string
    {
        $deviation = $created && auth()->user()->hasRole('Super Admin') ? null : TimeWindow::currentDeviation($sheet);

        if ($deviation === null) {
            return route('app.temperature-humidities.index');
        }

        return route('filament.dashboard.resources.temperature-deviations.create', array_filter([
            'temp_id' => $sheet->id,
            ...$sheet->only(self::PARENTS),
            'time' => $deviation['time'],
            'temperature_deviation' => $deviation['temperature'],
        ], fn ($value) => $value !== null));
    }

    private function sign(array $roles, callable $sign, string $verb): void
    {
        abort_unless(auth()->user()->hasRole($roles), 403);

        if ($sign($this->sheet(), auth()->user())) {
            $this->toast('Success!', body: "Marked as {$verb} successfully by ".auth()->user()->name.'.');
        }
    }
}
