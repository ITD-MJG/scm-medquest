<?php

namespace App\Support\Temperature;

use App\Models\TemperatureHumidity;
use App\Models\User;
use Carbon\Carbon;

class TimeWindow
{
    public static function isOpen(string $slot, User $user): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        $now = now('Asia/Jakarta')->format('H:i:s');
        $hour = substr($slot, 0, 2);

        // End is exclusive, as in the model's signature hook.
        return $now >= "{$hour}:00:00" && $now < "{$hour}:30:59";
    }

    /**
     * The current slot's reading, when outside the room standard.
     *
     * @return array{time: ?string, temperature: float}|null
     */
    public static function currentDeviation(TemperatureHumidity $sheet): ?array
    {
        $now = now('Asia/Jakarta')->format('H:i:s');
        $standard = $sheet->roomTemperature;

        foreach (TemperatureHumidity::TIME_SLOTS as $slot) {
            $hour = substr($slot, 0, 2);

            if ($now < "{$hour}:00:00" || $now > "{$hour}:30:59") {
                continue;
            }

            $temperature = $sheet->{"temp_{$slot}"};

            if ($temperature === null || $standard === null
                || ($temperature >= $standard->temperature_start && $temperature <= $standard->temperature_end)) {
                return null;
            }

            $time = $sheet->{"time_{$slot}"};

            return [
                'time' => $time ? Carbon::parse($time)->format('H:i') : null,
                'temperature' => (float) $temperature,
            ];
        }

        return null;
    }
}
