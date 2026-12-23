<?php

namespace App\Livewire\TemperatureDeviations;

use App\Livewire\Concerns\Toasts;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\TemperatureDeviation;
use App\Support\Temperature\DeviationAccess;
use App\Support\Temperature\DeviationSignoff;
use App\Support\Temperature\SheetAccess;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use Toasts;

    private const PARENTS = ['location_id', 'room_id', 'serial_number_id', 'room_temperature_id'];

    private const NO_DEFAULT_LOCATION = ['Super Admin', 'Admin', 'Supply Chain Manager', 'QA Manager'];

    private const DEVIATION_WRITERS = ['Supply Chain Officer', 'Security'];

    private const ANALYSIS_WRITERS = ['QA Staff', 'QA Supervisor'];

    private const DEVIATION_FIELDS = ['temperature_deviation', 'deviation_reason'];

    private const ANALYSIS_FIELDS = ['length_temperature_deviation', 'risk_analysis'];

    private const FIELDS = ['date', 'time', ...self::PARENTS, ...self::DEVIATION_FIELDS, ...self::ANALYSIS_FIELDS];

    #[Locked]
    public ?int $deviationId = null;

    /** Sheet named in the URL of the create page. */
    #[Locked]
    public ?int $sheetId = null;

    /** Values as loaded or prefilled; restored for sections the user may not write. */
    #[Locked]
    public array $original = [];

    public $date = null;

    public $time = null;

    public $location_id = null;

    public $room_id = null;

    public $serial_number_id = null;

    public $room_temperature_id = null;

    public $temperature_deviation = null;

    public $deviation_reason = null;

    public $length_temperature_deviation = null;

    public $risk_analysis = null;

    public function mount($deviation = null): void
    {
        if ($deviation !== null) {
            $this->deviationId = (int) ($deviation instanceof Model ? $deviation->getKey() : $deviation);
            $record = $this->deviation();
            $this->date = Carbon::parse($record->date)->toDateString();
            $this->time = Carbon::parse($record->time)->format('H:i');
            $this->fill($record->only([...self::PARENTS, ...self::DEVIATION_FIELDS, ...self::ANALYSIS_FIELDS]));
        } else {
            $this->prefill();
        }

        $this->original = $this->only(self::FIELDS);
    }

    public function updatedLocationId(): void
    {
        $this->reset('room_id', 'serial_number_id', 'room_temperature_id');
    }

    public function updatedRoomId(): void
    {
        $this->reset('serial_number_id', 'room_temperature_id');
    }

    public function save(): void
    {
        $record = $this->deviationId ? $this->deviation() : null;

        $this->restoreLockedSections();
        $data = $this->validate($this->rules(), attributes: $this->attributeNames());

        $user = auth()->user();
        $signature = $user->initial.' '.strtoupper(now('Asia/Jakarta')->format('d M Y'));

        if ($record === null || $this->changed(self::DEVIATION_FIELDS)) {
            $data['pic'] = $signature;
        }

        if ($this->changed(self::ANALYSIS_FIELDS)) {
            $data['analyzer_pic'] = $signature;
        }

        DB::transaction(function () use ($record, $data) {
            if ($record !== null) {
                $record->update($this->onlyChanged($data));

                return;
            }

            TemperatureDeviation::create([
                ...$data,
                'date' => now()->toDateString(),
                'temperature_humidity_id' => $this->linkedSheetId((int) $data['room_id']),
                'temperatureDeviationId' => (string) Str::orderedUuid(),
            ]);
        });

        $this->flashToast('Temperature Deviation successfully '.($record ? 'updated' : 'created'));
        $this->redirect(route('app.temperature-deviations.index'));
    }

    public function review(): void
    {
        $this->sign(DeviationSignoff::REVIEWER, DeviationSignoff::review(...), 'reviewed');
    }

    public function acknowledge(): void
    {
        $this->sign(DeviationSignoff::ACKNOWLEDGER, DeviationSignoff::acknowledge(...), 'acknowledged');
    }

    public function render(): View
    {
        $user = auth()->user();
        $record = $this->deviationId ? $this->deviation() : null;
        $title = $record ? 'Edit Temperature Deviation' : 'Create Temperature Deviation';

        return view('livewire.temperature-deviations.form', [
            'title' => $title,
            'locations' => $this->locations()->orderBy('location_name')->pluck('location_name', 'id'),
            'rooms' => $this->location_id ? $this->rooms()->orderBy('room_name')->pluck('room_name', 'id') : collect(),
            'serialNumbers' => $this->room_id ? $this->serialNumbers()->pluck('serial_number', 'id') : collect(),
            'standards' => $this->room_id
                ? $this->standards()->get()->mapWithKeys(fn (RoomTemperature $standard) => [
                    $standard->id => "{$standard->temperature_start}°C to {$standard->temperature_end}°C",
                ])
                : collect(),
            'writesDeviation' => $user->hasRole(self::DEVIATION_WRITERS),
            'writesAnalysis' => $user->hasRole(self::ANALYSIS_WRITERS),
            'canReview' => $record && ! $record->is_reviewed && $user->hasRole(DeviationSignoff::REVIEWER),
            'canAcknowledge' => $record && ! $record->is_acknowledged && $user->hasRole(DeviationSignoff::ACKNOWLEDGER),
        ])->layout('components.layouts.app', [
            'title' => $title,
            'breadcrumbs' => [['label' => 'Temperature Deviation', 'url' => route('app.temperature-deviations.index')]],
        ]);
    }

    private function prefill(): void
    {
        $user = auth()->user();
        $this->date = now()->toDateString();
        $this->location_id = $user->hasRole(self::NO_DEFAULT_LOCATION) ? null : $user->location_id;

        $query = array_filter(request()->query(), is_string(...));
        $time = $query['time'] ?? '';
        $this->time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) ? $time : null;
        $this->sheetId = ctype_digit($query['temp_id'] ?? '') ? (int) $query['temp_id'] : null;

        $parents = array_intersect_key($query, array_flip(self::PARENTS));

        if (count(array_filter($parents, ctype_digit(...))) !== count(self::PARENTS)
            || ! $this->locations()->whereKey($parents['location_id'])->exists()) {
            return;
        }

        $this->fill($parents);
        $this->temperature_deviation = $query['temperature_deviation'] ?? null;
    }

    private function deviation(): TemperatureDeviation
    {
        return DeviationAccess::query(auth()->user())->findOrFail($this->deviationId);
    }

    private function linkedSheetId(int $roomId): ?int
    {
        $sheets = SheetAccess::query(auth()->user())->where('room_id', $roomId);

        $sheet = ($this->sheetId ? (clone $sheets)->find($this->sheetId) : null)
            ?? $sheets->whereDate('created_at', now('Asia/Jakarta')->toDateString())->latest()->first();

        return $sheet?->id;
    }

    private function restoreLockedSections(): void
    {
        $user = auth()->user();
        $locked = [
            ...$user->hasRole(self::DEVIATION_WRITERS) ? [] : self::DEVIATION_FIELDS,
            ...$user->hasRole(self::ANALYSIS_WRITERS) ? [] : self::ANALYSIS_FIELDS,
        ];

        $this->fill(array_intersect_key($this->original, array_flip($locked)));
    }

    /** A form left open must not undo what someone else saved meanwhile. */
    private function onlyChanged(array $data): array
    {
        $fields = array_filter(self::FIELDS, fn (string $field) => $this->changed([$field]));

        // The location chain only makes sense as a whole.
        if (array_intersect($fields, self::PARENTS) !== []) {
            $fields = [...$fields, ...self::PARENTS];
        }

        return array_intersect_key($data, array_flip([...$fields, 'pic', 'analyzer_pic']));
    }

    private function changed(array $fields): bool
    {
        foreach ($fields as $field) {
            $now = filled($this->{$field}) ? $this->{$field} : null;
            $before = filled($this->original[$field] ?? null) ? $this->original[$field] : null;

            if (is_numeric($now) && is_numeric($before) ? (float) $now !== (float) $before : $now !== $before) {
                return true;
            }
        }

        return false;
    }

    private function locations(): Builder
    {
        $user = auth()->user();
        $keep = $this->deviationId ? ($this->original['location_id'] ?? 0) : 0;
        $ids = $user->hasRole(SheetAccess::ALL_LOCATIONS)
            ? SheetAccess::locationIds($user)
            : [$user->location_id ?? 0];

        return Location::query()->when($ids !== [], fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->whereIn('id', $ids)->orWhere('id', $keep)
        ));
    }

    private function rooms(): Builder
    {
        return $this->childrenOf(Room::query(), 'location_id', 'room_id', $this->locations());
    }

    private function serialNumbers(): Builder
    {
        return $this->childrenOf(SerialNumber::query(), 'room_id', 'serial_number_id', $this->rooms());
    }

    private function standards(): Builder
    {
        return $this->childrenOf(RoomTemperature::query(), 'room_id', 'room_temperature_id', $this->rooms());
    }

    /** Rows under an allowed parent, plus the stored choice while an existing record keeps its parent. */
    private function childrenOf(Builder $query, string $parent, string $field, Builder $parents): Builder
    {
        $keep = $this->deviationId && ($this->original[$parent] ?? null) == $this->{$parent}
            ? ($this->original[$field] ?? 0)
            : 0;

        return $query->where(fn (Builder $query) => $query->where(
            fn (Builder $query) => $query->where($parent, $this->{$parent})->whereIn($parent, $parents->select('id'))
        )->orWhere('id', $keep));
    }

    private function rules(): array
    {
        $user = auth()->user();
        $reason = $user->hasRole('Security') ? 'required' : 'nullable';
        $analysis = $user->hasRole(self::ANALYSIS_WRITERS) ? 'required' : 'nullable';

        return [
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
            'location_id' => ['required', Rule::in($this->locations()->pluck('id')->all())],
            'room_id' => ['required', Rule::in($this->rooms()->pluck('id')->all())],
            'serial_number_id' => ['required', Rule::in($this->serialNumbers()->pluck('id')->all())],
            'room_temperature_id' => ['required', Rule::in($this->standards()->pluck('id')->all())],
            // The bounds are what the columns hold.
            'temperature_deviation' => ['required', 'numeric', 'between:-999.99,999.99'],
            'deviation_reason' => [$reason, 'string', 'max:255'],
            'length_temperature_deviation' => [$analysis, 'string', 'max:50'],
            'risk_analysis' => [$analysis, 'string', 'max:255'],
        ];
    }

    private function attributeNames(): array
    {
        return [
            'location_id' => 'location',
            'room_id' => 'room',
            'serial_number_id' => 'serial number',
            'room_temperature_id' => 'room temperature standards',
            'temperature_deviation' => 'temperature deviation',
            'deviation_reason' => 'reason for deviation',
            'length_temperature_deviation' => 'length of temperature deviation',
        ];
    }

    private function sign(string $role, callable $sign, string $verb): void
    {
        abort_unless($this->deviationId && auth()->user()->hasRole($role), 403);

        if ($sign($this->deviation(), auth()->user())) {
            $this->toast('Success!', body: "Marked as {$verb} successfully by {$role}.");

            return;
        }

        $this->toast("Already {$verb}", 'warning');
    }
}
