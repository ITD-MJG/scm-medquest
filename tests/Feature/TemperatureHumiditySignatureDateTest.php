<?php

use App\Models\Location;
use App\Models\Room;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\TemperatureHumidity;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

test('signature stamps the sheet date, not the day it was entered', function () {
    // Night shift fills the next day's sheet before midnight, so the stamp must
    // follow the sheet date instead of landing a day before the record it signs.
    $this->actingAs(User::factory()->create(['initial' => 'HSI'])->assignRole('Super Admin'));

    $location = Location::factory()->create();
    $room = Room::factory()->for($location)->create();
    $serialNumber = SerialNumber::factory()->for($room)->create();
    $roomTemperature = RoomTemperature::factory()->create();

    $record = TemperatureHumidity::create([
        'temperatureId' => (string) \Illuminate\Support\Str::uuid(),
        'location_id' => $location->id,
        'room_id' => $room->id,
        'serial_number_id' => $serialNumber->id,
        'room_temperature_id' => $roomTemperature->id,
        'period' => '2025-01-15',
        'date' => '2025-01-15',
        'time_0200' => '02:05:00',
        'temp_0200' => 20.5,
        'rh_0200' => 60,
    ]);

    expect($record->pic_0200)->toBe('HSI 15 JAN 2025')
        ->and($record->pic_0200_id)->toBe(auth()->id());
});

test('every filled slot is stamped with the same sheet date', function () {
    $this->actingAs(User::factory()->create(['initial' => 'FAR'])->assignRole('Super Admin'));

    $location = Location::factory()->create();
    $room = Room::factory()->for($location)->create();
    $serialNumber = SerialNumber::factory()->for($room)->create();
    $roomTemperature = RoomTemperature::factory()->create();

    $record = TemperatureHumidity::create([
        'temperatureId' => (string) \Illuminate\Support\Str::uuid(),
        'location_id' => $location->id,
        'room_id' => $room->id,
        'serial_number_id' => $serialNumber->id,
        'room_temperature_id' => $roomTemperature->id,
        'period' => '2025-02-03',
        'date' => '2025-02-03',
        'time_0800' => '08:01:00',
        'temp_0800' => 21.0,
        'rh_0800' => 65,
        'time_2300' => '23:02:00',
        'temp_2300' => 22.0,
        'rh_2300' => 70,
    ]);

    expect($record->pic_0800)->toBe('FAR 03 FEB 2025')
        ->and($record->pic_2300)->toBe('FAR 03 FEB 2025')
        ->and($record->pic_0200)->toBeNull();
});
