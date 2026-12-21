<?php

use App\Jobs\ExportTemperaturePdf;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(ExportTemperaturePdf::DISK);
    Cache::flush();
});

function readyTemperaturePdfExport(int $userId, string $token, string $bytes = '%PDF-1.4 sample'): void
{
    Storage::disk(ExportTemperaturePdf::DISK)->put("exports/{$token}.pdf", $bytes);

    Cache::put(ExportTemperaturePdf::CACHE_PREFIX.$token, [
        'status' => 'ready',
        'path' => "exports/{$token}.pdf",
        'filename' => 'TemperatureHumidity_TEST_JAN2026.pdf',
        'user_id' => $userId,
    ]);
}

test('export owner can preview the generated pdf inline', function () {
    $user = User::factory()->create();
    $token = '11111111-1111-1111-1111-111111111111';
    readyTemperaturePdfExport($user->id, $token);

    $response = $this->actingAs($user)->get(route('pdf-exports.preview', ['token' => $token]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="TemperatureHumidity_TEST_JAN2026.pdf"');
    expect($response->getContent())->toBe('%PDF-1.4 sample');
});

test('another user cannot preview an export', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $token = '22222222-2222-2222-2222-222222222222';
    readyTemperaturePdfExport($owner->id, $token);

    $this->actingAs($other)
        ->get(route('pdf-exports.preview', ['token' => $token]))
        ->assertNotFound();
});

test('preview returns 404 when the export file is missing', function () {
    $user = User::factory()->create();
    $token = '33333333-3333-3333-3333-333333333333';
    readyTemperaturePdfExport($user->id, $token);
    Storage::disk(ExportTemperaturePdf::DISK)->delete("exports/{$token}.pdf");

    $this->actingAs($user)
        ->get(route('pdf-exports.preview', ['token' => $token]))
        ->assertNotFound();
});
