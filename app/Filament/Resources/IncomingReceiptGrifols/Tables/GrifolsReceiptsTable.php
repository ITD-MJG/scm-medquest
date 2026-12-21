<?php

namespace App\Filament\Resources\IncomingReceiptGrifols\Tables;

use App\Enums\IncomingType;
use App\Enums\ProductStatus;
use App\Exports\IncomingReceiptExport;
use App\Models\IncomingReceipt;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GrifolsReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->header(view('filament.tables.top-bottom-pagination-tables', [
                'table' => $table,
            ]))
            ->modifyQueryUsing(fn ($query) => $query->orderByDesc('created_at'))
            ->columns([
                TextColumn::make('receipt_no')
                    ->label('Receipt No.')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('location.location_name')
                    ->label('Location')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('receipt_date')
                    ->label('Receipt Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('incoming_type')
                    ->label('Incoming Type')
                    ->badge(),
                TextColumn::make('product_status')
                    ->label('Product Status')
                    ->badge(),
                TextColumn::make('disposition')
                    ->label('Disposition')
                    ->badge()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('incoming_type')
                    ->label('Incoming Type')
                    ->options(collect(IncomingType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                SelectFilter::make('product_status')
                    ->label('Product Status')
                    ->options(collect(ProductStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('export_excel')
                    ->label('Export to Excel')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->action(fn (IncomingReceipt $record) => IncomingReceiptExport::download(
                        $record->newCollection([$record]),
                        IncomingReceiptExport::filename('IncomingReceiptGrifols', $record),
                    )),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
