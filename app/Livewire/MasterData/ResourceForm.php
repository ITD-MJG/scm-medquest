<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\Toasts;
use BackedEnum;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

abstract class ResourceForm extends Component
{
    use Toasts;

    #[Locked]
    public ?Model $editing = null;

    public array $data = [];

    /** @var list<string> */
    protected array $roles = ResourceIndex::ROLES;

    protected ?string $uuidColumn = null;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function singular(): string;

    abstract protected function routeName(): string;

    /** @return array<string, array{label: string, type: 'text'|'email'|'number'|'password'|'textarea'|'toggle'|'select'|'combobox'|'multiselect', rules: array, section?: string, help?: string, hideOnEdit?: bool, options?: iterable, default?: mixed, wide?: bool, createOnly?: bool}> */
    abstract protected function fields(): array;

    /** @return array<string, array{title: string, description?: string}> headings for fields that name a `section` */
    protected function sections(): array
    {
        return [];
    }

    protected function record(string $key): ?Model
    {
        return (new ($this->model()))->resolveRouteBinding($key);
    }

    /** Current form values of a record. */
    protected function values(Model $record): array
    {
        return $record->attributesToArray();
    }

    protected function persist(array $data): Model
    {
        if ($this->editing) {
            $this->editing->update($data);

            return $this->editing;
        }

        return $this->model()::create($this->uuidColumn ? [...$data, $this->uuidColumn => (string) Str::orderedUuid()] : $data);
    }

    /** Extra view data, e.g. the `below` partial name. */
    protected function viewData(): array
    {
        return [];
    }

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole($this->roles), 403);
    }

    public function mount(?string $record = null): void
    {
        if ($record !== null) {
            $this->editing = $this->record($record) ?? abort(404);
        }

        $values = $this->editing ? $this->values($this->editing) : [];

        foreach ($this->fields() as $key => $field) {
            $value = $this->editing ? ($values[$key] ?? null) : ($field['default'] ?? null);
            $this->data[$key] = match (true) {
                $value instanceof BackedEnum => $value->value,
                $field['type'] === 'multiselect' => array_map(strval(...), $value ?? []),
                default => $value,
            };
        }
    }

    /** A crafted request must not put a list where one value belongs, or the reverse. */
    public function updatedData(): void
    {
        foreach ($this->fields() as $key => $field) {
            $value = $this->data[$key] ?? null;
            $valid = $field['type'] === 'multiselect'
                ? is_array($value) && array_filter($value, is_scalar(...)) === $value
                : $value === null || is_scalar($value);

            abort_unless($valid, 422);
        }
    }

    public function save(): void
    {
        $fields = array_filter($this->fields(), fn (array $field) => ! ($this->editing
            && (($field['createOnly'] ?? false) || ($field['hideOnEdit'] ?? false))));
        $rules = $attributes = [];

        foreach ($fields as $key => $field) {
            $rules["data.{$key}"] = $field['rules'];
            $attributes["data.{$key}"] = Str::lower($field['label']);
        }

        $this->validate($rules, attributes: $attributes);

        $data = [];

        foreach (array_keys($fields) as $key) {
            $data[$key] = ($this->data[$key] ?? null) === '' ? null : ($this->data[$key] ?? null);
        }

        DB::transaction(fn () => $this->persist($data));

        $this->flashToast(Str::ucfirst($this->singular()).' successfully '.($this->editing ? 'updated' : 'created'));
        $this->redirectRoute($this->routeName().'.index');
    }

    public function render(): View
    {
        $title = ($this->editing ? 'Edit ' : 'Create ').Str::title($this->singular());

        return view('livewire.master-data.form', [
            'fields' => $this->editing
                ? array_filter($this->fields(), fn (array $field) => ! ($field['hideOnEdit'] ?? false))
                : $this->fields(),
            'sections' => $this->sections(),
            'title' => $title,
            'singular' => $this->singular(),
            'routeName' => $this->routeName(),
            'below' => null,
            ...$this->viewData(),
        ])->layout('components.layouts.app', [
            'title' => $title,
            'breadcrumbs' => [['label' => Str::title(Str::plural($this->singular())), 'url' => route($this->routeName().'.index')]],
        ]);
    }
}
