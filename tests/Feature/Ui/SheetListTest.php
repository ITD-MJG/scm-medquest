<?php

use App\Livewire\TemperatureHumidities\Index;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\TemperatureDeviation;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-23 08:10', 'Asia/Jakarta')));

/** A sheet in its own room, identified in the list by its serial number. */
function listed(string $serial, array $attributes = [], ?Location $location = null): TemperatureHumidity
{
    $location ??= Location::factory()->create(['location_code' => 'BP1', 'location_name' => 'Bizpark 1']);
    $room = Room::factory()->create(['location_id' => $location->id, 'room_name' => 'Chamber-'.substr($serial, 3)]);

    return TemperatureHumidity::factory()->create([
        'location_id' => $location->id,
        'room_id' => $room->id,
        'serial_number_id' => SerialNumber::factory()->create(['room_id' => $room->id, 'serial_number' => $serial]),
        'room_temperature_id' => RoomTemperature::factory()->create([
            'room_id' => $room->id, 'temperature_start' => '2', 'temperature_end' => '8',
        ]),
        ...$attributes,
    ]);
}

function listAs(?string $role = 'Super Admin', array $attributes = [])
{
    return Livewire::actingAs(uiUser($role, $attributes))->test(Index::class);
}

it('renders the page with its title', function () {
    listed('SN-A', ['temp_0800' => 5]);

    $this->withoutVite()->actingAs(uiUser('Super Admin'))->get(route('app.temperature-humidities.index'))
        ->assertOk()->assertSee('All Temperature &amp; Humidity', false)->assertSee('SN-A');
});

it("shows only the user's location, newest date first", function () {
    $here = Location::factory()->create(['location_code' => 'BP1']);
    listed('SN-OLD', ['date' => '2026-12-01'], $here);
    listed('SN-NEW', ['date' => '2026-12-20'], $here);
    listed('SN-ELSEWHERE');

    listAs('Security', ['location_id' => $here->id])
        ->assertSeeInOrder(['SN-NEW', 'SN-OLD'])->assertDontSee('SN-ELSEWHERE');
});

it('searches date, period, room, serial number and signers', function () {
    listed('SN-A', ['date' => '2026-11-05', 'period' => '2026-11-01', 'reviewed_by' => 'ZED 05 NOV 2026']);
    listed('SN-B', ['date' => '2026-12-20', 'period' => '2026-12-01', 'acknowledged_by' => 'YAN 20 DEC 2026']);

    foreach (['2026-11-05', '2026-11-01', 'Chamber-A', 'SN-A', 'ZED'] as $term) {
        listAs()->set('search', $term)->assertSee('SN-A')->assertDontSee('SN-B');
    }

    listAs()->set('search', 'YAN')->assertSee('SN-B')->assertDontSee('SN-A');
});

it('filters by location then room, and by period month, once applied', function () {
    $here = Location::factory()->create(['location_code' => 'BP1']);
    $first = listed('SN-A', ['period' => '2026-11-01'], $here);
    listed('SN-B', ['period' => '2026-12-01'], $here);
    listed('SN-C', ['period' => '2026-12-01']);

    listAs()->set('pendingLocation', (string) $here->id)->assertSee('SN-C')
        ->call('applyFilters')->assertSee('SN-A')->assertDontSee('SN-C')
        ->set('pendingRoom', (string) $first->room_id)->call('applyFilters')->assertSee('SN-A')->assertDontSee('SN-B')
        ->set('pendingLocation', '')->assertSet('pendingRoom', '')->call('applyFilters')->assertSee('SN-C');

    listAs()->set('pendingPeriod', '2026-12')->call('applyFilters')->assertSee('SN-B')->assertDontSee('SN-A')
        ->set('pendingPeriod', 'nonsense')->call('applyFilters')->assertSee('SN-A');
});

it('keeps the filters in a dropdown with search outside it', function () {
    listed('SN-A');

    listAs()->assertSeeHtmlInOrder(['id="search"', 'id="sheet-filter-popover"', 'id="field-pendingLocation"',
        'id="field-pendingRoom"', 'id="periodFilter"', 'Apply Filter'])
        ->assertDontSee('Reset filters');
});

it('counts the applied filters and resets them', function () {
    $sheet = listed('SN-A', ['period' => '2026-12-01']);
    listed('SN-B');

    listAs()->assertDontSeeHtml('data-filter-count')
        ->set('pendingLocation', (string) $sheet->location_id)->assertSee('Reset filters')
        ->set('pendingPeriod', '2026-12')->call('applyFilters')
        ->assertSeeHtml('data-filter-count="2"')->assertDontSee('SN-B')
        ->call('resetFilters')->assertSet('pendingPeriod', '')->assertSet('locationFilter', '')
        ->assertDontSeeHtml('data-filter-count')->assertSee('SN-B');
});

