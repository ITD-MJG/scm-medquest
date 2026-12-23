<?php

use App\Livewire\Users\Form;
use App\Livewire\Users\Index;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    User::factory()->create(['id' => 1, 'name' => 'Hidden System', 'username' => 'system']);
    $this->actingAs($this->actor = uiUser('Admin', ['name' => 'Acting Admin']));
});

function newUser(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function userForm(string $name, string $email): Testable
{
    return Livewire::test(Form::class)->set('data.name', $name)->set('data.initial', 'JD')
        ->set('data.email', $email)->call('save');
}

it('is closed to other roles', function (string $component) {
    $this->actingAs(uiUser('QA Staff'));

    Livewire::test($component)->assertForbidden();
})->with(['list' => Index::class, 'form' => Form::class]);

it('creates a user with the default password, username and role', function () {
    $role = Role::findOrCreate('QA Staff');

    Livewire::test(Form::class)->call('save')
        ->assertHasErrors(['data.name' => 'required', 'data.initial' => 'required', 'data.email' => 'required'])
        ->set('data.name', 'Jane Doe Smith')->set('data.initial', 'JDS')->set('data.email', 'jane@medquest.co.id')
        ->set('data.role', (string) $role->id)->call('save')->assertRedirect(route('app.users.index'));

    $user = User::where('email', 'jane@medquest.co.id')->sole();
    expect($user->username)->toBe('jane.doe')
        ->and($user->userId)->not->toBeEmpty()
        ->and(Hash::check('Scm2025!', $user->password))->toBeTrue()
        ->and($user->password_change_required)->toBeTrue()
        ->and($user->location_id)->toBeNull()
        ->and($user->getRoleNames()->all())->toBe(['QA Staff']);
});

it('numbers usernames that would collide', function () {
    userForm('Jane Doe One', 'a@medquest.co.id')->assertHasNoErrors();
    userForm('Jane Doe Two', 'b@medquest.co.id')->assertHasNoErrors();

    expect(User::where('email', 'b@medquest.co.id')->value('username'))->toBe('jane.do2');
});

it('edits a user without touching the password, username or extra roles', function () {
    $user = uiUser('QA Staff', ['name' => 'Old Name', 'username' => 'kept', 'initial' => 'ON']);
    $user->assignRole(Role::findOrCreate('QA Manager'));
    $hash = $user->password;

    Livewire::test(Form::class, ['record' => (string) $user->id])->assertSet('data.name', 'Old Name')
        ->set('data.name', 'New Name')->call('save')->assertHasNoErrors();

    $user->refresh();
    expect($user->name)->toBe('New Name')->and($user->username)->toBe('kept')
        ->and($user->password)->toBe($hash)->and($user->roles)->toHaveCount(2);

    $role = Role::findOrCreate('Supply Chain Staff');
    Livewire::test(Form::class, ['record' => (string) $user->id])->set('data.role', (string) $role->id)->call('save');
    expect($user->fresh()->getRoleNames()->all())->toBe(['Supply Chain Staff']);
});

it('never opens or changes the system user', function () {
    Livewire::test(Form::class, ['record' => '1'])->assertNotFound();
    Livewire::test(Index::class)->assertDontSee('Hidden System');

    foreach (['delete', 'resetPassword', 'generateUsername', 'forcePasswordChange', 'toggleActive'] as $action) {
        Livewire::test(Index::class)->call($action, 1)->assertNotFound();
    }

    foreach (['deleteSelected', 'activateSelected', 'deactivateSelected', 'forcePasswordChangeSelected', 'generateUsernameSelected'] as $action) {
        Livewire::test(Index::class)->set('selected', ['1'])->call($action);
    }

    Livewire::test(Index::class)->set('selected', ['1'])->call('assignLocationSelected', 1);

    expect(User::find(1))->username->toBe('system')->is_active->toBeTrue()->location_id->toBeNull();
});

it('resets passwords, forces a change and toggles active', function () {
    $user = newUser();
    $list = Livewire::test(Index::class);

    $list->call('resetPassword', $user->id);
    expect(Hash::check('Scm2025!', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->password_change_required)->toBeTrue();

    $user->update(['password_change_required' => false]);
    $list->call('forcePasswordChange', $user->id);
    expect($user->fresh()->password_change_required)->toBeTrue();

    $list->call('toggleActive', $user->id);
    expect($user->fresh()->is_active)->toBeFalse();
    $list->call('toggleActive', $user->id);
    expect($user->fresh()->is_active)->toBeTrue();
});

it('lets only a Super Admin replace an existing username', function () {
    $user = newUser(['name' => 'Jane Doe', 'username' => 'custom']);

    Livewire::test(Index::class)->call('generateUsername', $user->id)->assertForbidden();
    expect($user->fresh()->username)->toBe('custom');

    $this->actingAs(uiUser('Super Admin'));
    Livewire::test(Index::class)->call('generateUsername', $user->id);
    expect($user->fresh()->username)->toBe('jane.doe');
});

it('does not let anyone delete or deactivate themselves', function () {
    $id = $this->actor->id;

    Livewire::test(Index::class)->call('delete', $id)->call('toggleActive', $id)
        ->set('selected', [(string) $id])->call('deactivateSelected')
        ->set('selected', [(string) $id])->call('deleteSelected');

    expect($this->actor->fresh())->not->toBeNull()->is_active->toBeTrue();
});

it('runs the bulk actions on the selected users', function () {
    Location::factory()->create(['id' => 1]);
    $second = Location::factory()->create(['id' => 2]);
    $user = newUser(['name' => 'Bulk Person', 'username' => 'old', 'password_change_required' => false]);
    $pick = fn () => Livewire::test(Index::class)->set('selected', [(string) $user->id]);

    $pick()->call('deactivateSelected')->assertSet('selected', []);
    expect($user->fresh()->is_active)->toBeFalse();
    $pick()->call('activateSelected');
    expect($user->fresh()->is_active)->toBeTrue();
    $pick()->call('forcePasswordChangeSelected');
    expect($user->fresh()->password_change_required)->toBeTrue();
    $pick()->call('generateUsernameSelected');
    expect($user->fresh()->username)->toBe('bulk.per');
    $pick()->call('assignLocationSelected', $second->id);
    expect($user->fresh()->location_id)->toBe($second->id);
    $pick()->call('assignLocationSelected', 99)->assertNotFound();
    $pick()->call('deleteSelected');
    expect(User::find($user->id))->toBeNull();
});

it('filters by role, status and first password change', function () {
    $staff = uiUser('QA Staff', ['name' => 'Zed Staff', 'is_active' => false, 'password_change_required' => true]);
    newUser(['name' => 'Yan Plain']);
    $role = Role::findByName('QA Staff');

    Livewire::test(Index::class)->set('pendingRole', (string) $role->id)->assertSee('Yan Plain')
        ->call('applyFilters')->assertSee('Zed Staff')->assertDontSee('Yan Plain')
        ->call('resetFilters')->set('pendingStatus', '1')->call('applyFilters')->assertSee('Yan Plain')->assertDontSee('Zed Staff')
        ->call('resetFilters')->set('pendingPasswordChange', '1')->call('applyFilters')->assertSee('Zed Staff')->assertDontSee('Yan Plain');
});

it('renders the pages and links them from the sidebar', function () {
    $this->withoutVite()->get(route('app.users.index'))->assertOk()->assertSee('href="'.route('app.users.index').'"', false)
        ->assertSee('New user')->assertSee('First Pass Change?');
    $this->get(route('app.users.create'))->assertOk()->assertSee('Require Password Change');
    $this->get(route('app.users.edit', newUser()))->assertOk()->assertDontSee('Require Password Change');
});

it('says so when bulk deactivate skips your own account', function () {
    $me = (string) $this->actor->id;

    Livewire::test(Index::class)->set('selected', [$me])->call('deactivateSelected')
        ->assertDispatched('toast', message: 'Not deactivated', type: 'warning');
    Livewire::test(Index::class)->set('selected', [$me, (string) newUser()->id])->call('deactivateSelected')
        ->assertDispatched('toast', message: 'Users deactivated', body: 'Your own account was not deactivated.');
});

it('rejects a malformed value instead of failing', function (string $key, mixed $value) {
    Livewire::test(Form::class)->set($key, $value)->assertStatus(422);
})->with([
    'role list' => ['data.role', ['2', '3']],
    'location list' => ['data.location_id', ['1']],
    'nested name' => ['data.name.0', 'x'],
]);
