@extends('layouts.app')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    /* Ensure Tom Select dropdown appears above modal */
    .ts-dropdown {
        z-index: 2000 !important;
    }
    .topup-info-card {
        background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
        border: 1px solid #ffc107;
        border-radius: 10px;
        padding: 12px 15px;
        margin-bottom: 15px;
    }
    .topup-badge {
        background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
        color: white;
        font-size: 9px;
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: 800;
        letter-spacing: 0.5px;
    }
    .jasa-breakdown {
        background: #f0f7ff;
        border: 1px solid #b8d4f0;
        border-radius: 8px;
        padding: 10px;
        margin-bottom: 10px;
    }
    .jasa-breakdown .jasa-item {
        display: flex;
        justify-content: space-between;
        padding: 3px 0;
        font-size: 13px;
    }
    .jasa-breakdown .jasa-total {
        border-top: 2px solid #0A3D73;
        margin-top: 5px;
        padding-top: 5px;
        font-weight: 800;
    }
    .progress-pokok-lama {
        height: 8px;
        border-radius: 4px;
        background: #e9ecef;
        overflow: hidden;
        margin-top: 5px;
    }
    .progress-pokok-lama .progress-bar {
        background: linear-gradient(90deg, #28a745, #20c997);
        transition: width 0.3s;
    }
</style>
@endpush

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-4">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Pinjaman Guru</h4>
    </div>
    <div class="col-md-8">
        <div class="d-flex justify-content-end align-items-center">
            <form action="{{ route('pinjaman.index') }}" method="GET" class="d-flex me-2 align-items-center">
                <select name="per_page" class="form-select w-auto me-2" onchange="this.form.submit()" style="border-radius: 8px;">
                    @foreach([10, 50, 100, 1000] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }} data</option>
                    @endforeach
                </select>
                <input type="text" name="search" class="form-control w-auto" placeholder="Cari nama guru..." value="{{ $search ?? '' }}" style="border-radius: 8px;">
                <button type="submit" class="btn btn-primary ms-2" style="border-radius: 8px;"><i class="fa fa-search"></i></button>
                @if($search ?? false)
                    <a href="{{ route('pinjaman.index') }}" class="btn btn-light ms-1" style="border-radius: 8px;"><i class="fa fa-times"></i></a>
                @endif
            </form>
            <button type="button" class="btn btn-primary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalInputPinjaman" style="border-radius: 8px;">
                <i class="fa-solid fa-plus me-1"></i> Ajukan Pinjaman
            </button>
            <button type="button" class="btn btn-success fw-bold px-3 ms-2" data-bs-toggle="modal" data-bs-target="#modalInputAngsuranGlobal" style="border-radius: 8px;">
                <i class="fa-solid fa-money-bill-wave me-1"></i> Input Angsuran
            </button>
        </div>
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

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="5%">NO</th>
                        <th width="20%">NAMA GURU</th>
                        <th width="15%">PINJAMAN AWAL</th>
                        <th width="15%">TERBAYAR POKOK</th>
                        <th width="15%">TERBAYAR JASA</th>
                        <th width="15%">SISA PINJAMAN</th>
                        <th width="15%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($gurusp as $index => $guru)
                    <tr>
                        <td>{{ $gurusp->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold">{{ $guru->nama_anggota }}</div>
                            <div class="text-muted" style="font-size: 12px;">{{ $guru->kode_anggota }}</div>
                        </td>
                        @if($guru->pinjaman_berjalan)
                            <td>
                                <span class="text-primary fw-bold">Rp {{ number_format($guru->pinjaman_berjalan->jumlah_pinjam, 0, ',', '.') }}</span>
                                @if($guru->pinjaman_berjalan->isTopup())
                                    <br><span class="topup-badge">TOP-UP</span>
                                    <br><small class="text-muted" style="font-size: 10px;">Dana cair: Rp {{ number_format($guru->pinjaman_berjalan->dana_cair, 0, ',', '.') }}</small>
                                @endif
                            </td>
                            <td class="text-success fw-bold">Rp {{ number_format($guru->terbayar_pokok, 0, ',', '.') }}</td>
                            <td class="text-info fw-bold">Rp {{ number_format($guru->terbayar_jasa, 0, ',', '.') }}</td>
                            <td class="text-danger fw-bold">
                                Rp {{ number_format($guru->sisa_pinjaman, 0, ',', '.') }}
                                @if($guru->pinjaman_berjalan->status == 'lunas')
                                    <br><span class="badge bg-success mt-1" style="font-size:10px;">LUNAS</span>
                                @endif
                                @if($guru->pinjaman_berjalan->isTopup() && !$guru->pinjaman_berjalan->pokokLamaSudahLunas())
                                    <br>
                                    <small class="text-warning" style="font-size: 10px;">
                                        <i class="fa-solid fa-clock me-1"></i>Sisa pokok lama: Rp {{ number_format($guru->pinjaman_berjalan->sisaPokokLamaBelumLunas(), 0, ',', '.') }}
                                    </small>
                                    <div class="progress-pokok-lama">
                                        @php
                                            $pctLama = $guru->pinjaman_berjalan->sisa_pokok_lama > 0 
                                                ? ($guru->pinjaman_berjalan->terbayar_pokok_lama / $guru->pinjaman_berjalan->sisa_pokok_lama) * 100 
                                                : 100;
                                        @endphp
                                        <div class="progress-bar" style="width: {{ $pctLama }}%"></div>
                                    </div>
                                @elseif($guru->pinjaman_berjalan->isTopup() && $guru->pinjaman_berjalan->pokokLamaSudahLunas())
                                    <br><small class="text-success" style="font-size: 10px;"><i class="fa-solid fa-check me-1"></i>Pokok lama lunas</small>
                                @endif
                            </td>
                            <td>
                                @if($guru->pinjaman_berjalan->status != 'lunas')
                                <button class="btn btn-sm btn-primary mb-1 d-block w-100 fw-bold" data-bs-toggle="modal" data-bs-target="#modalAngsuran{{ $guru->id }}">
                                    <i class="fa-solid fa-money-bill-wave me-1"></i> Angsuran
                                </button>
                                @endif
                                <button class="btn btn-sm btn-info text-white d-block w-100 fw-bold" data-bs-toggle="modal" data-bs-target="#modalHistori{{ $guru->id }}">
                                    <i class="fa-solid fa-circle-info me-1"></i> Detail
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold d-block w-100 mt-1 btn-edit-pinjaman"
                                        data-id="{{ $guru->pinjaman_berjalan->id }}"
                                        data-jumlah="{{ $guru->pinjaman_berjalan->jumlah_pinjam }}"
                                        data-lama="{{ $guru->pinjaman_berjalan->lama_angsuran }}"
                                        data-tanggal="{{ date('Y-m-d', strtotime($guru->pinjaman_berjalan->tanggal_pinjam)) }}"
                                        data-nama="{{ $guru->nama_anggota }}">
                                    <i class="fa-solid fa-edit me-1"></i> Edit
                                </button>
                                <div class="mt-1">
                                    <form action="{{ route('pinjaman.destroy', $guru->pinjaman_berjalan->id) }}" method="POST" onsubmit="return confirm('Hapus pinjaman ini berserta semua angsurannya? Jurnal Umum dan Dana Transit terkait juga akan terhapus secara permanen.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger d-block w-100 fw-bold">
                                            <i class="fa-solid fa-trash me-1"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @else
                            <td colspan="5" class="text-center text-muted">Belum ada history pinjaman.</td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">Belum ada data guru.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted" style="font-size: 13px;">
                Menampilkan {{ $gurusp->firstItem() ?? 0 }} - {{ $gurusp->lastItem() ?? 0 }} dari {{ $gurusp->total() }} data
            </div>
            <div>
                {{ $gurusp->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
</div>

<!-- Modal Ajukan Pinjaman / Top-Up -->
<div class="modal fade" id="modalInputPinjaman" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('pinjaman.store') }}" method="POST">
            @csrf
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalPinjamanTitle">Input Pinjaman Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Pilih Guru</label>
                        <select name="anggota_id" id="selectGuru" class="form-select" required onchange="cekTopup(this)">
                            <option value="">-- Pilih Guru --</option>
                            @foreach($semuaGuru as $g)
                                @if(!$g->pinjaman_berjalan || $g->pinjaman_berjalan->status == 'lunas' || $g->pinjaman_berjalan->status == 'berjalan')
                                    <option value="{{ $g->id }}" 
                                        data-sisa-pokok="{{ $g->sisa_pokok_aktif }}"
                                        data-jasa-lama="{{ $g->jasa_aktif }}"
                                        data-has-active="{{ ($g->pinjaman_berjalan && $g->pinjaman_berjalan->status == 'berjalan') ? '1' : '0' }}">
                                        {{ $g->nama_anggota }} ({{ $g->kode_anggota }})
                                        @if($g->pinjaman_berjalan && $g->pinjaman_berjalan->status == 'berjalan')
                                            — [TOP-UP: Sisa Rp {{ number_format($g->sisa_pokok_aktif, 0, ',', '.') }}]
                                        @endif
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <!-- Info Top-Up (hidden by default) -->
                    <div id="topupInfoBox" class="topup-info-card" style="display: none;">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fa-solid fa-circle-exclamation text-warning me-2" style="font-size: 18px;"></i>
                            <strong class="text-dark">Mode Top-Up Pinjaman</strong>
                        </div>
                        <div style="font-size: 13px;">
                            <div class="d-flex justify-content-between">
                                <span>Sisa pokok pinjaman lama:</span>
                                <strong class="text-danger" id="topupSisaPokok">Rp 0</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Jasa lama (tetap berjalan):</span>
                                <strong class="text-info" id="topupJasaLama">Rp 0</strong>
                            </div>
                            <hr class="my-2">
                            <small class="text-muted">
                                <i class="fa-solid fa-info-circle me-1"></i>
                                Sisa pokok lama akan digabungkan ke pinjaman baru (Top-Up Pinjaman). Dana yang dicairkan hanya nominal tambahan yang diinput di bawah.
                            </small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;" id="labelJumlahPinjam">Jumlah Pinjaman (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalPinjam" required>
                        <input type="hidden" name="jumlah_pinjam" id="realNominalPinjam" required>
                        <small class="text-muted" id="hintJumlahPinjam" style="display: none;">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Masukkan nominal dana baru yang ingin dicairkan (tanpa sisa pokok lama)
                        </small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Lama Angsuran (Bulan)</label>
                        <input type="number" class="form-control" name="lama_angsuran" min="1" placeholder="Misal: 12" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Tanggal Pinjaman</label>
                        <input type="date" class="form-control" name="tanggal_pinjam" value="{{ now()->format('Y-m-d') }}" required>
                    </div>

                    <!-- Simulasi Top-Up (hidden by default) -->
                    <div id="topupSimulasi" class="jasa-breakdown" style="display: none;">
                        <div class="fw-bold mb-2" style="font-size: 13px; color: var(--smancir-blue);">
                            <i class="fa-solid fa-calculator me-1"></i> Simulasi Angsuran Top-Up
                        </div>
                        <div class="jasa-item">
                            <span>Total pokok gabungan:</span>
                            <strong id="simTotalPokok">Rp 0</strong>
                        </div>
                        <div class="jasa-item">
                            <span>Jasa baru (0.5% × pinjaman baru):</span>
                            <strong class="text-primary" id="simJasaBaru">Rp 0</strong>
                        </div>
                        <div class="jasa-item">
                            <span>Jasa lama (terus berjalan):</span>
                            <strong class="text-warning" id="simJasaLama">Rp 0</strong>
                        </div>
                        <div class="jasa-item jasa-total">
                            <span>Total jasa/bulan (sementara):</span>
                            <strong class="text-danger" id="simTotalJasa">Rp 0</strong>
                        </div>
                        <small class="text-muted mt-2 d-block" style="font-size: 11px;">
                            * Jasa lama akan berhenti setelah porsi pokok lama lunas
                        </small>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-bold" id="btnSubmitPinjaman">Ajukan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@foreach($gurusp as $guru)
@if($guru->pinjaman_berjalan)
<!-- Modal Angsuran -->
<div class="modal fade" id="modalAngsuran{{ $guru->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('pinjaman.angsuran.store') }}" method="POST">
            @csrf
            <input type="hidden" name="pinjaman_id" value="{{ $guru->pinjaman_berjalan->id }}">
            
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Input Angsuran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @php
                        $pb = $guru->pinjaman_berjalan;
                        $jasaBaru = $pb->dana_cair * 0.005;
                        $jasaLamaAng = ($pb->isTopup() && !$pb->pokokLamaSudahLunas()) ? $pb->jasa_lama : 0;
                        $totalJasaAng = $jasaBaru + $jasaLamaAng;
                    @endphp

                    @if($pb->isTopup())
                    <div class="jasa-breakdown mb-3">
                        <div class="fw-bold mb-2" style="font-size: 13px; color: var(--smancir-blue);">
                            <i class="fa-solid fa-layer-group me-1"></i> Info Jasa Berlapis (Top-Up)
                        </div>
                        <div class="jasa-item">
                            <span>Jasa baru (0.5% × Rp {{ number_format($pb->dana_cair, 0, ',', '.') }}):</span>
                            <strong class="text-primary">Rp {{ number_format($jasaBaru, 0, ',', '.') }}</strong>
                        </div>
                        @if(!$pb->pokokLamaSudahLunas())
                        <div class="jasa-item">
                            <span>Jasa lama (dari pinjaman sebelumnya):</span>
                            <strong class="text-warning">Rp {{ number_format($jasaLamaAng, 0, ',', '.') }}</strong>
                        </div>
                        <div class="jasa-item jasa-total">
                            <span>Total jasa/bulan:</span>
                            <strong class="text-danger">Rp {{ number_format($totalJasaAng, 0, ',', '.') }}</strong>
                        </div>
                        <div class="mt-2" style="font-size: 11px;">
                            <div class="d-flex justify-content-between text-muted">
                                <span>Sisa pokok lama: Rp {{ number_format($pb->sisaPokokLamaBelumLunas(), 0, ',', '.') }}</span>
                                <span>{{ $pb->sisa_pokok_lama > 0 ? round(($pb->terbayar_pokok_lama / $pb->sisa_pokok_lama) * 100) : 100 }}%</span>
                            </div>
                            <div class="progress-pokok-lama">
                                @php $pctAng = $pb->sisa_pokok_lama > 0 ? ($pb->terbayar_pokok_lama / $pb->sisa_pokok_lama) * 100 : 100; @endphp
                                <div class="progress-bar" style="width: {{ $pctAng }}%"></div>
                            </div>
                        </div>
                        @else
                        <div class="mt-1">
                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Pokok lama sudah lunas — hanya bayar jasa baru</span>
                        </div>
                        @endif
                    </div>
                    @else
                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        Jasa/bunga ditarik sebesar <strong>0.5% dari Jumlah Pinjaman Awal</strong>. Sisa pembayaran akan dialokasikan ke <strong>Pokok</strong>.
                    </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Sisa Pinjaman (Pokok)</label>
                        <input type="text" class="form-control text-danger fw-bold" value="Rp {{ number_format($guru->sisa_pinjaman, 0, ',', '.') }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Pembayaran</label>
                        <input type="datetime-local" class="form-control" name="waktu_bayar" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal Bayar (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalAngsuran{{ $guru->id }}" onkeyup="hitungPecahan({{ $guru->id }}, {{ $pb->dana_cair }}, {{ $jasaLamaAng }}, {{ $guru->sisa_pinjaman }})" required>
                        <input type="hidden" name="jumlah_bayar" id="realNominalAngsuran{{ $guru->id }}" required>
                    </div>
                    
                    <div class="row g-2 mb-3">
                        <input type="hidden" name="bunga_jasa" id="realBungaJasa{{ $guru->id }}">
                        <input type="hidden" name="pokok_angsuran" id="realPokokAngsuran{{ $guru->id }}">

                        @if($pb->isTopup() && !$pb->pokokLamaSudahLunas())
                        <div class="col-4">
                            <label class="form-label" style="font-size:12px; font-weight:600;">Jasa Baru</label>
                            <input type="text" class="form-control text-primary format-rupiah-manual" id="tampilJasaBaru{{ $guru->id }}" data-real="realJasaBaru{{ $guru->id }}" onkeyup="hitungManualJasa({{ $guru->id }}, true)">
                            <input type="hidden" id="realJasaBaru{{ $guru->id }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label" style="font-size:12px; font-weight:600;">Jasa Lama</label>
                            <input type="text" class="form-control text-warning format-rupiah-manual" id="tampilJasaLama{{ $guru->id }}" data-real="realJasaLama{{ $guru->id }}" onkeyup="hitungManualJasa({{ $guru->id }}, true)">
                            <input type="hidden" id="realJasaLama{{ $guru->id }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label" style="font-size:12px; font-weight:600;">Pokok</label>
                            <input type="text" class="form-control text-success format-rupiah-manual" id="tampilPokok{{ $guru->id }}" data-real="realPokokAngsuran{{ $guru->id }}" onkeyup="hitungManualPokok({{ $guru->id }}, true)">
                        </div>
                        @else
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600;">Jasa (0.5%)</label>
                            <input type="text" class="form-control text-info format-rupiah-manual" id="tampilJasa{{ $guru->id }}" data-real="realBungaJasa{{ $guru->id }}" onkeyup="hitungManualJasa({{ $guru->id }}, false)">
                        </div>
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600;">Pokok</label>
                            <input type="text" class="form-control text-success format-rupiah-manual" id="tampilPokok{{ $guru->id }}" data-real="realPokokAngsuran{{ $guru->id }}" onkeyup="hitungManualPokok({{ $guru->id }}, false)">
                        </div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Bayar Angsuran</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Histori -->
<div class="modal fade" id="modalHistori{{ $guru->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Detail Angsuran - {{ $guru->nama_anggota }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 px-3 mb-3 d-flex justify-content-between align-items-center shadow-sm" style="border-radius: 8px;">
                    <div>
                        <i class="fa-solid fa-coins text-primary me-1"></i>
                        <span class="text-dark fw-bold">Akumulasi Terbayar Jasa (Tahun 2026):</span>
                        <small class="text-muted d-block" style="font-size: 11px;">Total jasa tahun 2026 seluruh pinjaman (sebelum tutup buku tahunan)</small>
                    </div>
                    <span class="fs-5 fw-bold text-info">Rp {{ number_format($guru->terbayar_jasa, 0, ',', '.') }}</span>
                </div>

                @foreach($guru->pinjamans as $idx => $pinjamanItem)
                <div class="mb-4">
                    <h6 class="fw-bold d-flex justify-content-between align-items-center bg-light p-2 rounded">
                        <span>
                            Pinjaman Ke-{{ $idx + 1 }} (Rp {{ number_format($pinjamanItem->jumlah_pinjam, 0, ',', '.') }})
                            @if($pinjamanItem->isTopup())
                                <span class="topup-badge ms-2">TOP-UP</span>
                            @endif
                        </span>
                        <span class="badge {{ $pinjamanItem->status == 'lunas' ? 'bg-success' : 'bg-primary' }}">
                            {{ strtoupper($pinjamanItem->status) }}
                        </span>
                    </h6>
                    
                    @if($pinjamanItem->isTopup())
                    <div class="alert alert-warning py-2 mb-2" style="font-size: 12px;">
                        <i class="fa-solid fa-info-circle me-1"></i>
                        <strong>Top-Up:</strong> Dana cair Rp {{ number_format($pinjamanItem->dana_cair, 0, ',', '.') }} + Sisa pokok lama Rp {{ number_format($pinjamanItem->sisa_pokok_lama, 0, ',', '.') }}
                        | Jasa lama: Rp {{ number_format($pinjamanItem->jasa_lama, 0, ',', '.') }}/bulan
                        @if($pinjamanItem->pokokLamaSudahLunas())
                            | <span class="text-success fw-bold">Pokok lama LUNAS</span>
                        @else
                            | Sisa pokok lama: Rp {{ number_format($pinjamanItem->sisaPokokLamaBelumLunas(), 0, ',', '.') }}
                        @endif
                    </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-sm text-center border">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Waktu</th>
                                    <th>Total Bayar</th>
                                    <th>Potongan Jasa</th>
                                    <th>Masuk Pokok</th>
                                    <th>Sisa Pinjaman</th>
                                    <th width="15%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $runningSisaDetail = $pinjamanItem->jumlah_pinjam; @endphp
                                @forelse($pinjamanItem->angsurans as $history)
                                @php $runningSisaDetail -= $history->pokok_angsuran; @endphp
                                <tr>
                                    <td>{{ date('d/m/Y H:i', strtotime($history->waktu_bayar)) }}</td>
                                    <td class="fw-bold">Rp {{ number_format($history->jumlah_bayar, 0, ',', '.') }}</td>
                                    <td class="text-info">Rp {{ number_format($history->bunga_jasa, 0, ',', '.') }}</td>
                                    <td class="text-success fw-bold">Rp {{ number_format($history->pokok_angsuran, 0, ',', '.') }}</td>
                                    <td class="text-danger fw-bold">Rp {{ number_format($runningSisaDetail, 0, ',', '.') }}</td>
                                    <td>
                                        <div class="d-flex gap-1 justify-content-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-angsuran"
                                                    data-id="{{ $history->id }}"
                                                    data-jumlah="{{ $history->jumlah_bayar }}"
                                                    data-jasa="{{ $history->bunga_jasa }}"
                                                    data-pokok="{{ $history->pokok_angsuran }}"
                                                    data-waktu="{{ date('Y-m-d\TH:i', strtotime($history->waktu_bayar)) }}"
                                                    data-nama="{{ $guru->nama_anggota }}"
                                                    style="padding: 2px 6px;">
                                                <i class="fa-solid fa-edit"></i>
                                            </button>
                                            <form action="{{ route('pinjaman.angsuran.delete', $history->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus angsuran ini? Jurnal Umum dan Dana Transit terkait juga akan terhapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" style="padding: 2px 6px;">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Belum ada histori angsuran.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="modal-footer">
                <a href="{{ route('pinjaman.pdf', ['id' => $guru->id, 'format' => 'pdf']) }}" class="btn btn-outline-danger btn-sm fw-bold">
                    <i class="fa-solid fa-file-pdf me-1"></i> Unduh PDF Keseluruhan
                </a>
                <a href="{{ route('pinjaman.pdf', ['id' => $guru->id, 'format' => 'excel']) }}" class="btn btn-outline-success btn-sm fw-bold">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endif
@endforeach

<!-- Modal Edit Pinjaman -->
<div class="modal fade" id="modalEditPinjaman" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditPinjaman" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Pinjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Guru</label>
                        <input type="text" id="editPinjamanNama" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jumlah Pinjaman (Rp)</label>
                        <input type="text" class="form-control format-rupiah" id="editPinjamanTampilJumlah" data-target="realEditPinjamanJumlah" required>
                        <input type="hidden" name="jumlah_pinjam" id="realEditPinjamanJumlah" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Lama Angsuran (Bulan)</label>
                        <input type="number" class="form-control" name="lama_angsuran" id="editPinjamanLama" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Tanggal Pinjam</label>
                        <input type="date" class="form-control" name="tanggal_pinjam" id="editPinjamanTanggal" required>
                    </div>
                    <div class="alert alert-warning py-2" style="font-size: 11px;">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        <strong>Perhatian:</strong> Perubahan nominal hanya bisa dilakukan jika BELUM ada histori angsuran.
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Update Pinjaman</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Angsuran -->
<div class="modal fade" id="modalEditAngsuran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditAngsuran" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Angsuran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Guru</label>
                        <input type="text" id="editAngsuranNama" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Pembayaran</label>
                        <input type="datetime-local" class="form-control" name="waktu_bayar" id="editAngsuranWaktu" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal Bayar (Rp)</label>
                        <input type="text" class="form-control format-rupiah" id="editAngsuranTampilJumlah" data-target="realEditAngsuranJumlah" onkeyup="hitungEditPecahan()" required>
                        <input type="hidden" name="jumlah_bayar" id="realEditAngsuranJumlah" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600;">Jasa (Manual)</label>
                            <input type="text" class="form-control text-info format-rupiah-manual" id="editTampilJasa" data-target="realEditBungaJasa" onkeyup="syncEditManual('jasa')">
                            <input type="hidden" name="bunga_jasa" id="realEditBungaJasa">
                        </div>
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600;">Pokok (Manual)</label>
                            <input type="text" class="form-control text-success format-rupiah-manual" id="editTampilPokok" data-target="realEditPokokAngsuran" onkeyup="syncEditManual('pokok')">
                            <input type="hidden" name="pokok_angsuran" id="realEditPokokAngsuran">
                        </div>
                    </div>
                    <div class="alert alert-info py-2" style="font-size: 11px;">
                        <i class="fa-solid fa-info-circle me-1"></i>
                        Pecahan Jasa dan Pokok akan menyesuaikan otomatis saat Nominal diketik, namun dapat diubah manual.
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Update Angsuran</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Input Angsuran Global -->
<div class="modal fade" id="modalInputAngsuranGlobal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('pinjaman.angsuran.store') }}" method="POST">
            @csrf
            
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Input Angsuran Global</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Pilih Guru</label>
                        <select name="pinjaman_id" id="selectGuruAngsuranGlobal" class="form-select" required>
                            <option value="" selected disabled>-- Pilih Guru (Yang Punya Pinjaman) --</option>
                            @foreach($semuaGuru as $g)
                                @if($g->pinjaman_berjalan && $g->pinjaman_berjalan->status == 'berjalan')
                                    @php
                                        $pb = $g->pinjaman_berjalan;
                                        $sisaPinjaman = $pb->jumlah_pinjam - $pb->angsurans->sum('pokok_angsuran');
                                        $jasaBaru = $pb->dana_cair * 0.005;
                                        $jasaLamaAng = ($pb->isTopup() && !$pb->pokokLamaSudahLunas()) ? $pb->jasa_lama : 0;
                                        $isTopup = ($pb->isTopup() && !$pb->pokokLamaSudahLunas()) ? 1 : 0;
                                    @endphp
                                    <option value="{{ $pb->id }}" 
                                            data-sisa="{{ $sisaPinjaman }}"
                                            data-jumlah-pinjam="{{ $pb->dana_cair }}"
                                            data-jasa-baru="{{ $jasaBaru }}"
                                            data-jasa-lama="{{ $jasaLamaAng }}"
                                            data-istopup="{{ $isTopup }}">
                                        {{ $g->nama_anggota }} ({{ $g->kode_anggota }}) - Sisa: Rp {{ number_format($sisaPinjaman, 0, ',', '.') }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div id="infoAngsuranGlobal" style="display: none;">
                        
                        <!-- Dynamic Alerts -->
                        <div id="alertJasaNormalGlobal" class="alert alert-info py-2 mb-3" style="font-size: 13px; display: none;">
                            Jasa/bunga ditarik sebesar <strong>0.5% dari Jumlah Pinjaman Awal</strong>. Sisa pembayaran akan dialokasikan ke <strong>Pokok</strong>.
                        </div>
                        
                        <div id="alertJasaTopupGlobal" class="jasa-breakdown mb-3" style="display: none;">
                            <div class="fw-bold mb-2" style="font-size: 13px; color: var(--smancir-blue);">
                                <i class="fa-solid fa-layer-group me-1"></i> Info Jasa Berlapis (Top-Up)
                            </div>
                            <div class="jasa-item">
                                <span>Jasa baru (0.5% × <span id="spanTopupPinjamanAwal"></span>):</span>
                                <strong class="text-primary" id="spanTopupJasaBaru"></strong>
                            </div>
                            <div class="jasa-item">
                                <span>Jasa lama (dari pinjaman sebelumnya):</span>
                                <strong class="text-warning" id="spanTopupJasaLama"></strong>
                            </div>
                            <div class="jasa-item jasa-total">
                                <span>Total jasa/bulan:</span>
                                <strong class="text-danger" id="spanTopupTotalJasa"></strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" style="font-size:14px; font-weight:600;">Sisa Pinjaman (Pokok)</label>
                            <input type="text" class="form-control text-danger fw-bold" id="sisaPinjamanGlobal" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Pembayaran</label>
                            <input type="datetime-local" class="form-control" name="waktu_bayar" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="font-size:14px; font-weight:600;">Nominal Bayar (Rp)</label>
                            <input type="text" class="form-control format-rupiah" data-target="realNominalAngsuranGlobal" id="inputNominalAngsuranGlobal" onkeyup="hitungPecahanGlobal()" required>
                            <input type="hidden" name="jumlah_bayar" id="realNominalAngsuranGlobal" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <input type="hidden" name="bunga_jasa" id="realBungaJasaGlobal">
                            <input type="hidden" name="pokok_angsuran" id="realPokokAngsuranGlobal">

                            <div class="col-4" id="colJasaBaruGlobal" style="display:none;">
                                <label class="form-label" style="font-size:12px; font-weight:600;">Jasa Baru</label>
                                <input type="text" class="form-control text-primary format-rupiah-manual" id="tampilJasaBaruGlobal" data-real="realJasaBaruGlobal" onkeyup="hitungManualJasaGlobal(true)">
                                <input type="hidden" id="realJasaBaruGlobal">
                            </div>
                            <div class="col-4" id="colJasaLamaGlobal" style="display:none;">
                                <label class="form-label" style="font-size:12px; font-weight:600;">Jasa Lama</label>
                                <input type="text" class="form-control text-warning format-rupiah-manual" id="tampilJasaLamaGlobal" data-real="realJasaLamaGlobal" onkeyup="hitungManualJasaGlobal(true)">
                                <input type="hidden" id="realJasaLamaGlobal">
                            </div>

                            <div class="col-6" id="colJasaGlobal" style="display:block;">
                                <label class="form-label" style="font-size:12px; font-weight:600;">Jasa (0.5%)</label>
                                <input type="text" class="form-control text-info format-rupiah-manual" id="tampilJasaGlobal" data-real="realBungaJasaGlobal" onkeyup="hitungManualJasaGlobal(false)">
                            </div>
                            
                            <div class="col-6" id="colPokokGlobal" style="display:block;">
                                <label class="form-label" style="font-size:12px; font-weight:600;">Pokok</label>
                                <input type="text" class="form-control text-success format-rupiah-manual" id="tampilPokokGlobal" data-real="realPokokAngsuranGlobal" onkeyup="hitungManualPokokGlobal()">
                            </div>
                        </div>

                        <div class="alert alert-info py-2" style="font-size: 11px;">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Pecahan Jasa dan Pokok akan menyesuaikan otomatis saat Nominal diketik, namun dapat diubah manual.
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary px-4 fw-bold">Bayar Angsuran</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
function cekGuruAngsuranGlobal(val, selectEl) {
    if (!val) {
        document.getElementById('infoAngsuranGlobal').style.display = 'none';
        return;
    }
    
    // Find the selected option to get data attributes
    const option = selectEl.querySelector('option[value="' + val + '"]');
    if (option) {
        const sisa = parseFloat(option.getAttribute('data-sisa')) || 0;
        const isTopup = parseInt(option.getAttribute('data-istopup')) || 0;
        const pinjamanAwal = parseFloat(option.getAttribute('data-jumlah-pinjam')) || 0;
        const jasaBaru = parseFloat(option.getAttribute('data-jasa-baru')) || 0;
        const jasaLama = parseFloat(option.getAttribute('data-jasa-lama')) || 0;
        const totalJasa = jasaBaru + jasaLama;

        document.getElementById('sisaPinjamanGlobal').value = formatRp(sisa);
        
        if (isTopup) {
            document.getElementById('alertJasaNormalGlobal').style.display = 'none';
            document.getElementById('alertJasaTopupGlobal').style.display = 'block';
            document.getElementById('spanTopupPinjamanAwal').textContent = formatRp(pinjamanAwal);
            document.getElementById('spanTopupJasaBaru').textContent = formatRp(jasaBaru);
            document.getElementById('spanTopupJasaLama').textContent = formatRp(jasaLama);
            document.getElementById('spanTopupTotalJasa').textContent = formatRp(totalJasa);
        } else {
            document.getElementById('alertJasaTopupGlobal').style.display = 'none';
            document.getElementById('alertJasaNormalGlobal').style.display = 'block';
        }

        document.getElementById('infoAngsuranGlobal').style.display = 'block';
        
        // Trigger calculation in case there's already a nominal
        hitungPecahanGlobal();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const selectEl = document.getElementById('selectGuruAngsuranGlobal');
    if (selectEl) {
        new TomSelect(selectEl, {
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            },
            onChange: function(value) {
                cekGuruAngsuranGlobal(value, selectEl);
            }
        });
    }
});

function hitungPecahanGlobal() {
    const selectEl = document.getElementById('selectGuruAngsuranGlobal');
    const selected = selectEl.options[selectEl.selectedIndex];
    if (!selected || !selected.value) return;

    const sisaPinjaman = parseFloat(selected.getAttribute('data-sisa')) || 0;
    const isTopup = parseInt(selected.getAttribute('data-istopup')) || 0;
    const pinjamanAwal = parseFloat(selected.getAttribute('data-jumlah-pinjam')) || 0;
    const jasaLamaVal = parseFloat(selected.getAttribute('data-jasa-lama')) || 0;

    const rawVal = document.getElementById('realNominalAngsuranGlobal').value;
    const nominal = parseInt(rawVal, 10) || 0;

    const jasaBaru = pinjamanAwal * 0.005;
    const jasaLama = isTopup ? jasaLamaVal : 0;
    const totalJasa = jasaBaru + jasaLama;
    let pokok = nominal - totalJasa;
    if (pokok < 0) pokok = 0;
    
    if (sisaPinjaman !== undefined && sisaPinjaman !== null && pokok > sisaPinjaman) {
        pokok = sisaPinjaman;
    }

    const elRealJasa = document.getElementById('realBungaJasaGlobal');
    const elRealPokok = document.getElementById('realPokokAngsuranGlobal');
    if(elRealJasa) elRealJasa.value = totalJasa;
    if(elRealPokok) elRealPokok.value = pokok;

    if (isTopup) {
        document.getElementById('colJasaBaruGlobal').style.display = 'block';
        document.getElementById('colJasaLamaGlobal').style.display = 'block';
        document.getElementById('colJasaGlobal').style.display = 'none';

        setManualRp('tampilJasaBaruGlobal', 'realJasaBaruGlobal', jasaBaru);
        setManualRp('tampilJasaLamaGlobal', 'realJasaLamaGlobal', jasaLama);
    } else {
        document.getElementById('colJasaBaruGlobal').style.display = 'none';
        document.getElementById('colJasaLamaGlobal').style.display = 'none';
        document.getElementById('colJasaGlobal').style.display = 'block';

        setManualRp('tampilJasaGlobal', 'realBungaJasaGlobal', totalJasa);
    }
    setManualRp('tampilPokokGlobal', 'realPokokAngsuranGlobal', pokok);
}

function hitungManualJasaGlobal(isTopup) {
    let totalJasa = 0;
    
    if(isTopup) {
        const jBaru = parseInt(document.getElementById('realJasaBaruGlobal').value) || 0;
        const jLama = parseInt(document.getElementById('realJasaLamaGlobal').value) || 0;
        totalJasa = jBaru + jLama;
    } else {
        totalJasa = parseInt(document.getElementById('realBungaJasaGlobal').value) || 0;
    }
    
    const pokok = parseInt(document.getElementById('realPokokAngsuranGlobal').value) || 0;
    const nominal = totalJasa + pokok;
    
    const elRealNominal = document.getElementById('realNominalAngsuranGlobal');
    if (elRealNominal) elRealNominal.value = nominal;
    
    const visibleInput = document.getElementById('inputNominalAngsuranGlobal');
    if (visibleInput) {
        visibleInput.value = nominal > 0 ? parseInt(nominal, 10).toLocaleString('id-ID') : '';
    }
    
    const elTotalJasa = document.getElementById('realBungaJasaGlobal');
    if(elTotalJasa) elTotalJasa.value = totalJasa;

    const elRealPokok = document.getElementById('realPokokAngsuranGlobal');
    if(elRealPokok) elRealPokok.value = pokok;
}

function hitungManualPokokGlobal() {
    const selectEl = document.getElementById('selectGuruAngsuranGlobal');
    const selected = selectEl.options[selectEl.selectedIndex];
    const isTopup = selected ? (parseInt(selected.getAttribute('data-istopup')) || 0) : 0;

    const pokok = parseInt(document.getElementById('realPokokAngsuranGlobal').value) || 0;
    
    let totalJasa = 0;
    if(isTopup) {
        const jBaru = parseInt(document.getElementById('realJasaBaruGlobal').value) || 0;
        const jLama = parseInt(document.getElementById('realJasaLamaGlobal').value) || 0;
        totalJasa = jBaru + jLama;
    } else {
        totalJasa = parseInt(document.getElementById('realBungaJasaGlobal').value) || 0;
    }
    
    const nominal = totalJasa + pokok;
    
    const elRealNominal = document.getElementById('realNominalAngsuranGlobal');
    if (elRealNominal) elRealNominal.value = nominal;
    
    const visibleInput = document.getElementById('inputNominalAngsuranGlobal');
    if (visibleInput) {
        visibleInput.value = nominal > 0 ? parseInt(nominal, 10).toLocaleString('id-ID') : '';
    }

    const elRealPokok = document.getElementById('realPokokAngsuranGlobal');
    if(elRealPokok) elRealPokok.value = pokok;

    const elTotalJasa = document.getElementById('realBungaJasaGlobal');
    if(elTotalJasa) elTotalJasa.value = totalJasa;
}

// Format Rupiah
document.addEventListener('DOMContentLoaded', function() {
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
            // Trigger simulasi top-up jika sedang mode top-up
            updateTopupSimulasi();
        });
    });
});

