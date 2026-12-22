<?php

use App\Livewire\TemperatureHumidities\Export;
use App\Models\Location;
use App\Models\Room;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-23 12:45', 'Asia/Jakarta'));
    Excel::fake();
});

function exportRoom(string $name = 'Cold Storage', ?Location $location = null): Room
{
    $location ??= Location::factory()->create(['location_name' => 'Bizpark 1']);
    $room = Room::factory()->create(['location_id' => $location->id, 'room_name' => $name]);
    TemperatureHumidity::factory()->create(['location_id' => $location->id, 'room_id' => $room->id, 'period' => '2026-12-01']);

    return $room;
}

function exporter(?string $role = 'Super Admin', array $attributes = [])
{
    return Livewire::actingAs(uiUser($role, $attributes))->test(Export::class);
}

function choose($component, Room ...$rooms)
{
    return $component->set('location_id', (string) $rooms[0]->location_id)
        ->set('room_ids', array_map(fn (Room $room) => (string) $room->id, $rooms));
}

it('names the file with the room when one room is chosen', function () {
    $room = exportRoom();

    choose(exporter(), $room)->call('exportExcel')->assertHasNoErrors()->assertDispatched('export-done');

    Excel::assertDownloaded('TemperatureHumidity_BIZPARK_1_COLD_STORAGE_DEC2026.xlsx');
});

it('omits the room for several rooms', function () {
    $first = exportRoom();
    $second = exportRoom('Freezer', Location::find($first->location_id));

    choose(exporter(), $first, $second)->call('exportExcel');

    Excel::assertDownloaded('TemperatureHumidity_BIZPARK_1_DEC2026.xlsx');
});

it('keeps a slash in a room name out of the file name', function () {
    choose(exporter(), exportRoom('QC/QA'))->call('exportExcel');

    Excel::assertDownloaded('TemperatureHumidity_BIZPARK_1_QC_QA_DEC2026.xlsx');
});

it('exports a chosen month only', function () {
    $room = exportRoom();
    TemperatureHumidity::factory()->create(['location_id' => $room->location_id, 'room_id' => $room->id, 'period' => '2026-11-01']);

    choose(exporter(), $room)->set('month_type', 'choose')->call('exportExcel')->assertHasErrors('chosen_month')
        ->set('chosen_month', '2026-11')->call('exportExcel')->assertHasNoErrors();

    Excel::assertDownloaded('TemperatureHumidity_BIZPARK_1_COLD_STORAGE_NOV2026.xlsx');
});

it('reports "No data is found"', function () {
    choose(exporter(), exportRoom())->set('month_type', 'choose')->set('chosen_month', '2025-01')
        ->call('exportExcel')->assertDispatched('toast', message: 'No data is found', type: 'warning')
        ->assertNotDispatched('export-done');
});

it('requires a location and a room of that location', function () {
    $room = exportRoom();
    $other = exportRoom('Other');

    exporter()->call('exportExcel')->assertHasErrors(['location_id', 'room_ids']);
    choose(exporter(), $room)->set('room_ids', [(string) $other->id])->call('exportExcel')->assertHasErrors('room_ids.0');
});

it('clears the rooms when the location changes', function () {
    $room = exportRoom();

    choose(exporter(), $room)->set('location_id', (string) exportRoom('Other')->location_id)->assertSet('room_ids', []);
});

it('offers Export All Locations only to SCM or QA Manager without a location', function () {
    exportRoom();

    exporter('QA Manager')->assertSee('Export All Locations')->call('exportAll');
    Excel::assertDownloaded('TemperatureHumidity_ALL_DEC2026.xlsx');

    exporter()->assertDontSee('Export All Locations')->call('exportAll')->assertForbidden();
    exporter('QA Manager', ['location_id' => Location::factory()->create()->id])
        ->assertDontSee('Export All Locations')->call('exportAll')->assertForbidden();
});

it("refuses a location other than the user's own", function () {
    $room = exportRoom();
    $own = Location::factory()->create();

    choose(exporter('Security', ['location_id' => $own->id]), $room)->call('exportExcel')->assertHasErrors('location_id');
});

it('sits on the All list', function () {
    $this->withoutVite()->actingAs(uiUser('Super Admin'))->get(route('app.temperature-humidities.index'))
        ->assertSee('Export to XLSX');
});
