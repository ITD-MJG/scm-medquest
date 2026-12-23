<?php

use App\Livewire\TemperatureDeviations\Form;
use App\Livewire\TemperatureDeviations\Show;
use App\Models\SerialNumber;
use App\Models\TemperatureDeviation;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-23 08:10', 'Asia/Jakarta')));

function prefill(array $site, array $extra = []): array
{
    return [...$site, 'time' => '08:00', 'temperature_deviation' => '12', ...$extra];
}

function deviationForm(array $query = [], ?TemperatureDeviation $record = null)
{
    return Livewire::withQueryParams(array_map(strval(...), $query))->test(Form::class, $record ? ['deviation' => $record] : []);
}

function saved(array $site, array $attributes = []): TemperatureDeviation
{
    return TemperatureDeviation::factory()->create([
        ...$site, 'time' => '08:00', 'temperature_deviation' => 12, 'deviation_reason' => 'Door open',
        'length_temperature_deviation' => '10 minutes', 'risk_analysis' => 'Low',
        'pic' => 'SCM 01 DEC 2026', 'analyzer_pic' => 'QA 02 DEC 2026', ...$attributes,
    ]);
}

it('renders the create and edit pages', function () {
    $site = site();
    $record = saved($site);
    $this->withoutVite()->actingAs(security($site));

    $this->get(route('app.temperature-deviations.create'))->assertOk()->assertSeeInOrder([
        'Date &amp; Time', 'Location &amp; Storage Temperature Standards', 'Room Temperature Standards',
        'Temperature Deviation &amp; Reason', 'Length of Temperature Deviation &amp; Risk Analysis',
    ], false);
    $this->get(route('app.temperature-deviations.edit', $record))->assertOk();
});

it('prefills from the query string and links that sheet', function () {
    $site = site();
    $sheet = TemperatureHumidity::factory()->create($site);
    TemperatureHumidity::factory()->create($site);
    $this->actingAs(security($site));

    deviationForm(prefill($site, ['temp_id' => $sheet->id]))
        ->assertSet('room_id', $site['room_id'])
        ->assertSet('time', '08:00')
        ->assertSet('temperature_deviation', '12')
        ->assertSet('date', '2026-12-23')
        ->set('deviation_reason', 'Door open')
        ->call('save')->assertHasNoErrors()
        ->assertRedirect(route('app.temperature-deviations.index'));

    expect(TemperatureDeviation::sole()->temperature_humidity_id)->toBe($sheet->id);
});

it('ignores a temp_id and location outside scope', function () {
    $here = site();
    $there = site('BP2', 'Other');
    $foreign = TemperatureHumidity::factory()->create($there);
    $this->actingAs(security($here));

    deviationForm(prefill($there, ['temp_id' => $foreign->id]))
        ->assertSet('location_id', $here['location_id'])
        ->assertSet('room_id', null);

    deviationForm(prefill($here, ['temp_id' => $foreign->id]))
        ->set('deviation_reason', 'Door open')
        ->call('save')->assertHasNoErrors();

    expect(TemperatureDeviation::sole()->temperature_humidity_id)->toBeNull();
});

it('creates by hand with no sheet today', function () {
    $site = site();
    $this->actingAs(security($site, ['initial' => 'SEC']));

    fillForm(deviationForm(), [...$site, 'time' => '09:15', 'temperature_deviation' => '11.5', 'deviation_reason' => 'Door open'])
        ->call('save')->assertHasNoErrors();

    $record = TemperatureDeviation::sole();
    expect($record->temperature_humidity_id)->toBeNull()
        ->and($record->pic)->toBe('SEC 23 DEC 2026')
        ->and($record->analyzer_pic)->toBeNull()
        ->and((float) $record->temperature_deviation)->toBe(11.5)
        ->and((string) $record->temperatureDeviationId)->not->toBeEmpty()
        ->and(session('toast.message'))->toBe('Temperature Deviation successfully created');
});

