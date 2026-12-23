<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Component;

abstract class ResourceIndex extends Component
{
    use Toasts, WithTable;

    public const ROLES = ['Super Admin', 'Admin'];

    protected bool $viewable = false;

    protected bool $rowDelete = true;

    protected string $deleteWarning = 'This cannot be undone.';

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function title(): string;

    abstract protected function singular(): string;

    abstract protected function routeName(): string;

    /**
     * `search` is a column or "relation.column"; `sort` a column or subquery.
     *
     * @return array<string, array{label: string, value: \Closure, search?: string, sort?: mixed, type?: 'text'|'boolean'|'badge'}>
     */
    abstract protected function columns(): array;

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(self::ROLES), 403);
    }

    protected function query(): Builder
    {
        return $this->model()::query();
    }

    protected function defaultSort(Builder $query): void
    {
        $query->latest('created_at');
    }

    /** Extra view data, e.g. the `actions` or `filters` partial names. */
    protected function viewData(): array
    {
        return [];
    }

    public function delete(int $id): void
    {
        abort_unless($this->rowDelete, 404);

        DB::transaction(fn () => $this->model()::findOrFail($id)->delete());

        $this->resetTable();
        $this->toast('Deleted');
    }

    public function deleteSelected(): void
    {
        DB::transaction(fn () => $this->model()::whereKey($this->selected)->get()->each->delete());

        $this->resetTable();
        $this->toast('Deleted');
    }

    public function render(): View
    {
        $columns = $this->columns();
        $query = $this->query();
        $this->applySearch($query, array_filter(array_column($columns, 'search')));

        if ($sort = $columns[$this->sortColumn]['sort'] ?? null) {
            $query->orderBy($sort, $this->sortOrder());
        } else {
            $this->defaultSort($query);
        }

        return view('livewire.master-data.index', [
            'rows' => $query->orderBy($query->getModel()->getQualifiedKeyName())->paginate($this->pageSize()),
            'columns' => $columns,
            'title' => $this->title(),
            'singular' => $this->singular(),
            'routeName' => $this->routeName(),
            'viewable' => $this->viewable,
            'rowDelete' => $this->rowDelete,
            'deleteWarning' => $this->deleteWarning,
            'plural' => Str::lower($this->title()),
            'actions' => null,
            'filters' => null,
            ...$this->viewData(),
        ])->layout('components.layouts.app', ['title' => $this->title()]);
    }

    /** Every word must match at least one searchable column. */
    private function applySearch(Builder $query, array $searchable): void
    {
        if ($searchable === []) {
            return;
        }

        foreach (preg_split('/\s+/', $this->search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(function (Builder $query) use ($searchable, $word) {
                foreach ($searchable as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $field] = explode('.', $column, 2);
                        $query->orWhereHas($relation, fn (Builder $related) => $related->where($field, 'like', "%{$word}%"));
                    } else {
                        $query->orWhere($query->qualifyColumn($column), 'like', "%{$word}%");
                    }
                }
            });
        }
    }
}
