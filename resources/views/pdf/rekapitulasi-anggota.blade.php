@extends('pdf.layout', [
    'title' => 'REKAP ANGGOTA VS NERACA LAJUR',
    'subtitle' => 'Rekapitulasi Saldo Anggota vs Neraca Lajur — Cutoff s/d ' . date('d/m/Y', strtotime($maxDate))
])

@section('content')
@php
    $fmtRp = fn ($val) => ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs((float) $val), 0, ',', '.');
@endphp
<style>
    table { font-size: 9px; margin-bottom: 12px; }
    th { padding: 4px; background-color: #f0f2f5; }
    td { padding: 3px 4px; }
</style>

<h4 style="font-size: 11px; margin: 0 0 6px 0;">1. Ringkasan Perbandingan Rekonsiliasi (Neraca Lajur vs Rekapitulasi Anggota)</h4>
<table>
    <thead>
        <tr>
            <th>Akun Neraca Lajur</th>
            <th class="text-end">Guru Aktif ({{ $aktifTotals['count'] }})</th>
            <th class="text-end">Guru Nonaktif ({{ $nonaktifTotals['count'] }})</th>
            <th class="text-end">Total Semua Guru ({{ $allGuruTotals['count'] }})</th>
            <th class="text-end">Saldo Neraca Lajur</th>
            <th class="text-end">Selisih (NL - Semua)</th>
            <th class="text-end">Terjelaskan</th>
            <th class="text-end">Sisa</th>
        </tr>
    </thead>
    <tbody>
        @foreach($reconciliationSummary as $row)
        <tr>
            <td><strong>{{ $row['code'] }}</strong> - {{ $row['account_name'] }}</td>
            <td class="text-end">{{ $fmtRp($row['member_aktif']) }}</td>
            <td class="text-end">{{ $fmtRp($row['member_nonaktif']) }}</td>
            <td class="text-end fw-bold">{{ $fmtRp($row['member_total']) }}</td>
            <td class="text-end fw-bold">{{ $fmtRp($row['neraca_lajur']) }}</td>
            <td class="text-end fw-bold">{{ ($row['diff_vs_all'] > 0 ? '+' : '') . $fmtRp($row['diff_vs_all']) }}</td>
            <td class="text-end">{{ \App\Support\KeteranganSelisih::rupiah($row['explained_diff']) }}</td>
            <td class="text-end">{{ \App\Support\KeteranganSelisih::rupiah($row['residual_diff']) }}</td>
        </tr>
        {{-- Satu baris per penyebab agar tetap terbaca di Excel. --}}
        @foreach($row['keterangan'] as $ket)
        <tr>
            <td colspan="8" style="font-style: italic; padding-left: 14px;">Keterangan {{ $row['code'] }}: {{ $ket['label'] }} - {{ $ket['jumlah'] }} temuan, {{ \App\Support\KeteranganSelisih::rupiah($ket['impact']) }}</td>
        </tr>
        @endforeach
        @if(abs($row['residual_diff']) >= 0.01)
        <tr>
            <td colspan="8" style="font-weight: bold; color: #c62828; padding-left: 14px;">Keterangan {{ $row['code'] }}: belum terjelaskan {{ \App\Support\KeteranganSelisih::rupiah($row['residual_diff']) }}, perlu ditinjau manual.</td>
        </tr>
        @endif
        @endforeach
    </tbody>
    <tfoot>
        <tr class="fw-bold bg-light">
            <td>TOTAL SIMPANAN (3.1.1 + 3.1.2 + 2.1.1)</td>
            <td class="text-end">{{ $fmtRp($totalSimpananSummary['member_aktif']) }}</td>
            <td class="text-end">{{ $fmtRp($totalSimpananSummary['member_nonaktif']) }}</td>
            <td class="text-end">{{ $fmtRp($totalSimpananSummary['member_total']) }}</td>
            <td class="text-end">{{ $fmtRp($totalSimpananSummary['neraca_lajur']) }}</td>
            <td class="text-end">{{ ($totalSimpananSummary['diff_vs_all'] > 0 ? '+' : '') . $fmtRp($totalSimpananSummary['diff_vs_all']) }}</td>
            <td class="text-end">-</td>
            <td class="text-end">-</td>
        </tr>
    </tfoot>
</table>

<h4 style="font-size: 11px; margin: 10px 0 6px 0;">2. Rincian Saldo per Anggota ({{ $filteredTotals['count'] }} Anggota)</h4>
<table>
    <thead>
        <tr>
            <th width="4%" class="text-center">No</th>
            <th width="9%">Kode</th>
            <th>Nama Anggota</th>
            <th width="8%" class="text-center">Status</th>
            <th width="10%" class="text-end">Simp. Pokok</th>
            <th width="11%" class="text-end">Simp. Wajib</th>
            <th width="11%" class="text-end">Simp. Sukarela</th>
            <th width="12%" class="text-end">Jumlah Simpanan</th>
            <th width="11%" class="text-end">Jasa Pinjaman</th>
            <th width="12%" class="text-end">Sisa Pinjaman</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filteredRows as $idx => $r)
        <tr>
            <td class="text-center">{{ $idx + 1 }}</td>
            <td>{{ $r['kode_anggota'] }}</td>
            <td>{{ $r['nama_anggota'] }}</td>
            <td class="text-center">{{ ucfirst($r['status']) }}</td>
            <td class="text-end">{{ $r['simp_pokok'] != 0 ? number_format($r['simp_pokok'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $r['simp_wajib'] != 0 ? number_format($r['simp_wajib'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $r['simp_sukarela'] != 0 ? number_format($r['simp_sukarela'], 0, ',', '.') : '-' }}</td>
            <td class="text-end fw-bold">{{ $r['jumlah_simpanan'] != 0 ? number_format($r['jumlah_simpanan'], 0, ',', '.') : '-' }}</td>
            <td class="text-end">{{ $r['jasa_pinjaman'] != 0 ? number_format($r['jasa_pinjaman'], 0, ',', '.') : '-' }}</td>
            <td class="text-end fw-bold">{{ $r['sisa_pinjaman'] != 0 ? number_format($r['sisa_pinjaman'], 0, ',', '.') : '-' }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="fw-bold bg-light">
            <td colspan="4" class="text-end">TOTAL TABEL ({{ $filteredTotals['count'] }} Guru)</td>
            <td class="text-end">{{ number_format($filteredTotals['simp_pokok'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($filteredTotals['simp_wajib'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($filteredTotals['simp_sukarela'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($filteredTotals['jumlah_simpanan'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($filteredTotals['jasa_pinjaman'], 0, ',', '.') }}</td>
            <td class="text-end">{{ number_format($filteredTotals['sisa_pinjaman'], 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>

@if(empty($tanpaRincian))
<h4 style="font-size: 11px; margin: 10px 0 6px 0;">3. Rincian Keterangan Selisih (untuk Pemeriksaan Admin &amp; Auditor)</h4>
@include('pdf.partials.rincian-selisih')
@endif
@endsection
