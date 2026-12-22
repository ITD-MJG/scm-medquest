<?php

use App\Providers\AppServiceProvider;
use App\Providers\CacheOptimizationServiceProvider;
use App\Providers\Filament\DashboardPanelProvider;
use App\Providers\UiServiceProvider;

return [
    AppServiceProvider::class,
    UiServiceProvider::class,
    CacheOptimizationServiceProvider::class,
    DashboardPanelProvider::class,
];
