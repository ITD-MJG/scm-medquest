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

class IncomingReceiptSummarySheet implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Collection $records,
    ) {}

    public function title(): string
    {
        return 'Receipts';
    }

    public function collection()
    {
        return $this->records->map(function (IncomingReceipt $receipt): array {
            return [
                $receipt->receipt_no,
                $receipt->receipt_date?->format('Y-m-d'),
                $receipt->receipt_time,
                $receipt->location?->location_name,
                $receipt->incoming_type?->label(),
                $receipt->product_status?->label(),
                $receipt->category?->label(),
                $receipt->department?->name,
                $receipt->purchase_order_no,
                $receipt->principal?->name,
                $receipt->carrier?->name,
                $receipt->awb_delivery_doc_no,
                $receipt->shipper_address,
                $receipt->storage_requirement?->label(),
                $receipt->measured_by_device ? 'Yes' : 'No',
                $receipt->product_temp_result,
                $receipt->product_temp_record_ref,
                $receipt->registration_label_attached ? 'Yes' : 'No',
                $receipt->unpacking_start_at?->format('Y-m-d H:i'),
                $receipt->unpacking_finish_at?->format('Y-m-d H:i'),
                $receipt->duration_of_transportation_hours,
                $receipt->disposition?->label(),
                $receipt->remark,
                $receipt->lines->count(),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Receipt No.',
            'Receipt Date',
            'Receipt Time',
            'Location',
            'Incoming Type',
            'Product Status',
            'Category',
            'Department',
            'Purchase Order No.',
            'Principal / Vendor',
            'Carrier',
            'AWB/Delivery Doc No.',
            'Shipper Address',
            'Storage Requirement',
            'Measured by Device',
            'Product Temp. Result',
            'Product Temp. Record Ref.',
            'Registration Label Attached',
            'Unpacking Start',
            'Unpacking Finish',
            'Duration of Transportation (Hours)',
            'Disposition',
            'Remark',
            'Products',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
