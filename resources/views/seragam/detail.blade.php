@extends('layouts.app')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- Header with breadcrumb --}}
<div class="row mb-3 align-items-center">
    <div class="col-md-5">
        <div class="mb-1">
            <a href="{{ route('seragam.index') }}" class="text-decoration-none text-muted" style="font-size: 12px;">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar Tahun
            </a>
        </div>
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">
            <i class="fa-solid fa-shirt me-2"></i>Seragam {{ $setting->tahun_pelajaran }}
        </h4>
        <div class="text-muted" style="font-size: 12px;">
            Paket: <b>Rp {{ number_format($setting->harga_paket, 0, ',', '.') }}</b> |
            Jenis: <b>{{ count($jenisList) }}</b> seragam
        </div>
    </div>
    <div class="col-md-7">
        <div class="d-flex justify-content-end align-items-center flex-wrap gap-2">
            <a href="{{ route('seragam.export', $setting->id) }}" class="btn btn-success fw-bold px-3" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-file-excel me-1"></i> Export Excel
            </a>
            <a href="{{ route('seragam.export_pdf', array_merge(['settingId' => $setting->id], request()->query())) }}" class="btn btn-danger fw-bold px-3" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
            </a>
            <button type="button" class="btn btn-secondary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalRekapKeuangan" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-receipt me-1"></i> Laporan Keuangan
            </button>
            <button type="button" class="btn btn-outline-primary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalImport" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-file-import me-1"></i> Import Data
            </button>
            <button type="button" class="btn btn-warning fw-bold px-3 text-white" data-bs-toggle="modal" data-bs-target="#modalPengaturanJalur" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-gear me-1"></i> Pengaturan Jalur
            </button>
            <button type="button" class="btn btn-primary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTambah" style="border-radius: 8px; font-size: 13px;">
                <i class="fa-solid fa-plus me-1"></i> Tambah Siswa
            </button>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="font-size: 13px;">
    <i class="fa-solid fa-check-circle me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Filter & Rekap Row --}}