function formatRp(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

// Cek apakah guru yang dipilih punya pinjaman aktif (Top-Up mode)
function cekTopup(selectEl) {
    const selected = selectEl.options[selectEl.selectedIndex];
    if (!selected || !selected.value) {
        document.getElementById('topupInfoBox').style.display = 'none';
        document.getElementById('topupSimulasi').style.display = 'none';
        document.getElementById('hintJumlahPinjam').style.display = 'none';
        document.getElementById('modalPinjamanTitle').textContent = 'Input Pinjaman Baru';
        document.getElementById('labelJumlahPinjam').textContent = 'Jumlah Pinjaman (Rp)';
        document.getElementById('btnSubmitPinjaman').textContent = 'Ajukan';
        return;
    }

    const hasActive = selected.getAttribute('data-has-active') === '1';
    const sisaPokok = parseFloat(selected.getAttribute('data-sisa-pokok')) || 0;
    const jasaLama = parseFloat(selected.getAttribute('data-jasa-lama')) || 0;

    if (hasActive && sisaPokok > 0) {
        document.getElementById('topupInfoBox').style.display = 'block';
        document.getElementById('topupSisaPokok').textContent = formatRp(sisaPokok);
        document.getElementById('topupJasaLama').textContent = formatRp(jasaLama);
        document.getElementById('modalPinjamanTitle').textContent = 'Top-Up Pinjaman';
        document.getElementById('labelJumlahPinjam').textContent = 'Nominal Dana Baru yang Dicairkan (Rp)';
        document.getElementById('hintJumlahPinjam').style.display = 'block';
        document.getElementById('btnSubmitPinjaman').textContent = 'Ajukan Top-Up';

        // Store values for simulasi
        window._topupSisaPokok = sisaPokok;
        window._topupJasaLama = jasaLama;
        updateTopupSimulasi();
    } else {
        document.getElementById('topupInfoBox').style.display = 'none';
        document.getElementById('topupSimulasi').style.display = 'none';
        document.getElementById('hintJumlahPinjam').style.display = 'none';
        document.getElementById('modalPinjamanTitle').textContent = 'Input Pinjaman Baru';
        document.getElementById('labelJumlahPinjam').textContent = 'Jumlah Pinjaman (Rp)';
        document.getElementById('btnSubmitPinjaman').textContent = 'Ajukan';
        window._topupSisaPokok = 0;
        window._topupJasaLama = 0;
    }
}

function updateTopupSimulasi() {
    const sisaPokok = window._topupSisaPokok || 0;
    const jasaLama = window._topupJasaLama || 0;
    const nominalBaru = parseInt(document.getElementById('realNominalPinjam').value) || 0;

    if (sisaPokok > 0 && nominalBaru > 0) {
        const totalPokok = sisaPokok + nominalBaru;
        const jasaBaru = nominalBaru * 0.005;
        const totalJasa = jasaBaru + jasaLama;

        document.getElementById('topupSimulasi').style.display = 'block';
        document.getElementById('simTotalPokok').textContent = formatRp(totalPokok);
        document.getElementById('simJasaBaru').textContent = formatRp(jasaBaru);
        document.getElementById('simJasaLama').textContent = formatRp(jasaLama);
        document.getElementById('simTotalJasa').textContent = formatRp(totalJasa);
    } else {
        document.getElementById('topupSimulasi').style.display = 'none';
    }
}

// Logic for Modal Edit Pinjaman & Angsuran
document.addEventListener('DOMContentLoaded', function() {
    function formatRupiah(angka) {
        return parseInt(angka, 10).toLocaleString('id-ID');
    }

    const modalEditP = new bootstrap.Modal(document.getElementById('modalEditPinjaman'));
    document.querySelectorAll('.btn-edit-pinjaman').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editPinjamanNama').value = this.dataset.nama;
            document.getElementById('editPinjamanTampilJumlah').value = formatRupiah(this.dataset.jumlah);
            document.getElementById('realEditPinjamanJumlah').value = this.dataset.jumlah;
            document.getElementById('editPinjamanLama').value = this.dataset.lama;
            document.getElementById('editPinjamanTanggal').value = this.dataset.tanggal;
            document.getElementById('formEditPinjaman').action = "{{ url('pinjaman') }}/" + this.dataset.id;
            modalEditP.show();
        });
    });

    const modalEditA = new bootstrap.Modal(document.getElementById('modalEditAngsuran'));
    document.querySelectorAll('.btn-edit-angsuran').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editAngsuranNama').value = this.dataset.nama;
            document.getElementById('editAngsuranTampilJumlah').value = formatRupiah(this.dataset.jumlah);
            document.getElementById('realEditAngsuranJumlah').value = this.dataset.jumlah;
            document.getElementById('editAngsuranWaktu').value = this.dataset.waktu;
            document.getElementById('formEditAngsuran').action = "{{ url('pinjaman/angsuran') }}/" + this.dataset.id;
            
            // Set initial Jasa & Pokok for Edit Modal
            // We'll calculate default but user can change
            const nominal = parseInt(this.dataset.jumlah);
            const jasa = Math.round(nominal * 0.05); // conservative default or 0.5%? 
            // Better to pull from data attributes
            const jasaExist = this.dataset.jasa || (nominal * 0.005); 
            const pokokExist = this.dataset.pokok || (nominal - jasaExist);

            setManualRp('editTampilJasa', 'realEditBungaJasa', jasaExist);
            setManualRp('editTampilPokok', 'realEditPokokAngsuran', pokokExist);

            modalEditA.show();
        });
    });
});

