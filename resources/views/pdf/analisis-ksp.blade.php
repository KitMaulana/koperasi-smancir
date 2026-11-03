@extends('pdf.layout')

@section('content')
<div style="margin-bottom: 12px;">
    <table>
        <thead>
            <tr>
                <th>KOMPONEN ANALISIS SIMPAN PINJAM & TABUNGAN</th>
                <th>PREDIKSI / RENCANA</th>
                <th>REALISASI AKTUAL</th>
                <th>SELISIH / POTENSI SISA</th>
                <th>CAPAIAN (%)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">Pengembalian Pokok Pinjaman</td>
                <td class="text-end">Rp {{ number_format($totalPrediksiPokok, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($totalRealisasiPokok, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($potensiSisaPokokBelumMasuk, 0, ',', '.') }}</td>
                <td class="text-center">{{ $persenCapaianPokok }}%</td>
            </tr>
            <tr>
                <td class="fw-bold">Pendapatan Jasa Pinjaman (SHU)</td>
                <td class="text-end">Rp {{ number_format($totalPrediksiJasa, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($totalRealisasiJasa, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($potensiSisaJasaBelumMasuk, 0, ',', '.') }}</td>
                <td class="text-center">{{ $persenCapaianJasa }}%</td>
            </tr>
            <tr class="bg-light fw-bold">
                <td>SUB-TOTAL UANG KOTOR ANGSURAN (POKOK + JASA)</td>
                <td class="text-end">Rp {{ number_format($totalPrediksiAngsuranKotor, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($totalRealisasiAngsuranKotor, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($potensiSisaKotorBelumMasuk, 0, ',', '.') }}</td>
                <td class="text-center">{{ $persenCapaianAngsuranKotor }}%</td>
            </tr>
            <tr>
                <td class="fw-bold">Tabungan Sukarela Guru ({{ $countPenabungSukarela }} Penabung Aktif)</td>
                <td class="text-end">Rp {{ number_format($totalPrediksiSimpananSukarela, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($realSimpananSukarela, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($potensiSisaSukarelaBelumMasuk, 0, ',', '.') }}</td>
                <td class="text-center">{{ $persenCapaianSukarela }}%</td>
            </tr>
            <tr>
                <td>Simpanan Wajib & Pokok Guru</td>
                <td class="text-end">Rp {{ number_format($totalPrediksiSimpananWajib, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($realSimpananWajib + $realSimpananPokok, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format(max(0, $totalPrediksiSimpananWajib - ($realSimpananWajib + $realSimpananPokok)), 0, ',', '.') }}</td>
                <td class="text-center">-</td>
            </tr>
            <tr class="bg-light fw-bold">
                <td>GRAND TOTAL UANG KOTOR MASUK UNIT KSP</td>
                <td class="text-end">Rp {{ number_format($grandPrediksiUangKotorKsp, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($grandRealisasiUangKotorKsp, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format($potensiSisaGrandKspBelumMasuk, 0, ',', '.') }}</td>
                <td class="text-center">{{ $persenCapaianGrandKsp }}%</td>
            </tr>
        </tbody>
    </table>
</div>

<h4 style="margin: 14px 0 6px 0; font-size: 12px; text-transform: uppercase;">1. Rincian Prediksi & Realisasi Pinjaman Per Anggota (Berdasarkan Histori 3x Bayar Terakhir)</h4>
<table>
    <thead>
        <tr>
            <th width="4%">NO</th>
            <th width="16%">NAMA ANGGOTA</th>
            <th width="11%">PLAFON</th>
            <th width="11%">SISA POKOK</th>
            <th width="11%">AVG 3X BAYAR</th>
            <th width="10%">PRED. POKOK</th>
            <th width="9%">PRED. JASA</th>
            <th width="10%">PRED. KOTOR</th>
            <th width="10%">REAL. KOTOR</th>
            <th width="8%">TAB. SUKARELA</th>
        </tr>
    </thead>
    <tbody>
        @foreach($memberAnalysis as $idx => $m)
        <tr>
            <td class="text-center">{{ $idx + 1 }}</td>
            <td>{{ $m['nama_anggota'] }}</td>
            <td class="text-end">Rp {{ number_format($m['jumlah_pinjam'], 0, ',', '.') }}</td>
            <td class="text-end">Rp {{ number_format($m['sisa_pokok_saat_ini'], 0, ',', '.') }}</td>
            <td class="text-end">Rp {{ number_format($m['avg_total_3'], 0, ',', '.') }}</td>
            <td class="text-end">Rp {{ number_format($m['pred_pokok'], 0, ',', '.') }}</td>
            <td class="text-end">Rp {{ number_format($m['pred_jasa'], 0, ',', '.') }}</td>
            <td class="text-end fw-bold">Rp {{ number_format($m['pred_total'], 0, ',', '.') }}</td>
            <td class="text-end fw-bold">Rp {{ number_format($m['real_total'], 0, ',', '.') }}</td>
            <td class="text-end">Rp {{ number_format($m['real_sukarela'], 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

@if(count($sukarelaMemberAnalysis) > 0)
<h4 style="margin: 14px 0 6px 0; font-size: 12px; text-transform: uppercase;">2. Rincian Analisis Tabungan Sukarela Per Anggota (Berdasarkan Histori 3x Setor Terakhir)</h4>
<table>
    <thead>
        <tr>
            <th width="5%">NO</th>
            <th width="25%">NAMA ANGGOTA</th>
            <th width="18%">SALDO SUKARELA SAAT INI</th>
            <th width="17%">RATA-RATA 3X SETOR</th>
            <th width="17%">PREDIKSI SETOR PERIODE INI</th>
            <th width="18%">REALISASI SETOR PERIODE INI</th>
        </tr>
    </thead>
    <tbody>
        @foreach($sukarelaMemberAnalysis as $idx => $sm)
        <tr>
            <td class="text-center">{{ $idx + 1 }}</td>
            <td>{{ $sm['nama_anggota'] }}</td>
            <td class="text-end">Rp {{ number_format($sm['saldo_sukarela'], 0, ',', '.') }}</td>
            <td class="text-end">Rp {{ number_format($sm['avg_sukarela_3'], 0, ',', '.') }}</td>
            <td class="text-end fw-bold">Rp {{ number_format($sm['pred_sukarela'], 0, ',', '.') }}</td>
            <td class="text-end fw-bold">Rp {{ number_format($sm['real_sukarela_masuk'], 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif
@endsection
