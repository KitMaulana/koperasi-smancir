@extends('pdf.layout', ['title' => 'BUKU BESAR', 'subtitle' => $selectedAccount ? $selectedAccount->code . ' - ' . $selectedAccount->name : 'Semua Akun'])

@section('content')
@if($selectedAccount)
<table>
    <thead>
        <tr>
            <th width="15%">TANGGAL</th>
            <th>KETERANGAN</th>
            <th width="15%">DEBIT (Rp)</th>
            <th width="15%">KREDIT (Rp)</th>
            <th width="20%">SALDO AKHIR (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr class="bg-light">
            <td class="text-center">-</td>
            <td class="fw-bold">SALDO AWAL</td>
            <td class="text-end">-</td>
            <td class="text-end">-</td>
            <td class="text-end fw-bold">{{ number_format($openingBalance, 0, ',', '.') }}</td>
        </tr>
        @php $runningBalance = $openingBalance; @endphp
        @foreach($details as $detail)
            @php
                if ($selectedAccount->normal_balance == 'debit') {
                    $runningBalance += ($detail->debit - $detail->credit);
                } else {
                    $runningBalance += ($detail->credit - $detail->debit);
                }
            @endphp
            <tr>
                <td class="text-center">{{ date('d-m-Y', strtotime($detail->transaction_date)) }}</td>
                <td>{{ $detail->journal->description }}</td>
                <td class="text-end text-success">{{ $detail->debit > 0 ? number_format($detail->debit, 0, ',', '.') : '-' }}</td>
                <td class="text-end text-danger">{{ $detail->credit > 0 ? number_format($detail->credit, 0, ',', '.') : '-' }}</td>
                <td class="text-end fw-bold">{{ number_format($runningBalance, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@else
    <p class="text-center">Silakan pilih akun untuk melihat buku besar.</p>
@endif
@endsection
