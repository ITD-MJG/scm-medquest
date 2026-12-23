<?php

namespace App\Livewire\Products;

use App\Enums\ProductSource;
use App\Jobs\ImportSapProductsJob;
use App\Livewire\MasterData\ResourceIndex;
use App\Models\Principal;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Index extends ResourceIndex
{
    public string $sourceFilter = '';

    /** What the Filter dropdown holds until "Apply Filter". */
    public string $pendingSource = '';

    protected string $deleteWarning = 'Its stock batches and the incoming receipt lines that use it are deleted too.';

    protected function model(): string
    {
        return Product::class;
    }

    protected function title(): string
    {
        return 'Products';
    }

    protected function singular(): string
    {
        return 'product';
    }

    protected function routeName(): string
    {
        return 'app.products';
    }

    protected function viewData(): array
    {
        return [
            'actions' => 'livewire.products._actions',
            'filters' => 'livewire.products._filters',
            'sources' => collect(ProductSource::cases())->mapWithKeys(fn (ProductSource $case) => [$case->value => $case->label()]),
        ];
    }

    protected function query(): Builder
    {
        return Product::query()->with('principal')
            ->when($this->sourceFilter !== '', fn (Builder $query) => $query->where('source', $this->sourceFilter));
    }

    protected function columns(): array
    {
        return [
            'internal_code' => ['label' => 'Internal Code', 'value' => fn (Product $product) => $product->internal_code, 'search' => 'internal_code', 'sort' => 'internal_code'],
            'description' => ['label' => 'Description', 'value' => fn (Product $product) => Str::limit((string) $product->description, 50), 'search' => 'description', 'sort' => 'description'],
            'principal' => [
                'label' => 'Principal',
                'value' => fn (Product $product) => $product->principal?->name,
                'search' => 'principal.name',
                'sort' => Principal::select('name')->whereColumn('principals.id', 'products.principal_id'),
            ],
            'uom' => ['label' => 'UoM', 'value' => fn (Product $product) => $product->uom, 'sort' => 'uom'],
            'source' => ['label' => 'Source', 'value' => fn (Product $product) => $product->source?->label(), 'type' => 'badge'],
            'is_active' => ['label' => 'Active', 'value' => fn (Product $product) => $product->is_active, 'type' => 'boolean'],
        ];
    }

    public function applyFilters(): void
    {
        $this->sourceFilter = $this->pendingSource;
        $this->resetTable();
    }

    public function resetFilters(): void
    {
        $this->reset('sourceFilter', 'pendingSource');
        $this->resetTable();
    }

    public function pullFromSap(): void
    {
        if (! config('sap.enabled')) {
            $this->toast('SAP import is disabled', 'warning', 'Set SAP_IMPORT_ENABLED=true to pull from SAP.');

            return;
        }

        ImportSapProductsJob::dispatch();

        $this->toast('SAP import started', 'info', 'Products are importing in the background and may take a few minutes. Refresh this page to see them.');
    }
}