it('links the newest sheet of the same room otherwise', function () {
    $site = site();
    $other = site('BP1', 'Other');
    TemperatureHumidity::factory()->create($site);
    $this->travel(1)->minutes();
    $newest = TemperatureHumidity::factory()->create($site);
    $this->travel(1)->minutes();
    TemperatureHumidity::factory()->create([...$other, 'location_id' => $site['location_id']]);
    $this->actingAs(security($site));

    deviationForm(prefill($site))->set('deviation_reason', 'Door open')->call('save')->assertHasNoErrors();

    expect(TemperatureDeviation::sole()->temperature_humidity_id)->toBe($newest->id);
});

it('requires deviation and reason from Security, length and risk from QA', function () {
    $site = site();

    $this->actingAs(security($site));
    fillForm(deviationForm(), [...$site, 'time' => '08:00'])->call('save')
        ->assertHasErrors(['temperature_deviation', 'deviation_reason'])
        ->assertHasNoErrors(['length_temperature_deviation', 'risk_analysis']);

    deviationForm([], saved($site, ['length_temperature_deviation' => null, 'risk_analysis' => null]));
    $this->actingAs(uiUser('QA Staff', ['location_id' => $site['location_id']]));
    deviationForm([], TemperatureDeviation::sole())->call('save')
        ->assertHasErrors(['length_temperature_deviation', 'risk_analysis']);
});

it('rejects values the columns cannot hold', function () {
    $site = site();
    $this->actingAs(uiUser('QA Staff', ['location_id' => $site['location_id']]));

    deviationForm([], saved($site))
        ->set('length_temperature_deviation', str_repeat('a', 51))->set('risk_analysis', str_repeat('a', 256))
        ->call('save')->assertHasErrors(['length_temperature_deviation', 'risk_analysis']);

    $this->actingAs(security($site));
    deviationForm([], TemperatureDeviation::sole())
        ->set('temperature_deviation', 'warm')->set('deviation_reason', str_repeat('a', 256))
        ->call('save')->assertHasErrors(['temperature_deviation', 'deviation_reason']);
});

it('lets only Supply Chain Officer or Security write the deviation and reason', function (string $role, bool $writes) {
    $site = site();
    $record = saved($site);
    $this->actingAs(uiUser($role, ['location_id' => $site['location_id']]));

    deviationForm([], $record)
        ->set('temperature_deviation', '20')->set('deviation_reason', 'Changed')
        ->call('save')->assertHasNoErrors();

    expect($record->refresh()->deviation_reason)->toBe($writes ? 'Changed' : 'Door open')
        ->and((float) $record->temperature_deviation)->toBe($writes ? 20.0 : 12.0);
})->with([['Supply Chain Officer', true], ['Security', true], ['QA Staff', false], ['Super Admin', false]]);

it('lets only QA Staff or Supervisor write length and risk', function (string $role, bool $writes) {
    $site = site();
    $record = saved($site);
    $this->actingAs(uiUser($role, ['location_id' => $site['location_id']]));

    deviationForm([], $record)
        ->set('length_temperature_deviation', '1 hour')->set('risk_analysis', 'High')
        ->call('save')->assertHasNoErrors();

    expect($record->refresh()->risk_analysis)->toBe($writes ? 'High' : 'Low')
        ->and($record->length_temperature_deviation)->toBe($writes ? '1 hour' : '10 minutes');
})->with([['QA Staff', true], ['QA Supervisor', true], ['Security', false], ['Supply Chain Officer', false]]);

it('keeps a prefilled deviation when the creator cannot write that section', function () {
    $site = site();
    $this->actingAs(uiUser('QA Staff', ['location_id' => $site['location_id']]));

    deviationForm(prefill($site))
        ->set('temperature_deviation', '99')
        ->set('length_temperature_deviation', '1 hour')->set('risk_analysis', 'High')
        ->call('save')->assertHasNoErrors();

    expect((float) TemperatureDeviation::sole()->temperature_deviation)->toBe(12.0);
});

