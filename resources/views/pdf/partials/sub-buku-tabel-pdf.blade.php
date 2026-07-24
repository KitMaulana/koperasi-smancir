{{-- Partial: Tabel Sub Buku Besar Pembantu untuk PDF --}}
{{-- Variables: $entries, $judul --}}

<table style="width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 8px;">
    <thead>
        <tr>
            <th rowspan="2" style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 12%;">TANGGAL</th>
            <th rowspan="2" style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 28%;">KETERANGAN</th>
            <th rowspan="2" style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 10%;">REF</th>
            <th rowspan="2" style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 14%;">DEBIT (Rp)</th>
            <th rowspan="2" style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 14%;">KREDIT (Rp)</th>
            <th colspan="2" style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 22%;">SALDO (Rp)</th>
        </tr>
        <tr>
            <th style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 11%;">DEBIT</th>
            <th style="background: #f2f2f2; border: 1px solid #ccc; padding: 4px; text-align: center; width: 11%;">KREDIT</th>
        </tr>
    </thead>
    <tbody>
        @php
            $runningBalance = 0;
            $runningDebit = 0;
            $runningCredit = 0;
        @endphp

        @forelse($entries as $entry)
            @php
                $runningBalance += $entry['debit'] - $entry['credit'];

                if ($runningBalance < 0) {
                    $runningCredit = abs($runningBalance);
                    $runningDebit = 0;
                } elseif ($runningBalance > 0) {
                    $runningDebit = $runningBalance;
                    $runningCredit = 0;
                } else {
                    $runningDebit = 0;
                    $runningCredit = 0;
                }
            @endphp
            <tr>
                <td style="border: 1px solid #ccc; padding: 3px; text-align: center;">{{ date('d-m-Y', strtotime($entry['tanggal'])) }}</td>
                <td style="border: 1px solid #ccc; padding: 3px;">{{ $entry['keterangan'] }}</td>
                <td style="border: 1px solid #ccc; padding: 3px; text-align: center; color: #888;">{{ $entry['ref'] }}</td>
                <td style="border: 1px solid #ccc; padding: 3px; text-align: right; {{ $entry['debit'] > 0 ? 'color: #198754;' : '' }}">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 0, ',', '.') : '-' }}</td>
                <td style="border: 1px solid #ccc; padding: 3px; text-align: right; {{ $entry['credit'] > 0 ? 'color: #dc3545;' : '' }}">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 0, ',', '.') : '-' }}</td>
                <td style="border: 1px solid #ccc; padding: 3px; text-align: right; font-weight: bold; background: #f9f9f9;">{{ $runningDebit > 0 ? number_format($runningDebit, 0, ',', '.') : '-' }}</td>
                <td style="border: 1px solid #ccc; padding: 3px; text-align: right; font-weight: bold; background: #f9f9f9;">{{ $runningCredit > 0 ? number_format($runningCredit, 0, ',', '.') : '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="border: 1px solid #ccc; padding: 8px; text-align: center; color: #999; font-style: italic;">
                    Belum ada transaksi {{ $judul }}.
                </td>
            </tr>
        @endforelse

        @if($entries->count() > 0)
        <tr style="background: #e8e8e8; font-weight: bold;">
            <td colspan="3" style="border: 1px solid #ccc; padding: 4px; text-align: right;">Total</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: right; color: #198754;">{{ number_format($entries->sum('debit'), 0, ',', '.') }}</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: right; color: #dc3545;">{{ number_format($entries->sum('credit'), 0, ',', '.') }}</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: right; background: #f9f9f9;">{{ $runningDebit > 0 ? number_format($runningDebit, 0, ',', '.') : '-' }}</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: right; background: #f9f9f9;">{{ $runningCredit > 0 ? number_format($runningCredit, 0, ',', '.') : '-' }}</td>
        </tr>
        @endif
    </tbody>
</table>
