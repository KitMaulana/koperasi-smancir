@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-6">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);"><i class="fa-solid fa-book me-2"></i>Buku Kas (Dana Transit)</h4>
        <div class="text-muted" style="font-size: 12px;">Catatan kas masuk &amp; keluar dengan saldo berjalan — saldonya harus sama dengan Kas Utama (1.1.1) di Neraca. Termasuk pemisahan pos dana khusus di dalam Kas.</div>
    </div>
    <div class="col-md-6 mt-2 mt-md-0">
        <div class="d-flex justify-content-md-end align-items-center gap-2 flex-wrap">
            <a href="{{ route('kas-opname.index') }}" class="btn btn-outline-success fw-bold px-3 shadow-sm" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-money-bill-wave me-1"></i> Kas Opname
            </a>
            <button class="btn btn-outline-primary fw-bold px-3 shadow-sm" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePosDanaKhusus" aria-expanded="true" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-layer-group me-1"></i> Tabel Pos Dana di Kas
            </button>
            <button type="button" class="btn btn-success fw-bold px-3 shadow-sm" onclick="openModalTransitWithPreset('alokasi_awal', '')" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-bookmark me-1"></i> Catat Pos Dana Khusus
            </button>
            <button type="button" class="btn btn-primary fw-bold px-3 shadow-sm" onclick="openModalTransitWithPreset('sirkulasi_kas', '')" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-plus me-1"></i> Input Manual
            </button>
        </div>
    </div>
</div>

