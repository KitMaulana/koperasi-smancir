@extends('pdf.layout')

@section('content')
@if($selectedAccount)
<table style="width: 100%; border: none; margin-bottom: 12px; font-size: 11px;">
    <tr>
        <td style="border: none; width: 100px; font-weight: bold; color: #555;">Kode Akun</td>
        <td style="border: none;">: <strong>{{ $selectedAccount->code }}</strong></td>
        <td style="border: none; width: 100px; font-weight: bold; color: #555;">Tipe Akun</td>
        <td style="border: none;">: {{ ucfirst($selectedAccount->type) }}</td>
    </tr>
    <tr>
        <td style="border: none; font-weight: bold; color: #555;">Nama Akun</td>
        <td style="border: none;">: <strong>{{ $selectedAccount->name }}</strong></td>
        <td style="border: none; font-weight: bold; color: #555;">Saldo Normal</td>
        <td style="border: none;">: {{ ucfirst($selectedAccount->normal_balance) }}</td>
    </tr>
</table>

@php
    $runningBalance = $openingBalance;
    $totalDebit = 0;
    $totalCredit = 0;
    // PDF mengirim rowsPerTable supaya tabel panjang dipecah; Excel tetap satu tabel.
    $tables = isset($rowsPerTable) && count($details) > 0 ? $details->chunk($rowsPerTable) : [$details];
@endphp

@foreach($tables as $rows)
<table style="width: 100%; border-collapse: collapse; font-size: 10px; {{ $loop->last ? '' : 'margin-bottom: 0; page-break-after: auto;' }}">
    <thead>
        <tr>
            <th width="12%" style="background: #f2f2f2; border: 1px solid #ccc; padding: 5px; text-align: center;">TANGGAL</th>
            <th width="35%" style="background: #f2f2f2; border: 1px solid #ccc; padding: 5px; text-align: center;">KETERANGAN</th>
            <th width="13%" style="background: #f2f2f2; border: 1px solid #ccc; padding: 5px; text-align: center;">REF</th>
            <th width="13%" style="background: #f2f2f2; border: 1px solid #ccc; padding: 5px; text-align: center;">DEBIT (Rp)</th>
            <th width="13%" style="background: #f2f2f2; border: 1px solid #ccc; padding: 5px; text-align: center;">KREDIT (Rp)</th>
            <th width="14%" style="background: #f2f2f2; border: 1px solid #ccc; padding: 5px; text-align: center;">SALDO (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @if($loop->first && $openingBalance > 0)
        <tr style="background: #f9f9f9; font-weight: bold;">
            <td style="border: 1px solid #ccc; padding: 4px; text-align: center;">-</td>
            <td style="border: 1px solid #ccc; padding: 4px;">SALDO AWAL</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: center;">-</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: right;">-</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: right;">-</td>
            <td style="border: 1px solid #ccc; padding: 4px; text-align: right;">{{ number_format($openingBalance, 0, ',', '.') }}</td>
        </tr>
        @endif

        @forelse($rows as $detail)
            @php
                $totalDebit += $detail->debit;
                $totalCredit += $detail->credit;
                if ($selectedAccount->normal_balance == 'debit') {
                    $runningBalance += ($detail->debit - $detail->credit);
                } else {
                    $runningBalance += ($detail->credit - $detail->debit);
                }
            @endphp
            <tr>
                <td style="border: 1px solid #ccc; padding: 4px; text-align: center;">{{ date('d-m-Y', strtotime($detail->transaction_date)) }}</td>
                <td style="border: 1px solid #ccc; padding: 4px;">{{ $detail->journal ? $detail->journal->description : '-' }}</td>
                <td style="border: 1px solid #ccc; padding: 4px; text-align: center; color: #666;">{{ $detail->journal ? $detail->journal->reference_code : '-' }}</td>
                <td style="border: 1px solid #ccc; padding: 4px; text-align: right; {{ $detail->debit > 0 ? 'color: #198754;' : '' }}">{{ $detail->debit > 0 ? number_format($detail->debit, 0, ',', '.') : '-' }}</td>
                <td style="border: 1px solid #ccc; padding: 4px; text-align: right; {{ $detail->credit > 0 ? 'color: #dc3545;' : '' }}">{{ $detail->credit > 0 ? number_format($detail->credit, 0, ',', '.') : '-' }}</td>
                <td style="border: 1px solid #ccc; padding: 4px; text-align: right; font-weight: bold; background: #f9f9f9;">{{ number_format($runningBalance, 0, ',', '.') }}</td>
            </tr>
        @empty
            @if($openingBalance == 0)
            <tr>
                <td colspan="6" style="border: 1px solid #ccc; padding: 10px; text-align: center; color: #888; font-style: italic;">Tidak ada mutasi transaksi pada akun ini.</td>
            </tr>
            @endif
        @endforelse

        @if($loop->last && count($details) > 0)
        <tr style="background: #e8e8e8; font-weight: bold;">
            <td colspan="3" style="border: 1px solid #ccc; padding: 5px; text-align: right;">Total Mutasi</td>
            <td style="border: 1px solid #ccc; padding: 5px; text-align: right; color: #198754;">{{ number_format($totalDebit, 0, ',', '.') }}</td>
            <td style="border: 1px solid #ccc; padding: 5px; text-align: right; color: #dc3545;">{{ number_format($totalCredit, 0, ',', '.') }}</td>
            <td style="border: 1px solid #ccc; padding: 5px; text-align: right;">{{ number_format($runningBalance, 0, ',', '.') }}</td>
        </tr>
        @endif
    </tbody>
</table>
@endforeach
@else
    <p style="text-align: center; color: #888;">Silakan pilih akun untuk melihat buku besar.</p>
@endif
@endsection
