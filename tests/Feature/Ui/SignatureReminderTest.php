<?php

beforeEach(fn () => $this->withoutVite());

it('reminds a user without a signature, with a link and a close button', function () {
    $this->actingAs(uiUser())->get(route('app.dashboard'))->assertOk()
        ->assertSee('data-signature-reminder', false)
        ->assertSee('href="'.route('app.profile').'" class="btn"', false)
        ->assertSee('Add signature')
        ->assertSee('data-signature-reminder-close', false);
});

it('stays quiet once a signature exists', function () {
    $this->actingAs(uiUser(attributes: ['signature' => 'signatures/a.png']))->get(route('app.dashboard'))
        ->assertDontSee('data-signature-reminder', false);
});

it('stays quiet on the profile page itself', function () {
    $this->actingAs(uiUser())->get(route('app.profile'))->assertDontSee('data-signature-reminder', false);
});

it('stays closed until the user signs out', function () {
    $this->actingAs(uiUser())->post(route('app.profile.signature-reminder.close'))->assertNoContent();
    $this->get(route('app.dashboard'))->assertDontSee('data-signature-reminder', false);

    $this->post(route('app.logout'));
    $this->actingAs(uiUser())->get(route('app.dashboard'))->assertSee('data-signature-reminder', false);
});
