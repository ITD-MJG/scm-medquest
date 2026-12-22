<?php

use App\Livewire\TemperatureHumidities\Show;
use App\Models\Location;
use App\Models\TemperatureHumidity;
use App\Support\Temperature\SheetAccess;
use App\Support\Temperature\SheetSignoff;
use Carbon\Carbon;
use Livewire\Livewire;

function sheet(array $attributes = []): TemperatureHumidity
{
    return TemperatureHumidity::factory()->complete()->create($attributes);
}

it('hides a sheet from another location', function () {
    $here = Location::factory()->create();
    $elsewhere = sheet();

    $this->actingAs(uiUser('Security', ['location_id' => $here->id]))
        ->get(route('app.temperature-humidities.show', $elsewhere))->assertNotFound();
});

it('refuses a sign-off once the sheet leaves the user scope', function () {
    $record = sheet();
    $component = Livewire::actingAs($user = uiUser('Supply Chain Manager'))->test(Show::class, ['sheet' => $record]);
    $user->syncRoles([]);

    $component->call('review')->assertStatus(403);
    expect($record->refresh()->reviewed_by)->toBeNull();
});

it('shows the four sections and eight slots', function () {
    $record = sheet();
    $this->withoutVite()->actingAs(uiUser('Super Admin'))
        ->get(route('app.temperature-humidities.show', $record))->assertOk();

    Livewire::test(Show::class, ['sheet' => $record])
        ->assertSeeInOrder(['Date & Period', 'Reviewed & Acknowledged', 'Location & Storage Temperature Standards', 'Time Range', '02:00', '23:00'])
        ->assertSee($record->room->room_name);
});

it('signs as review with initial and Jakarta date', function () {
    $this->travelTo(Carbon::parse('2026-12-23 20:00', 'UTC')); // 24 Dec in Jakarta
    $record = sheet();

    Livewire::actingAs(uiUser('Supply Chain Manager', ['initial' => 'SCM', 'name' => 'Sari']))
        ->test(Show::class, ['sheet' => $record])
        ->call('review')
        ->assertDispatched('toast', body: 'Marked as reviewed successfully by Sari.');

    expect($record->refresh()->reviewed_by)->toBe('SCM 24 DEC 2026')->and($record->is_reviewed)->toBeTruthy();
});

it('signs as acknowledgement', function () {
    $this->travelTo(Carbon::parse('2026-12-23 03:00', 'UTC'));
    $record = sheet();

    Livewire::actingAs(uiUser('QA Manager', ['initial' => 'QAM']))->test(Show::class, ['sheet' => $record])
        ->call('acknowledge')->assertDispatched('toast');

    expect($record->refresh()->acknowledged_by)->toBe('QAM 23 DEC 2026');
});

it('keeps the first signature on a second press', function () {
    $record = sheet();

    expect(SheetSignoff::review($record, uiUser('Super Admin', ['initial' => 'ONE'])))->toBeTrue()
        ->and(SheetSignoff::review($record, uiUser('Super Admin', ['initial' => 'TWO'])))->toBeFalse()
        ->and($record->refresh()->reviewed_by)->toStartWith('ONE ');
});

it('offers signing for a freezer reading of 0', function () {
    $record = sheet(['temp_0800' => 0, 'temp_1100' => 0, 'temp_1400' => 0, 'temp_1700' => 0]);

    expect(SheetSignoff::isReadyToSign($record->refresh()))->toBeTrue();
    Livewire::actingAs(uiUser('Super Admin'))->test(Show::class, ['sheet' => $record])
        ->assertSee('Mark as Reviewed')->assertSee('Mark as Acknowledged');
});

it('refuses signing by other roles or before the four day readings', function () {
    $record = sheet();
    Livewire::actingAs(uiUser('Security', ['location_id' => $record->location_id]))->test(Show::class, ['sheet' => $record])
        ->assertDontSee('Mark as Reviewed')
        ->call('review')->assertForbidden();
    Livewire::actingAs(uiUser('Supply Chain Manager'))->test(Show::class, ['sheet' => $record])
        ->call('acknowledge')->assertForbidden();

    $partial = sheet(['temp_1400' => null]);
    Livewire::actingAs(uiUser('Super Admin'))->test(Show::class, ['sheet' => $partial])
        ->assertDontSee('Mark as Reviewed')->call('review')->call('acknowledge');

    expect($record->refresh()->reviewed_by)->toBeNull()
        ->and($partial->refresh()->reviewed_by)->toBeNull()
        ->and($partial->acknowledged_by)->toBeNull();
});

it('limits row changes to Super Admin or the day of the sheet', function () {
    $today = sheet();
    $old = sheet(['date' => now()->subDay()->toDateString()]);
    $officer = uiUser('Supply Chain Officer');

    expect(SheetAccess::canRowModify($officer, $today))->toBeTrue()
        ->and(SheetAccess::canRowModify($officer, $old))->toBeFalse()
        ->and(SheetAccess::canRowModify(uiUser('Super Admin'), $old))->toBeTrue()
        ->and(SheetAccess::canRowModify(uiUser('QA Manager'), $today))->toBeFalse();
});

it('limits form locations to the Bizpark ids in reach', function () {
    $bizpark = Location::factory()->create(['location_code' => 'BP1']);
    $other = Location::factory()->create(['location_code' => 'HO']);

    expect(SheetAccess::locationIds(uiUser('Admin')))->toBe([$bizpark->id])
        ->and(SheetAccess::locationIds(uiUser('Security', ['location_id' => $other->id])))->toBe([])
        ->and(SheetAccess::locationIds(uiUser('Security')))->toBe([]);
});
