<?php

namespace App\Livewire\TemperatureDeviations;

use App\Livewire\Concerns\Toasts;
use App\Models\TemperatureDeviation;
use App\Support\Temperature\DeviationAccess;
use App\Support\Temperature\DeviationSignoff;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use Toasts;

    #[Locked]
    public int $deviationId;

    public function mount($deviation): void
    {
        $this->deviationId = (int) ($deviation instanceof Model ? $deviation->getKey() : $deviation);
        $this->deviation();
    }

    public function review(): void
    {
        $this->sign(DeviationSignoff::REVIEWER, DeviationSignoff::review(...), 'reviewed');
    }

    public function acknowledge(): void
    {
        $this->sign(DeviationSignoff::ACKNOWLEDGER, DeviationSignoff::acknowledge(...), 'acknowledged');
    }

    public function render(): View
    {
        $deviation = $this->deviation();
        $user = auth()->user();
        $signable = $this->signable($deviation);

        return view('livewire.temperature-deviations.show', [
            'deviation' => $deviation,
            'canReview' => $signable && ! $deviation->is_reviewed && $user->hasRole(DeviationSignoff::REVIEWER),
            'canAcknowledge' => $signable && $user->hasRole(DeviationSignoff::ACKNOWLEDGER),
        ])->layout('components.layouts.app', [
            'title' => 'View Temperature Deviation',
            'breadcrumbs' => [['label' => 'Temperature Deviation', 'url' => route('app.temperature-deviations.index')]],
        ]);
    }

    private function deviation(): TemperatureDeviation
    {
        return DeviationAccess::query(auth()->user())
            ->with('location', 'room', 'serialNumber', 'roomTemperature')
            ->findOrFail($this->deviationId);
    }

    private function signable(TemperatureDeviation $deviation): bool
    {
        return ! $deviation->is_acknowledged && DeviationSignoff::isReadyToSign($deviation);
    }

    private function sign(string $role, callable $sign, string $verb): void
    {
        abort_unless(auth()->user()->hasRole($role), 403);

        $deviation = $this->deviation();

        if ($deviation->{"is_{$verb}"}) {
            $this->toast("Already {$verb}", 'warning');

            return;
        }

        if ($this->signable($deviation) && $sign($deviation, auth()->user())) {
            $this->toast('Success!', body: "Marked as {$verb} successfully by {$role}.");
        }
    }
}
