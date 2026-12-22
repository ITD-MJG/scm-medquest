<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class UiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Keep the guards on Livewire update requests too.
        Livewire::addPersistentMiddleware([AuthenticateSession::class, EnsureAccountActive::class, EnsurePasswordChanged::class]);
    }
}
