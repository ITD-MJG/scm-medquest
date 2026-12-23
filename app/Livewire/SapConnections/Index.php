<?php

namespace App\Livewire\SapConnections;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\SapConnection;
use Illuminate\Database\Eloquent\Builder;

class Index extends ResourceIndex
{
    use TestsConnection;

    protected function model(): string
    {
        return SapConnection::class;
    }

    protected function title(): string
    {
        return 'SAP Connections';
    }

    protected function singular(): string
    {
        return 'SAP connection';
    }

    protected function routeName(): string
    {
        return 'app.sap-connections';
    }

    protected bool $viewable = true;

    protected bool $bulkDelete = false;

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Name', 'value' => fn (SapConnection $row) => $row->name, 'search' => 'name', 'sort' => 'name'],
            'driver' => ['label' => 'Driver', 'value' => fn (SapConnection $row) => $row->driver, 'sort' => 'driver', 'type' => 'badge'],
            'host' => ['label' => 'Host', 'value' => fn (SapConnection $row) => $row->host, 'search' => 'host'],
            'database' => ['label' => 'Database', 'value' => fn (SapConnection $row) => $row->database, 'search' => 'database'],
            'is_active' => ['label' => 'Active', 'value' => fn (SapConnection $row) => $row->is_active, 'type' => 'boolean'],
            'last_test_status' => [
                'label' => 'Last Test', 'value' => fn (SapConnection $row) => $row->last_test_status ?? 'never tested', 'type' => 'badge',
                'variant' => fn (SapConnection $row) => match ($row->last_test_status) {
                    'success' => 'primary',
                    'failed' => 'destructive',
                    default => 'secondary',
                },
            ],
            'last_tested_at' => ['label' => 'Tested At', 'value' => fn (SapConnection $row) => $row->last_tested_at?->format('M j, Y H:i:s'), 'sort' => 'last_tested_at'],
        ];
    }

    protected function defaultSort(Builder $query): void
    {
        $query->orderBy('name');
    }

    protected function viewData(): array
    {
        return ['rowActions' => 'livewire.sap-connections._row-actions'];
    }

    public function test(int $id): void
    {
        $this->testConnection(SapConnection::findOrFail($id));
    }
}
