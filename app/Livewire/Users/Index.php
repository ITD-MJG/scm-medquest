<?php

namespace App\Livewire\Users;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Location;
use App\Models\User;
use App\Support\Username;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class Index extends ResourceIndex
{
    protected function model(): string
    {
        return User::class;
    }

    protected function title(): string
    {
        return 'Users';
    }

    protected function singular(): string
    {
        return 'user';
    }

    protected function routeName(): string
    {
        return 'app.users';
    }

    public string $roleFilter = '';

    public string $statusFilter = '';

    public string $passwordChangeFilter = '';

    public string $pendingRole = '';

    public string $pendingStatus = '';

    public string $pendingPasswordChange = '';

    protected string $deleteWarning = 'This cannot be undone.';

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Name', 'value' => fn (User $user) => $user->name, 'search' => 'name'],
            'username' => ['label' => 'Username', 'value' => fn (User $user) => $user->username, 'search' => 'username'],
            'initial' => ['label' => 'Initial', 'value' => fn (User $user) => $user->initial, 'search' => 'initial'],
            'email' => ['label' => 'Email', 'value' => fn (User $user) => $user->email, 'search' => 'email'],
            'location' => [
                'label' => 'Location', 'value' => fn (User $user) => $user->location?->location_name ?? 'All Locations',
                'search' => 'location.location_name',
                'sort' => Location::select('location_name')->whereColumn('locations.id', 'users.location_id'),
            ],
            'roles' => ['label' => 'Roles', 'value' => fn (User $user) => $user->roles->pluck('name')->all(), 'search' => 'roles.name', 'type' => 'badges'],
            'is_active' => ['label' => 'Active', 'value' => fn (User $user) => $user->is_active, 'type' => 'boolean'],
            'password_change_required' => ['label' => 'First Pass Change?', 'value' => fn (User $user) => ! $user->password_change_required, 'type' => 'boolean'],
        ];
    }

    /** The system user (id 1) is never listed or changed. */
    protected function query(): Builder
    {
        return User::query()->with(['location', 'roles'])->whereKeyNot(1)
            ->when($this->roleFilter !== '', fn (Builder $query) => $query->whereHas('roles', fn (Builder $role) => $role->whereKey($this->roleFilter)))
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === '1'))
            ->when($this->passwordChangeFilter !== '', fn (Builder $query) => $query->where('password_change_required', $this->passwordChangeFilter === '1'));
    }

    protected function defaultSort(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    protected function viewData(): array
    {
        return [
            'filters' => 'livewire.users._filters',
            'rowActions' => 'livewire.users._row-actions',
            'bulkActions' => 'livewire.users._bulk-actions',
            'roleOptions' => Role::whereKeyNot(1)->orderBy('name')->pluck('name', 'id')->all(),
            'activeFilterCount' => count(array_filter([$this->roleFilter, $this->statusFilter, $this->passwordChangeFilter], fn (string $value) => $value !== '')),
        ];
    }

    protected function blockedReason(Model $record): ?string
    {
        return $record->is(auth()->user()) ? 'You cannot delete your own account.' : null;
    }

    public function applyFilters(): void
    {
        $this->roleFilter = $this->pendingRole;
        $this->statusFilter = $this->pendingStatus;
        $this->passwordChangeFilter = $this->pendingPasswordChange;
        $this->resetTable();
    }

    public function resetFilters(): void
    {
        $this->reset('roleFilter', 'statusFilter', 'passwordChangeFilter', 'pendingRole', 'pendingStatus', 'pendingPasswordChange');
        $this->resetTable();
    }

    public function resetPassword(int $id): void
    {
        $this->user($id)->update(['password' => 'Scm2025!', 'password_change_required' => true]);
        $this->toast('Password reset');
    }

    public function generateUsername(int $id): void
    {
        $user = $this->user($id);
        abort_unless(blank($user->username) || auth()->user()->hasRole('Super Admin'), 403);

        $this->rename($user);
        $this->toast('Username generated');
    }

    public function forcePasswordChange(int $id): void
    {
        $this->user($id)->update(['password_change_required' => true]);
        $this->toast('Password change required');
    }

    public function toggleActive(int $id): void
    {
        $user = $this->user($id);

        if ($user->is_active && $user->is(auth()->user())) {
            $this->toast('Not deactivated', 'warning', 'You cannot deactivate your own account.');

            return;
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->toast($user->is_active ? 'User activated' : 'User deactivated');
    }

    public function activateSelected(): void
    {
        $this->eachSelected(fn (User $user) => $user->update(['is_active' => true]), 'Users activated');
    }

    public function deactivateSelected(): void
    {
        $self = (string) auth()->id();
        $includesSelf = in_array($self, array_map(strval(...), $this->selected), true);
        $this->selected = array_values(array_filter($this->selected, fn ($id) => (string) $id !== $self));
        $skipped = $includesSelf ? 'Your own account was not deactivated.' : null;

        if ($this->selected === []) {
            $this->resetTable();
            $this->toast('Not deactivated', 'warning', $skipped);

            return;
        }

        $this->eachSelected(fn (User $user) => $user->update(['is_active' => false]), 'Users deactivated', $skipped);
    }

    public function forcePasswordChangeSelected(): void
    {
        $this->eachSelected(fn (User $user) => $user->update(['password_change_required' => true]), 'Password change required');
    }

    public function generateUsernameSelected(): void
    {
        $this->eachSelected($this->rename(...), 'Usernames generated');
    }

    /** 1 is BizPark 1, 2 is BizPark 2. */
    public function assignLocationSelected(int $locationId): void
    {
        abort_unless(in_array($locationId, [1, 2], true) && Location::whereKey($locationId)->exists(), 404);

        $this->eachSelected(fn (User $user) => $user->update(['location_id' => $locationId]), 'Location assigned');
    }

    private function user(int $id): User
    {
        return User::whereKeyNot(1)->findOrFail($id);
    }

    private function rename(User $user): void
    {
        $user->update(['username' => Username::for($user->name, $user->id)]);
    }

    private function eachSelected(Closure $change, string $message, ?string $body = null): void
    {
        DB::transaction(fn () => User::whereKeyNot(1)->whereKey($this->selected)->get()->each(function (User $user) use ($change) {
            $change($user);
        }));

        $this->resetTable();
        $this->toast($message, 'success', $body);
    }
}
