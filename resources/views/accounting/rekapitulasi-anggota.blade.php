@extends('layouts.app')

@section('content')
@php
    $fmtRp = fn ($val) => ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs((float) $val), 0, ',', '.');
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $periodText = ($selectedMonth && isset($monthNames[$selectedMonth]))
        ? $monthNames[$selectedMonth] . ' ' . $selectedYear . ' (s/d ' . date('d/m/Y', strtotime($maxDate)) . ')'
        : 'Tahun ' . $selectedYear . ' (s/d ' . date('d/m/Y', strtotime($maxDate)) . ')';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Rekapitulasi &amp; Rekonsiliasi Anggota vs Neraca Lajur</h4>
        <small class="text-muted">Perbandingan total Buku Besar Pembantu per anggota terhadap akun terkait di Neraca Lajur &mdash; Cutoff: <strong>{{ $periodText }}</strong></small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('accounting.buku_besar_pembantu') }}" class="btn btn-outline-secondary btn-sm fw-bold">
            <i class="fa-solid fa-address-book me-1"></i> Buku Besar Pembantu
        </a>
        <a href="{{ route('accounting.neraca_lajur', ['year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-primary btn-sm fw-bold">
            <i class="fa-solid fa-table-columns me-1"></i> Neraca Lajur
        </a>
        <a href="{{ route('accounting.rekapitulasi_anggota.export', array_merge(request()->query(), ['format' => 'pdf', 'year' => $selectedYear, 'month' => $selectedMonth])) }}" class="btn btn-outline-danger btn-sm fw-bold">
            <i class="fa-solid fa-file-pdf me-1"></i> PDF
        </a>
        <a href="{{ route('accounting.rekapitulasi_anggota.export', array_merge(request()->query(), ['format' => 'excel', 'year' => $selectedYear, 'month' => $selectedMonth])) }}" class="btn btn-outline-success btn-sm fw-bold">
            <i class="fa-solid fa-file-excel me-1"></i> Excel
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Filter Bar --}}
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body">
        <form action="{{ route('accounting.rekapitulasi_anggota') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label fw-bold" style="font-size: 13px;">Tahun Buku</label>
                <select name="year" class="form-select form-select-sm">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold" style="font-size: 13px;">Bulan Cutoff</label>
                <select name="month" class="form-select form-select-sm">
                    <option value="">Tahunan (Desember)</option>
                    @foreach($monthNames as $mVal => $mName)
                        <option value="{{ $mVal }}" {{ $selectedMonth == $mVal ? 'selected' : '' }}>s/d {{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold" style="font-size: 13px;">Status Anggota di Tabel Rincian</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua (Aktif + Nonaktif Bertransaksi)</option>
                    <option value="aktif" {{ $statusFilter === 'aktif' ? 'selected' : '' }}>Guru Aktif Saja</option>
                    <option value="nonaktif" {{ $statusFilter === 'nonaktif' ? 'selected' : '' }}>Guru Nonaktif Saja</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold" style="font-size: 13px;">Cari Kode / Nama Guru</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Contoh: Amin / 2601001">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm fw-bold w-100">
                    <i class="fa-solid fa-filter me-1"></i> Terapkan
                </button>
            </div>
        </form>
    </div>
</div>

@if($futureTxCount > 0)
    <div class="alert alert-info py-2 mb-4" style="font-size: 13px;">
        <i class="fa-solid fa-circle-info me-1"></i>
        Terdapat <strong>{{ $futureTxCount }}</strong> transaksi Simpanan/Pinjaman/Angsuran setelah tanggal cutoff <strong>{{ date('d/m/Y', strtotime($maxDate)) }}</strong> yang tidak masuk pada periode ini (namun masuk jika Anda mengekspor PDF tanpa batas tanggal).
    </div>
@endif

{{-- Card 1: Perbandingan Neraca Lajur vs Rekapitulasi Anggota --}}
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h6 class="mb-0 fw-bold" style="color: var(--smancir-blue);">
                <i class="fa-solid fa-scale-balanced me-1"></i> 1. Rekonsiliasi Akun Anggota: Neraca Lajur vs Buku Besar Pembantu
            </h6>
            <small class="text-muted">Selisih dihitung sebagai <code>Saldo Neraca Lajur - Total Semua Guru (Aktif + Nonaktif)</code>.</small>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="table-light text-center">
                    <tr>
                        <th>Akun Neraca Lajur</th>
                        <th>Guru Aktif ({{ $aktifTotals['count'] }})</th>
                        <th>Guru Nonaktif ({{ $nonaktifTotals['count'] }})</th>
                        <th>Total Semua Guru ({{ $allGuruTotals['count'] }})</th>
                        <th>Saldo Neraca Lajur</th>
                        <th>Selisih Total (NL - Semua)</th>
                        <th>Audit Terjelaskan / Sisa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reconciliationSummary as $row)
                        @php
                            $isSynced = abs($row['diff_vs_all']) < 0.01;
                            $hasResidual = abs($row['residual_diff']) >= 0.01;
                        @endphp
                        <tr>
                            <td>
                                <span class="badge bg-secondary me-1">{{ $row['code'] }}</span>
                                <strong>{{ $row['account_name'] }}</strong>
                                <div class="text-muted" style="font-size: 11px;">Kolom Rekap: {{ $row['member_label'] }}</div>
                            </td>
                            <td class="text-end">{{ $fmtRp($row['member_aktif']) }}</td>
                            <td class="text-end {{ abs($row['member_nonaktif']) > 0 ? 'text-warning-emphasis fw-semibold' : 'text-muted' }}">
                                {{ $fmtRp($row['member_nonaktif']) }}
                            </td>
                            <td class="text-end fw-bold">{{ $fmtRp($row['member_total']) }}</td>
                            <td class="text-end fw-bold text-primary">{{ $fmtRp($row['neraca_lajur']) }}</td>
                            <td class="text-end">
                                @if($isSynced)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="fa-solid fa-check me-1"></i>Sinkron (Rp 0)
                                    </span>
                                @else
                                    <span class="fw-bold {{ $row['diff_vs_all'] > 0 ? 'text-danger' : 'text-warning-emphasis' }}">
                                        {{ ($row['diff_vs_all'] > 0 ? '+' : '') . $fmtRp($row['diff_vs_all']) }}
                                    </span>
                                @endif
                                @if(abs($row['diff_vs_aktif'] - $row['diff_vs_all']) >= 0.01)
                                    <div class="text-muted" style="font-size: 11px;">
                                        Jika hanya Aktif: {{ ($row['diff_vs_aktif'] > 0 ? '+' : '') . $fmtRp($row['diff_vs_aktif']) }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-end" style="font-size: 12px;">
                                @if($isSynced && !$hasResidual)
                                    <span class="text-success">Rp 0</span>
                                @else
                                    <div>Terjelaskan: <strong>{{ ($row['explained_diff'] > 0 ? '+' : '') . $fmtRp($row['explained_diff']) }}</strong></div>
                                    <div class="{{ $hasResidual ? 'text-danger fw-bold' : 'text-success' }}">
                                        Sisa: {{ ($row['residual_diff'] > 0 ? '+' : '') . $fmtRp($row['residual_diff']) }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                        @if(!$isSynced || $hasResidual)
                            <tr>
                                <td colspan="7" class="bg-light" style="font-size: 12px;">
                                    <strong>Keterangan selisih {{ $row['code'] }}:</strong>
                                    <ul class="mb-0 ps-3">
                                        @foreach($row['keterangan'] as $ket)
                                            <li>{{ $ket['label'] }} &mdash; {{ $ket['jumlah'] }} temuan, <strong>{{ \App\Support\KeteranganSelisih::rupiah($ket['impact']) }}</strong></li>
                                        @endforeach
                                        @if($hasResidual)
                                            <li class="text-danger">Belum terjelaskan {{ \App\Support\KeteranganSelisih::rupiah($row['residual_diff']) }}, perlu ditinjau manual.</li>
                                        @endif
                                    </ul>
                                    @if(!empty($row['keterangan']))
                                        <a href="#temuan-{{ str_replace('.', '-', $row['code']) }}">Lihat rincian transaksinya &darr;</a>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td>TOTAL SIMPANAN (3.1.1 + 3.1.2 + 2.1.1)</td>
                        <td class="text-end">{{ $fmtRp($totalSimpananSummary['member_aktif']) }}</td>
                        <td class="text-end text-warning-emphasis">{{ $fmtRp($totalSimpananSummary['member_nonaktif']) }}</td>
                        <td class="text-end">{{ $fmtRp($totalSimpananSummary['member_total']) }}</td>
                        <td class="text-end text-primary">{{ $fmtRp($totalSimpananSummary['neraca_lajur']) }}</td>
                        <td class="text-end">
                            @if(abs($totalSimpananSummary['diff_vs_all']) < 0.01)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Sinkron (Rp 0)</span>
                            @else
                                <span class="text-danger">{{ ($totalSimpananSummary['diff_vs_all'] > 0 ? '+' : '') . $fmtRp($totalSimpananSummary['diff_vs_all']) }}</span>
                            @endif
                            @if(abs($totalSimpananSummary['diff_vs_aktif'] - $totalSimpananSummary['diff_vs_all']) >= 0.01)
                                <div class="text-muted fw-normal" style="font-size: 11px;">
                                    Jika hanya Aktif: {{ ($totalSimpananSummary['diff_vs_aktif'] > 0 ? '+' : '') . $fmtRp($totalSimpananSummary['diff_vs_aktif']) }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end text-muted fw-normal">-</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

{{-- Card 2: Temuan Audit Penyebab Selisih --}}
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="mb-0 fw-bold" style="color: var(--smancir-blue);">
                <i class="fa-solid fa-magnifying-glass-chart me-1"></i> 2. Audit Otomatis Penyebab Selisih
            </h6>
            <small class="text-muted">Daftar transaksi/jurnal spesifik yang menyebabkan angka Neraca Lajur berbeda dari jumlah Buku Besar Pembantu.</small>
        </div>
        <span class="badge {{ count($audit['items']) > 0 ? 'bg-warning text-dark' : 'bg-success' }}">
            {{ count($audit['items']) }} Temuan
        </span>
    </div>
    <div class="card-body">
        @if($nonaktifTotals['count'] > 0)
            <div class="alert alert-warning py-2 mb-3" style="font-size: 13px;">
                <i class="fa-solid fa-user-slash me-1"></i>
                <strong>Catatan Anggota Nonaktif ({{ $nonaktifTotals['count'] }} guru):</strong>
                Ekspor PDF lama hanya menjumlahkan guru berstatus <em>Aktif</em>, padahal guru nonaktif masih memiliki saldo pada sistem sebesar
                Simp. Pokok <strong>{{ $fmtRp($nonaktifTotals['simp_pokok']) }}</strong>,
                Simp. Wajib <strong>{{ $fmtRp($nonaktifTotals['simp_wajib']) }}</strong>,
                Simp. Sukarela <strong>{{ $fmtRp($nonaktifTotals['simp_sukarela']) }}</strong>,
                Jasa Pinjaman <strong>{{ $fmtRp($nonaktifTotals['jasa_pinjaman']) }}</strong>,
                dan Sisa Pinjaman <strong>{{ $fmtRp($nonaktifTotals['sisa_pinjaman']) }}</strong>.
            </div>
        @endif

        @if(empty($audit['items']))
            <div class="alert alert-success mb-0" style="font-size: 13px;">
                <i class="fa-solid fa-circle-check me-1"></i>
                Tidak ditemukan selisih jurnal atau ketidaksinkronan transaksi antara tabel anggota dan Neraca Lajur pada periode cutoff ini.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 12.5px;">
                    <thead class="table-light">
                        <tr>
                            <th width="8%">Akun</th>
                            <th width="42%">Temuan &amp; Penjelasan</th>
                            <th width="14%" class="text-end">Di Neraca Lajur</th>
                            <th width="14%" class="text-end">Di Rekap Anggota</th>
                            <th width="12%" class="text-end">Dampak (NL - Angg)</th>
                            <th width="10%" class="text-center">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $akunSebelumnya = null; @endphp
                        @foreach($audit['items'] as $item)
                            <tr @if($akunSebelumnya !== $item['account_code']) id="temuan-{{ str_replace('.', '-', $item['account_code']) }}" @endif>
                                @php $akunSebelumnya = $item['account_code']; @endphp
                                <td class="text-center">
                                    <span class="badge bg-{{ $item['severity'] }}">{{ $item['account_code'] }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $item['title'] }}</div>
                                    <div class="text-muted">{{ $item['description'] }}</div>
                                </td>
                                <td class="text-end">{{ $fmtRp($item['gl_amount']) }}</td>
                                <td class="text-end">{{ $fmtRp($item['member_amount']) }}</td>
                                <td class="text-end fw-bold {{ $item['impact'] >= 0 ? 'text-danger' : 'text-warning-emphasis' }}">
                                    {{ ($item['impact'] > 0 ? '+' : '') . $fmtRp($item['impact']) }}
                                </td>
                                <td class="text-center">
                                    @if(!empty($item['is_closed']) && !empty($item['action']))
                                        <a href="{{ route('accounting.closing') }}" class="btn btn-outline-secondary btn-xs px-2 py-1" style="font-size: 11px;" title="Periode akuntansi tanggal transaksi ini sudah ditutup. Buka periode di menu Tutup Buku terlebih dahulu sebelum perbaikan otomatis.">
                                            <i class="fa-solid fa-lock me-1"></i>Periode Ditutup
                                        </a>
                                    @elseif($item['action'] === 'fix_topup_dana_cair')
                                        <form action="{{ route('accounting.rekapitulasi_anggota.reconcile') }}" method="POST" onsubmit="return confirm('Perbaiki dana_cair Top-Up dan sinkronkan jurnal 1.1.2?')">
                                            @csrf
                                            <input type="hidden" name="action" value="fix_topup_dana_cair">
                                            <input type="hidden" name="model_id" value="{{ $item['model_id'] }}">
                                            <button type="submit" class="btn btn-danger btn-xs px-2 py-1" style="font-size: 11px;">Perbaiki dana_cair</button>
                                        </form>
                                    @elseif($item['action'] === 'restore_transit_journal')
                                        <form action="{{ route('accounting.rekapitulasi_anggota.reconcile') }}" method="POST" onsubmit="return confirm('Pulihkan transaksi ini ke Hitung Semua dan buat ulang jurnalnya di Neraca Lajur?')">
                                            @csrf
                                            <input type="hidden" name="action" value="restore_transit_journal">
                                            <input type="hidden" name="transit_id" value="{{ $item['transit_id'] }}">
                                            <button type="submit" class="btn btn-primary btn-xs px-2 py-1" style="font-size: 11px;">Pulihkan &amp; Buat Jurnal</button>
                                        </form>
                                    @elseif($item['action'] === 'apply_exclude_delete_stale_journal')
                                        <div class="d-flex flex-column gap-1">
                                            <form action="{{ route('accounting.rekapitulasi_anggota.reconcile') }}" method="POST" onsubmit="return confirm('Hapus jurnal lama agar sesuai dengan status exclude Dana Transit saat ini?')">
                                                @csrf
                                                <input type="hidden" name="action" value="apply_exclude_delete_stale_journal">
                                                <input type="hidden" name="transit_id" value="{{ $item['transit_id'] }}">
                                                <button type="submit" class="btn btn-warning btn-xs px-2 py-1 w-100" style="font-size: 11px;">Hapus Jurnal Lama</button>
                                            </form>
                                            @if(!empty($item['alt_action']))
                                                <form action="{{ route('accounting.rekapitulasi_anggota.reconcile') }}" method="POST" onsubmit="return confirm('Ubah status Dana Transit kembali ke Hitung Semua?')">
                                                    @csrf
                                                    <input type="hidden" name="action" value="restore_transit_journal">
                                                    <input type="hidden" name="transit_id" value="{{ $item['transit_id'] }}">
                                                    <button type="submit" class="btn btn-outline-primary btn-xs px-2 py-1 w-100" style="font-size: 11px;">Pulihkan Hitung Semua</button>
                                                </form>
                                            @endif
                                        </div>
                                    @elseif($item['action'] === 'resync_source_journal')
                                        <form action="{{ route('accounting.rekapitulasi_anggota.reconcile') }}" method="POST" onsubmit="return confirm('Sinkronkan ulang jurnal sesuai data sumber?')">
                                            @csrf
                                            <input type="hidden" name="action" value="resync_source_journal">
                                            <input type="hidden" name="model_type" value="{{ $item['model_type'] }}">
                                            <input type="hidden" name="model_id" value="{{ $item['model_id'] }}">
                                            <button type="submit" class="btn btn-primary btn-xs px-2 py-1" style="font-size: 11px;">Sinkronkan Jurnal</button>
                                        </form>
                                    @elseif($item['action'] === 'delete_orphan_journal')
                                        <form action="{{ route('accounting.rekapitulasi_anggota.reconcile') }}" method="POST" onsubmit="return confirm('Hapus jurnal yatim ini dari Neraca Lajur?')">
                                            @csrf
                                            <input type="hidden" name="action" value="delete_orphan_journal">
                                            <input type="hidden" name="journal_id" value="{{ $item['journal_id'] }}">
                                            <button type="submit" class="btn btn-danger btn-xs px-2 py-1" style="font-size: 11px;">Hapus Jurnal Yatim</button>
                                        </form>
                                    @else
                                        <span class="text-muted" style="font-size: 11px;">Tinjau Manual</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Card 3: Tabel Rincian Per Anggota --}}
<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold" style="color: var(--smancir-blue);">
            <i class="fa-solid fa-users me-1"></i> 3. Rincian Saldo Simpanan, Jasa, dan Sisa Pinjaman per Anggota ({{ $filteredTotals['count'] }} Anggota)
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-dark">
                    <tr>
                        <th width="4%" class="text-center">No</th>
                        <th width="9%">Kode</th>
                        <th>Nama Anggota</th>
                        <th width="9%" class="text-center">Status</th>
                        <th width="10%" class="text-end">Simp. Pokok</th>
                        <th width="11%" class="text-end">Simp. Wajib</th>
                        <th width="11%" class="text-end">Simp. Sukarela</th>
                        <th width="12%" class="text-end">Jumlah Simpanan</th>
                        <th width="11%" class="text-end">Jasa Pinjaman</th>
                        <th width="12%" class="text-end">Sisa Pinjaman</th>
                        <th width="5%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($filteredRows as $idx => $r)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td><code>{{ $r['kode_anggota'] }}</code></td>
                            <td class="fw-semibold">{{ $r['nama_anggota'] }}</td>
                            <td class="text-center">
                                @if($r['status'] === 'aktif')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ ucfirst($r['status']) }}</span>
                                @endif
                            </td>
                            <td class="text-end">{{ $r['simp_pokok'] != 0 ? number_format($r['simp_pokok'], 0, ',', '.') : '-' }}</td>
                            <td class="text-end">{{ $r['simp_wajib'] != 0 ? number_format($r['simp_wajib'], 0, ',', '.') : '-' }}</td>
                            <td class="text-end">{{ $r['simp_sukarela'] != 0 ? number_format($r['simp_sukarela'], 0, ',', '.') : '-' }}</td>
                            <td class="text-end fw-bold">{{ $r['jumlah_simpanan'] != 0 ? number_format($r['jumlah_simpanan'], 0, ',', '.') : '-' }}</td>
                            <td class="text-end">{{ $r['jasa_pinjaman'] != 0 ? number_format($r['jasa_pinjaman'], 0, ',', '.') : '-' }}</td>
                            <td class="text-end fw-bold {{ $r['sisa_pinjaman'] < 0 ? 'text-danger' : 'text-primary' }}">
                                {{ $r['sisa_pinjaman'] != 0 ? number_format($r['sisa_pinjaman'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="text-center">
                                <a href="{{ route('accounting.buku_besar_pembantu', ['anggota_id' => $r['id'], 'end_date' => $maxDate]) }}" class="btn btn-outline-primary btn-xs px-2 py-0" title="Lihat Buku Besar Pembantu" style="font-size: 11px;">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">Tidak ada data anggota untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">TOTAL TABEL DITAMPILKAN ({{ $filteredTotals['count'] }} Guru)</td>
                        <td class="text-end">{{ number_format($filteredTotals['simp_pokok'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($filteredTotals['simp_wajib'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($filteredTotals['simp_sukarela'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($filteredTotals['jumlah_simpanan'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($filteredTotals['jasa_pinjaman'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($filteredTotals['sisa_pinjaman'], 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    @if($statusFilter !== 'semua' || $search !== '')
                        <tr class="table-secondary">
                            <td colspan="4" class="text-end">TOTAL SEMUA GURU AKTIF + NONAKTIF ({{ $allGuruTotals['count'] }} Guru)</td>
                            <td class="text-end">{{ number_format($allGuruTotals['simp_pokok'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($allGuruTotals['simp_wajib'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($allGuruTotals['simp_sukarela'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($allGuruTotals['jumlah_simpanan'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($allGuruTotals['jasa_pinjaman'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($allGuruTotals['sisa_pinjaman'], 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
