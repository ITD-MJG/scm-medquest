<?php

use App\Livewire\TemperatureHumidities\Form;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-23 08:10', 'Asia/Jakarta')));

/** A Bizpark location with one room, serial number and 2..8 standard. */
function site(string $code = 'BP1', string $room = 'Cold Storage'): array
{
    $location = Location::factory()->create(['location_code' => $code]);
    $room = Room::factory()->create(['location_id' => $location->id, 'room_name' => $room]);

    return [
        'location_id' => $location->id,
        'room_id' => $room->id,
        'serial_number_id' => SerialNumber::factory()->create(['room_id' => $room->id])->id,
        'room_temperature_id' => RoomTemperature::factory()->create([
            'room_id' => $room->id, 'temperature_start' => '2', 'temperature_end' => '8',
        ])->id,
    ];
}

function security(array $site, array $attributes = [])
{
    return uiUser('Security', ['location_id' => $site['location_id'], ...$attributes]);
}

function fillForm($component, array $values)
{
    foreach ($values as $key => $value) {
        $component->set($key, $value);
    }

    return $component;
}

function newForm(array $site, array $readings = [])
{
    $component = fillForm(Livewire::test(Form::class), $site);

    foreach ($readings as $key => $value) {
        $component->set("readings.{$key}", $value);
    }

    return $component;
}

it('renders the create and edit pages', function () {
    $site = site();
    $record = TemperatureHumidity::factory()->create($site);
    $this->withoutVite()->actingAs(security($site));

    $this->get(route('app.temperature-humidities.create'))->assertOk()
        ->assertSeeInOrder(['Date &amp; Period', 'Location &amp; Storage Temperature Standards', 'Room Temperature Standards', '02:00', '23:00'], false);
    $this->get(route('app.temperature-humidities.edit', $record))->assertOk();
});

it('lists rooms, serials and standards of the chosen location only', function () {
    $here = site('BP1', 'Cold Storage');
    site('BP2', 'Freezer Room');

    Livewire::actingAs(uiUser('Admin'))->test(Form::class)
        ->assertDontSee('Cold Storage')
        ->set('location_id', $here['location_id'])
        ->assertSee('Cold Storage')->assertDontSee('Freezer Room');
});

it('clears room, serial and standard when the location changes', function () {
    $here = site();
    $there = site('BP2', 'Other');
    $this->actingAs(uiUser('Admin'));

    newForm($here)->set('location_id', $there['location_id'])
        ->assertSet('room_id', null)->assertSet('serial_number_id', null)->assertSet('room_temperature_id', null);
});

it('defaults the date, period and location except for the four manager roles', function () {
    $site = site();

    Livewire::actingAs(security($site))->test(Form::class)
        ->assertSet('location_id', $site['location_id'])
        ->assertSet('date', '2026-12-23')->assertSet('period', '2026-12');
    Livewire::actingAs(uiUser('QA Manager', ['location_id' => $site['location_id']]))->test(Form::class)
        ->assertSet('location_id', null);
});

it('creates a sheet and signs the open slot', function () {
    $site = site();
    $this->actingAs(security($site, ['initial' => 'SEC']));

    newForm($site, ['time_0800' => '08:05', 'temp_0800' => '5', 'rh_0800' => '60'])
        ->call('save')->assertHasNoErrors()
        ->assertRedirect(route('app.temperature-humidities.index'));

    $sheet = TemperatureHumidity::sole();
    expect($sheet->pic_0800)->toBe('SEC 23 DEC 2026')
        ->and($sheet->period)->toStartWith('2026-12-01')
        ->and($sheet->temperatureId)->not->toBeEmpty();
});

it('refuses a reading for a closed slot', function () {
    $site = site();
    $this->actingAs(security($site));

    newForm($site, ['temp_1100' => '5'])->call('save')->assertHasErrors('readings.temp_1100');

    expect(TemperatureHumidity::count())->toBe(0);
});

it('keeps earlier readings when saving later', function () {
    $site = site();
    $this->actingAs(security($site, ['initial' => 'AAA']));
    newForm($site, ['time_0800' => '08:05', 'temp_0800' => '5'])->call('save');

    $this->travelTo(Carbon::parse('2026-12-23 11:05', 'Asia/Jakarta'));
    $this->actingAs(security($site, ['initial' => 'BBB']));
    Livewire::test(Form::class, ['sheet' => TemperatureHumidity::sole()])
        ->assertSet('readings.time_0800', '08:05')
        ->set('readings.time_1100', '11:00')->set('readings.temp_1100', '6')
        ->call('save')->assertHasNoErrors();

    $sheet = TemperatureHumidity::sole();
    expect((float) $sheet->temp_0800)->toBe(5.0)
        ->and($sheet->pic_0800)->toBe('AAA 23 DEC 2026')
        ->and($sheet->pic_1100)->toBe('BBB 23 DEC 2026');
});

