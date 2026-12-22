<?php

namespace App\Livewire\Concerns;

use Livewire\WithPagination;

trait WithTable
{
    use WithPagination;

    public const PAGE_SIZES = [10, 20, 50, 100];

    public string $search = '';

    public string $sortColumn = '';

    public string $sortDirection = 'asc';

    public int $perPage = 10;

    /** @var list<string> */
    public array $selected = [];

    public function sortBy(string $column): void
    {
        $this->sortDirection = $this->sortColumn === $column && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortColumn = $column;
        $this->resetTable();
    }

    public function updatedSearch(): void
    {
        $this->resetTable();
    }

    public function updatedPerPage(): void
    {
        $this->resetTable();
    }

    /** @param  list<string|int>  $ids  the ids on the current page */
    public function toggleSelectPage(array $ids): void
    {
        $ids = array_map(strval(...), $ids);

        $this->selected = array_diff($ids, $this->selected) === []
            ? array_values(array_diff($this->selected, $ids))
            : array_values(array_unique([...$this->selected, ...$ids]));
    }

    protected function resetTable(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    protected function pageSize(): int
    {
        return in_array($this->perPage, self::PAGE_SIZES, true) ? $this->perPage : self::PAGE_SIZES[0];
    }

    protected function sortOrder(): string
    {
        return $this->sortDirection === 'desc' ? 'desc' : 'asc';
    }
}
