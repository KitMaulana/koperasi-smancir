@extends('pdf.layout', ['title' => 'NERACA LAJUR (WORKSHEET)', 'subtitle' => 'Tahun Buku: ' . $selectedYear])

@section('content')
<style>
    table { font-size: 9px; table-layout: fixed; }
    th { padding: 4px; }
    td { padding: 3px; }
</style>
<table>
    <thead>
        <tr>
            <th rowspan="2" width="5%">KODE</th>
            <th rowspan="2" width="15%">NAMA AKUN</th>
            <th colspan="2">NERACA SALDO</th>
            <th colspan="2">AJP</th>
            <th colspan="2">NS DISESUAIKAN</th>
            <th colspan="2">LABA RUGI</th>
            <th colspan="2">NERACA</th>
        </tr>
        <tr>
            <th>D</th><th>K</th>
            <th>D</th><th>K</th>
            <th>D</th><th>K</th>
            <th>D</th><th>K</th>
            <th>D</th><th>K</th>
        </tr>
    </thead>
    <tbody>
        @foreach($worksheet as $row)
        <tr>
            <td class="text-center">{{ $row['code'] }}</td>
            <td>{{ $row['name'] }}</td>
            <td class="text-end">{{ $row['ns_d'] > 0 ? number_format($row['ns_d'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['ns_k'] > 0 ? number_format($row['ns_k'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['ajp_d'] > 0 ? number_format($row['ajp_d'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['ajp_k'] > 0 ? number_format($row['ajp_k'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['nsd_d'] > 0 ? number_format($row['nsd_d'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['nsd_k'] > 0 ? number_format($row['nsd_k'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['lr_d'] > 0 ? number_format($row['lr_d'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['lr_k'] > 0 ? number_format($row['lr_k'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['nrc_d'] > 0 ? number_format($row['nrc_d'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $row['nrc_k'] > 0 ? number_format($row['nrc_k'], 0, ',', '.') : '-' }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="fw-bold bg-light">
            <td colspan="2" class="text-center">JUMLAH</td>
            <td class="text-end">{{ number_format($totals['ns_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['ns_k'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['ajp_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['ajp_k'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nsd_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nsd_k'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['lr_d'] - $shu_d, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['lr_k'] - $shu_k, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nrc_d'] - $shu_k, 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nrc_k'] - $shu_d, 0, ',', '.') }}</td>
        </tr>
        <tr class="fw-bold">
            <td colspan="2" class="text-center">{{ $shu >= 0 ? 'SHU BERSIH' : 'RUGI BERSIH' }}</td>
            <td colspan="6"></td>
            <td class="text-end">{{ $shu_d > 0 ? number_format($shu_d, 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $shu_k > 0 ? number_format($shu_k, 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $shu_k > 0 ? number_format($shu_k, 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $shu_d > 0 ? number_format($shu_d, 0, ',', '.') : '-' }}</td>
        </tr>
        <tr class="fw-bold bg-light">
            <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
            <td class="text-end">{{ number_format($totals['ns_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['ns_k'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['ajp_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['ajp_k'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nsd_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nsd_k'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['lr_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['lr_k'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nrc_d'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($totals['nrc_k'], 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>
@endsection
