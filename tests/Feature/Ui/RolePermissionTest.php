<?php

use App\Livewire\Permissions\Form as PermissionForm;
use App\Livewire\Permissions\Index as PermissionIndex;
use App\Livewire\Roles\Form as RoleForm;
use App\Livewire\Roles\Index as RoleIndex;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(fn () => $this->actingAs(uiUser('Super Admin')));

it('is for Super Admin only', function (string $component) {
    $this->actingAs(uiUser('Admin'));

    Livewire::test($component)->assertForbidden();
})->with([RoleIndex::class, RoleForm::class, PermissionIndex::class, PermissionForm::class]);

it('creates, renames, searches and deletes roles', function () {
    Livewire::test(RoleForm::class)->call('save')->assertHasErrors(['data.name' => 'required'])
        ->set('data.name', 'Auditor')->call('save')->assertRedirect(route('app.roles.index'));
    $role = Role::findByName('Auditor');

    Livewire::test(RoleForm::class)->set('data.name', 'Auditor')->call('save')->assertHasErrors(['data.name' => 'unique']);
    Livewire::test(RoleForm::class, ['record' => (string) $role->id])->assertSet('data.name', 'Auditor')
        ->set('data.name', 'Inspector')->call('save')->assertHasNoErrors();
    expect($role->fresh()->name)->toBe('Inspector');

    Livewire::test(RoleIndex::class)->set('search', 'inspec')->assertSee('Inspector')->call('delete', $role->id);
    expect(Role::find($role->id))->toBeNull();
});

it('keeps the Super Admin role from being renamed or deleted', function () {
    $super = Role::findByName('Super Admin');

    Livewire::test(RoleForm::class, ['record' => (string) $super->id])
        ->set('data.name', 'Boss')->call('save')->assertHasErrors(['data.name']);
    Livewire::test(RoleIndex::class)->call('delete', $super->id)
        ->set('selected', [(string) $super->id])->call('deleteSelected');

    expect($super->fresh()->name)->toBe('Super Admin');
});

it('creates, edits and deletes permissions without a bulk delete', function () {
    Livewire::test(PermissionForm::class)->set('data.name', 'export reports')->call('save')
        ->assertRedirect(route('app.permissions.index'));
    $permission = Permission::findByName('export reports');

    Livewire::test(PermissionForm::class)->set('data.name', 'export reports')->call('save')
        ->assertHasErrors(['data.name' => 'unique']);
    Livewire::test(PermissionForm::class, ['record' => (string) $permission->id])->call('save')->assertHasNoErrors();

    Livewire::test(PermissionIndex::class)->assertSee('export reports')
        ->set('selected', [(string) $permission->id])->call('deleteSelected')->assertStatus(404);
    Livewire::test(PermissionIndex::class)->call('delete', $permission->id);

    expect(Permission::count())->toBe(0);
});
