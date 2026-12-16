<?php

namespace App\Jobs;

use App\Services\Sap\ProductImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * The full SAP product catalogue is thousands of rows, far beyond a web
 * request's time limit, so the Products "Pull from SAP" action runs here.
 */
class ImportSapProductsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public function handle(ProductImportService $service): void
    {
        $result = $service->importProducts();

        Log::info("SAP product import finished: {$result->created} created, {$result->updated} updated, {$result->skipped} skipped.");
    }
}
