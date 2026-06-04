@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);"><i class="fa-solid fa-scale-balanced me-2"></i> Kalkulator Pajak Koperasi</h4>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('accounting.tax_calculator') }}" method="GET" class="d-inline-flex align-items-center m-0 gap-2" id="periodForm">
            <span class="fw-bold text-secondary">Tahun Buku:</span>
            <select name="year" id="selectYear" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
        <div style="height: 24px; width: 1px; background-color: #dee2e6;" class="mx-1"></div>
        <a id="btnExportPdf" href="#" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> Cetak PDF Simulasi</a>
    </div>
</div>

<div class="row g-4">
    <!-- COLUMN 1: INPUTS -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-calculator text-primary me-2"></i> Parameter Keuangan</h6>
            </div>
            <div class="card-body">
                <!-- Data dari Pembukuan -->
                <div class="alert alert-info border-0 rounded-3 mb-4" style="background-color: rgba(13, 110, 253, 0.05); color: #0f3d80;">
                    <small class="d-block fw-bold mb-1"><i class="fa-solid fa-circle-info"></i> Data Riil Sistem ({{ $selectedYear }}):</small>
                    <div class="d-flex justify-content-between mb-1" style="font-size: 13px;">
                        <span>Peredaran Bruto (Omzet):</span>
                        <strong class="text-primary">Rp {{ number_format($actualRevenue, 0, ',', '.') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between" style="font-size: 13px;">
                        <span>Sisa Hasil Usaha (SHU):</span>
                        <strong class="text-primary">Rp {{ number_format($actualShu, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <form id="taxCalculatorForm">
                    <!-- Omzet Bruto -->
                    <div class="mb-3">
                        <label for="inputRevenue" class="form-label fw-bold text-secondary mb-1">Peredaran Bruto / Omzet (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">Rp</span>
                            <input type="number" class="form-control" id="inputRevenue" value="{{ $actualRevenue }}" min="0" required>
                        </div>
                    </div>

                    <!-- SHU Sebelum Pajak -->
                    <div class="mb-3">
                        <label for="inputShu" class="form-label fw-bold text-secondary mb-1">SHU Komersial Sebelum Pajak (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">Rp</span>
                            <input type="number" class="form-control" id="inputShu" value="{{ $actualShu }}" required>
                        </div>
                    </div>

                    <hr class="my-3">

                    <!-- Koreksi Fiskal Positif -->
                    <div class="mb-3">
                        <label for="inputKoreksiPositif" class="form-label fw-bold text-secondary mb-1">Koreksi Fiskal Positif (+) (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">Rp</span>
                            <input type="number" class="form-control" id="inputKoreksiPositif" value="0" min="0">
                        </div>
                        <div class="form-text text-muted" style="font-size: 10.5px;">Biaya non-deductible (misal: konsumsi RAT non-anggota, sanksi pajak).</div>
                    </div>

                    <!-- Koreksi Fiskal Negatif -->
                    <div class="mb-3">
                        <label for="inputKoreksiNegatif" class="form-label fw-bold text-secondary mb-1">Koreksi Fiskal Negatif (-) (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">Rp</span>
                            <input type="number" class="form-control" id="inputKoreksiNegatif" value="0" min="0">
                        </div>
                        <div class="form-text text-muted" style="font-size: 10.5px;">Penghasilan non-objek / PPh Final yang tercantum di SHU.</div>
                    </div>

                    <!-- Penghasilan Kena Pajak (PKP) -->
                    <div class="mb-0 bg-light p-3 rounded-3 border">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark fs-6">Penghasilan Kena Pajak (PKP):</span>
                            <span class="fw-bold fs-5 text-primary" id="lblPkp">Rp 0</span>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- NEW CARD: SANCTIONS -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i> Simulasi Sanksi & Keterlambatan</h6>
            </div>
            <div class="card-body">
                <!-- Late reporting PPh Badan -->
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="chkDendaBadan" value="1000000">
                    <label class="form-check-label text-secondary fw-bold" for="chkDendaBadan" style="font-size: 13px;">
                        Terlambat Lapor SPT Tahunan PPh Badan (+ Rp 1.000.000)
                    </label>
                    <div class="form-text text-muted" style="font-size: 11px; margin-top: 1px;">Sanksi administratif Pasal 7 UU KUP untuk WP Badan.</div>
                </div>

                <!-- Late PPN report -->
                <div class="mb-3">
                    <label for="inputDendaPpn" class="form-label fw-bold text-secondary mb-1" style="font-size: 13px;">Terlambat Lapor SPT Masa PPN (Jumlah Bulan/Masa)</label>
                    <div class="input-group input-group-sm">
                        <input type="number" class="form-control" id="inputDendaPpn" value="0" min="0">
                        <span class="input-group-text bg-light">Masa &times; Rp 500.000</span>
                    </div>
                </div>

                <!-- Late other Masa report -->
                <div class="mb-3">
                    <label for="inputDendaLain" class="form-label fw-bold text-secondary mb-1" style="font-size: 13px;">Terlambat Lapor SPT Masa Lainnya (PPh 21/23)</label>
                    <div class="input-group input-group-sm">
                        <input type="number" class="form-control" id="inputDendaLain" value="0" min="0">
                        <span class="input-group-text bg-light">Masa &times; Rp 100.000</span>
                    </div>
                </div>

                <hr class="my-3">

                <!-- Late payment interest -->
                <div class="mb-3">
                    <label for="inputBulanTerlambat" class="form-label fw-bold text-secondary mb-1" style="font-size: 13px;">Keterlambatan Pembayaran Pajak (Jumlah Bulan)</label>
                    <div class="input-group input-group-sm">
                        <input type="number" class="form-control" id="inputBulanTerlambat" value="0" min="0" max="24">
                        <span class="input-group-text bg-light">Bulan (Maks. 24)</span>
                    </div>
                    <div class="form-text text-muted" style="font-size: 11px; margin-top: 1px;">Dikenakan bunga acuan dinamis berdasarkan regulasi UU HPP.</div>
                </div>

                <!-- Interest rate per month -->
                <div class="mb-0">
                    <label for="inputBungaRate" class="form-label fw-bold text-secondary mb-1" style="font-size: 13px;">Suku Bunga Acuan Sanksi Bunga per Bulan (%)</label>
                    <div class="input-group input-group-sm">
                        <input type="number" class="form-control" id="inputBungaRate" value="0.9" step="0.01" min="0">
                        <span class="input-group-text bg-light">% / Bulan</span>
                    </div>
                    <div class="form-text text-muted" style="font-size: 11px; margin-top: 1px;">Mengikuti Keputusan Menteri Keuangan (KMK) yang berlaku setiap bulannya (rata-rata ~0.9%).</div>
                </div>
            </div>
        </div>
    </div>

    <!-- COLUMN 2: RESULTS & COMPARISON -->
    <div class="col-lg-7">
        <!-- Live Recommendation Card -->
        <div class="card shadow-sm border-0 rounded-3 mb-4 text-white overflow-hidden" id="cardRecommendation" style="background: linear-gradient(135deg, #0d6efd 0%, #023e8a 100%);">
            <div class="card-body p-4 position-relative">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px; font-size: 20px;">
                        <i class="fa-solid fa-lightbulb"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 text-white-50 uppercase fw-bold" style="font-size: 11px; letter-spacing: 1px;">Rekomendasi Pajak Ter-Efisien</h6>
                        <h4 class="mb-0 fw-bold text-white" id="lblRecSchemeName">Skema PPh Final 0.5%</h4>
                    </div>
                </div>
                <h5 class="fw-normal mb-2" id="lblRecDescription">Koperasi Anda dapat menghemat hingga Rp 0 dengan memilih skema ini.</h5>
                <small class="text-white-50"><i class="fa-solid fa-circle-check"></i> Total pembayaran sudah termasuk kalkulasi sanksi keterlambatan lapor & bayar.</small>
            </div>
        </div>

        <!-- Tax Schemes Details -->
        <div class="row g-4">
            <!-- SCHEME 1: PPH FINAL -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">Skema PPh Final (PP 55/2022)</h6>
                        <span class="badge bg-success" id="badgeFinalEligible">Memenuhi Syarat</span>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="text-center py-3">
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px;">TOTAL PEMBAYARAN (+ SANKSI)</h6>
                                <h3 class="fw-bold text-success" id="lblTotalFinal">Rp 0</h3>
                            </div>
                            <hr class="my-3">
                            <ul class="list-unstyled mb-0" style="font-size: 12px; line-height: 1.8;">
                                <li class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">PPh Final Terutang:</span>
                                    <strong id="lblTaxFinal">Rp 0</strong>
                                </li>
                                <li class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Denda Lapor SPT:</span>
                                    <strong id="lblDendaLaporFinal">Rp 0</strong>
                                </li>
                                <li class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Sanksi Bunga Bayar:</span>
                                    <strong id="lblSanksiBungaFinal">Rp 0</strong>
                                </li>
                                <li class="d-flex justify-content-between border-top pt-2">
                                    <span class="text-muted fw-bold">Grand Total:</span>
                                    <strong class="text-success" id="lblGrandTotalFinal">Rp 0</strong>
                                </li>
                            </ul>
                        </div>
                        <div class="alert alert-secondary border-0 mt-3 p-2 mb-0" style="font-size: 11px;">
                            <i class="fa-solid fa-circle-info"></i> PPh Final: 0.5% dari Omzet Bruto (Rp <span id="lblDppFinalInline">0</span>).
                        </div>
                    </div>
                </div>
            </div>

            <!-- SCHEME 2: PPH PASAL 31E -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">Skema Tarif Umum (Ps 31E)</h6>
                        <span class="badge bg-secondary">Tarif Badan Normal</span>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="text-center py-3">
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px;">TOTAL PEMBAYARAN (+ SANKSI)</h6>
                                <h3 class="fw-bold text-primary" id="lblTotal31e">Rp 0</h3>
                            </div>
                            <hr class="my-3">
                            <ul class="list-unstyled mb-0" style="font-size: 12px; line-height: 1.8;">
                                <li class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">PPh 31E Terutang:</span>
                                    <strong id="lblTax31e">Rp 0</strong>
                                </li>
                                <li class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Denda Lapor SPT:</span>
                                    <strong id="lblDendaLapor31e">Rp 0</strong>
                                </li>
                                <li class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Sanksi Bunga Bayar:</span>
                                    <strong id="lblSanksiBunga31e">Rp 0</strong>
                                </li>
                                <li class="d-flex justify-content-between border-top pt-2">
                                    <span class="text-muted fw-bold">Grand Total:</span>
                                    <strong class="text-primary" id="lblGrandTotal31e">Rp 0</strong>
                                </li>
                            </ul>
                        </div>
                        <div class="alert alert-secondary border-0 mt-3 p-2 mb-0" style="font-size: 11px;">
                            <i class="fa-solid fa-circle-info"></i> PPh 31E dihitung dari PKP (Rp <span id="lblDpp31eInline">0</span>).
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- INFO SECTION: PANDUAN PERPAJAKAN KOPERASI -->
<div class="card shadow-sm border-0 rounded-3 mt-4">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-circle-info text-info me-2"></i> Panduan Singkat Pajak Koperasi di Indonesia</h6>
    </div>
    <div class="card-body p-4">
        <div class="row g-4" style="font-size: 13.5px; line-height: 1.6;">
            <div class="col-md-6">
                <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-landmark"></i> Skema PPh Badan Koperasi</h6>
                <p class="text-secondary mb-3">
                    Koperasi sebagai Wajib Pajak Badan dapat memilih skema PPh Final 0,5% (jika omzet &lt; Rp4,8 Miliar per tahun) berdasarkan <strong>PP 55/2022 / PP 20/2026</strong>. 
                    Skema ini berlaku maksimal <strong>4 tahun pajak</strong>. Setelah masa berlaku habis, koperasi wajib beralih ke Tarif Umum dengan fasilitas pasal 31E.
                </p>
                <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-percent"></i> Fasilitas Pasal 31E UU PPh</h6>
                <p class="text-secondary mb-0">
                    Koperasi dengan omzet hingga Rp50 Miliar setahun mendapat potongan tarif 50% dari tarif normal (22% menjadi <strong>11%</strong>) atas porsi laba bersih (PKP) yang dihasilkan dari omzet hingga Rp4,8 Miliar.
                </p>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold text-warning mb-2"><i class="fa-solid fa-gift"></i> Bebas Pajak atas Distribusi SHU</h6>
                <p class="text-secondary mb-3">
                    Berdasarkan <strong>Undang-Undang Cipta Kerja</strong> (Pasal 4 ayat 3 huruf i UU PPh), pembagian Sisa Hasil Usaha (SHU) dari koperasi kepada anggotanya (orang pribadi dalam negeri) <strong>dikecualikan dari objek pajak</strong> (Bebas PPh). Anggota menerima SHU utuh tanpa potongan pajak.
                </p>
                <h6 class="fw-bold text-danger mb-2"><i class="fa-solid fa-list-check"></i> Regulasi Denda & Sanksi (UU KUP & HPP)</h6>
                <ul class="text-secondary ps-3 mb-0">
                    <li><strong>Terlambat Lapor SPT Tahunan</strong>: Dikenakan denda sebesar Rp 1.000.000 (WP Badan).</li>
                    <li><strong>Terlambat Lapor SPT Masa PPN</strong>: Dikenakan denda sebesar Rp 500.000 per Masa Pajak.</li>
                    <li><strong>Terlambat Lapor SPT Masa Lainnya (PPh 21/23)</strong>: Dikenakan denda sebesar Rp 100.000 per Masa Pajak.</li>
                    <li><strong>Terlambat Bayar Pajak</strong>: Dikenakan sanksi bunga dinamis per bulan sesuai formula: <code>(Bunga Acuan Kemenkeu + Uplift Factor 5%) / 12</code> dengan waktu pengenaan maksimal 24 bulan.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputRevenue = document.getElementById('inputRevenue');
    const inputShu = document.getElementById('inputShu');
    const inputKoreksiPositif = document.getElementById('inputKoreksiPositif');
    const inputKoreksiNegatif = document.getElementById('inputKoreksiNegatif');
    
    // Sanctions fields
    const chkDendaBadan = document.getElementById('chkDendaBadan');
    const inputDendaPpn = document.getElementById('inputDendaPpn');
    const inputDendaLain = document.getElementById('inputDendaLain');
    const inputBulanTerlambat = document.getElementById('inputBulanTerlambat');
    const inputBungaRate = document.getElementById('inputBungaRate');
    
    const lblPkp = document.getElementById('lblPkp');
    const lblTaxFinal = document.getElementById('lblTaxFinal');
    const lblDendaLaporFinal = document.getElementById('lblDendaLaporFinal');
    const lblSanksiBungaFinal = document.getElementById('lblSanksiBungaFinal');
    const lblGrandTotalFinal = document.getElementById('lblGrandTotalFinal');
    const lblTotalFinal = document.getElementById('lblTotalFinal');
    
    const lblTax31e = document.getElementById('lblTax31e');
    const lblDendaLapor31e = document.getElementById('lblDendaLapor31e');
    const lblSanksiBunga31e = document.getElementById('lblSanksiBunga31e');
    const lblGrandTotal31e = document.getElementById('lblGrandTotal31e');
    const lblTotal31e = document.getElementById('lblTotal31e');
    
    const lblPortionFasilitas = document.getElementById('lblPortionFasilitas');
    const lblPortionNonFasilitas = document.getElementById('lblPortionNonFasilitas');
    const lblDppFinalInline = document.getElementById('lblDppFinalInline');
    const lblDpp31eInline = document.getElementById('lblDpp31eInline');
    
    const badgeFinalEligible = document.getElementById('badgeFinalEligible');
    const cardRecommendation = document.getElementById('cardRecommendation');
    const lblRecSchemeName = document.getElementById('lblRecSchemeName');
    const lblRecDescription = document.getElementById('lblRecDescription');
    const btnExportPdf = document.getElementById('btnExportPdf');
    
    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function calculate() {
        try {
            // Safe variable querying
            const revenue = inputRevenue ? (parseFloat(inputRevenue.value) || 0) : 0;
            const shu = inputShu ? (parseFloat(inputShu.value) || 0) : 0;
            const koreksiPositif = inputKoreksiPositif ? (parseFloat(inputKoreksiPositif.value) || 0) : 0;
            const koreksiNegatif = inputKoreksiNegatif ? (parseFloat(inputKoreksiNegatif.value) || 0) : 0;

            // Fines & Sanctions values (safely handled)
            const dendaBadan = (chkDendaBadan && chkDendaBadan.checked) ? 1000000 : 0;
            const dendaPpn = (inputDendaPpn ? (parseInt(inputDendaPpn.value) || 0) : 0) * 500000;
            const dendaLain = (inputDendaLain ? (parseInt(inputDendaLain.value) || 0) : 0) * 100000;
            const totalDendaLapor = dendaBadan + dendaPpn + dendaLain;
            
            const monthDelay = (inputBulanTerlambat ? (parseInt(inputBulanTerlambat.value) || 0) : 0);
            const bungaRate = (inputBungaRate ? (parseFloat(inputBungaRate.value) || 0) : 0) / 100; // e.g. 0.9%

            // 1. Calculate PKP
            let pkp = shu + koreksiPositif - koreksiNegatif;
            if (pkp < 0) pkp = 0;
            
            if (lblPkp) lblPkp.textContent = formatRupiah(pkp);
            if (lblDpp31eInline) lblDpp31eInline.textContent = Math.round(pkp).toLocaleString('id-ID');

            // 2. Calculate PPh Final (0.5% of Gross Revenue)
            const taxFinal = revenue * 0.005;
            if (lblDppFinalInline) lblDppFinalInline.textContent = Math.round(revenue).toLocaleString('id-ID');
            
            // Final scheme sanksi & totals
            const sanksiBungaFinal = taxFinal * bungaRate * monthDelay;
            const grandTotalFinal = taxFinal + totalDendaLapor + sanksiBungaFinal;

            if (lblTaxFinal) lblTaxFinal.textContent = formatRupiah(taxFinal);
            if (lblDendaLaporFinal) lblDendaLaporFinal.textContent = formatRupiah(totalDendaLapor);
            if (lblSanksiBungaFinal) lblSanksiBungaFinal.textContent = formatRupiah(sanksiBungaFinal);
            if (lblGrandTotalFinal) lblGrandTotalFinal.textContent = formatRupiah(grandTotalFinal);
            if (lblTotalFinal) lblTotalFinal.textContent = formatRupiah(grandTotalFinal);

            // Check eligibility for PPh Final (Omzet <= 4.8 Billion)
            const isFinalEligible = revenue <= 4800000000;
            if (badgeFinalEligible) {
                if (isFinalEligible) {
                    badgeFinalEligible.textContent = "Memenuhi Syarat";
                    badgeFinalEligible.className = "badge bg-success";
                } else {
                    badgeFinalEligible.textContent = "Tidak Memenuhi Syarat";
                    badgeFinalEligible.className = "badge bg-danger";
                }
            }

            // 3. Calculate PPh Pasal 31E
            let tax31e = 0;
            let portionFasilitas = 0;
            let portionNonFasilitas = 0;

            if (revenue > 0) {
                if (revenue <= 4800000000) {
                    tax31e = pkp * 0.11;
                    portionFasilitas = pkp;
                    portionNonFasilitas = 0;
                } else if (revenue <= 50000000000) {
                    portionFasilitas = (4800000000 / revenue) * pkp;
                    portionNonFasilitas = pkp - portionFasilitas;
                    tax31e = (portionFasilitas * 0.11) + (portionNonFasilitas * 0.22);
                } else {
                    tax31e = pkp * 0.22;
                    portionFasilitas = 0;
                    portionNonFasilitas = pkp;
                }
            }

            // 31E scheme sanksi & totals
            const sanksiBunga31e = tax31e * bungaRate * monthDelay;
            const grandTotal31e = tax31e + totalDendaLapor + sanksiBunga31e;

            if (lblTax31e) lblTax31e.textContent = formatRupiah(tax31e);
            if (lblDendaLapor31e) lblDendaLapor31e.textContent = formatRupiah(totalDendaLapor);
            if (lblSanksiBunga31e) lblSanksiBunga31e.textContent = formatRupiah(sanksiBunga31e);
            if (lblGrandTotal31e) lblGrandTotal31e.textContent = formatRupiah(grandTotal31e);
            if (lblTotal31e) lblTotal31e.textContent = formatRupiah(grandTotal31e);
            
            if (lblPortionFasilitas) lblPortionFasilitas.textContent = formatRupiah(portionFasilitas) + " (Tarif 11%)";
            if (lblPortionNonFasilitas) lblPortionNonFasilitas.textContent = formatRupiah(portionNonFasilitas) + " (Tarif 22%)";

            // 4. Recommendation Logic (Comparison based on total amount including sanctions)
            if (cardRecommendation && lblRecSchemeName && lblRecDescription) {
                if (isFinalEligible) {
                    if (grandTotalFinal < grandTotal31e) {
                        cardRecommendation.style.background = "linear-gradient(135deg, #198754 0%, #157347 100%)";
                        lblRecSchemeName.textContent = "Skema PPh Final 0.5% (Direkomendasikan)";
                        const savings = grandTotal31e - grandTotalFinal;
                        lblRecDescription.textContent = "Koperasi Anda dapat menghemat hingga " + formatRupiah(savings) + " dengan memilih skema ini dibanding Tarif Umum.";
                    } else if (grandTotal31e < grandTotalFinal) {
                        cardRecommendation.style.background = "linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%)";
                        lblRecSchemeName.textContent = "Skema Tarif Umum Ps 31E (Direkomendasikan)";
                        const savings = grandTotalFinal - grandTotal31e;
                        lblRecDescription.textContent = "Koperasi Anda dapat menghemat hingga " + formatRupiah(savings) + " dengan memilih skema Tarif Umum dibanding PPh Final.";
                    } else {
                        cardRecommendation.style.background = "linear-gradient(135deg, #6c757d 0%, #5c636a 100%)";
                        lblRecSchemeName.textContent = "Skema Berimbang";
                        lblRecDescription.textContent = "Kedua skema perpajakan menghasilkan jumlah beban pajak yang sama.";
                    }
                } else {
                    cardRecommendation.style.background = "linear-gradient(135deg, #dc3545 0%, #bb2d3b 100%)";
                    lblRecSchemeName.textContent = "Wajib Skema Tarif Umum Pasal 31E";
                    lblRecDescription.textContent = "Karena peredaran bruto melebihi Rp4,8 Miliar, koperasi Anda tidak memenuhi syarat menggunakan PPh Final 0,5%.";
                }
            }

            // Dynamically update link URL
            updateExportUrl(revenue, shu, koreksiPositif, koreksiNegatif, dendaBadan, dendaPpn, dendaLain, monthDelay, bungaRate * 100);
        } catch (e) {
            console.error("Error in calculate():", e);
        }
    }

    function updateExportUrl(revenue, shu, koreksiPositif, koreksiNegatif, dendaBadan, dendaPpn, dendaLain, monthDelay, bungaRatePercent) {
        const yearSelect = document.getElementById('selectYear');
        const year = yearSelect ? yearSelect.value : "{{ $selectedYear }}";

        const baseUrl = "{{ route('accounting.tax_calculator.export') }}";
        const queryParams = `?year=${year}&revenue=${revenue}&shu=${shu}&koreksi_positif=${koreksiPositif}&koreksi_negatif=${koreksiNegatif}&denda_lapor_badan=${dendaBadan}&denda_lapor_ppn=${dendaPpn}&denda_lapor_lain=${dendaLain}&bulan_terlambat_bayar=${monthDelay}&bunga_rate=${bungaRatePercent}`;
        
        const btn = document.getElementById('btnExportPdf');
        if (btn) {
            btn.setAttribute('href', baseUrl + queryParams);
        }
    }

    // Attach listeners safely
    if (inputRevenue) inputRevenue.addEventListener('input', calculate);
    if (inputShu) inputShu.addEventListener('input', calculate);
    if (inputKoreksiPositif) inputKoreksiPositif.addEventListener('input', calculate);
    if (inputKoreksiNegatif) inputKoreksiNegatif.addEventListener('input', calculate);
    
    if (chkDendaBadan) chkDendaBadan.addEventListener('change', calculate);
    if (inputDendaPpn) inputDendaPpn.addEventListener('input', calculate);
    if (inputDendaLain) inputDendaLain.addEventListener('input', calculate);
    if (inputBulanTerlambat) inputBulanTerlambat.addEventListener('input', calculate);
    if (inputBungaRate) inputBungaRate.addEventListener('input', calculate);

    // Bind click event directly for absolute reliability (bypass potential cached/static href)
    if (btnExportPdf) {
        btnExportPdf.addEventListener('click', function(e) {
            e.preventDefault();
            
            const revenue = inputRevenue ? (parseFloat(inputRevenue.value) || 0) : 0;
            const shu = inputShu ? (parseFloat(inputShu.value) || 0) : 0;
            const koreksiPositif = inputKoreksiPositif ? (parseFloat(inputKoreksiPositif.value) || 0) : 0;
            const koreksiNegatif = inputKoreksiNegatif ? (parseFloat(inputKoreksiNegatif.value) || 0) : 0;

            const dendaBadan = (chkDendaBadan && chkDendaBadan.checked) ? 1000000 : 0;
            const dendaPpn = (inputDendaPpn ? (parseInt(inputDendaPpn.value) || 0) : 0) * 500000;
            const dendaLain = (inputDendaLain ? (parseInt(inputDendaLain.value) || 0) : 0) * 100000;
            
            const monthDelay = (inputBulanTerlambat ? (parseInt(inputBulanTerlambat.value) || 0) : 0);
            const bungaRate = (inputBungaRate ? (parseFloat(inputBungaRate.value) || 0) : 0) / 100; // e.g. 0.9%
            const bungaRatePercent = bungaRate * 100;
            
            const yearSelect = document.getElementById('selectYear');
            const year = yearSelect ? yearSelect.value : "{{ $selectedYear }}";

            const baseUrl = "{{ route('accounting.tax_calculator.export') }}";
            const queryParams = `?year=${year}&revenue=${revenue}&shu=${shu}&koreksi_positif=${koreksiPositif}&koreksi_negatif=${koreksiNegatif}&denda_lapor_badan=${dendaBadan}&denda_lapor_ppn=${dendaPpn}&denda_lapor_lain=${dendaLain}&bulan_terlambat_bayar=${monthDelay}&bunga_rate=${bungaRatePercent}`;
            
            window.location.href = baseUrl + queryParams;
        });
    }

    // Initial calculation
    calculate();
});
</script>
@endsection
