<?php

use App\Livewire\Locations\Form;
use App\Livewire\Locations\Index;
use App\Models\Location;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

it('creates a location with a code of up to 3 characters', function () {
    $form = Livewire::test(Form::class)->set('data.location_name', 'Bizpark 9')->set('data.location_code', 'ABCD')
        ->call('save')->assertHasErrors(['data.location_code' => 'max']);

    $form->set('data.location_code', 'BP9')->call('save')->assertHasNoErrors()->assertRedirect(route('app.locations.index'));

    expect(Location::firstWhere('location_code', 'BP9')->locationId)->not->toBeEmpty();
});

it('views and edits by locationId', function () {
    $location = Location::factory()->create(['location_name' => 'Bizpark 7']);
    $this->withoutVite();

    $this->get(route('app.locations.show', $location->locationId))->assertOk()->assertSee('Bizpark 7')
        ->assertSee(route('app.locations.edit', $location->locationId));
    $this->get(route('app.locations.edit', $location->locationId))->assertOk();
    $this->get(route('app.locations.index'))->assertOk()->assertSee(route('app.locations.show', $location->locationId));
});

it('has no row delete but deletes selected', function () {
    $location = Location::factory()->create();

    Livewire::test(Index::class)->call('delete', $location->id)->assertStatus(404);

    Livewire::test(Index::class)->set('selected', [(string) $location->id])
        ->assertSee('Its rooms, temperature sheets, deviations, receipts and stock batches are deleted too, and its users lose their location.')
        ->call('deleteSelected');

    expect(Location::find($location->id))->toBeNull();
});
