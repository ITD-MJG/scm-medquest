<?php

namespace App\Support\Temperature;

use App\Models\TemperatureDeviation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DeviationAccess
{
    public static function query(User $user): Builder
    {
        $query = TemperatureDeviation::query();

        if ($user->hasRole(SheetAccess::ALL_LOCATIONS)) {
            return $query;
        }

        return $user->location_id ? $query->where('location_id', $user->location_id) : $query->whereRaw('1 = 0');
    }
}
