<?php

use App\Jobs\ExportTemperaturePdf;
use App\Livewire\TemperatureDeviations\Export;
use App\Models\Location;
use App\Models\Room;
use App\Models\TemperatureDeviation;
use App\Support\TemperaturePdfExport;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-23 12:45', 'Asia/Jakarta'));
    Excel::fake();
    Queue::fake();
});

function deviationRoom(string $name = 'Cold Storage', ?Location $location = null): Room
{
    $location ??= Location::factory()->create(['location_name' => 'Bizpark 1']);
    $room = Room::factory()->create(['location_id' => $location->id, 'room_name' => $name]);
    TemperatureDeviation::factory()->create(['location_id' => $location->id, 'room_id' => $room->id, 'date' => '2026-12-10']);

    return $room;
}

function deviationExporter(?string $role = 'Super Admin', array $attributes = [])
{
    return Livewire::actingAs(uiUser($role, $attributes))->test(Export::class);
}

function pick($component, Room ...$rooms)
{
    return $component->set('location_id', (string) $rooms[0]->location_id)
        ->set('room_ids', array_map(fn (Room $room) => (string) $room->id, $rooms));
}

it('shows the export button on the All list', function () {
    $this->withoutVite()->actingAs(uiUser('Super Admin'))->get(route('app.temperature-deviations.index'))
        ->assertOk()->assertSee('Export Temperature Deviations');
});

it('names the Excel file with the room when one is chosen', function () {
    pick(deviationExporter(), deviationRoom())->call('exportExcel')->assertHasNoErrors()->assertDispatched('export-done');

    Excel::assertDownloaded('TemperatureDeviation_BIZPARK_1_COLD_STORAGE_DEC2026.xlsx');
});

it('exports all rooms to Excel when none is chosen', function () {
    $first = deviationRoom();
    deviationRoom('Freezer', Location::find($first->location_id));

    deviationExporter()->set('location_id', (string) $first->location_id)->call('exportExcel')->assertHasNoErrors();

    Excel::assertDownloaded('TemperatureDeviation_BIZPARK_1_DEC2026.xlsx', fn ($export) => count($export->sheets()) === 2);
});

it('requires a room for PDF', function () {
    $room = deviationRoom();

    deviationExporter()->set('location_id', (string) $room->location_id)->call('exportPdf')->assertHasErrors('room_ids');
    Queue::assertNotPushed(ExportTemperaturePdf::class);
});

it('rejects a room of another location', function () {
    $room = deviationRoom();

    pick(deviationExporter(), $room)->set('room_ids', [(string) deviationRoom('Other')->id])
        ->call('exportExcel')->assertHasErrors('room_ids.0');
});

it('refuses another location for a location-bound user', function (string $action) {
    $mine = deviationRoom();
    $theirs = deviationRoom('Other');

    pick(deviationExporter('Security', ['location_id' => $mine->location_id]), $theirs)
        ->call($action)->assertHasErrors('location_id');
    Queue::assertNotPushed(ExportTemperaturePdf::class);
})->with(['exportExcel', 'exportPdf']);

it('offers every location to all-location roles and none to others without one', function () {
    $room = deviationRoom();

    pick(deviationExporter('QA Staff', ['location_id' => Location::factory()->create()->id]), $room)
        ->call('exportExcel')->assertHasNoErrors();
    pick(deviationExporter('Security'), $room)->call('exportExcel')->assertHasErrors('location_id');
});

it('reports "No data is found"', function (string $action) {
    pick(deviationExporter(), deviationRoom())->set('month_type', 'choose')->set('chosen_month', '2025-01')
        ->call($action)->assertDispatched('toast', message: 'No data is found', type: 'warning')
        ->assertNotDispatched('export-done');
    Queue::assertNotPushed(ExportTemperaturePdf::class);
})->with(['exportExcel', 'exportPdf']);

it('queues the chosen deviations of the chosen month', function () {
    $room = deviationRoom();
    TemperatureDeviation::factory()->create(['location_id' => $room->location_id, 'room_id' => $room->id, 'date' => '2026-11-30']);
    $december = TemperatureDeviation::whereDate('date', '2026-12-10')->pluck('id')->all();

    pick(deviationExporter(), $room)->call('exportPdf')->assertDispatched('pdf-export-started')->assertDispatched('export-done');

    Queue::assertPushed(ExportTemperaturePdf::class, fn ($job) => $job->type === TemperaturePdfExport::DEVIATION && $job->ids === $december);
});

it('caps a PDF at 1000 and says so', function () {
    $room = deviationRoom();
    $row = TemperatureDeviation::sole()->getAttributes();
    unset($row['id']);
    foreach (array_chunk(range(1, 1000), 200) as $chunk) {
        TemperatureDeviation::insert(array_map(fn () => [...$row, 'temperatureDeviationId' => (string) Str::uuid()], $chunk));
    }

    pick(deviationExporter(), $room)->call('exportPdf')->assertDispatched('toast', message: 'Data export limit');

    Queue::assertPushed(ExportTemperaturePdf::class, fn ($job) => count($job->ids) === 1000);
});
