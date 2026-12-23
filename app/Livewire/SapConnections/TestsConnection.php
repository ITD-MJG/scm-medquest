<?php

namespace App\Livewire\SapConnections;

use App\Models\SapConnection;
use App\Services\Sap\SapConnectionTester;
use Throwable;

trait TestsConnection
{
    private function testConnection(SapConnection $connection): void
    {
        try {
            $this->toast('Connection successful', 'success', app(SapConnectionTester::class)->test($connection));
        } catch (Throwable $e) {
            $this->toast('Connection failed', 'danger', $e->getMessage());
        }
    }
}
