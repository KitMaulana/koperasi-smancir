@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-6">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);"><i class="fa-solid fa-arrows-spin me-2"></i>Dana Transit (Sirkulasi)</h4>
    </div>
    <div class="col-md-6">
        <div class="d-flex justify-content-end align-items-center">
            <button type="button" class="btn btn-primary fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahTransit" style="border-radius: 8px;">
                <i class="fa-solid fa-plus me-1"></i> Input Manual
            </button>
        </div>
    </div>
</div>

{{-- Filter Card --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-3">
        <form action="{{ route('dana-transit.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Cari Keterangan</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted" style="border-top-left-radius: 8px; border-bottom-left-radius: 8px;"><i class="fa fa-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Cari keterangan..." value="{{ request('search') }}" style="border-top-right-radius: 8px; border-bottom-right-radius: 8px; font-size: 14px;">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Periode Waktu</label>
                <select name="periode" class="form-select" id="filterPeriode" style="border-radius: 8px; font-size: 14px;">
                    <option value="semua" {{ request('periode') == 'semua' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="hari_ini" {{ request('periode') == 'hari_ini' ? 'selected' : '' }}>Harian (Hari Ini)</option>
                    <option value="minggu_ini" {{ request('periode') == 'minggu_ini' ? 'selected' : '' }}>Mingguan (Minggu Ini)</option>
                    <option value="bulan_ini" {{ request('periode') == 'bulan_ini' ? 'selected' : '' }}>Bulanan (Bulan Ini)</option>
                    <option value="tahun_ini" {{ request('periode') == 'tahun_ini' ? 'selected' : '' }}>Tahunan (Tahun Ini)</option>
                    <option value="custom" {{ request('periode') == 'custom' ? 'selected' : '' }}>Range Tanggal Kustom</option>
                </select>
            </div>
            <div class="col-md-2 date-range-inputs {{ request('periode') == 'custom' ? '' : 'd-none' }}">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Dari Tanggal</label>
                <input type="date" name="start_date" id="startDateInput" class="form-control" value="{{ request('start_date') }}" style="border-radius: 8px; font-size: 14px;">
            </div>
            <div class="col-md-2 date-range-inputs {{ request('periode') == 'custom' ? '' : 'd-none' }}">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Sampai Tanggal</label>
                <input type="date" name="end_date" id="endDateInput" class="form-control" value="{{ request('end_date') }}" style="border-radius: 8px; font-size: 14px;">
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Jenis</label>
                <select name="filter" class="form-select" style="border-radius: 8px; font-size: 14px;">
                    <option value="semua" {{ $filter == 'semua' ? 'selected' : '' }}>Semua</option>
                    <option value="masuk" {{ $filter == 'masuk' ? 'selected' : '' }}>Masuk</option>
                    <option value="keluar" {{ $filter == 'keluar' ? 'selected' : '' }}>Keluar</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Status Hitung</label>
                <select name="status_hitung" class="form-select" style="border-radius: 8px; font-size: 14px;">
                    <option value="semua" {{ $statusHitung == 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="none" {{ ($statusHitung == 'none' || $statusHitung == 'dihitung') ? 'selected' : '' }}>Hitung Semua</option>
                    <option value="dashboard" {{ $statusHitung == 'dashboard' ? 'selected' : '' }}>Abaikan di Dashboard Saja</option>
                    <option value="journal" {{ $statusHitung == 'journal' ? 'selected' : '' }}>Dashboard Saja (Tanpa Jurnal)</option>
                    <option value="all" {{ ($statusHitung == 'all' || $statusHitung == 'diabaikan') ? 'selected' : '' }}>Abaikan Semua</option>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Baris</label>
                <select name="per_page" class="form-select" style="border-radius: 8px; font-size: 14px;">
                    @foreach([10, 100, 1000] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto ms-auto d-flex">
                <button type="submit" class="btn btn-primary me-1 fw-bold px-3 shadow-sm" style="border-radius: 8px; height: 38px;">
                    <i class="fa fa-filter me-1"></i> Filter
                </button>
                @if(request('periode') || request('start_date') || request('end_date') || $filter !== 'semua' || $statusHitung !== 'semua' || request('search'))
                    <a href="{{ route('dana-transit.index') }}" class="btn btn-light border fw-bold px-3" style="border-radius: 8px; height: 38px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fa fa-times me-1"></i> Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-success text-white shadow-sm border-0 rounded-3">
            <div class="card-body p-3 text-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.8;">Total Dana Masuk</h6>
                <h4 class="mb-0 fw-bold">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-danger text-white shadow-sm border-0 rounded-3 mt-3 mt-md-0">
            <div class="card-body p-3 text-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.8;">Total Dana Keluar</h6>
                <h4 class="mb-0 fw-bold">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-secondary text-white shadow-sm border-0 rounded-3 mt-3 mt-md-0">
            <div class="card-body p-3 text-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.8;">Saldo Transit Saat Ini</h6>
                <h4 class="mb-0 fw-bold">Rp {{ number_format($saldoTransit, 0, ',', '.') }}</h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="3%"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                        <th width="4%">NO</th>
                        <th width="14%">WAKTU</th>
                        <th width="8%">JENIS</th>
                        <th width="13%">SUMBER</th>
                        <th width="14%">NOMINAL</th>
                        <th width="18%">KETERANGAN</th>
                        <th width="14%">LAWAN AKUN</th>
                        <th width="12%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksis as $index => $transaksi)
                    <tr class="{{ $transaksi->jenis == 'masuk' ? 'table-success-light' : 'table-danger-light' }}" @if($transaksi->exclude_mode === 'all') style="opacity: 0.75;" @endif>
                        <td><input type="checkbox" value="{{ $transaksi->id }}" class="form-check-input rowCheckbox"></td>
                        <td>{{ $transaksis->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold" style="font-size: 13px;">{{ date('d/m/Y', strtotime($transaksi->waktu_transaksi)) }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ date('H:i', strtotime($transaksi->waktu_transaksi)) }}</div>
                        </td>
                        <td>
                            @if($transaksi->jenis == 'masuk')
                                <span class="badge bg-success">Masuk</span>
                            @else
                                <span class="badge bg-danger">Keluar</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary text-capitalize">{{ $transaksi->sumber }}</span>
                        </td>
                        <td class="fw-bold text-{{ $transaksi->jenis == 'masuk' ? 'success' : 'danger' }}">
                            @if($transaksi->exclude_mode === 'all')
                                <span class="text-decoration-line-through text-muted" style="opacity: 0.7;">
                                    Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </span>
                                <span class="badge bg-danger text-white d-block mt-1 fw-semibold" style="font-size: 10px; width: fit-content;">Abaikan Semua</span>
                            @elseif($transaksi->exclude_mode === 'dashboard')
                                <span>
                                    Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </span>
                                <span class="badge bg-warning text-dark d-block mt-1 fw-semibold" style="font-size: 10px; width: fit-content;">Abaikan Dashboard Saja</span>
                            @elseif($transaksi->exclude_mode === 'journal')
                                <span>
                                    Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </span>
                                <span class="badge bg-info text-white d-block mt-1 fw-semibold" style="font-size: 10px; width: fit-content;">Dashboard Saja (Tanpa Jurnal)</span>
                            @else
                                Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                            @endif
                        </td>
                        <td>
                            <span style="font-size: 13px;">{{ $transaksi->keterangan ?? '-' }}</span>
                        </td>
                        <td>
                            @if($transaksi->exclude_mode === 'all')
                                <span class="badge bg-light text-muted border" style="font-size: 11px;">Tanpa Jurnal (Diabaikan Semua)</span>
                            @elseif($transaksi->exclude_mode === 'journal')
                                <span class="badge bg-light text-info border" style="font-size: 11px;">Tanpa Jurnal (Dashboard Saja)</span>
                            @elseif($transaksi->account)
                                <div class="fw-bold" style="font-size: 12px; color: var(--smancir-blue);">{{ $transaksi->account->code }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $transaksi->account->name }}</div>
                            @elseif($transaksi->sumber == 'manual')
                                <span class="badge bg-warning text-dark">Belum diset</span>
                            @else
                                <span class="text-muted" style="font-size: 11px;">Otomatis Sistem</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle fw-bold px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Ubah Status Perhitungan">
                                        @if($transaksi->exclude_mode === 'none')
                                            <i class="fa-solid fa-calculator text-success"></i>
                                        @elseif($transaksi->exclude_mode === 'dashboard')
                                            <i class="fa-solid fa-gauge-high text-warning"></i>
                                        @elseif($transaksi->exclude_mode === 'journal')
                                            <i class="fa-solid fa-chart-line text-info"></i>
                                        @else
                                            <i class="fa-solid fa-ban text-danger"></i>
                                        @endif
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <form action="{{ route('dana-transit.toggle-calculation', $transaksi->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="exclude_mode" value="none">
                                                <button type="submit" class="dropdown-item fw-bold @if($transaksi->exclude_mode === 'none') active @endif" style="font-size: 13px;">
                                                    <i class="fa-solid fa-calculator me-2 text-success"></i> Hitung di Dashboard & Laporan
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form action="{{ route('dana-transit.toggle-calculation', $transaksi->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="exclude_mode" value="dashboard">
                                                <button type="submit" class="dropdown-item fw-bold @if($transaksi->exclude_mode === 'dashboard') active @endif" style="font-size: 13px;">
                                                    <i class="fa-solid fa-gauge-high me-2 text-warning"></i> Abaikan Dashboard Saja
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form action="{{ route('dana-transit.toggle-calculation', $transaksi->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="exclude_mode" value="journal">
                                                <button type="submit" class="dropdown-item fw-bold @if($transaksi->exclude_mode === 'journal') active @endif" style="font-size: 13px;">
                                                    <i class="fa-solid fa-chart-line me-2 text-info"></i> Dashboard Saja (Tanpa Jurnal)
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form action="{{ route('dana-transit.toggle-calculation', $transaksi->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="exclude_mode" value="all">
                                                <button type="submit" class="dropdown-item fw-bold @if($transaksi->exclude_mode === 'all') active @endif" style="font-size: 13px;">
                                                    <i class="fa-solid fa-ban me-2 text-danger"></i> Abaikan Semua
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                                <button type="button" class="btn btn-outline-warning btn-sm fw-bold px-2" title="Edit" data-bs-toggle="modal" data-bs-target="#modalEditTransit{{ $transaksi->id }}">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('dana-transit.destroy', $transaksi->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ $transaksi->sumber == 'manual' ? 'Hapus transaksi ini?' : 'PERINGATAN: Ini adalah transaksi sistem. Hapus transaksi ini?' }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm fw-bold px-2" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>

                            <!-- Modal Edit Transit -->
                            <div class="modal fade" id="modalEditTransit{{ $transaksi->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form action="{{ route('dana-transit.update', $transaksi->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-content" style="border-radius: 12px; text-align: left;">
                                            <div class="modal-header border-bottom-0 pb-0">
                                                <h5 class="modal-title fw-bold">Edit Transaksi Dana Transit</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                @if($transaksi->sumber != 'manual')
                                                    <div class="alert alert-warning py-2 mb-3" style="font-size: 12px;">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Transaksi ini berasal dari sistem ({{ $transaksi->sumber }}). Mengedit di sini tidak akan mengubah data di modul asalnya.
                                                    </div>
                                                @endif
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Jenis Transaksi</label>
                                                    <select name="jenis" class="form-select" required>
                                                        <option value="masuk" {{ $transaksi->jenis == 'masuk' ? 'selected' : '' }}>Masuk (Penambahan Dana)</option>
                                                        <option value="keluar" {{ $transaksi->jenis == 'keluar' ? 'selected' : '' }}>Keluar (Pengurangan Dana)</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Waktu Transaksi</label>
                                                    <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ date('Y-m-d\TH:i', strtotime($transaksi->waktu_transaksi)) }}" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Nominal (Rp)</label>
                                                    <input type="text" class="form-control format-rupiah" data-target="realNominalTransitEdit{{ $transaksi->id }}" value="{{ number_format($transaksi->jumlah, 0, ',', '.') }}" required>
                                                    <input type="hidden" name="jumlah" id="realNominalTransitEdit{{ $transaksi->id }}" value="{{ $transaksi->jumlah }}" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Lawan Akun (Akun Jurnal)</label>
                                                    <select name="accounting_account_id" class="form-select" required>
                                                        <option value="" disabled>-- Pilih Akun --</option>
                                                        @foreach($accounts as $acc)
                                                            <option value="{{ $acc->id }}" {{ $transaksi->accounting_account_id == $acc->id ? 'selected' : '' }}>
                                                                {{ $acc->code }} - {{ $acc->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <div class="form-text" style="font-size: 11px;">Pilih akun yang akan berpasangan dengan Kas Utama di Jurnal Umum.</div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Status Perhitungan & Penjumlahan</label>
                                                    <select name="exclude_mode" id="exclude_mode{{ $transaksi->id }}" class="form-select" required>
                                                        <option value="none" {{ $transaksi->exclude_mode === 'none' ? 'selected' : '' }}>Hitung di Dashboard & Laporan Keuangan</option>
                                                        <option value="dashboard" {{ $transaksi->exclude_mode === 'dashboard' ? 'selected' : '' }}>Abaikan Penjumlahan di Dashboard Saja</option>
                                                        <option value="journal" {{ $transaksi->exclude_mode === 'journal' ? 'selected' : '' }}>Muncul di Dashboard Saja (Tanpa Jurnal)</option>
                                                        <option value="all" {{ $transaksi->exclude_mode === 'all' ? 'selected' : '' }}>Abaikan di Dashboard & Semua Laporan Keuangan</option>
                                                    </select>
                                                    <div class="form-text" style="font-size: 11px;">
                                                        Tentukan apakah transaksi ini harus dijumlahkan pada dashboard atau seluruh laporan keuangan.
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Keterangan</label>
                                                    <textarea name="keterangan" class="form-control" rows="3" required>{{ $transaksi->keterangan }}</textarea>
                                                </div>
                                                <div class="d-flex justify-content-end mt-4">
                                                    <button type="submit" class="btn btn-warning px-4 fw-bold">Simpan Perubahan</button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4">Belum ada transaksi dana transit.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted" style="font-size: 13px;">
                Menampilkan {{ $transaksis->firstItem() ?? 0 }} - {{ $transaksis->lastItem() ?? 0 }} dari {{ $transaksis->total() }} data
            </div>
            <div>
                {{ $transaksis->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
</div>

<!-- Modal Tambah Manual -->
<div class="modal fade" id="modalTambahTransit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('dana-transit.store') }}" method="POST">
            @csrf
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Input Dana Transit Manual</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        Gunakan input manual ini untuk dana tak terduga, penambahan saldo sirkulasi dari sumber luar, atau penyesuaian.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jenis Transaksi</label>
                        <select name="jenis" class="form-select" required>
                            <option value="masuk">Masuk (Penambahan Dana)</option>
                            <option value="keluar">Keluar (Pengurangan Dana)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Transaksi</label>
                        <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalTransit" required>
                        <input type="hidden" name="jumlah" id="realNominalTransit" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Lawan Akun (Akun Jurnal)</label>
                        <select name="accounting_account_id" class="form-select" required>
                            <option value="" selected disabled>-- Pilih Akun --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text" style="font-size: 11px;">
                            Contoh: Untuk **Pengeluaran ATK**, pilih akun **Beban ATK**.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" style="font-size:14px;">Status Perhitungan & Penjumlahan</label>
                        <select name="exclude_mode" id="exclude_mode" class="form-select" required>
                            <option value="none" selected>Hitung di Dashboard & Laporan Keuangan</option>
                            <option value="dashboard">Abaikan Penjumlahan di Dashboard Saja</option>
                            <option value="journal">Muncul di Dashboard Saja (Tanpa Jurnal)</option>
                            <option value="all">Abaikan di Dashboard & Semua Laporan Keuangan</option>
                        </select>
                        <div class="form-text" style="font-size: 11px;">
                            Tentukan apakah transaksi ini harus dijumlahkan pada dashboard atau seluruh laporan keuangan.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Dana awal sirkulasi / Pembelian ATK mendadak..." required></textarea>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold">Simpan Transaksi</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Floating Bulk Action Bar -->
<div id="bulkActionBar" class="card shadow border-0 position-fixed bottom-0 start-50 translate-middle-x mb-4 d-none" style="z-index: 1050; width: 90%; max-width: 600px; background-color: var(--smancir-blue); color: white; border-radius: 12px;">
    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-bold fs-5" id="selectedCount" style="color: #ffc107;">0</span> transaksi terpilih
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-warning btn-sm fw-bold dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa-solid fa-arrows-spin me-1"></i> Ubah Status
                </button>
                <ul class="dropdown-menu">
                    <li>
                        <button type="button" onclick="submitBulkAction('none')" class="dropdown-item fw-bold" style="font-size: 13px;">
                            <i class="fa-solid fa-calculator me-2 text-success"></i> Hitung di Dashboard & Laporan
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="submitBulkAction('dashboard')" class="dropdown-item fw-bold" style="font-size: 13px;">
                            <i class="fa-solid fa-gauge-high me-2 text-warning"></i> Abaikan Dashboard Saja
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="submitBulkAction('journal')" class="dropdown-item fw-bold" style="font-size: 13px;">
                            <i class="fa-solid fa-chart-line me-2 text-info"></i> Dashboard Saja (Tanpa Jurnal)
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="submitBulkAction('all')" class="dropdown-item fw-bold" style="font-size: 13px;">
                            <i class="fa-solid fa-ban me-2 text-danger"></i> Abaikan Semua
                        </button>
                    </li>
                </ul>
            </div>
            <button type="button" onclick="submitBulkAction('delete')" class="btn btn-danger btn-sm fw-bold">
                <i class="fa-solid fa-trash me-1"></i> Hapus
            </button>
        </div>
    </div>
</div>

<!-- Hidden Bulk Action Form -->
<form id="bulkActionForm" action="{{ route('dana-transit.bulk-action') }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="bulk_action" id="bulkActionValue">
    <div id="bulkActionIdsContainer"></div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle date range inputs based on selected period
    const filterPeriode = document.getElementById('filterPeriode');
    const dateRangeInputs = document.querySelectorAll('.date-range-inputs');
    const startDateInput = document.getElementById('startDateInput');
    const endDateInput = document.getElementById('endDateInput');

    function toggleDateRangeInputs() {
        if (filterPeriode && filterPeriode.value === 'custom') {
            dateRangeInputs.forEach(el => el.classList.remove('d-none'));
        } else {
            dateRangeInputs.forEach(el => el.classList.add('d-none'));
            if (startDateInput) startDateInput.value = '';
            if (endDateInput) endDateInput.value = '';
        }
    }

    if (filterPeriode) {
        filterPeriode.addEventListener('change', toggleDateRangeInputs);
    }

    const formatRupiahInputs = document.querySelectorAll('.format-rupiah');
    formatRupiahInputs.forEach(input => {
        const hiddenInput = document.getElementById(input.getAttribute('data-target'));
        
        input.addEventListener('input', function(e) {
            let val = this.value.replace(/[^0-9]/g, '');
            hiddenInput.value = val;
            if(val) {
                this.value = parseInt(val, 10).toLocaleString('id-ID');
            } else {
                this.value = '';
            }
        });
    });

    // Bulk action check/uncheck logic
    const selectAll = document.getElementById('selectAll');
    const rowCheckboxes = document.querySelectorAll('.rowCheckbox');
    const bulkActionBar = document.getElementById('bulkActionBar');
    const selectedCount = document.getElementById('selectedCount');

    function updateBulkActionBar() {
        const checkedCount = document.querySelectorAll('.rowCheckbox:checked').length;
        if (checkedCount > 0) {
            selectedCount.textContent = checkedCount;
            bulkActionBar.classList.remove('d-none');
        } else {
            bulkActionBar.classList.add('d-none');
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            rowCheckboxes.forEach(cb => {
                cb.checked = this.checked;
            });
            updateBulkActionBar();
        });
    }

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            if (!this.checked) {
                selectAll.checked = false;
            } else {
                const allChecked = document.querySelectorAll('.rowCheckbox:checked').length === rowCheckboxes.length;
                selectAll.checked = allChecked;
            }
            updateBulkActionBar();
        });
    });
});

function submitBulkAction(action) {
    const selectedIds = Array.from(document.querySelectorAll('.rowCheckbox:checked')).map(cb => cb.value);
    if (selectedIds.length === 0) return;

    let confirmMsg = '';
    if (action === 'delete') {
        confirmMsg = 'Apakah Anda yakin ingin menghapus semua transaksi terpilih secara massal?\nJurnal transaksi yang bersangkutan juga akan dihapus bersih.';
    } else if (action === 'none') {
        confirmMsg = 'Hitung kembali semua transaksi terpilih dalam dashboard & semua laporan keuangan?';
    } else if (action === 'dashboard') {
        confirmMsg = 'Abaikan penjumlahan di dashboard saja untuk semua transaksi terpilih?';
    } else if (action === 'journal') {
        confirmMsg = 'Munculkan di dashboard saja (tanpa jurnal) untuk semua transaksi terpilih?';
    } else if (action === 'all') {
        confirmMsg = 'Abaikan semua transaksi terpilih dari dashboard & semua laporan keuangan?';
    } else if (action === 'exclude') {
        confirmMsg = 'Abaikan semua transaksi terpilih dari perhitungan saldo dan laporan keuangan?';
    } else if (action === 'include') {
        confirmMsg = 'Hitung kembali semua transaksi terpilih dalam saldo dan laporan keuangan?';
    }

    if (!confirm(confirmMsg)) return;

    document.getElementById('bulkActionValue').value = action;
    const container = document.getElementById('bulkActionIdsContainer');
    container.innerHTML = ''; // clear

    selectedIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ids[]';
        input.value = id;
        container.appendChild(input);
    });

    document.getElementById('bulkActionForm').submit();
}
</script>

<style>
    .table-success-light { background-color: rgba(25, 135, 84, 0.05); }
    .table-danger-light { background-color: rgba(220, 53, 69, 0.05); }
</style>
@endsection
