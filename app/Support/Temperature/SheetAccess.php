<?php

namespace App\Support\Temperature;

use App\Models\Location;
use App\Models\TemperatureHumidity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class SheetAccess
{
    private const ALL_LOCATIONS = ['Super Admin', 'Admin', 'Supply Chain Manager', 'QA Manager', 'QA Supervisor', 'QA Staff'];

    public static function query(User $user): Builder
    {
        $query = TemperatureHumidity::query();

        if ($user->hasRole(self::ALL_LOCATIONS)) {
            return $query;
        }

        return $user->location_id ? $query->where('location_id', $user->location_id) : $query->whereRaw('1 = 0');
    }

    /**
     * Locations the form offers. Empty means unrestricted.
     *
     * @return list<int>
     */
    public static function locationIds(User $user): array
    {
        $accessible = $user->hasRole(self::ALL_LOCATIONS)
            ? Location::pluck('id')->all()
            : array_filter([$user->location_id]);

        return array_values(array_intersect($accessible, Location::whereIn('location_code', ['BP1', 'BP2'])->pluck('id')->all()));
    }

    public static function canRowModify(User $user, TemperatureHumidity $sheet): bool
    {
        return $user->hasRole('Super Admin')
            || ($user->hasRole(['Supply Chain Officer', 'Security'])
                && Carbon::parse($sheet->date)->toDateString() === now()->toDateString());
    }
}
