<?php

namespace App\Livewire\Principals;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Principal;
use App\Services\Sap\ProductImportService;
use Throwable;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return Principal::class;
    }

    protected function title(): string
    {
        return 'Principals';
    }

    protected function singular(): string
    {
        return 'principal';
    }

    protected function routeName(): string
    {
        return 'app.principals';
    }

    protected function viewData(): array
    {
        return ['actions' => 'livewire.principals._actions'];
    }

    protected function columns(): array
    {
        return [
            'code' => ['label' => 'Code', 'value' => fn (Principal $principal) => $principal->code, 'search' => 'code', 'sort' => 'code'],
            'name' => ['label' => 'Name', 'value' => fn (Principal $principal) => $principal->name, 'search' => 'name', 'sort' => 'name'],
            'is_active' => ['label' => 'Active', 'value' => fn (Principal $principal) => $principal->is_active, 'type' => 'boolean'],
        ];
    }

    public function pullFromSap(): void
    {
        try {
            $result = app(ProductImportService::class)->importPrincipals();
        } catch (Throwable $exception) {
            $this->toast('SAP import failed', 'failed', $exception->getMessage());

            return;
        }

        if ($result->isEmpty()) {
            $this->toast('Nothing imported', 'warning', 'SAP import is disabled or returned no rows.');

            return;
        }

        $this->toast('SAP import finished', 'success', "{$result->created} created, {$result->updated} updated.");
    }
}
