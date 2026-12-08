<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Berita Acara Kas Opname {{ $opname->tanggal->toDateString() }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12.5px; color: #111; margin: 32px; }
        h2, h3 { text-align: center; margin: 0; }
        h3 { font-weight: normal; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #999; padding: 5px 8px; }
        th { background: #f1f5f9; text-align: left; }
        .r { text-align: right; }
        .b { font-weight: bold; }
        .ttd { width: 100%; margin-top: 48px; border: 0; }
        .ttd td { border: 0; text-align: center; width: 33%; padding-top: 0; }
        .space { height: 70px; }
        @media print { .no-print { display: none; } body { margin: 16mm; } }
    </style>
</head>
<body>
@php
    $fmtRp = fn ($v) => ($v < 0 ? '-Rp ' : 'Rp ') . number_format(abs($v), 0, ',', '.');
    $tgl = $opname->tanggal->copy()->locale('id')->translatedFormat('l, j F Y');
    $rincian = $opname->rincian_pecahan ?? [];
@endphp
<div class="no-print" style="text-align: right; margin-bottom: 12px;">
    <button onclick="window.print()">Cetak</button>
</div>

<h2>BERITA ACARA KAS OPNAME</h2>
<h3>Koperasi Konsumen Budi Utama</h3>

<p style="margin-top: 20px;">
    Pada hari ini, <strong>{{ $tgl }}</strong>, telah dilakukan penghitungan fisik kas (kas opname) dengan hasil sebagai berikut:
</p>

<table>
    <thead>
        <tr><th>Pecahan</th><th class="r">Jumlah Lembar/Keping</th><th class="r">Nilai</th></tr>
    </thead>
    <tbody>
        @foreach($pecahan as $nominal)
            @php $lembar = (int) ($rincian[(string) $nominal] ?? 0); @endphp
            <tr>
                <td>Rp {{ number_format($nominal, 0, ',', '.') }}</td>
                <td class="r">{{ $lembar }}</td>
                <td class="r">{{ number_format($lembar * $nominal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr class="b"><td colspan="2">A. Total Uang Tunai</td><td class="r">{{ $fmtRp($opname->total_tunai) }}</td></tr>
        <tr><td colspan="2">B. Saldo Rekening Bank</td><td class="r">{{ $fmtRp($opname->saldo_bank) }}</td></tr>
        <tr><td colspan="2">C. Lain-lain{{ $opname->keterangan_lain ? ' (' . $opname->keterangan_lain . ')' : '' }}</td><td class="r">{{ $fmtRp($opname->lain_lain) }}</td></tr>
        <tr class="b"><td colspan="2">D. Total Uang Fisik (A + B + C)</td><td class="r">{{ $fmtRp($opname->saldo_fisik) }}</td></tr>
        <tr class="b"><td colspan="2">E. Saldo Buku Kas per tanggal tersebut</td><td class="r">{{ $fmtRp($opname->saldo_buku) }}</td></tr>
        <tr class="b"><td colspan="2">F. Selisih (D − E)</td><td class="r">{{ $fmtRp($opname->selisih) }}</td></tr>
    </tbody>
</table>

<p style="margin-top: 14px;">
    Kesimpulan:
    <strong>
        @if($opname->status === 'cocok')
            uang fisik sesuai dengan saldo Buku Kas.
        @elseif($opname->status === 'lebih')
            uang fisik LEBIH {{ $fmtRp(abs($opname->selisih)) }} dari saldo Buku Kas.
        @else
            uang fisik KURANG {{ $fmtRp(abs($opname->selisih)) }} dari saldo Buku Kas.
        @endif
    </strong>
</p>
@if($opname->catatan)
    <p>Catatan: {{ $opname->catatan }}</p>
@endif

<p>Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>

<table class="ttd">
    <tr>
        <td>Bendahara</td>
        <td>Ketua</td>
        <td>Pengawas</td>
    </tr>
    <tr><td class="space"></td><td class="space"></td><td class="space"></td></tr>
    <tr>
        <td>(..............................)</td>
        <td>(..............................)</td>
        <td>(..............................)</td>
    </tr>
</table>

<p style="margin-top: 28px; font-size: 10.5px; color: #555;">
    Dicatat oleh {{ $opname->user?->name ?? '-' }} pada {{ $opname->created_at?->locale('id')->translatedFormat('j F Y H:i') }}.
</p>
</body>
</html>
