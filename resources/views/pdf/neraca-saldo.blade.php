@extends('pdf.layout', ['title' => 'NERACA SALDO (TRIAL BALANCE)', 'subtitle' => $subtitle ?? ('Periode: ' . ($periodLabel ?? ('Tahun ' . $selectedYear)))])

@section('content')
<table>
    <thead>
        <tr>
            <th width="15%">KODE AKUN</th>
            <th>NAMA AKUN</th>
            <th width="20%">DEBIT (Rp)</th>
            <th width="20%">KREDIT (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($accountBalances as $acc)
        <tr>
            <td class="text-center">{{ $acc['code'] }}</td>
            <td>{{ $acc['name'] }}</td>
            <td class="text-end text-success">{{ $acc['saldo_debit'] > 0 ? number_format($acc['saldo_debit'], 0, ',', '.') : '-' }}</td>
            <td class="text-end text-danger">{{ $acc['saldo_kredit'] > 0 ? number_format($acc['saldo_kredit'], 0, ',', '.') : '-' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="4" class="text-center" style="padding: 15px; color: #777;">Belum ada data neraca saldo pada periode ini.</td>
        </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="bg-light fw-bold" style="font-size: 13px;">
            <td colspan="2" class="text-center">TOTAL</td>
            <td class="text-end">{{ number_format($totalDebit, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totalKredit, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>
@if($totalDebit != $totalKredit && ($totalDebit > 0 || $totalKredit > 0))
    <div style="color: red; font-weight: bold; border: 1px solid red; padding: 10px; text-align: center; margin-top: 15px;">
        PERINGATAN: NERACA SALDO TIDAK SEIMBANG!
    </div>
@endif
@endsection

