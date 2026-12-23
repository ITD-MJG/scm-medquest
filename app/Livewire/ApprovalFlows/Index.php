<?php

namespace App\Livewire\ApprovalFlows;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\ApprovalFlow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return ApprovalFlow::class;
    }

    protected function title(): string
    {
        return 'Approval Flows';
    }

    protected function singular(): string
    {
        return 'approval flow';
    }

    protected function routeName(): string
    {
        return 'app.approval-flows';
    }

    protected bool $bulkDelete = false;

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Name', 'value' => fn (ApprovalFlow $flow) => $flow->name, 'search' => 'name', 'sort' => 'name'],
            'model_type' => [
                'label' => 'Document Type', 'value' => fn (ApprovalFlow $flow) => Form::DOCUMENT_TYPES[$flow->model_type] ?? $flow->model_type,
                'sort' => 'model_type', 'type' => 'badge',
            ],
            'steps_count' => ['label' => 'Steps', 'value' => fn (ApprovalFlow $flow) => $flow->steps_count, 'sort' => 'steps_count'],
            'is_active' => ['label' => 'Active', 'value' => fn (ApprovalFlow $flow) => $flow->is_active, 'type' => 'boolean'],
            'updated_at' => ['label' => 'Updated At', 'value' => fn (ApprovalFlow $flow) => $flow->updated_at?->format('M j, Y H:i:s'), 'sort' => 'updated_at'],
        ];
    }

    protected function query(): Builder
    {
        return ApprovalFlow::query()->withCount('steps');
    }

    protected function defaultSort(Builder $query): void
    {
        $query->orderBy('name');
    }

    protected function blockedReason(Model $record): ?string
    {
        return $record->instances()->exists() ? 'This approval flow is already used by documents.' : null;
    }
}
