<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

it('logs out a deactivated user', function () {
    $this->actingAs(uiUser(attributes: ['is_active' => false]))
        ->get(route('app.dashboard'))
        ->assertRedirect(route('app.login'))->assertSessionHas('error');
    $this->assertGuest();
});

it('forces a password change', function () {
    $this->actingAs(uiUser(attributes: ['password_change_required' => true]))
        ->get(route('app.dashboard'))->assertRedirect(route('app.password.first'));
});

it('shows the forced change form', function () {
    $user = uiUser(attributes: ['password_change_required' => true]);

    $this->withoutVite()->actingAs($user)->get(route('app.password.first'))
        ->assertOk()->assertSee('Change Password Required')->assertSee($user->email);
});

it('clears the flag after a valid change', function () {
    $user = uiUser(attributes: ['password_change_required' => true]);

    $this->actingAs($user)->withSession(['password_hash_web' => 'stale'])
        ->post(route('app.password.first.update'), ['password' => 'NewPass123!', 'password_confirmation' => 'NewPass123!'])
        ->assertRedirect(route('app.dashboard'))->assertSessionMissing('password_hash_web');

    $user->refresh();
    expect($user->password_change_required)->toBeFalse()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and(Hash::check('NewPass123!', $user->password))->toBeTrue();
});

it('rejects a short or unconfirmed password', function (string $password, string $confirmation) {
    $user = uiUser(attributes: ['password_change_required' => true]);

    $this->actingAs($user)
        ->post(route('app.password.first.update'), ['password' => $password, 'password_confirmation' => $confirmation])
        ->assertSessionHasErrors('password');

    expect($user->refresh()->password_change_required)->toBeTrue();
})->with([['short', 'short'], ['NewPass123!', 'different']]);

it('logs out', function () {
    $this->actingAs(uiUser())->post(route('app.logout'))->assertRedirect(route('app.login'));
    $this->assertGuest();
});

it('turns a 403 into logout and the matching login page', function (string $path, string $login) {
    Route::get($path, fn () => abort(403))->middleware('web');

    $this->actingAs(uiUser())->get($path)->assertRedirect(route($login));

    expect(session('error'))->toStartWith('Access denied.');
    $this->assertGuest();
})->with([
    ['next/_forbidden', 'app.login'],
    ['_forbidden', 'filament.dashboard.auth.login'],
]);

it('keeps Filament guests on the Filament login', function () {
    $this->get('/dashboard')->assertRedirect(route('filament.dashboard.auth.login'));
});
