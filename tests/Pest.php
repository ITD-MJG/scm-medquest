<?php

use App\Models\Location;
use App\Models\Room;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');
uses(RefreshDatabase::class)->in('Unit/Models', 'Unit/Services', 'Unit/Mcp');

// One shared role set for tests. Scope is Unit/Services only: a Feature-scope hook runs
// before each file's own beforeEach, so the pre-existing inline Role::create() calls in
// tests/Feature/TemperatureHumidityNotificationTest.php would throw RoleAlreadyExists.
pest()->in('Unit/Services')->beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function sessionHash(User $user): string
{
    return auth()->guard('web')->hashPasswordForCookie($user->password);
}

function uiUser(?string $role = null, array $attributes = []): User
{
    $user = User::factory()->create($attributes);

    if ($role) {
        $user->assignRole(Role::findOrCreate($role));
    }

    return $user;
}

/** A Bizpark location with one room, serial number and 2..8 standard. */
function site(string $code = 'BP1', string $room = 'Cold Storage'): array
{
    $location = Location::factory()->create(['location_code' => $code]);
    $room = Room::factory()->create(['location_id' => $location->id, 'room_name' => $room]);

    return [
        'location_id' => $location->id,
        'room_id' => $room->id,
        'serial_number_id' => SerialNumber::factory()->create(['room_id' => $room->id])->id,
        'room_temperature_id' => RoomTemperature::factory()->create([
            'room_id' => $room->id, 'temperature_start' => '2', 'temperature_end' => '8',
        ])->id,
    ];
}

function security(array $site, array $attributes = [])
{
    return uiUser('Security', ['location_id' => $site['location_id'], ...$attributes]);
}

function fillForm($component, array $values)
{
    foreach ($values as $key => $value) {
        $component->set($key, $value);
    }

    return $component;
}
