<?php

use App\Exports\IncomingReceiptLineImportTemplate;
use App\Filament\Resources\IncomingReceipts\Pages\CreateIncomingReceipt;
use App\Imports\IncomingReceiptLinesImport;
use App\Models\Location;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    Storage::fake('local');

    $this->location = Location::factory()->create();
    $this->officer = User::factory()->create(['location_id' => $this->location->id])
        ->assignRole('Supply Chain Officer');
    $this->actingAs($this->officer);
});

function lineImportWorkbook(array $rows): string
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

    $path = sys_get_temp_dir().'/incoming-line-import-'.uniqid().'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return $path;
}

function storeLineImportWorkbook(array $rows): string
{
    $path = 'incoming-receipt-imports/test-'.uniqid().'.xlsx';
    Storage::disk('local')->put($path, file_get_contents(lineImportWorkbook($rows)));

    return $path;
}

it('provides a template with the current line item structure', function () {
    $export = new IncomingReceiptLineImportTemplate;

    expect($export->headings())->toBe([
        'Internal Code',
        'Product Description',
        'Project Code',
        'Lot/Batch/Serial No.',
        'Expiry Date',
        'Quantity',
        'UoM',
        'Physical Packing Condition',
        'Room',
        'Locater',
        'Registration Label No.',
        'QA By',
        'Function Test Result',
        'Test By',
    ]);
});

it('downloads the import template from the line items repeater', function () {
    Excel::fake();

    Livewire::test(CreateIncomingReceipt::class)
        ->callAction(TestAction::make('downloadImportTemplate')->schemaComponent('lines'))
        ->assertHasNoActionErrors();

    Excel::assertDownloaded(
        'incoming-receipt-line-items-template.xlsx',
        fn (IncomingReceiptLineImportTemplate $export) => true,
    );
});

it('resolves imported lines from internal codes and product master data', function () {
    $productA = Product::factory()->create([
        'internal_code' => 'SKU-A',
        'description' => 'Product A Description',
        'uom' => 'BOX',
    ]);
    $productB = Product::factory()->create([
        'internal_code' => 'SKU-B',
        'description' => 'Product B Description',
        'uom' => 'PCS',
    ]);
    $room = Room::factory()->create([
        'location_id' => $this->location->id,
        'room_name' => 'Cold Room',
    ]);

    $path = storeLineImportWorkbook([
        [
            'Internal Code',
            'Product Description',
            'Project Code',
            'Lot/Batch/Serial No.',
            'Expiry Date',
            'Quantity',
            'UoM',
            'Physical Packing Condition',
            'Room',
            'Locater',
            'Registration Label No.',
            'QA By',
            'Function Test Result',
            'Test By',
        ],
        [
            'SKU-A',
            'Ignored spreadsheet description',
            'PRJ-A',
            'LOT-A',
            '2027-01-31',
            '12',
            'IGNORED',
            'Good',
            'Cold Room',
            'RACK-1',
            'LABEL-1',
            '',
            '',
            '',
        ],
        [
            'SKU-B',
            '',
            'PRJ-B',
            'LOT-B',
            '2027-02-28',
            5,
            '',
            'Good',
            '',
            '',
            '',
            '',
            '',
            '',
        ],
    ]);

    $result = (new IncomingReceiptLinesImport)->handle(
        $path,
        'local',
        $this->location->id,
        canEditQaFields: false,
    );

    expect($result['errors'])->toBe([])
        ->and($result['lines'])->toHaveCount(2)
        ->and($result['lines'][0])->toMatchArray([
            'product_id' => $productA->id,
            'internal_code' => 'SKU-A',
            'product_description' => 'Product A Description',
            'project_code' => 'PRJ-A',
            'uom' => 'BOX',
            'lot_no' => 'LOT-A',
            'expiry_date' => '2027-01-31',
            'quantity' => 12,
            'physical_packing_condition' => 'Good',
            'room_id' => $room->id,
            'locater' => 'RACK-1',
            'registration_label_no' => 'LABEL-1',
        ])
        ->and($result['lines'][1])->toMatchArray([
            'product_id' => $productB->id,
            'internal_code' => 'SKU-B',
            'product_description' => 'Product B Description',
            'project_code' => 'PRJ-B',
            'uom' => 'PCS',
            'lot_no' => 'LOT-B',
            'expiry_date' => '2027-02-28',
            'quantity' => 5,
            'room_id' => null,
        ]);
});

