<?php

namespace App\Support\Temperature;

use App\Models\TemperatureDeviation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeviationSignoff
{
    public const REVIEWER = 'Supply Chain Manager';

    public const ACKNOWLEDGER = 'QA Manager';

    public static function isReadyToSign(TemperatureDeviation $deviation): bool
    {
        return filled($deviation->length_temperature_deviation) && filled($deviation->risk_analysis);
    }

    public static function review(TemperatureDeviation $deviation, User $user): bool
    {
        return self::sign($deviation, $user, 'reviewed');
    }

    public static function acknowledge(TemperatureDeviation $deviation, User $user): bool
    {
        return self::sign($deviation, $user, 'acknowledged');
    }

    private static function sign(TemperatureDeviation $deviation, User $user, string $kind): bool
    {
        return DB::transaction(function () use ($deviation, $user, $kind) {
            $fresh = TemperatureDeviation::whereKey($deviation->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->{"is_{$kind}"}) {
                return false;
            }

            $fresh->update([
                "is_{$kind}" => true,
                "{$kind}_by" => $user->initial.' '.strtoupper(now('Asia/Jakarta')->format('d M Y')),
                "{$kind}_at" => now('Asia/Jakarta'),
            ]);

            return true;
        });
    }
}
