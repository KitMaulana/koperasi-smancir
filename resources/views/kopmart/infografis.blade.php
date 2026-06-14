@extends('layouts.app')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800;900&display=swap');
    
    .infografis-font {
        font-family: 'Nunito', sans-serif;
    }

    .premium-card {
        background: rgba(255, 255, 255, 0.95);
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 8px -1px rgba(15, 23, 42, 0.02);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .premium-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -3px rgba(15, 23, 42, 0.06), 0 4px 12px -2px rgba(15, 23, 42, 0.03);
    }

    .kpi-card {
        border-radius: 16px;
        border: none;
        overflow: hidden;
        position: relative;
        color: white;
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
</style>

<div class="container-fluid py-2 infografis-font">
    {{-- Page Header --}}
    <div class="row mb-4 align-items-center">
        <div class="col-md-7">
            <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue, #0f172a); font-size: 24px;">
                <i class="fa-solid fa-chart-pie text-primary me-2"></i>Infografis Kopmart
            </h4>
            <div class="text-muted" style="font-size: 13px;">Visualisasi data sirkulasi keuangan harian & bulanan Kopmart</div>
        </div>
        <div class="col-md-5 text-md-end mt-2 mt-md-0">
            <form action="{{ route('kopmart.infografis') }}" method="GET" class="d-flex align-items-center gap-2 justify-content-md-end">
                <select name="month" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600; border-color: #cbd5e1;">
                    <option value="0" {{ $month == 0 ? 'selected' : '' }}>Semua Bulan</option>
                    @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $idx => $m)
                        <option value="{{ $idx + 1 }}" {{ $month == $idx + 1 ? 'selected' : '' }}>{{ $m }}</option>
                    @endforeach
                </select>
                <select name="year" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600; border-color: #cbd5e1;">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- KPI SUMMARY GRID --}}
    <div class="row g-3 mb-4">
        {{-- KPI 1: Pemasukan --}}
        <div class="col-md-4">
            <div class="card kpi-card text-white h-100 shadow" style="background: linear-gradient(135deg, #0f766e, #14b8a6);">
                <div class="card-body p-4">
                    <div class="text-white-50 uppercase fw-bold" style="font-size: 11px; letter-spacing: 0.8px;">TOTAL PEMASUKAN (DEBIT)</div>
                    <h3 class="fw-extrabold mt-2 mb-0" style="font-weight: 900; font-size: 24px;">Rp {{ number_format($totalDebit, 0, ',', '.') }}</h3>
                    <div class="kpi-circle-indicator">
                        <i class="fa-solid fa-circle-arrow-down text-white-50" style="font-size: 38px;"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 2: Pengeluaran --}}
        <div class="col-md-4">
            <div class="card kpi-card text-white h-100 shadow" style="background: linear-gradient(135deg, #be123c, #f43f5e);">
                <div class="card-body p-4">
                    <div class="text-white-50 uppercase fw-bold" style="font-size: 11px; letter-spacing: 0.8px;">TOTAL PENGELUARAN (KREDIT)</div>
                    <h3 class="fw-extrabold mt-2 mb-0" style="font-weight: 900; font-size: 24px;">Rp {{ number_format($totalKredit, 0, ',', '.') }}</h3>
                    <div class="kpi-circle-indicator">
                        <i class="fa-solid fa-circle-arrow-up text-white-50" style="font-size: 38px;"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI 3: Netto --}}
        <div class="col-md-4">
            <div class="card kpi-card text-white h-100 shadow" style="background: linear-gradient(135deg, #1e3a8a, #3b82f6);">
                <div class="card-body p-4">
                    <div class="text-white-50 uppercase fw-bold" style="font-size: 11px; letter-spacing: 0.8px;">SALDO BERSIH (NETTO)</div>
                    <h3 class="fw-extrabold mt-2 mb-0" style="font-weight: 900; font-size: 24px;">Rp {{ number_format($totalNetto, 0, ',', '.') }}</h3>
                    <div class="kpi-circle-indicator">
                        <i class="fa-solid fa-scale-balanced text-white-50" style="font-size: 38px;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CHART CARD --}}
    <div class="card premium-card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold mb-1" style="color: var(--smancir-blue, #0f172a); font-size: 16px;">
                        <i class="fa-solid fa-chart-line text-primary me-2"></i>Kurva Arus Keuangan Kopmart
                    </h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Perbandingan Pemasukan (Debit) dan Pengeluaran (Kredit) periode {{ $month > 0 ? ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$month] : 'Semua Bulan' }} {{ $year }}</p>
                </div>
            </div>
            
            <div style="position: relative; height: 350px; width: 100%;">
                <canvas id="kopmartMainChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Load Chart.js CDN --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('kopmartMainChart').getContext('2d');
    
    const labels = {!! json_encode($chartData['labels']) !!};
    const debitData = {!! json_encode($chartData['debit']) !!};
    const kreditData = {!! json_encode($chartData['kredit']) !!};
    
    new Chart(ctx, {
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
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                    titleFont: {
                        family: "'Nunito', sans-serif",
                        size: 13,
                        weight: 'bold'
                    },
                    bodyFont: {
                        family: "'Nunito', sans-serif",
                        size: 12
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
                            weight: '600'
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
                            weight: '600'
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
@endsection
