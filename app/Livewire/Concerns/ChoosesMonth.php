<?php

namespace App\Livewire\Concerns;

use Carbon\Carbon;
use Illuminate\Validation\Rule;

/** The "This Month / Choose Month" fields of the export dialogs. */
trait ChoosesMonth
{
    private function monthRules(string $type, string $chosen): array
    {
        return [
            $type => ['required', Rule::in(['this_month', 'choose'])],
            $chosen => ["required_if:{$type},choose", 'nullable', 'date_format:Y-m'],
        ];
    }

    private function month(string $type, string $chosen): Carbon
    {
        return ($type === 'choose' ? Carbon::parse($chosen.'-01') : Carbon::now())->startOfMonth();
    }

    /** @return array{string, string} */
    private function bounds(Carbon $month): array
    {
        return [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()];
    }
}
