@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0 text-dark">Pinjaman Saya</h3>
        <p class="text-muted mb-0">Rincian Angsuran dan Histori Pinjaman Anda</p>
    </div>
    @if(auth()->check() && auth()->user()->role == 'guru')
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary fw-bold px-3" style="border-radius: 8px;">
            <i class="fa-solid fa-arrow-left me-1"></i> KEMBALI
        </a>
    @endif
</div>

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($summary)
<div class="row mb-4">
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-body p-4 position-relative">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-muted mb-0">Total Pinjaman Anda</h6>
                    <div class="p-2 bg-primary bg-opacity-10 rounded-3 text-primary">
                        <i class="fa-solid fa-money-bill-wave fa-lg"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-1">Rp {{ number_format($summary['pinjaman_aktif']->jumlah_pinjam, 0, ',', '.') }}</h3>
                <p class="text-muted small mb-0">{{ $summary['pinjaman_aktif']->lama_angsuran }} Bulan Tenor</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100 bg-primary bg-gradient text-white">
            <div class="card-body p-4 position-relative">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-white-50 mb-0">Sisa Angsuran Pokok</h6>
                    <div class="p-2 bg-white bg-opacity-25 rounded-3 text-white">
                        <i class="fa-solid fa-hand-holding-dollar fa-lg"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-white mb-2">Rp {{ number_format($summary['sisa_pokok'], 0, ',', '.') }}</h3>
                <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1 bg-white bg-opacity-25" style="height: 6px;">
                        @php
                            $persentase = $summary['pinjaman_aktif']->jumlah_pinjam > 0 ? ($summary['terbayar_pokok'] / $summary['pinjaman_aktif']->jumlah_pinjam) * 100 : 0;
                        @endphp
                        <div class="progress-bar bg-white" role="progressbar" style="width: {{ $persentase }}%" aria-valuenow="{{ $persentase }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <span class="small fw-bold">{{ round($persentase) }}% Terbayar</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-body p-4 position-relative d-flex flex-column justify-content-center align-items-start">
                <div class="d-flex justify-content-between align-items-center mb-2 w-100">
                    <h6 class="fw-bold text-muted mb-0">Total Jasa Yang Disetor</h6>
                    <div class="p-2 bg-info bg-opacity-10 rounded-3 text-info">
                        <i class="fa-solid fa-coins fa-lg"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-1">Rp {{ number_format($summary['total_jasa_disetor'], 0, ',', '.') }}</h3>
                <p class="text-muted small mb-3 mt-1">Akumulasi Pembayaran Jasa</p>
                <a href="{{ route('pinjaman-saya.pdf') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 mt-auto">
                    <i class="fa-solid fa-file-pdf me-1"></i> Download Rekap PDF
                </a>
            </div>
        </div>
    </div>
</div>
@else
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 text-center py-5">
            <div class="card-body">
                <i class="fa-solid fa-face-smile-beam fa-3x text-success mb-3"></i>
                <h5 class="fw-bold text-dark">Anda Tidak Memiliki Pinjaman Aktif</h5>
                <p class="text-muted">Riwayat pinjaman lama Anda (jika ada) dapat dilihat pada tabel di bawah.</p>
                <a href="{{ route('pinjaman-saya.pdf') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 mt-2">
                    <i class="fa-solid fa-file-pdf me-1"></i> Download Keseluruhan Histori (.pdf)
                </a>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Akumulasi Jasa Per Tahun --}}
