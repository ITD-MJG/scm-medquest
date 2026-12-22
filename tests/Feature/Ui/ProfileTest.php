<?php

use Illuminate\Support\Facades\Hash;

function profileData(array $overrides = []): array
{
    return ['name' => 'New Name', 'email' => 'new.name@medquest.co.id', 'password' => '', 'password_confirmation' => '', ...$overrides];
}

it('shows the profile form', function () {
    $user = uiUser();

    $this->withoutVite()->actingAs($user)->get(route('app.profile'))->assertOk()
        ->assertSee('Edit Profile')->assertSee('Personal Information')->assertSee('Change Password')->assertSee($user->email);
});

it('updates name and email and keeps a blank password', function () {
    $user = uiUser();
    $hash = $user->password;

    $this->actingAs($user)->put(route('app.profile.update'), profileData())
        ->assertRedirect(route('app.profile'))->assertSessionHas('status', 'Profile updated successfully');

    expect($user->refresh()->name)->toBe('New Name')
        ->and($user->email)->toBe('new.name@medquest.co.id')
        ->and($user->password)->toBe($hash);
});

it('changes a confirmed password', function () {
    $user = uiUser();

    $this->actingAs($user)->withSession(['password_hash_web' => sessionHash($user)])
        ->put(route('app.profile.update'), profileData(['password' => 'NewPass123!', 'password_confirmation' => 'NewPass123!']))
        ->assertSessionHasNoErrors();

    expect(session('password_hash_web'))->toBe(sessionHash($user->refresh()));

    expect(Hash::check('NewPass123!', $user->refresh()->password))->toBeTrue();
});

it('rejects', function (array $data, string $field) {
    uiUser(attributes: ['email' => 'taken@medquest.co.id']);

    $this->actingAs(uiUser())->put(route('app.profile.update'), profileData($data))->assertSessionHasErrors($field);
})->with([
    'duplicate email' => [['email' => 'taken@medquest.co.id'], 'email'],
    'other domain' => [['email' => 'x@example.com'], 'email'],
    'unconfirmed password' => [['password' => 'NewPass123!'], 'password'],
    'missing name' => [['name' => ''], 'name'],
]);