it('keeps the SCM signature when QA edits, and the QA one when SCM edits', function () {
    $site = site();
    $record = saved($site);

    $this->actingAs(uiUser('QA Staff', ['location_id' => $site['location_id'], 'initial' => 'NQA']));
    deviationForm([], $record)->set('risk_analysis', 'High')->call('save');
    expect($record->refresh()->pic)->toBe('SCM 01 DEC 2026')
        ->and($record->analyzer_pic)->toBe('NQA 23 DEC 2026');

    $this->actingAs(uiUser('Supply Chain Officer', ['location_id' => $site['location_id'], 'initial' => 'NSC']));
    deviationForm([], $record)->set('deviation_reason', 'Changed')->call('save');
    expect($record->refresh()->pic)->toBe('NSC 23 DEC 2026')
        ->and($record->analyzer_pic)->toBe('NQA 23 DEC 2026');
});

it('leaves both signatures when nothing signed for changed', function () {
    $site = site();
    $record = saved($site);
    $this->actingAs(security($site, ['initial' => 'NEW']));

    deviationForm([], $record)->set('time', '10:00')->call('save')->assertHasNoErrors();

    expect($record->refresh()->pic)->toBe('SCM 01 DEC 2026')
        ->and($record->analyzer_pic)->toBe('QA 02 DEC 2026')
        ->and(Carbon::parse($record->time)->format('H:i'))->toBe('10:00')
        ->and(session('toast.message'))->toBe('Temperature Deviation successfully updated');
});

it('saves 0 and negative deviations', function (string $value) {
    $site = site();
    $this->actingAs(security($site));

    deviationForm(prefill($site, ['temperature_deviation' => $value]))
        ->assertSet('temperature_deviation', $value)
        ->set('deviation_reason', 'Door open')
        ->call('save')->assertHasNoErrors();

    expect((float) TemperatureDeviation::sole()->temperature_deviation)->toBe((float) $value);
})->with(['0', '-20.5']);

it('rejects a room, serial or standard from elsewhere', function () {
    $here = site();
    $there = site('BP2', 'Other');
    $this->actingAs(security($here));

    deviationForm(prefill($here))->set('deviation_reason', 'x')
        ->set('room_id', $there['room_id'])
        ->set('serial_number_id', $there['serial_number_id'])->set('room_temperature_id', $here['room_temperature_id'])
        ->call('save')->assertHasErrors(['room_id', 'room_temperature_id']);

    expect(TemperatureDeviation::count())->toBe(0);
});

it('cannot open a deviation from another location', function () {
    $here = site();
    $record = saved(site('BP2', 'Other'));

    $this->withoutVite()->actingAs(security($here))
        ->get(route('app.temperature-deviations.edit', $record))->assertNotFound();
});

it('signs from the edit page by role, ready or not', function (string $role, string $method, string $column) {
    $site = site();
    $record = saved($site, ['length_temperature_deviation' => null, 'risk_analysis' => null]);
    $this->actingAs(uiUser($role, ['location_id' => $site['location_id'], 'initial' => 'MGR']));

    deviationForm([], $record)->call($method)->assertDispatched('toast');
    expect($record->refresh()->{$column})->toBe('MGR 23 DEC 2026');
})->with([
    ['Supply Chain Manager', 'review', 'reviewed_by'],
    ['QA Manager', 'acknowledge', 'acknowledged_by'],
]);

it('refuses signing by other roles', function () {
    $site = site();
    $record = saved($site);
    $this->actingAs(uiUser('Super Admin'));

    deviationForm([], $record)->call('review')->assertForbidden();
    deviationForm([], $record)->call('acknowledge')->assertForbidden();
});

