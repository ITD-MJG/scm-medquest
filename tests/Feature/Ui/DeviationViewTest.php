<?php

use App\Livewire\TemperatureDeviations\Show;
use App\Models\Location;
use App\Models\TemperatureDeviation;
use Carbon\Carbon;
use Livewire\Livewire;

function analysed(array $attributes = []): TemperatureDeviation
{
    return TemperatureDeviation::factory()->create(['risk_analysis' => 'low', ...$attributes]);
}

it('hides a deviation from another location', function () {
    $here = Location::factory()->create();

    $this->actingAs(uiUser('Security', ['location_id' => $here->id]))
        ->get(route('app.temperature-deviations.show', analysed()))->assertNotFound();
});

it('shows the five sections', function () {
    $record = analysed(['temperature_deviation' => 0, 'deviation_reason' => 'Door left open']);

    $this->withoutVite()->actingAs($user = uiUser('Super Admin'))
        ->get(route('app.temperature-deviations.show', $record))->assertOk();

    Livewire::actingAs($user)->test(Show::class, ['deviation' => $record])
        ->assertSeeInOrder([
            'Date & Time', 'Reviewed & Acknowledged', 'Location & Storage Temperature Standards',
            'Temperature Deviation & Reason', 'Length of Temperature Deviation & Risk Analysis',
        ])
        ->assertSee($record->room->room_name)
        ->assertSee('0.00')
        ->assertSee('Door left open');
});

it('signs as review with initial and Jakarta date', function () {
    $this->travelTo(Carbon::parse('2026-12-23 20:00', 'UTC')); // 24 Dec in Jakarta
    $record = analysed();

    Livewire::actingAs(uiUser('Supply Chain Manager', ['initial' => 'SCM']))->test(Show::class, ['deviation' => $record])
        ->assertSee('Mark as Reviewed')->assertDontSee('Mark as Acknowledged')
        ->call('review')
        ->assertDispatched('toast', body: 'Marked as reviewed successfully by Supply Chain Manager.')
        ->assertDontSee('Mark as Reviewed');

    expect($record->refresh()->reviewed_by)->toBe('SCM 24 DEC 2026')->and($record->is_reviewed)->toBeTruthy();
});

it('signs as acknowledgement', function () {
    $record = analysed();

    Livewire::actingAs(uiUser('QA Manager', ['initial' => 'QAM']))->test(Show::class, ['deviation' => $record])
        ->call('acknowledge')
        ->assertDispatched('toast', body: 'Marked as acknowledged successfully by QA Manager.');

    expect($record->refresh()->acknowledged_by)->toStartWith('QAM ')->and($record->is_acknowledged)->toBeTruthy();
});

it('keeps the first signature on a second press', function () {
    $record = analysed(['is_reviewed' => true, 'reviewed_by' => 'OLD 01 DEC 2026']);

    Livewire::actingAs(uiUser('Supply Chain Manager'))->test(Show::class, ['deviation' => $record])
        ->assertDontSee('Mark as Reviewed')
        ->call('review')
        ->assertDispatched('toast', message: 'Already reviewed');

    expect($record->refresh()->reviewed_by)->toBe('OLD 01 DEC 2026');
});

it('refuses signing by other roles', function (string $role, string $action) {
    $record = analysed();

    Livewire::actingAs(uiUser($role))->test(Show::class, ['deviation' => $record])->call($action)->assertForbidden();

    expect($record->refresh()->{$action === 'review' ? 'reviewed_by' : 'acknowledged_by'})->toBeNull();
})->with([
    ['Super Admin', 'review'],
    ['Super Admin', 'acknowledge'],
    ['QA Manager', 'review'],
    ['Supply Chain Manager', 'acknowledge'],
]);

it('does not sign before the analysis', function () {
    $record = TemperatureDeviation::factory()->create(['risk_analysis' => null]);

    Livewire::actingAs(uiUser('Supply Chain Manager'))->test(Show::class, ['deviation' => $record])
        ->assertDontSee('Mark as Reviewed')
        ->call('review');

    expect($record->refresh()->reviewed_by)->toBeNull();
});

it('is where the dashboard and sheet readings point', function () {
    $record = analysed();

    $this->withoutVite()->actingAs(uiUser('Super Admin'))->get(route('app.dashboard'))
        ->assertSee(route('app.temperature-deviations.show', $record));
});
