@extends('pdf.layout', ['title' => $title, 'subtitle' => 'Data Anggota: ' . $anggota->nama_anggota . ' (' . $anggota->kode_anggota . ')'])

@section('content')
<table>
    <thead>
        <tr>
            <th width="10%">NO</th>
            <th width="25%">WAKTU</th>
            <th>JENIS TRANSAKSI</th>
            <th width="30%">NOMINAL (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($histori as $index => $row)
        <tr>
            <td class="text-center">{{ $index + 1 }}</td>
            <td class="text-center">{{ \Carbon\Carbon::parse($row->waktu_transaksi)->format('d/m/Y H:i') }}</td>
            <td class="text-center">
                @if($row->jenis_transaksi == 'masuk')
                    <span style="color: green; font-weight: bold;">SETORAN (MASUK)</span>
                @else
                    <span style="color: red; font-weight: bold;">PENARIKAN (KELUAR)</span>
                @endif
            </td>
            <td class="text-end fw-bold">Rp {{ number_format($row->jumlah, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="bg-light" style="font-size: 14px;">
            <td colspan="3" class="text-end fw-bold">TOTAL SALDO AKHIR</td>
            <td class="text-end fw-bold text-primary">Rp {{ number_format($saldo, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>
@endsection
