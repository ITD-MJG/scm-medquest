<?php

namespace App\Livewire\TemperatureHumidities;

use App\Livewire\Concerns\Toasts;
use App\Livewire\Concerns\WithTable;
use App\Models\TemperatureHumidity;
use App\Support\Temperature\SheetAccess;
use App\Support\Temperature\SheetSignoff;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Pending Review (mode reviewed) and Pending Acknowledgement (mode acknowledged). */
class Pending extends Component
{
    use Toasts, WithTable;

    #[Locked]
    public string $mode = 'reviewed';

    public function mount(?string $mode = null): void
    {
        $this->mode = $mode ?? (request()->routeIs('*.acknowledged') ? 'acknowledged' : 'reviewed');
    }

    public function sign(int $id): void
    {
        $this->authorizeSigning();

        $sheet = SheetAccess::query(auth()->user())->findOrFail($id);

        // Someone else may have signed it since the list loaded.
        if (! $sheet->{"is_{$this->mode}"} && $this->signOff($this->pending()->findOrFail($id))) {
            $this->toast('Success!', body: "Marked as {$this->mode} successfully by ".auth()->user()->name.'.');

            return;
        }

        $this->toast("Already {$this->mode}", 'warning');
    }

    public function signSelected(): void
    {
        $this->authorizeSigning();

        /** @var Collection<int, TemperatureHumidity> $selected */
        $selected = SheetAccess::query(auth()->user())->whereKey($this->selected)->get();

        if ($selected->every(fn (TemperatureHumidity $sheet) => (bool) $sheet->{"is_{$this->mode}"})) {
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

        $sheets = $this->pending()
            ->with('location', 'room', 'serialNumber', 'temperatureDeviations', 'roomTemperature')
            ->when($this->search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query->where('date', 'like', $search)->orWhere('period', 'like', $search)
            ))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate($this->pageSize());

        return view('livewire.temperature-humidities.pending', [
            'title' => $title,
            'sheets' => $sheets,
            'emptyText' => $this->mode === 'reviewed'
                ? 'No pending review data is found'
                : 'No pending acknowledged data is found',
            'canSign' => auth()->user()->hasRole($this->signers()),
            'signLabel' => $this->mode === 'reviewed' ? 'Mark as Reviewed' : 'Mark as Acknowledged',
        ])->layout('components.layouts.app', [
            'title' => $title,
            'breadcrumbs' => [['label' => 'Temperature & Humidity', 'url' => route('app.temperature-humidities.index')]],
        ]);
    }

    private function pending(): Builder
    {
        $query = SheetAccess::query(auth()->user())->where("is_{$this->mode}", false);

        if ($this->mode === 'reviewed') {
            return $query->complete();
        }

        // Acknowledgement does not require the PICs.
        foreach (TemperatureHumidity::TIME_SLOTS as $slot) {
            $query->whereNotNull("time_{$slot}")->whereNotNull("temp_{$slot}");
        }

        return $query;
    }

    private function signOff(TemperatureHumidity $sheet): bool
    {
        return $this->mode === 'reviewed'
            ? SheetSignoff::review($sheet, auth()->user())
            : SheetSignoff::acknowledge($sheet, auth()->user());
    }

    /** @return list<string> */
    private function signers(): array
    {
        return $this->mode === 'reviewed' ? SheetSignoff::REVIEWERS : SheetSignoff::ACKNOWLEDGERS;
    }

    private function authorizeSigning(): void
    {
        abort_unless(auth()->user()->hasRole($this->signers()), 403);
    }
}
