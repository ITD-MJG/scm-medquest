<?php

namespace App\Livewire\ApprovalFlows;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use App\Livewire\MasterData\ResourceIndex;
use App\Models\ApprovalFlow;
use App\Models\ApprovalFlowStep;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Models\Role;

/** Steps of one approval flow; every id is looked up through the flow. */
class Steps extends Component
{
    use Toasts, WithTable;

    #[Locked]
    public ApprovalFlow $flow;

    public bool $formOpen = false;

    #[Locked]
    public ?int $editing = null;

    public $label = '';

    public $sequence = null;

    public $role_name = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(ResourceIndex::ROLES), 403);
    }

    public function create(): void
    {
        $this->closeForm();
        $this->sequence = (int) $this->flow->steps()->max('sequence') + 1;
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $step = $this->step($id);

        $this->resetValidation();
        $this->editing = $step->id;
        $this->fill($step->only('label', 'sequence', 'role_name'));
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->reset('formOpen', 'editing', 'label', 'sequence', 'role_name');
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'label' => ['required', 'string', 'max:255'],
            'sequence' => ['required', 'integer', 'min:1', 'max:100000', Rule::unique('approval_flow_steps', 'sequence')
                ->where('approval_flow_id', $this->flow->id)->ignore($this->editing)],
            'role_name' => ['required', Rule::exists('roles', 'name')],
        ], attributes: ['role_name' => 'required role']);

        $step = $this->editing ? $this->step($this->editing) : null;

        DB::transaction(fn () => $step ? $step->update($data) : $this->flow->steps()->create($data));

        $this->closeForm();
        $this->toast($step ? 'Saved' : 'Created');
    }

    public function delete(int $id): void
    {
        $step = $this->step($id);

        DB::transaction(fn () => $step->delete());

        $this->closeForm();
        $this->resetTable();
        $this->toast('Deleted');
    }

    public function deleteSelected(): void
    {
        DB::transaction(fn () => $this->flow->steps()->whereKey($this->selected)->get()->each->delete());

        $this->closeForm();
        $this->resetTable();
        $this->toast('Deleted');
    }

    private function step(int $id): ApprovalFlowStep
    {
        return $this->flow->steps()->find($id) ?? abort(404);
    }

    public function render(): View
    {
        // reorder() drops the relation's own sequence ordering.
        $query = $this->flow->steps()->reorder();

        if ($this->search !== '') {
            $query->where('label', 'like', "%{$this->search}%");
        }

        $column = in_array($this->sortColumn, ['sequence', 'role_name'], true) ? $this->sortColumn : 'sequence';

        return view('livewire.approval-flows.steps', [
            'rows' => $query->orderBy($column, $column === $this->sortColumn ? $this->sortOrder() : 'asc')->orderBy('id')->paginate($this->pageSize()),
            'roleNames' => Role::orderBy('name')->pluck('name'),
        ]);
    }
}
