<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Room;
use App\Models\RoomTemperature;
use App\Models\SerialNumber;
use App\Models\TemperatureHumidity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TemperatureHumidity>
 */
class TemperatureHumidityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'temperatureId' => Str::orderedUuid(),
            'date' => now()->format('Y-m-d'),
            'period' => now()->startOfMonth()->format('Y-m-d'),
            'location_id' => Location::factory(),
            'room_id' => Room::factory(),
            'room_temperature_id' => RoomTemperature::factory(),
            'serial_number_id' => SerialNumber::factory(),
        ];
    }

    public function complete(): static
    {
        return $this->state(fn () => collect(TemperatureHumidity::TIME_SLOTS)->flatMap(fn (string $slot) => [
            "time_{$slot}" => substr($slot, 0, 2).':00:00',
            "temp_{$slot}" => 5,
            "pic_{$slot}" => 'QA',
        ])->all());
    }
}
