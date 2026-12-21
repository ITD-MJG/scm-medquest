<?php

namespace App\Exports;

use App\Models\IncomingReceipt;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class IncomingReceiptLineSheet implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Collection $records,
    ) {}

    public function title(): string
    {
        return 'Product Lines';
    }

    public function collection()
    {
        return $this->records->flatMap(function (IncomingReceipt $receipt) {
            return $receipt->lines->map(function ($line) use ($receipt): array {
                return [
                    $receipt->receipt_no,
                    $receipt->receipt_date?->format('Y-m-d'),
                    $receipt->location?->location_name,
                    $receipt->incoming_type?->label(),
                    $receipt->product_status?->label(),
                    $line->line_no,
                    $line->internal_code,
                    $line->product_description,
                    $line->lot_no,
                    $line->expiry_date?->format('Y-m-d'),
                    $line->quantity,
                    $line->uom,
                    $line->physical_packing_condition,
                    $line->room?->room_name,
                    $line->registration_label_no,
                    $line->registrationLabelQaBy?->name,
                    $line->labeledBy?->name,
                    $line->function_test_result,
                    $line->function_test_by,
                    $line->part_no,
                    $line->serial_no,
                    $line->no_of_cases,
                    $line->unit_per_case,
                    $line->labeled_correctly ? 'Yes' : 'No',
                    $line->isn_or_packing_list ? 'Yes' : 'No',
                    $line->pallet_id,
                    $line->packaging_observation,
                    $line->physical_movement_by,
                ];
            });
        })->values();
    }

    public function headings(): array
    {
        return [
            'Receipt No.',
            'Receipt Date',
            'Location',
            'Incoming Type',
            'Product Status',
            'Line No.',
            'Internal Code',
            'Product Description',
            'Lot/Batch/Serial No.',
            'Expiry Date',
            'Quantity',
            'UoM',
            'Physical Packing Condition',
            'Room',
            'Registration Label No.',
            'Registration Label QA By',
            'Labeled By',
            'Function Test Result',
            'Function Test By',
            'Part No.',
            'Serial No.',
            'No. of Cases',
            'Unit per Case',
            'Labeled Correctly',
            'ISN or Packing List',
            'Pallet ID',
            'Packaging Observation',
            'Physical Movement By',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