{{-- Filter Card --}}
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-3">
        <form action="{{ route('dana-transit.index') }}" method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-md-2">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Cari Keterangan</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted" style="border-top-left-radius: 8px; border-bottom-left-radius: 8px;"><i class="fa fa-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Cari..." value="{{ request('search') }}" style="border-top-right-radius: 8px; border-bottom-right-radius: 8px; font-size: 13px;">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1 fw-bold text-primary" style="font-size: 11px; text-transform: uppercase;"><i class="fa-solid fa-filter-circle-dollar me-1"></i>Cek Akun / Pos Dana</label>
                <select name="account_id" class="form-select border-primary-subtle fw-semibold" style="border-radius: 8px; font-size: 13px;">
                    <option value="semua" {{ ($accountFilter ?? 'semua') == 'semua' ? 'selected' : '' }}>-- Semua Transaksi & Akun --</option>
                    <option value="pos_dana_khusus" {{ ($accountFilter ?? '') == 'pos_dana_khusus' ? 'selected' : '' }}>⭐ Semua Pos Dana Khusus (8 Dana SHU & Cadangan)</option>
                    <optgroup label="Pos Dana Alokasi SHU & Cadangan (Di Dalam Kas)">
                        @foreach($specialFundAccounts as $sfa)
                            <option value="{{ $sfa->id }}" {{ (string)($accountFilter ?? '') === (string)$sfa->id ? 'selected' : '' }}>
                                📌 {{ $sfa->code }} - {{ $sfa->name }}
                            </option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Akun Lainnya (Bagan Akun / COA)">
                        @php
                            $specialIds = $specialFundAccounts->pluck('id')->toArray();
                        @endphp
                        @foreach($accounts as $acc)
                            @if(!in_array($acc->id, $specialIds))
                                <option value="{{ $acc->id }}" {{ (string)($accountFilter ?? '') === (string)$acc->id ? 'selected' : '' }}>
                                    {{ $acc->code }} - {{ $acc->name }}
                                </option>
                            @endif
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Periode Waktu</label>
                <select name="periode" class="form-select" id="filterPeriode" style="border-radius: 8px; font-size: 13px;">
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
                <input type="date" name="start_date" id="startDateInput" class="form-control" value="{{ request('start_date') }}" style="border-radius: 8px; font-size: 13px;">
            </div>
            <div class="col-md-2 date-range-inputs {{ request('periode') == 'custom' ? '' : 'd-none' }}">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Sampai Tanggal</label>
                <input type="date" name="end_date" id="endDateInput" class="form-control" value="{{ request('end_date') }}" style="border-radius: 8px; font-size: 13px;">
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Jenis</label>
                <select name="filter" class="form-select" style="border-radius: 8px; font-size: 13px;">
                    <option value="semua" {{ $filter == 'semua' ? 'selected' : '' }}>Semua</option>
                    <option value="masuk" {{ $filter == 'masuk' ? 'selected' : '' }}>Masuk</option>
                    <option value="keluar" {{ $filter == 'keluar' ? 'selected' : '' }}>Keluar</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Status Hitung</label>
                <select name="status_hitung" class="form-select" style="border-radius: 8px; font-size: 13px;">
                    <option value="semua" {{ $statusHitung == 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="none" {{ ($statusHitung == 'none' || $statusHitung == 'dihitung') ? 'selected' : '' }}>Hitung Semua (Kas Fisik)</option>
                    <option value="alokasi_dana" {{ $statusHitung == 'alokasi_dana' ? 'selected' : '' }}>Alokasi Dana di Kas (Non-Tunai)</option>
                    <option value="dashboard" {{ $statusHitung == 'dashboard' ? 'selected' : '' }}>Abaikan di Dashboard Saja</option>
                    <option value="journal" {{ $statusHitung == 'journal' ? 'selected' : '' }}>Dashboard Saja (Tanpa Jurnal)</option>
                    <option value="all" {{ ($statusHitung == 'all' || $statusHitung == 'diabaikan') ? 'selected' : '' }}>Abaikan Semua</option>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label mb-1 fw-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Baris</label>
                <select name="per_page" class="form-select" style="border-radius: 8px; font-size: 13px;">
                    @foreach([10, 100, 1000] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto ms-auto d-flex">
                <button type="submit" class="btn btn-primary me-1 fw-bold px-3 shadow-sm" style="border-radius: 8px; height: 38px; font-size: 13px;">
                    <i class="fa fa-filter me-1"></i> Filter
                </button>
                @if(request('periode') || request('start_date') || request('end_date') || $filter !== 'semua' || $statusHitung !== 'semua' || ($accountFilter ?? 'semua') !== 'semua' || request('search') || request('fund_year'))
                    <a href="{{ route('dana-transit.index') }}" class="btn btn-light border fw-bold px-3" style="border-radius: 8px; height: 38px; font-size: 13px; display: inline-flex; align-items: center; justify-content: center;">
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

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="d-flex align-items-center flex-wrap gap-2 mb-2" style="font-size: 12px;">
    <span class="fw-bold text-secondary"><i class="fa-solid fa-book me-1"></i>Tahun Buku:</span>
    @foreach($tahunBukuList as $ty)
        @php
            $tyActive = request('periode') === 'custom'
                && request('start_date') === $ty . '-01-01'
                && request('end_date') === $ty . '-12-31';
        @endphp
        <a href="{{ route('dana-transit.index', array_merge(request()->except(['periode', 'start_date', 'end_date', 'page']), ['periode' => 'custom', 'start_date' => $ty . '-01-01', 'end_date' => $ty . '-12-31'])) }}"
           class="btn btn-sm {{ $tyActive ? 'btn-primary' : 'btn-outline-secondary' }} fw-bold py-0" style="font-size: 12px;">{{ $ty }}</a>
    @endforeach
    <span class="text-muted ms-1" style="font-size: 11px;">Saldo awal tahun buku otomatis = saldo akhir tahun sebelumnya.</span>
</div>

@if($tanpaJurnal['count'] > 0)
    <div class="alert alert-warning py-2 px-3 mb-2 d-flex align-items-center flex-wrap gap-2" style="font-size: 12.5px;">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>
            Ada <strong>{{ $tanpaJurnal['count'] }} transaksi "Dashboard Saja (Tanpa Jurnal)"</strong>
            (masuk Rp {{ number_format($tanpaJurnal['masuk'], 0, ',', '.') }}, keluar Rp {{ number_format($tanpaJurnal['keluar'], 0, ',', '.') }}).
            Transaksi ini tidak tercatat di Buku Besar, sehingga saldo Buku Kas berbeda dengan Kas di Neraca.
        </span>
        <a href="{{ route('dana-transit.index', ['status_hitung' => 'journal']) }}" class="btn btn-sm btn-outline-dark py-0 fw-bold ms-auto">Lihat transaksinya</a>
    </div>
@endif

<div class="d-flex align-items-center flex-wrap gap-2 mb-3" style="font-size: 12px;">
    <span class="fw-bold text-secondary"><i class="fa-solid fa-money-bill-wave me-1"></i>Kas Opname terakhir:</span>
    @if($lastOpname)
        <span>{{ $lastOpname->tanggal->locale('id')->translatedFormat('j F Y') }} — fisik Rp {{ number_format($lastOpname->saldo_fisik, 0, ',', '.') }},</span>
        @if($lastOpname->status === 'cocok')
            <span class="badge bg-success">Cocok dengan Buku Kas</span>
        @else
            <span class="badge {{ $lastOpname->status === 'lebih' ? 'bg-warning text-dark' : 'bg-danger' }}">
                Fisik {{ $lastOpname->status === 'lebih' ? 'lebih' : 'kurang' }} Rp {{ number_format(abs($lastOpname->selisih), 0, ',', '.') }}
            </span>
        @endif
        @if($lastOpname->tanggal->lt(now()->subMonth()->startOfDay()))
            <span class="text-danger fw-bold">· sudah lebih dari sebulan, lakukan kas opname lagi</span>
        @endif
    @else
        <span class="text-muted">belum pernah dilakukan.</span>
    @endif
    <a href="{{ route('kas-opname.index') }}" class="ms-1 fw-bold text-decoration-none">Lakukan kas opname &rarr;</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-success text-white shadow-sm border-0 rounded-3 h-100">
            <div class="card-body p-3 text-center d-flex flex-column justify-content-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.85;">Total Kas Masuk (Sirkulasi Fisik)</h6>
                <h4 class="mb-0 fw-bold text-nowrap" style="font-size: clamp(1.05rem, 1.4vw, 1.35rem);">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</h4>
                <div class="mt-1" style="font-size: 10px; opacity: 0.85;">Uang tunai/transfer masuk ke Kas</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white shadow-sm border-0 rounded-3 h-100">
            <div class="card-body p-3 text-center d-flex flex-column justify-content-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.85;">Total Kas Keluar</h6>
                <h4 class="mb-0 fw-bold text-nowrap" style="font-size: clamp(1.05rem, 1.4vw, 1.35rem);">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</h4>
                <div class="mt-1" style="font-size: 10px; opacity: 0.85;">Termasuk realisasi penggunaan dana</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white shadow-sm border-0 rounded-3 h-100" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
            <div class="card-body p-3 text-center d-flex flex-column justify-content-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.9;">Total Akumulasi Kas (Saldo Transit)</h6>
                @php
                    $fmtRp = fn ($v) => ($v < 0 ? '-Rp ' : 'Rp ') . number_format(abs($v), 0, ',', '.');
                    $fmtTgl = fn ($d) => $d->copy()->locale('id')->translatedFormat('j M Y');
                @endphp
                <h4 class="mb-0 fw-bold text-nowrap" style="font-size: clamp(1.05rem, 1.4vw, 1.35rem);">{{ $fmtRp($saldoTransit) }}</h4>
                <div class="mt-1" style="font-size: 10px; opacity: 0.9;">
                    @if($isPeriodFiltered)
                        @if($kasAwalPeriode)
                            <div>Saldo awal periode: <span class="fw-bold text-nowrap">{{ $fmtRp($kasAwalPeriode['saldo']) }}</span></div>
                        @endif
                        <div>Saldo akhir periode ({{ $fmtTgl($kasAkhir['tanggal']) }}): <span class="fw-bold text-nowrap">{{ $fmtRp($kasAkhir['saldo']) }}</span></div>
                    @elseif($kasAkhir['sumber'] === 'saldo_awal')
                        Saldo awal {{ $kasAkhir['jangkar'] }}: <span class="text-nowrap">{{ $fmtRp($kasAkhir['saldo_awal']) }}</span>
                        + mutasi sejak 1 Jan {{ $kasAkhir['jangkar'] }}: <span class="text-nowrap">{{ $fmtRp($kasAkhir['mutasi']) }}</span>
                    @else
                        Seluruh fisik uang di Kas Utama (1.1.1)
                    @endif
                </div>
                @foreach(collect([$kasAwalPeriode, $kasAkhir])->filter() as $titik)
                    @if(abs($titik['selisih']) >= 1)
                        <div class="mt-1 fw-bold" style="font-size: 9.5px; color: #fde68a;">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>Beda dengan Kas Neraca per {{ $fmtTgl($titik['tanggal']) }}
                            ({{ $fmtRp($titik['kas_neraca']) }}): selisih {{ $fmtRp($titik['selisih']) }}
                            @if(abs($titik['tanpa_jurnal']) >= 1)
                                — {{ $fmtRp($titik['tanpa_jurnal']) }} dari transaksi "Dashboard Saja (Tanpa Jurnal)"
                            @endif
                        </div>
                    @endif
                @endforeach
                @if(collect([$kasAwalPeriode, $kasAkhir])->filter()->every(fn ($t) => abs($t['selisih']) < 1))
                    <div class="mt-1" style="font-size: 9.5px; color: #bbf7d0;">
                        <i class="fa-solid fa-circle-check me-1"></i>Cocok dengan Kas Utama di Neraca
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 h-100" style="background: #f8fafc; border-left: 4px solid #0d9488 !important;">
            <div class="card-body p-3 d-flex flex-column justify-content-center">
                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                    <span class="text-muted fw-bold text-uppercase" style="font-size: 10px;"><i class="fa-solid fa-lock me-1 text-warning"></i>Dana Khusus:</span>
                    <span class="fw-bold text-dark text-nowrap" style="font-size: 12.5px;">Rp {{ number_format($totalDanaKhususDiKas, 0, ',', '.') }}</span>
                </div>
                <hr class="my-1 opacity-25">
                <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="text-muted fw-bold text-uppercase" style="font-size: 10px;"><i class="fa-solid fa-wallet me-1 text-success"></i>Kas Bebas:</span>
                    <span class="fw-bold text-nowrap {{ $kasOperasionalBebas >= 0 ? 'text-teal' : 'text-danger' }}" style="font-size: 12.5px; color: {{ $kasOperasionalBebas >= 0 ? '#0d9488' : '#dc3545' }};">
                        {{ $kasOperasionalBebas < 0 ? '-Rp ' . number_format(abs($kasOperasionalBebas), 0, ',', '.') : 'Rp ' . number_format($kasOperasionalBebas, 0, ',', '.') }}
                    </span>
                </div>
                <div class="text-muted mt-1" style="font-size: 10px;">
                    Kas Bebas = Akumulasi Kas &minus; Dana Khusus
                    @if($fundYear)
                        <br>Saldo kas akhir {{ $fundYear }}: {{ $fmtRp($kasBebasBasis['saldo']) }}
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Banner Ringkasan Akun Terpilih (Jika sedang memfilter 1 akun spesifik misal Dana Pendidikan) --}}
@if($selectedAccountStats && $selectedAccountObj)
<div class="card border-0 shadow-sm rounded-3 mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%); border-left: 5px solid #2563eb !important;">
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div>
                <span class="badge bg-primary mb-1">CEK AKUN / POS DANA KHUSUS DI DALAM KAS</span>
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-folder-open text-primary me-1"></i>
                    {{ $selectedAccountObj->code }} &mdash; {{ $selectedAccountObj->name }}
                </h5>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-primary fw-bold" onclick="openModalTransitWithPreset('alokasi_awal', '{{ $selectedAccountObj->id }}', 'Saldo Awal {{ $selectedAccountObj->name }}')">
                    <i class="fa-solid fa-flag me-1"></i> + Catat Saldo Awal
                </button>
                <button type="button" class="btn btn-sm btn-success fw-bold" onclick="openModalTransitWithPreset('alokasi_shu', '{{ $selectedAccountObj->id }}', 'Alokasi SHU Desember - {{ $selectedAccountObj->name }}')">
                    <i class="fa-solid fa-plus-circle me-1"></i> + Catat Alokasi SHU
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold" onclick="openModalTransitWithPreset('penggunaan_dana', '{{ $selectedAccountObj->id }}', 'Penggunaan {{ $selectedAccountObj->name }} untuk ')">
                    <i class="fa-solid fa-hand-holding-dollar me-1"></i> &minus; Catat Penggunaan Dana
                </button>
                <a href="{{ route('dana-transit.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">
                    Tampilkan Semua Kas
                </a>
            </div>
        </div>
        <div class="row g-2 mt-1">
            <div class="col-md-3">
                <div class="bg-white rounded-3 p-2 border shadow-xs">
                    <div class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Saldo Awal Tercatat</div>
                    <div class="fw-bold text-dark fs-6 text-nowrap">Rp {{ number_format($selectedAccountStats['saldo_awal'], 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="bg-white rounded-3 p-2 border shadow-xs">
                    <div class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Penggunaan (Keluar dari Kas)</div>
                    <div class="fw-bold text-danger fs-6 text-nowrap">Rp {{ number_format($selectedAccountStats['penggunaan'], 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="bg-white rounded-3 p-2 border shadow-xs">
                    <div class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Penambahan / Alokasi SHU</div>
                    <div class="fw-bold text-success fs-6 text-nowrap">Rp {{ number_format($selectedAccountStats['alokasi_shu'], 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="bg-white rounded-3 p-2 border border-primary">
                    <div class="text-primary fw-bold text-uppercase" style="font-size: 10px;">Saldo Akhir Mengendap di Kas</div>
                    <div class="fw-bold text-primary fs-6 text-nowrap">Rp {{ number_format($selectedAccountStats['saldo_akhir'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Tabel Rincian Pos Dana Khusus di Dalam Kas (Laporan Penjelasan Neraca) --}}
<div class="collapse show mb-4" id="collapsePosDanaKhusus">
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-0 fw-bold" style="color: var(--smancir-blue);">
                    <i class="fa-solid fa-scale-balanced me-2"></i>Rincian Pos Dana Khusus di Dalam Kas (Laporan Penjelasan Neraca)
                </h6>
                <div class="text-muted" style="font-size: 12px;">
                    Sesuai Prinsip Akuntansi Koperasi (Fund Accounting): Dana di bawah ini <strong>fisiknya tetap berada di dalam Kas Utama</strong>, namun dicatat porsinya masing-masing agar tidak tercampur dengan Kas Operasional Bebas.
                </div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <span class="text-muted fw-bold me-1" style="font-size: 12px;">Tahun Buku:</span>
                <a href="{{ route('dana-transit.index', array_merge(request()->except('fund_year'), ['fund_year' => ''])) }}" class="btn btn-sm {{ empty($fundYear) ? 'btn-primary' : 'btn-outline-secondary' }} fw-bold" style="font-size: 12px;">
                    Akumulasi Semua
                </a>
                @for($y = date('Y') - 1; $y <= date('Y'); $y++)
                    <a href="{{ route('dana-transit.index', array_merge(request()->except('fund_year'), ['fund_year' => $y])) }}" class="btn btn-sm {{ (int)($fundYear ?? 0) === $y ? 'btn-primary' : 'btn-outline-secondary' }} fw-bold" style="font-size: 12px;">
                        {{ $y }}
                    </a>
                @endfor
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light text-center align-middle">
                        <tr>
                            <th width="4%">NO</th>
                            <th width="24%" class="text-start">KETERANGAN POS DANA (AKUN)</th>
                            <th width="15%">AWAL {{ $fundYear ? $fundYear : 'TAHUN' }}</th>
                            <th width="15%">PENGGUNAAN (KELUAR KAS)</th>
                            <th width="15%">SHU DESEMBER / PENAMBAHAN</th>
                            <th width="15%">AKHIR {{ $fundYear ? $fundYear : 'TAHUN' }} (DI KAS)</th>
                            <th width="12%">AKSI / CEK</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($specialFundSummary['items'] as $idx => $fund)
                        <tr class="{{ (string)($accountFilter ?? '') === (string)$fund['account_id'] ? 'table-primary' : '' }}">
                            <td class="text-center fw-bold">{{ $idx + 1 }}</td>
                            <td>
                                <a href="{{ route('dana-transit.index', ['account_id' => $fund['account_id']]) }}" class="text-decoration-none fw-bold" style="color: var(--smancir-blue);">
                                    {{ strtoupper($fund['name']) }}
                                </a>
                                <div class="text-muted" style="font-size: 11px;">
                                    Kode COA: <span class="badge bg-light text-dark border">{{ $fund['code'] }}</span>
                                    &bull; {{ $fund['category'] === 'equity' ? 'Ekuitas / Cadangan' : 'Dana Alokasi SHU (Kewajiban)' }}
                                </div>
                            </td>
                            <td class="text-end fw-semibold text-nowrap">
                                {{ $fund['saldo_awal'] > 0 ? 'Rp ' . number_format($fund['saldo_awal'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="text-end fw-semibold text-danger text-nowrap">
                                {{ $fund['penggunaan'] > 0 ? 'Rp ' . number_format($fund['penggunaan'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="text-end fw-semibold text-success text-nowrap">
                                {{ $fund['alokasi_shu'] > 0 ? 'Rp ' . number_format($fund['alokasi_shu'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="text-end fw-bold text-nowrap {{ $fund['saldo_akhir'] >= 0 ? 'text-primary' : 'text-danger' }}" style="background-color: rgba(37, 99, 235, 0.04);">
                                Rp {{ number_format($fund['saldo_akhir'], 0, ',', '.') }}
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('dana-transit.index', ['account_id' => $fund['account_id']]) }}" class="btn btn-outline-primary fw-bold" title="Cek Riwayat Transaksi {{ $fund['name'] }}">
                                        <i class="fa-solid fa-magnifying-glass"></i> Cek
                                    </a>
                                    <button type="button" class="btn btn-outline-success fw-bold dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" title="Catat Alokasi atau Penggunaan">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" style="font-size: 12px;">
                                        <li>
                                            <button type="button" class="dropdown-item fw-semibold" onclick="openModalTransitWithPreset('alokasi_awal', '{{ $fund['account_id'] }}', 'Saldo Awal {{ $fund['name'] }}')">
                                                <i class="fa-solid fa-flag text-primary me-2"></i>Catat Saldo Awal (Di Dalam Kas)
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item fw-semibold" onclick="openModalTransitWithPreset('alokasi_shu', '{{ $fund['account_id'] }}', 'Alokasi SHU Desember - {{ $fund['name'] }}')">
                                                <i class="fa-solid fa-plus-circle text-success me-2"></i>Catat Penambahan SHU Desember (Di Dalam Kas)
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <button type="button" class="dropdown-item fw-semibold text-danger" onclick="openModalTransitWithPreset('penggunaan_dana', '{{ $fund['account_id'] }}', 'Penggunaan {{ $fund['name'] }} untuk ')">
                                                <i class="fa-solid fa-hand-holding-dollar text-danger me-2"></i>Catat Penggunaan / Pencairan Dana (Keluar Kas)
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="2" class="text-end">JUMLAH POS DANA KHUSUS DI DALAM KAS</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($specialFundSummary['totals']['saldo_awal'], 0, ',', '.') }}</td>
                            <td class="text-end text-danger text-nowrap">Rp {{ number_format($specialFundSummary['totals']['penggunaan'], 0, ',', '.') }}</td>
                            <td class="text-end text-success text-nowrap">Rp {{ number_format($specialFundSummary['totals']['alokasi_shu'], 0, ',', '.') }}</td>
                            <td class="text-end text-primary fs-6 text-nowrap">Rp {{ number_format($specialFundSummary['totals']['saldo_akhir'], 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light border-top py-2 px-3" style="font-size: 11.5px;">
            <i class="fa-solid fa-circle-info text-primary me-1"></i>
            <strong>Cara Kerja Sesuai Standar Akuntansi Koperasi:</strong>
            Saat mencatat <strong>Saldo Awal</strong> atau <strong>Alokasi SHU Desember</strong> pada pos dana (misal <em>Dana Pendidikan</em>), sistem hanya mencatat pengikatan/alokasi dana (<em>Earmarked Fund</em>) di buku besar tanpa menggandakan nominal Kas Utama. Saat dana tersebut dipakai (<strong>Penggunaan Dana</strong>), barulah saldo <em>Dana Pendidikan</em> dan <em>Kas Utama</em> berkurang bersamaan.
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">

        <ul class="nav nav-tabs mb-3" style="font-size: 13px;">
            <li class="nav-item">
                <a class="nav-link fw-bold {{ $tab === 'kas' ? 'active' : '' }}"
                   href="{{ route('dana-transit.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'kas', 'status_hitung' => $statusHitung === 'alokasi_dana' ? 'semua' : $statusHitung])) }}">
                    <i class="fa-solid fa-book me-1"></i>Transaksi Kas
                    <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">{{ $tabCounts['kas'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-bold {{ $tab === 'alokasi' ? 'active' : '' }}"
                   href="{{ route('dana-transit.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'alokasi'])) }}">
                    <i class="fa-solid fa-bookmark me-1"></i>Alokasi Pos Dana (Non-Kas)
                    <span class="badge bg-primary-subtle text-primary-emphasis ms-1">{{ $tabCounts['alokasi'] }}</span>
                </a>
            </li>
        </ul>
        @if($tab === 'alokasi')
            <div class="alert alert-info py-2 mb-3" style="font-size: 12px;">
                <i class="fa-solid fa-circle-info me-1"></i>
                Baris di tab ini hanya mencatat <strong>peruntukan dana</strong> (Saldo Awal Pos Dana, Alokasi SHU, Penyesuaian). Uangnya sudah ada di Kas Utama, jadi baris ini <strong>tidak mengubah saldo Buku Kas</strong>.
            </div>
        @else
            <div class="text-muted mb-2" style="font-size: 11.5px;">
                <i class="fa-solid fa-circle-info me-1"></i>Kolom <strong>Saldo</strong> = saldo Buku Kas setelah transaksi tersebut (urut waktu), tidak terpengaruh filter. Baris bertanda "—" tidak mengubah kas.
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="3%"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                        <th width="4%">NO</th>
                        <th width="12%">WAKTU</th>
                        <th width="8%">JENIS</th>
                        <th width="11%">SUMBER</th>
                        <th width="13%">NOMINAL</th>
                        @if($tab === 'kas')
                            <th width="12%" class="text-end">SALDO</th>
                        @endif
                        <th width="16%">KETERANGAN</th>
                        <th width="12%">LAWAN AKUN</th>
                        <th width="11%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksis as $index => $transaksi)
                    <tr class="{{ $transaksi->isNonCashAllocation() ? 'table-info-light' : ($transaksi->jenis == 'masuk' ? 'table-success-light' : 'table-danger-light') }}" @if($transaksi->exclude_mode === 'all') style="opacity: 0.75;" @endif>
                        <td><input type="checkbox" value="{{ $transaksi->id }}" class="form-check-input rowCheckbox"></td>
                        <td>{{ $transaksis->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold" style="font-size: 13px;">{{ date('d/m/Y', strtotime($transaksi->waktu_transaksi)) }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ date('H:i', strtotime($transaksi->waktu_transaksi)) }}</div>
                        </td>
                        <td>
                            @if($transaksi->isNonCashAllocation())
                                <span class="badge bg-primary"><i class="fa-solid fa-bookmark me-1"></i>Alokasi Pos</span>
                            @elseif($transaksi->jenis == 'masuk')
                                <span class="badge bg-success">Masuk</span>
                            @else
                                <span class="badge bg-danger">Keluar</span>
                            @endif
                        </td>
                        <td>
                            @if($transaksi->sumber === 'alokasi_awal')
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Saldo Awal Dana</span>
                            @elseif($transaksi->sumber === 'alokasi_shu')
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Alokasi SHU</span>
                            @elseif($transaksi->sumber === 'penggunaan_dana')
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Penggunaan Dana</span>
                            @else
                                <span class="badge bg-secondary text-capitalize">{{ $transaksi->sumber }}</span>
                            @endif
                        </td>
                        <td class="fw-bold text-nowrap {{ $transaksi->isNonCashAllocation() ? 'text-primary' : ($transaksi->jenis == 'masuk' ? 'text-success' : 'text-danger') }}">
                            @if($transaksi->exclude_mode === 'all')
                                <span class="text-decoration-line-through text-muted text-nowrap" style="opacity: 0.7;">
                                    Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </span>
                                <span class="badge bg-danger text-white d-block mt-1 fw-semibold" style="font-size: 10px; width: fit-content;">Abaikan Semua</span>
                            @elseif($transaksi->isNonCashAllocation())
                                <span class="text-nowrap">
                                    Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </span>
                                <span class="badge bg-primary text-white d-block mt-1 fw-semibold" style="font-size: 10px; width: fit-content;">Pencatatan Dana (Tetap di Kas)</span>
                            @elseif($transaksi->exclude_mode === 'dashboard')
                                <span class="text-nowrap">
                                    Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </span>
                                <span class="badge bg-warning text-dark d-block mt-1 fw-semibold" style="font-size: 10px; width: fit-content;">Abaikan Dashboard Saja</span>
                            @elseif($transaksi->exclude_mode === 'journal')
                                <span class="text-nowrap">
                                    Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                                </span>
                                <span class="badge bg-info text-white d-block mt-1 fw-semibold" style="font-size: 10px; width: fit-content;">Dashboard Saja (Tanpa Jurnal)</span>
                            @else
                                <span class="text-nowrap">Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}</span>
                            @endif
                        </td>
                        @if($tab === 'kas')
                            @php $sb = $saldoBerjalan[$transaksi->id] ?? null; @endphp
                            <td class="text-end text-nowrap {{ $sb && $sb['kas'] ? 'fw-bold' : 'text-muted' }}" style="font-size: 12.5px;">
                                @if($sb && $sb['kas'])
                                    <span class="{{ $sb['saldo'] < 0 ? 'text-danger' : '' }}">{{ $sb['saldo'] < 0 ? '-' : '' }}Rp {{ number_format(abs($sb['saldo']), 0, ',', '.') }}</span>
                                @else
                                    <span title="Tidak mengubah saldo kas">—</span>
                                @endif
                            </td>
                        @endif
                        <td>
                            <span style="font-size: 13px;">{{ $transaksi->keterangan ?? '-' }}</span>
                        </td>
                        <td>
                            @if($transaksi->exclude_mode === 'all')
                                <span class="badge bg-light text-muted border" style="font-size: 11px;">Tanpa Jurnal (Diabaikan Semua)</span>
                                @if(in_array($transaksi->sumber, ['simpanan', 'pinjaman', 'angsuran']))
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-block mt-1" style="font-size: 10px; width: fit-content;" title="Data di Buku Besar Pembantu tetap menghitung transaksi ini, sedangkan jurnal Neraca Lajur dinonaktifkan.">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>Selisih Neraca vs Rekap Anggota
                                    </span>
                                @endif
                            @elseif($transaksi->exclude_mode === 'journal')
                                <span class="badge bg-light text-info border" style="font-size: 11px;">Tanpa Jurnal (Dashboard Saja)</span>
                                @if(in_array($transaksi->sumber, ['simpanan', 'pinjaman', 'angsuran']))
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-block mt-1" style="font-size: 10px; width: fit-content;" title="Data di Buku Besar Pembantu tetap menghitung transaksi ini, sedangkan jurnal Neraca Lajur dinonaktifkan.">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>Selisih Neraca vs Rekap Anggota
                                    </span>
                                @endif
                            @elseif($transaksi->account)
                                <a href="{{ route('dana-transit.index', ['account_id' => $transaksi->accounting_account_id]) }}" class="text-decoration-none">
                                    <div class="fw-bold" style="font-size: 12px; color: var(--smancir-blue);">{{ $transaksi->account->code }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $transaksi->account->name }}</div>
                                </a>
                                @if(isset($kasAccountId) && $transaksi->accounting_account_id === $kasAccountId)
                                    <span class="badge bg-danger d-block mt-1" style="font-size: 10px; width: fit-content;" title="Debit &amp; Kredit ke 1.1.1 saling menghapus di Neraca">
                                        Lawan akun 1.1.1 = efek Rp 0 di Neraca
                                    </span>
                                @endif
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
                                        @elseif($transaksi->exclude_mode === 'alokasi_dana')
                                            <i class="fa-solid fa-bookmark text-primary"></i>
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
                                                    <i class="fa-solid fa-calculator me-2 text-success"></i> Hitung di Dashboard & Laporan (Kas Fisik)
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form action="{{ route('dana-transit.toggle-calculation', $transaksi->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="exclude_mode" value="alokasi_dana">
                                                <button type="submit" class="dropdown-item fw-bold @if($transaksi->exclude_mode === 'alokasi_dana') active @endif" style="font-size: 13px;">
                                                    <i class="fa-solid fa-bookmark me-2 text-primary"></i> Alokasi Dana di Dalam Kas (Tanpa Tambah Kas)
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
                                        @if($isSuperAdmin || $transaksi->exclude_mode === 'journal')
                                        <li>
                                            <form action="{{ route('dana-transit.toggle-calculation', $transaksi->id) }}" method="POST"
                                                  onsubmit="return confirm('Transaksi tanpa jurnal tidak tercatat di Buku Besar, sehingga saldo Buku Kas akan berbeda dengan Kas di Neraca. Lanjutkan?')">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="exclude_mode" value="journal">
                                                <button type="submit" class="dropdown-item fw-bold @if($transaksi->exclude_mode === 'journal') active @endif" style="font-size: 13px;">
                                                    <i class="fa-solid fa-chart-line me-2 text-info"></i> Dashboard Saja (Tanpa Jurnal) <span class="badge bg-warning text-dark ms-1">Super Admin</span>
                                                </button>
                                            </form>
                                        </li>
                                        @endif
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
                                <form action="{{ route('dana-transit.destroy', $transaksi->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana']) ? 'Hapus transaksi ini?' : 'PERINGATAN: Ini adalah transaksi sistem. Hapus transaksi ini?' }}')">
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
                                                @php $menuAsal = $barisTerkunci[$transaksi->id] ?? null; @endphp
                                                @if($menuAsal)
                                                    <div class="alert alert-warning py-2 mb-3" style="font-size: 12px;">
                                                        <i class="fa-solid fa-lock me-1"></i> Transaksi ini berasal dari data {{ $transaksi->sumber }}. <strong>Jenis, tanggal, dan nominal dikunci</strong> agar sama dengan jurnal. Ubah lewat menu <strong>{{ $menuAsal }}</strong>.
                                                    </div>
                                                @elseif(!in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana']))
                                                    <div class="alert alert-warning py-2 mb-3" style="font-size: 12px;">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Transaksi ini berasal dari sistem ({{ $transaksi->sumber }}). Mengedit di sini tidak akan mengubah data di modul asalnya.
                                                    </div>
                                                @else
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold text-primary" style="font-size:13px;">Kategori Pencatatan</label>
                                                        <select name="kategori_pencatatan" class="form-select kategori-pencatatan-select" data-jenis-target="editJenis{{ $transaksi->id }}" data-exclude-target="exclude_mode{{ $transaksi->id }}">
                                                            <option value="sirkulasi_kas" {{ $transaksi->sumber === 'manual' && $transaksi->exclude_mode !== 'alokasi_dana' ? 'selected' : '' }}>1. Transaksi Kas Masuk / Keluar Biasa (Sirkulasi Fisik)</option>
                                                            <option value="alokasi_awal" {{ $transaksi->sumber === 'alokasi_awal' ? 'selected' : '' }}>2. Pencatatan Saldo Awal Pos Dana Khusus (Hanya Pencatatan — Dana Tetap di Kas)</option>
                                                            <option value="alokasi_shu" {{ $transaksi->sumber === 'alokasi_shu' || ($transaksi->sumber === 'manual' && $transaksi->exclude_mode === 'alokasi_dana') ? 'selected' : '' }}>3. Pencatatan Alokasi SHU Desember ke Pos Dana (Hanya Pencatatan — Dana Tetap di Kas)</option>
                                                            <option value="penggunaan_dana" {{ $transaksi->sumber === 'penggunaan_dana' ? 'selected' : '' }}>4. Penggunaan / Pencairan Pos Dana Khusus (Keluar dari Kas & Potong Saldo Dana)</option>
                                                        </select>
                                                    </div>
                                                @endif
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Jenis Transaksi</label>
                                                    @if($menuAsal)
                                                        <input type="hidden" name="jenis" value="{{ $transaksi->jenis }}">
                                                    @endif
                                                    <select name="jenis" id="editJenis{{ $transaksi->id }}" class="form-select" required @disabled($menuAsal)>
                                                        <option value="masuk" {{ $transaksi->jenis == 'masuk' ? 'selected' : '' }}>Masuk (Penambahan Dana / Alokasi)</option>
                                                        <option value="keluar" {{ $transaksi->jenis == 'keluar' ? 'selected' : '' }}>Keluar (Pengurangan Dana / Penggunaan)</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Waktu Transaksi</label>
                                                    <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ date('Y-m-d\TH:i', strtotime($transaksi->waktu_transaksi)) }}" required @readonly($menuAsal)>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Nominal (Rp)</label>
                                                    <input type="text" class="form-control format-rupiah" data-target="realNominalTransitEdit{{ $transaksi->id }}" value="{{ number_format($transaksi->jumlah, 0, ',', '.') }}" required @readonly($menuAsal)>
                                                    <input type="hidden" name="jumlah" id="realNominalTransitEdit{{ $transaksi->id }}" value="{{ $transaksi->jumlah }}" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Lawan Akun / Pos Dana (Akun Jurnal)</label>
                                                    @php
                                                        $isInvalidKasOpposing = isset($kasAccountId) && $transaksi->accounting_account_id === $kasAccountId;
                                                    @endphp
                                                    @if($isInvalidKasOpposing)
                                                        <div class="alert alert-danger py-2 px-3 mb-2" style="font-size: 12px;">
                                                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                                            Saat ini transaksi memakai <strong>1.1.1 - Kas Utama</strong> sebagai Lawan Akun sehingga Debit &amp; Kredit masuk ke akun yang sama (saldo Kas di Neraca bertambah <strong>Rp 0</strong>). Silakan ganti ke <strong>3.1.3 - Modal Awal Tahun</strong> (untuk Saldo Awal Kas) atau akun sumber/pengeluaran yang sesuai.
                                                        </div>
                                                    @endif
                                                    <select name="accounting_account_id" class="form-select" required>
                                                        @if($isInvalidKasOpposing)
                                                            <option value="" selected disabled>-- Wajib Ubah: 1.1.1 Kas Utama tidak boleh menjadi Lawan Akun --</option>
                                                        @else
                                                            <option value="" disabled>-- Pilih Akun --</option>
                                                        @endif
                                                        <optgroup label="Pos Dana Alokasi SHU & Cadangan (Di Dalam Kas)">
                                                            @foreach($specialFundAccounts as $sfa)
                                                                <option value="{{ $sfa->id }}" {{ $transaksi->accounting_account_id == $sfa->id ? 'selected' : '' }}>
                                                                    📌 {{ $sfa->code }} - {{ $sfa->name }}
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                        <optgroup label="Akun Lainnya (COA)">
                                                            @foreach(($opposingAccounts ?? $accounts) as $acc)
                                                                @if(!in_array($acc->id, $specialIds))
                                                                    <option value="{{ $acc->id }}" {{ $transaksi->accounting_account_id == $acc->id ? 'selected' : '' }}>
                                                                        {{ $acc->code }} - {{ $acc->name }}
                                                                    </option>
                                                                @endif
                                                            @endforeach
                                                        </optgroup>
                                                    </select>
                                                    <div class="form-text" style="font-size: 11px;">Sisi Kas (<strong>1.1.1 Kas Utama</strong>) dicatat otomatis untuk Sirkulasi Fisik. Untuk <strong>Saldo Awal Kas Fisik</strong>, pilih <strong>3.1.3 - Modal Awal Tahun</strong>; untuk Pos Dana Khusus, pilih posnya (misal <strong>2.2.4 - Dana Pendidikan</strong>).</div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Status Perhitungan & Penjumlahan</label>
                                                    <select name="exclude_mode" id="exclude_mode{{ $transaksi->id }}" class="form-select" required>
                                                        <option value="none" {{ $transaksi->exclude_mode === 'none' ? 'selected' : '' }}>Hitung di Dashboard & Laporan Keuangan (Kas Fisik)</option>
                                                        <option value="alokasi_dana" {{ $transaksi->exclude_mode === 'alokasi_dana' ? 'selected' : '' }}>Alokasi Dana di Dalam Kas (Hanya Pencatatan Pos Dana — Tanpa Tambah Kas Fisik)</option>
                                                        <option value="dashboard" {{ $transaksi->exclude_mode === 'dashboard' ? 'selected' : '' }}>Abaikan Penjumlahan di Dashboard Saja</option>
                                                        <option value="journal" {{ $transaksi->exclude_mode === 'journal' ? 'selected' : '' }} {{ !$isSuperAdmin && $transaksi->exclude_mode !== 'journal' ? 'disabled' : '' }}>Muncul di Dashboard Saja (Tanpa Jurnal) — khusus Super Admin, membuat Buku Kas beda dengan Neraca</option>
                                                        <option value="all" {{ $transaksi->exclude_mode === 'all' ? 'selected' : '' }}>Abaikan di Dashboard & Semua Laporan Keuangan</option>
                                                    </select>
                                                    <div class="form-text" style="font-size: 11px;">
                                                        Pilih <strong>Alokasi Dana di Dalam Kas</strong> jika uangnya sudah ada di Kas Utama dan hanya ingin mencatat saldo pos dananya (misal Dana Pendidikan).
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
                        <td colspan="{{ $tab === 'kas' ? 10 : 9 }}" class="text-center py-4">
                            {{ $tab === 'kas' ? 'Belum ada transaksi kas.' : 'Belum ada pencatatan alokasi pos dana.' }}
                        </td>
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
                    <h5 class="modal-title fw-bold" id="modalTambahTransitTitle">Input Dana Transit & Pos Dana</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 mb-3" id="modalTambahTransitHelp" style="font-size: 12px;">
                        Pilih <strong>Kategori Pencatatan</strong> di bawah ini: apakah untuk transaksi kas fisik masuk/keluar, atau untuk mencatat alokasi/penggunaan <strong>Pos Dana Khusus</strong> (seperti Dana Pendidikan, Dana Sosial, Dana Cadangan) yang uangnya berada di dalam Kas.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-primary" style="font-size:13.5px;">Kategori Pencatatan</label>
                        <select name="kategori_pencatatan" id="addKategoriPencatatan" class="form-select border-primary-subtle fw-semibold kategori-pencatatan-select" data-jenis-target="addJenisTransaksi" data-exclude-target="addExcludeMode">
                            <option value="sirkulasi_kas">1. Transaksi Kas Masuk / Keluar Biasa (Sirkulasi Fisik)</option>
                            <option value="alokasi_awal">2. Pencatatan Saldo Awal Pos Dana Khusus (Hanya Pencatatan — Dana Tetap di Kas)</option>
                            <option value="alokasi_shu">3. Pencatatan Alokasi SHU Desember ke Pos Dana (Hanya Pencatatan — Dana Tetap di Kas)</option>
                            <option value="penggunaan_dana">4. Penggunaan / Pencairan Pos Dana Khusus (Keluar dari Kas & Potong Saldo Dana)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jenis Transaksi</label>
                        <select name="jenis" id="addJenisTransaksi" class="form-select" required>
                            <option value="masuk">Masuk (Penambahan Dana / Pencatatan Alokasi)</option>
                            <option value="keluar">Keluar (Pengurangan Dana / Penggunaan Dana)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Transaksi</label>
                        <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal (Rp)</label>
                        <input type="text" class="form-control format-rupiah" id="addNominalDisplay" data-target="realNominalTransit" required>
                        <input type="hidden" name="jumlah" id="realNominalTransit" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Lawan Akun / Pos Dana (Akun Jurnal)</label>
                        <select name="accounting_account_id" id="addAccountId" class="form-select" required>
                            <option value="" selected disabled>-- Pilih Akun / Pos Dana --</option>
                            <optgroup label="Pos Dana Alokasi SHU & Cadangan (Mengendap di Kas)">
                                @foreach($specialFundAccounts as $sfa)
                                    <option value="{{ $sfa->id }}">📌 {{ $sfa->code }} - {{ $sfa->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Akun Lainnya (Bagan Akun / COA)">
                                @foreach(($opposingAccounts ?? $accounts) as $acc)
                                    @if(!in_array($acc->id, $specialIds))
                                        <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                    @endif
                                @endforeach
                            </optgroup>
                        </select>
                        <div class="form-text" style="font-size: 11px;">
                            Sisi Kas (<strong>1.1.1 Kas Utama</strong>) dicatat otomatis oleh sistem. Untuk <strong>Saldo Awal Kas Fisik</strong>, pilih <strong>3.1.3 - Modal Awal Tahun</strong>; untuk Pos Dana Khusus, pilih posnya (misal <strong>2.2.4 - Dana Pendidikan</strong>).
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" style="font-size:14px;">Status Perhitungan & Penjumlahan</label>
                        <select name="exclude_mode" id="addExcludeMode" class="form-select" required>
                            <option value="none" selected>Hitung di Dashboard & Laporan Keuangan (Kas Fisik)</option>
                            <option value="alokasi_dana">Alokasi Dana di Dalam Kas (Hanya Pencatatan Pos Dana — Tanpa Tambah Kas Fisik)</option>
                            <option value="dashboard">Abaikan Penjumlahan di Dashboard Saja</option>
                            <option value="journal" {{ $isSuperAdmin ? '' : 'disabled' }}>Muncul di Dashboard Saja (Tanpa Jurnal) — khusus Super Admin, membuat Buku Kas beda dengan Neraca</option>
                            <option value="all">Abaikan di Dashboard & Semua Laporan Keuangan</option>
                        </select>
                        <div class="form-text" style="font-size: 11px;">
                            Otomatis disesuaikan dengan Kategori Pencatatan di atas.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Keterangan</label>
                        <textarea name="keterangan" id="addKeterangan" class="form-control" rows="3" placeholder="Contoh: Saldo Awal Dana Pendidikan 2025 / Penggunaan Dana Pendidikan untuk pelatihan..." required></textarea>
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
                            <i class="fa-solid fa-calculator me-2 text-success"></i> Hitung di Dashboard & Laporan (Kas Fisik)
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="submitBulkAction('alokasi_dana')" class="dropdown-item fw-bold" style="font-size: 13px;">
                            <i class="fa-solid fa-bookmark me-2 text-primary"></i> Alokasi Dana di Dalam Kas (Tanpa Tambah Kas)
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="submitBulkAction('dashboard')" class="dropdown-item fw-bold" style="font-size: 13px;">
                            <i class="fa-solid fa-gauge-high me-2 text-warning"></i> Abaikan Dashboard Saja
                        </button>
                    </li>
                    @if($isSuperAdmin)
                    <li>
                        <button type="button" onclick="submitBulkAction('journal')" class="dropdown-item fw-bold" style="font-size: 13px;">
                            <i class="fa-solid fa-chart-line me-2 text-info"></i> Dashboard Saja (Tanpa Jurnal) <span class="badge bg-warning text-dark ms-1">Super Admin</span>
                        </button>
                    </li>
                    @endif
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
function applyKategoriPencatatanRules(selectEl) {
    const val = selectEl.value;
    const jenisId = selectEl.getAttribute('data-jenis-target');
    const excludeId = selectEl.getAttribute('data-exclude-target');
    const jenisEl = document.getElementById(jenisId);
    const excludeEl = document.getElementById(excludeId);

    if (!jenisEl || !excludeEl) return;

    if (val === 'alokasi_awal' || val === 'alokasi_shu') {
        jenisEl.value = 'masuk';
        excludeEl.value = 'alokasi_dana';
    } else if (val === 'penggunaan_dana') {
        jenisEl.value = 'keluar';
        excludeEl.value = 'none';
    } else if (val === 'sirkulasi_kas') {
        if (excludeEl.value === 'alokasi_dana') {
            excludeEl.value = 'none';
        }
    }
}

function openModalTransitWithPreset(kategori, accountId, defaultKeterangan = '') {
    const katEl = document.getElementById('addKategoriPencatatan');
    const accEl = document.getElementById('addAccountId');
    const ketEl = document.getElementById('addKeterangan');

    if (katEl) {
        katEl.value = kategori;
        applyKategoriPencatatanRules(katEl);
    }
    if (accEl && accountId) {
        accEl.value = accountId;
    }
    if (ketEl && defaultKeterangan) {
        ketEl.value = defaultKeterangan;
    }

    const modalEl = document.getElementById('modalTambahTransit');
    if (modalEl && typeof bootstrap !== 'undefined') {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.kategori-pencatatan-select').forEach(sel => {
        sel.addEventListener('change', function() {
            applyKategoriPencatatanRules(this);
        });
    });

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

// Peringatan saat memilih status "Tanpa Jurnal" di form tambah/edit.
document.addEventListener('focusin', function (e) {
    if (e.target.matches && e.target.matches('select[name="exclude_mode"]')) {
        e.target.dataset.prev = e.target.value;
    }
});
document.addEventListener('change', function (e) {
    var sel = e.target;
    if (!sel.matches || !sel.matches('select[name="exclude_mode"]') || sel.value !== 'journal') return;
    if (!confirm('Transaksi tanpa jurnal tidak tercatat di Buku Besar, sehingga saldo Buku Kas akan berbeda dengan Kas di Neraca. Tetap pilih status ini?')) {
        sel.value = sel.dataset.prev || 'none';
    }
});

function submitBulkAction(action) {
    const selectedIds = Array.from(document.querySelectorAll('.rowCheckbox:checked')).map(cb => cb.value);
    if (selectedIds.length === 0) return;

    let confirmMsg = '';
    if (action === 'delete') {
        confirmMsg = 'Apakah Anda yakin ingin menghapus semua transaksi terpilih secara massal?\nJurnal transaksi yang bersangkutan juga akan dihapus bersih.';
    } else if (action === 'none') {
        confirmMsg = 'Hitung kembali semua transaksi terpilih dalam dashboard & semua laporan keuangan (sebagai arus kas fisik)?';
    } else if (action === 'alokasi_dana') {
        confirmMsg = 'Ubah semua transaksi terpilih menjadi Alokasi Dana di Dalam Kas (hanya mencatat pos dana tanpa menambah kas fisik)?';
    } else if (action === 'dashboard') {
        confirmMsg = 'Abaikan penjumlahan di dashboard saja untuk semua transaksi terpilih?';
    } else if (action === 'journal') {
        confirmMsg = 'PERINGATAN: transaksi tanpa jurnal tidak tercatat di Buku Besar, sehingga saldo Buku Kas akan berbeda dengan Kas di Neraca.\n\nMunculkan di dashboard saja (tanpa jurnal) untuk semua transaksi terpilih?';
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
    .table-info-light { background-color: rgba(37, 99, 235, 0.05); }
</style>
@endsection
