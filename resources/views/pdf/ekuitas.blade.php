@extends('pdf.layout', ['title' => 'LAPORAN PERUBAHAN EKUITAS', 'subtitle' => \App\Support\PeriodeLaporan::berjalan($selectedYear, $selectedMonth ?? null)])

@section('content')
<table style="width: 100%;">
    <thead>
        <tr>
            <th>KETERANGAN</th>
            <th width="30%">NOMINAL (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr class="bg-light fw-bold">
            <td>MODAL AWAL (Ketua &amp; Anggota)</td>
            <td class="text-end">{{ number_format($modalAwal, 0, ',', '.') }}</td>
        </tr>
        
        <tr><td colspan="2" style="height: 10px;"></td></tr>
        
        <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">PENAMBAHAN / PENGURANGAN MODAL</td></tr>
        @foreach($ekuitasBalances as $eku)
        <tr>
            <td class="ps-4">{{ $eku['name'] }}</td>
            <td class="text-end">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
        </tr>
        @endforeach
        <tr>
            <td class="ps-4">Sisa Hasil Usaha (SHU) Berjalan</td>
            <td class="text-end {{ $shu >= 0 ? 'text-success' : 'text-danger' }}">
                {{ number_format($shu, 0, ',', '.') }}
            </td>
        </tr>
        
        <tr class="fw-bold bg-light">
            <td>TOTAL PERUBAHAN MODAL</td>
            <td class="text-end">{{ number_format($penambahanModal + $shu, 0, ',', '.') }}</td>
        </tr>
    </tbody>
    <tfoot>
        <tr style="background-color: #eee; font-size: 14px;">
            <td class="fw-bold">MODAL AKHIR PER {{ strtoupper(\App\Support\PeriodeLaporan::akhir($selectedYear, $selectedMonth ?? null)) }}</td>
            <td class="text-end fw-bold text-primary">
                {{ number_format($modalAkhir, 0, ',', '.') }}
            </td>
        </tr>
    </tfoot>
</table>
@endsection
