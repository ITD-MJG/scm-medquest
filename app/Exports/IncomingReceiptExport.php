<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class IncomingReceiptExport implements WithMultipleSheets
{
    public function __construct(
        protected Collection $records,
    ) {}

    public function sheets(): array
    {
        return [
            new IncomingReceiptSummarySheet($this->records),
            new IncomingReceiptLineSheet($this->records),
        ];
    }
}
