@props(['lines'])

<div class="max-h-[65vh] overflow-auto rounded-lg border border-gray-200 dark:border-white/10">
    <table class="w-full divide-y divide-gray-200 text-start text-sm dark:divide-white/10">
        <thead class="sticky top-0 bg-gray-50 dark:bg-gray-800">
            <tr class="text-start font-semibold text-gray-950 dark:text-white">
                <th class="px-3 py-2 text-start">#</th>
                <th class="px-3 py-2 text-start">Internal Code</th>
                <th class="px-3 py-2 text-start">Description</th>
                <th class="px-3 py-2 text-start">Lot/Batch/SN No.</th>
                <th class="px-3 py-2 text-start">Expiry Date</th>
                <th class="px-3 py-2 text-end">Qty</th>
                <th class="px-3 py-2 text-start">UoM</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
            @forelse ($lines as $line)
                <tr class="text-gray-700 dark:text-gray-300">
                    <td class="px-3 py-2">{{ $line->line_no }}</td>
                    <td class="whitespace-nowrap px-3 py-2">{{ $line->internal_code }}</td>
                    <td class="px-3 py-2">{{ $line->product_description }}</td>
                    <td class="px-3 py-2">{{ $line->lot_no }}</td>
                    <td class="whitespace-nowrap px-3 py-2">{{ $line->expiry_date ? strtoupper($line->expiry_date->format('d M Y')) : '-' }}</td>
                    <td class="px-3 py-2 text-end">{{ rtrim(rtrim(number_format((float) $line->quantity, 2), '0'), '.') }}</td>
                    <td class="px-3 py-2">{{ $line->uom }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-3 py-6 text-center text-gray-500">No product lines.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
