@extends('layouts.app')

@section('content')
<style>
    .analisis-wrapper {
        font-family: 'Nunito', sans-serif;
    }
    .premium-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-prediksi-card {
        border-radius: 16px;
        border: none;
        overflow: hidden;
        position: relative;
        color: #fff;
        box-shadow: 0 8px 20px -4px rgba(10, 61, 115, 0.18);
    }
    .kpi-prediksi-card .kpi-icon-bg {
        position: absolute;
        right: -12px;
        bottom: -12px;
        width: 90px;
        height: 90px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 36px;
        color: rgba(255, 255, 255, 0.25);
    }
    .filter-pill-btn {
        border-radius: 10px;
        font-weight: 700;
        font-size: 13px;
        padding: 7px 15px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        transition: all 0.2s;
        cursor: pointer;
    }
    .filter-pill-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .filter-pill-btn.active {
        background: var(--smancir-blue, #0A3D73);
        color: #ffffff;
        border-color: var(--smancir-blue, #0A3D73);
        box-shadow: 0 4px 10px rgba(10, 61, 115, 0.2);
    }
    .nav-tabs-custom {
        border-bottom: 2px solid #e2e8f0;
        gap: 6px;
    }
    .nav-tabs-custom .nav-link {
        border: none;
        border-bottom: 3px solid transparent;
        border-radius: 10px 10px 0 0;
        color: #64748b;
        font-weight: 700;
        font-size: 13.5px;
        padding: 12px 18px;
        transition: all 0.2s;
    }
    .nav-tabs-custom .nav-link:hover {
        color: var(--smancir-blue, #0A3D73);
        background: #f8fafc;
    }
    .nav-tabs-custom .nav-link.active {
        color: var(--smancir-blue, #0A3D73);
        background: #ffffff;
        border-bottom: 3px solid var(--smancir-blue, #0A3D73);
    }
    .history-mini-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 5px 8px;
        margin-bottom: 4px;
        font-size: 11.5px;
    }
    .history-mini-item:last-child {
        margin-bottom: 0;
    }
    .smart-insight-banner {
        background: linear-gradient(135deg, #f0f7ff 0%, #e0f2fe 100%);
        border-left: 5px solid #0284c7;
        border-radius: 12px;
    }
    @media print {
        #sidebar, .topbar, .no-print {
            display: none !important;
        }
        #content {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
    }
</style>

<div class="analisis-wrapper">
    {{-- HEADER PAGE --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-1 rounded-pill" style="font-size: 11px;">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> SMART ANALYTICS KSP
                </span>
                <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-pill" style="font-size: 11px;">
                    <i class="fa-solid fa-piggy-bank me-1"></i> PINJAMAN + JASA + TABUNGAN SUKARELA
                </span>
            </div>
            <h4 class="fw-bold mt-2 mb-1" style="color: var(--smancir-blue); font-size: 22px;">
                <i class="fa-solid fa-magnifying-glass-chart me-2"></i>Analisis & Prediksi Otomatis Simpan Pinjam
            </h4>
            <p class="text-muted mb-0" style="font-size: 13px;">
                Prediksi otomatis uang kotor masuk (Angsuran Pokok, Jasa Pinjaman, Tabungan Sukarela & Simpanan Wajib) berbasis histori 3 transaksi terakhir anggota.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 no-print">
            <a href="{{ route('analisis-ksp.export', request()->query()) }}" class="btn btn-outline-danger fw-bold px-3" style="border-radius: 10px;">
                <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary fw-bold px-3" style="border-radius: 10px;">
                <i class="fa-solid fa-print me-1"></i> Cetak Layar
            </button>
        </div>
    </div>

    {{-- FILTER PANEL (MINGGUAN, BULANAN, TAHUNAN, CUSTOM RANGE + METODE PREDIKSI) --}}
    <div class="card premium-card mb-4 no-print">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('analisis-ksp.index') }}" method="GET" id="filterAnalysisForm">
                <input type="hidden" name="filter_type" id="filterTypeInput" value="{{ $filterType }}">

                <div class="row g-3 align-items-end">
                    {{-- Pilihan Tipe Filter --}}
                    <div class="col-12 col-lg-5">
                        <label class="form-label fw-bold text-secondary mb-2" style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">
                            <i class="fa-solid fa-calendar-check me-1 text-primary"></i> Rentang Waktu Analisis
                        </label>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="filter-pill-btn {{ $filterType === 'mingguan' ? 'active' : '' }}" onclick="setFilterType('mingguan')">
                                <i class="fa-solid fa-calendar-week me-1"></i> Mingguan
                            </button>
                            <button type="button" class="filter-pill-btn {{ $filterType === 'bulanan' ? 'active' : '' }}" onclick="setFilterType('bulanan')">
                                <i class="fa-solid fa-calendar-days me-1"></i> Bulanan
                            </button>
                            <button type="button" class="filter-pill-btn {{ $filterType === 'tahunan' ? 'active' : '' }}" onclick="setFilterType('tahunan')">
                                <i class="fa-solid fa-calendar me-1"></i> Tahunan
                            </button>
                            <button type="button" class="filter-pill-btn {{ $filterType === 'custom' ? 'active' : '' }}" onclick="setFilterType('custom')">
                                <i class="fa-solid fa-sliders me-1"></i> Range Custom
                            </button>
                        </div>
                    </div>

                    {{-- Parameter Dinamis Berdasarkan Filter Type --}}
                    <div class="col-12 col-lg-4">
                        {{-- Mingguan: Minggu + Bulan + Tahun --}}
                        <div id="filterGroupMingguan" class="row g-2 {{ $filterType === 'mingguan' ? '' : 'd-none' }}">
                            <div class="col-5">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Minggu Ke</label>
                                <select name="week" class="form-select form-select-sm fw-bold" style="border-radius: 8px; padding: 7px 10px;">
                                    <option value="1" {{ $selectedWeek == 1 ? 'selected' : '' }}>Minggu 1 (Tgl 1-7)</option>
                                    <option value="2" {{ $selectedWeek == 2 ? 'selected' : '' }}>Minggu 2 (Tgl 8-14)</option>
                                    <option value="3" {{ $selectedWeek == 3 ? 'selected' : '' }}>Minggu 3 (Tgl 15-21)</option>
                                    <option value="4" {{ $selectedWeek == 4 ? 'selected' : '' }}>Minggu 4 (Tgl 22-Akhir)</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Bulan</label>
                                <select name="month" class="form-select form-select-sm fw-bold" style="border-radius: 8px; padding: 7px 10px;" {{ $filterType !== 'mingguan' && $filterType !== 'bulanan' ? 'disabled' : '' }}>
                                    @foreach($monthNames as $mNum => $mLabel)
                                        <option value="{{ $mNum }}" {{ $selectedMonth == $mNum ? 'selected' : '' }}>{{ $mLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Tahun</label>
                                <select name="year" class="form-select form-select-sm fw-bold" style="border-radius: 8px; padding: 7px 10px;" {{ $filterType === 'custom' ? 'disabled' : '' }}>
                                    @foreach($availableYears as $yr)
                                        <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Bulanan: Bulan + Tahun --}}
                        <div id="filterGroupBulanan" class="row g-2 {{ $filterType === 'bulanan' ? '' : 'd-none' }}">
                            <div class="col-7">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Pilih Bulan</label>
                                <select name="month" class="form-select form-select-sm fw-bold" style="border-radius: 8px; padding: 7px 10px;" {{ $filterType !== 'bulanan' ? 'disabled' : '' }}>
                                    @foreach($monthNames as $mNum => $mLabel)
                                        <option value="{{ $mNum }}" {{ $selectedMonth == $mNum ? 'selected' : '' }}>{{ $mLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Pilih Tahun</label>
                                <select name="year" class="form-select form-select-sm fw-bold" style="border-radius: 8px; padding: 7px 10px;" {{ $filterType !== 'bulanan' ? 'disabled' : '' }}>
                                    @foreach($availableYears as $yr)
                                        <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Tahunan: Tahun --}}
                        <div id="filterGroupTahunan" class="row g-2 {{ $filterType === 'tahunan' ? '' : 'd-none' }}">
                            <div class="col-12">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Pilih Tahun Analisis</label>
                                <select name="year" class="form-select form-select-sm fw-bold" style="border-radius: 8px; padding: 7px 10px;" {{ $filterType !== 'tahunan' ? 'disabled' : '' }}>
                                    @foreach($availableYears as $yr)
                                        <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>Tahun {{ $yr }} (Januari - Desember)</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Custom Range: Start Date + End Date --}}
                        <div id="filterGroupCustom" class="row g-2 {{ $filterType === 'custom' ? '' : 'd-none' }}">
                            <div class="col-6">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Dari Tanggal</label>
                                <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm fw-bold" style="border-radius: 8px; padding: 6px 10px;" {{ $filterType !== 'custom' ? 'disabled' : '' }}>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">Sampai Tanggal</label>
                                <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm fw-bold" style="border-radius: 8px; padding: 6px 10px;" {{ $filterType !== 'custom' ? 'disabled' : '' }}>
                            </div>
                        </div>
                    </div>

                    {{-- Metode Algoritma Prediksi + Submit --}}
                    <div class="col-12 col-lg-3">
                        <label class="form-label fw-bold text-secondary mb-1" style="font-size: 11px;">
                            <i class="fa-solid fa-microchip me-1 text-primary"></i> Algoritma Prediksi
                        </label>
                        <div class="d-flex gap-2">
                            <select name="prediction_mode" class="form-select form-select-sm fw-bold" style="border-radius: 8px; padding: 7px 10px;" onchange="this.form.submit()">
                                @foreach($predictionModeLabels as $mKey => $mText)
                                    <option value="{{ $mKey }}" {{ $predictionMode === $mKey ? 'selected' : '' }}>{{ $mText }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary-custom btn-sm fw-bold px-3" style="border-radius: 8px; white-space: nowrap;">
                                <i class="fa-solid fa-filter me-1"></i> Proses
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- SMART INSIGHT BANNER --}}
    <div class="smart-insight-banner p-3 p-md-4 mb-4 shadow-sm">
        <div class="d-flex align-items-start gap-3">
            <div class="bg-primary text-white rounded-circle d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div class="flex-grow-1">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <h6 class="fw-bold mb-0" style="color: #0369a1;">
                        Ringkasan Analisis Otomatis — {{ $periodLabel }}
                    </h6>
                    <span class="badge bg-white text-dark border fw-bold" style="font-size: 11px;">
                        Metode: {{ $predictionModeLabel }}
                    </span>
                </div>
                <p class="mb-2 text-dark" style="font-size: 13.5px; line-height: 1.55;">
                    Berdasarkan analisis terhadap <strong>{{ $countPeminjamAktif }} peminjam aktif</strong> dan <strong>{{ $countPenabungSukarela }} penabung sukarela</strong> (dari histori 3 transaksi terakhirnya),
                    sistem memprediksi:
                    <br>
                    • <strong>Uang Kotor Angsuran Pinjaman:</strong> <strong class="text-primary">Rp {{ number_format($totalPrediksiAngsuranKotor, 0, ',', '.') }}</strong>
                    (Pokok: <strong>Rp {{ number_format($totalPrediksiPokok, 0, ',', '.') }}</strong> + Pendapatan Jasa/SHU: <strong class="text-success">Rp {{ number_format($totalPrediksiJasa, 0, ',', '.') }}</strong>).
                    <br>
                    • <strong>Tabungan Sukarela Masuk:</strong> <strong style="color: #0d9488;">Rp {{ number_format($totalPrediksiSimpananSukarela, 0, ',', '.') }}</strong>
                    (Realisasi: <strong>Rp {{ number_format($realSimpananSukarela, 0, ',', '.') }}</strong> | Total Saldo Sukarela Mengendap: <strong>Rp {{ number_format($totalSaldoSukarelaKeseluruhan, 0, ',', '.') }}</strong>).
                    <br>
                    • <strong>Grand Total Uang Kotor Masuk KSP (Pinjaman + Jasa + Tabungan Sukarela + Simpanan Wajib):</strong>
                    <strong>Rp {{ number_format($grandPrediksiUangKotorKsp, 0, ',', '.') }}</strong> (Realisasi: <strong>Rp {{ number_format($grandRealisasiUangKotorKsp, 0, ',', '.') }}</strong> / {{ $persenCapaianGrandKsp }}%).
                </p>
                <div class="d-flex flex-wrap gap-2 align-items-center" style="font-size: 12px;">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                        <i class="fa-solid fa-circle-check me-1"></i> Angsuran Terealisasi: <strong>{{ $countSudahBayar }}/{{ $countPeminjamAktif }} Anggota</strong> ({{ $persenCapaianAngsuranKotor }}%)
                    </span>
                    <span class="badge bg-warning bg-opacity-15 text-dark border border-warning px-2 py-1">
                        <i class="fa-solid fa-hourglass-half me-1 text-warning"></i> Potensi Sisa Angsuran: <strong>Rp {{ number_format($potensiSisaKotorBelumMasuk, 0, ',', '.') }}</strong> (Jasa: <strong>Rp {{ number_format($potensiSisaJasaBelumMasuk, 0, ',', '.') }}</strong>)
                    </span>
                    <span class="badge bg-info bg-opacity-15 text-dark border border-info px-2 py-1">
                        <i class="fa-solid fa-piggy-bank me-1 text-primary"></i> Tabungan Sukarela: <strong>{{ $countSudahSetorSukarela }}/{{ $countPenabungSukarela }} Setor</strong>
                        (Potensi Sisa Sukarela: <strong>Rp {{ number_format($potensiSisaSukarelaBelumMasuk, 0, ',', '.') }}</strong>)
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- 4 KPI EXECUTIVE CARDS: PREDIKSI VS REALISASI --}}
    <div class="row g-3 mb-4">
        {{-- CARD 1: Uang Kotor Angsuran Pinjaman (Pokok + Jasa) --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card kpi-prediksi-card h-100" style="background: linear-gradient(135deg, #0A3D73 0%, #1d4ed8 100%);">
                <div class="card-body p-3 p-xl-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-white-50 fw-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.6px;">
                            ANGSURAN PINJAMAN (POKOK + JASA)
                        </span>
                        <span class="badge bg-white text-primary fw-bold">{{ $persenCapaianAngsuranKotor }}%</span>
                    </div>

                    <div class="mb-2">
                        <div class="text-white-50" style="font-size: 11px;">Prediksi / Rencana Masuk:</div>
                        <div class="fw-extrabold" style="font-size: 20px; font-weight: 800;">
                            Rp {{ number_format($totalPrediksiAngsuranKotor, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="p-2 rounded-3 mb-2" style="background: rgba(255,255,255,0.12);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50" style="font-size: 11px;">Realisasi Aktual:</span>
                            <span class="fw-bold text-warning" style="font-size: 14px;">Rp {{ number_format($totalRealisasiAngsuranKotor, 0, ',', '.') }}</span>
                        </div>
                        <div class="progress mt-1" style="height: 6px; background: rgba(255,255,255,0.2);">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, $persenCapaianAngsuranKotor) }}%"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-white-50" style="font-size: 11px;">
                        <span>Pokok (Rencana / Real):</span>
                        <span class="fw-bold text-white">Rp {{ number_format($totalPrediksiPokok, 0, ',', '.') }} / {{ number_format($totalRealisasiPokok, 0, ',', '.') }}</span>
                    </div>

                    <div class="kpi-icon-bg">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 2: Pendapatan Jasa Pinjaman (Penambah SHU) --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card kpi-prediksi-card h-100" style="background: linear-gradient(135deg, #047857 0%, #10b981 100%);">
                <div class="card-body p-3 p-xl-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-white-50 fw-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.6px;">
                            PENDAPATAN JASA PINJAMAN (SHU)
                        </span>
                        <span class="badge bg-white text-success fw-bold">{{ $persenCapaianJasa }}%</span>
                    </div>

                    <div class="mb-2">
                        <div class="text-white-50" style="font-size: 11px;">Prediksi / Rencana Jasa:</div>
                        <div class="fw-extrabold" style="font-size: 20px; font-weight: 800;">
                            Rp {{ number_format($totalPrediksiJasa, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="p-2 rounded-3 mb-2" style="background: rgba(255,255,255,0.12);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50" style="font-size: 11px;">Realisasi Jasa Masuk:</span>
                            <span class="fw-bold text-warning" style="font-size: 14px;">Rp {{ number_format($totalRealisasiJasa, 0, ',', '.') }}</span>
                        </div>
                        <div class="progress mt-1" style="height: 6px; background: rgba(255,255,255,0.2);">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, $persenCapaianJasa) }}%"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-white-50" style="font-size: 11px;">
                        <span>Potensi Jasa Belum Masuk:</span>
                        <span class="fw-bold text-white">Rp {{ number_format($potensiSisaJasaBelumMasuk, 0, ',', '.') }}</span>
                    </div>

                    <div class="kpi-icon-bg">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 3: Tabungan Sukarela (Prediksi vs Realisasi 3x Setor Terakhir) --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card kpi-prediksi-card h-100" style="background: linear-gradient(135deg, #0f766e 0%, #14b8a6 100%);">
                <div class="card-body p-3 p-xl-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-white-50 fw-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.6px;">
                            TABUNGAN SUKARELA GURU
                        </span>
                        <span class="badge bg-white fw-bold" style="color: #0f766e;">{{ $persenCapaianSukarela }}%</span>
                    </div>

                    <div class="mb-2">
                        <div class="text-white-50" style="font-size: 11px;">Prediksi Setor Sukarela (3x Histori):</div>
                        <div class="fw-extrabold" style="font-size: 20px; font-weight: 800;">
                            Rp {{ number_format($totalPrediksiSimpananSukarela, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="p-2 rounded-3 mb-2" style="background: rgba(255,255,255,0.12);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50" style="font-size: 11px;">Realisasi Setor Masuk:</span>
                            <span class="fw-bold text-warning" style="font-size: 14px;">Rp {{ number_format($realSimpananSukarela, 0, ',', '.') }}</span>
                        </div>
                        <div class="progress mt-1" style="height: 6px; background: rgba(255,255,255,0.2);">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, $persenCapaianSukarela) }}%"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-white-50" style="font-size: 11px;">
                        <span>Potensi Sisa Sukarela:</span>
                        <span class="fw-bold text-white">Rp {{ number_format($potensiSisaSukarelaBelumMasuk, 0, ',', '.') }}</span>
                    </div>

                    <div class="kpi-icon-bg">
                        <i class="fa-solid fa-piggy-bank"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 4: Grand Total Kas Masuk KSP (Pinjaman + Jasa + Sukarela + Wajib) --}}
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card kpi-prediksi-card h-100" style="background: linear-gradient(135deg, #b45309 0%, #f59e0b 100%);">
                <div class="card-body p-3 p-xl-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-white-50 fw-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.6px;">
                            GRAND TOTAL UANG KOTOR KSP
                        </span>
                        <span class="badge bg-white text-dark fw-bold">{{ $persenCapaianGrandKsp }}%</span>
                    </div>

                    <div class="mb-2">
                        <div class="text-white-50" style="font-size: 11px;">Prediksi Total (Pinjaman + Tabungan):</div>
                        <div class="fw-extrabold" style="font-size: 20px; font-weight: 800;">
                            Rp {{ number_format($grandPrediksiUangKotorKsp, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="p-2 rounded-3 mb-2" style="background: rgba(255,255,255,0.15);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50" style="font-size: 11px;">Realisasi Total Kas KSP:</span>
                            <span class="fw-bold text-white" style="font-size: 14px;">Rp {{ number_format($grandRealisasiUangKotorKsp, 0, ',', '.') }}</span>
                        </div>
                        <div class="progress mt-1" style="height: 6px; background: rgba(255,255,255,0.25);">
                            <div class="progress-bar bg-white" role="progressbar" style="width: {{ min(100, $persenCapaianGrandKsp) }}%"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-white-50" style="font-size: 11px;">
                        <span>Simpanan Wajib (Pred / Real):</span>
                        <span class="fw-bold text-white">Rp {{ number_format($totalPrediksiSimpananWajib, 0, ',', '.') }} / {{ number_format($realSimpananWajib, 0, ',', '.') }}</span>
                    </div>

                    <div class="kpi-icon-bg">
                        <i class="fa-solid fa-vault"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- NAVIGATION TABS --}}
    <ul class="nav nav-tabs nav-tabs-custom mb-4 no-print" id="analisisTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ request()->has('status_bayar') || request()->has('search') ? '' : 'active' }}" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overviewPane" type="button" role="tab">
                <i class="fa-solid fa-chart-column me-1 text-primary"></i> Grafik & Rekap Prediksi vs Realisasi
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ request()->has('status_bayar') || request()->has('search') ? 'active' : '' }}" id="member-tab" data-bs-toggle="tab" data-bs-target="#memberPane" type="button" role="tab">
                <i class="fa-solid fa-users-viewfinder me-1 text-success"></i> Analisis Pinjaman Per Anggota (3x Bayar)
                <span class="badge bg-primary rounded-pill ms-1">{{ count($memberAnalysis) }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="sukarela-tab" data-bs-toggle="tab" data-bs-target="#sukarelaPane" type="button" role="tab">
                <i class="fa-solid fa-piggy-bank me-1" style="color: #0d9488;"></i> Analisis Tabungan Sukarela (3x Setor)
                <span class="badge rounded-pill ms-1" style="background-color: #0d9488;">{{ count($sukarelaMemberAnalysis) }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="forecast-tab" data-bs-toggle="tab" data-bs-target="#forecastPane" type="button" role="tab">
                <i class="fa-solid fa-wand-magic-sparkles me-1 text-warning"></i> Proyeksi 6 Bulan Ke Depan
            </button>
        </li>
    </ul>

    <div class="tab-content" id="analisisTabContent">
        {{-- ================================================================ --}}
        {{-- TAB 1: GRAFIK & REKAP PREDIKSI VS REALISASI PERIODE              --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ request()->has('status_bayar') || request()->has('search') ? '' : 'show active' }}" id="overviewPane" role="tabpanel">
            <div class="row g-4 mb-4">
                {{-- Grafik Utama Periode Aktif --}}
                <div class="col-12 col-xl-8">
                    <div class="card premium-card h-100">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                                        <i class="fa-solid fa-chart-bar text-primary me-2"></i>{{ $subPeriodBreakdown['title'] }}
                                    </h6>
                                    <p class="text-muted mb-0" style="font-size: 12px;">
                                        Perbandingan Prediksi/Rencana vs Realisasi untuk Angsuran Kotor, Jasa Pinjaman (SHU), dan Tabungan Sukarela
                                    </p>
                                </div>
                            </div>
                            <div style="position: relative; height: 340px; width: 100%;">
                                <canvas id="subPeriodChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Komposisi Rencana vs Realisasi --}}
                <div class="col-12 col-xl-4">
                    <div class="card premium-card h-100">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                                <i class="fa-solid fa-scale-balanced text-success me-2"></i>Matriks Rencana vs Realisasi
                            </h6>
                            <p class="text-muted mb-3" style="font-size: 12px;">Perbandingan per komponen kas masuk simpan pinjam</p>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0" style="font-size: 12.5px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Komponen KSP</th>
                                            <th class="text-end">Prediksi/Rencana</th>
                                            <th class="text-end">Realisasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark">Pokok Angsuran</div>
                                                <small class="text-muted">Pengembalian Piutang</small>
                                            </td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($totalPrediksiPokok, 0, ',', '.') }}</td>
                                            <td class="text-end fw-bold text-primary">Rp {{ number_format($totalRealisasiPokok, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-success">Pendapatan Jasa</div>
                                                <small class="text-muted">Murni Laba / SHU</small>
                                            </td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($totalPrediksiJasa, 0, ',', '.') }}</td>
                                            <td class="text-end fw-bold text-success">Rp {{ number_format($totalRealisasiJasa, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr class="table-primary bg-opacity-10">
                                            <td class="fw-bold">Sub-Total Angsuran</td>
                                            <td class="text-end fw-bold">Rp {{ number_format($totalPrediksiAngsuranKotor, 0, ',', '.') }}</td>
                                            <td class="text-end fw-bold text-primary">Rp {{ number_format($totalRealisasiAngsuranKotor, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr style="background-color: #f0fdfa;">
                                            <td>
                                                <div class="fw-bold" style="color: #0f766e;"><i class="fa-solid fa-piggy-bank me-1"></i>Tabungan Sukarela</div>
                                                <small class="text-muted">Dari 3x Histori Setor ({{ $countPenabungSukarela }} Guru)</small>
                                            </td>
                                            <td class="text-end fw-bold" style="color: #0f766e;">Rp {{ number_format($totalPrediksiSimpananSukarela, 0, ',', '.') }}</td>
                                            <td class="text-end fw-bold" style="color: #0f766e;">Rp {{ number_format($realSimpananSukarela, 0, ',', '.') }}</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark">Simpanan Wajib & Pokok</div>
                                                <small class="text-muted">Setoran Rutin Anggota</small>
                                            </td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($totalPrediksiSimpananWajib, 0, ',', '.') }}</td>
                                            <td class="text-end fw-bold">Rp {{ number_format($realSimpananWajib + $realSimpananPokok, 0, ',', '.') }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="table-light border-top">
                                        <tr>
                                            <th class="fw-bold">GRAND TOTAL KSP</th>
                                            <th class="text-end fw-bold">Rp {{ number_format($grandPrediksiUangKotorKsp, 0, ',', '.') }}</th>
                                            <th class="text-end fw-bold text-success">Rp {{ number_format($grandRealisasiUangKotorKsp, 0, ',', '.') }}</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel Rincian Sub-Periode --}}
            <div class="card premium-card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                                <i class="fa-solid fa-table-list text-primary me-2"></i>Tabel Rincian Prediksi / Rencana vs Realisasi ({{ $subPeriodBreakdown['title'] }})
                            </h6>
                            <p class="text-muted mb-0" style="font-size: 12px;">
                                Menampilkan perbandingan nilai prediksi/rencana dan realisasi aktual untuk angsuran pinjaman, jasa (SHU), dan tabungan sukarela
                            </p>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle border" style="font-size: 12.5px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th rowspan="2" class="align-middle border-end">PERIODE</th>
                                    <th colspan="3" class="text-center border-end bg-primary bg-opacity-10 text-primary">ANGSURAN PINJAMAN (PREDIKSI vs REALISASI)</th>
                                    <th colspan="2" class="text-center border-end" style="background-color: #f0fdfa; color: #0f766e;">TABUNGAN SUKARELA</th>
                                    <th colspan="2" class="text-center border-end bg-warning bg-opacity-10 text-dark">GRAND TOTAL KAS MASUK KSP<br><small class="fw-normal">(Pinjaman + Sukarela + Wajib)</small></th>
                                    <th rowspan="2" class="text-center align-middle">CAPAIAN</th>
                                </tr>
                                <tr>
                                    <th class="text-end bg-primary bg-opacity-10">Pokok<br><small class="fw-normal">(Pred / Real)</small></th>
                                    <th class="text-end bg-primary bg-opacity-10">Jasa SHU<br><small class="fw-normal">(Pred / Real)</small></th>
                                    <th class="text-end border-end bg-primary bg-opacity-10">Kotor Pinjaman<br><small class="fw-normal">(Pred / Real)</small></th>

                                    <th class="text-end" style="background-color: #f0fdfa; color: #0f766e;">Prediksi</th>
                                    <th class="text-end border-end" style="background-color: #f0fdfa; color: #0f766e;">Realisasi</th>

                                    <th class="text-end bg-warning bg-opacity-10">Prediksi Total</th>
                                    <th class="text-end border-end bg-warning bg-opacity-10">Realisasi Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($subPeriodBreakdown['rows'] as $row)
                                <tr>
                                    <td class="fw-bold border-end">
                                        {{ $row['label'] }}
                                        @if($row['trx_count'] > 0)
                                            <span class="badge bg-success bg-opacity-10 text-success ms-1" style="font-size: 10px;">{{ $row['trx_count'] }} trx</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="text-muted" style="font-size: 11px;">P: Rp {{ number_format($row['pred_pokok'], 0, ',', '.') }}</div>
                                        <div class="fw-semibold text-dark">R: Rp {{ number_format($row['real_pokok'], 0, ',', '.') }}</div>
                                    </td>
                                    <td class="text-end">
                                        <div class="text-muted" style="font-size: 11px;">P: Rp {{ number_format($row['pred_jasa'], 0, ',', '.') }}</div>
                                        <div class="fw-bold text-success">R: Rp {{ number_format($row['real_jasa'], 0, ',', '.') }}</div>
                                    </td>
                                    <td class="text-end border-end">
                                        <div class="text-primary fw-semibold" style="font-size: 11.5px;">P: Rp {{ number_format($row['pred_angsuran_kotor'], 0, ',', '.') }}</div>
                                        <div class="fw-bold {{ $row['real_angsuran_kotor'] > 0 ? 'text-dark' : 'text-muted' }}">R: Rp {{ number_format($row['real_angsuran_kotor'], 0, ',', '.') }}</div>
                                    </td>

                                    <td class="text-end fw-semibold" style="color: #0f766e;">
                                        Rp {{ number_format($row['pred_sukarela'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fw-bold border-end" style="color: #0f766e;">
                                        Rp {{ number_format($row['real_sukarela'], 0, ',', '.') }}
                                    </td>

                                    <td class="text-end fw-bold text-secondary">
                                        Rp {{ number_format($row['pred_grand_kotor'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fw-bold border-end {{ $row['real_grand_kotor'] > 0 ? 'text-success' : 'text-muted' }}">
                                        Rp {{ number_format($row['real_grand_kotor'], 0, ',', '.') }}
                                    </td>

                                    <td class="text-center">
                                        @if($row['capaian_persen'] >= 100)
                                            <span class="badge bg-success rounded-pill px-2 py-1">{{ $row['capaian_persen'] }}%</span>
                                        @elseif($row['capaian_persen'] > 0)
                                            <span class="badge bg-primary rounded-pill px-2 py-1">{{ $row['capaian_persen'] }}%</span>
                                        @else
                                            <span class="badge bg-light text-muted border rounded-pill px-2 py-1">0%</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td class="border-end">TOTAL PERIODE INI</td>
                                    <td class="text-end">
                                        P: Rp {{ number_format($totalPrediksiPokok, 0, ',', '.') }}<br>
                                        R: Rp {{ number_format($totalRealisasiPokok, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end text-success">
                                        P: Rp {{ number_format($totalPrediksiJasa, 0, ',', '.') }}<br>
                                        R: Rp {{ number_format($totalRealisasiJasa, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end border-end text-primary">
                                        P: Rp {{ number_format($totalPrediksiAngsuranKotor, 0, ',', '.') }}<br>
                                        R: Rp {{ number_format($totalRealisasiAngsuranKotor, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end" style="color: #0f766e;">Rp {{ number_format($totalPrediksiSimpananSukarela, 0, ',', '.') }}</td>
                                    <td class="text-end border-end" style="color: #0f766e;">Rp {{ number_format($realSimpananSukarela, 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($grandPrediksiUangKotorKsp, 0, ',', '.') }}</td>
                                    <td class="text-end border-end text-success">Rp {{ number_format($grandRealisasiUangKotorKsp, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-dark rounded-pill px-2 py-1">{{ $persenCapaianGrandKsp }}%</span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Jika Filter Bukan Tahunan, Tampilkan Juga Tren Tahunan (12 Bulan) Sebagai Konteks --}}
            @if($filterType !== 'tahunan')
            <div class="card premium-card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                                <i class="fa-solid fa-chart-line text-success me-2"></i>Tren Tahunan: Prediksi vs Realisasi Setiap Bulan (Tahun {{ $selectedYear }})
                            </h6>
                            <p class="text-muted mb-0" style="font-size: 12px;">
                                Klik pada nama bulan di bawah untuk langsung melihat analisis detail bulan tersebut
                            </p>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2 mt-md-0">
                            @foreach($monthlySeries['rows'] as $mItem)
                                <a href="{{ route('analisis-ksp.index', ['filter_type' => 'bulanan', 'month' => $mItem['month_num'], 'year' => $selectedYear, 'prediction_mode' => $predictionMode]) }}"
                                   class="btn btn-sm {{ ($filterType === 'bulanan' && $selectedMonth == $mItem['month_num']) ? 'btn-primary' : ($mItem['real_angsuran_kotor'] > 0 ? 'btn-outline-success' : 'btn-outline-secondary') }} fw-bold py-1 px-2"
                                   style="font-size: 11px; border-radius: 6px;">
                                    {{ $mItem['short_label'] }}
                                    @if($mItem['real_angsuran_kotor'] > 0)
                                        <i class="fa-solid fa-circle-check ms-1" style="font-size: 9px;"></i>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="yearlyContextChart"></canvas>
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- ================================================================ --}}
        {{-- TAB 2: ANALISIS PINJAMAN PER ANGGOTA & HISTORY 3X BAYAR TERAKHIR --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ request()->has('status_bayar') || request()->has('search') ? 'show active' : '' }}" id="memberPane" role="tabpanel">
            <div class="card premium-card">
                <div class="card-body p-4">
                    <div class="row g-3 align-items-center justify-content-between mb-4">
                        <div class="col-12 col-lg-5">
                            <h6 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                                <i class="fa-solid fa-user-check text-primary me-2"></i>Rincian Prediksi & Realisasi Pinjaman + Tabungan Sukarela Per Anggota
                            </h6>
                            <p class="text-muted mb-0" style="font-size: 12px;">
                                Dihitung otomatis dari sisa pinjaman berjalan & rata-rata 3 riwayat pembayaran terakhir masing-masing anggota
                            </p>
                        </div>

                        <div class="col-12 col-lg-7">
                            <form action="{{ route('analisis-ksp.index') }}" method="GET" class="d-flex flex-wrap justify-content-lg-end gap-2">
                                <input type="hidden" name="filter_type" value="{{ $filterType }}">
                                <input type="hidden" name="year" value="{{ $selectedYear }}">
                                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                                <input type="hidden" name="week" value="{{ $selectedWeek }}">
                                <input type="hidden" name="start_date" value="{{ $startDate }}">
                                <input type="hidden" name="end_date" value="{{ $endDate }}">
                                <input type="hidden" name="prediction_mode" value="{{ $predictionMode }}">

                                <select name="status_bayar" class="form-select form-select-sm w-auto fw-bold" onchange="this.form.submit()" style="border-radius: 8px;">
                                    <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Peminjam ({{ $countPeminjamAktif }})</option>
                                    <option value="sudah_bayar" {{ $statusFilter === 'sudah_bayar' ? 'selected' : '' }}>Sudah Bayar Periode Ini ({{ $countSudahBayar }})</option>
                                    <option value="belum_bayar" {{ $statusFilter === 'belum_bayar' ? 'selected' : '' }}>Belum Bayar / Potensi Masuk ({{ $countBelumBayar }})</option>
                                </select>

                                <div class="input-group input-group-sm" style="width: 230px;">
                                    <input type="text" name="search" class="form-control" placeholder="Cari nama anggota..." value="{{ $search }}">
                                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-search"></i></button>
                                    @if($search !== '' || $statusFilter !== 'semua')
                                        <a href="{{ route('analisis-ksp.index', ['filter_type' => $filterType, 'year' => $selectedYear, 'month' => $selectedMonth, 'week' => $selectedWeek, 'prediction_mode' => $predictionMode, 'status_bayar' => 'semua']) }}" class="btn btn-outline-secondary" title="Reset Filter">
                                            <i class="fa-solid fa-xmark"></i>
                                        </a>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle border" style="font-size: 12.5px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th width="4%" class="text-center">NO</th>
                                    <th width="19%">ANGGOTA & DATA PINJAMAN</th>
                                    <th width="25%">HISTORI 3X BAYAR TERAKHIR<br><small class="fw-normal">(Dasar Prediksi Sistem)</small></th>
                                    <th width="15%" class="text-end bg-primary bg-opacity-10 text-primary">PREDIKSI / RENCANA<br><small class="fw-normal">(Pokok + Jasa + Sukarela)</small></th>
                                    <th width="15%" class="text-end bg-success bg-opacity-10 text-success">REALISASI PERIODE INI<br><small class="fw-normal">(Pokok + Jasa + Sukarela)</small></th>
                                    <th width="14%" class="text-center">STATUS & POTENSI SISA</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($memberAnalysis as $idx => $m)
                                <tr>
                                    <td class="text-center fw-bold text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                            {{ $m['nama_anggota'] }}
                                            @if($m['is_topup'])
                                                <span class="badge bg-warning text-dark ms-1" style="font-size: 9px;">TOP-UP</span>
                                            @endif
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 11.5px;">
                                            <div>Plafon: <strong>Rp {{ number_format($m['jumlah_pinjam'], 0, ',', '.') }}</strong> ({{ $m['lama_angsuran'] }} bln)</div>
                                            <div>Sisa Pokok: <strong class="text-danger">Rp {{ number_format($m['sisa_pokok_saat_ini'], 0, ',', '.') }}</strong></div>
                                            @if($m['saldo_sukarela'] > 0)
                                                <div style="color: #0f766e;"><i class="fa-solid fa-piggy-bank me-1"></i>Saldo Sukarela: <strong>Rp {{ number_format($m['saldo_sukarela'], 0, ',', '.') }}</strong></div>
                                            @endif
                                            <div class="mt-1">Pola: <span class="badge bg-{{ $m['pola_badge'] }} bg-opacity-15 text-{{ $m['pola_badge'] }} border border-{{ $m['pola_badge'] }} border-opacity-25" style="font-size: 10px;">{{ $m['pola_label'] }}</span></div>
                                        </div>
                                    </td>

                                    {{-- Histori 3 Pembayaran Terakhir --}}
                                    <td>
                                        @if(count($m['history_list']) > 0)
                                            @foreach($m['history_list'] as $hIdx => $h)
                                                <div class="history-mini-item d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary me-1">#{{ $hIdx + 1 }}</span>
                                                        <span class="text-muted">{{ $h['tanggal'] }}</span>
                                                    </div>
                                                    <div class="text-end">
                                                        <strong class="text-dark">Rp {{ number_format($h['jumlah_bayar'], 0, ',', '.') }}</strong>
                                                        <div class="text-muted" style="font-size: 10px;">
                                                            Pokok: {{ number_format($h['pokok'], 0, ',', '.') }} | Jasa: <span class="text-success fw-bold">{{ number_format($h['jasa'], 0, ',', '.') }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                            <div class="mt-1 d-flex justify-content-between align-items-center px-1" style="font-size: 11px;">
                                                <span class="text-muted"><i class="fa-regular fa-clock me-1"></i>Minggu ke-{{ $m['typical_week'] }} (Tgl ~{{ $m['typical_day'] }})</span>
                                                <span class="text-primary fw-bold">Avg: Rp {{ number_format($m['avg_total_3'], 0, ',', '.') }}</span>
                                            </div>
                                        @else
                                            <div class="p-2 rounded bg-light border text-muted fst-italic" style="font-size: 11.5px;">
                                                <i class="fa-solid fa-circle-info me-1 text-secondary"></i> Belum ada riwayat bayar angsuran. Menggunakan kontrak standar:
                                                <div class="mt-1 fw-semibold text-dark not-italic">
                                                    Pokok: Rp {{ number_format($m['kontrak_pokok'], 0, ',', '.') }} | Jasa: Rp {{ number_format($m['kontrak_jasa'], 0, ',', '.') }}
                                                </div>
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Prediksi Periode Ini --}}
                                    <td class="text-end bg-primary bg-opacity-10">
                                        <div class="fw-extrabold text-primary" style="font-size: 14px; font-weight: 800;">
                                            Rp {{ number_format($m['pred_total'], 0, ',', '.') }}
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 11px;">
                                            <div>Pokok: <strong>Rp {{ number_format($m['pred_pokok'], 0, ',', '.') }}</strong></div>
                                            <div>Jasa (SHU): <strong class="text-success">Rp {{ number_format($m['pred_jasa'], 0, ',', '.') }}</strong></div>
                                            @if($m['pred_sukarela'] > 0)
                                                <div class="border-top pt-1 mt-1" style="color: #0f766e;">
                                                    + Sukarela: <strong>Rp {{ number_format($m['pred_sukarela'], 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Realisasi Periode Ini --}}
                                    <td class="text-end {{ $m['sudah_bayar'] ? 'bg-success bg-opacity-10' : '' }}">
                                        <div class="fw-extrabold {{ $m['sudah_bayar'] ? 'text-success' : 'text-muted' }}" style="font-size: 14px; font-weight: 800;">
                                            Rp {{ number_format($m['real_total'], 0, ',', '.') }}
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 11px;">
                                            <div>Pokok: <strong>Rp {{ number_format($m['real_pokok'], 0, ',', '.') }}</strong></div>
                                            <div>Jasa (SHU): <strong class="text-success">Rp {{ number_format($m['real_jasa'], 0, ',', '.') }}</strong></div>
                                            @if($m['real_sukarela'] > 0 || $m['pred_sukarela'] > 0)
                                                <div class="border-top pt-1 mt-1" style="color: #0f766e;">
                                                    + Sukarela: <strong>Rp {{ number_format($m['real_sukarela'], 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Status & Potensi Sisa --}}
                                    <td class="text-center">
                                        @if($m['sudah_bayar'])
                                            <span class="badge bg-success px-2 py-1 rounded-pill mb-1">
                                                <i class="fa-solid fa-check me-1"></i> Sudah Bayar ({{ $m['capaian_persen'] }}%)
                                            </span>
                                            @if($m['selisih_total'] >= 0)
                                                <div class="text-success fw-bold" style="font-size: 11px;">
                                                    +Rp {{ number_format($m['selisih_total'], 0, ',', '.') }} dari prediksi
                                                </div>
                                            @else
                                                <div class="text-warning fw-bold" style="font-size: 11px;">
                                                    Kurang Rp {{ number_format(abs($m['selisih_total']), 0, ',', '.') }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="badge bg-warning text-dark px-2 py-1 rounded-pill mb-1">
                                                <i class="fa-solid fa-clock me-1"></i> Belum Bayar
                                            </span>
                                            <div class="text-muted" style="font-size: 11px;">
                                                Potensi Masuk:<br>
                                                <strong class="text-dark">Rp {{ number_format($m['sisa_potensi_total'], 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-folder-open fs-2 mb-2 d-block"></i>
                                        Tidak ada data anggota peminjam yang sesuai dengan filter pencarian.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            @if(count($memberAnalysis) > 0)
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="3" class="text-end">TOTAL ({{ count($memberAnalysis) }} ANGGOTA PEMINJAM):</td>
                                    <td class="text-end text-primary">
                                        Rp {{ number_format(collect($memberAnalysis)->sum('pred_total'), 0, ',', '.') }}
                                        <div class="fw-normal text-muted" style="font-size: 11px;">
                                            Jasa: Rp {{ number_format(collect($memberAnalysis)->sum('pred_jasa'), 0, ',', '.') }}
                                        </div>
                                    </td>
                                    <td class="text-end text-success">
                                        Rp {{ number_format(collect($memberAnalysis)->sum('real_total'), 0, ',', '.') }}
                                        <div class="fw-normal text-muted" style="font-size: 11px;">
                                            Jasa: Rp {{ number_format(collect($memberAnalysis)->sum('real_jasa'), 0, ',', '.') }}
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        Potensi Sisa:<br>
                                        <span class="text-danger">Rp {{ number_format(collect($memberAnalysis)->sum('sisa_potensi_total'), 0, ',', '.') }}</span>
                                    </td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- TAB 3: ANALISIS TABUNGAN SUKARELA PER ANGGOTA (3X HISTORI SETOR) --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade" id="sukarelaPane" role="tabpanel">
            <div class="card premium-card">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                        <div>
                            <h6 class="fw-bold mb-1" style="color: #0f766e;">
                                <i class="fa-solid fa-piggy-bank me-2"></i>Analisis Prediksi & Realisasi Tabungan Sukarela Per Anggota ({{ $periodLabel }})
                            </h6>
                            <p class="text-muted mb-0" style="font-size: 12px;">
                                Dihitung otomatis dari rata-rata 3x setoran Tabungan Sukarela terakhir masing-masing guru beserta saldo mengendap saat ini
                            </p>
                        </div>
                        <div class="d-flex gap-2 mt-2 mt-md-0">
                            <span class="badge bg-light text-dark border px-3 py-2" style="font-size: 12px;">
                                Total Saldo Mengendap: <strong style="color: #0f766e;">Rp {{ number_format($totalSaldoSukarelaKeseluruhan, 0, ',', '.') }}</strong>
                            </span>
                            <span class="badge bg-light text-dark border px-3 py-2" style="font-size: 12px;">
                                Sudah Setor Periode Ini: <strong class="text-success">{{ $countSudahSetorSukarela }} / {{ $countPenabungSukarela }} Guru</strong>
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle border" style="font-size: 12.5px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th width="5%" class="text-center">NO</th>
                                    <th width="22%">NAMA ANGGOTA & SALDO SUKARELA</th>
                                    <th width="28%">HISTORI 3X SETOR SUKARELA TERAKHIR<br><small class="fw-normal">(Dasar Prediksi Tabungan Sukarela)</small></th>
                                    <th width="15%" class="text-end" style="background-color: #f0fdfa; color: #0f766e;">PREDIKSI SETOR<br><small class="fw-normal">PERIODE INI</small></th>
                                    <th width="15%" class="text-end bg-success bg-opacity-10 text-success">REALISASI SETOR<br><small class="fw-normal">PERIODE INI</small></th>
                                    <th width="15%" class="text-center">STATUS & POTENSI SISA</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sukarelaMemberAnalysis as $sIdx => $sm)
                                <tr>
                                    <td class="text-center fw-bold text-muted">{{ $sIdx + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ $sm['nama_anggota'] }}</div>
                                        <div class="mt-1" style="font-size: 11.5px;">
                                            <span class="text-muted">Saldo Sukarela Saat Ini:</span><br>
                                            <strong style="color: #0f766e; font-size: 13px;">Rp {{ number_format($sm['saldo_sukarela'], 0, ',', '.') }}</strong>
                                        </div>
                                    </td>
                                    <td>
                                        @if(count($sm['history_list']) > 0)
                                            @foreach($sm['history_list'] as $hIdx => $sh)
                                                <div class="history-mini-item d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary me-1">#{{ $hIdx + 1 }}</span>
                                                        <span class="text-muted">{{ $sh['tanggal'] }}</span>
                                                    </div>
                                                    <strong style="color: #0f766e;">Rp {{ number_format($sh['jumlah'], 0, ',', '.') }}</strong>
                                                </div>
                                            @endforeach
                                            <div class="mt-1 text-end px-1" style="font-size: 11px;">
                                                <span class="fw-bold text-primary">Rata-rata 3x Setor: Rp {{ number_format($sm['avg_sukarela_3'], 0, ',', '.') }}/bln</span>
                                            </div>
                                        @else
                                            <span class="text-muted fst-italic">Belum ada histori setoran</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold" style="background-color: #f0fdfa; color: #0f766e; font-size: 14px;">
                                        Rp {{ number_format($sm['pred_sukarela'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-end {{ $sm['sudah_setor'] ? 'bg-success bg-opacity-10' : '' }}">
                                        <div class="fw-bold {{ $sm['sudah_setor'] ? 'text-success' : 'text-muted' }}" style="font-size: 14px;">
                                            Rp {{ number_format($sm['real_sukarela_masuk'], 0, ',', '.') }}
                                        </div>
                                        @if($sm['real_sukarela_keluar'] > 0)
                                            <div class="text-danger" style="font-size: 11px;">
                                                Penarikan: (Rp {{ number_format($sm['real_sukarela_keluar'], 0, ',', '.') }})
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($sm['sudah_setor'])
                                            <span class="badge bg-success rounded-pill px-2 py-1">
                                                <i class="fa-solid fa-check me-1"></i> Sudah Setor ({{ $sm['capaian_persen'] }}%)
                                            </span>
                                        @else
                                            <span class="badge bg-warning text-dark rounded-pill px-2 py-1 mb-1">
                                                <i class="fa-solid fa-clock me-1"></i> Belum Setor
                                            </span>
                                            <div class="text-muted" style="font-size: 11px;">
                                                Potensi Masuk: <strong>Rp {{ number_format($sm['sisa_potensi'], 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        Belum ada data penabung sukarela.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            @if(count($sukarelaMemberAnalysis) > 0)
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="3" class="text-end">TOTAL TABUNGAN SUKARELA ({{ count($sukarelaMemberAnalysis) }} ANGGOTA):</td>
                                    <td class="text-end" style="color: #0f766e;">Rp {{ number_format(collect($sukarelaMemberAnalysis)->sum('pred_sukarela'), 0, ',', '.') }}</td>
                                    <td class="text-end text-success">Rp {{ number_format(collect($sukarelaMemberAnalysis)->sum('real_sukarela_masuk'), 0, ',', '.') }}</td>
                                    <td class="text-center text-danger">Potensi Sisa: Rp {{ number_format(collect($sukarelaMemberAnalysis)->sum('sisa_potensi'), 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- TAB 4: PROYEKSI ARUS KAS 6 BULAN KE DEPAN (FORWARD FORECASTING)  --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade" id="forecastPane" role="tabpanel">
            <div class="card premium-card mb-4">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <h6 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                            <i class="fa-solid fa-forward-fast text-warning me-2"></i>Simulasi Proyeksi Pendapatan, Tabungan Sukarela & Arus Kas 6 Bulan Ke Depan
                        </h6>
                        <p class="text-muted mb-0" style="font-size: 12.5px;">
                            Proyeksi ini menghitung pengurangan sisa pokok pinjaman masing-masing anggota setiap bulan berdasarkan rata-rata pembayaran 3x terakhirnya, ditambah proyeksi Tabungan Sukarela & Simpanan Wajib.
                        </p>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle border" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>BULAN PROYEKSI</th>
                                    <th class="text-center">PEMINJAM AKTIF</th>
                                    <th class="text-end">ESTIMASI POKOK</th>
                                    <th class="text-end text-success">ESTIMASI JASA (SHU)</th>
                                    <th class="text-end text-primary">ANGSURAN KOTOR</th>
                                    <th class="text-end" style="color: #0f766e;">ESTIMASI TAB. SUKARELA</th>
                                    <th class="text-end">SIMPANAN WAJIB</th>
                                    <th class="text-end fw-bold">GRAND TOTAL KAS MASUK</th>
                                    <th class="text-center">ESTIMASI PINJAMAN LUNAS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($forecast6Months as $f)
                                <tr>
                                    <td class="fw-bold">
                                        <span class="badge bg-primary bg-opacity-10 text-primary me-1">Bulan +{{ $f['step'] }}</span>
                                        {{ $f['bulan_label'] }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary rounded-pill">{{ $f['peminjam_aktif'] }} Guru</span>
                                    </td>
                                    <td class="text-end">Rp {{ number_format($f['pred_pokok'], 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-success">Rp {{ number_format($f['pred_jasa'], 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-primary">Rp {{ number_format($f['pred_angsuran_kotor'], 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold" style="color: #0f766e;">Rp {{ number_format($f['pred_sukarela'], 0, ',', '.') }}</td>
                                    <td class="text-end text-muted">Rp {{ number_format($f['pred_wajib'], 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-dark">Rp {{ number_format($f['pred_grand_total'], 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        @if($f['akan_lunas_count'] > 0)
                                            <span class="badge bg-info text-dark fw-bold" title="{{ implode(', ', $f['akan_lunas_names']) }}">
                                                <i class="fa-solid fa-flag-checkered me-1"></i> {{ $f['akan_lunas_count'] }} Anggota Lunas
                                            </span>
                                            <div class="text-muted mt-1" style="font-size: 10.5px;">
                                                {{ implode(', ', array_slice($f['akan_lunas_names'], 0, 2)) }}{{ count($f['akan_lunas_names']) > 2 ? ', dll.' : '' }}
                                            </div>
                                        @else
                                            <span class="text-muted" style="font-size: 11px;">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    function setFilterType(type) {
        document.getElementById('filterTypeInput').value = type;

        const groups = {
            mingguan: document.getElementById('filterGroupMingguan'),
            bulanan: document.getElementById('filterGroupBulanan'),
            tahunan: document.getElementById('filterGroupTahunan'),
            custom: document.getElementById('filterGroupCustom')
        };

        Object.keys(groups).forEach(function (k) {
            const el = groups[k];
            if (!el) return;
            if (k === type) {
                el.classList.remove('d-none');
                el.querySelectorAll('select, input').forEach(inp => inp.disabled = false);
            } else {
                el.classList.add('d-none');
                el.querySelectorAll('select, input').forEach(inp => inp.disabled = true);
            }
        });

        document.querySelectorAll('.filter-pill-btn').forEach(btn => btn.classList.remove('active'));
        event.currentTarget.classList.add('active');

        if (type !== 'custom') {
            document.getElementById('filterAnalysisForm').submit();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // 1. Sub-Period Breakdown Chart
        const subCtx = document.getElementById('subPeriodChart');
        if (subCtx) {
            new Chart(subCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($subPeriodBreakdown['labels']) !!},
                    datasets: [
                        {
                            label: 'Prediksi Uang Kotor Angsuran',
                            data: {!! json_encode($subPeriodBreakdown['pred_kotor']) !!},
                            backgroundColor: 'rgba(10, 61, 115, 0.78)',
                            borderColor: 'rgba(10, 61, 115, 1)',
                            borderWidth: 1.5,
                            borderRadius: 6
                        },
                        {
                            label: 'Realisasi Uang Kotor Angsuran',
                            data: {!! json_encode($subPeriodBreakdown['real_kotor']) !!},
                            backgroundColor: 'rgba(16, 185, 129, 0.82)',
                            borderColor: 'rgba(5, 150, 105, 1)',
                            borderWidth: 1.5,
                            borderRadius: 6
                        },
                        {
                            label: 'Prediksi Tabungan Sukarela',
                            data: {!! json_encode($subPeriodBreakdown['pred_sukarela']) !!},
                            backgroundColor: 'rgba(20, 184, 166, 0.7)',
                            borderColor: 'rgba(15, 118, 110, 1)',
                            borderWidth: 1.5,
                            borderRadius: 6
                        },
                        {
                            label: 'Realisasi Tabungan Sukarela',
                            data: {!! json_encode($subPeriodBreakdown['real_sukarela']) !!},
                            backgroundColor: 'rgba(6, 182, 212, 0.85)',
                            borderColor: 'rgba(8, 145, 178, 1)',
                            borderWidth: 1.5,
                            borderRadius: 6
                        },
                        {
                            label: 'Prediksi Jasa (SHU)',
                            data: {!! json_encode($subPeriodBreakdown['pred_jasa']) !!},
                            backgroundColor: 'rgba(99, 102, 241, 0.75)',
                            borderColor: 'rgba(79, 70, 229, 1)',
                            borderWidth: 1.5,
                            borderRadius: 6
                        },
                        {
                            label: 'Realisasi Jasa (SHU)',
                            data: {!! json_encode($subPeriodBreakdown['real_jasa']) !!},
                            backgroundColor: 'rgba(245, 158, 11, 0.85)',
                            borderColor: 'rgba(217, 119, 6, 1)',
                            borderWidth: 1.5,
                            borderRadius: 6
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
                                usePointStyle: true,
                                pointStyle: 'circle',
                                font: { family: "'Nunito', sans-serif", weight: 'bold', size: 11 }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    return (ctx.dataset.label || '') + ': Rp ' + parseInt(ctx.raw || 0).toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (val) {
                                    if (val >= 1000000) return 'Rp ' + (val / 1000000).toFixed(1) + ' Jt';
                                    return 'Rp ' + parseInt(val).toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }

        // 2. Yearly Context Chart (12 Months)
        const yrCtx = document.getElementById('yearlyContextChart');
        if (yrCtx) {
            new Chart(yrCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($monthlySeries['labels']) !!},
                    datasets: [
                        {
                            label: 'Prediksi Angsuran Kotor / Bulan',
                            data: {!! json_encode($monthlySeries['pred_kotor']) !!},
                            backgroundColor: 'rgba(148, 163, 184, 0.45)',
                            borderColor: 'rgba(100, 116, 139, 0.9)',
                            borderWidth: 1.5,
                            borderRadius: 5
                        },
                        {
                            label: 'Realisasi Angsuran Kotor / Bulan',
                            data: {!! json_encode($monthlySeries['real_kotor']) !!},
                            backgroundColor: 'rgba(10, 61, 115, 0.85)',
                            borderColor: 'rgba(10, 61, 115, 1)',
                            borderWidth: 1.5,
                            borderRadius: 5
                        },
                        {
                            label: 'Prediksi Tabungan Sukarela',
                            data: {!! json_encode($monthlySeries['pred_sukarela']) !!},
                            backgroundColor: 'rgba(20, 184, 166, 0.5)',
                            borderColor: 'rgba(15, 118, 110, 1)',
                            borderWidth: 1.5,
                            borderRadius: 5
                        },
                        {
                            label: 'Realisasi Tabungan Sukarela',
                            data: {!! json_encode($monthlySeries['real_sukarela']) !!},
                            backgroundColor: 'rgba(6, 182, 212, 0.85)',
                            borderColor: 'rgba(8, 145, 178, 1)',
                            borderWidth: 1.5,
                            borderRadius: 5
                        },
                        {
                            type: 'line',
                            label: 'Prediksi Jasa (SHU)',
                            data: {!! json_encode($monthlySeries['pred_jasa']) !!},
                            borderColor: 'rgba(16, 185, 129, 1)',
                            backgroundColor: 'rgba(16, 185, 129, 0.15)',
                            borderWidth: 2,
                            tension: 0.3,
                            pointRadius: 3
                        },
                        {
                            type: 'line',
                            label: 'Realisasi Jasa (SHU)',
                            data: {!! json_encode($monthlySeries['real_jasa']) !!},
                            borderColor: 'rgba(245, 158, 11, 1)',
                            backgroundColor: 'rgba(245, 158, 11, 0.2)',
                            borderWidth: 2.5,
                            tension: 0.3,
                            pointRadius: 4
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
                                usePointStyle: true,
                                pointStyle: 'circle',
                                font: { family: "'Nunito', sans-serif", weight: 'bold', size: 11 }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    return (ctx.dataset.label || '') + ': Rp ' + parseInt(ctx.raw || 0).toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (val) {
                                    if (val >= 1000000) return 'Rp ' + (val / 1000000).toFixed(0) + ' Jt';
                                    return 'Rp ' + parseInt(val).toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
@endsection
