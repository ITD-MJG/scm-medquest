<?php

namespace App\Livewire\TemperatureHumidities;

use App\Livewire\Concerns\Toasts;
use App\Models\TemperatureHumidity;
use App\Support\Temperature\SheetAccess;
use App\Support\Temperature\SheetSignoff;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use Toasts;

    #[Locked]
    public int $sheetId;

    public function mount($sheet): void
    {
        $this->sheetId = (int) ($sheet instanceof Model ? $sheet->getKey() : $sheet);
        $this->sheet();
    }

    public function review(): void
    {
        $this->sign(SheetSignoff::REVIEWERS, SheetSignoff::review(...), 'reviewed');
    }

    public function acknowledge(): void
    {
        $this->sign(SheetSignoff::ACKNOWLEDGERS, SheetSignoff::acknowledge(...), 'acknowledged');
    }

    public function render(): View
    {
        $sheet = $this->sheet();
        $user = auth()->user();
        $signable = $this->signable($sheet);

        return view('livewire.temperature-humidities.show', [
            'sheet' => $sheet,
            'canEdit' => $user->hasRole(['Super Admin', 'Supply Chain Officer', 'Security']),
            'deviation' => $sheet->temperatureDeviations()->first(),
            'canReview' => $signable && ! $sheet->is_reviewed && $user->hasRole(SheetSignoff::REVIEWERS),
            'canAcknowledge' => $signable && $user->hasRole(SheetSignoff::ACKNOWLEDGERS),
        ])->layout('components.layouts.app', [
            'title' => 'View Temperature & Humidity',
            'breadcrumbs' => [['label' => 'Temperature & Humidity', 'url' => route('app.temperature-humidities.index')]],
        ]);
    }

    private function sheet(): TemperatureHumidity
    {
        return SheetAccess::query(auth()->user())
            ->with('location', 'room', 'serialNumber', 'roomTemperature')
            ->findOrFail($this->sheetId);
    }

    private function signable(TemperatureHumidity $sheet): bool
    {
        return ! $sheet->is_acknowledged && SheetSignoff::isReadyToSign($sheet);
    }

    private function sign(array $roles, callable $sign, string $verb): void
    {
        abort_unless(auth()->user()->hasRole($roles), 403);

        $sheet = $this->sheet();

        if ($this->signable($sheet) && $sign($sheet, auth()->user())) {
            $this->toast('Success!', body: "Marked as {$verb} successfully by ".auth()->user()->name.'.');
        }
    }
}
