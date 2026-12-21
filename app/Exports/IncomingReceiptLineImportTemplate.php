<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class IncomingReceiptLineImportTemplate implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function collection()
    {
        return collect();
    }

    public function headings(): array
    {
        return [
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
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Line Items';
    }
}