@if($jasaPerTahun && $jasaPerTahun->count() > 0)
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-calendar-days text-info me-2"></i> Akumulasi Jasa Pinjaman Per Tahun</h5>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
            @foreach($jasaPerTahun as $tahun => $totalJasa)
                <div class="col">
                    <div class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <div class="text-muted fw-bold small" style="font-size: 11px;">TAHUN {{ $tahun }}</div>
                            <div class="fw-bold text-info mt-1" style="font-size: 16px;">Rp {{ number_format($totalJasa, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-info bg-opacity-10 text-info p-2 rounded-circle">
                            <i class="fa-solid fa-chart-line fa-lg"></i>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 pb-3 px-4">
        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i> Detail Histori Angsuran</h5>
        <p class="text-muted small mb-0 mt-1">Menampilkan seluruh catatan pinjaman Anda dari yang terbaru.</p>
    </div>
    <div class="card-body p-4 pt-2">
        <div class="accordion" id="accordionPinjaman">
            @forelse($pinjamans as $index => $pinjaman)
                <div class="accordion-item border rounded-3 mb-3 border-0 shadow-sm overflow-hidden">
                    <h2 class="accordion-header" id="heading{{ $pinjaman->id }}">
                        <button class="accordion-button {{ $index == 0 ? '' : 'collapsed' }} bg-white fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $pinjaman->id }}" aria-expanded="{{ $index == 0 ? 'true' : 'false' }}" aria-controls="collapse{{ $pinjaman->id }}">
                            <div class="d-flex justify-content-between align-items-center w-100 pe-3">
                                <div>
                                    <span class="d-block text-dark">Pinjaman Rp {{ number_format($pinjaman->jumlah_pinjam, 0, ',', '.') }}</span>
                                    <span class="d-block text-muted small fw-normal mt-1"><i class="fa-regular fa-calendar me-1"></i> {{ \Carbon\Carbon::parse($pinjaman->tanggal_pinjam)->translatedFormat('d M Y') }}</span>
                                </div>
                                <div>
                                    @if($pinjaman->status == 'berjalan')
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-2 rounded-pill">BERJALAN</span>
                                    @else
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 rounded-pill">LUNAS</span>
                                    @endif
                                </div>
                            </div>
                        </button>
                    </h2>
                    <div id="collapse{{ $pinjaman->id }}" class="accordion-collapse collapse {{ $index == 0 ? 'show' : '' }}" aria-labelledby="heading{{ $pinjaman->id }}" data-bs-parent="#accordionPinjaman">
                        <div class="accordion-body bg-light bg-opacity-50 p-4">
                            
                            @if($pinjaman->isTopup())
                                <div class="alert alert-info py-2 px-3 mb-3 border-info rounded-3 small">
                                    <i class="fa-solid fa-circle-info me-2"></i> Pinjaman ini adalah hasil <strong>Top-Up (Rollover)</strong> dari pinjaman sebelumnya, dengan Roll-Over Sisa Pokok Lama sebesar: <strong>Rp {{ number_format($pinjaman->sisa_pokok_lama, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0 bg-white shadow-sm rounded-3 overflow-hidden">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 px-3 py-3">Pembayaran Ke</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 py-3">Tanggal Angsuran</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end py-3">Total Bayar</th>
                                            <th class="text-uppercase text-info text-xxs font-weight-bolder opacity-7 text-end py-3">Masuk Ke Pokok</th>
                                            <th class="text-uppercase text-warning text-xxs font-weight-bolder opacity-7 text-end py-3 pe-3">Porsi Jasa/Bunga</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($pinjaman->angsurans as $angsuranIdx => $ang)
                                            <tr>
                                                <td class="px-3"><span class="badge bg-secondary rounded-circle">{{ $angsuranIdx + 1 }}</span></td>
                                                <td><span class="text-sm font-weight-bold">{{ \Carbon\Carbon::parse($ang->waktu_bayar)->translatedFormat('d M Y') }}</span></td>
                                                <td class="text-end fw-bold">Rp {{ number_format($ang->jumlah_bayar, 0, ',', '.') }}</td>
                                                <td class="text-end text-info fw-bold">Rp {{ number_format($ang->pokok_angsuran, 0, ',', '.') }}</td>
                                                <td class="text-end text-warning fw-bold pe-3">Rp {{ number_format($ang->bunga_jasa, 0, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">
                                                    Belum ada histori pembayaran angsuran untuk pinjaman ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    @if($pinjaman->angsurans->count() > 0)
                                        <tfoot class="table-light fw-bold">
                                            <tr>
                                                <td colspan="2" class="text-end py-2">TOTAL TERBAYAR:</td>
                                                <td class="text-end py-2">Rp {{ number_format($pinjaman->angsurans->sum('jumlah_bayar'), 0, ',', '.') }}</td>
                                                <td class="text-end text-info py-2">Rp {{ number_format($pinjaman->angsurans->sum('pokok_angsuran'), 0, ',', '.') }}</td>
                                                <td class="text-end text-warning pe-3 py-2">Rp {{ number_format($pinjaman->angsurans->sum('bunga_jasa'), 0, ',', '.') }}</td>
                                            </tr>
                                        </tfoot>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted border border-dashed rounded-3">
                    <div class="d-flex flex-column align-items-center">
                        <i class="fa-solid fa-folder-open fa-3x text-light mb-3"></i>
                        <h6 class="fw-bold mb-0">Tidak ada riwayat pinjaman sama sekali.</h6>
                    </div>
                </div>
            @endforelse
        </div>
        <div class="mt-4 d-flex justify-content-center">
            {{ $pinjamans->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@endsection