<div class="row mb-3">
    <div class="col-md-12">
        <form action="{{ route('seragam.detail', $setting->id) }}" method="GET" class="card shadow-sm border-0 rounded-3 p-3 mb-0">
            <div class="row align-items-end g-2">
                <div class="col-md-1 col-6">
                    <label style="font-size: 11px; font-weight: bold;">Tampilkan</label>
                    <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10 data</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50 data</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100 data</option>
                        <option value="1000" {{ $perPage == 1000 ? 'selected' : '' }}>Semua</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label style="font-size: 11px; font-weight: bold;">Filter Kelas</label>
                    <select name="filter_kelas" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua --</option>
                        <option value="belum_ada" {{ $filterKelas == 'belum_ada' ? 'selected' : '' }}>Belum Ada</option>
                        @foreach($kelasList as $vk)
                            <option value="{{ $vk }}" {{ $filterKelas == $vk ? 'selected' : '' }}>{{ $vk }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label style="font-size: 11px; font-weight: bold;">Filter Jalur</label>
                    <select name="filter_jalur" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua --</option>
                        <option value="belum_ada" {{ $filterJalur == 'belum_ada' ? 'selected' : '' }}>Belum Ada</option>
                        @foreach($jalurList as $vj)
                            <option value="{{ $vj }}" {{ $filterJalur == $vj ? 'selected' : '' }}>{{ $vj }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label style="font-size: 11px; font-weight: bold;">Status</label>
                    <select name="filter_status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua --</option>
                        <option value="lunas" {{ $filterStatus == 'lunas' ? 'selected' : '' }}>LUNAS</option>
                        <option value="hutang" {{ $filterStatus == 'hutang' ? 'selected' : '' }}>HUTANG</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label style="font-size: 11px; font-weight: bold;">Urutkan</label>
                    <select name="sort_by" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="nama_siswa" {{ $sortBy == 'nama_siswa' ? 'selected' : '' }}>Nama Siswa</option>
                        <option value="jalur_masuk" {{ $sortBy == 'jalur_masuk' ? 'selected' : '' }}>Jalur Masuk</option>
                        <option value="kelas" {{ $sortBy == 'kelas' ? 'selected' : '' }}>Kelas</option>
                    </select>
                </div>
                <div class="col-md-3 col-12">
                    <label style="font-size: 11px; font-weight: bold;">Cari Nama/SMP</label>
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Cari..." value="{{ $search }}">
                        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i></button>
                        @if($search || $filterKelas || $filterStatus || $filterJalur || $sortBy !== 'nama_siswa')
                            <a href="{{ route('seragam.detail', $setting->id) }}" class="btn btn-light border"><i class="fa fa-times"></i></a>
                        @endif
                    </div>
                </div>
                {{-- Rekap Cards --}}
                <div class="col-md-12 mt-2">
                    <div class="row g-2">
                        <div class="col-md col-4">
                            <div class="bg-info bg-opacity-10 text-info p-2 rounded text-center border border-info" style="font-size: 10px; height: 100%;">
                                <div class="fw-bold" style="font-size: 13px;">{{ $totalSiswa }}</div>
                                <div class="fw-bold">TOTAL SISWA</div>
                            </div>
                        </div>
                        <div class="col-md col-4">
                            <div class="bg-success bg-opacity-10 text-success p-2 rounded text-center border border-success" style="font-size: 10px; height: 100%;">
                                <div class="fw-bold" style="font-size: 13px;">Rp {{ number_format($totalDanaMasuk, 0, ',', '.') }}</div>
                                <div class="fw-bold">DANA MASUK</div>
                            </div>
                        </div>
                        <div class="col-md col-4">
                            <div class="bg-danger bg-opacity-10 text-danger p-2 rounded text-center border border-danger" style="font-size: 10px; height: 100%;">
                                <div class="fw-bold" style="font-size: 13px;">Rp {{ number_format($totalHutang, 0, ',', '.') }}</div>
                                <div class="fw-bold">HUTANG</div>
                            </div>
                        </div>
                        <div class="col-md col-6">
                            <div class="bg-primary bg-opacity-10 text-primary p-2 rounded text-center border border-primary" style="font-size: 10px; height: 100%;">
                                <div class="fw-bold" style="font-size: 13px;">{{ $totalLunas }}</div>
                                <div class="fw-bold">LUNAS</div>
                            </div>
                        </div>
                        <div class="col-md col-6">
                            <div class="bg-warning bg-opacity-10 text-dark p-2 rounded text-center border border-warning" style="font-size: 10px; height: 100%;">
                                <div class="fw-bold" style="font-size: 13px;">{{ $totalBelumLunas }}</div>
                                <div class="fw-bold">BELUM</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="alert-container" class="position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 1055; display: none;">
    <div class="alert alert-success shadow-sm py-2 px-4 rounded-pill" role="alert" style="font-size: 13px; font-weight: bold;">
        <i class="fa-solid fa-check-circle me-1"></i> Tersimpan otomatis
    </div>
</div>


{{-- Main Table --}}
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 70vh; overflow-y: auto;">
            <table class="table table-bordered table-hover align-middle mb-0 seragam-table">
                <thead class="table-light text-center sticky-top" style="z-index: 10;">
                    <tr>
                        <th width="35px" rowspan="2" class="align-middle border-end" style="font-size:11px;">NO</th>
                        <th rowspan="2" class="align-middle border-end" style="font-size:11px; min-width:140px;">NAMA SISWA</th>
                        <th rowspan="2" class="align-middle border-end" style="font-size:11px; min-width:100px;">ASAL SMP / JALUR</th>
                        <th width="75px" rowspan="2" class="align-middle border-end" style="font-size:11px;">KELAS & L/P</th>
                        <th colspan="{{ count($jenisList) }}" class="border-end" style="font-size:11px; background-color: #e7f1ff;">PENGAMBILAN & UKURAN SERAGAM</th>
                        <th width="65px" rowspan="2" class="align-middle border-end" style="font-size:11px;">PAKET?</th>
                        <th rowspan="2" class="align-middle border-end" style="font-size:11px; min-width:130px; background-color: #fff3cd;">PEMBAYARAN</th>
                        <th width="70px" rowspan="2" class="align-middle" style="font-size:11px;">STATUS</th>
                    </tr>
                    <tr class="text-primary" style="font-size: 10px; background-color: #e7f1ff;">
                        @foreach($jenisList as $jenis)
                        <th class="seragam-col-header">
                            <div class="text-truncate" title="{{ $jenis }}" style="max-width: 35px; margin: 0 auto;">{{ $jenis }}</div>
                        </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($seragams as $index => $s)
                    @php
                        $targetTagihan = $s->getTargetTagihan();
                        $totalBayar = $s->totalTerbayar();
                        $sisaHutang = $s->getSisaHutang();
                        $isLunas = $s->isLunas();
                    @endphp
                    <tr id="row-{{ $s->id }}" class="{{ $isLunas ? 'table-success' : '' }}">
                        <td class="text-center border-end fw-bold" style="font-size:11px;">{{ $seragams->firstItem() + $index }}</td>
                        <td class="border-end" style="font-size:12px;">
                            <input type="text" class="form-control form-control-sm inline-update fw-bold mb-1" data-id="{{ $s->id }}" data-field="nama_siswa" value="{{ $s->nama_siswa }}" placeholder="Nama Siswa" style="font-size: 12px; padding: 2px 4px;">
                            @if($s->is_pesan_online)
                                <div class="badge bg-warning text-dark mb-1 d-block" style="font-size: 8px; width: max-content;" title="Menyetujui pesanan online tgl {{ $s->pemesanan_online_at ? \Carbon\Carbon::parse($s->pemesanan_online_at)->format('d M Y') : '' }}">
                                    <i class="fa-solid fa-globe"></i> Pesan Online
                                </div>
                            @endif
                            <input type="text" class="form-control form-control-sm inline-update mt-1" data-id="{{ $s->id }}" data-field="nisn" value="{{ $s->nisn }}" placeholder="NISN" style="font-size: 9px; padding: 1px 4px; max-width: 110px;">
                            <div class="mt-1">
                                <form action="{{ route('seragam.destroy', $s->id) }}" method="POST" onsubmit="return confirm('Hapus siswa ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-link text-danger p-0 m-0 text-decoration-none" style="font-size: 10px;">Hapus</button>
                                </form>
                            </div>
                        </td>
                        <td class="border-end" style="font-size:11px;">
                            <input type="text" class="form-control form-control-sm inline-update mb-1" data-id="{{ $s->id }}" data-field="asal_smp" value="{{ $s->asal_smp }}" placeholder="Asal SMP" style="font-size: 10px; padding: 2px 4px;">
                            <input type="text" class="form-control form-control-sm inline-update" data-id="{{ $s->id }}" data-field="jalur_masuk" value="{{ $s->jalur_masuk }}" placeholder="Jalur" style="font-size: 10px; padding: 2px 4px;">
                        </td>
                        <td class="border-end p-1">
                            <select class="form-select form-select-sm mb-1 inline-update text-center" data-id="{{ $s->id }}" data-field="jenis_kelamin" style="font-size: 10px; padding: 2px 12px 2px 4px;">
                                <option value="" {{ !$s->jenis_kelamin ? 'selected' : '' }}>-</option>
                                <option value="L" {{ $s->jenis_kelamin == 'L' ? 'selected' : '' }}>L</option>
                                <option value="P" {{ $s->jenis_kelamin == 'P' ? 'selected' : '' }}>P</option>
                            </select>
                            <input type="text" class="form-control form-control-sm text-center inline-update" data-id="{{ $s->id }}" data-field="kelas" value="{{ $s->kelas }}" placeholder="Kelas" style="font-size: 10px; padding: 2px;">
                        </td>

                        {{-- Dynamic Seragam Columns --}}
                        @foreach($jenisList as $jenis)
                        @php
                            $detail = $s->getSeragamDetail($jenis);
                        @endphp
                        <td class="text-center p-0 seragam-col" style="{{ ($detail['status'] ?? false) ? 'background-color: rgba(25, 135, 84, 0.1);' : '' }}">
                            <div class="d-flex flex-column align-items-center py-1">
                                <input type="text" class="form-control form-control-sm text-center mb-1 inline-update-seragam seragam-size-input" placeholder="Sz"
                                    data-id="{{ $s->id }}" data-field="ukuran__{{ $jenis }}" value="{{ $detail['ukuran'] ?? '' }}">
                                <div class="form-check m-0 p-0 d-flex justify-content-center align-items-center">
                                    <input class="form-check-input m-0 inline-update-seragam-check" type="checkbox" 
                                        data-id="{{ $s->id }}" data-field="status__{{ $jenis }}" 
                                        {{ ($detail['status'] ?? false) ? 'checked' : '' }} title="Dibagikan?">
                                </div>
                            </div>
                        </td>
                        @endforeach

                        {{-- Paket toggle --}}
                        <td class="text-center border-end p-1" id="paket-cell-{{ $s->id }}">
                            <div class="form-check form-switch m-0 p-0 d-flex justify-content-center">
                                <input class="form-check-input m-0 inline-update-check-paket" type="checkbox" style="width: 36px; height: 18px;"
                                    data-id="{{ $s->id }}" data-field="beli_paket" 
                                    {{ $s->beli_paket ? 'checked' : '' }} title="Beli Paket?">
                            </div>
                            <div class="paket-label fw-bold mt-1 label-paket-{{ $s->id }}" style="font-size: 9px; {{ $s->beli_paket ? 'color: #0d6efd;' : 'color: #aaa;' }}">
                                {{ $s->beli_paket ? 'PAKET' : 'SATUAN' }}
                            </div>
                            <div class="wrapper-satuan-{{ $s->id }} {{ $s->beli_paket ? 'd-none' : '' }}">
                                <input type="text" class="form-control form-control-sm text-center inline-update-tagihan mt-1" 
                                    data-id="{{ $s->id }}" data-field="total_tagihan_manual"
                                    value="{{ $s->total_tagihan_manual > 0 ? number_format($s->total_tagihan_manual, 0, ',', '.') : '' }}"
                                    placeholder="Tagihan" style="font-size: 9px; padding: 1px 2px; width: 60px; margin: 0 auto;">
                            </div>
                        </td>

                        {{-- Pembayaran --}}
                        <td class="border-end bg-warning bg-opacity-10 align-middle p-1" id="bayar-cell-{{ $s->id }}">
                            <div class="text-center mb-1">
                                <div class="target-label-{{ $s->id }}" style="font-size: 9px; color: #666; {{ $targetTagihan > 0 ? '' : 'display:none;' }}">Target: Rp {{ number_format($targetTagihan, 0, ',', '.') }}</div>
                                <div class="fw-bold text-success" style="font-size: 12px;">Rp {{ number_format($totalBayar, 0, ',', '.') }}</div>
                                <div class="sisa-label-{{ $s->id }} fw-bold {{ $isLunas ? 'text-success' : 'text-danger' }}" style="font-size: 10px; {{ $targetTagihan > 0 ? '' : 'display:none;' }}">
                                    {{ $isLunas ? '✓ LUNAS' : 'Sisa: Rp ' . number_format($sisaHutang, 0, ',', '.') }}
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-0 p-1 w-100 mb-1" style="font-size: 9px; font-weight: bold;" onclick="openBayar({{ $s->id }}, '{{ addslashes($s->nama_siswa) }}')">
                                + Cicilan
                            </button>
                            <button type="button" class="btn btn-link text-decoration-none p-0 m-0 w-100" style="font-size: 9px;" onclick="openHistori({{ $s->id }}, '{{ addslashes($s->nama_siswa) }}')">
                                Histori
                            </button>
                        </td>

                        {{-- Status --}}
                        <td class="text-center align-middle p-1">
                            <div class="status-wrapper-{{ $s->id }}">
                                @if($targetTagihan > 0)
                                <div class="fw-bold" style="font-size: 11px; {{ $isLunas ? 'color: green;' : 'color: red;' }}">
                                    {{ $isLunas ? 'LUNAS' : 'HUTANG' }}
                                </div>
                                @if(!$isLunas && $sisaHutang > 0)
                                <div class="text-danger fw-bold" style="font-size: 9px;">
                                    Rp {{ number_format($sisaHutang, 0, ',', '.') }}
                                </div>
                                @endif
                                @else
                                <div class="text-muted" style="font-size: 10px;">-</div>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ 5 + count($jenisList) + 3 }}" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-inbox" style="font-size: 32px;"></i>
                            <div class="mt-2 fw-bold">Belum ada data siswa di tahun ini.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($seragams->total() > 0)
        <div class="p-3 d-flex justify-content-between align-items-center mt-0 border-top bg-light">
            <div class="text-muted" style="font-size: 13px;">
                Menampilkan {{ $seragams->firstItem() ?? 0 }} - {{ $seragams->lastItem() ?? 0 }} dari {{ $seragams->total() }} data
            </div>
            <div>
                {{ $seragams->links('pagination::bootstrap-5') }}
            </div>
        </div>
        @endif
    </div>
