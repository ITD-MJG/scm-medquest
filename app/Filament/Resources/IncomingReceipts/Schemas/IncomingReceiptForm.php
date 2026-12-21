<?php

namespace App\Filament\Resources\IncomingReceipts\Schemas;

use App\Enums\IncomingType;
use App\Enums\ProductStatus;
use App\Enums\ReceiptCategory;
use App\Enums\StorageRequirement;
use App\Exports\IncomingReceiptLineImportTemplate;
use App\Imports\IncomingReceiptLinesImport;
use App\Models\Department;
use App\Models\Product;
use App\Models\Room;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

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
                                    ->label('Measured by Device (filled by QA)')
                                    ->live()
                                    ->disabled(fn () => ! self::canEditMeasuredByDeviceFields()),
                                TextInput::make('product_temp_result')
                                    ->label('Product Temp. Result')
                                    ->numeric()
                                    ->readOnly(fn () => ! self::canEditMeasuredByDeviceFields())
                                    ->visible(fn (Get $get) => (bool) $get('measured_by_device')),
                                TextInput::make('product_temp_record_ref')
                                    ->label('Product Temp. Record Ref.')
                                    ->readOnly(fn () => ! self::canEditMeasuredByDeviceFields())
                                    ->visible(fn (Get $get) => (bool) $get('measured_by_device')),
                                Radio::make('storage_requirement')
                                    ->label('Storage Requirement')
                                    ->options(fn () => collect(StorageRequirement::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]))
                                    ->columns(2),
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

                Section::make('Remark')
                    ->schema([
                        TextInput::make('remark'),
                    ]),

                self::lineItemsRepeater(),
            ])
            ->columns(1);
    }

    protected static function canEditMeasuredByDeviceFields(): bool
    {
        return Auth::user()?->hasRole('QA Staff') ?? false;
    }

    protected static function canEditFunctionTestFields(): bool
    {
        return Auth::user()?->hasRole(['QA Staff', 'TSS']) ?? false;
    }

    protected static function lineItemsRepeater(): Repeater
    {
        $repeater = Repeater::make('lines')
            ->label('Line Items')
            ->reorderable()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => filled($state['product_description'] ?? null)
                ? (string) $state['product_description']
                : null)
            ->minItems(1)
            ->addActionLabel('Add line')
            ->schema([
                Grid::make(7)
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
                        TextInput::make('project_code')
                            ->label('Project Code'),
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
                Grid::make(3)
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
                        TextInput::make('locater')
                            ->label('Locater'),
                    ]),
                Grid::make(2)
                    ->schema([
                        Section::make('Registration Label (filled by SCM, checked by QA)')
                            ->schema([
                                TextInput::make('registration_label_no')
                                    ->label('Registration Label No.'),
                                Checkbox::make('registration_label_qa_by')
                                    ->label('QA By')
                                    ->visible(fn () => Auth::user()->hasRole('QA Staff'))
                                    ->formatStateUsing(fn ($state) => (bool) $state)
                                    ->dehydrateStateUsing(fn ($state) => $state ? Auth::id() : null),
                            ])
                            ->columns(2),
                        Section::make('Function Test (filled by TSS)')
                            ->schema([
                                TextInput::make('function_test_result')
                                    ->label('Function Test Result')
                                    ->readOnly(fn () => ! self::canEditFunctionTestFields()),
                                TextInput::make('function_test_by')
                                    ->label('Test By')
                                    ->readOnly(fn () => ! self::canEditFunctionTestFields()),
                            ])
                            ->columns(2),
                    ]),
            ]);

        $repeater->hintActions([
            Action::make('importFromExcel')
                ->label('Import from Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->schemaComponent($repeater)
                ->schema([
                    FileUpload::make('file')
                        ->label('Excel File')
                        ->disk('local')
                        ->directory('incoming-receipt-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->required(),
                ])
                ->action(function (array $data, Repeater $component, Get $get): void {
                    $path = is_array($data['file'] ?? null)
                        ? reset($data['file'])
                        : ($data['file'] ?? null);

                    if (blank($path)) {
                        Notification::make()
                            ->danger()
                            ->title('Import failed')
                            ->body('No Excel file was selected.')
                            ->send();

                        return;
                    }

                    try {
                        $result = app(IncomingReceiptLinesImport::class)->handle(
                            $path,
                            'local',
                            $get('location_id'),
                            Auth::id(),
                            Auth::user()->hasRole('QA Staff'),
                            self::canEditFunctionTestFields(),
                        );
                    } finally {
                        Storage::disk('local')->delete($path);
                    }

                    if ($result['errors'] !== []) {
                        $messages = array_slice($result['errors'], 0, 5);
                        $remaining = count($result['errors']) - count($messages);

                        if ($remaining > 0) {
                            $messages[] = "{$remaining} more error(s) not shown.";
                        }

                        Notification::make()
                            ->danger()
                            ->title('Import failed')
                            ->body(implode("\n", $messages))
                            ->persistent()
                            ->send();

                        return;
                    }

                    if ($result['lines'] === []) {
                        Notification::make()
                            ->warning()
                            ->title('No line items imported')
                            ->body('The Excel file does not contain any line item rows.')
                            ->send();

                        return;
                    }

                    $existing = collect($component->getState() ?? [])
                        ->filter(fn ($line): bool => is_array($line) && collect($line)
                            ->except(['registration_label_qa_by'])
                            ->contains(fn ($value): bool => filled($value)))
                        ->all();

                    foreach ($result['lines'] as $line) {
                        $existing[Str::uuid()->toString()] = $line;
                    }

                    $component->state($existing);

                    Notification::make()
                        ->success()
                        ->title('Line items imported')
                        ->body(count($result['lines']).' line item(s) imported from Excel.')
                        ->send();
                }),
            Action::make('downloadImportTemplate')
                ->label('Download Import Template')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->schemaComponent($repeater)
                ->action(fn () => Excel::download(
                    new IncomingReceiptLineImportTemplate,
                    'incoming-receipt-line-items-template.xlsx',
                )),
        ]);

        return $repeater;
    }
}
