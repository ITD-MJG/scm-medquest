<?php

namespace App\Livewire\Locations;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Location;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public Location $location;

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(ResourceIndex::ROLES), 403);
    }

    public function mount(string $record): void
    {
        $this->location = (new Location)->resolveRouteBinding($record) ?? abort(404);
    }

    public function render(): View
    {
        return view('livewire.locations.show')->layout('components.layouts.app', [
            'title' => 'View Location',
            'breadcrumbs' => [['label' => 'Locations', 'url' => route('app.locations.index')]],
        ]);
    }
}
