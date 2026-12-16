<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Jobs\ImportSapProductsJob;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListProduct extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pull_from_sap')
                ->label('Pull from SAP')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalDescription('Import products and principals from the active SAP HANA connection. Existing manual products are kept unless forced.')
                ->action(function (): void {
                    if (! config('sap.enabled')) {
                        Notification::make()
                            ->warning()
                            ->title('SAP import is disabled')
                            ->body('Set SAP_IMPORT_ENABLED=true to pull from SAP.')
                            ->send();

                        return;
                    }

                    ImportSapProductsJob::dispatch();

                    Notification::make()
                        ->info()
                        ->title('SAP import started')
                        ->body('Products are importing in the background and may take a few minutes. Refresh this page to see them.')
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
