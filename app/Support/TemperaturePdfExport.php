<?php

namespace App\Support;

use App\Models\TemperatureDeviation;
use App\Models\TemperatureHumidity;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Renders the bulk Temperature & Humidity / Temperature Deviation PDFs.
 */
class TemperaturePdfExport
{
    public const HUMIDITY = 'humidity';

    public const DEVIATION = 'deviation';

    /**
     * @param  array<int, int|string>  $ids
     * @return array{filename: string, pdf: string}|null null when no records match
     */
    public static function render(string $type, array $ids): ?array
    {
        return $type === self::HUMIDITY ? self::humidity($ids) : self::deviation($ids);
    }

    private static function humidity(array $ids): ?array
    {
        $records = TemperatureHumidity::whereIn('id', $ids)
            ->with(['location', 'room', 'serialNumber', 'roomTemperature', 'temperatureDeviations'])
            ->get();

        if ($records->isEmpty()) {
            return null;
        }

        $first = $records->first();
        $filename = self::filename('TemperatureHumidity', $records, Carbon::parse($first->period));

        $html = view('print.temperature-humidity', [
            'tempHumidity' => $records,
            'groupedTempHumidity' => $records->groupBy('room_id'),
        ])->render();

        $pdf = BrowserPdf::fromHtml($html)
            ->format('A4')
            ->margins(20, 3, 3, 3)
            ->landscape()
            ->showBackground()
            ->showBrowserHeaderAndFooter()
            ->headerHtml(view('print.headers.temperature-humidity-repeating')->render())
            ->pdf();

        return ['filename' => $filename, 'pdf' => $pdf];
    }

    private static function deviation(array $ids): ?array
    {
        $records = TemperatureDeviation::whereIn('id', $ids)
            ->with(['location', 'room', 'serialNumber', 'roomTemperature'])
            ->get();

        if ($records->isEmpty()) {
            return null;
        }

        $first = $records->first();
        $filename = self::filename('TemperatureDeviations', $records, Carbon::parse($first->date));

        $html = view('print.temperature-deviation', [
            'temperatureDeviations' => $records,
            'groupedDeviations' => $records->groupBy('room_id'),
        ])->render();

        $pdf = BrowserPdf::fromHtml($html)
            ->format('A4')
            ->margins(20, 3, 3, 3)
            ->landscape()
            ->scale(0.80)
            ->showBackground()
            ->showBrowserHeaderAndFooter()
            ->headerHtml(view('print.headers.temperature-deviation-repeating')->render())
            ->pdf();

        return ['filename' => $filename, 'pdf' => $pdf];
    }

    private static function filename(string $prefix, $records, Carbon $periodDate): string
    {
        $first = $records->first();
        $location = strtoupper(Str::slug($first->location->location_name, '_'));
        $period = strtoupper($periodDate->format('MY'));

        if ($records->pluck('room_id')->unique()->count() === 1) {
            $room = strtoupper(Str::slug($first->room->room_name, '_'));

            return "{$prefix}_{$location}_{$room}_{$period}.pdf";
        }

        return "{$prefix}_{$location}_{$period}.pdf";
    }
}
