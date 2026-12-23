<?php

use App\Livewire\Principals\Form;
use App\Livewire\Principals\Index;
use App\Models\Principal;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

it('refuses a duplicate code', function () {
    $principal = Principal::factory()->create(['code' => 'ABC']);

    Livewire::test(Form::class)->set('data.code', 'ABC')->set('data.name', 'Copy')->call('save')
        ->assertHasErrors(['data.code' => 'unique']);
    Livewire::test(Form::class, ['record' => (string) $principal->id])->set('data.name', 'Renamed')->call('save')
        ->assertHasNoErrors();

    expect($principal->fresh()->name)->toBe('Renamed');
});

it('says so when SAP import is disabled', function () {
    config(['sap.enabled' => false]);

    Livewire::test(Index::class)->assertSee('Pull from SAP')
        ->call('pullFromSap')->assertDispatched('toast', message: 'Nothing imported');
});
