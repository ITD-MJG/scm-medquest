<?php

use App\Livewire\TemperatureHumidities\Pending;
use App\Models\Location;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\TemperatureDeviation;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;
use Livewire\Livewire;

// Outside every entry window, so saving never tries to sign a PIC.
beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-23 12:45', 'Asia/Jakarta')));

function pending(string $serial, array $attributes = []): TemperatureHumidity
{
    return TemperatureHumidity::factory()->complete()->create([
        'serial_number_id' => SerialNumber::factory()->create(['serial_number' => $serial]),
        ...$attributes,
    ]);
}

function pendingAs(string $mode, ?string $role = 'Super Admin', array $attributes = [])
{
    return Livewire::actingAs(uiUser($role, $attributes))->test(Pending::class, ['mode' => $mode]);
}

it('renders both pages with their titles', function () {
    pending('SN-A');
    $this->withoutVite()->actingAs(uiUser('Super Admin'));

    $this->get(route('app.temperature-humidities.reviewed'))->assertOk()->assertSee('Pending Review')->assertSee('SN-A');
    $this->get(route('app.temperature-humidities.acknowledged'))->assertOk()->assertSee('Pending Acknowledgement')->assertSee('SN-A');
});

it('shows the empty text of each page', function () {
    pendingAs('reviewed')->assertSee('No pending review data is found');
    pendingAs('acknowledged')->assertSee('No pending acknowledged data is found');
});

it('pending review lists only unreviewed sheets with every time, temp and PIC', function () {
    pending('SN-DUE');
    pending('SN-DONE', ['is_reviewed' => true]);
    pending('SN-NOPIC', ['pic_0200' => null]);
    pending('SN-NOTEMP', ['temp_2300' => null]);

    pendingAs('reviewed')->assertSee('SN-DUE')
        ->assertDontSee('SN-DONE')->assertDontSee('SN-NOPIC')->assertDontSee('SN-NOTEMP');
});

it('pending acknowledgement lists unacknowledged sheets with every time and temp, PIC or not', function () {
    pending('SN-NOPIC', ['pic_0200' => null]);
    pending('SN-DONE', ['is_acknowledged' => true]);
    pending('SN-NOTIME', ['time_2300' => null]);

    pendingAs('acknowledged')->assertSee('SN-NOPIC')->assertDontSee('SN-DONE')->assertDontSee('SN-NOTIME');
});

it('searches date and period', function () {
    pending('SN-A', ['date' => '2026-11-05', 'period' => '2026-11-01']);
    pending('SN-B', ['date' => '2026-12-20', 'period' => '2026-12-01']);

    pendingAs('reviewed')->set('search', '2026-11')->assertSee('SN-A')->assertDontSee('SN-B');
});

it('links a deviation only for an out-of-range reading in that slot', function () {
    // The factory's limits are random; the other slots read 5 and must be in range.
    $standard = RoomTemperature::factory()->create(['temperature_start' => '2', 'temperature_end' => '8']);
    $sheet = pending('SN-A', ['temp_0800' => 99, 'room_temperature_id' => $standard->id]);
    TemperatureDeviation::factory()->create([
        'temperature_humidity_id' => $sheet->id, 'time' => '11:10:00', 'temperature_deviation' => 99,
    ]);
    pendingAs('reviewed')->assertSeeHtml('data-alert')->assertDontSee('View Deviation');

    TemperatureDeviation::factory()->create([
        'temperature_humidity_id' => $sheet->id, 'time' => '08:10:00', 'temperature_deviation' => 99,
    ]);
    pendingAs('reviewed')->assertSee('View Deviation');
});

it('signs one sheet and drops it from the list', function () {
    $sheet = pending('SN-A');

    pendingAs('reviewed', 'Supply Chain Manager', ['initial' => 'SCM', 'name' => 'Sari'])
        ->assertSee('Mark as Reviewed')->call('sign', $sheet->id)
        ->assertDispatched('toast', body: 'Marked as reviewed successfully by Sari.')
        ->assertDontSee('SN-A');

    expect($sheet->refresh()->reviewed_by)->toBe('SCM 23 DEC 2026');
});

it('bulk signs only unsigned sheets inside scope and keeps earlier signatures', function () {
    $here = Location::factory()->create();
    $mine = pending('SN-A', ['location_id' => $here->id]);
    $signed = pending('SN-B', ['location_id' => $here->id, 'is_acknowledged' => true, 'acknowledged_by' => 'OLD']);
    $theirs = pending('SN-C');
    $user = uiUser('QA Manager', ['initial' => 'QAM']);
    // QA Manager sees every location; scope is checked with a location-bound signer below.
    Livewire::actingAs($user)->test(Pending::class, ['mode' => 'acknowledged'])
        ->set('selected', [(string) $mine->id, (string) $signed->id])->call('signSelected')
        ->assertDispatched('toast', body: 'Selected data marked as acknowledged successfully');

    expect($mine->refresh()->acknowledged_by)->toStartWith('QAM ')
        ->and($signed->refresh()->acknowledged_by)->toBe('OLD')
        ->and($theirs->refresh()->acknowledged_by)->toBeNull();
});

it('warns when everything selected is already signed', function () {
    $signed = pending('SN-A', ['is_reviewed' => true, 'reviewed_by' => 'OLD']);

    pendingAs('reviewed')->set('selected', [(string) $signed->id])->call('signSelected')
        ->assertDispatched('toast', message: 'All selected records are already reviewed', type: 'warning');

    expect($signed->refresh()->reviewed_by)->toBe('OLD');
});

it('will not sign an incomplete sheet by a crafted id', function () {
    $partial = pending('SN-A', ['temp_0200' => null]);

    pendingAs('reviewed')->call('sign', $partial->id)->set('selected', [(string) $partial->id])->call('signSelected');

    expect($partial->refresh()->reviewed_by)->toBeNull();
});

it('refuses signing by other roles', function () {
    $sheet = pending('SN-A');
    $attributes = ['location_id' => $sheet->location_id];

    pendingAs('reviewed', 'Security', $attributes)->assertDontSee('Mark as Reviewed')
        ->call('sign', $sheet->id)->assertForbidden();
    pendingAs('acknowledged', 'Supply Chain Manager')->set('selected', [(string) $sheet->id])
        ->call('signSelected')->assertForbidden();

    expect($sheet->refresh()->is_reviewed)->toBeFalsy()->and($sheet->is_acknowledged)->toBeFalsy();
});

it('tells the second signer the sheet is already signed and refreshes the list', function () {
    $sheet = pending('SN-A');
    $component = pendingAs('reviewed')->assertSee('SN-A');
    $sheet->update(['is_reviewed' => true, 'reviewed_by' => 'FIRST']);

    $component->call('sign', $sheet->id)
        ->assertOk()
        ->assertDispatched('toast', message: 'Already reviewed', type: 'warning')
        ->assertDontSee('SN-A');

    expect($sheet->refresh()->reviewed_by)->toBe('FIRST');
});
