<?php

use App\Livewire\TemperatureDeviations\Index;
use App\Models\Location;
use App\Models\Room;
use App\Models\TemperatureDeviation;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-23 08:10', 'Asia/Jakarta')));

/** A deviation in its own room, identified in the list by its reason. */
function deviated(string $reason, array $attributes = [], ?Location $location = null): TemperatureDeviation
{
    $location ??= Location::factory()->create(['location_code' => 'BP1', 'location_name' => 'Bizpark 1']);

    return TemperatureDeviation::factory()->create([
        'location_id' => $location->id,
        'room_id' => Room::factory()->create(['location_id' => $location->id, 'room_name' => 'Chamber-'.substr($reason, 4)]),
        'deviation_reason' => $reason,
        ...$attributes,
    ]);
}

function deviationsAs(?string $role = 'Super Admin', array $attributes = [])
{
    return Livewire::actingAs(uiUser($role, $attributes))->test(Index::class);
}

it('renders the page with its title and columns', function () {
    deviated('WHY-A', ['reviewed_by' => 'ZED 05 NOV 2026']);

    $this->withoutVite()->actingAs(uiUser('Super Admin'))->get(route('app.temperature-deviations.index'))
        ->assertOk()->assertSeeInOrder([
            'All Temperature Deviations', 'Date (Tanggal)', 'Location / Room / Temp', 'Time (Jam)',
            'Temperature Deviation (°C)', 'Reason for Deviation', 'Length of Temperature Deviation (Menit/Jam)',
            'PIC (SCM)', 'Risk Analysis of impact deviation', 'Analyzed by (QA)', 'Reviewed by', 'Acknowledged by',
            'Chamber-A', 'WHY-A', 'ZED 05 NOV 2026',
        ]);
});

it("shows only the user's location, newest first", function () {
    $here = Location::factory()->create(['location_code' => 'BP1']);
    deviated('WHY-OLD', ['created_at' => '2026-12-01 00:00:00'], $here);
    deviated('WHY-NEW', ['created_at' => '2026-12-20 00:00:00'], $here);
    deviated('WHY-ELSEWHERE');

    deviationsAs('Security', ['location_id' => $here->id])
        ->assertSeeInOrder(['WHY-NEW', 'WHY-OLD'])->assertDontSee('WHY-ELSEWHERE');
});

it('searches date, time, location and room', function () {
    deviated('WHY-A', ['date' => '2026-11-05', 'time' => '13:45:00'],
        Location::factory()->create(['location_code' => 'BP1', 'location_name' => 'Northwing']));
    deviated('WHY-B', ['date' => '2026-12-20', 'time' => '08:00:00']);

    foreach (['2026-11-05', '13:45', 'Northwing', 'Chamber-A', 'Northwing Chamber-A'] as $term) {
        deviationsAs()->set('search', $term)->assertSee('WHY-A')->assertDontSee('WHY-B');
    }
});

it('sorts by date, location and time', function (string $column) {
    deviated('WHY-A', ['date' => '2026-12-02', 'time' => '09:00:00', 'created_at' => '2026-12-01 00:00:00']);
    deviated('WHY-B', ['date' => '2026-12-01', 'time' => '08:00:00', 'created_at' => '2026-12-02 00:00:00']);

    $expected = $column === 'location_id' ? ['WHY-A', 'WHY-B'] : ['WHY-B', 'WHY-A'];

    deviationsAs()->call('sortBy', $column)->assertSeeInOrder($expected)
        ->call('sortBy', $column)->assertSeeInOrder(array_reverse($expected));
})->with(['date', 'location_id', 'time']);

it('ignores a crafted sort column', function () {
    deviated('WHY-A');

    deviationsAs()->set('sortColumn', 'no_such_column')->assertSee('WHY-A');
});

it('filters by location, room and period month, once applied', function () {
    $a = deviated('WHY-A', ['date' => '2026-11-30']);
    $b = deviated('WHY-B', ['date' => '2026-12-31']);

    deviationsAs()->set('pendingLocation', (string) $a->location_id)->assertSee('WHY-B')
        ->call('applyFilters')->assertSee('WHY-A')->assertDontSee('WHY-B');
    deviationsAs()->set('pendingRoom', (string) $b->room_id)->call('applyFilters')->assertSee('WHY-B')->assertDontSee('WHY-A');
    deviationsAs()->set('pendingPeriod', '2026-12')->call('applyFilters')->assertSee('WHY-B')->assertDontSee('WHY-A');
});

