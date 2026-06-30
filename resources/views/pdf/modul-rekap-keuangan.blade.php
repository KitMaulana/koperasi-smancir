@extends('pdf.layout')

@section('content')
    <style>
        .summary-box {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 6px;
        }
        .summary-box table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        .summary-box td {
            border: none;
            padding: 4px 8px;
            font-size: 13px;
        }
        .summary-title {
            font-weight: bold;
            color: #555;
            width: 250px;
        }
        .summary-value {
            font-weight: bold;
            font-size: 15px;
            color: #0d6efd;
        }
        table.detail-table {
            font-size: 11px;
            width: 100%;
            border-collapse: collapse;
        }
        table.detail-table th, table.detail-table td {
            border: 1px solid #ddd;
            padding: 6px 8px;
        }
        table.detail-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .text-success { color: green; }
    </style>

    <div class="summary-box">
        <table>
            <tr>
                <td class="summary-title">Total Nominal Pemasukan:</td>
                <td class="summary-value text-success">
                    Rp {{ number_format($pembayarans->sum('jumlah_bayar'), 0, ',', '.') }}
                </td>
            </tr>
            <tr>
                <td class="summary-title">Total Jumlah Transaksi:</td>
                <td class="summary-value" style="color: #333; font-size: 14px;">
                    {{ $pembayarans->count() }} Transaksi
                </td>
            </tr>
        </table>
    </div>

    <table class="detail-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">Tanggal Bayar</th>
                <th width="25%">Nama Siswa</th>
                <th width="15%">NISN / Kelas</th>
                <th width="15%">Nominal</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pembayarans as $index => $p)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $p->tanggal_bayar ? $p->tanggal_bayar->format('d/m/Y') : '-' }}</td>
                    <td class="fw-bold">{{ $p->penjualan ? $p->penjualan->nama_siswa : '-' }}</td>
                    <td class="text-center">
                        {{ $p->penjualan ? ($p->penjualan->nisn ?: '-') : '-' }}
                        /
                        {{ $p->penjualan ? ($p->penjualan->kelas ?: '-') : '-' }}
                    </td>
                    <td class="text-end fw-bold text-success">Rp {{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                    <td>{{ $p->keterangan ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada transaksi pembayaran dalam periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if($pembayarans->count() > 0)
            <tfoot>
                <tr class="fw-bold bg-light">
                    <td colspan="4" class="text-end">TOTAL PEMASUKAN</td>
                    <td class="text-end text-success">Rp {{ number_format($pembayarans->sum('jumlah_bayar'), 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
