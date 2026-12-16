@props(['lines'])

{{-- Inline styles on purpose: the admin panel loads only Filament's own stylesheet, so Tailwind utilities that Filament's views don't use are not available here. --}}
@php
    $border = '1px solid rgba(128, 128, 128, 0.3)';
    $th = "padding: 0.5rem 0.75rem; text-align: left; font-weight: 600; white-space: nowrap; border-bottom: {$border}; background: rgba(128, 128, 128, 0.12); position: sticky; top: 0;";
    $td = "padding: 0.5rem 0.75rem; vertical-align: top; border-bottom: {$border};";
@endphp

<div style="max-height: 65vh; overflow: auto; border: {{ $border }}; border-radius: 0.5rem;">
    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
        <thead>
            <tr>
                <th style="{{ $th }}">#</th>
                <th style="{{ $th }}">Internal Code</th>
                <th style="{{ $th }}">Description</th>
                <th style="{{ $th }}">Lot/Batch/SN No.</th>
                <th style="{{ $th }}">Expiry Date</th>
                <th style="{{ $th }} text-align: right;">Qty</th>
                <th style="{{ $th }}">UoM</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lines as $line)
                <tr>
                    <td style="{{ $td }}">{{ $line->line_no }}</td>
                    <td style="{{ $td }} white-space: nowrap;">{{ $line->internal_code }}</td>
                    <td style="{{ $td }}">{{ $line->product_description }}</td>
                    <td style="{{ $td }}">{{ $line->lot_no }}</td>
                    <td style="{{ $td }} white-space: nowrap;">{{ $line->expiry_date ? strtoupper($line->expiry_date->format('d M Y')) : '-' }}</td>
                    <td style="{{ $td }} text-align: right;">{{ rtrim(rtrim(number_format((float) $line->quantity, 2), '0'), '.') }}</td>
                    <td style="{{ $td }}">{{ $line->uom }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="{{ $td }} text-align: center; opacity: 0.7; padding: 1.5rem;">No product lines.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
