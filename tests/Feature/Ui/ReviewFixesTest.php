<?php

use App\Livewire\Auth\Login;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

it('shows Access denied on the login page with database sessions', function () {
    config(['session.driver' => 'database']);
    Route::get('next/_forbidden', fn () => abort(403))->middleware('web');

    $response = $this->actingAs(uiUser())->get('next/_forbidden')->assertRedirect(route('logout.403', ['next' => 1]));
    $response = $this->get($response->headers->get('Location'))->assertRedirect(route('app.login'));
    $name = config('session.cookie');

    $this->withoutVite()->withCookie($name, $response->getCookie($name)->getValue())
        ->get(route('app.login'))->assertOk()->assertSee('Access denied.');
});

it('signs out a session holding an old password', function () {
    $this->actingAs(uiUser())->withSession(['password_hash_web' => 'stale'])
        ->get(route('app.profile'))->assertRedirect(route('app.login'));
    $this->assertGuest();
});

it('keeps the current session signed in after a password change', function () {
    $this->withoutVite()->actingAs($user = uiUser())->get(route('app.profile'))->assertOk();

    $this->put(route('app.profile.update'), [
        'name' => $user->name, 'email' => $user->email,
        'password' => 'NewPass123!', 'password_confirmation' => 'NewPass123!',
    ])->assertSessionHasNoErrors();

    $this->get(route('app.profile'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

it('throttles one address trying many accounts', function () {
    uiUser(attributes: ['username' => 'budi']);
    $component = Livewire::test(Login::class)->set('password', 'nope');

    foreach (range(1, 30) as $attempt) {
        $component->set('login', "user{$attempt}")->set('password', 'nope')->call('authenticate');
    }

    $component->set('login', 'budi')->set('password', 'password')->call('authenticate')
        ->assertSee('Too many login attempts');
    $this->assertGuest();
});

it('confirms a forced password change on the dashboard', function () {
    $this->withoutVite()->actingAs(uiUser(attributes: ['password_change_required' => true]))
        ->followingRedirects()
        ->post(route('app.password.first.update'), ['password' => 'NewPass123!', 'password_confirmation' => 'NewPass123!'])
        ->assertSee('Your password has been updated.');
});

it('refuses at sign-in a domain the panel would reject', function () {
    uiUser(attributes: ['username' => 'budi', 'email' => 'budi@Medquest.co.id']);

    Livewire::test(Login::class)->set('login', 'budi')->set('password', 'password')
        ->call('authenticate')->assertSee('Only Medquest email addresses');
    $this->assertGuest();
});
