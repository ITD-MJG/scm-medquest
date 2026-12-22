<?php

namespace App\Support\Temperature;

use App\Models\TemperatureDeviation;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;

class SheetCells
{
    /**
     * One slot of a sheet, for the list tables. Strict is the pending lists' rule:
     * only out-of-range readings are flagged and linked.
     *
     * @return array{time: string, temp: string, rh: string, pic: string, alert: bool, deviationUrl: ?string}
     */
    public static function for(TemperatureHumidity $sheet, string $slot, bool $strictDeviation = false): array
    {
        $temp = $sheet->{"temp_{$slot}"};
        $time = $sheet->{"time_{$slot}"};
        $standard = $sheet->roomTemperature;
        $outOfRange = $temp !== null && $standard !== null
            && ($temp < $standard->temperature_start || $temp > $standard->temperature_end);

        $deviation = null;

        if ($strictDeviation) {
            $hour = substr($slot, 0, 2);
            $deviation = $outOfRange ? $sheet->temperatureDeviations->first(
                fn (TemperatureDeviation $item) => $item->time >= "{$hour}:00:00" && $item->time <= "{$hour}:30:59"
            ) : null;
        } elseif ($temp !== null && $time) {
            $deviation = $sheet->temperatureDeviations->where('time', $time)->where('temperature_deviation', $temp)->first();
        }

        return [
            'time' => $time ? Carbon::parse($time)->format('H:i') : '-',
            'temp' => (string) ($temp ?? '-'),
            'rh' => (string) ($sheet->{"rh_{$slot}"} ?? '-'),
            'pic' => $sheet->formatPicSignature("pic_{$slot}"),
            'alert' => $outOfRange || (! $strictDeviation && $deviation !== null),
            'deviationUrl' => $deviation
                ? route('filament.dashboard.resources.temperature-deviations.view', ['record' => $deviation->id])
                : null,
        ];
    }
}
