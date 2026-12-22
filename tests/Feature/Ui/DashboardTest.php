<?php

use App\Livewire\Dashboard;
use App\Models\Location;
use App\Models\TemperatureDeviation;
use App\Models\TemperatureHumidity;
use Livewire\Livewire;

function humidity(array $attributes = [], bool $complete = false): TemperatureHumidity
{
    $factory = TemperatureHumidity::factory();

    return ($complete ? $factory->complete() : $factory)->create($attributes);
}

function deviation(array $attributes = []): TemperatureDeviation
{
    return TemperatureDeviation::factory()->create(['risk_analysis' => 'low', ...$attributes]);
}

it('counts temperature and humidity like the old widget', function () {
    humidity(complete: true);
    humidity(['date' => now()->subYear()], complete: true);                 // same month, older year
    humidity(['date' => now()->subMonthNoOverflow(), 'is_reviewed' => true], complete: true);
    humidity(['is_acknowledged' => true], complete: true);
    humidity();                                                            // incomplete

    Livewire::actingAs(uiUser('Super Admin'))->test(Dashboard::class)
        ->assertViewHas('humidityStats', ['total' => 4, 'review' => 3, 'acknowledge' => 3]);
});

it('counts deviations like the old widget', function () {
    deviation();
    deviation(['is_reviewed' => true]);
    deviation(['is_acknowledged' => true, 'date' => now()->subMonthNoOverflow()]);
    deviation(['risk_analysis' => null]);
    deviation(['length_temperature_deviation' => null]);

    Livewire::actingAs(uiUser('Super Admin'))->test(Dashboard::class)
        ->assertViewHas('deviationStats', ['total' => 4, 'review' => 2, 'acknowledge' => 2]);
});

it('scopes by location and role like the old widgets', function (?string $role, bool $humidityAll, bool $deviationAll) {
    [$mine, $other] = Location::factory()->count(2)->create();
    foreach ([$mine, $other] as $location) {
        humidity(['location_id' => $location->id]);
        deviation(['location_id' => $location->id]);
    }

    Livewire::actingAs(uiUser($role, ['location_id' => $mine->id]))->test(Dashboard::class)
        ->assertViewHas('humidityStats', fn (array $stats) => $stats['total'] === ($humidityAll ? 2 : 1))
        ->assertViewHas('recentHumidities', fn ($rows) => $rows->count() === ($humidityAll ? 2 : 1))
        ->assertViewHas('deviationStats', fn (array $stats) => $stats['total'] === ($deviationAll ? 2 : 1))
        ->assertViewHas('recentDeviations', fn ($rows) => $rows->count() === ($deviationAll ? 2 : 1));
})->with([
    ['Super Admin', true, true],
    ['Admin', true, true],
    ['Supply Chain Manager', true, true],
    ['QA Manager', true, true],
    ['QA Staff', true, true],
    ['QA Supervisor', false, true],
    ['Security', false, false],
]);

it('shows nothing to a user without a location', function () {
    humidity();
    deviation();

    Livewire::actingAs(uiUser('Security'))->test(Dashboard::class)
        ->assertViewHas('humidityStats', ['total' => 0, 'review' => 0, 'acknowledge' => 0])
        ->assertViewHas('recentHumidities', fn ($rows) => $rows->isEmpty())
        ->assertViewHas('recentDeviations', fn ($rows) => $rows->isEmpty());
});

it('lists the 8 newest records', function () {
    $old = humidity(['date' => now()->subDays(20)]);
    foreach (range(1, 7) as $day) {
        humidity(['date' => now()->subDays($day)]);
    }
    $first = humidity(['date' => now()]);
    $second = humidity(['date' => now()]);

    Livewire::actingAs(uiUser('Super Admin'))->test(Dashboard::class)
        ->assertViewHas('recentHumidities', fn ($rows) => $rows->count() === 8
            && $rows->take(2)->pluck('id')->all() === [$second->id, $first->id]
            && ! $rows->contains($old));
});

it('renders the dashboard page', function () {
    $record = humidity();

    $this->withoutVite()->actingAs(uiUser('Super Admin', ['name' => 'Budi']))->get(route('app.dashboard'))
        ->assertOk()
        ->assertSee('Welcome back, Budi')
        ->assertSee('Total Data (this month)')
        ->assertSee(route('filament.dashboard.resources.temperature-humidities.view', $record));
});
