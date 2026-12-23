<?php

use App\Livewire\SerialNumbers\Form;
use App\Livewire\SerialNumbers\Index;
use App\Models\Room;
use App\Models\SerialNumber;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

it('creates and refuses a duplicate', function () {
    $room = Room::factory()->create();
    $new = fn () => Livewire::test(Form::class)->set('data.room_id', $room->id)->set('data.serial_number', 'SN-1')->call('save');

    $new()->assertHasNoErrors();
    expect(SerialNumber::firstWhere('serial_number', 'SN-1')->serialNumberId)->not->toBeEmpty();

    $new()->assertHasErrors(['data.serial_number' => 'unique']);
});

it('sorts and searches by room name', function () {
    foreach (['Zulu' => 'SN-Z', 'Alfa' => 'SN-A'] as $room => $serial) {
        SerialNumber::factory()->create(['serial_number' => $serial, 'room_id' => Room::factory()->create(['room_name' => $room])->id]);
    }

    Livewire::test(Index::class)->call('sortBy', 'room')->assertSeeInOrder(['SN-A', 'SN-Z'])
        ->set('search', 'Zulu')->assertSee('SN-Z')->assertDontSee('SN-A');
});

it('warns about linked records', function () {
    SerialNumber::factory()->create();

    Livewire::test(Index::class)->assertSee('Temperature sheets and deviations that use it are deleted too.');
});
