{{-- PDF View: Buku Besar Pembantu Per Anggota (untuk export massal) --}}
@extends('pdf.layout')

@section('content')

{{-- Info Anggota --}}
@php
    $fmtRp = fn ($val) => ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs($val), 0, ',', '.');
@endphp
<table style="width: 100%; border: none; margin-bottom: 12px; font-size: 11px;">
    <tr>
        <td style="border: none; width: 120px; font-weight: bold; color: #555; padding: 2px 0;">Nama Anggota</td>
        <td style="border: none; padding: 2px 0;">: <strong>{{ $selectedGuru->nama_anggota }}</strong>@if($selectedGuru->status !== 'aktif') <span style="color: #b45309; font-weight: bold;">[Nonaktif]</span>@endif</td>
        <td style="border: none; width: 120px; font-weight: bold; color: #555; padding: 2px 0;">Simp. Pokok</td>
        <td style="border: none; padding: 2px 0; {{ $saldoPokok < 0 ? 'color: #dc3545; font-weight: bold;' : '' }}">: {{ $fmtRp($saldoPokok) }}</td>
    </tr>
    <tr>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;">Kode Anggota</td>
        <td style="border: none; padding: 2px 0;">: {{ $selectedGuru->kode_anggota }}</td>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;">Simp. Wajib</td>
        <td style="border: none; padding: 2px 0; {{ $saldoWajib < 0 ? 'color: #dc3545; font-weight: bold;' : '' }}">: {{ $fmtRp($saldoWajib) }}</td>
    </tr>
    <tr>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;">Jenis / Status</td>
        <td style="border: none; padding: 2px 0;">: {{ ucfirst($selectedGuru->jenis_anggota) }} ({{ ucfirst($selectedGuru->status) }})</td>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;">Simp. Sukarela</td>
        <td style="border: none; padding: 2px 0; {{ $saldoSukarela < 0 ? 'color: #dc3545; font-weight: bold;' : '' }}">: {{ $fmtRp($saldoSukarela) }}</td>
    </tr>
    <tr>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;"></td>
        <td style="border: none; padding: 2px 0;"></td>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;">Jasa Pinjaman</td>
        <td style="border: none; padding: 2px 0; {{ $saldoJasa < 0 ? 'color: #dc3545; font-weight: bold;' : '' }}">: {{ $fmtRp($saldoJasa) }}</td>
    </tr>
    <tr>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;"></td>
        <td style="border: none; padding: 2px 0;"></td>
        <td style="border: none; font-weight: bold; color: #555; padding: 2px 0;">Sisa Pinjaman</td>
        <td style="border: none; padding: 2px 0; {{ $saldoAngsuran < 0 ? 'color: #dc3545; font-weight: bold;' : '' }}">: {{ $fmtRp($saldoAngsuran) }}</td>
    </tr>
</table>

{{-- ===== SUB BUKU 1: SIMPANAN POKOK ===== --}}
<h4 style="font-size: 12px; margin: 15px 0 5px 0; padding: 4px 8px; background: #f0f0f0; border-left: 3px solid #333;">1. Simpanan Pokok</h4>
@include('pdf.partials.sub-buku-tabel-pdf', ['entries' => $entriesSimpananPokok, 'judul' => 'Simpanan Pokok'])

{{-- ===== SUB BUKU 2: SIMPANAN WAJIB ===== --}}
<h4 style="font-size: 12px; margin: 15px 0 5px 0; padding: 4px 8px; background: #f0f0f0; border-left: 3px solid #333;">2. Simpanan Wajib</h4>
@include('pdf.partials.sub-buku-tabel-pdf', ['entries' => $entriesSimpananWajib, 'judul' => 'Simpanan Wajib'])

{{-- ===== SUB BUKU 3: SIMPANAN SUKARELA ===== --}}
<h4 style="font-size: 12px; margin: 15px 0 5px 0; padding: 4px 8px; background: #f0f0f0; border-left: 3px solid #333;">3. Simpanan Sukarela</h4>
@include('pdf.partials.sub-buku-tabel-pdf', ['entries' => $entriesSimpananSukarela, 'judul' => 'Simpanan Sukarela'])

{{-- ===== SUB BUKU 4: JASA PINJAMAN ===== --}}
<h4 style="font-size: 12px; margin: 15px 0 5px 0; padding: 4px 8px; background: #f0f0f0; border-left: 3px solid #333;">4. Jasa Pinjaman</h4>
@include('pdf.partials.sub-buku-tabel-pdf', ['entries' => $entriesJasa, 'judul' => 'Jasa Pinjaman'])

@if($entriesJasa && $entriesJasa->count() > 0)
<p style="font-size: 10px; margin: 4px 0 10px 0; color: #555;">
    <strong>Akumulasi Jasa Per Tahun:</strong>
    @php
        $jasaPerTahun = $entriesJasa->groupBy(function($item) {
            return date('Y', strtotime($item['tanggal']));
        })->map(function($yearEntries) {
            return $yearEntries->sum('credit') - $yearEntries->sum('debit');
        })->sortKeysDesc();
    @endphp
    @foreach($jasaPerTahun as $tahun => $totalJasaTahun)
        Tahun {{ $tahun }}: Rp {{ number_format($totalJasaTahun, 0, ',', '.') }}{{ !$loop->last ? ' | ' : '' }}
    @endforeach
</p>
@endif

{{-- ===== SUB BUKU 5: ANGSURAN POKOK ===== --}}
<h4 style="font-size: 12px; margin: 15px 0 5px 0; padding: 4px 8px; background: #f0f0f0; border-left: 3px solid #333;">5. Angsuran Pokok</h4>
@include('pdf.partials.sub-buku-tabel-pdf', ['entries' => $entriesAngsuranPokok, 'judul' => 'Angsuran Pokok'])

@endsection
