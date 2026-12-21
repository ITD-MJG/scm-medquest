<?php

namespace App\Filament\Resources\IncomingReceipts\Pages;

use App\Filament\Concerns\ExportsIncomingReceipts;
use App\Filament\Resources\IncomingReceipts\IncomingReceiptResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIncomingReceipts extends ListRecords
{
    use ExportsIncomingReceipts;

    protected static string $resource = IncomingReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->exportIncomingReceiptsAction('IncomingReceipts'),
            CreateAction::make(),
        ];
    }
}