it('does not undo readings saved by someone else while the form was open', function () {
    $site = site();
    $record = TemperatureHumidity::factory()->create($site);
    $component = Livewire::actingAs(security($site))->test(Form::class, ['sheet' => $record]);
    $record->update(['temp_0200' => 4]);

    $component->set('readings.temp_0800', '5')->call('save')->assertHasNoErrors();

    expect((float) $record->refresh()->temp_0200)->toBe(4.0);
});

it('accepts 0 and negative temperatures, rejects over 100', function () {
    $site = site();
    $this->actingAs(uiUser('Super Admin'));

    newForm($site, ['temp_0800' => '101', 'rh_0800' => '101'])->call('save')
        ->assertHasErrors(['readings.temp_0800', 'readings.rh_0800']);
    newForm($site, ['temp_0800' => '0', 'temp_1100' => '-20.5'])->call('save')->assertHasNoErrors();

    $sheet = TemperatureHumidity::sole();
    expect((float) $sheet->temp_0800)->toBe(0.0)->and((float) $sheet->temp_1100)->toBe(-20.5);
});

it('warns, without blocking, when the room already has a sheet today', function () {
    $site = site();
    TemperatureHumidity::factory()->create($site);
    $this->actingAs(security($site));

    fillForm(Livewire::test(Form::class), ['location_id' => $site['location_id'], 'room_id' => $site['room_id']])
        ->assertDispatched('toast', type: 'failed')
        ->set('serial_number_id', $site['serial_number_id'])->set('room_temperature_id', $site['room_temperature_id'])
        ->call('save')->assertHasNoErrors();

    expect(TemperatureHumidity::count())->toBe(2);
});

it('sends an out-of-range current reading to the deviation form', function () {
    $site = site();
    $this->actingAs(security($site));

    $component = newForm($site, ['time_0800' => '08:00', 'temp_0800' => '12'])->call('save');

    $component->assertRedirect(route('filament.dashboard.resources.temperature-deviations.create', [
        'temp_id' => TemperatureHumidity::sole()->id, ...$site, 'time' => '08:00', 'temperature_deviation' => 12,
    ]));
});

it('does not redirect Super Admin on create but does on edit', function () {
    $site = site();
    $this->actingAs(uiUser('Super Admin'));

    newForm($site, ['time_0800' => '08:00', 'temp_0800' => '12'])->call('save')
        ->assertRedirect(route('app.temperature-humidities.index'));

    $component = Livewire::test(Form::class, ['sheet' => TemperatureHumidity::sole()])->call('save');
    expect($component->effects['redirect'])->toContain('temperature-deviations/create');
});

it('rejects a room, serial or standard from elsewhere', function () {
    $here = site();
    $there = site('BP2', 'Other');
    $this->actingAs(security($here));

    newForm($here)->set('room_id', $there['room_id'])
        ->set('serial_number_id', $there['serial_number_id'])->set('room_temperature_id', $here['room_temperature_id'])
        ->call('save')->assertHasErrors(['room_id', 'room_temperature_id']);
    newForm($here)->set('location_id', $there['location_id'])->call('save')->assertHasErrors('location_id');

    expect(TemperatureHumidity::count())->toBe(0);
});

it("returns 404 when editing another location's sheet", function () {
    $here = site();
    $elsewhere = TemperatureHumidity::factory()->create(site('BP2', 'Other'));

    $this->actingAs(security($here))->get(route('app.temperature-humidities.edit', $elsewhere))->assertNotFound();
});

it('signs from the edit page by role, ready or not', function () {
    $site = site();
    $record = TemperatureHumidity::factory()->create($site);

    Livewire::actingAs(uiUser('Supply Chain Manager', ['initial' => 'SCM']))->test(Form::class, ['sheet' => $record])
        ->assertSee('Mark as Reviewed')->assertDontSee('Mark as Acknowledged')
        ->call('review')->assertDispatched('toast')->assertDontSee('Mark as Reviewed');
    Livewire::actingAs(security($site))->test(Form::class, ['sheet' => $record])->call('acknowledge')->assertForbidden();

    expect($record->refresh()->reviewed_by)->toBe('SCM 23 DEC 2026');
});

it('can be saved again after a slot closed while the user was typing', function () {
    $site = site();
    $this->actingAs(security($site));
    $component = newForm($site, ['temp_0800' => '5']);

    $this->travelTo(Carbon::parse('2026-12-23 08:31', 'Asia/Jakarta'));
    $component->call('save')->assertHasErrors('readings.temp_0800')->assertSet('readings.temp_0800', null)
        ->call('save')->assertHasNoErrors();

    expect(TemperatureHumidity::sole()->temp_0800)->toBeNull();
});