function hitungEditPecahan() {
    const nominal = parseInt(document.getElementById('realEditAngsuranJumlah').value) || 0;
    const jasa = nominal * 0.005; 
    let pokok = nominal - jasa;
    if(pokok < 0) pokok = 0;
    
    setManualRp('editTampilJasa', 'realEditBungaJasa', jasa);
    setManualRp('editTampilPokok', 'realEditPokokAngsuran', pokok);
}

function syncEditManual(type) {
    const jasa = parseInt(document.getElementById('realEditBungaJasa').value) || 0;
    const pokok = parseInt(document.getElementById('realEditPokokAngsuran').value) || 0;
    const nominal = jasa + pokok;
    
    const elRealNominal = document.getElementById('realEditAngsuranJumlah');
    if (elRealNominal) elRealNominal.value = nominal;
    
    const visibleInput = document.getElementById('editAngsuranTampilJumlah');
    if (visibleInput) {
        visibleInput.value = nominal > 0 ? parseInt(nominal, 10).toLocaleString('id-ID') : '';
    }

    const elRealJasa = document.getElementById('realEditBungaJasa');
    if (elRealJasa) elRealJasa.value = jasa;

    const elRealPokok = document.getElementById('realEditPokokAngsuran');
    if(elRealPokok) elRealPokok.value = pokok;
}

