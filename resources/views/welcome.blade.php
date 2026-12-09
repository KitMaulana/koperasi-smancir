@extends('layouts.app')

@section('content')
<!-- Include FontAwesome CDN -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="row mb-4">
    <div class="col-12">
        <h4 class="mb-0" style="color: var(--smancir-blue, #0d6efd); font-weight: 700;">Dashboard Koperasi</h4>
        <p class="text-muted" style="font-family: 'Nunito', sans-serif; font-size: 14px;">Ringkasan Sistem Koperasi Konsumen Budi Utama SMANCIR</p>
    </div>
</div>

@if(auth()->check() && (auth()->user()->role == 'admin' || str_starts_with(auth()->user()->role, 'admin_')))
<div class="row" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <!-- Card Total Anggota (Hanya Super Admin) -->
    @if(auth()->user()->role == 'admin')
    <div class="col-md-4 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Total Anggota</h6>
                    <h2 class="mb-0 fw-bold">{{ $totalAnggota }} <span style="font-size: 14px; opacity: 0.8; font-weight: normal;">Orang</span></h2>
                    <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                        <i class="fa-solid fa-chalkboard-user me-1"></i> {{ $totalGuru }} Guru &nbsp;|&nbsp; <i class="fa-solid fa-user-graduate me-1"></i> {{ $totalSiswa }} Siswa
                    </div>
                    <div class="mt-2 pt-2 border-top border-white border-opacity-25" style="font-size: 11px; opacity: 0.92;">
                        <i class="fa-solid fa-user-shield me-1"></i> Tidak termasuk <strong>{{ $adminExclusionSummary['total_admin_users'] ?? 0 }} Akun Admin/Operator</strong> (Murni Operator Input Data)
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-users fa-2x text-white"></i>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Card Total Simpanan (Admin, Admin KSP, Admin Tabsis) -->
    @if(in_array(auth()->user()->role, ['admin', 'admin_ksp', 'admin_tabsis']))
    <div class="col-md-4 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">
                        @if(auth()->user()->role == 'admin_tabsis')
                            Saldo Simpanan Siswa
                        @elseif(auth()->user()->role == 'admin_ksp')
                            Saldo Simpanan Guru
                        @else
                            Total Saldo Simpanan
                        @endif
                    </h6>
                    <h2 class="mb-0 fw-bold">
                        @if(auth()->user()->role == 'admin_tabsis')
                            Rp {{ number_format($totalSimpananSiswa, 0, ',', '.') }}
                        @elseif(auth()->user()->role == 'admin_ksp')
                            Rp {{ number_format($totalSimpananGuru, 0, ',', '.') }}
                        @else
                            Rp {{ number_format($totalSimpanan, 0, ',', '.') }}
                        @endif
                    </h2>
                    <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                        <div class="mb-1"><i class="fa-solid fa-arrow-trend-up me-1"></i> Akumulasi Rekening</div>
                        @if(in_array(auth()->user()->role, ['admin', 'admin_ksp']))
                        <div class="mb-2" style="font-size: 13px; font-weight: 700; opacity: 0.95; line-height: 1.5; border-left: 2px solid rgba(255,255,255,0.4); padding-left: 8px; margin-top: 6px; margin-bottom: 8px;">
                            <div><i class="fa-solid fa-circle-dot me-1" style="font-size: 7px; vertical-align: middle;"></i> Pokok: Rp {{ number_format($totalSimpananPokokGuru, 0, ',', '.') }}</div>
                            <div><i class="fa-solid fa-circle-dot me-1" style="font-size: 7px; vertical-align: middle;"></i> Wajib: Rp {{ number_format($totalSimpananWajibGuru, 0, ',', '.') }}</div>
                            <div><i class="fa-solid fa-circle-dot me-1" style="font-size: 7px; vertical-align: middle;"></i> Sukarela: Rp {{ number_format($totalSimpananSukarelaGuru, 0, ',', '.') }}</div>
                        </div>
                        @endif
                        @if(auth()->user()->role == 'admin')
                        <div>
                            <i class="fa-solid fa-chalkboard-user me-1"></i> Rp {{ number_format($totalSimpananGuru, 0, ',', '.') }} Guru &nbsp;|&nbsp; 
                            <i class="fa-solid fa-user-graduate me-1"></i> Rp {{ number_format($totalSimpananSiswa, 0, ',', '.') }} Siswa
                        </div>
                        @endif
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-wallet fa-2x text-white"></i>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Card Total Pinjaman Berjalan (Admin, Admin KSP) -->
    @if(in_array(auth()->user()->role, ['admin', 'admin_ksp']))
    <div class="col-md-4 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Aset Pinjaman Berjalan</h6>
                    <h2 class="mb-0 fw-bold">Rp {{ number_format($totalPinjamanBerjalan, 0, ',', '.') }}</h2>
                    <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                        <i class="fa-solid fa-hand-holding-dollar me-1"></i> Uang Terdistribusi (Belum Lunas)
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-comments-dollar fa-2x text-white"></i>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<div class="row" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <!-- Card Antrian Pinjaman (Admin, Admin KSP) -->
    @if(in_array(auth()->user()->role, ['admin', 'admin_ksp']))
    <div class="col-md-4 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Antrian Pinjaman Menunggu</h6>
                    <h2 class="mb-0 fw-bold">{{ $totalAntrianPinjaman }} <span style="font-size: 14px; opacity: 0.8; font-weight: normal;">Pengajuan</span></h2>
                    <div class="mt-2" style="font-size: 13px; font-weight: 700;">
                        Total: Rp {{ number_format($totalNominalAntrian, 0, ',', '.') }}
                    </div>
                    <div class="mt-1" style="font-size: 11px; opacity: 0.8;">
                        <i class="fa-solid fa-hourglass-half me-1"></i> Perlu ditinjau dan disalurkan
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-clipboard-list fa-2x text-white"></i>
                </div>
            </div>
            <a href="{{ route('antrian-pinjaman.index') }}" class="card-footer bg-transparent border-0 text-white text-decoration-none text-center" style="font-size: 13px; font-weight: 600; padding-bottom: 15px;">
                Lihat Detail Antrian <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    @endif

    <!-- Card Saldo Dana Transit (Admin, Admin KSP) -->
    @if(in_array(auth()->user()->role, ['admin', 'admin_ksp']))
    <div class="col-md-4 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #36b9cc 0%, #258391 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Saldo Dana Transit (Sirkulasi)</h6>
                    <h2 class="mb-0 fw-bold text-nowrap">{{ $saldoTransit < 0 ? '-Rp ' . number_format(abs($saldoTransit), 0, ',', '.') : 'Rp ' . number_format($saldoTransit, 0, ',', '.') }}</h2>
                    @if(($kasTerkini['sumber'] ?? null) === 'saldo_awal')
                        <div style="font-size: 11px; opacity: 0.85;">Saldo awal {{ $kasTerkini['jangkar'] }} ({{ $kasTerkini['saldo_awal'] < 0 ? '-' : '' }}Rp {{ number_format(abs($kasTerkini['saldo_awal']), 0, ',', '.') }}) + mutasi</div>
                    @endif
                    @if(isset($totalDanaKhususDashboard) && $totalDanaKhususDashboard > 0)
                        @php $kasBebasVal = $kasBebasDashboard ?? ($saldoTransit - $totalDanaKhususDashboard); @endphp
                        <div class="mt-2 pt-1 border-top border-white border-opacity-25" style="font-size: 11px; opacity: 0.95;">
                            <div class="text-nowrap"><i class="fa-solid fa-bookmark me-1"></i>Dana Khusus di Kas: <strong>Rp {{ number_format($totalDanaKhususDashboard, 0, ',', '.') }}</strong></div>
                            <div class="text-nowrap"><i class="fa-solid fa-wallet me-1"></i>Kas Operasional Bebas: <strong>{{ $kasBebasVal < 0 ? '-Rp ' . number_format(abs($kasBebasVal), 0, ',', '.') : 'Rp ' . number_format($kasBebasVal, 0, ',', '.') }}</strong></div>
                        </div>
                    @else
                        <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                            <i class="fa-solid fa-money-bill-transfer me-1"></i> Dana siap salur & tak terduga
                        </div>
                    @endif
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-sack-dollar fa-2x text-white"></i>
                </div>
            </div>
            <a href="{{ route('dana-transit.index') }}" class="card-footer bg-transparent border-0 text-white text-decoration-none text-center" style="font-size: 13px; font-weight: 600; padding-bottom: 15px;">
                Buka Buku Kas (Dana Transit) & Pos Dana <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    @endif

    <!-- Card Saldo Kopmart (Admin, Admin Kopmart) -->
    @if(in_array(auth()->user()->role, ['admin', 'admin_kopmart']))
    <div class="col-md-4 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Saldo Kas Kopmart</h6>
                    <h2 class="mb-0 fw-bold">Rp {{ number_format($saldoKopmart, 0, ',', '.') }}</h2>
                    <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                        <i class="fa-solid fa-store me-1"></i> Uang tercatat di Kopmart
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-shop fa-2x text-white"></i>
                </div>
            </div>
            <a href="{{ route('kopmart.index') }}" class="card-footer bg-transparent border-0 text-white text-decoration-none text-center" style="font-size: 13px; font-weight: 600; padding-bottom: 15px;">
                Kelola Kopmart <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    @endif
