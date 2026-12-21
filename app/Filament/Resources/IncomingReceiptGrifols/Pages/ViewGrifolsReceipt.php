<?php

namespace App\Filament\Resources\IncomingReceiptGrifols\Pages;

use App\Exceptions\SignOffException;
use App\Filament\Concerns\ExportsIncomingReceipts;
use App\Filament\Resources\IncomingReceiptGrifols\GrifolsReceiptResource;
use App\Services\SignOffService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;

class ViewGrifolsReceipt extends ViewRecord
{
    use ExportsIncomingReceipts;

    protected static string $resource = GrifolsReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => $this->getRecord()->signoffs()->count() === 0
                    || auth()->user()->hasRole('Super Admin')),
            $this->exportIncomingReceiptAction('IncomingReceiptGrifols'),
            Action::make('preview_pdf')
                ->label('Preview PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->modalHeading('Preview PDF')
                ->modalContent(fn (): View => view('filament.modals.pdf-preview', [
                    'url' => route('incoming-receipts-grifols.print', ['record' => $this->getRecord()]),
                ]))
                ->modalWidth('7xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
            ...$this->getSignOffActions(),
        ];
    }

    protected function getSignOffActions(): array
    {
        $service = app(SignOffService::class);

        return collect($service->stepsFor($this->getRecord()->documentType()))
            ->map(fn (array $config, string $step): Action => Action::make("sign_{$step}")
                ->label($config['label'])
                ->requiresConfirmation()
                ->visible(fn (): bool => $service->canSign($this->getRecord(), $step, auth()->user()))
                ->action(function () use ($service, $step): void {
                    try {
                        $service->record($this->getRecord(), $step);
                    } catch (SignOffException $e) {
                        Notification::make()
                            ->danger()
                            ->title($e->getMessage())
                            ->send();
                    }
                }))
            ->all();
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Receipt Identity')
                    ->schema([
                        TextEntry::make('receipt_no')->label('Receipt No.'),
                        TextEntry::make('location.location_name')->label('Location'),
                        TextEntry::make('receipt_date')->date()->label('Receipt Date'),
                        TextEntry::make('receipt_time')->label('Receipt Time'),
                        TextEntry::make('incoming_type')->badge()->label('Incoming Type'),
                        TextEntry::make('purchase_order_no')->label('Purchase Order No.'),
                        TextEntry::make('principal.name')->label('Principal / Vendor'),
                        TextEntry::make('carrier.name')->label('Carrier'),
                        TextEntry::make('shipper_address')->label('Shipper Address'),
                        TextEntry::make('disposition')
                            ->label('Disposition')
                            ->formatStateUsing(fn ($state) => $state?->label() ?? 'N/A'),
                    ])
                    ->columns(2),

                Section::make('Inspection')
                    ->schema([
                        TextEntry::make('product_status')->badge()->label('Product Status'),
                        TextEntry::make('measured_by_device')
                            ->label('Measured by Device')
                            ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
                        TextEntry::make('product_temp_result')->label('Product Temp. Result'),
                        TextEntry::make('product_temp_record_ref')->label('Product Temp. Record Ref.'),
                        TextEntry::make('storage_requirement')->label('Storage Requirement'),
                        TextEntry::make('registration_label_attached')
                            ->label('Registration Label Attached')
                            ->formatStateUsing(fn ($state) => $state === null ? '-' : ($state ? 'Yes' : 'No')),
                        TextEntry::make('duration_of_transportation_hours')
                            ->label('Duration of Transportation (hours)')
                            ->formatStateUsing(fn ($state) => $state ?? '-'),
                        TextEntry::make('remark')->label('Remark'),
                        TextEntry::make('unpacking_start_at')->label('Unpacking Start'),
                        TextEntry::make('unpacking_finish_at')->label('Unpacking Finish'),
                    ])
                    ->columns(2),

                Section::make('Line Items')
                    ->schema([
                        RepeatableEntry::make('lines')
                            ->label('')
                            ->schema([
                                TextEntry::make('internal_code')->label('Internal Code'),
                                TextEntry::make('product_description')->label('Description'),
                                TextEntry::make('lot_no')->label('Lot No.'),
                                TextEntry::make('expiry_date')->date()->label('Expiry Date'),
                                TextEntry::make('quantity')->label('Quantity'),
                                TextEntry::make('uom')->label('UoM'),
                                TextEntry::make('physical_packing_condition')->label('Packing Condition'),
                                TextEntry::make('part_no')->label('Part No.')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                                TextEntry::make('serial_no')->label('Serial No.')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                                TextEntry::make('no_of_cases')->label('No. of Cases')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                                TextEntry::make('unit_per_case')->label('Unit per Case')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                                TextEntry::make('isn_or_packing_list')
                                    ->label('ISN or Packing List')
                                    ->formatStateUsing(fn ($state) => $state === null ? '-' : ($state ? 'Yes' : 'No')),
                                TextEntry::make('labeledBy.name')
                                    ->label('Labeled by')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                                TextEntry::make('physical_movement_by')
                                    ->label('Physical Movement by')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                                TextEntry::make('labeled_correctly')
                                    ->label('Labeled Correctly')
                                    ->formatStateUsing(fn ($state) => $state === null ? '-' : ($state ? 'Yes' : 'No')),
                                TextEntry::make('pallet_id')->label('Pallet/ID')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                                TextEntry::make('packaging_observation')->label('Packaging Observation')
                                    ->formatStateUsing(fn ($state) => $state ?? '-'),
                            ])
                            ->columns(3),
                        TextEntry::make('receipt_total')
                            ->label('Receipt Total')
                            ->formatStateUsing(fn ($state) => $state ?? '-'),
                    ])
                    ->columnSpanFull(),

                Section::make('Sign-offs')
                    ->schema([
                        RepeatableEntry::make('signoffs')
                            ->label('')
                            ->schema([
                                TextEntry::make('step')->label('Step'),
                                TextEntry::make('signer_name')->label('Signed by'),
                                TextEntry::make('signed_at')->dateTime()->label('Signed at'),
                            ])
                            ->columns(3)
                            ->visible(fn ($record): bool => $record->signoffs()->exists()),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
