@extends('pdf.layout', ['title' => 'NERACA (BALANCE SHEET)', 'subtitle' => 'Per 31 Desember ' . $selectedYear])

@section('content')
<table style="width: 100%;">
    <tr>
        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
            <table style="margin: 0;">
                <thead>
                    <tr><th colspan="2">ASET (AKTIVA)</th></tr>
                </thead>
                <tbody>
                    @foreach($asetBalances as $aset)
                    <tr>
                        <td>{{ $aset['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-light">
                        <td class="fw-bold">TOTAL ASET</td>
                        <td class="text-end fw-bold">{{ number_format($totalAset, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </td>
        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
            <table style="margin: 0;">
                <thead>
                    <tr><th colspan="2">KEWAJIBAN & EKUITAS (PASIVA)</th></tr>
                </thead>
                <tbody>
                    <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">KEWAJIBAN</td></tr>
                    @foreach($kewajibanBalances as $kew)
                    <tr>
                        <td>{{ $kew['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($kew['saldo'], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">EKUITAS</td></tr>
                    @foreach($ekuitasBalances as $eku)
                    <tr>
                        <td>{{ $eku['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr>
                        <td>SHU Berjalan</td>
                        <td class="text-end fw-bold">{{ number_format($shu, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-light">
                        <td class="fw-bold">TOTAL KEWAJIBAN & EKUITAS</td>
                        <td class="text-end fw-bold">{{ number_format($totalKewajiban + $totalEkuitas, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </td>
    </tr>
</table>
@if($totalAset != ($totalKewajiban + $totalEkuitas))
    <div style="color: red; font-weight: bold; border: 1px solid red; padding: 10px; text-align: center;">
        PERINGATAN: NERACA TIDAK SEIMBANG! (Selisih: {{ number_format(abs($totalAset - ($totalKewajiban + $totalEkuitas)), 0, ',', '.') }})
    </div>
@endif
@endsection