</div>

@if(in_array(auth()->user()->role, ['admin', 'admin_kopmart']))
<div class="row mb-4" style="font-family: 'Nunito', sans-serif;">
    <div class="col-12">
        <div class="card shadow border-0 rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h5 class="fw-bold mb-1" style="color: var(--smancir-blue, #0f172a);">
                            <i class="fa-solid fa-chart-line text-primary me-2"></i>Grafik Pemasukan & Pengeluaran Kopmart
                        </h5>
                        <p class="text-muted mb-0" style="font-size: 13px;">Kurva visualisasi sirkulasi arus dana Kopmart harian/bulanan</p>
                    </div>
                    <div>
                        <form action="{{ route('dashboard') }}" method="GET" class="d-flex align-items-center gap-2">
                            @if(request('tahun_pelajaran'))
                                <input type="hidden" name="tahun_pelajaran" value="{{ request('tahun_pelajaran') }}">
                            @endif
                            <select name="kopmart_month" class="form-select form-select-sm w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600; border-color: #cbd5e1;">
                                <option value="0" {{ $kopmartMonth == 0 ? 'selected' : '' }}>Semua Bulan</option>
                                @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $idx => $m)
                                    <option value="{{ $idx + 1 }}" {{ $kopmartMonth == $idx + 1 ? 'selected' : '' }}>{{ $m }}</option>
                                @endforeach
                            </select>
                            <select name="kopmart_year" class="form-select form-select-sm w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600; border-color: #cbd5e1;">
                                @foreach($kopmartAvailableYears as $y)
                                    <option value="{{ $y }}" {{ $kopmartYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>

                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="kopmartDashboardChartCanvas"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Penjualan Seragam & Modul Filter & Infographics (Admin, Admin PSAS) --}}
