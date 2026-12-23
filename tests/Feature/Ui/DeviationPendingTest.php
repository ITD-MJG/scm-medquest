<?php

use App\Livewire\TemperatureDeviations\Pending;
use App\Models\Location;
use App\Models\TemperatureDeviation;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-23 08:10', 'Asia/Jakarta')));

function awaiting(string $reason, array $attributes = []): TemperatureDeviation
{
    return TemperatureDeviation::factory()->create([
        'deviation_reason' => $reason, 'risk_analysis' => 'Low', 'length_temperature_deviation' => '10 minutes', ...$attributes,
    ]);
}

function signing(string $mode, ?string $role = 'Super Admin', array $attributes = [])
{
    return Livewire::actingAs(uiUser($role, $attributes))->test(Pending::class, ['mode' => $mode]);
}

dataset('modes', [
    ['reviewed', 'Supply Chain Manager'],
    ['acknowledged', 'QA Manager'],
]);

it('renders each page', function (string $mode, string $title, string $empty) {
    $this->withoutVite()->actingAs(uiUser('Security'))->get(route("app.temperature-deviations.{$mode}"))
        ->assertOk()->assertSee($title)->assertSee($empty);
})->with([
    ['reviewed', 'Pending Review', 'No pending review data is found'],
    ['acknowledged', 'Pending Acknowledgement', 'No pending acknowledge data is found'],
]);

it('lists only unsigned deviations with length and risk analysis', function (string $mode) {
    awaiting('WHY-OPEN');
    awaiting('WHY-SIGNED', ["is_{$mode}" => true]);
    awaiting('WHY-NOLENGTH', ['length_temperature_deviation' => null]);
    awaiting('WHY-NORISK', ['risk_analysis' => null]);

    signing($mode)->assertSee('WHY-OPEN')
        ->assertDontSee('WHY-SIGNED')->assertDontSee('WHY-NOLENGTH')->assertDontSee('WHY-NORISK');
})->with(['reviewed', 'acknowledged']);

it('shows only the user\'s location, latest date first, and searches and sorts', function () {
    $here = Location::factory()->create();
    awaiting('WHY-OLD', ['location_id' => $here->id, 'date' => '2026-12-01', 'time' => '13:45:00']);
    awaiting('WHY-NEW', ['location_id' => $here->id, 'date' => '2026-12-20', 'time' => '09:00:00']);
    awaiting('WHY-ELSEWHERE');

    signing('reviewed', 'Security', ['location_id' => $here->id])
        ->assertSeeInOrder(['WHY-NEW', 'WHY-OLD'])->assertDontSee('WHY-ELSEWHERE')
        ->call('sortBy', 'date')->assertSeeInOrder(['WHY-OLD', 'WHY-NEW'])
        ->call('sortBy', 'time')->assertSeeInOrder(['WHY-NEW', 'WHY-OLD'])
        ->set('search', '13:45')->assertSee('WHY-OLD')->assertDontSee('WHY-NEW')
        ->set('search', '2026-12-20')->assertSee('WHY-NEW')->assertDontSee('WHY-OLD');
});

it('signs one and drops it from the list', function (string $mode, string $role) {
    $record = awaiting('WHY-OPEN');

    signing($mode, $role, ['initial' => 'MGR'])->call('sign', $record->id)
        ->assertDispatched('toast', body: "Marked as {$mode} successfully")
        ->assertDontSee('WHY-OPEN');

    expect($record->refresh()->{"{$mode}_by"})->toBe('MGR 23 DEC 2026')
        ->and((bool) $record->{"is_{$mode}"})->toBeTrue();
})->with('modes');

it('tells the second signer it is already signed', function (string $mode, string $role) {
    $record = awaiting('WHY-OPEN');
    $component = signing($mode, $role);
    $record->update(["is_{$mode}" => true, "{$mode}_by" => 'ONE 22 DEC 2026']);

    $component->call('sign', $record->id)->assertDispatched('toast', message: "Already {$mode}");

    expect($record->refresh()->{"{$mode}_by"})->toBe('ONE 22 DEC 2026');
})->with('modes');

it('will not sign an unfinished deviation by a crafted id', function () {
    $record = awaiting('WHY-OPEN', ['risk_analysis' => null]);

    signing('reviewed', 'Supply Chain Manager')->call('sign', $record->id)->assertNotFound();
    expect((bool) $record->refresh()->is_reviewed)->toBeFalse();
});

it('bulk signs only pending rows inside scope and keeps earlier signatures', function () {
    $here = Location::factory()->create();
    $open = awaiting('WHY-OPEN', ['location_id' => $here->id]);
    $signed = awaiting('WHY-SIGNED', ['location_id' => $here->id, 'is_reviewed' => true, 'reviewed_by' => 'ONE 22 DEC 2026']);
    $theirs = awaiting('WHY-ELSEWHERE');
    $user = uiUser('Supply Chain Manager', ['initial' => 'MGR', 'location_id' => $here->id]);

    Livewire::actingAs($user)->test(Pending::class, ['mode' => 'reviewed'])
        ->set('selected', [(string) $open->id, (string) $signed->id])->call('signSelected')
        ->assertDispatched('toast', body: 'Selected data marked as reviewed successfully')
        ->assertSet('selected', [])
        ->set('selected', [(string) $signed->id])->call('signSelected')
        ->assertDispatched('toast', message: 'All selected records are already reviewed');

    expect($open->refresh()->reviewed_by)->toBe('MGR 23 DEC 2026')
        ->and($signed->refresh()->reviewed_by)->toBe('ONE 22 DEC 2026')
        ->and((bool) $theirs->refresh()->is_reviewed)->toBeFalse();
});

it('refuses signing by other roles', function (string $mode) {
    $record = awaiting('WHY-OPEN');

    signing($mode)->assertDontSee('Mark as')->call('sign', $record->id)->assertForbidden();
    signing($mode)->set('selected', [(string) $record->id])->call('signSelected')->assertForbidden();
})->with(['reviewed', 'acknowledged']);
