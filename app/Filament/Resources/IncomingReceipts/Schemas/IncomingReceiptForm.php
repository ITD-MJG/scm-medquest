<?php

namespace App\Filament\Resources\IncomingReceipts\Schemas;

use App\Enums\IncomingType;
use App\Enums\ProductStatus;
use App\Enums\ReceiptCategory;
use App\Enums\StorageRequirement;
use App\Models\Department;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use Filament\Actions\Action;
use Illuminate\Support\Arr;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class IncomingReceiptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        Section::make('Receipt Information')
                            ->schema([
                                TextInput::make('receipt_no')
                                    ->label('Receipt No.')
                                    ->hidden()
                                    ->dehydrated(false),
                                DatePicker::make('receipt_date')
                                    ->label('Receipt Date')
                                    ->required(),
                                TimePicker::make('receipt_time')
                                    ->label('Receipt Time')
                                    ->hoursStep(1)
                                    ->minutesStep(1)
                                    ->seconds(false)
                                    ->format('H:i'),
                                Select::make('incoming_type')
                                    ->label('Incoming Type')
                                    ->options(fn () => collect(IncomingType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))
                                    ->native(false)
                                    ->required(),
                                Radio::make('category')
                                    ->label('Category')
                                    ->options(fn () => collect(ReceiptCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))
                                    ->columns(2),
                                Select::make('department_id')
                                    ->label('Department')
                                    ->options(fn () => Department::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                    ->searchable()
                                    ->preload(),
                                TextInput::make('purchase_order_no')
                                    ->label('Purchase Order No.')
                                    ->numeric(),
                            ])
                            ->columns(2),
                        Section::make('Shipment Information')
                            ->schema([
                                Select::make('location_id')
                                    ->label('Location')
                                    ->relationship('location', 'location_name')
                                    ->live()
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                TextInput::make('awb_delivery_doc_no')
                                    ->label('AWB/Delivery Doc No.')
                                    ->maxLength(255),
                                Select::make('principal_id')
                                    ->label('Principal / Vendor')
                                    ->relationship('principal', 'name')
                                    ->searchable()
                                    ->preload(),
                                Select::make('carrier_id')
                                    ->label('Carrier')
                                    ->relationship('carrier', 'name')
                                    ->searchable()
                                    ->preload(),
                                TextInput::make('shipper_address')
                                    ->label('Shipper Address')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ]),

                Grid::make(2)
                    ->schema([
                        Section::make('Inspection')
                            ->schema([
                                Radio::make('product_status')
                                    ->label('Product Status')
                                    ->options(ProductStatus::class)
                                    ->columns(2)
                                    ->required(),
                                Toggle::make('measured_by_device')
                                    ->label('Measured by Device')
                                    ->live(),
                                TextInput::make('product_temp_result')
                                    ->label('Product Temp. Result')
                                    ->numeric()
                                    ->visible(fn (Get $get) => (bool) $get('measured_by_device')),
                                TextInput::make('product_temp_record_ref')
                                    ->label('Product Temp. Record Ref.')
                                    ->visible(fn (Get $get) => (bool) $get('measured_by_device')),
                                Radio::make('storage_requirement')
                                    ->label('Storage Requirement')
                                    ->options(fn () => collect(StorageRequirement::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]))
                                    ->columns(2),
                                TextInput::make('remark'),
                            ])
                            ->columns(2),

                        Section::make('Unpacking')
                            ->schema([
                                TimePicker::make('unpacking_start_at')
                                    ->label('Unpacking Start')
                                    ->columnSpanFull()
                                    ->hoursStep(1)
                                    ->minutesStep(1)
                                    ->seconds(false)
                                    ->format('H:i'),
                                TimePicker::make('unpacking_finish_at')
                                    ->label('Unpacking Finish')
                                    ->columnSpanFull()
                                    ->hoursStep(1)
                                    ->minutesStep(1)
                                    ->seconds(false)
                                    ->format('H:i'),
                                Placeholder::make('unpacking_note')
                                    ->label(false)
                                    ->columnSpanFull()
                                    ->content(new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500 dark:text-gray-400">For critical temperature products, max 15 minutes per coli</p>')),
                            ])
                            ->columns(2),
                    ]),

                Repeater::make('lines')
                    ->label('Line Items')
                    ->reorderable()
                    ->minItems(1)
                    ->addActionLabel('Add line')
                    ->extraItemActions([
                        Action::make('registrationLabel')
                            ->label('Registration Label')
                            ->icon('heroicon-o-pencil-square')
                            ->fillForm(fn (Repeater $component, array $arguments) => Arr::only(
                                $component->getRawItemState($arguments['item']),
                                ['registration_label_no', 'registration_label_qa_by'],
                            ))
                            ->form([
                                TextInput::make('registration_label_no')
                                    ->label('Registration Label No.'),
                                Select::make('registration_label_qa_by')
                                    ->label('QA By')
                                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                                    ->searchable(),
                            ])
                            ->action(function (array $data, Repeater $component, array $arguments): void {
                                $state = $component->getState();
                                $state[$arguments['item']] = array_merge($state[$arguments['item']] ?? [], $data);
                                $component->state($state);
                            }),
                        Action::make('functionTest')
                            ->label('Function Test')
                            ->icon('heroicon-o-beaker')
                            ->fillForm(fn (Repeater $component, array $arguments) => Arr::only(
                                $component->getRawItemState($arguments['item']),
                                ['function_test_result', 'function_test_by'],
                            ))
                            ->form([
                                TextInput::make('function_test_result')
                                    ->label('Function Test Result'),
                                TextInput::make('function_test_by')
                                    ->label('Test By'),
                            ])
                            ->action(function (array $data, Repeater $component, array $arguments): void {
                                $state = $component->getState();
                                $state[$arguments['item']] = array_merge($state[$arguments['item']] ?? [], $data);
                                $component->state($state);
                            }),
                    ])
                    ->schema([
                        Grid::make(6)
                            ->schema([
                                Hidden::make('product_id')
                                    ->required(),
                                TextInput::make('internal_code')
                                    ->label('Internal Code')
                                    ->required()
                                    ->rule('exists:products,internal_code')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, $set) {
                                        $product = filled($state)
                                            ? Product::query()->where('internal_code', $state)->first()
                                            : null;

                                        $set('product_id', $product?->id);
                                        $set('product_description', $product?->description);
                                        $set('uom', $product?->uom);
                                    }),
                                TextInput::make('product_description')
                                    ->label('Product Description')
                                    ->readOnly(),
                                TextInput::make('lot_no')
                                    ->label('Lot/Batch/Serial No.'),
                                DatePicker::make('expiry_date')
                                    ->label('Expiry Date'),
                                TextInput::make('quantity')
                                    ->label('Quantity')
                                    ->numeric()
                                    ->required(),
                                TextInput::make('uom')
                                    ->label('UoM')
                                    ->required()
                                    ->readOnly(),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('physical_packing_condition')
                                    ->label('Physical Packing Condition'),
                                Select::make('room_id')
                                    ->label('Room')
                                    ->options(fn (Get $get) => Room::query()
                                        ->where('location_id', $get('../../location_id'))
                                        ->orderBy('room_name')
                                        ->pluck('room_name', 'id'))
                                    ->searchable(),
                            ]),
                    ]),
            ])
            ->columns(1);
    }
}