it('offers Edit on the view page to the three editing roles', function (string $role, bool $offered) {
    $site = site();
    $record = saved($site);
    $this->withoutVite()->actingAs(uiUser($role, ['location_id' => $site['location_id']]));

    $response = $this->get(route('app.temperature-deviations.show', $record))->assertOk();
    $url = route('app.temperature-deviations.edit', $record);

    $offered ? $response->assertSee($url) : $response->assertDontSee($url);
})->with([['Supply Chain Officer', true], ['QA Staff', true], ['QA Supervisor', true], ['Security', false]]);

it('does not undo what the other side saved while the form was open', function (string $first, string $second) {
    $site = site();
    $record = saved($site);
    $users = [
        'sco' => uiUser('Supply Chain Officer', ['location_id' => $site['location_id'], 'initial' => 'NSC']),
        'qa' => uiUser('QA Staff', ['location_id' => $site['location_id'], 'initial' => 'NQA']),
    ];
    $edits = [
        'sco' => ['temperature_deviation' => '15', 'deviation_reason' => 'Changed', 'time' => '10:00'],
        'qa' => ['risk_analysis' => 'High', 'length_temperature_deviation' => '1 hour'],
    ];

    $this->actingAs($users[$second]);
    $stale = deviationForm([], $record);
    $this->actingAs($users[$first]);
    fillForm(deviationForm([], $record), $edits[$first])->call('save')->assertHasNoErrors();
    $this->actingAs($users[$second]);
    fillForm($stale, $edits[$second])->call('save')->assertHasNoErrors();

    $record->refresh();
    expect((float) $record->temperature_deviation)->toBe(15.0)
        ->and($record->deviation_reason)->toBe('Changed')
        ->and(Carbon::parse($record->time)->format('H:i'))->toBe('10:00')
        ->and($record->risk_analysis)->toBe('High')
        ->and($record->pic)->toBe('NSC 23 DEC 2026')
        ->and($record->analyzer_pic)->toBe('NQA 23 DEC 2026');
})->with([['sco', 'qa'], ['qa', 'sco']]);

it('rejects and does not list another room\'s choices from a crafted URL', function () {
    $here = site();
    $there = site('BP2', 'Other');
    $serial = SerialNumber::find($there['serial_number_id'])->serial_number;
    $this->actingAs(security($here));

    deviationForm(prefill([...$there, 'location_id' => $here['location_id']]))
        ->assertDontSee($serial)
        ->set('deviation_reason', 'x')
        ->call('save')->assertHasErrors(['room_id', 'serial_number_id', 'room_temperature_id']);

    expect(TemperatureDeviation::count())->toBe(0);
});

it('lets a location-bound role create only at its own location', function (bool $hasLocation) {
    $there = site();
    $own = $hasLocation ? site('HO', 'Office') : null;
    $this->actingAs(uiUser('Security', ['location_id' => $own['location_id'] ?? null]));

    fillForm(deviationForm(), [...$there, 'time' => '08:00', 'temperature_deviation' => '12', 'deviation_reason' => 'x'])
        ->call('save')->assertHasErrors('location_id');

    if ($own) {
        fillForm(deviationForm(), [...$own, 'time' => '08:00', 'temperature_deviation' => '12', 'deviation_reason' => 'x'])
            ->call('save')->assertHasNoErrors();
    }

    expect(TemperatureDeviation::count())->toBe($own ? 1 : 0);
})->with([true, false]);

it('tells the second signer it is already signed', function (string $role, string $method, string $kind) {
    $site = site();
    $record = saved($site);
    $this->actingAs(uiUser($role, ['location_id' => $site['location_id']]));
    $pages = [deviationForm([], $record), Livewire::test(Show::class, ['deviation' => $record])];
    $record->update(["is_{$kind}" => true, "{$kind}_by" => 'ONE 22 DEC 2026']);

    foreach ($pages as $page) {
        $page->call($method)->assertDispatched('toast', message: "Already {$kind}");
    }

    expect($record->refresh()->{"{$kind}_by"})->toBe('ONE 22 DEC 2026');
})->with([
    ['Supply Chain Manager', 'review', 'reviewed'],
    ['QA Manager', 'acknowledge', 'acknowledged'],
]);
