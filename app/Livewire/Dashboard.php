<?php

namespace App\Livewire;

use App\Models\TemperatureDeviation;
use App\Models\TemperatureHumidity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class Dashboard extends Component
{
    private const MESSAGES = [
        'Careful readings keep every product safe.',
        'Right temperature, right time, every time.',
        'Small checks today prevent big losses tomorrow.',
        'Your attention to detail protects the cold chain.',
    ];

    // Roles that see every location; the two lists differ today.
    private const HUMIDITY_ALL_LOCATIONS = ['Super Admin', 'Admin', 'Supply Chain Manager', 'QA Manager', 'QA Staff'];

    private const DEVIATION_ALL_LOCATIONS = [...self::HUMIDITY_ALL_LOCATIONS, 'QA Supervisor'];

    public string $message = '';

    public string $emoji = '';

    public function mount(): void
    {
        $this->message = self::MESSAGES[array_rand(self::MESSAGES)];

        $hour = now('Asia/Jakarta')->hour;
        $this->emoji = match (true) {
            $hour >= 5 && $hour < 12 => '🌅',
            $hour >= 12 && $hour < 18 => '☀️',
            default => '🌙',
        };
    }

    public function render(): View
    {
        $humidities = fn (): Builder => $this->scoped(TemperatureHumidity::query(), self::HUMIDITY_ALL_LOCATIONS);
        $deviations = fn (): Builder => $this->scoped(TemperatureDeviation::query(), self::DEVIATION_ALL_LOCATIONS);
        $analysed = fn (): Builder => $deviations()->whereNotNull('length_temperature_deviation')->whereNotNull('risk_analysis');

        return view('livewire.dashboard', [
            'humidityStats' => [
                'total' => $humidities()->whereMonth('date', now()->month)->count(),
                'review' => $humidities()->complete()->where('is_reviewed', false)->count(),
                'acknowledge' => $humidities()->complete()->where('is_acknowledged', false)->count(),
            ],
            'deviationStats' => [
                'total' => $deviations()->whereMonth('date', now()->month)->count(),
                'review' => $analysed()->where('is_reviewed', false)->count(),
                'acknowledge' => $analysed()->where('is_acknowledged', false)->count(),
            ],
            'recentHumidities' => $humidities()->with('location', 'room')->latest('date')->latest('id')->limit(8)->get(),
            'recentDeviations' => $deviations()->with('location', 'room')->latest('date')->latest('id')->limit(8)->get(),
        ])->layout('components.layouts.app', ['title' => 'Dashboard']);
    }

    /**
     * @param  list<string>  $allLocationRoles
     */
    private function scoped(Builder $query, array $allLocationRoles): Builder
    {
        $user = auth()->user();

        if ($user->hasRole($allLocationRoles)) {
            return $query;
        }

        return $user->location_id ? $query->where('location_id', $user->location_id) : $query->whereRaw('1 = 0');
    }
}
