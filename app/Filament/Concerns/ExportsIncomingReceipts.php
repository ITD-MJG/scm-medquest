<?php

namespace App\Filament\Concerns;

use App\Exports\IncomingReceiptExport;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

trait ExportsIncomingReceipts
{
    protected function exportIncomingReceiptsAction(string $filenamePrefix): Action
    {
        return Action::make('export_excel')
            ->label('Export to Excel')
            ->icon('heroicon-o-document-arrow-down')
            ->color('success')
            ->action(function () use ($filenamePrefix) {
                $records = $this->getTableQueryForExport()
                    ->with([
                        'location',
                        'principal',
                        'carrier',
                        'department',
                        'lines.room',
                        'lines.labeledBy',
                        'lines.registrationLabelQaBy',
                    ])
                    ->get();

                if ($records->isEmpty()) {
                    Notification::make()
                        ->warning()
                        ->title('No data is found')
                        ->send();

                    return null;
                }

                return IncomingReceiptExport::download(
                    $records,
                    $filenamePrefix.'_'.now()->format('Ymd_His').'.xlsx',
                );
            });
    }

    protected function exportIncomingReceiptAction(string $filenamePrefix): Action
    {
        return Action::make('export_excel')
            ->label('Export to Excel')
            ->icon('heroicon-o-document-arrow-down')
            ->color('success')
            ->action(function () use ($filenamePrefix) {
                $record = $this->getRecord();

                return IncomingReceiptExport::download(
                    $record->newCollection([$record]),
                    IncomingReceiptExport::filename($filenamePrefix, $record),
                );
            });
    }
}
