@extends('layouts.app')

@section('content')
<!-- Include FontAwesome and Chart.js -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

@php
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
@endphp

<div class="row mb-4 align-items-center" style="font-family: 'Nunito', sans-serif;">
    <div class="col-md-6 mb-3 mb-md-0">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue, #0d6efd);"><i class="fa-solid fa-chart-line me-2"></i> Statistik Pengunjung</h4>
        <p class="text-muted mb-0" style="font-size: 14px;">Catatan aktivitas login otomatis pengunjung sistem web budiutama86.com</p>
    </div>
    <div class="col-md-6">
        <form action="{{ route('statistik-pengunjung.index') }}" method="GET" class="d-flex flex-wrap align-items-center justify-content-md-end gap-2">
            @if($search)
                <input type="hidden" name="search" value="{{ $search }}">
            @endif
            
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small fw-bold"><i class="fa-solid fa-calendar-days me-1"></i> Filter:</span>
                <select name="month" class="form-select form-select-sm border-0 shadow-sm bg-white" style="border-radius: 15px; width: 140px; font-size: 13px; cursor: pointer;">
                    <option value="all" {{ $month === 'all' ? 'selected' : '' }}>Semua Bulan</option>
                    @foreach($monthNames as $num => $name)
                        <option value="{{ $num }}" {{ $month == $num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                
                <select name="year" class="form-select form-select-sm border-0 shadow-sm bg-white" style="border-radius: 15px; width: 110px; font-size: 13px; cursor: pointer;">
                    <option value="all" {{ $year === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold shadow-sm"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            @if($month !== 'all' || $year !== 'all')
                <a href="{{ route('statistik-pengunjung.index', ['search' => $search]) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold"><i class="fa-solid fa-rotate-left me-1"></i> Reset</a>
            @endif
        </form>
    </div>
</div>

{{-- KPI Summary Cards --}}
<div class="row mb-4" style="font-family: 'Nunito', sans-serif;">
    <div class="col-md-4 mb-3">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 12px; letter-spacing: 0.5px;">Total Kunjungan (Login)</h6>
                    <h2 class="mb-0 fw-bold">{{ number_format($totalLogins, 0, ',', '.') }} <span style="font-size: 14px; opacity: 0.8; font-weight: normal;">Kali</span></h2>
                    <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i> 
                        @if($month === 'all' && $year === 'all')
                            Akumulasi semua role (Semua Waktu)
                        @else
                            Periode: {{ $month !== 'all' ? $monthNames[(int)$month] : 'Semua Bulan' }} {{ $year !== 'all' ? $year : '' }}
                        @endif
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px;">
                    <i class="fa-solid fa-right-to-bracket fa-xl text-white"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 12px; letter-spacing: 0.5px;">Kunjungan Hari Ini</h6>
                    <h2 class="mb-0 fw-bold">{{ number_format($loginsToday, 0, ',', '.') }} <span style="font-size: 14px; opacity: 0.8; font-weight: normal;">Login</span></h2>
                    <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                        <i class="fa-solid fa-calendar-day me-1"></i> Tanggal: {{ date('d M Y') }}
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px;">
                    <i class="fa-solid fa-users-viewfinder fa-xl text-white"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="card shadow border-0 rounded-4 h-100" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-uppercase fw-bold mb-1" style="opacity: 0.8; font-size: 12px; letter-spacing: 0.5px;">Pengguna Unik</h6>
                    <h2 class="mb-0 fw-bold">{{ number_format($uniqueUsers, 0, ',', '.') }} <span style="font-size: 14px; opacity: 0.8; font-weight: normal;">Akun</span></h2>
                    <div class="mt-2" style="font-size: 12px; opacity: 0.8;">
                        <i class="fa-solid fa-user-check me-1"></i> 
                        @if($month === 'all' && $year === 'all')
                            Akun terdaftar unik yang aktif
                        @else
                            Periode: {{ $month !== 'all' ? $monthNames[(int)$month] : 'Semua Bulan' }} {{ $year !== 'all' ? $year : '' }}
                        @endif
                    </div>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px;">
                    <i class="fa-solid fa-user-gear fa-xl text-white"></i>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Charts Section --}}
<div class="row mb-4" style="font-family: 'Nunito', sans-serif;">
    <div class="col-lg-8 mb-4">
        <div class="card shadow border-0 rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-chart-area text-primary me-2"></i>
                    @if($month !== 'all' && $year !== 'all')
                        Tren Login Harian ({{ $monthNames[(int)$month] }} {{ $year }})
                    @elseif($month === 'all' && $year !== 'all')
                        Tren Login Bulanan (Tahun {{ $year }})
                    @elseif($month !== 'all' && $year === 'all')
                        Tren Login {{ $monthNames[(int)$month] }} (5 Tahun Terakhir)
                    @else
                        Tren Login Bulanan (12 Bulan Terakhir)
                    @endif
                </h5>
                <p class="text-muted small mb-4">
                    @if($month !== 'all' && $year !== 'all')
                        Grafik fluktuasi login harian pada periode terpilih
                    @elseif($month === 'all' && $year !== 'all')
                        Grafik fluktuasi login per bulan untuk tahun {{ $year }}
                    @elseif($month !== 'all' && $year === 'all')
                        Grafik perbandingan total login bulan {{ $monthNames[(int)$month] }} antar tahun
                    @else
                        Grafik fluktuasi total login bulanan pengunjung web
                    @endif
                </p>
                <div style="position: relative; height: 280px; width: 100%;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <div class="card shadow border-0 rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-pie-chart text-success me-2"></i>Proporsi Role</h5>
                <p class="text-muted small mb-4">
                    @if($month === 'all' && $year === 'all')
                        Distribusi kunjungan berdasarkan role akun (Semua Waktu)
                    @else
                        Distribusi kunjungan periode {{ $month !== 'all' ? $monthNames[(int)$month] : '' }} {{ $year !== 'all' ? $year : '' }}
                    @endif
                </p>
                <div style="position: relative; height: 280px; width: 100%;" class="d-flex align-items-center justify-content-center">
                    <canvas id="roleChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Data Table --}}
<div class="card shadow border-0 rounded-4" style="font-family: 'Nunito', sans-serif;">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-list-check me-2 text-info"></i>Riwayat Login Terbaru</h5>
                <p class="text-muted small mb-0">Detail log pencatatan login otomatis yang sukses</p>
            </div>
            <div>
                <form action="{{ route('statistik-pengunjung.index') }}" method="GET" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="month" value="{{ $month }}">
                    <input type="hidden" name="year" value="{{ $year }}">
                    <input type="text" name="search" class="form-control form-control-sm px-3 py-2 border-0 bg-light" placeholder="Cari nama, email, role..." value="{{ $search }}" style="border-radius: 20px; width: 220px; font-size: 13px;">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
                    @if($search)
                        <a href="{{ route('statistik-pengunjung.index', ['month' => $month, 'year' => $year]) }}" class="btn btn-secondary btn-sm rounded-pill px-3 fw-bold">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light text-secondary" style="font-size: 13px;">
                    <tr>
                        <th width="5%" class="text-center">NO</th>
                        <th width="25%">NAMA</th>
                        <th width="20%">EMAIL</th>
                        <th width="15%">ROLE</th>
                        <th width="15%">ALAMAT IP</th>
                        <th width="20%">WAKTU LOGIN</th>
                    </tr>
                </thead>
                <tbody style="font-size: 13.5px;">
                    @forelse($logs as $index => $log)
                    <tr>
                        <td class="text-center text-secondary fw-bold">{{ $logs->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $log->name }}</div>
                            <span class="small text-muted" title="{{ $log->user_agent }}" style="cursor: help;">
                                <i class="fa-solid fa-desktop me-1"></i> {{ Str::limit($log->user_agent, 45) }}
                            </span>
                        </td>
                        <td>{{ $log->email }}</td>
                        <td>
                            @php
                                $badgeColor = 'bg-secondary';
                                if($log->role === 'admin') $badgeColor = 'bg-danger';
                                elseif($log->role === 'guru') $badgeColor = 'bg-primary';
                                elseif($log->role === 'siswa') $badgeColor = 'bg-success';
                            @endphp
                            <span class="badge {{ $badgeColor }} rounded-pill">{{ ucwords(str_replace('_', ' ', $log->role)) }}</span>
                        </td>
                        <td class="text-secondary"><i class="fa-solid fa-network-wired me-1"></i> {{ $log->ip_address }}</td>
                        <td class="text-secondary"><i class="fa-solid fa-clock me-1"></i> {{ $log->login_at->format('d/m/Y H:i:s') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-secondary">
                            <i class="fa-regular fa-folder-open fs-2 mb-2"></i>
                            <p class="mb-0">Tidak ada log login yang ditemukan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $logs->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

{{-- Charts JS script --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Trend Chart
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    const trendChart = new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: @json($trendLabels),
            datasets: [{
                label: 'Jumlah Login',
                data: @json($trendValues),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.3,
                pointBackgroundColor: '#4f46e5',
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // 2. Role Distribution Chart
    const roleCtx = document.getElementById('roleChart').getContext('2d');
    const roleChart = new Chart(roleCtx, {
        type: 'doughnut',
        data: {
            labels: @json($roleLabels),
            datasets: [{
                data: @json($roleValues),
                backgroundColor: [
                    '#ef4444', // admin -> red
                    '#3b82f6', // guru -> blue
                    '#10b981', // siswa -> green
                    '#f59e0b', // others -> yellow
                    '#6366f1',
                    '#8b5cf6'
                ],
                borderWidth: 2,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 15,
                        font: {
                            family: "'Nunito', sans-serif",
                            size: 11
                        }
                    }
                }
            },
            cutout: '65%'
        }
    });
});
</script>
@endsection
