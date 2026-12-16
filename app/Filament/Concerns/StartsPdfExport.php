<?php

namespace App\Filament\Concerns;

use App\Filament\Widgets\PdfExportStatus;
use App\Jobs\ExportTemperaturePdf;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * For list pages that export PDFs in the background: queues the job and
 * mounts the widget that offers the download when it finishes.
 */
trait StartsPdfExport
{
    protected function getHeaderWidgets(): array
    {
        return [PdfExportStatus::class];
    }

    /** @param array<int, int|string> $ids */
    protected function startPdfExport(string $type, array $ids): void
    {
        $token = (string) Str::uuid();

        ExportTemperaturePdf::dispatch($token, $type, $ids, auth()->id());

        $this->dispatch('pdf-export-started', token: $token);

        Notification::make()
            ->info()
            ->title('Export started')
            ->body('Your PDF is being generated in the background. A download dialog will appear when it is ready.')
            ->send();
    }
}