@if(in_array(auth()->user()->role, ['admin', 'admin_psas']))
<div class="row align-items-center mb-3" style="font-family: 'Nunito', sans-serif;">
    <div class="col-md-6">
        <h5 class="fw-bold mb-0" style="color: #4a1d96;">Ringkasan Penjualan {{ $selectedTahun ? '('.$selectedTahun.')' : '' }}</h5>
    </div>
    <div class="col-md-6 text-md-end mt-2 mt-md-0">
        <form action="{{ route('dashboard') }}" method="GET" class="d-inline-flex align-items-center">
            <label for="tahun_pelajaran" class="me-2 text-muted" style="font-size: 13px;">Pilih Tahun Pelajaran:</label>
            <select name="tahun_pelajaran" id="tahun_pelajaran" class="form-select form-select-sm shadow-sm border-0 px-3" style="width: 160px; border-radius: 10px; height: 38px; cursor: pointer;" onchange="this.form.submit()">
                @forelse($tahunPelajaranList as $tahun)
                    <option value="{{ $tahun }}" {{ $selectedTahun == $tahun ? 'selected' : '' }}>{{ $tahun }}</option>
                @empty
                    <option value="">Tidak ada data</option>
                @endforelse
            </select>
        </form>
    </div>
</div>

<div class="row" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    {{-- Card Penjualan Seragam --}}
    <div class="col-md-6 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #6f42c1 0%, #4a1d96 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-start justify-content-between flex-column">
                <div class="d-flex align-items-center justify-content-between w-100 mb-4">
                    <div>
                        <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Penjualan Seragam</h6>
                        <h2 class="mb-0 fw-bold">{{ $seragamSiswa }} <span style="font-size: 14px; opacity: 0.8; font-weight: normal;">Siswa</span></h2>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; flex-shrink: 0;">
                        <i class="fa-solid fa-shirt fa-2x text-white"></i>
                    </div>
                </div>
                <div class="w-100 p-3 rounded-3" style="background-color: rgba(255, 255, 255, 0.15);">
                    <div class="row align-items-center text-center g-0">
                        <div class="col-4" style="border-right: 1px solid rgba(255, 255, 255, 0.3);">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">DANA MASUK</div>
                            <div class="fw-bold" style="font-size: 13.5px;">Rp {{ number_format($seragamDanaMasuk, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-4" style="border-right: 1px solid rgba(255, 255, 255, 0.3);">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">HUTANG</div>
                            <div class="fw-bold" style="font-size: 13.5px;">Rp {{ number_format($seragamHutang, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-4">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">LUNAS</div>
                            <div class="fw-bold" style="font-size: 13.5px;">{{ $seragamLunas }} <span style="font-weight: normal; font-size: 11px;">Trx</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('seragam.index') }}" class="card-footer bg-transparent border-0 text-white text-decoration-none text-center" style="font-size: 13px; font-weight: 600; padding-bottom: 15px;">
                Kelola Penjualan Seragam <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    {{-- Card Penjualan Modul --}}
    <div class="col-md-6 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #fd7e14 0%, #c95d00 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-start justify-content-between flex-column">
                <div class="d-flex align-items-center justify-content-between w-100 mb-4">
                    <div>
                        <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Penjualan Modul Pelajaran</h6>
                        <h2 class="mb-0 fw-bold">{{ $modulSiswa }} <span style="font-size: 14px; opacity: 0.8; font-weight: normal;">Siswa</span></h2>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; flex-shrink: 0;">
                        <i class="fa-solid fa-book fa-2x text-white"></i>
                    </div>
                </div>
                <div class="w-100 p-3 rounded-3" style="background-color: rgba(255, 255, 255, 0.15);">
                    <div class="row align-items-center text-center g-0">
                        <div class="col-4" style="border-right: 1px solid rgba(255, 255, 255, 0.3);">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">DANA MASUK</div>
                            <div class="fw-bold" style="font-size: 13.5px;">Rp {{ number_format($modulDanaMasuk, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-4" style="border-right: 1px solid rgba(255, 255, 255, 0.3);">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">HUTANG</div>
                            <div class="fw-bold" style="font-size: 13.5px;">Rp {{ number_format($modulHutang, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-4">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">LUNAS</div>
                            <div class="fw-bold" style="font-size: 13.5px;">{{ $modulLunas }} <span style="font-weight: normal; font-size: 11px;">Trx</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('modul.index') }}" class="card-footer bg-transparent border-0 text-white text-decoration-none text-center" style="font-size: 13px; font-weight: 600; padding-bottom: 15px;">
                Kelola Penjualan Modul <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>

<div class="row" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    {{-- Card Saldo Kas Seragam --}}
    <div class="col-md-6 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-start justify-content-between flex-column">
                <div class="d-flex align-items-center justify-content-between w-100 mb-4">
                    <div>
                        <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Saldo Akhir Kas Seragam</h6>
                        <h2 class="mb-0 fw-bold">Rp {{ number_format($saldoKasSeragam, 0, ',', '.') }}</h2>
                        <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                            Tahun Anggaran: <span class="badge bg-white bg-opacity-25 border-0 fw-bold">{{ $selectedTahun ?: '-' }}</span>
                        </div>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; flex-shrink: 0;">
                        <i class="fa-solid fa-wallet fa-2x text-white"></i>
                    </div>
                </div>
                <div class="w-100 p-3 rounded-3" style="background-color: rgba(255, 255, 255, 0.15);">
                    <div class="row align-items-center text-center g-0">
                        <div class="col-6" style="border-right: 1px solid rgba(255, 255, 255, 0.3);">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">TOTAL DEBIT (MASUK)</div>
                            <div class="fw-bold" style="font-size: 13.5px; color: #a7f3d0;">Rp {{ number_format($totalDebitKasSeragam, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-6">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">TOTAL KREDIT (KELUAR)</div>
                            <div class="fw-bold" style="font-size: 13.5px; color: #fca5a5;">Rp {{ number_format($totalKreditKasSeragam, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('seragam.kas.index') }}" class="card-footer bg-transparent border-0 text-white text-decoration-none text-center" style="font-size: 13px; font-weight: 600; padding-bottom: 15px;">
                Buka Buku Kas Seragam <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    {{-- Card Infografis Saldo Kas Modul --}}
    <div class="col-md-6 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #0284c7 0%, #075985 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-start justify-content-between flex-column">
                <div class="d-flex align-items-center justify-content-between w-100 mb-4">
                    <div>
                        <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Saldo Akhir Kas Modul</h6>
                        <h2 class="mb-0 fw-bold">Rp {{ number_format($saldoKasModul, 0, ',', '.') }}</h2>
                        <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                            Tahun Anggaran: <span class="badge bg-white bg-opacity-25 border-0 fw-bold">{{ $selectedTahun ?: '-' }}</span>
                        </div>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; flex-shrink: 0;">
                        <i class="fa-solid fa-sack-dollar fa-2x text-white"></i>
                    </div>
                </div>
                <div class="w-100 p-3 rounded-3" style="background-color: rgba(255, 255, 255, 0.15);">
                    <div class="row align-items-center text-center g-0">
                        <div class="col-6" style="border-right: 1px solid rgba(255, 255, 255, 0.3);">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">TOTAL DEBIT (MASUK)</div>
                            <div class="fw-bold" style="font-size: 13.5px; color: #a7f3d0;">Rp {{ number_format($totalDebitKasModul, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-6">
                            <div style="font-size: 10px; opacity: 0.8; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 2px;">TOTAL KREDIT (KELUAR)</div>
                            <div class="fw-bold" style="font-size: 13.5px; color: #fca5a5;">Rp {{ number_format($totalKreditKasModul, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('modul.kas.index') }}" class="card-footer bg-transparent border-0 text-white text-decoration-none text-center" style="font-size: 13px; font-weight: 600; padding-bottom: 15px;">
                Buka Buku Kas Modul <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>
@endif



@elseif(auth()->user()->role == 'guru')
<style>
    .card-clickable {
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out, filter 0.2s ease-in-out;
        cursor: pointer;
    }
    .card-clickable:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.2) !important;
        filter: brightness(1.08);
    }
</style>
<div class="row" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <!-- Saldo Simpanan Wajib -->
    <div class="col-md-4 mb-4">
        <a href="{{ route('simpanan-saya.index') }}?tab=wajib" class="text-decoration-none d-block h-100">
            <div class="card shadow border-0 rounded-4 h-100 card-clickable" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%); color: white;">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Saldo Simpanan Wajib</h6>
                        <h2 class="mb-0 fw-bold">Rp {{ number_format($guruSimpananWajib, 0, ',', '.') }}</h2>
                        <div class="mt-1" style="font-size: 10px; opacity: 0.85; font-weight: 700; letter-spacing: 0.5px;">KLIK DISINI UNTUK MELIHAT RINCIAN</div>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-piggy-bank fa-2x text-white"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Saldo Simpanan Sukarela -->
    <div class="col-md-4 mb-4">
        <a href="{{ route('simpanan-saya.index') }}?tab=sukarela" class="text-decoration-none d-block h-100">
            <div class="card shadow border-0 rounded-4 h-100 card-clickable" style="background: linear-gradient(135deg, #36b9cc 0%, #258391 100%); color: white;">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Saldo Simpanan Sukarela</h6>
                        <h2 class="mb-0 fw-bold">Rp {{ number_format($guruSimpananSukarela, 0, ',', '.') }}</h2>
                        <div class="mt-1" style="font-size: 10px; opacity: 0.85; font-weight: 700; letter-spacing: 0.5px;">KLIK DISINI UNTUK MELIHAT RINCIAN</div>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-wallet fa-2x text-white"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Sisa Hutang -->
    <div class="col-md-4 mb-4">
        <a href="{{ route('pinjaman-saya.index') }}" class="text-decoration-none d-block h-100">
            <div class="card shadow border-0 rounded-4 h-100 card-clickable" style="background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%); color: white;">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Sisa Hutang Pinjaman</h6>
                        <h2 class="mb-0 fw-bold">Rp {{ number_format($guruSisaHutang, 0, ',', '.') }}</h2>
                        <div class="mt-1" style="font-size: 10px; opacity: 0.85; font-weight: 700; letter-spacing: 0.5px;">KLIK DISINI UNTUK MELIHAT RINCIAN</div>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-file-invoice-dollar fa-2x text-white"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

@elseif(auth()->user()->role == 'siswa')
<div class="row" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <!-- Total Saldo Siswa -->
    <div class="col-md-12 mb-4">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 13px;">Total Saldo Simpanan Saya</h6>
                    <h2 class="mb-0 fw-bold" style="font-size: 2.5rem;">Rp {{ number_format($siswaTotalSaldo, 0, ',', '.') }}</h2>
                    <div class="mt-2" style="font-size: 14px; opacity: 0.9;">
                        <i class="fa-solid fa-circle-check me-1"></i> Data saldo Anda tersimpan aman
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 80px; height: 80px;">
                    <i class="fa-solid fa-wallet fa-3x text-white"></i>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@if(in_array(auth()->user()->role, ['admin', 'admin_kopmart']))
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('kopmartDashboardChartCanvas');
    if (!ctx) return;
    
    const labels = {!! json_encode($kopmartDashboardChart['labels'] ?? []) !!};
    const debitData = {!! json_encode($kopmartDashboardChart['debit'] ?? []) !!};
    const kreditData = {!! json_encode($kopmartDashboardChart['kredit'] ?? []) !!};
    
    new Chart(ctx.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pemasukan (Debit)',
                    data: debitData,
                    backgroundColor: 'rgba(20, 184, 166, 0.75)',
                    borderColor: 'rgba(20, 184, 166, 1)',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    barPercentage: 0.6,
                    categoryPercentage: 0.8
                },
                {
                    label: 'Pengeluaran (Kredit)',
                    data: kreditData,
                    backgroundColor: 'rgba(244, 63, 94, 0.75)',
                    borderColor: 'rgba(244, 63, 94, 1)',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    barPercentage: 0.6,
                    categoryPercentage: 0.8
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        font: {
                            family: "'Nunito', sans-serif",
                            weight: 'bold',
                            size: 11
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                    titleFont: {
                        family: "'Nunito', sans-serif",
                        size: 12,
                        weight: 'bold'
                    },
                    bodyFont: {
                        family: "'Nunito', sans-serif",
                        size: 11
                    },
                    callbacks: {
                        label: function (context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.raw !== null) {
                                label += 'Rp ' + parseInt(context.raw).toLocaleString('id-ID');
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            family: "'Nunito', sans-serif",
                            weight: '600',
                            size: 10
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(226, 232, 240, 0.6)',
                        drawTicks: false
                    },
                    ticks: {
                        font: {
                            family: "'Nunito', sans-serif",
                            weight: '600',
                            size: 10
                        },
                        callback: function (value) {
                            return 'Rp ' + parseInt(value).toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
});
</script>
@endif
@endsection
