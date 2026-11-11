@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Buku Besar Pembantu</h4>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('accounting.rekapitulasi_anggota') }}" class="btn btn-outline-primary fw-bold"><i class="fa-solid fa-scale-balanced me-1"></i> Rekap &amp; Rekonsiliasi Neraca</a>
        <a href="#" data-bs-toggle="modal" data-bs-target="#modalExportSemua" class="btn btn-outline-danger fw-bold"><i class="fa-solid fa-file-zipper"></i> Export Semua Guru (ZIP)</a>
        @if($selectedGuru)
        <a href="{{ route('accounting.buku_besar_pembantu.print', request()->query()) }}" target="_blank" class="btn btn-outline-secondary fw-bold"><i class="fa-solid fa-print"></i> Cetak</a>
        @endif
    </div>
</div>

{{-- Modal Export Semua Guru --}}
<div class="modal fade" id="modalExportSemua" tabindex="-1" aria-labelledby="modalExportSemuaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background: linear-gradient(135deg, #0A3D73 0%, #1565C0 100%);">
                <h5 class="modal-title text-white fw-bold" id="modalExportSemuaLabel">
                    <i class="fa-solid fa-file-zipper me-2"></i>Export Buku Besar Pembantu — Semua Guru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formExportSemua" action="{{ route('accounting.buku_besar_pembantu.export_all') }}" method="GET">
                <input type="hidden" name="download_token" id="downloadTokenInput">
                <div class="modal-body">
                    <div class="alert alert-info py-2 mb-3" style="font-size: 12px;">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Sistem akan menghasilkan <strong>1 file PDF per anggota guru</strong> (berisi 5 sub buku besar pembantu), kemudian mengumpulkannya dalam <strong>1 file ZIP</strong> untuk di-download.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold" style="font-size: 13px;">Periode Mulai</label>
                            <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                            <small class="text-muted">Kosongkan untuk dari awal</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold" style="font-size: 13px;">Periode Akhir</label>
                            <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                            <small class="text-muted">Kosongkan untuk sampai sekarang</small>
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded-3 bg-light" style="font-size: 12px;">
                        <div class="form-check mb-2">
                            <input type="hidden" name="include_nonaktif" value="0">
                            <input class="form-check-input" type="checkbox" name="include_nonaktif" value="1" id="includeNonaktifExport" checked>
                            <label class="form-check-label fw-bold" for="includeNonaktifExport">
                                Sertakan Guru Nonaktif yang Memiliki Saldo/Riwayat Transaksi ({{ $guruList->where('status', '!=', 'aktif')->count() }} anggota)
                            </label>
                            <div class="text-muted" style="font-size: 11px;">Direkomendasikan aktif agar jumlah total rekapitulasi cocok dengan Neraca Lajur.</div>
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="fa-solid fa-users text-primary"></i>
                            <strong>Guru Aktif: {{ $guruList->where('status', 'aktif')->count() }} anggota &bull; Total Termasuk Riwayat Nonaktif: {{ $guruList->count() }} anggota</strong>
                        </div>
                        <div class="text-muted">
                            <i class="fa-solid fa-clock me-1"></i> Proses mungkin memakan waktu beberapa saat tergantung jumlah anggota.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-bold" id="btnExportSubmit">
                        <i class="fa-solid fa-download me-1"></i> Download ZIP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body">
        <form action="{{ route('accounting.buku_besar_pembantu') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" style="font-size:13px; font-weight:600;">Pilih Guru / Anggota</label>
                <select name="anggota_id" id="selectGuruPembantu" class="form-select" required>
                    <option value="">-- Pilih Guru --</option>
                    @foreach($guruList as $guru)
                        <option value="{{ $guru->id }}" {{ request('anggota_id') == $guru->id ? 'selected' : '' }}>
                            {{ $guru->kode_anggota }} - {{ $guru->nama_anggota }}{{ $guru->status !== 'aktif' ? ' [Nonaktif]' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size:13px; font-weight:600;">Periode Mulai</label>
                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size:13px; font-weight:600;">Periode Akhir</label>
                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary fw-bold w-100"><i class="fa-solid fa-filter"></i> Tampilkan</button>
            </div>
        </form>
    </div>
</div>

@if($selectedGuru)
{{-- Ringkasan Anggota --}}
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <table class="table table-borderless mb-0" style="font-size: 13px;">
                    <tr>
                        <td class="fw-bold text-muted" width="140">Nama Anggota</td>
                        <td>: <strong>{{ $selectedGuru->nama_anggota }}</strong></td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Kode Anggota</td>
                        <td>: {{ $selectedGuru->kode_anggota }}</td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">Jenis Anggota</td>
                        <td>: <span class="badge bg-primary">{{ ucfirst($selectedGuru->jenis_anggota) }}</span></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-8">
                @php
                    $saldoPokok = $entriesSimpananPokok->sum('credit') - $entriesSimpananPokok->sum('debit');
                    $saldoWajib = $entriesSimpananWajib->sum('credit') - $entriesSimpananWajib->sum('debit');
                    $saldoSukarela = $entriesSimpananSukarela->sum('credit') - $entriesSimpananSukarela->sum('debit');
                    $saldoJasa = $entriesJasa->sum('credit') - $entriesJasa->sum('debit');
                    $saldoAngsuran = $entriesAngsuranPokok->sum('debit') - $entriesAngsuranPokok->sum('credit');
                    $fmtRpCard = fn ($val) => ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs($val), 0, ',', '.');
                @endphp
                <div class="row g-2">
                    <div class="col">
                        <div class="border rounded-3 p-2 text-center bg-light">
                            <div class="text-muted fw-bold" style="font-size: 10px;">SIMP. POKOK</div>
                            <div class="fw-bold {{ $saldoPokok >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">{{ $fmtRpCard($saldoPokok) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="border rounded-3 p-2 text-center bg-light">
                            <div class="text-muted fw-bold" style="font-size: 10px;">SIMP. WAJIB</div>
                            <div class="fw-bold {{ $saldoWajib >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">{{ $fmtRpCard($saldoWajib) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="border rounded-3 p-2 text-center bg-light">
                            <div class="text-muted fw-bold" style="font-size: 10px;">SIMP. SUKARELA</div>
                            <div class="fw-bold {{ $saldoSukarela >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">{{ $fmtRpCard($saldoSukarela) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="border rounded-3 p-2 text-center bg-light">
                            <div class="text-muted fw-bold" style="font-size: 10px;">JASA PINJAMAN</div>
                            <div class="fw-bold {{ $saldoJasa >= 0 ? 'text-info' : 'text-danger' }}" style="font-size: 14px;">{{ $fmtRpCard($saldoJasa) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="border rounded-3 p-2 text-center" style="background: linear-gradient(135deg, #0A3D73 0%, #1565C0 100%);">
                            <div class="text-white fw-bold" style="font-size: 10px; opacity: 0.8;">SISA PINJAMAN</div>
                            <div class="fw-bold {{ $saldoAngsuran >= 0 ? 'text-white' : 'text-warning' }}" style="font-size: 14px;">{{ $fmtRpCard($saldoAngsuran) }}</div>
                            <div class="text-white" style="font-size: 9px; opacity: 0.7;">{{ $saldoAngsuran >= 0 ? 'Debit' : 'Kredit' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Tab Navigation --}}
<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white py-0 border-bottom">
        <ul class="nav nav-tabs card-header-tabs" id="subBukuTab" role="tablist" style="font-size: 13px;">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold py-3" id="tab-simpanan-pokok" data-bs-toggle="tab" data-bs-target="#pane-simpanan-pokok" type="button" role="tab">
                    <i class="fa-solid fa-coins text-warning me-1"></i>Simpanan Pokok
                    <span class="badge bg-secondary ms-1">{{ $entriesSimpananPokok->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold py-3" id="tab-simpanan-wajib" data-bs-toggle="tab" data-bs-target="#pane-simpanan-wajib" type="button" role="tab">
                    <i class="fa-solid fa-piggy-bank text-info me-1"></i>Simpanan Wajib
                    <span class="badge bg-secondary ms-1">{{ $entriesSimpananWajib->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold py-3" id="tab-simpanan-sukarela" data-bs-toggle="tab" data-bs-target="#pane-simpanan-sukarela" type="button" role="tab">
                    <i class="fa-solid fa-gift text-success me-1"></i>Simpanan Sukarela
                    <span class="badge bg-secondary ms-1">{{ $entriesSimpananSukarela->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold py-3" id="tab-jasa" data-bs-toggle="tab" data-bs-target="#pane-jasa" type="button" role="tab">
                    <i class="fa-solid fa-percent text-primary me-1"></i>Jasa Pinjaman
                    <span class="badge bg-secondary ms-1">{{ $entriesJasa->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold py-3" id="tab-angsuran" data-bs-toggle="tab" data-bs-target="#pane-angsuran" type="button" role="tab">
                    <i class="fa-solid fa-money-bill-wave text-danger me-1"></i>Angsuran Pokok
                    <span class="badge bg-secondary ms-1">{{ $entriesAngsuranPokok->count() }}</span>
                </button>
            </li>
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="tab-content" id="subBukuTabContent">

            {{-- Tab 1: Simpanan Pokok --}}
            <div class="tab-pane fade show active" id="pane-simpanan-pokok" role="tabpanel">
                @include('accounting.partials.sub-buku-tabel', ['entries' => $entriesSimpananPokok, 'judul' => 'Simpanan Pokok', 'icon' => 'fa-coins', 'iconColor' => 'text-warning'])
            </div>

            {{-- Tab 2: Simpanan Wajib --}}
            <div class="tab-pane fade" id="pane-simpanan-wajib" role="tabpanel">
                @include('accounting.partials.sub-buku-tabel', ['entries' => $entriesSimpananWajib, 'judul' => 'Simpanan Wajib', 'icon' => 'fa-piggy-bank', 'iconColor' => 'text-info'])
            </div>

            {{-- Tab 3: Simpanan Sukarela --}}
            <div class="tab-pane fade" id="pane-simpanan-sukarela" role="tabpanel">
                @include('accounting.partials.sub-buku-tabel', ['entries' => $entriesSimpananSukarela, 'judul' => 'Simpanan Sukarela', 'icon' => 'fa-gift', 'iconColor' => 'text-success'])
            </div>

            {{-- Tab 4: Jasa Pinjaman --}}
            <div class="tab-pane fade" id="pane-jasa" role="tabpanel">
                @include('accounting.partials.sub-buku-tabel', ['entries' => $entriesJasa, 'judul' => 'Jasa Pinjaman', 'icon' => 'fa-percent', 'iconColor' => 'text-primary'])

                {{-- Perhitungan Akumulasi Jasa Per Tahun --}}
                @if($entriesJasa && $entriesJasa->count() > 0)
                <div class="p-4 border-top bg-light bg-opacity-25">
                    <h6 class="fw-bold mb-3" style="color: var(--smancir-blue);"><i class="fa-solid fa-calendar-check me-2"></i>Akumulasi Jasa Pinjaman Per Tahun</h6>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
                        @php
                            $jasaPerTahunAdmin = $entriesJasa->groupBy(function($item) {
                                return date('Y', strtotime($item['tanggal']));
                            })->map(function($yearEntries) {
                                return $yearEntries->sum('credit') - $yearEntries->sum('debit');
                            })->sortKeysDesc();
                        @endphp
                        @foreach($jasaPerTahunAdmin as $tahun => $totalJasaTahun)
                            <div class="col">
                                <div class="border rounded-3 p-3 bg-white d-flex align-items-center justify-content-between shadow-sm">
                                    <div>
                                        <div class="text-muted fw-bold small" style="font-size: 10px; letter-spacing: 0.5px;">TAHUN {{ $tahun }}</div>
                                        <div class="fw-bold text-primary mt-1" style="font-size: 16px;">Rp {{ number_format($totalJasaTahun, 0, ',', '.') }}</div>
                                    </div>
                                    <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle">
                                        <i class="fa-solid fa-chart-line fa-lg"></i>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            {{-- Tab 5: Angsuran Pokok --}}
            <div class="tab-pane fade" id="pane-angsuran" role="tabpanel">
                @include('accounting.partials.sub-buku-tabel', ['entries' => $entriesAngsuranPokok, 'judul' => 'Angsuran Pokok', 'icon' => 'fa-money-bill-wave', 'iconColor' => 'text-danger'])
            </div>

        </div>
    </div>
</div>

{{-- Keterangan --}}
<div class="mt-3 d-flex gap-4 flex-wrap" style="font-size: 12px;">
    <span><i class="fa-solid fa-coins text-warning me-1"></i> Simpanan Pokok</span>
    <span><i class="fa-solid fa-piggy-bank text-info me-1"></i> Simpanan Wajib</span>
    <span><i class="fa-solid fa-gift text-success me-1"></i> Simpanan Sukarela</span>
    <span><i class="fa-solid fa-percent text-primary me-1"></i> Jasa Pinjaman</span>
    <span><i class="fa-solid fa-money-bill-wave text-danger me-1"></i> Angsuran Pokok</span>
</div>

@else
<div class="alert alert-info text-center py-5">
    <h5><i class="fa-solid fa-book-open-reader mb-3 fs-1 text-muted"></i></h5>
    <h6 class="fw-bold">Pilih Guru / Anggota Terlebih Dahulu</h6>
    <p class="text-muted" style="font-size: 13px;">Silakan pilih guru dari dropdown di atas untuk melihat detail Buku Besar Pembantu.<br>Buku ini mencatat seluruh transaksi simpanan dan pinjaman per anggota, dipisah menjadi <strong>5 sub buku</strong> sesuai standar akuntansi.</p>
</div>
@endif
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    /* Styling to make TomSelect fit beautifully into Bootstrap 5 form controls */
    .ts-wrapper.form-select {
        padding: 0 !important;
        border: none !important;
        background: none !important;
    }
    .ts-control {
        border-radius: 8px !important;
        padding: 8px 12px !important;
        border: 1px solid #dee2e6 !important;
        font-family: inherit !important;
        font-size: 14px !important;
    }
    .ts-dropdown {
        border-radius: 8px !important;
        font-size: 14px !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectEl = document.getElementById('selectGuruPembantu');
        if (selectEl) {
            new TomSelect(selectEl, {
                create: false,
                sortField: {
                    field: "text",
                    direction: "asc"
                },
                onChange: function(value) {
                    if (value) {
                        selectEl.closest('form').submit();
                    }
                }
            });
        }

        // Loading state & detection download selesai untuk modal export ZIP
        const formExport = document.getElementById('formExportSemua');
        const btnExport = document.getElementById('btnExportSubmit');
        const modalEl = document.getElementById('modalExportSemua');
        const tokenInput = document.getElementById('downloadTokenInput');

        if (formExport && btnExport) {
            formExport.addEventListener('submit', function() {
                const token = 'token_' + Date.now();
                if (tokenInput) tokenInput.value = token;

                btnExport.disabled = true;
                btnExport.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Memproses... Mohon tunggu';

                // Cek cookie secara berkala
                const checkInterval = setInterval(function() {
                    if (document.cookie.indexOf('download_completed=' + token) !== -1) {
                        clearInterval(checkInterval);
                        // Hapus cookie
                        document.cookie = 'download_completed=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';

                        // Reset tombol
                        btnExport.disabled = false;
                        btnExport.innerHTML = '<i class="fa-solid fa-download me-1"></i> Download ZIP';

                        // Tutup modal secara otomatis
                        if (modalEl && typeof bootstrap !== 'undefined') {
                            const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                            if (modalInstance) modalInstance.hide();
                        }
                    }
                }, 500);

                // Fallback reset & tutup modal setelah 60 detik
                setTimeout(function() {
                    clearInterval(checkInterval);
                    btnExport.disabled = false;
                    btnExport.innerHTML = '<i class="fa-solid fa-download me-1"></i> Download ZIP';
                    if (modalEl && typeof bootstrap !== 'undefined') {
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) modalInstance.hide();
                    }
                }, 60000);
            });
        }
    });
</script>
@endpush

