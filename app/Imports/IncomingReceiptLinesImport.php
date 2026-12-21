<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\Room;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class IncomingReceiptLinesImport
{
    protected const HEADER_ALIASES = [
        'internal_code' => 'internal_code',
        'product_description' => 'product_description',
        'project_code' => 'project_code',
        'lot_batch_serial_no' => 'lot_no',
        'lotbatchserial_no' => 'lot_no',
        'lot_no' => 'lot_no',
        'expiry_date' => 'expiry_date',
        'quantity' => 'quantity',
        'uom' => 'uom',
        'physical_packing_condition' => 'physical_packing_condition',
        'room' => 'room',
        'locater' => 'locater',
        'registration_label_no' => 'registration_label_no',
        'qa_by' => 'registration_label_qa_by',
        'registration_label_qa_by' => 'registration_label_qa_by',
        'function_test_result' => 'function_test_result',
        'test_by' => 'function_test_by',
        'function_test_by' => 'function_test_by',
    ];

    /**
     * @return array{lines: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    public function handle(
        string $path,
        string $disk,
        ?int $locationId,
        ?int $userId = null,
        bool $canEditQaFields = false,
        ?bool $canEditFunctionTestFields = null,
    ): array {
        $canEditFunctionTestFields ??= $canEditQaFields;

        try {
            $sheets = Excel::toArray(new self, $path, $disk);
        } catch (Throwable $exception) {
            return [
                'lines' => [],
                'errors' => ['Unable to read the Excel file: '.$exception->getMessage()],
            ];
        }

        $rows = $sheets[0] ?? [];

        if ($rows === []) {
            return [
                'lines' => [],
                'errors' => ['The Excel file is empty.'],
            ];
        }

        $headerRow = array_shift($rows);
        $headers = [];

        foreach ($headerRow as $index => $heading) {
            if (blank($heading)) {
                continue;
            }

            $key = Str::of((string) $heading)
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '_')
                ->trim('_')
                ->toString();

            if (isset(self::HEADER_ALIASES[$key])) {
                $headers[self::HEADER_ALIASES[$key]] = $index;
            }
        }

        if (! isset($headers['internal_code'])) {
            return [
                'lines' => [],
                'errors' => ['The Excel file is missing the Internal Code column.'],
            ];
        }

        $productCodes = collect($rows)
            ->map(fn (array $row): ?string => $this->stringValue($row[$headers['internal_code']] ?? null))
            ->filter()
            ->unique()
            ->values();

        $productMap = Product::query()
            ->whereIn('internal_code', $productCodes)
            ->get()
            ->keyBy(fn (Product $product): string => Str::lower($product->internal_code));

        $roomMap = Room::query()
            ->where('location_id', $locationId)
            ->get()
            ->keyBy(fn (Room $room): string => Str::lower(trim($room->room_name)));

        $lines = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            if (collect($row)->every(fn ($value): bool => blank($this->stringValue($value)))) {
                continue;
            }

            $cell = fn (string $field): mixed => isset($headers[$field]) ? $row[$headers[$field]] ?? null : null;

            $internalCode = $this->stringValue($cell('internal_code'));

            if ($internalCode === null) {
                $errors[] = "Row {$rowNumber}: Internal Code is required.";

                continue;
            }

            $product = $productMap->get(Str::lower($internalCode));

            if (! $product) {
                $errors[] = "Row {$rowNumber}: Internal Code \"{$internalCode}\" was not found.";

                continue;
            }

            $rowErrors = [];

            $quantityRaw = $cell('quantity');

            if (is_string($quantityRaw)) {
                $quantityRaw = str_replace(',', '', trim($quantityRaw));
            }

            if ($quantityRaw === null || $quantityRaw === '' || ! is_numeric($quantityRaw)) {
                $rowErrors[] = "Row {$rowNumber}: Quantity must be numeric.";
                $quantity = null;
            } else {
                $quantity = (float) $quantityRaw;
                $quantity = floor($quantity) === $quantity ? (int) $quantity : $quantity;
            }

            $expiryDate = null;
            $expiryRaw = $cell('expiry_date');

            if (! blank($expiryRaw)) {
                try {
                    $expiryDate = $this->dateValue($expiryRaw);
                } catch (Throwable) {
                    $rowErrors[] = "Row {$rowNumber}: Expiry Date is invalid.";
                }
            }

            $roomId = null;
            $roomName = $this->stringValue($cell('room'));

            if ($roomName !== null) {
                if ($locationId === null) {
                    $rowErrors[] = "Row {$rowNumber}: Select a location before importing rooms.";
                } else {
                    $room = $roomMap->get(Str::lower($roomName));

                    if (! $room) {
                        $rowErrors[] = "Row {$rowNumber}: Room \"{$roomName}\" was not found for the selected location.";
                    } else {
                        $roomId = $room->id;
                    }
                }
            }

            $uom = filled($product->uom)
                ? $product->uom
                : $this->stringValue($cell('uom'));

            if (blank($uom)) {
                $rowErrors[] = "Row {$rowNumber}: UoM is required for product \"{$internalCode}\".";
            }

            if ($rowErrors !== []) {
                array_push($errors, ...$rowErrors);

                continue;
            }

            $lines[] = [
                'product_id' => $product->id,
                'internal_code' => $product->internal_code,
                'product_description' => filled($product->description)
                    ? $product->description
                    : $this->stringValue($cell('product_description')),
                'project_code' => $this->stringValue($cell('project_code')),
                'lot_no' => $this->stringValue($cell('lot_no')),
                'expiry_date' => $expiryDate,
                'quantity' => $quantity,
                'uom' => $uom,
                'physical_packing_condition' => $this->stringValue($cell('physical_packing_condition')),
                'room_id' => $roomId,
                'locater' => $this->stringValue($cell('locater')),
                'registration_label_no' => $this->stringValue($cell('registration_label_no')),
                'registration_label_qa_by' => $canEditQaFields
                    && $this->isTruthy($this->stringValue($cell('registration_label_qa_by')))
                    && $userId !== null,
                'function_test_result' => $canEditFunctionTestFields ? $this->stringValue($cell('function_test_result')) : null,
                'function_test_by' => $canEditFunctionTestFields ? $this->stringValue($cell('function_test_by')) : null,
            ];
        }

        return [
            'lines' => $lines,
            'errors' => $errors,
        ];
    }

    protected function stringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    protected function dateValue(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
        }

        return Carbon::parse(trim((string) $value))->format('Y-m-d');
    }

    protected function isTruthy(?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        return in_array(Str::lower($value), ['1', 'true', 'yes', 'y', 'on'], true);
    }
}
