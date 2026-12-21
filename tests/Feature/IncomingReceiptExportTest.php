<?php

use App\Exports\IncomingReceiptExport;
use App\Filament\Resources\IncomingReceiptGrifols\Pages\ListGrifolsReceipts;
use App\Filament\Resources\IncomingReceiptGrifols\Pages\ViewGrifolsReceipt;
use App\Filament\Resources\IncomingReceipts\Pages\ListIncomingReceipts;
use App\Models\Carrier;
use App\Models\Department;
use App\Models\IncomingReceipt;
use App\Models\IncomingReceiptLine;
use App\Models\Location;
use App\Models\Principal;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->location = Location::factory()->create(['location_name' => 'Central Warehouse']);
    $this->admin = User::factory()->create(['location_id' => $this->location->id])->assignRole('Super Admin');
    $this->actingAs($this->admin);
});

function exportableReceipt(Location $location, string $variant, string $receiptNo): IncomingReceipt
{
    $principal = Principal::factory()->create(['name' => 'Test Principal']);
    $carrier = Carrier::factory()->create(['name' => 'Test Carrier']);
    $department = Department::create(['code' => 'WH', 'name' => 'Warehouse', 'is_active' => true]);

    $receipt = IncomingReceipt::factory()->create([
        'location_id' => $location->id,
        'variant' => $variant,
        'receipt_no' => $receiptNo,
        'principal_id' => $principal->id,
        'carrier_id' => $carrier->id,
        'department_id' => $department->id,
        'receipt_date' => '2026-01-15',
        'incoming_type' => 'new_inventory_po',
        'product_status' => 'quarantine',
        'remark' => 'Export remark',
    ]);

    IncomingReceiptLine::factory()->create([
        'incoming_receipt_id' => $receipt->id,
        'line_no' => 1,
        'internal_code' => 'CODE-001',
        'product_description' => 'Test Product',
        'lot_no' => 'LOT-9',
        'quantity' => 12,
        'uom' => 'PCS',
    ]);

    return $receipt->load([
        'location',
        'principal',
        'carrier',
        'department',
        'lines.room',
        'lines.labeledBy',
        'lines.registrationLabelQaBy',
    ]);
}

it('exports receipt summary and product line rows', function () {
    $receipt = exportableReceipt($this->location, 'standard', 'STD/001');
    $export = new IncomingReceiptExport(new Collection([$receipt]));
    $sheets = $export->sheets();

    expect($sheets)->toHaveCount(2);

    $summaryRows = $sheets[0]->collection();
    expect($summaryRows)->toHaveCount(1)
        ->and($summaryRows->first()[0])->toBe('STD/001')
        ->and($summaryRows->first()[3])->toBe('Central Warehouse')
        ->and($summaryRows->first()[7])->toBe('Warehouse')
        ->and($summaryRows->first()[23])->toBe(1);

    $lineRows = $sheets[1]->collection();
    expect($lineRows)->toHaveCount(1)
        ->and($lineRows->first()[0])->toBe('STD/001')
        ->and($lineRows->first()[6])->toBe('CODE-001')
        ->and($lineRows->first()[7])->toBe('Test Product')
        ->and($lineRows->first()[10])->toBe('12.00');
});

it('downloads an excel file from the standard incoming receipts list', function () {
    $this->travelTo('2026-01-15 10:00:00');
    exportableReceipt($this->location, 'standard', 'STD/001');

    Excel::fake();

    Livewire::test(ListIncomingReceipts::class)
        ->callAction('export_excel')
        ->assertHasNoActionErrors();

    Excel::assertDownloaded('IncomingReceipts_'.now()->format('Ymd_His').'.xlsx', fn (IncomingReceiptExport $export) => true);
});

it('downloads an excel file from the grifols incoming receipts list', function () {
    $this->travelTo('2026-01-15 10:00:00');
    exportableReceipt($this->location, 'grifols', 'GFL/001');

    Excel::fake();

    Livewire::test(ListGrifolsReceipts::class)
        ->callAction('export_excel')
        ->assertHasNoActionErrors();

    Excel::assertDownloaded('IncomingReceiptGrifols_'.now()->format('Ymd_His').'.xlsx', fn (IncomingReceiptExport $export) => true);
});

it('downloads an individual excel file from the standard receipts table row action', function () {
    $receipt = exportableReceipt($this->location, 'standard', 'STD/001/26');

    Excel::fake();

    Livewire::test(ListIncomingReceipts::class)
        ->callAction(TestAction::make('export_excel')->table($receipt))
        ->assertHasNoActionErrors();

    Excel::assertDownloaded('IncomingReceipt_STD_001_26.xlsx', fn (IncomingReceiptExport $export) => true);
});

it('downloads an individual excel file from the grifols receipt view page', function () {
    $receipt = exportableReceipt($this->location, 'grifols', 'GFL/001/26');

    Excel::fake();

    Livewire::test(ViewGrifolsReceipt::class, ['record' => $receipt->getKey()])
        ->callAction('export_excel')
        ->assertHasNoActionErrors();

    Excel::assertDownloaded('IncomingReceiptGrifols_GFL_001_26.xlsx', fn (IncomingReceiptExport $export) => true);
});
