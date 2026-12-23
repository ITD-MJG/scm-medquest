<?php

namespace App\Livewire\Rooms;

use App\Livewire\MasterData\ResourceIndex;
use App\Models\Room;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public Room $room;

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(ResourceIndex::ROLES), 403);
    }

    public function mount(string $record): void
    {
        $this->room = (new Room)->resolveRouteBinding($record) ?? abort(404);
    }

    public function render(): View
    {
        return view('livewire.rooms.show')->layout('components.layouts.app', [
            'title' => 'View Room',
            'breadcrumbs' => [['label' => 'Rooms', 'url' => route('app.rooms.index')]],
        ]);
    }
}
