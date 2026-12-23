<?php

use App\Livewire\Rooms\Temperatures;
use App\Models\Room;
use App\Models\RoomTemperature;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

it('adds and edits a standard', function () {
    $room = Room::factory()->create();

    $panel = Livewire::test(Temperatures::class, ['room' => $room])
        ->call('create')->call('save')->assertHasErrors(['temperature_start' => 'required', 'temperature_end' => 'required'])
        ->set('temperature_start', 2)->set('temperature_end', 8)->call('save')->assertHasNoErrors()
        ->assertSee('2°C')->assertSee('8°C');

    $standard = RoomTemperature::sole();
    expect($standard->room_id)->toBe($room->id)->and($standard->roomTemperatureId)->not->toBeEmpty();

    $panel->call('edit', $standard->id)->assertSet('temperature_end', $standard->temperature_end)
        ->set('temperature_end', 9)->call('save');

    expect((float) $standard->fresh()->temperature_end)->toBe(9.0)->and(RoomTemperature::count())->toBe(1);
});

it('deletes one standard or the selected ones, warning about linked records', function () {
    $room = Room::factory()->create();
    [$one, $two] = RoomTemperature::factory()->count(2)->create(['room_id' => $room->id]);

    Livewire::test(Temperatures::class, ['room' => $room])
        ->assertSee('Temperature sheets and deviations that use it are deleted too.')
        ->call('delete', $one->id)->set('selected', [(string) $two->id])->call('deleteSelected');

    expect(RoomTemperature::count())->toBe(0);
});

it('refuses another room\'s standard', function () {
    $room = Room::factory()->create();
    $foreign = RoomTemperature::factory()->create(['room_id' => Room::factory()->create()->id]);
    $panel = fn () => Livewire::test(Temperatures::class, ['room' => $room]);

    $panel()->call('edit', $foreign->id)->assertStatus(404);
    $panel()->call('delete', $foreign->id)->assertStatus(404);
    $panel()->set('selected', [(string) $foreign->id])->call('deleteSelected');

    expect($foreign->fresh())->not->toBeNull();
});

it('keeps other roles out', function () {
    $this->actingAs(uiUser('QA Manager'));

    Livewire::test(Temperatures::class, ['room' => Room::factory()->create()])->assertStatus(403);
});

it('sits on the room view and edit pages', function () {
    $room = Room::factory()->create();
    $this->withoutVite();

    $this->get(route('app.rooms.show', $room))->assertSeeLivewire(Temperatures::class);
    $this->get(route('app.rooms.edit', $room))->assertSeeLivewire(Temperatures::class);
    $this->get(route('app.rooms.create'))->assertDontSeeLivewire(Temperatures::class);
});
