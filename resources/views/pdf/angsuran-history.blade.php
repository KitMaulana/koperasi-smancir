@extends('pdf.layout', ['title' => $title, 'subtitle' => 'Data Anggota: ' . $anggota->nama_anggota . ' (' . $anggota->kode_anggota . ')'])

@section('content')
@foreach($anggota->pinjamans as $idx => $pinjamanItem)
    <div style="margin-top: {{ $idx > 0 ? '40px' : '0' }}; border: 1px solid #eee; padding: 15px; border-radius: 8px;">
        <h4 style="margin: 0 0 10px; color: #0d6efd;">
            PINJAMAN KE-{{ $idx + 1 }} 
            <span style="float: right; font-size: 11px; padding: 3px 8px; border-radius: 4px; color: white; background-color: {{ $pinjamanItem->status == 'lunas' ? '#198754' : '#0d6efd' }};">
                {{ strtoupper($pinjamanItem->status) }}
            </span>
        </h4>
        <table style="border: none; margin-bottom: 10px;">
            <tr style="border: none;">
                <td style="border: none; padding: 2px;"><strong>Total Pinjaman:</strong> Rp {{ number_format($pinjamanItem->jumlah_pinjam, 0, ',', '.') }}</td>
                <td style="border: none; padding: 2px; text-align: right;"><strong>Tanggal Cair:</strong> {{ \Carbon\Carbon::parse($pinjamanItem->tanggal_pinjam)->format('d M Y') }}</td>
            </tr>
            <tr style="border: none;">
                <td style="border: none; padding: 2px;"><strong>Tenor:</strong> {{ $pinjamanItem->lama_angsuran }} Bulan</td>
                <td style="border: none; padding: 2px; text-align: right;"><strong>Sisa Pokok:</strong> <span style="color: red;">Rp {{ number_format($pinjamanItem->jumlah_pinjam - $pinjamanItem->angsurans->sum('pokok_angsuran'), 0, ',', '.') }}</span></td>
            </tr>
        </table>

        <table style="font-size: 11px;">
            <thead>
                <tr>
                    <th width="5%">NO</th>
                    <th width="18%">WAKTU BAYAR</th>
                    <th>TOTAL BAYAR (Rp)</th>
                    <th width="15%">ALOKASI JASA</th>
                    <th width="15%">ALOKASI POKOK</th>
                    <th width="18%">SISA PINJAMAN</th>
                </tr>
            </thead>
            <tbody>
                @php $runningSisa = $pinjamanItem->jumlah_pinjam; @endphp
                @forelse($pinjamanItem->angsurans as $index => $history)
                @php $runningSisa -= $history->pokok_angsuran; @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($history->waktu_bayar)->format('d/m/Y H:i') }}</td>
                    <td class="text-end fw-bold">{{ number_format($history->jumlah_bayar, 0, ',', '.') }}</td>
                    <td class="text-end" style="color: #0dcaf0;">{{ number_format($history->bunga_jasa, 0, ',', '.') }}</td>
                    <td class="text-end" style="color: #198754;">{{ number_format($history->pokok_angsuran, 0, ',', '.') }}</td>
                    <td class="text-end fw-bold" style="color: #dc3545;">{{ number_format($runningSisa, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted">Belum ada histori angsuran.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endforeach
@endsection
