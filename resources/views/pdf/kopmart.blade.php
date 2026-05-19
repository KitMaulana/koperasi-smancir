@extends('pdf.layout')

@section('content')
<table>
    <thead>
        <tr>
            <th width="5%">No</th>
            <th width="15%">Tanggal</th>
            <th width="40%">Keterangan</th>
            <th width="13%">Debit (Masuk)</th>
            <th width="13%">Kredit (Keluar)</th>
            <th width="14%">Saldo</th>
        </tr>
    </thead>
    <tbody>
        @if($month > 0)
        <tr class="bg-light fw-bold">
            <td class="text-center">-</td>
            <td class="text-center">-</td>
            <td>SALDO AWAL (S/D BULAN SEBELUMNYA)</td>
            <td class="text-end">-</td>
            <td class="text-end">-</td>
            <td class="text-end">{{ number_format($saldoAwal, 0, ',', '.') }}</td>
        </tr>
        @endif
        @php $no = 1; @endphp
        @foreach($transactions as $trx)
        <tr>
            <td class="text-center">{{ $no++ }}</td>
            <td class="text-center">{{ date('d/m/Y', strtotime($trx->tanggal)) }}</td>
            <td>{{ $trx->keterangan }}</td>
            <td class="text-end">{{ $trx->debit > 0 ? number_format($trx->debit, 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $trx->kredit > 0 ? number_format($trx->kredit, 0, ',', '.') : '-' }}</td>
            <td class="text-end fw-bold">{{ number_format($trx->saldo, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="fw-bold bg-light">
            <td colspan="3" class="text-end">TOTAL</td>
            <td class="text-end">{{ number_format($totalDebit, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totalKredit, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totalSaldo, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>
@endsection