</div>

{{-- Modal Rekap Keuangan --}}
<div class="modal fade" id="modalRekapKeuangan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('seragam.rekap_keuangan_pdf', $setting->id) }}" method="GET" target="_blank">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Cetak Laporan Rekapitulasi Keuangan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Pilih Periode</label>
                        <select name="period" id="rekap_period" class="form-select" onchange="toggleCustomDates(this.value)">
                            <option value="today">Hari Ini</option>
                            <option value="this_week">Minggu Ini</option>
                            <option value="this_month">Bulan Ini</option>
                            <option value="this_year">Tahun Ini</option>
                            <option value="custom">Kustom Tanggal</option>
                        </select>
                    </div>
                    <div id="custom_date_inputs" class="row g-2 d-none">
                        <div class="col-6">
                            <label class="form-label fw-bold">Dari Tanggal</label>
                            <input type="date" name="start_date" id="rekap_start_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Sampai Tanggal</label>
                            <input type="date" name="end_date" id="rekap_end_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal" style="border-radius: 8px;">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4" style="border-radius: 8px;">
                        <i class="fa-solid fa-print me-1"></i> Cetak PDF
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Import Excel --}}
<div class="modal fade" id="modalImport" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('seragam.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="setting_id" value="{{ $setting->id }}">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Import Data Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        Kolom di excel harus berurutan:<br>
                        <b>NO | NISN | NAMA SISWA | ASAL SMP | JALUR MASUK</b><br>
                        <div class="mt-2 text-end">
                            <a href="{{ route('seragam.template') }}" class="btn btn-sm btn-light fw-bold" style="font-size: 11px;">
                                <i class="fa-solid fa-download me-1"></i> Download Template CSV
                            </a>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">File Excel / CSV</label>
                        <input type="file" class="form-control" name="file" required accept=".xlsx,.xls,.csv">
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-success px-4 fw-bold">Import Data</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Manual --}}
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('seragam.store') }}" method="POST">
            @csrf
            <input type="hidden" name="setting_id" value="{{ $setting->id }}">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Siswa Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">NISN</label>
                        <input type="text" class="form-control" name="nisn" placeholder="Nomor Induk Siswa Nasional">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nama Lengkap Siswa</label>
                        <input type="text" class="form-control" name="nama_siswa" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Asal SMP</label>
                        <input type="text" class="form-control" name="asal_smp">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jalur Masuk</label>
                        <select name="jalur_masuk" class="form-select">
                            <option value="">- Pilih Jalur -</option>
                            @foreach($listJalur as $jl)
                                <option value="{{ $jl }}">{{ $jl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Tambah Data</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Input Cicilan --}}
