@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0 text-dark">Keuangan Saya</h3>
        <p class="text-muted mb-0">Rincian Saldo dan Histori Simpanan Anda</p>
    </div>
    @if(auth()->check() && auth()->user()->role == 'guru')
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary fw-bold px-3" style="border-radius: 8px;">
            <i class="fa-solid fa-arrow-left me-1"></i> KEMBALI
        </a>
    @endif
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

@if(auth()->user()->role == 'guru')
<div class="row mb-4">
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-body p-4 position-relative">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-bold text-muted mb-0">Saldo Simpanan Pokok</h5>
                    <div class="p-2 bg-info bg-opacity-10 rounded-3 text-info">
                        <i class="fa-solid fa-vault fa-lg"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-3">Rp {{ number_format($saldoPokok, 0, ',', '.') }}</h3>
                <a href="{{ route('simpanan-saya.pdf', 'pokok') }}" class="btn btn-sm btn-outline-info rounded-pill px-3">
                    <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-body p-4 position-relative">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-bold text-muted mb-0">Saldo Simpanan Wajib</h5>
                    <div class="p-2 bg-primary bg-opacity-10 rounded-3 text-primary">
                        <i class="fa-solid fa-wallet fa-lg"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-3">Rp {{ number_format($saldoWajib, 0, ',', '.') }}</h3>
                <a href="{{ route('simpanan-saya.pdf', 'wajib') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-body p-4 position-relative">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-bold text-muted mb-0">Saldo Simpanan Sukarela</h5>
                    <div class="p-2 bg-success bg-opacity-10 rounded-3 text-success">
                        <i class="fa-solid fa-piggy-bank fa-lg"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-3">Rp {{ number_format($saldoSukarela, 0, ',', '.') }}</h3>
                <a href="{{ route('simpanan-saya.pdf', 'sukarela') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                    <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
        <ul class="nav nav-pills border-bottom pb-3" id="simpananTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold px-4 rounded-pill" id="pokok-tab" data-bs-toggle="tab" data-bs-target="#pokok" type="button" role="tab" aria-controls="pokok" aria-selected="true">Histori Pokok</button>
            </li>
            <li class="nav-item ms-2" role="presentation">
                <button class="nav-link fw-bold px-4 rounded-pill" id="wajib-tab" data-bs-toggle="tab" data-bs-target="#wajib" type="button" role="tab" aria-controls="wajib" aria-selected="false">Histori Wajib</button>
            </li>
            <li class="nav-item ms-2" role="presentation">
                <button class="nav-link fw-bold px-4 rounded-pill" id="sukarela-tab" data-bs-toggle="tab" data-bs-target="#sukarela" type="button" role="tab" aria-controls="sukarela" aria-selected="false">Histori Sukarela</button>
            </li>
        </ul>
    </div>
    <div class="card-body p-4">
        <div class="tab-content" id="simpananTabContent">
            <!-- TAB POKOK -->
            <div class="tab-pane fade show active" id="pokok" role="tabpanel" aria-labelledby="pokok-tab">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 rounded-start">No</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Waktu Tarik/Setor</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Jenis Transaksi</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end rounded-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($historiPokok as $index => $row)
                            <tr>
                                <td><span class="text-secondary text-xs font-weight-bold">{{ $historiPokok->firstItem() + $index }}</span></td>
                                <td><span class="text-secondary text-xs font-weight-bold">{{ \Carbon\Carbon::parse($row->waktu_transaksi)->translatedFormat('d M Y H:i') }}</span></td>
                                <td class="text-center">
                                    @if($row->jenis_transaksi == 'masuk')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-down me-1"></i> MASUK</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-up me-1"></i> KELUAR</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold {{ $row->jenis_transaksi == 'masuk' ? 'text-success' : 'text-danger' }}">
                                    {{ $row->jenis_transaksi == 'masuk' ? '+' : '-' }} Rp {{ number_format($row->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted border-0">
                                    <div class="d-flex flex-column align-items-center">
                                        <i class="fa-solid fa-box-open fa-3x text-light mb-3"></i>
                                        <h6 class="fw-bold mb-0">Belum ada transaksi simpanan pokok</h6>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($historiPokok->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $historiPokok->links('pagination::bootstrap-5') }}
                </div>
                @endif
            </div>

            <!-- TAB WAJIB -->
            <div class="tab-pane fade" id="wajib" role="tabpanel" aria-labelledby="wajib-tab">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 rounded-start">No</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Waktu Tarik/Setor</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Jenis Transaksi</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end rounded-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($historiWajib as $index => $row)
                            <tr>
                                <td><span class="text-secondary text-xs font-weight-bold">{{ $historiWajib->firstItem() + $index }}</span></td>
                                <td><span class="text-secondary text-xs font-weight-bold">{{ \Carbon\Carbon::parse($row->waktu_transaksi)->translatedFormat('d M Y H:i') }}</span></td>
                                <td class="text-center">
                                    @if($row->jenis_transaksi == 'masuk')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-down me-1"></i> MASUK</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-up me-1"></i> KELUAR</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold {{ $row->jenis_transaksi == 'masuk' ? 'text-success' : 'text-danger' }}">
                                    {{ $row->jenis_transaksi == 'masuk' ? '+' : '-' }} Rp {{ number_format($row->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted border-0">
                                    <div class="d-flex flex-column align-items-center">
                                        <i class="fa-solid fa-box-open fa-3x text-light mb-3"></i>
                                        <h6 class="fw-bold mb-0">Belum ada transaksi simpanan wajib</h6>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($historiWajib->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $historiWajib->links('pagination::bootstrap-5') }}
                </div>
                @endif
            </div>

            <!-- TAB SUKARELA -->
            <div class="tab-pane fade" id="sukarela" role="tabpanel" aria-labelledby="sukarela-tab">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 rounded-start">No</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Waktu Tarik/Setor</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Jenis Transaksi</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end rounded-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($historiSukarela as $index => $row)
                            <tr>
                                <td><span class="text-secondary text-xs font-weight-bold">{{ $historiSukarela->firstItem() + $index }}</span></td>
                                <td><span class="text-secondary text-xs font-weight-bold">{{ \Carbon\Carbon::parse($row->waktu_transaksi)->translatedFormat('d M Y H:i') }}</span></td>
                                <td class="text-center">
                                    @if($row->jenis_transaksi == 'masuk')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-down me-1"></i> MASUK</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-up me-1"></i> KELUAR</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold {{ $row->jenis_transaksi == 'masuk' ? 'text-success' : 'text-danger' }}">
                                    {{ $row->jenis_transaksi == 'masuk' ? '+' : '-' }} Rp {{ number_format($row->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted border-0">
                                    <div class="d-flex flex-column align-items-center">
                                        <i class="fa-solid fa-box-open fa-3x text-light mb-3"></i>
                                        <h6 class="fw-bold mb-0">Belum ada transaksi simpanan sukarela</h6>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($historiSukarela->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $historiSukarela->links('pagination::bootstrap-5') }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->role == 'siswa')
<div class="row mb-4">
    <div class="col-md-6 mb-3 mb-md-0">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-body p-4 position-relative">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-bold text-muted mb-0">Total Saldo Tabungan Anda</h5>
                    <div class="p-2 bg-info bg-opacity-10 rounded-3 text-info">
                        <i class="fa-solid fa-wallet fa-lg"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-3">Rp {{ number_format($saldoTabungan, 0, ',', '.') }}</h3>
                <a href="{{ route('simpanan-saya.pdf', 'tabungan') }}" class="btn btn-sm btn-outline-info rounded-pill px-3">
                    <i class="fa-solid fa-file-pdf me-1"></i> Download Laporan Transaksi (.pdf)
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 py-3 px-4 h6 mb-0 fw-bold">
        <i class="fa-solid fa-clock-rotate-left me-2 text-info"></i> Riwayat Tabungan
    </div>
    <div class="card-body p-4 pt-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 rounded-start">No</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Waktu Transaksi</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Jenis Transaksi</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end rounded-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($historiTabungan as $index => $row)
                    <tr>
                        <td><span class="text-secondary text-xs font-weight-bold">{{ $historiTabungan->firstItem() + $index }}</span></td>
                        <td><span class="text-secondary text-xs font-weight-bold">{{ \Carbon\Carbon::parse($row->waktu_transaksi)->translatedFormat('d M Y H:i') }}</span></td>
                        <td class="text-center">
                            @if($row->jenis_transaksi == 'masuk')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-down me-1"></i> MASUK (SETOR)</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger fw-bold px-3 py-2 rounded-pill"><i class="fa-solid fa-arrow-turn-up me-1"></i> KELUAR (TARIK)</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold {{ $row->jenis_transaksi == 'masuk' ? 'text-success' : 'text-danger' }}">
                            {{ $row->jenis_transaksi == 'masuk' ? '+' : '-' }} Rp {{ number_format($row->jumlah, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted border-0">
                            <div class="d-flex flex-column align-items-center">
                                <i class="fa-solid fa-box-open fa-3x text-light mb-3"></i>
                                <h6 class="fw-bold mb-0">Belum ada transaksi tabungan</h6>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($historiTabungan->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $historiTabungan->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>
@endif

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab) {
            const tabButton = document.querySelector(`#${tab}-tab`);
            if (tabButton) {
                if (window.bootstrap && bootstrap.Tab) {
                    const triggerEl = new bootstrap.Tab(tabButton);
                    triggerEl.show();
                } else {
                    tabButton.click();
                }
            }
        }
    });
</script>
@endsection