it('reports rows with unknown internal codes or rooms', function () {
    Room::factory()->create([
        'location_id' => $this->location->id,
        'room_name' => 'Cold Room',
    ]);

    $path = storeLineImportWorkbook([
        ['Internal Code', 'Quantity', 'Room'],
        ['UNKNOWN-SKU', '4', 'Cold Room'],
        [Product::factory()->create()->internal_code, '4', 'Missing Room'],
    ]);

    $result = (new IncomingReceiptLinesImport)->handle(
        $path,
        'local',
        $this->location->id,
        canEditQaFields: false,
    );

    expect($result['lines'])->toBe([])
        ->and($result['errors'])->toHaveCount(2)
        ->and($result['errors'][0])->toContain('Row 2')
        ->and($result['errors'][0])->toContain('UNKNOWN-SKU')
        ->and($result['errors'][1])->toContain('Row 3')
        ->and($result['errors'][1])->toContain('Missing Room');
});

it('leaves the QA By checkbox unchecked by default for QA staff', function () {
    $qaStaff = User::factory()->create(['location_id' => $this->location->id])
        ->assignRole('QA Staff');
    $this->actingAs($qaStaff);

    $component = Livewire::test(CreateIncomingReceipt::class);

    $line = collect($component->get('data.lines'))->first();

    expect($line['registration_label_qa_by'])->toBeFalse();
});

it('allows TSS users to import function test fields', function () {
    Role::firstOrCreate(['name' => 'TSS']);

    $tss = User::factory()->create(['location_id' => $this->location->id])
        ->assignRole('TSS');
    $this->actingAs($tss);

    $product = Product::factory()->create([
        'internal_code' => 'SKU-TSS',
        'description' => 'TSS Product',
        'uom' => 'PCS',
    ]);

    $path = storeLineImportWorkbook([
        ['Internal Code', 'Quantity', 'QA By', 'Function Test Result', 'Test By'],
        ['SKU-TSS', '3', 'yes', 'Pass', 'TSS Inspector'],
    ]);

    $component = Livewire::test(CreateIncomingReceipt::class)
        ->fillForm(['location_id' => $this->location->id])
        ->callAction(TestAction::make('importFromExcel')->schemaComponent('lines'), data: ['file' => [$path]])
        ->assertHasNoActionErrors();

    $imported = collect($component->get('data.lines'))->firstWhere('internal_code', 'SKU-TSS');

    expect($imported)->toMatchArray([
        'function_test_result' => 'Pass',
        'function_test_by' => 'TSS Inspector',
        'registration_label_qa_by' => false,
    ]);
});

it('imports multiple line items into the create receipt repeater', function () {
    $productA = Product::factory()->create([
        'internal_code' => 'SKU-A',
        'description' => 'Product A Description',
        'uom' => 'BOX',
    ]);
    $productB = Product::factory()->create([
        'internal_code' => 'SKU-B',
        'description' => 'Product B Description',
        'uom' => 'PCS',
    ]);
    Room::factory()->create([
        'location_id' => $this->location->id,
        'room_name' => 'Cold Room',
    ]);

    $path = storeLineImportWorkbook([
        ['Internal Code', 'Lot/Batch/Serial No.', 'Expiry Date', 'Quantity', 'Room'],
        ['SKU-A', 'LOT-A', '2027-01-31', '10', 'Cold Room'],
        ['SKU-B', 'LOT-B', '2027-02-28', '5', ''],
    ]);

    $component = Livewire::test(CreateIncomingReceipt::class)
        ->fillForm(['location_id' => $this->location->id])
        ->callAction(TestAction::make('importFromExcel')->schemaComponent('lines'), data: ['file' => [$path]])
        ->assertHasNoActionErrors();

    $imported = collect($component->get('data.lines'))->values();

    expect($imported)->toHaveCount(2)
        ->and($imported->firstWhere('internal_code', 'SKU-A'))->toMatchArray([
            'product_id' => $productA->id,
            'product_description' => 'Product A Description',
            'uom' => 'BOX',
            'lot_no' => 'LOT-A',
            'quantity' => 10,
        ])
        ->and($imported->firstWhere('internal_code', 'SKU-B'))->toMatchArray([
            'product_id' => $productB->id,
            'product_description' => 'Product B Description',
            'uom' => 'PCS',
        ]);
});