<div class="modal fade" id="modalBayar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('seragam.bayar') }}" method="POST">
            @csrf
            <input type="hidden" name="penjualan_seragam_id" id="bayar_id">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Input Pembayaran Cicilan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 text-center">
                        <div class="text-muted" style="font-size: 13px;">Siswa:</div>
                        <div class="h5 fw-bold text-primary" id="bayar_nama"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Tanggal Pembayaran</label>
                        <input type="date" class="form-control" name="tanggal_bayar" id="bayar_tanggal" required>
                        <div class="form-text" style="font-size: 11px;">Default hari ini. Bisa diubah manual jika perlu menginput pembayaran yang lalu.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal Bayar (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalBayar" required>
                        <input type="hidden" name="jumlah_bayar" id="realNominalBayar" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Keterangan / Catatan</label>
                        <input type="text" class="form-control" name="keterangan" placeholder="Contoh: DP Awal / Pelunasan ...">
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-success px-4 fw-bold">Simpan Pembayaran</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Histori --}}
<div class="modal fade" id="modalHistori" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Histori Pembayaran Seragam</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 text-center">
                    <div class="text-muted" style="font-size: 13px;">Siswa:</div>
                    <div class="h6 fw-bold text-primary" id="histori_nama"></div>
                </div>
                
                {{-- Summary --}}
                <div class="row g-2 mb-3" id="histori_summary">
                    <div class="col-4">
                        <div class="bg-light rounded p-2 text-center">
                            <div class="fw-bold" id="histori_target" style="font-size: 14px; color: var(--smancir-blue);">-</div>
                            <div class="text-muted" style="font-size: 10px; font-weight: 600;">TARGET TAGIHAN</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-success bg-opacity-10 rounded p-2 text-center">
                            <div class="fw-bold text-success" id="histori_total" style="font-size: 14px;">Rp 0</div>
                            <div class="text-muted" style="font-size: 10px; font-weight: 600;">TOTAL BAYAR</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-danger bg-opacity-10 rounded p-2 text-center">
                            <div class="fw-bold text-danger" id="histori_sisa" style="font-size: 14px;">-</div>
                            <div class="text-muted" style="font-size: 10px; font-weight: 600;">SISA HUTANG</div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light text-center" style="font-size: 12px;">
                            <tr>
                                <th width="15%">TGL BAYAR</th>
                                <th width="15%">WAKTU INPUT</th>
                                <th width="20%">NOMINAL</th>
                                <th>KETERANGAN</th>
                                <th width="10%">STATUS</th>
                                <th width="15%">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="histori_body" style="font-size: 12px;">
                        </tbody>
                    </table>
                </div>
                <div class="text-center mt-2">
                    <span class="badge bg-success bg-opacity-10 text-success p-2 fw-bold" id="histori_status" style="font-size: 13px;"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentPenjualanId = null;

document.addEventListener('DOMContentLoaded', function() {
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Set default date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('bayar_tanggal').value = today;

    // Format Rupiah inputs
    document.querySelectorAll('.format-rupiah').forEach(input => {
        const hiddenInput = document.getElementById(input.getAttribute('data-target'));
        input.addEventListener('input', function() {
            let val = this.value.replace(/[^0-9]/g, '');
            hiddenInput.value = val;
            if(val) this.value = parseInt(val, 10).toLocaleString('id-ID');
            else this.value = '';
        });
    });

    function showSavedAlert() {
        const alertBox = document.getElementById('alert-container');
        alertBox.style.display = 'block';
        setTimeout(() => alertBox.style.display = 'none', 1500);
    }

    function sendInlineUpdate(id, field, value, callback) {
        fetch('{{ route("seragam.update_inline") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ id: id, field: field, value: value })
        }).then(r => r.json())
          .then(data => {
              if(data.success) {
                  showSavedAlert();
                  if(callback) callback(data);
              }
          });
    }

    // Standard field inline updates (kelas, jenis_kelamin)
    document.querySelectorAll('.inline-update').forEach(el => {
        el.addEventListener('change', function() {
            sendInlineUpdate(this.dataset.id, this.dataset.field, this.value);
        });
    });

    // Unified UI Update function
    window.updateRowUI = function(data) {
        if (!data.id) return;
        
        const id = data.id;

        // Update Paket Switch and Label
        const switchInput = document.querySelector('.inline-update-check-paket[data-id="'+id+'"]');
        const paketLabel = document.querySelector('.label-paket-' + id);
        const satuanWrapper = document.querySelector('.wrapper-satuan-' + id);
        
        if (switchInput && data.beli_paket !== undefined) {
            switchInput.checked = data.beli_paket;
            if (paketLabel) {
                paketLabel.textContent = data.beli_paket ? 'PAKET' : 'SATUAN';
                paketLabel.style.color = data.beli_paket ? '#0d6efd' : '#aaa';
            }
            if (satuanWrapper) {
                if (data.beli_paket) satuanWrapper.classList.add('d-none');
                else satuanWrapper.classList.remove('d-none');
            }
        }

        // Update Financial Labels
        const targetLabel = document.querySelector('.target-label-' + id);
        const sisaLabel = document.querySelector('.sisa-label-' + id);
        const statusWrapper = document.querySelector('.status-wrapper-' + id);
        
        if (data.target !== undefined) {
            let fmtTarget = 'Target: Rp ' + parseInt(data.target).toLocaleString('id-ID');
            let fmtSisa = data.is_lunas ? '✓ LUNAS' : 'Sisa: Rp ' + parseInt(data.sisa_hutang).toLocaleString('id-ID');
            
            if(targetLabel) {
                targetLabel.textContent = fmtTarget;
                targetLabel.style.display = data.target > 0 ? 'block' : 'none';
            }
            if(sisaLabel) {
                sisaLabel.textContent = fmtSisa;
                sisaLabel.className = 'sisa-label-' + id + ' fw-bold ' + (data.is_lunas ? 'text-success' : 'text-danger');
                sisaLabel.style.display = data.target > 0 ? 'block' : 'none';
            }

            if(statusWrapper) {
                if(data.target > 0) {
                    let statusHtml = `
                        <div class="fw-bold" style="font-size: 11px; color: ${data.is_lunas ? 'green' : 'red'};">
                            ${data.is_lunas ? 'LUNAS' : 'HUTANG'}
                        </div>
                    `;
                    if(!data.is_lunas && data.sisa_hutang > 0) {
                        statusHtml += `
                            <div class="text-danger fw-bold" style="font-size: 9px;">
                                Rp ${parseInt(data.sisa_hutang).toLocaleString('id-ID')}
                            </div>
                        `;
                    }
                    statusWrapper.innerHTML = statusHtml;
                } else {
                    statusWrapper.innerHTML = '<div class="text-muted" style="font-size: 10px;">-</div>';
                }
            }
        }
    }

    // Seragam detail inline updates (ukuran)
    document.querySelectorAll('.inline-update-seragam').forEach(el => {
        el.addEventListener('change', function() {
            sendInlineUpdate(this.dataset.id, this.dataset.field, this.value);
        });
    });

    // Seragam detail checkbox (status dibagikan)
    document.querySelectorAll('.inline-update-seragam-check').forEach(el => {
        el.addEventListener('change', function() {
            let value = this.checked ? 1 : 0;
            let parentTd = this.closest('td');
            sendInlineUpdate(this.dataset.id, this.dataset.field, value, function(data) {
                parentTd.style.backgroundColor = value ? 'rgba(25, 135, 84, 0.1)' : 'transparent';
                updateRowUI(data);
            });
        });
    });

    // Paket toggle
    document.querySelectorAll('.inline-update-check-paket').forEach(el => {
        el.addEventListener('change', function() {
            let value = this.checked ? 1 : 0;
            sendInlineUpdate(this.dataset.id, 'beli_paket', value, function(data) {
                updateRowUI(data);
            });
        });
    });

    // Tagihan manual (for satuan)
    document.querySelectorAll('.inline-update-tagihan').forEach(el => {
        // Format while typing
        el.addEventListener('input', function() {
            let val = this.value.replace(/[^0-9]/g, '');
            if(val) this.value = parseInt(val, 10).toLocaleString('id-ID');
            else this.value = '';
        });

        // Save on change
        el.addEventListener('change', function() {
            let rawVal = this.value.replace(/[^0-9]/g, '');
            sendInlineUpdate(this.dataset.id, 'total_tagihan_manual', rawVal, function(data) {
                updateRowUI(data);
            });
        });
    });
});

