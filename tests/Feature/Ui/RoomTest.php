<?php

use App\Livewire\Rooms\Form;
use App\Livewire\Rooms\Index;
use App\Models\Location;
use App\Models\Room;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

it('creates, views and edits a room', function () {
    $location = Location::factory()->create(['location_name' => 'Bizpark 5']);

    Livewire::test(Form::class)->call('save')->assertHasErrors(['data.location_id' => 'required', 'data.room_name' => 'required'])
        ->set('data.location_id', $location->id)->set('data.room_name', 'Ambient 1')->call('save')
        ->assertHasNoErrors()->assertRedirect(route('app.rooms.index'));

    $room = Room::firstWhere('room_name', 'Ambient 1');
    expect($room->roomId)->not->toBeEmpty();

    $this->withoutVite();
    $this->get(route('app.rooms.show', $room))->assertOk()->assertSee('Ambient 1')->assertSee('Bizpark 5')
        ->assertSee(route('app.rooms.edit', $room));
    $this->get(route('app.rooms.edit', $room))->assertOk();

    Livewire::test(Form::class, ['record' => (string) $room->getRouteKey()])
        ->assertSet('data.room_name', 'Ambient 1')->set('data.room_name', 'Ambient 2')->call('save');

    expect($room->fresh()->room_name)->toBe('Ambient 2');
});

it('searches by location name', function () {
    foreach (['Gudang Utara' => 'Room N', 'Gudang Selatan' => 'Room S'] as $location => $name) {
        Room::factory()->create(['room_name' => $name, 'location_id' => Location::factory()->create(['location_name' => $location])->id]);
    }

    Livewire::test(Index::class)->set('search', 'Utara')->assertSee('Room N')->assertDontSee('Room S');
});

it('deletes selected rooms', function () {
    $room = Room::factory()->create();

    Livewire::test(Index::class)->set('selected', [(string) $room->id])
        ->assertSee('Its serial numbers, temperature standards, sheets and deviations are deleted too.')
        ->call('deleteSelected');

    expect(Room::find($room->id))->toBeNull();
});
