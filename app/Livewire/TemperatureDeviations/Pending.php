<?php

namespace App\Livewire\TemperatureDeviations;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use App\Models\TemperatureDeviation;
use App\Support\Temperature\DeviationAccess;
use App\Support\Temperature\DeviationSignoff;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Pending Review (mode reviewed) and Pending Acknowledgement (mode acknowledged). */
class Pending extends Component
{
    use Toasts, WithTable;

    private const SORTABLE = ['date', 'time'];

    #[Locked]
    public string $mode = 'reviewed';

    public function mount(?string $mode = null): void
    {
        $this->mode = $mode ?? (request()->routeIs('*.acknowledged') ? 'acknowledged' : 'reviewed');
    }

    public function sign(int $id): void
    {
        $this->authorizeSigning();

        $deviation = DeviationAccess::query(auth()->user())->findOrFail($id);

        // Someone else may have signed it since the list loaded.
        if (! $deviation->{"is_{$this->mode}"} && $this->signOff($this->pending()->findOrFail($id))) {
            $this->toast('Success!', body: "Marked as {$this->mode} successfully");

            return;
        }

        $this->toast("Already {$this->mode}", 'warning');
    }

    public function signSelected(): void
    {
        $this->authorizeSigning();

        /** @var Collection<int, TemperatureDeviation> $selected */
        $selected = DeviationAccess::query(auth()->user())->whereKey($this->selected)->get();

        if ($selected->every(fn (TemperatureDeviation $deviation) => (bool) $deviation->{"is_{$this->mode}"})) {
            $this->toast("All selected records are already {$this->mode}", 'warning');

            return;
        }

        $this->pending()->whereKey($this->selected)->get()->each($this->signOff(...));

        $this->resetTable();
        $this->toast('Success!', body: "Selected data marked as {$this->mode} successfully");
    }

    public function render(): View
    {
        $title = $this->mode === 'reviewed' ? 'Pending Review' : 'Pending Acknowledgement';
        $search = "%{$this->search}%";

        $query = $this->pending()
            ->with('location', 'room', 'roomTemperature')
            ->when($this->search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query->where('date', 'like', $search)->orWhere('time', 'like', $search)
            ));

        if (in_array($this->sortColumn, self::SORTABLE, true)) {
            $query->orderBy($this->sortColumn, $this->sortOrder());
        }

        return view('livewire.temperature-deviations.pending', [
            'title' => $title,
            'deviations' => $query->orderByDesc('date')->orderByDesc('id')->paginate($this->pageSize()),
            'emptyText' => $this->mode === 'reviewed'
                ? 'No pending review data is found'
                : 'No pending acknowledge data is found',
            'canSign' => auth()->user()->hasRole($this->signer()),
            'signLabel' => $this->mode === 'reviewed' ? 'Mark as Reviewed' : 'Mark as Acknowledged',
        ])->layout('components.layouts.app', [
            'title' => $title,
            'breadcrumbs' => [['label' => 'Temperature Deviation', 'url' => route('app.temperature-deviations.index')]],
        ]);
    }

    private function pending(): Builder
    {
        return DeviationAccess::query(auth()->user())
            ->where("is_{$this->mode}", false)
            ->whereNotNull('length_temperature_deviation')
            ->whereNotNull('risk_analysis');
    }

    private function signOff(TemperatureDeviation $deviation): bool
    {
        return $this->mode === 'reviewed'
            ? DeviationSignoff::review($deviation, auth()->user())
            : DeviationSignoff::acknowledge($deviation, auth()->user());
    }

    private function signer(): string
    {
        return $this->mode === 'reviewed' ? DeviationSignoff::REVIEWER : DeviationSignoff::ACKNOWLEDGER;
    }

    private function authorizeSigning(): void
    {
        abort_unless(auth()->user()->hasRole($this->signer()), 403);
    }
}