function openBayar(id, nama) {
    document.getElementById('bayar_id').value = id;
    document.getElementById('bayar_nama').innerText = nama;
    // Reset date to today
    document.getElementById('bayar_tanggal').value = new Date().toISOString().split('T')[0];
    new bootstrap.Modal(document.getElementById('modalBayar')).show();
}

function fmtRupiah(num) {
    return 'Rp ' + parseInt(num, 10).toLocaleString('id-ID');
}

function openHistori(id, nama) {
    currentPenjualanId = id;
    document.getElementById('histori_nama').innerText = nama;
    refreshHistori(id);
    new bootstrap.Modal(document.getElementById('modalHistori')).show();
}

function refreshHistori(id) {
    const body = document.getElementById('histori_body');
    body.innerHTML = '<tr><td colspan="5" class="text-center">Memuat...</td></tr>';
    
    fetch('/seragam/histori/' + id)
        .then(r => r.json())
        .then(data => {
            body.innerHTML = '';
            let payments = data.pembayarans || [];
            let meta = data.meta || {};

            // Set summary
            document.getElementById('histori_target').innerText = meta.target > 0 ? fmtRupiah(meta.target) : '-';
            document.getElementById('histori_total').innerText = fmtRupiah(meta.total_bayar);
            document.getElementById('histori_sisa').innerText = meta.target > 0 ? fmtRupiah(meta.sisa_hutang) : '-';
            
            let statusEl = document.getElementById('histori_status');
            if (meta.target > 0) {
                if (meta.is_lunas) {
                    statusEl.className = 'badge bg-success p-2 fw-bold';
                    statusEl.style.fontSize = '13px';
                    statusEl.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> LUNAS';
                } else {
                    statusEl.className = 'badge bg-danger p-2 fw-bold';
                    statusEl.style.fontSize = '13px';
                    statusEl.innerHTML = '<i class="fa-solid fa-clock me-1"></i> BELUM LUNAS - Sisa: ' + fmtRupiah(meta.sisa_hutang);
                }
            } else {
                statusEl.className = 'badge bg-secondary p-2 fw-bold';
                statusEl.style.fontSize = '13px';
                statusEl.innerText = meta.beli_paket ? 'PAKET' : 'SATUAN - Tagihan belum diset';
            }

            // Sync main UI background row
            const dataToUpdate = {
                id: id,
                target: meta.target,
                is_lunas: meta.is_lunas,
                sisa_hutang: meta.sisa_hutang,
                total_terbayar: meta.total_bayar
            };
            if(window.updateRowUI) window.updateRowUI(dataToUpdate);

            if(payments.length === 0) {
                body.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Belum ada cicilan</td></tr>';
            } else {
                payments.forEach(item => {
                    body.innerHTML += `
                        <tr id="payment-row-${item.id}">
                            <td class="text-center align-middle">${item.tanggal_format}</td>
                            <td class="text-center text-muted align-middle" style="font-size:10px;">${item.waktu_format}</td>
                            <td class="text-end fw-bold text-success align-middle">${item.jumlah_format}</td>
                            <td class="align-middle">${item.keterangan || '-'}</td>
                            <td class="text-center align-middle">${item.status_badge || '-'}</td>
                            <td class="text-center align-middle">
                                <div class="btn-group btn-group-sm shadow-sm">
                                    <a href="/pesan-seragam/kwitansi/${item.id}" class="btn btn-outline-success ${item.status === 'verified' ? '' : 'disabled'}" title="Cetak Kwitansi">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                    <button class="btn btn-outline-primary" onclick="editPayment(${item.id}, '${item.tanggal_bayar.split('T')[0]}', ${item.jumlah_bayar}, '${item.keterangan || ''}')">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="deletePayment(${item.id})">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }
        });
}

function editPayment(id, tgl, jumlah, ket) {
    const row = document.getElementById('payment-row-' + id);
    const originalHtml = row.innerHTML;
    
    row.innerHTML = `
        <td class="p-1"><input type="date" class="form-control form-control-sm" id="edit-tgl-${id}" value="${tgl}"></td>
        <td></td>
        <td class="p-1">
            <input type="text" class="form-control form-control-sm text-end fw-bold format-rupiah-edit" id="edit-jumlah-view-${id}" value="${parseInt(jumlah).toLocaleString('id-ID')}">
            <input type="hidden" id="edit-jumlah-real-${id}" value="${jumlah}">
        </td>
        <td class="p-1"><input type="text" class="form-control form-control-sm" id="edit-ket-${id}" value="${ket}" placeholder="Ket"></td>
        <td></td>
        <td class="text-center p-1">
            <div class="btn-group btn-group-sm">
                <button class="btn btn-success" onclick="savePayment(${id})"><i class="fa-solid fa-check"></i></button>
                <button class="btn btn-secondary" onclick="refreshHistori(currentPenjualanId)"><i class="fa-solid fa-times"></i></button>
            </div>
        </td>
    `;

    // Handle rupiah formatting in edit fields
    const inputView = document.getElementById(`edit-jumlah-view-${id}`);
    const inputReal = document.getElementById(`edit-jumlah-real-${id}`);
    inputView.addEventListener('input', function() {
        let val = this.value.replace(/[^0-9]/g, '');
        inputReal.value = val;
        if(val) this.value = parseInt(val, 10).toLocaleString('id-ID');
        else this.value = '';
    });
}

function savePayment(id) {
    const tgl = document.getElementById(`edit-tgl-${id}`).value;
    const jumlah = document.getElementById(`edit-jumlah-real-${id}`).value;
    const ket = document.getElementById(`edit-ket-${id}`).value;

    if(!jumlah || jumlah <= 0) {
        alert('Nominal harus diisi');
        return;
    }

    fetch('/seragam/bayar/' + id, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            jumlah_bayar: jumlah,
            tanggal_bayar: tgl,
            keterangan: ket
        })
    }).then(r => r.json())
      .then(data => {
            if(data.success) {
                refreshHistori(currentPenjualanId);
            } else {
                alert(data.message || 'Gagal menyimpan');
            }
      });
}

function deletePayment(id) {
    if(!confirm('Hapus angsuran ini?')) return;

    fetch('/seragam/bayar/' + id, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    }).then(r => r.json())
      .then(data => {
            if(data.success) {
                refreshHistori(currentPenjualanId);
            } else {
                alert(data.message || 'Gagal menghapus');
            }
      });
}

function toggleCustomDates(value) {
    const customDiv = document.getElementById('custom_date_inputs');
    if (value === 'custom') {
        customDiv.classList.remove('d-none');
    } else {
        customDiv.classList.add('d-none');
    }
}
</script>


<style>
/* Compact seragam columns */
.seragam-table .seragam-col {
    width: 40px !important;
    max-width: 45px !important;
    min-width: 35px !important;
    padding: 2px !important;
}
.seragam-table .seragam-col-header {
    width: 40px !important;
    max-width: 45px !important;
    min-width: 35px !important;
    padding: 2px !important;
    font-size: 10px !important;
}
.seragam-size-input {
    width: 30px !important;
    font-size: 11px !important;
    padding: 1px 2px !important;
    text-transform: uppercase;
    text-align: center;
    border-radius: 3px !important;
}
.seragam-table .form-check-input {
    cursor: pointer;
    width: 14px;
    height: 14px;
}
.form-switch .form-check-input {
    cursor: pointer;
}
</style>
{{-- Modal Pengaturan Jalur --}}
<div class="modal fade" id="modalPengaturanJalur" tabindex="-1" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-gear me-2 text-warning"></i>Pengaturan Pilihan Jalur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted" style="font-size: 13px;">Kelola pilihan jalur pendaftaran yang bisa dipilih ketika menambah data siswa baru untuk Tahun Pelajaran {{ $setting->tahun_pelajaran }}.</p>
                
                {{-- Form Tambah Jalur --}}
                <form action="{{ route('seragam.jalur.update', $setting->id) }}" method="POST" class="mb-4">
                    @csrf
                    <input type="hidden" name="action" value="add">
                    <label class="form-label fw-bold" style="font-size: 13px;">Tambah Jalur Baru</label>
                    <div class="input-group">
                        <input type="text" name="jalur" class="form-control" placeholder="Nama Jalur (contoh: Jalur Kemitraan)" required style="border-top-left-radius: 8px; border-bottom-left-radius: 8px;">
                        <button type="submit" class="btn btn-warning text-white fw-bold" style="border-top-right-radius: 8px; border-bottom-right-radius: 8px;">
                            <i class="fa-solid fa-plus me-1"></i> Tambah
                        </button>
                    </div>
                </form>

                {{-- Daftar Jalur --}}
                <label class="form-label fw-bold" style="font-size: 13px;">Daftar Jalur Saat Ini</label>
                <div class="table-responsive rounded border" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Nama Jalur</th>
                                <th class="text-center" width="80">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($listJalur as $jl)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $jl }}</td>
                                    <td class="text-center">
                                        <form action="{{ route('seragam.jalur.update', $setting->id) }}" method="POST" onsubmit="return confirm('Hapus jalur ini dari pilihan?')" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="jalur" value="{{ $jl }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger border-0" style="padding: 2px 6px;">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-3">Belum ada jalur yang dikonfigurasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