// Hitung pecahan angsuran (support jasa berlapis)
function hitungPecahan(id, pinjamanAwal, jasaLamaVal, sisaPinjaman) {
    const rawVal = document.getElementById('realNominalAngsuran' + id).value;
    const nominal = parseInt(rawVal, 10) || 0;

    const jasaBaru = pinjamanAwal * 0.005;
    const jasaLama = jasaLamaVal || 0;
    const totalJasa = jasaBaru + jasaLama;
    let pokok = nominal - totalJasa;
    if (pokok < 0) pokok = 0;
    
    if (sisaPinjaman !== undefined && sisaPinjaman !== null && pokok > sisaPinjaman) {
        pokok = sisaPinjaman;
    }

    // Update internal real inputs
    const elRealJasa = document.getElementById('realBungaJasa' + id);
    const elRealPokok = document.getElementById('realPokokAngsuran' + id);
    if(elRealJasa) elRealJasa.value = totalJasa;
    if(elRealPokok) elRealPokok.value = pokok;

    // Update display & individual real inputs
    if (jasaLama > 0) {
        setManualRp('tampilJasaBaru' + id, 'realJasaBaru' + id, jasaBaru);
        setManualRp('tampilJasaLama' + id, 'realJasaLama' + id, jasaLama);
    } else {
        setManualRp('tampilJasa' + id, 'realBungaJasa' + id, totalJasa);
    }
    setManualRp('tampilPokok' + id, 'realPokokAngsuran' + id, pokok);
}

