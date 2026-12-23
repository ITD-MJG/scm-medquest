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

    protected string $uuidColumn;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function singular(): string;

    abstract protected function routeName(): string;

    /** @return array<string, array{label: string, type: 'text'|'textarea'|'toggle'|'select'|'combobox', rules: array, options?: iterable, default?: mixed, wide?: bool, createOnly?: bool}> */
    abstract protected function fields(): array;

    /** Extra view data, e.g. the `below` partial name. */
    protected function viewData(): array
    {
        return [];
    }

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(ResourceIndex::ROLES), 403);
    }

    public function mount(?string $record = null): void
    {
        if ($record !== null) {
            $this->editing = (new ($this->model()))->resolveRouteBinding($record) ?? abort(404);
        }

        foreach ($this->fields() as $key => $field) {
            $value = $this->editing ? $this->editing->getAttribute($key) : ($field['default'] ?? null);
            $this->data[$key] = $value instanceof BackedEnum ? $value->value : $value;
        }
    }

    public function save(): void
    {
        $fields = array_filter($this->fields(), fn (array $field) => ! ($this->editing && ($field['createOnly'] ?? false)));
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

        DB::transaction(fn () => $this->editing
            ? $this->editing->update($data)
            : $this->model()::create([...$data, $this->uuidColumn => (string) Str::orderedUuid()]));

        $this->flashToast(Str::ucfirst($this->singular()).' successfully '.($this->editing ? 'updated' : 'created'));
        $this->redirectRoute($this->routeName().'.index');
    }

    public function render(): View
    {
        $title = ($this->editing ? 'Edit ' : 'Create ').Str::title($this->singular());

        return view('livewire.master-data.form', [
            'fields' => $this->fields(),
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
