@extends('pdf.layout', ['title' => 'NERACA KOMPARATIF', 'subtitle' => 'Per ' . \App\Support\PeriodeLaporan::akhir($selectedYear, $selectedMonth ?? null) . ' dan ' . \App\Support\PeriodeLaporan::akhir($yearCompare, $selectedMonth ?? null)])

@section('content')
<style>
    .tbl-komparatif { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .tbl-komparatif th { background-color: #333; color: #fff; border: 1px solid #999; padding: 6px 8px; text-align: center; font-size: 10px; }
    .tbl-komparatif td { border: 1px solid #ddd; padding: 5px 8px; font-size: 10px; }
    .tbl-komparatif .text-end { text-align: right; }
    .tbl-komparatif .text-center { text-align: center; }
    .tbl-komparatif .fw-bold { font-weight: bold; }
    .tbl-komparatif .group-header { background-color: #e8e8e8; font-weight: bold; font-size: 11px; }
    .tbl-komparatif .sub-header { background-color: #f5f5f5; font-weight: bold; font-style: italic; font-size: 9px; color: #555; }
    .tbl-komparatif .sub-total { background-color: #f0f0f0; font-weight: bold; }
    .tbl-komparatif .grand-total { background-color: #333; color: #fff; font-weight: bold; font-size: 11px; }
    .tbl-komparatif .section-total { background-color: #ddd; font-weight: bold; }
    .text-up { color: #2e7d32; }
    .text-down { color: #c62828; }
</style>

<table class="tbl-komparatif">
    <thead>
        <tr>
            <th style="width: 35%; text-align: left;">Keterangan</th>
            <th style="width: 16%;">Tahun {{ $selectedYear }} (Rp)</th>
            <th style="width: 16%;">Tahun {{ $yearCompare }} (Rp)</th>
            <th style="width: 16%;">Naik / (Turun) Rp</th>
            <th style="width: 7%;">%</th>
        </tr>
    </thead>
    <tbody>

        {{-- ASET --}}
        <tr class="group-header">
            <td colspan="5">ASET</td>
        </tr>

        {{-- Aset Lancar --}}
        <tr class="sub-header">
            <td colspan="5" style="padding-left: 16px;">Aset Lancar</td>
        </tr>
        @foreach($komparatifAsetLancar as $row)
        <tr>
            <td style="padding-left: 28px;">{{ $row['name'] }}</td>
            <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
            <td class="text-end {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">
                {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
            </td>
            <td class="text-center {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($row['persen'], 1) }}%</td>
        </tr>
        @endforeach
        <tr class="sub-total">
            <td style="padding-left: 16px;">Sub Total Aset Lancar</td>
            <td class="text-end">{{ number_format($subTotalAsetLancar['berjalan'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($subTotalAsetLancar['pembanding'], 0, ',', '.') }}</td>
            <td class="text-end {{ $subTotalAsetLancar['selisih'] >= 0 ? 'text-up' : 'text-down' }}">
                {{ $subTotalAsetLancar['selisih'] < 0 ? '(' . number_format(abs($subTotalAsetLancar['selisih']), 0, ',', '.') . ')' : number_format($subTotalAsetLancar['selisih'], 0, ',', '.') }}
            </td>
            <td class="text-center {{ $subTotalAsetLancar['selisih'] >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($subTotalAsetLancar['persen'], 1) }}%</td>
        </tr>

        {{-- Aset Tetap --}}
        <tr class="sub-header">
            <td colspan="5" style="padding-left: 16px;">Aset Tetap</td>
        </tr>
        @foreach($komparatifAsetTetap as $row)
        <tr>
            <td style="padding-left: 28px;">{{ $row['name'] }}</td>
            <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
            <td class="text-end {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">
                {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
            </td>
            <td class="text-center {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($row['persen'], 1) }}%</td>
        </tr>
        @endforeach
        <tr class="sub-total">
            <td style="padding-left: 16px;">Sub Total Aset Tetap</td>
            <td class="text-end">{{ number_format($subTotalAsetTetap['berjalan'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($subTotalAsetTetap['pembanding'], 0, ',', '.') }}</td>
            <td class="text-end {{ $subTotalAsetTetap['selisih'] >= 0 ? 'text-up' : 'text-down' }}">
                {{ $subTotalAsetTetap['selisih'] < 0 ? '(' . number_format(abs($subTotalAsetTetap['selisih']), 0, ',', '.') . ')' : number_format($subTotalAsetTetap['selisih'], 0, ',', '.') }}
            </td>
            <td class="text-center {{ $subTotalAsetTetap['selisih'] >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($subTotalAsetTetap['persen'], 1) }}%</td>
        </tr>

        {{-- TOTAL ASET --}}
        <tr class="section-total">
            <td>TOTAL ASET</td>
            <td class="text-end">{{ number_format($totalAsetBerjalan, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totalAsetPembanding, 0, ',', '.') }}</td>
            <td class="text-end {{ $totalAsetSelisih >= 0 ? 'text-up' : 'text-down' }}">
                {{ $totalAsetSelisih < 0 ? '(' . number_format(abs($totalAsetSelisih), 0, ',', '.') . ')' : number_format($totalAsetSelisih, 0, ',', '.') }}
            </td>
            <td class="text-center {{ $totalAsetSelisih >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($totalAsetPersen, 1) }}%</td>
        </tr>

        {{-- Spasi --}}
        <tr><td colspan="5" style="border: none; padding: 4px;"></td></tr>

        {{-- KEWAJIBAN --}}
        <tr class="group-header">
            <td colspan="5">KEWAJIBAN</td>
        </tr>
        @foreach($komparatifKewajiban as $row)
        <tr>
            <td style="padding-left: 16px;">{{ $row['name'] }}</td>
            <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
            <td class="text-end {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">
                {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
            </td>
            <td class="text-center {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($row['persen'], 1) }}%</td>
        </tr>
        @endforeach
        @php
            $totalKewSelisih = $totalKewajibanBerjalan - $totalKewajibanPembanding;
            $totalKewPersen = $totalKewajibanPembanding != 0 ? round(($totalKewSelisih / abs($totalKewajibanPembanding)) * 100, 2) : 0;
        @endphp
        <tr class="section-total">
            <td>TOTAL KEWAJIBAN</td>
            <td class="text-end">{{ number_format($totalKewajibanBerjalan, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totalKewajibanPembanding, 0, ',', '.') }}</td>
            <td class="text-end {{ $totalKewSelisih >= 0 ? 'text-up' : 'text-down' }}">
                {{ $totalKewSelisih < 0 ? '(' . number_format(abs($totalKewSelisih), 0, ',', '.') . ')' : number_format($totalKewSelisih, 0, ',', '.') }}
            </td>
            <td class="text-center {{ $totalKewSelisih >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($totalKewPersen, 1) }}%</td>
        </tr>

        {{-- Spasi --}}
        <tr><td colspan="5" style="border: none; padding: 4px;"></td></tr>

        {{-- EKUITAS --}}
        <tr class="group-header">
            <td colspan="5">EKUITAS (MODAL)</td>
        </tr>
        @foreach($komparatifEkuitas as $row)
        <tr>
            <td style="padding-left: 16px;">{{ $row['name'] }}</td>
            <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
            <td class="text-end {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">
                {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
            </td>
            <td class="text-center {{ $row['selisih'] >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($row['persen'], 1) }}%</td>
        </tr>
        @endforeach
        @php
            $shuSelisih = $shuBerjalan - $shuPembanding;
            $shuPersen = $shuPembanding != 0 ? round(($shuSelisih / abs($shuPembanding)) * 100, 2) : 0;
        @endphp
        <tr>
            <td style="padding-left: 16px; font-style: italic;">SHU Berjalan</td>
            <td class="text-end fw-bold">{{ number_format($shuBerjalan, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($shuPembanding, 0, ',', '.') }}</td>
            <td class="text-end {{ $shuSelisih >= 0 ? 'text-up' : 'text-down' }}">
                {{ $shuSelisih < 0 ? '(' . number_format(abs($shuSelisih), 0, ',', '.') . ')' : number_format($shuSelisih, 0, ',', '.') }}
            </td>
            <td class="text-center {{ $shuSelisih >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($shuPersen, 1) }}%</td>
        </tr>
        @php
            $totalEkuSelisih = $totalEkuitasBerjalan - $totalEkuitasPembanding;
            $totalEkuPersen = $totalEkuitasPembanding != 0 ? round(($totalEkuSelisih / abs($totalEkuitasPembanding)) * 100, 2) : 0;
        @endphp
        <tr class="section-total">
            <td>TOTAL EKUITAS</td>
            <td class="text-end">{{ number_format($totalEkuitasBerjalan, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totalEkuitasPembanding, 0, ',', '.') }}</td>
            <td class="text-end {{ $totalEkuSelisih >= 0 ? 'text-up' : 'text-down' }}">
                {{ $totalEkuSelisih < 0 ? '(' . number_format(abs($totalEkuSelisih), 0, ',', '.') . ')' : number_format($totalEkuSelisih, 0, ',', '.') }}
            </td>
            <td class="text-center {{ $totalEkuSelisih >= 0 ? 'text-up' : 'text-down' }}">{{ number_format($totalEkuPersen, 1) }}%</td>
        </tr>

        {{-- Spasi --}}
        <tr><td colspan="5" style="border: none; padding: 4px;"></td></tr>

        {{-- TOTAL KEWAJIBAN + EKUITAS --}}
        <tr class="grand-total">
            <td>TOTAL KEWAJIBAN &amp; EKUITAS</td>
            <td class="text-end">{{ number_format($totalPasivaBerjalan, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totalPasivaPembanding, 0, ',', '.') }}</td>
            <td class="text-end" style="color: {{ $totalPasivaSelisih >= 0 ? '#4caf50' : '#ef5350' }};">
                {{ $totalPasivaSelisih < 0 ? '(' . number_format(abs($totalPasivaSelisih), 0, ',', '.') . ')' : number_format($totalPasivaSelisih, 0, ',', '.') }}
            </td>
            <td class="text-center" style="color: {{ $totalPasivaSelisih >= 0 ? '#4caf50' : '#ef5350' }};">{{ number_format($totalPasivaPersen, 1) }}%</td>
        </tr>

    </tbody>
</table>

@if($totalAsetBerjalan != $totalPasivaBerjalan || $totalAsetPembanding != $totalPasivaPembanding)
    <div style="color: red; font-weight: bold; border: 1px solid red; padding: 10px; text-align: center; margin-top: 10px;">
        PERINGATAN: NERACA TIDAK SEIMBANG!
        @if($totalAsetBerjalan != $totalPasivaBerjalan)
            <br>Tahun {{ $selectedYear }}: Selisih {{ number_format(abs($totalAsetBerjalan - $totalPasivaBerjalan), 0, ',', '.') }}
        @endif
        @if($totalAsetPembanding != $totalPasivaPembanding)
            <br>Tahun {{ $yearCompare }}: Selisih {{ number_format(abs($totalAsetPembanding - $totalPasivaPembanding), 0, ',', '.') }}
        @endif
    </div>
@endif
@endsection
