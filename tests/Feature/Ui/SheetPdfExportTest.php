<?php

use App\Jobs\ExportTemperaturePdf;
use App\Livewire\PdfExportStatus;
use App\Livewire\TemperatureHumidities\Export;
use App\Models\Room;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-23 12:45', 'Asia/Jakarta'));
    Queue::fake();
});

function sheetIn(string $period): TemperatureHumidity
{
    $room = Room::factory()->create();

    return TemperatureHumidity::factory()->create(['location_id' => $room->location_id, 'room_id' => $room->id, 'period' => $period]);
}

function pdfExporter(TemperatureHumidity $sheet)
{
    return Livewire::actingAs(uiUser('Super Admin'))->test(Export::class)
        ->set('location_id', (string) $sheet->location_id)->set('room_ids', [(string) $sheet->room_id]);
}

function exportState(string $token, int $userId, array $state): void
{
    Cache::put(ExportTemperaturePdf::CACHE_PREFIX.$token, $state + ['user_id' => $userId]);
}

it('queues the chosen sheets and starts tracking', function () {
    $sheet = sheetIn('2026-12-01');

    pdfExporter($sheet)->call('exportPdf')
        ->assertDispatched('pdf-export-started')->assertDispatched('export-done')
        ->assertDispatched('toast', message: 'Export started', type: 'info');

    Queue::assertPushed(ExportTemperaturePdf::class, fn (ExportTemperaturePdf $job) => $job->ids === [$sheet->id]
        && $job->userId === auth()->id());
});

it('queues nothing when there is no data', function () {
    $sheet = sheetIn('2025-01-01');

    pdfExporter($sheet)->call('exportPdf')->assertDispatched('toast', message: 'No data is found', type: 'warning');

    Queue::assertNothingPushed();
});

it('caps at 1000 and says so', function () {
    $sheet = sheetIn('2026-12-01');
    $row = collect($sheet->getAttributes())->except('id', 'temperatureId')->all();
    TemperatureHumidity::insert(array_map(fn () => [...$row, 'temperatureId' => (string) Str::uuid()], range(1, 1000)));

    pdfExporter($sheet)->call('exportPdf')->assertDispatched('toast', message: 'Data export limit', persistent: true);

    Queue::assertPushed(ExportTemperaturePdf::class, fn (ExportTemperaturePdf $job) => count($job->ids) === 1000);
});

it('polls only while an export is pending', function () {
    Livewire::actingAs(uiUser('Super Admin'))->test(PdfExportStatus::class)
        ->assertDontSeeHtml('wire:poll')
        ->dispatch('pdf-export-started', token: 'abc')->assertSeeHtml('wire:poll.3s');

    expect(session('pdf_exports'))->toBe(['abc']);
});

it('opens the preview when ready and shows the failure message when failed', function () {
    $user = uiUser('Super Admin');
    $component = Livewire::actingAs($user)->test(PdfExportStatus::class)
        ->dispatch('pdf-export-started', token: 'good')->call('check')->assertNotDispatched('pdf-preview-open');

    exportState('good', $user->id, ['status' => 'ready', 'path' => 'exports/good.pdf', 'filename' => 'Sheets.pdf']);
    $component->call('check')->assertDispatched('pdf-preview-open')
        ->assertSee('Sheets.pdf')->assertSee(route('pdf-exports.preview', 'good'))->assertDontSeeHtml('wire:poll');

    exportState('bad', $user->id, ['status' => 'failed', 'message' => 'The PDF could not be generated.']);
    $component->dispatch('pdf-export-started', token: 'bad')->call('check')
        ->assertDispatched('toast', message: 'Export failed', body: 'The PDF could not be generated.', persistent: true);

    expect(session('pdf_exports'))->toBe([]);
});

it("ignores another user's token", function () {
    exportState('theirs', uiUser()->id, ['status' => 'ready', 'path' => 'exports/theirs.pdf', 'filename' => 'Secret.pdf']);

    Livewire::actingAs(uiUser('Super Admin'))->test(PdfExportStatus::class)
        ->dispatch('pdf-export-started', token: 'theirs')->call('check')
        ->assertNotDispatched('pdf-preview-open')->assertDontSee('Secret.pdf');
});

it('sits on the All list', function () {
    $this->withoutVite()->actingAs(uiUser('Super Admin'))->get(route('app.temperature-humidities.index'))
        ->assertSee('Export to PDF')->assertSeeHtml('wire:name="pdf-export-status"');
});