it('keeps the filters in a dropdown with search outside it', function () {
    deviated('WHY-A');

    deviationsAs()->assertSeeHtmlInOrder(['id="search"', 'id="deviation-filter-popover"', 'id="field-pendingLocation"',
        'id="field-pendingRoom"', 'id="periodFilter"', 'Apply Filter'])
        ->assertDontSee('Reset filters');
});

it('counts the applied filters and resets them', function () {
    $record = deviated('WHY-A', ['date' => '2026-12-10']);
    deviated('WHY-B', ['date' => '2026-11-10']);

    deviationsAs()->assertDontSeeHtml('data-filter-count')
        ->set('pendingLocation', (string) $record->location_id)->assertSee('Reset filters')
        ->set('pendingPeriod', '2026-12')->call('applyFilters')
        ->assertSeeHtml('data-filter-count="2"')->assertDontSee('WHY-B')
        ->call('resetFilters')->assertSet('pendingPeriod', '')->assertSet('locationFilter', '')
        ->assertDontSeeHtml('data-filter-count')->assertSee('WHY-B');
});

it('offers New only to Supply Chain Officer and Security', function (string $role, bool $offered) {
    $component = deviationsAs($role);

    $offered ? $component->assertSee('New Temperature Deviation') : $component->assertDontSee('New Temperature Deviation');
})->with([['Supply Chain Officer', true], ['Security', true], ['Super Admin', false], ['QA Staff', false]]);

it('limits row edit and delete to Supply Chain Officer and QA Staff or Supervisor', function (string $role, bool $allowed) {
    $location = Location::factory()->create(['location_code' => 'BP1']);
    $record = deviated('WHY-A', [], $location);
    $component = deviationsAs($role, ['location_id' => $location->id])
        ->assertSee(route('app.temperature-deviations.show', $record));
    $url = route('app.temperature-deviations.edit', $record);

    if ($allowed) {
        $component->assertSee($url)->call('delete', $record->id)
            ->assertDispatched('toast', message: 'Temperature Deviation deleted successfully');
    } else {
        $component->assertDontSee($url)->call('delete', $record->id)->assertForbidden();
    }

    expect(TemperatureDeviation::count())->toBe($allowed ? 0 : 1);
})->with([['Supply Chain Officer', true], ['QA Staff', true], ['QA Supervisor', true], ['Security', false], ['Super Admin', false]]);

it('bulk deletes only deviations inside scope', function () {
    $here = Location::factory()->create(['location_code' => 'BP1']);
    $mine = deviated('WHY-A', [], $here);
    $theirs = deviated('WHY-B');

    deviationsAs('Security', ['location_id' => $here->id])
        ->set('selected', [(string) $mine->id, (string) $theirs->id])->call('deleteSelected')
        ->assertDispatched('toast', message: 'Selected Temperature Deviation(s) deleted successfully')
        ->assertSet('selected', []);

    expect(TemperatureDeviation::pluck('id')->all())->toBe([$theirs->id]);
});

it('cannot delete a deviation outside scope', function () {
    $record = deviated('WHY-A');

    deviationsAs('Supply Chain Officer', ['location_id' => Location::factory()->create()->id])
        ->call('delete', $record->id)->assertNotFound();
});

it('chooses columns from the Column dropdown, all on by default', function () {
    deviated('WHY-A', ['pic' => 'SIG-PIC']);

    deviationsAs()
        ->assertSeeHtmlInOrder(['id="deviation-filter-popover"', 'id="deviation-column-popover"'])
        ->assertSeeHtml('data-column="pic"')->assertSee('SIG-PIC')->assertSee('WHY-A')
        ->set('visibleColumns', ['date', 'deviation_reason'])
        ->assertSeeHtml('data-column="date"')->assertSee('WHY-A')
        ->assertDontSeeHtml('data-column="pic"')->assertDontSee('SIG-PIC')
        ->assertDontSeeHtml('data-column="location_id"');
});