function setManualRp(displayId, realId, val) {
    const elD = document.getElementById(displayId);
    const elR = document.getElementById(realId);
    if(elD) elD.value = Math.round(val).toLocaleString('id-ID');
    if(elR) elR.value = Math.round(val);
}

function hitungManualJasa(id, isTopup) {
    let totalJasa = 0;
    
    if(isTopup) {
        const jBaru = parseInt(document.getElementById('realJasaBaru' + id).value) || 0;
        const jLama = parseInt(document.getElementById('realJasaLama' + id).value) || 0;
        totalJasa = jBaru + jLama;
    } else {
        totalJasa = parseInt(document.getElementById('realBungaJasa' + id).value) || 0;
    }
    
    const pokok = parseInt(document.getElementById('realPokokAngsuran' + id).value) || 0;
    const nominal = totalJasa + pokok;
    
    const elRealNominal = document.getElementById('realNominalAngsuran' + id);
    if (elRealNominal) elRealNominal.value = nominal;
    
    const visibleInput = document.querySelector(`input[data-target="realNominalAngsuran${id}"]`);
    if (visibleInput) {
        visibleInput.value = nominal > 0 ? parseInt(nominal, 10).toLocaleString('id-ID') : '';
    }
    
    const elTotalJasa = document.getElementById('realBungaJasa' + id);
    if(elTotalJasa) elTotalJasa.value = totalJasa;

    const elRealPokok = document.getElementById('realPokokAngsuran' + id);
    if(elRealPokok) elRealPokok.value = pokok;
}

