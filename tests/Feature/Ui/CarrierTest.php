<?php

use App\Livewire\Carriers\Form;
use App\Livewire\Carriers\Index;
use App\Models\Carrier;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

it('keeps other roles out', function () {
    $this->actingAs(uiUser('QA Manager'))->get(route('app.carriers.index'))
        ->assertRedirect(route('logout.403', ['next' => 1]));
});

it('lists, searches, creates and edits carriers', function () {
    Carrier::factory()->create(['name' => 'Alpha Cargo']);
    Carrier::factory()->create(['name' => 'Beta Freight']);

    Livewire::test(Index::class)->set('search', 'Beta')->assertSee('Beta Freight')->assertDontSee('Alpha Cargo');

    Livewire::test(Form::class)->call('save')->assertHasErrors(['data.name' => 'required']);
    Livewire::test(Form::class)->set('data.name', 'Gamma')->call('save')->assertRedirect(route('app.carriers.index'));

    $carrier = Carrier::firstWhere('name', 'Gamma');
    expect($carrier->is_active)->toBeTrue()->and($carrier->carrierId)->not->toBeEmpty();

    Livewire::test(Form::class, ['record' => (string) $carrier->id])
        ->assertSet('data.name', 'Gamma')->set('data.is_active', false)->call('save');
    expect($carrier->fresh()->is_active)->toBeFalse();
});

it('deletes one row or the selected rows', function () {
    [$a, $b, $c] = Carrier::factory()->count(3)->create();

    Livewire::test(Index::class)->call('delete', $a->id)->set('selected', [(string) $b->id])->call('deleteSelected');

    expect(Carrier::pluck('id')->all())->toBe([$c->id]);
});

it('renders the pages and links them from the sidebar', function () {
    $carrier = Carrier::factory()->create();
    $this->withoutVite();

    $this->get(route('app.carriers.index'))->assertOk()->assertSee('href="'.route('app.carriers.index').'"', false);
    $this->get(route('app.carriers.create'))->assertOk()->assertSee('Active');
    $this->get(route('app.carriers.edit', $carrier))->assertOk()->assertSee($carrier->name);
});
