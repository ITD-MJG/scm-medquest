<?php

namespace App\Livewire\Products;

use App\Enums\StorageRequirement;
use App\Livewire\MasterData\ResourceForm;
use App\Models\Principal;
use App\Models\Product;
use Illuminate\Validation\Rule;

class Form extends ResourceForm
{
    protected ?string $uuidColumn = 'productId';

    protected function model(): string
    {
        return Product::class;
    }

    protected function singular(): string
    {
        return 'product';
    }

    protected function routeName(): string
    {
        return 'app.products';
    }

    protected function fields(): array
    {
        return [
            'internal_code' => ['label' => 'Internal Code', 'type' => 'text', 'createOnly' => true,
                'rules' => ['required', 'max:255', Rule::unique('products', 'internal_code')->ignore($this->editing?->getKey())]],
            'principal_id' => ['label' => 'Principal', 'type' => 'combobox', 'rules' => ['nullable', 'exists:principals,id'],
                'options' => Principal::orderBy('name')->pluck('name', 'id')],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'wide' => true, 'rules' => ['required']],
            'part_no' => ['label' => 'Part No', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
            'uom' => ['label' => 'UoM', 'type' => 'text', 'rules' => ['required', 'max:255']],
            'storage_requirement' => ['label' => 'Storage Requirement', 'type' => 'combobox',
                'rules' => ['nullable', Rule::enum(StorageRequirement::class)],
                'options' => collect(StorageRequirement::cases())->mapWithKeys(fn (StorageRequirement $case) => [$case->value => $case->label()])],
            'is_active' => ['label' => 'Active', 'type' => 'toggle', 'rules' => ['boolean'], 'default' => true],
        ];
    }
}
