<?php

use App\Livewire\RoomTemperatures\Form;
use App\Livewire\RoomTemperatures\Index;
use App\Models\Room;
use App\Models\RoomTemperature;
use Livewire\Livewire;

function standard(string $room, string $start, string $end): RoomTemperature
{
    return RoomTemperature::factory()->create([
        'room_id' => Room::factory()->create(['room_name' => $room])->id,
        'temperature_start' => $start,
        'temperature_end' => $end,
    ]);
}

it('logs out anyone but Super Admin and Admin', function () {
    $this->actingAs(uiUser('QA Manager'))->get(route('app.room-temperatures.index'))
        ->assertRedirect(route('logout.403', ['next' => 1]));
});

it('renders the list and form pages for an admin', function () {
    $record = standard('Alpha', '2', '8');
    $this->withoutVite()->actingAs(uiUser('Admin'));

    $this->get(route('app.room-temperatures.index'))->assertOk()->assertSee('Room Temperatures');
    $this->get(route('app.room-temperatures.create'))->assertOk()->assertSee('Temperature Start (°C)');
    $this->get(route('app.room-temperatures.edit', $record))->assertOk()->assertSee('Temperature End (°C)');
});

it('lists, searches and sorts by room and range', function () {
    standard('Alpha', '2', '8');
    standard('Beta', '-25', '-15');

    Livewire::actingAs(uiUser('Admin'))->test(Index::class)
        ->assertSee('2°C to 8°C')
        ->call('sortBy', 'room')->assertSeeInOrder(['Alpha', 'Beta'])
        ->call('sortBy', 'room')->assertSeeInOrder(['Beta', 'Alpha'])
        ->set('search', 'Beta')->assertSee('Beta')->assertDontSee('Alpha')
        ->set('search', '-25')->assertSee('Beta')->assertDontSee('Alpha');
});

it('creates a standard with its own id', function () {
    $room = Room::factory()->create();

    Livewire::actingAs(uiUser('Admin'))->test(Form::class)
        ->set('room_id', $room->id)->set('temperature_start', '2')->set('temperature_end', '8')
        ->call('save')->assertRedirect(route('app.room-temperatures.index'));

    expect(RoomTemperature::sole()->roomTemperatureId)->not->toBeEmpty();
});

it('requires a room and numeric limits', function () {
    Livewire::actingAs(uiUser('Admin'))->test(Form::class)
        ->set('temperature_start', 'abc')->call('save')
        ->assertHasErrors(['room_id', 'temperature_start', 'temperature_end']);
});

it('updates and deletes from the edit page', function () {
    $record = standard('Alpha', '2', '8');

    Livewire::actingAs(uiUser('Admin'))->test(Form::class, ['roomTemperature' => $record])
        ->assertSet('temperature_end', '8')
        ->set('temperature_end', '10')->call('save');
    expect($record->refresh()->temperature_end)->toBe('10');

    Livewire::actingAs(uiUser('Admin'))->test(Form::class, ['roomTemperature' => $record])
        ->call('delete')->assertRedirect(route('app.room-temperatures.index'));
    expect(RoomTemperature::count())->toBe(0);
});

it('bulk deletes the selected standards', function () {
    $first = standard('Alpha', '2', '8');
    standard('Beta', '-25', '-15');

    Livewire::actingAs(uiUser('Admin'))->test(Index::class)
        ->set('selected', [(string) $first->id])->call('deleteSelected')
        ->assertDispatched('toast')->assertSet('selected', []);

    expect(RoomTemperature::count())->toBe(1);
});

it('refuses actions once the role is gone', function () {
    $record = standard('Alpha', '2', '8');
    $component = Livewire::actingAs($user = uiUser('Admin'))->test(Index::class)->set('selected', [(string) $record->id]);
    $user->syncRoles([]);

    $component->call('deleteSelected')->assertForbidden();
    expect(RoomTemperature::count())->toBe(1);
});
