@extends('pdf.layout', ['title' => 'SISA HASIL USAHA (SHU)', 'subtitle' => \App\Support\PeriodeLaporan::berjalan($selectedYear, $selectedMonth ?? null)])

@section('content')
<table style="width: 100%;">
    <thead>
        <tr>
            <th>KETERANGAN</th>
            <th width="30%">NOMINAL (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">PENDAPATAN</td></tr>
        @foreach($pendapatanBalances as $pen)
        <tr>
            <td>{{ $pen['name'] }}</td>
            <td class="text-end">{{ number_format($pen['saldo'], 0, ',', '.') }}</td>
        </tr>
        @endforeach
        <tr class="bg-light fw-bold">
            <td>TOTAL PENDAPATAN</td>
            <td class="text-end">{{ number_format($totalPendapatan, 0, ',', '.') }}</td>
        </tr>
        
        <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">BEBAN / BIAYA</td></tr>
        @foreach($bebanBalances as $beb)
        <tr>
            <td>{{ $beb['name'] }}</td>
            <td class="text-end">{{ number_format($beb['saldo'], 0, ',', '.') }}</td>
        </tr>
        @endforeach
        <tr class="bg-light fw-bold">
            <td>TOTAL BEBAN</td>
            <td class="text-end">{{ number_format($totalBeban, 0, ',', '.') }}</td>
        </tr>
    </tbody>
    <tfoot>
        <tr style="background-color: #eee; font-size: 14px;">
            <td class="fw-bold">SISA HASIL USAHA (SHU)</td>
            <td class="text-end fw-bold {{ $shu >= 0 ? '' : 'text-danger' }}">
                {{ number_format($shu, 0, ',', '.') }}
            </td>
        </tr>
    </tfoot>
</table>
@endsection
