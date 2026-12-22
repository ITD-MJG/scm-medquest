<?php

use App\Livewire\Auth\Login;
use Livewire\Livewire;

it('signs in by email, username and initial', function (string $field) {
    $user = uiUser(attributes: ['username' => 'budi', 'initial' => 'BD']);

    Livewire::test(Login::class)->set('login', $user->{$field})->set('password', 'password')
        ->call('authenticate')->assertRedirect(route('app.dashboard'));

    $this->assertAuthenticatedAs($user);
})->with(['email', 'username', 'initial']);

it('rejects', function (array $attributes, string $password, string $message) {
    uiUser(attributes: ['username' => 'budi', ...$attributes]);

    Livewire::test(Login::class)->set('login', 'budi')->set('password', $password)
        ->call('authenticate')->assertSee($message);

    $this->assertGuest();
})->with([
    'wrong password' => [[], 'nope', 'These credentials do not match our records.'],
    'inactive' => [['is_active' => false], 'password', 'Your account is deactivated. Please contact administrator.'],
    'other domain' => [['email' => 'budi@example.com'], 'password', 'Only Medquest email addresses (@medquest.co.id) are allowed to sign in.'],
]);

it('throttles after 5 failed attempts', function () {
    uiUser(attributes: ['username' => 'budi']);
    $component = Livewire::test(Login::class)->set('login', 'budi');

    foreach (range(1, 5) as $attempt) {
        $component->set('password', 'nope')->call('authenticate');
    }

    $component->set('password', 'password')->call('authenticate')->assertSee('Too many login attempts');
    $this->assertGuest();
});

it('sends a forced-change user to the password page', function () {
    uiUser(attributes: ['username' => 'budi', 'password_change_required' => true]);

    Livewire::test(Login::class)->set('login', 'budi')->set('password', 'password')
        ->call('authenticate')->assertRedirect(url('/next/first-time-password-change'));
});

it('renders the sign-in page', function () {
    $this->get('/next/login')->assertOk()->assertSee('Temperature Monitoring')->assertSee('Email / Username / Initial');
});