it('marks an out-of-range or deviating reading and links the deviation', function () {
    listed('SN-A', ['temp_0800' => 5, 'time_0800' => '08:00:00', 'pic_0800' => 'QA']);
    listAs()->assertDontSeeHtml('data-alert');

    $sheet = listed('SN-B', ['temp_0800' => 12, 'time_0800' => '08:00:00', 'pic_0800' => 'QA']);
    listAs()->assertSeeHtml('data-alert')->assertDontSee('View Deviation');

    $deviation = TemperatureDeviation::factory()->create([
        'temperature_humidity_id' => $sheet->id, 'time' => '08:00:00', 'temperature_deviation' => 12,
    ]);
    listAs()->assertSee('View Deviation')
        ->assertSee(route('app.temperature-deviations.show', $deviation->id));
});

it('shows a reading of 0 as 0', function () {
    listed('SN-A', ['temp_0200' => 0, 'rh_0200' => 0]);

    listAs()->assertSee('Temp: 0.00 °C')->assertSee('Humidity: 0%');
});

it('chooses columns from the Column dropdown, Room and Serial Number off by default', function () {
    listed('SN-A');

    listAs()
        ->assertSeeHtmlInOrder(['id="sheet-filter-popover"', 'id="sheet-column-popover"'])
        ->assertSeeHtml('data-column="period"')
        ->assertDontSeeHtml('data-column="room"')->assertDontSeeHtml('data-column="serial"')
        ->set('visibleColumns', ['date', 'room', 'time_0800'])
        ->assertSeeHtml('data-column="room"')->assertSeeHtml('data-column="time_0800"')
        ->assertDontSeeHtml('data-column="period"')->assertDontSeeHtml('data-column="time_1100"')
        ->assertDontSeeHtml('data-column="serial"');
});

it('remembers the chosen columns for the session', function () {
    listed('SN-A');

    listAs()->set('visibleColumns', ['date']);

    Livewire::test(Index::class)->assertSet('visibleColumns', ['date']);
});

it('offers New only to Super Admin, Supply Chain Officer and Security', function () {
    foreach (['Super Admin', 'Supply Chain Officer', 'Security'] as $role) {
        listAs($role)->assertSee(route('app.temperature-humidities.create'));
    }

    listAs('QA Manager')->assertDontSee(route('app.temperature-humidities.create'));
});

it('shows the duplicate-data warning to Supply Chain Officer and Security only', function () {
    listAs('Security')->assertSee('Jangan membuat data baru');
    listAs('Supply Chain Officer')->assertSee('Jangan membuat data baru');
    listAs()->assertDontSee('Jangan membuat data baru');
});

it("limits row edit and delete to Super Admin or today's sheet", function () {
    $here = Location::factory()->create(['location_code' => 'BP1']);
    $today = listed('SN-NOW', ['date' => now()->toDateString()], $here);
    $old = listed('SN-OLD', ['date' => '2026-12-01'], $here);
    $officer = ['location_id' => $here->id];

    listAs('Supply Chain Officer', $officer)
        ->assertSee(route('app.temperature-humidities.edit', $today->id))
        ->assertDontSee(route('app.temperature-humidities.edit', $old->id))
        ->call('delete', $old->id)->assertForbidden();
    $this->assertModelExists($old);

    listAs('Supply Chain Officer', $officer)->call('delete', $today->id)
        ->assertDispatched('toast', message: 'Temperature Humidity deleted successfully');
    $this->assertModelMissing($today);
});

it("bulk deletes only sheets inside the user's scope", function () {
    $here = Location::factory()->create(['location_code' => 'BP1']);
    $mine = listed('SN-A', [], $here);
    $theirs = listed('SN-B');

    listAs('Security', ['location_id' => $here->id])
        ->set('selected', [(string) $mine->id, (string) $theirs->id])->call('deleteSelected')
        ->assertDispatched('toast', message: 'Selected Temperature Humidity deleted successfully');

    $this->assertModelMissing($mine);
    $this->assertModelExists($theirs);
});

it('links the sidebar All item to the new list', function () {
    $this->withoutVite()->actingAs(uiUser('Super Admin'))->get(route('app.dashboard'))
        ->assertSee(route('app.temperature-humidities.index'));
});
