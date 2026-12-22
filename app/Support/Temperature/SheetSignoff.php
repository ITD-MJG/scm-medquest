<?php

namespace App\Support\Temperature;

use App\Models\TemperatureHumidity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SheetSignoff
{
    public const REVIEWERS = ['Super Admin', 'Supply Chain Manager'];

    public const ACKNOWLEDGERS = ['Super Admin', 'QA Manager'];

    public static function isReadyToSign(TemperatureHumidity $sheet): bool
    {
        foreach (['0800', '1100', '1400', '1700'] as $slot) {
            // Not loose: a freezer can read 0.
            if ($sheet->{"time_{$slot}"} === null || $sheet->{"temp_{$slot}"} === null) {
                return false;
            }
        }

        return true;
    }

    public static function review(TemperatureHumidity $sheet, User $user): bool
    {
        return self::sign($sheet, $user, 'reviewed');
    }

    public static function acknowledge(TemperatureHumidity $sheet, User $user): bool
    {
        return self::sign($sheet, $user, 'acknowledged');
    }

    private static function sign(TemperatureHumidity $sheet, User $user, string $kind): bool
    {
        return DB::transaction(function () use ($sheet, $user, $kind) {
            $fresh = TemperatureHumidity::whereKey($sheet->getKey())->lockForUpdate()->firstOrFail();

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
