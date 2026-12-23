<?php

namespace App\Livewire\SapConnections;

use App\Livewire\Concerns\Toasts;
use App\Livewire\MasterData\ResourceIndex;
use App\Models\SapConnection;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use TestsConnection, Toasts;

    #[Locked]
    public SapConnection $connection;

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole(ResourceIndex::ROLES), 403);
    }

    public function mount(string $record): void
    {
        $this->connection = SapConnection::findOrFail($record);
    }

    public function test(): void
    {
        $this->testConnection($this->connection);
    }

    public function render(): View
    {
        return view('livewire.sap-connections.show')->layout('components.layouts.app', [
            'title' => 'View SAP Connection',
            'breadcrumbs' => [['label' => 'SAP Connections', 'url' => route('app.sap-connections.index')]],
        ]);
    }
}
