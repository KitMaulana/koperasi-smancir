@extends('pdf.layout', ['title' => 'NERACA (BALANCE SHEET)', 'subtitle' => isset($periodLabel) ? $periodLabel : 'Per ' . (isset($selectedMonth) && $selectedMonth ? [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] : '31 Desember') . ' ' . $selectedYear])

@section('content')
<table style="width: 100%;">
    <tr>
        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
            <table style="margin: 0;">
                <thead>
                    <tr><th colspan="2">ASET (AKTIVA)</th></tr>
                </thead>
                <tbody>
                    <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">AKTIVA LANCAR</td></tr>
                    @foreach($asetLancarBalances as $aset)
                    <tr>
                        <td style="padding-left: 15px;">{{ $aset['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr class="bg-light">
                        <td class="fw-bold" style="font-size: 10px; padding-left: 10px;">Subtotal Aktiva Lancar</td>
                        <td class="text-end fw-bold">{{ number_format($totalAsetLancar, 0, ',', '.') }}</td>
                    </tr>
                    <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">AKTIVA TETAP</td></tr>
                    @foreach($asetTetapBalances as $aset)
                    <tr>
                        <td style="padding-left: 15px;">{{ $aset['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr class="bg-light">
                        <td class="fw-bold" style="font-size: 10px; padding-left: 10px;">Subtotal Aktiva Tetap</td>
                        <td class="text-end fw-bold">{{ number_format($totalAsetTetap, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-light" style="border-top: 2px solid #000;">
                        <td class="fw-bold">TOTAL ASET</td>
                        <td class="text-end fw-bold">{{ number_format($totalAset, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </td>
        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
            <table style="margin: 0;">
                <thead>
                    <tr><th colspan="2">KEWAJIBAN &amp; EKUITAS (PASIVA)</th></tr>
                </thead>
                <tbody>
                    <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">KEWAJIBAN</td></tr>
                    @foreach($kewajibanBalances as $kew)
                    <tr>
                        <td style="padding-left: 15px;">{{ $kew['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($kew['saldo'], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">EKUITAS</td></tr>
                    @foreach($ekuitasBalances as $eku)
                    <tr>
                        <td style="padding-left: 15px;">{{ $eku['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr>
                        <td style="padding-left: 15px;">SHU Berjalan</td>
                        <td class="text-end fw-bold">{{ number_format($shu, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-light" style="border-top: 2px solid #000;">
                        <td class="fw-bold">TOTAL KEWAJIBAN &amp; EKUITAS</td>
                        <td class="text-end fw-bold">{{ number_format($totalKewajiban + $totalEkuitas, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </td>
    </tr>
</table>
@if($totalAset != ($totalKewajiban + $totalEkuitas))
    <div style="color: red; font-weight: bold; border: 1px solid red; padding: 10px; text-align: center; margin-top: 15px;">
        PERINGATAN: NERACA TIDAK SEIMBANG! (Selisih: {{ number_format(abs($totalAset - ($totalKewajiban + $totalEkuitas)), 0, ',', '.') }})
    </div>
@endif
@endsection
