<?php

namespace App\Filament\Resources\IncomingReceipts\Tables;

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
use Illuminate\Contracts\View\View;

class IncomingReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->header(view('filament.tables.top-bottom-pagination-tables', [
                'table' => $table,
            ]))
            ->defaultSort('receipt_no', 'desc')
            ->columns([
                TextColumn::make('receipt_no')
                    ->label('Receipt No.')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('awb_delivery_doc_no')
                    ->label('AWB/Delivery Doc No.')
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
                TextColumn::make('lines_count')
                    ->label('Products')
                    ->counts('lines')
                    ->sortable()
                    ->alignCenter()
                    ->color('primary')
                    ->action(
                        Action::make('viewLines')
                            ->modalHeading(fn (IncomingReceipt $record): string => "Products - {$record->receipt_no}")
                            ->modalContent(fn (IncomingReceipt $record): View => view('filament.modals.receipt-lines', [
                                'lines' => $record->lines()->orderBy('line_no')->get(),
                            ]))
                            ->modalWidth('5xl')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Close'),
                    ),
                TextColumn::make('incoming_type')
                    ->label('Incoming Type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label()),
                TextColumn::make('product_status')
                    ->label('Product Status')
                    ->badge(),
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
                Action::make('preview_pdf')
                    ->label('Preview PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->modalHeading('Preview PDF')
                    ->modalContent(fn (IncomingReceipt $record): View => view('filament.modals.pdf-preview', [
                        'url' => route('incoming-receipts.print', ['record' => $record]),
                    ]))
                    ->modalWidth('7xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('export_excel')
                    ->label('Export to Excel')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->action(fn (IncomingReceipt $record) => IncomingReceiptExport::download(
                        $record->newCollection([$record]),
                        IncomingReceiptExport::filename('IncomingReceipt', $record),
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
