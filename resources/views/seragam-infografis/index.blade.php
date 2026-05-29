@extends('layouts.app')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800;900&display=swap');
    
    :root {
        --smancir-blue: #0f172a;
        --smancir-accent-blue: #2563eb;
        --smancir-teal: #0d9488;
        --smancir-emerald: #059669;
        --smancir-rose: #e11d48;
        --smancir-amber: #d97706;
        --smancir-gray: #475569;
        --smancir-slate: #f8fafc;
    }

    .dashboard-font {
        font-family: 'Nunito', sans-serif;
    }

    .premium-card {
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 8px -1px rgba(15, 23, 42, 0.02);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .premium-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -3px rgba(15, 23, 42, 0.06), 0 4px 12px -2px rgba(15, 23, 42, 0.03);
    }

    .financial-kpi-card {
        border-radius: 16px;
        border: none;
        overflow: hidden;
        position: relative;
    }

    .kpi-circle-indicator {
        position: absolute;
        right: -15px;
        bottom: -15px;
        width: 100px;
        height: 100px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .advisor-avatar-box {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: #ffffff;
        font-size: 26px;
        border-radius: 14px;
        box-shadow: 0 6px 15px -3px rgba(15, 23, 42, 0.2);
    }

    .progress-bar-premium {
        height: 8px;
        border-radius: 4px;
        background-color: #e2e8f0;
    }

    .progress-bar-premium .progress-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .nav-pills-sizes .nav-link {
        color: var(--smancir-gray);
        font-weight: 700;
        font-size: 12px;
        padding: 4px 16px;
        border-radius: 20px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        margin-right: 6px;
    }

    .nav-pills-sizes .nav-link.active {
        color: #ffffff;
        background-color: var(--smancir-accent-blue);
        border-color: var(--smancir-accent-blue);
    }

    .size-badge-pill {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
    }

    .top-demand-badge {
        font-size: 9px;
        padding: 2px 6px;
        border-radius: 10px;
        font-weight: 700;
        letter-spacing: 0.5px;
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }
</style>

<div class="container-fluid py-2 dashboard-font">
    {{-- Page Header --}}
    <div class="row mb-4 align-items-center">
        <div class="col-md-7">
            <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue); font-size: 24px;">
                <i class="fa-solid fa-chart-line text-primary me-2"></i>Infografis Penjualan Seragam
            </h4>
            <div class="text-muted" style="font-size: 13px;">Dashboard evaluasi eksekutif dan analisis logistik-finansial Ketua Koperasi</div>
        </div>
        <div class="col-md-5 text-md-end mt-2 mt-md-0">
            <form action="{{ route('seragam.infografis.index') }}" method="GET" class="d-inline-block">
                <div class="d-flex align-items-center gap-2 justify-content-md-end">
                    <label class="form-label mb-0 fw-bold text-secondary text-nowrap" style="font-size: 12px;">TAHUN AJARAN:</label>
                    <select name="setting_id" class="form-select form-select-sm border-2 fw-extrabold text-primary shadow-sm" style="font-size: 13px; border-color: #cbd5e1; width: 220px;" onchange="this.form.submit();">
                        @foreach($tahunPelajarans as $tp)
                            <option value="{{ $tp->id }}" {{ $selectedSettingId == $tp->id ? 'selected' : '' }}>
                                Tahun Pelajaran {{ $tp->tahun_pelajaran }} {{ $tp->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
    </div>

    {{-- DYNAMIC STRATEGIC ADVISOR: "Pesan Ketua Koperasi" --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #ffffff, #f1f5f9); border: 1px solid rgba(148, 163, 184, 0.15);">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row gap-3 align-items-start">
                <div class="advisor-avatar-box d-flex align-items-center justify-content-center flex-shrink-0">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-1" style="color: var(--smancir-blue); font-size: 16px;">Catatan Strategis & Evaluasi Ketua Koperasi</h5>
                    <p class="text-muted mb-3" style="font-size: 12px; letter-spacing: 0.2px;">Rekomendasi di bawah ini digenerate secara otomatis berdasarkan analisis rasio piutang, logistik, dan tingkat konversi WhatsApp aktif.</p>
                    
                    <div class="row g-3">
                        @forelse($advisoryNotes as $note)
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 border bg-white h-100 shadow-sm" style="border-left: 4px solid var(--bs-{{ $note['type'] }}) !important;">
                                    <div class="d-flex gap-2 align-items-center mb-2">
                                        <i class="{{ $note['icon'] }} text-{{ $note['type'] }}" style="font-size: 15px;"></i>
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 13px;">{{ $note['title'] }}</h6>
                                    </div>
                                    <div class="text-muted" style="font-size: 12px; line-height: 1.5; text-align: justify;">{{ $note['text'] }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="alert alert-secondary mb-0 py-2 border-0" style="font-size: 12px;">
                                    Belum ada data transaksi yang masuk untuk menghasilkan analisis rekomendasi taktis.
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- FINANCIAL KPI GRID --}}
    <div class="row g-3 mb-4">
        {{-- KPI 1: Omzet Potensial --}}
        <div class="col-md-3">
            <div class="card financial-kpi-card text-white h-100 shadow" style="background: linear-gradient(135deg, #1e3a8a, #3b82f6);">
                <div class="card-body p-3">
                    <div class="text-white-50 uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.8px;">OMZET POTENSIAL (TARGET)</div>
                    <h3 class="fw-extrabold mt-1 mb-2" style="font-weight: 900; font-size: 21px;">Rp {{ number_format($potensialOmzet, 0, ',', '.') }}</h3>
                    <div class="text-white-50" style="font-size: 11px;">
                        <i class="fa-solid fa-calculator me-1"></i> Total nilai tagihan seragam
                    </div>
                    <div class="kpi-circle-indicator">
                        <i class="fa-solid fa-wallet text-white-50" style="font-size: 38px;"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 2: Realisasi Penerimaan --}}
        <div class="col-md-3">
            <div class="card financial-kpi-card text-white h-100 shadow" style="background: linear-gradient(135deg, #0f766e, #14b8a6);">
                <div class="card-body p-3">
                    <div class="text-white-50 uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.8px;">REALISASI PENERIMAAN (DANA MASUK)</div>
                    <h3 class="fw-extrabold mt-1 mb-2" style="font-weight: 900; font-size: 21px;">Rp {{ number_format($realisasiPenerimaan, 0, ',', '.') }}</h3>
                    <div class="text-white-50" style="font-size: 11px;">
                        <i class="fa-solid fa-square-check me-1"></i> Bukti transfer terverifikasi
                    </div>
                    <div class="kpi-circle-indicator">
                        <i class="fa-solid fa-circle-dollar-to-slot text-white-50" style="font-size: 38px;"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 3: Sisa Piutang --}}
        <div class="col-md-3">
            <div class="card financial-kpi-card text-white h-100 shadow" style="background: linear-gradient(135deg, #be123c, #f43f5e);">
                <div class="card-body p-3">
                    <div class="text-white-50 uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.8px;">SISA PIUTANG (BELUM LUNAS)</div>
                    <h3 class="fw-extrabold mt-1 mb-2" style="font-weight: 900; font-size: 21px;">Rp {{ number_format($sisaPiutang, 0, ',', '.') }}</h3>
                    <div class="text-white-50" style="font-size: 11px;">
                        <i class="fa-solid fa-clock me-1"></i> Sisa tunggakan cicilan siswa
                    </div>
                    <div class="kpi-circle-indicator">
                        <i class="fa-solid fa-hand-holding-dollar text-white-50" style="font-size: 38px;"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 4: Tingkat Pelunasan --}}
        <div class="col-md-3">
            <div class="card financial-kpi-card text-white h-100 shadow" style="background: linear-gradient(135deg, #b45309, #f59e0b);">
                <div class="card-body p-3">
                    <div class="text-white-50 uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.8px;">RASIO PELUNASAN KOPERASI</div>
                    <h3 class="fw-extrabold mt-1 mb-2" style="font-weight: 900; font-size: 21px;">{{ number_format($pelunasanPersen, 1) }} %</h3>
                    <div class="text-white-50" style="font-size: 11px;">
                        <i class="fa-solid fa-percent me-1"></i> Efektivitas penagihan
                    </div>
                    <div class="kpi-circle-indicator">
                        <i class="fa-solid fa-chart-pie text-white-50" style="font-size: 38px;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CONVERSION & DEMOGRAPHIC ROW --}}
    <div class="row g-4 mb-4">
        {{-- Marketing Card --}}
        <div class="col-md-6">
            <div class="card premium-card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3" style="color: var(--smancir-blue); font-size: 15px;">
                        <i class="fa-brands fa-whatsapp text-success me-2"></i>Analisis Pemasaran & Otomasi WA
                    </h5>
                    
                    <div class="row g-3 text-center mb-4">
                        <div class="col-4">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted fw-bold" style="font-size: 9px; letter-spacing: 0.5px;">TARGET PROSPEK</div>
                                <div class="h5 fw-bold mb-0 text-dark mt-1">{{ $totalProspek }} <span style="font-size: 10px; font-weight: normal;">org</span></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted fw-bold" style="font-size: 9px; letter-spacing: 0.5px;">TERKONVERSI</div>
                                <div class="h5 fw-bold mb-0 text-success mt-1">{{ $terkonversiCount }} <span style="font-size: 10px; font-weight: normal;">org</span></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-light">
                                <div class="text-muted fw-bold" style="font-size: 9px; letter-spacing: 0.5px;">KONVERSI PROMOSI</div>
                                <div class="h5 fw-bold mb-0 text-primary mt-1">{{ number_format($konversiPersen, 1) }} %</div>
                            </div>
                        </div>
                    </div>

                    {{-- Visual Funnel Bar --}}
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-1" style="font-size: 11px;">
                            <span class="fw-bold text-secondary">Tingkat Konversi Prospek</span>
                            <span class="fw-bold text-dark">{{ number_format($konversiPersen, 1) }}%</span>
                        </div>
                        <div class="progress-bar-premium">
                            <div class="progress-fill bg-success" style="width: {{ $konversiPersen }}%;"></div>
                        </div>
                    </div>

                    {{-- Transaction Types --}}
                    <div>
                        <h6 class="fw-bold mb-2 text-dark" style="font-size: 12px;">Metode Pembelian Seragam</h6>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-3 border rounded shadow-sm bg-white border-primary border-opacity-25">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span style="font-size: 11px;" class="text-secondary fw-semibold">Beli Paket</span>
                                        <span class="badge bg-primary text-white" style="font-size: 10px;">{{ $beliPaketCount }} siswa</span>
                                    </div>
                                    <div class="mt-2" style="font-size: 18px; font-weight: 800; color: var(--smancir-blue);">
                                        {{ $totalSiswaPembeli > 0 ? number_format(($beliPaketCount / $totalSiswaPembeli) * 100, 1) : 0 }}%
                                    </div>
                                    <div class="progress-bar-premium mt-2" style="height: 5px;">
                                        <div class="progress-fill bg-primary" style="width: {{ $totalSiswaPembeli > 0 ? ($beliPaketCount / $totalSiswaPembeli) * 100 : 0 }}%;"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 border rounded shadow-sm bg-white border-warning border-opacity-25">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span style="font-size: 11px;" class="text-secondary fw-semibold">Beli Satuan</span>
                                        <span class="badge bg-warning text-dark" style="font-size: 10px;">{{ $beliSatuanCount }} siswa</span>
                                    </div>
                                    <div class="mt-2" style="font-size: 18px; font-weight: 800; color: var(--smancir-amber);">
                                        {{ $totalSiswaPembeli > 0 ? number_format(($beliSatuanCount / $totalSiswaPembeli) * 100, 1) : 0 }}%
                                    </div>
                                    <div class="progress-bar-premium mt-2" style="height: 5px;">
                                        <div class="progress-fill bg-warning" style="width: {{ $totalSiswaPembeli > 0 ? ($beliSatuanCount / $totalSiswaPembeli) * 100 : 0 }}%;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Demographics Card --}}
        <div class="col-md-6">
            <div class="card premium-card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3" style="color: var(--smancir-blue); font-size: 15px;">
                        <i class="fa-solid fa-users me-2 text-primary"></i>Demografis & Distribusi Jalur
                    </h5>

                    {{-- Gender Breakdown --}}
                    <div class="mb-4">
                        <h6 class="fw-bold mb-2 text-dark" style="font-size: 12px;">Distribusi Gender Pembeli</h6>
                        <div class="d-flex gap-3 align-items-center">
                            {{-- Male --}}
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between mb-1" style="font-size: 11px;">
                                    <span class="fw-bold text-secondary"><i class="fa-solid fa-mars text-primary me-1"></i>Laki-Laki</span>
                                    <span class="fw-bold text-dark">{{ $genderDistribution['L'] }} siswa ({{ $totalSiswaPembeli > 0 ? number_format(($genderDistribution['L'] / $totalSiswaPembeli) * 100, 1) : 0 }}%)</span>
                                </div>
                                <div class="progress-bar-premium" style="height: 6px;">
                                    <div class="progress-fill bg-primary" style="width: {{ $totalSiswaPembeli > 0 ? ($genderDistribution['L'] / $totalSiswaPembeli) * 100 : 0 }}%;"></div>
                                </div>
                            </div>
                            {{-- Female --}}
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between mb-1" style="font-size: 11px;">
                                    <span class="fw-bold text-secondary"><i class="fa-solid fa-venus text-rose me-1"></i>Perempuan</span>
                                    <span class="fw-bold text-dark">{{ $genderDistribution['P'] }} siswa ({{ $totalSiswaPembeli > 0 ? number_format(($genderDistribution['P'] / $totalSiswaPembeli) * 100, 1) : 0 }}%)</span>
                                </div>
                                <div class="progress-bar-premium" style="height: 6px;">
                                    <div class="progress-fill bg-rose" style="width: {{ $totalSiswaPembeli > 0 ? ($genderDistribution['P'] / $totalSiswaPembeli) * 100 : 0 }}%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Jalur Masuk --}}
                    <div>
                        <h6 class="fw-bold mb-2 text-dark" style="font-size: 12px;">Distribusi Berdasarkan Jalur Masuk</h6>
                        <div style="max-height: 180px; overflow-y: auto; padding-right: 5px;">
                            @forelse($jalurDistribution as $jalur => $count)
                                @php $pct = $totalSiswaPembeli > 0 ? ($count / $totalSiswaPembeli) * 100 : 0; @endphp
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between mb-1" style="font-size: 11px;">
                                        <span class="text-secondary fw-semibold">{{ $jalur }}</span>
                                        <span class="text-dark fw-bold">{{ $count }} siswa ({{ number_format($pct, 1) }}%)</span>
                                    </div>
                                    <div class="progress-bar-premium shadow-sm" style="height: 5px;">
                                        <div class="progress-fill bg-teal" style="width: {{ $pct }}%;"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4 text-muted fst-italic" style="font-size: 12px;">
                                    Tidak ada data jalur pendaftaran yang masuk.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SIZE INVENTORY STOCK DEMAND SECTION --}}
    <div class="card premium-card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h5 class="fw-bold mb-1" style="color: var(--smancir-blue); font-size: 15px;">
                        <i class="fa-solid fa-ruler-combined text-primary me-2"></i>Distribusi Ukuran Seragam & Kebutuhan Produksi
                    </h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Gunakan data ukuran di bawah ini untuk memesan/mengadakan stok seragam ke konveksi secara presisi.</p>
                </div>
            </div>

            <div class="accordion border-0 shadow-none" id="sizeAccordion">
                @forelse($uniformTypes as $index => $type)
                    @php 
                        $allSizes = $sizeDistribution[$type]['all'] ?? [];
                        // Find the top-demanded size for badge
                        $topSize = '';
                        $topCount = 0;
                        foreach($allSizes as $sz => $cnt) {
                            if ($cnt > $topCount) {
                                $topCount = $cnt;
                                $topSize = $sz;
                            }
                        }
                    @endphp
                    <div class="accordion-item border rounded-3 mb-3 overflow-hidden shadow-sm">
                        <h2 class="accordion-header" id="heading-{{ $index }}">
                            <button class="accordion-button fw-bold py-3 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $index }}" style="font-size: 13.5px; background-color: #f8fafc; color: var(--smancir-blue);">
                                <div class="d-flex align-items-center justify-content-between w-100 pe-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fa-solid fa-shirt me-2 text-secondary"></i>
                                        <span>Seragam {{ $type }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary rounded-pill px-2 py-1" style="font-size: 10px;">Total: {{ $totalPerUniform[$type] }} pesanan</span>
                                        @if($topSize !== '')
                                            <span class="top-demand-badge"><i class="fa-solid fa-fire me-1"></i>Terpopuler: {{ $topSize }} ({{ $topCount }} pcs)</span>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        </h2>
                        
                        <div id="collapse-{{ $index }}" class="accordion-collapse collapse" data-bs-parent="#sizeAccordion">
                            <div class="accordion-body p-4 bg-white">
                                {{-- Gender-based Tabs for Point 2 --}}
                                <ul class="nav nav-pills nav-pills-sizes mb-3" id="pills-{{ $index }}-tab" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="pills-{{ $index }}-all-tab" data-bs-toggle="pill" data-bs-target="#pills-{{ $index }}-all" type="button" role="tab"><i class="fa-solid fa-users me-1"></i> Gabungan</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-{{ $index }}-male-tab" data-bs-toggle="pill" data-bs-target="#pills-{{ $index }}-male" type="button" role="tab"><i class="fa-solid fa-mars me-1"></i> Laki-Laki (L)</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-{{ $index }}-female-tab" data-bs-toggle="pill" data-bs-target="#pills-{{ $index }}-female" type="button" role="tab"><i class="fa-solid fa-venus me-1"></i> Perempuan (P)</button>
                                    </li>
                                </ul>

                                <div class="tab-content" id="pills-{{ $index }}-tabContent">
                                    {{-- TAB 1: ALL SIZES --}}
                                    <div class="tab-pane fade show active" id="pills-{{ $index }}-all" role="tabpanel">
                                        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-5 g-3">
                                            @forelse($sizeDistribution[$type]['all'] as $sz => $count)
                                                @php $percentage = $totalPerUniform[$type] > 0 ? ($count / $totalPerUniform[$type]) * 100 : 0; @endphp
                                                <div class="col">
                                                    <div class="p-3 border rounded-3 bg-light shadow-sm text-center position-relative h-100">
                                                        <div class="size-badge-pill bg-primary bg-opacity-10 text-primary mx-auto mb-2">{{ $sz }}</div>
                                                        <div class="h5 mb-0 fw-bold text-dark">{{ $count }} <span style="font-size: 11px; font-weight: normal;" class="text-secondary">pcs</span></div>
                                                        <div class="text-muted mt-1" style="font-size: 11px;">Rasio: {{ number_format($percentage, 1) }}%</div>
                                                        @if($sz === $topSize)
                                                            <span class="position-absolute top-0 start-50 translate-middle badge rounded-pill bg-danger" style="font-size: 8px;"><i class="fa-solid fa-star me-1"></i>Paling Banyak</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="col-12 py-3 text-center text-muted fst-italic" style="font-size: 12px;">Belum ada data ukuran seragam terdaftar.</div>
                                            @endforelse
                                        </div>
                                    </div>

                                    {{-- TAB 2: MALE SIZES --}}
                                    <div class="tab-pane fade" id="pills-{{ $index }}-male" role="tabpanel">
                                        @php $maleTotal = array_sum($sizeDistribution[$type]['L']); @endphp
                                        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-5 g-3">
                                            @forelse($sizeDistribution[$type]['L'] as $sz => $count)
                                                @php $percentage = $maleTotal > 0 ? ($count / $maleTotal) * 100 : 0; @endphp
                                                <div class="col">
                                                    <div class="p-3 border rounded-3 bg-light shadow-sm text-center h-100 border-primary border-opacity-25">
                                                        <div class="size-badge-pill bg-primary bg-opacity-10 text-primary mx-auto mb-2"><i class="fa-solid fa-mars text-primary me-1" style="font-size: 10px;"></i>{{ $sz }}</div>
                                                        <div class="h5 mb-0 fw-bold text-dark">{{ $count }} <span style="font-size: 11px; font-weight: normal;" class="text-secondary">pcs</span></div>
                                                        <div class="text-muted mt-1" style="font-size: 11px;">Rasio (L): {{ number_format($percentage, 1) }}%</div>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="col-12 py-3 text-center text-muted fst-italic" style="font-size: 12px;">Tidak ada pemesanan ukuran seragam untuk siswa Laki-Laki.</div>
                                            @endforelse
                                        </div>
                                    </div>

                                    {{-- TAB 3: FEMALE SIZES --}}
                                    <div class="tab-pane fade" id="pills-{{ $index }}-female" role="tabpanel">
                                        @php $femaleTotal = array_sum($sizeDistribution[$type]['P']); @endphp
                                        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-5 g-3">
                                            @forelse($sizeDistribution[$type]['P'] as $sz => $count)
                                                @php $percentage = $femaleTotal > 0 ? ($count / $femaleTotal) * 100 : 0; @endphp
                                                <div class="col">
                                                    <div class="p-3 border rounded-3 bg-light shadow-sm text-center h-100 border-rose border-opacity-25">
                                                        <div class="size-badge-pill bg-rose bg-opacity-10 text-rose mx-auto mb-2"><i class="fa-solid fa-venus text-rose me-1" style="font-size: 10px;"></i>{{ $sz }}</div>
                                                        <div class="h5 mb-0 fw-bold text-dark">{{ $count }} <span style="font-size: 11px; font-weight: normal;" class="text-secondary">pcs</span></div>
                                                        <div class="text-muted mt-1" style="font-size: 11px;">Rasio (P): {{ number_format($percentage, 1) }}%</div>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="col-12 py-3 text-center text-muted fst-italic" style="font-size: 12px;">Tidak ada pemesanan ukuran seragam untuk siswa Perempuan.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 text-muted border rounded-3">
                        <i class="fa-solid fa-tags" style="font-size: 40px; color: #cbd5e1; margin-bottom: 12px;"></i>
                        <h6 class="fw-bold mb-0">Belum Ada Tipe Seragam Dikonfigurasi</h6>
                        <p class="text-muted mb-0 mt-1" style="font-size: 12px;">Tipe seragam akan muncul setelah Anda mengonfigurasi pengaturan tahun pelajaran di menu Utama.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- LOGISTIC PICKUP STATUS PROGRESS SECTION --}}
    <div class="card premium-card border-0 shadow-sm rounded-4 mb-5">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-1" style="color: var(--smancir-blue); font-size: 15px;">
                <i class="fa-solid fa-truck-ramp-box text-primary me-2"></i>Status Logistik & Realisasi Pengambilan Seragam
            </h5>
            <p class="text-muted mb-4" style="font-size: 12px;">Melacak kemajuan pembagian fisik seragam yang dipesan siswa (Sudah Diserahkan vs Masih di Gudang).</p>

            <div class="row g-3">
                @forelse($uniformTypes as $type)
                    @php 
                        $status = $distributionStatus[$type] ?? ['dibagikan' => 0, 'belum' => 0];
                        $total = $status['dibagikan'] + $status['belum'];
                        $pctDibagikan = $total > 0 ? ($status['dibagikan'] / $total) * 100 : 0;
                    @endphp
                    <div class="col-md-6">
                        <div class="p-3 border rounded-3 bg-light shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-dark" style="font-size: 13px;"><i class="fa-solid fa-shirt text-secondary me-2"></i>{{ $type }}</span>
                                <span class="badge bg-secondary" style="font-size: 10px;">Total Pesanan: {{ $total }} pcs</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1" style="font-size: 11px;">
                                <span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Sudah Diambil: <strong>{{ $status['dibagikan'] }}</strong> pcs ({{ number_format($pctDibagikan, 1) }}%)</span>
                                <span class="text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Belum Diambil: <strong>{{ $status['belum'] }}</strong> pcs</span>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 5px; background: #cbd5e1;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pctDibagikan }}%;" aria-valuenow="{{ $pctDibagikan }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-4 text-muted fst-italic" style="font-size: 12px;">
                        Belum ada data distribusi logistik pakaian.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
