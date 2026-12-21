<?php

namespace App\Exports;

use App\Models\IncomingReceipt;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class IncomingReceiptExport implements WithMultipleSheets
{
    public function __construct(
        protected Collection $records,
    ) {}

    public static function download(Collection $records, string $filename): BinaryFileResponse
    {
        $records->loadMissing([
            'location',
            'principal',
            'carrier',
            'department',
            'lines.room',
            'lines.labeledBy',
            'lines.registrationLabelQaBy',
        ]);

        return Excel::download(new self($records), $filename);
    }

    public static function filename(string $prefix, IncomingReceipt $receipt): string
    {
        $receiptNo = preg_replace('/[^A-Za-z0-9\-_]/', '_', $receipt->receipt_no);

        return "{$prefix}_{$receiptNo}.xlsx";
    }

    public function sheets(): array
    {
        return [
            new IncomingReceiptSummarySheet($this->records),
            new IncomingReceiptLineSheet($this->records),
        ];
    }
}
