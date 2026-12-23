<?php

namespace App\Livewire\ApprovalFlows;

use App\Livewire\MasterData\ResourceForm;
use App\Models\ApprovalFlow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Form extends ResourceForm
{
    protected function model(): string
    {
        return ApprovalFlow::class;
    }

    protected function singular(): string
    {
        return 'approval flow';
    }

    protected function routeName(): string
    {
        return 'app.approval-flows';
    }

    public const DOCUMENT_TYPES = [
        'incoming_receipt' => 'Incoming Receipt',
        'incoming_receipt_grifols' => 'Incoming Receipt (Grifols)',
    ];

    protected function sections(): array
    {
        return ['flow' => ['title' => 'Flow']];
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Name', 'type' => 'text', 'section' => 'flow', 'rules' => ['required', 'string', 'max:255']],
            'model_type' => [
                'label' => 'Document Type', 'type' => 'select', 'section' => 'flow', 'options' => self::DOCUMENT_TYPES,
                'rules' => ['required', Rule::in(array_keys(self::DOCUMENT_TYPES)), Rule::unique('approval_flows', 'model_type')->ignore($this->editing?->getKey())],
            ],
            'is_active' => [
                'label' => 'Active', 'type' => 'toggle', 'section' => 'flow', 'default' => false, 'rules' => ['boolean'],
                'help' => 'Only one flow per document type can be active. Activating this flow retires the others.',
            ],
        ];
    }

    protected function persist(array $data): Model
    {
        $flow = parent::persist($data);

        if ($flow->is_active) {
            $flow->activate();
        }

        return $flow;
    }

    protected function viewData(): array
    {
        return ['below' => $this->editing ? 'livewire.approval-flows._steps' : null];
    }
}