function hitungManualPokok(id, isTopup) {
    const pokok = parseInt(document.getElementById('realPokokAngsuran' + id).value) || 0;
    let totalJasa = 0;
    
    if(isTopup) {
        const jBaru = parseInt(document.getElementById('realJasaBaru' + id).value) || 0;
        const jLama = parseInt(document.getElementById('realJasaLama' + id).value) || 0;
        totalJasa = jBaru + jLama;
    } else {
        totalJasa = parseInt(document.getElementById('realBungaJasa' + id).value) || 0;
    }
    
    const nominal = totalJasa + pokok;
    
    const elRealNominal = document.getElementById('realNominalAngsuran' + id);
    if (elRealNominal) elRealNominal.value = nominal;
    
    const visibleInput = document.querySelector(`input[data-target="realNominalAngsuran${id}"]`);
    if (visibleInput) {
        visibleInput.value = nominal > 0 ? parseInt(nominal, 10).toLocaleString('id-ID') : '';
    }

    const elRealPokok = document.getElementById('realPokokAngsuran' + id);
    if(elRealPokok) elRealPokok.value = pokok;

    const elTotalJasa = document.getElementById('realBungaJasa' + id);
    if(elTotalJasa) elTotalJasa.value = totalJasa;
}

// Logic for manual formatting in the new fields
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('format-rupiah-manual')) {
        let val = e.target.value.replace(/[^0-9]/g, '');
        const targetId = e.target.getAttribute('data-target') || e.target.getAttribute('data-real');
        const hiddenInput = document.getElementById(targetId);
        if(hiddenInput) hiddenInput.value = val;
        
        if(val) {
            e.target.value = parseInt(val, 10).toLocaleString('id-ID');
        } else {
            e.target.value = '';
        }
    }
});
</script>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if(document.getElementById('selectGuru')) {
            var tomSelect = new TomSelect("#selectGuru", {
                create: false,
                sortField: {
                    field: "text",
                    direction: "asc"
                },
                onChange: function(value) {
                    // Trigger cekTopup when Tom Select changes
                    var selectEl = document.getElementById('selectGuru');
                    cekTopup(selectEl);
                }
            });
        }
    });
</script>
@endpush

@endsection
