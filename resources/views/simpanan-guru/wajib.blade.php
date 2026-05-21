@extends('layouts.app')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-dropdown { z-index: 2000 !important; }
</style>
@endpush

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-4">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Simpanan Wajib Guru</h4>
    </div>
    <div class="col-md-8">
        <div class="d-flex justify-content-end align-items-center">
            <form action="{{ route('simpanan-guru.wajib') }}" method="GET" class="d-flex me-2 align-items-center">
                <select name="per_page" class="form-select w-auto me-2" onchange="this.form.submit()" style="border-radius: 8px;">
                    @foreach([10, 50, 100, 1000] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }} data</option>
                    @endforeach
                </select>
                <input type="text" name="search" class="form-control w-auto" placeholder="Cari nama guru..." value="{{ $search ?? '' }}" style="border-radius: 8px;">
                <button type="submit" class="btn btn-primary ms-2" style="border-radius: 8px;"><i class="fa fa-search"></i></button>
                @if($search ?? false)
                    <a href="{{ route('simpanan-guru.wajib') }}" class="btn btn-light ms-1" style="border-radius: 8px;"><i class="fa fa-times"></i></a>
                @endif
            </form>
            <button type="button" class="btn btn-primary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalInputGlobal" style="border-radius: 8px;">
                <i class="fa-solid fa-plus me-1"></i> Input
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

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="5%">NO</th>
                        <th width="35%">NAMA GURU</th>
                        <th width="30%">SALDO WAJIB</th>
                        <th width="30%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($gurus as $index => $guru)
                    <tr>
                        <td>{{ $gurus->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold">{{ $guru->nama_anggota }}</div>
                            <div class="text-muted" style="font-size: 12px;">{{ $guru->kode_anggota }}</div>
                        </td>
                        <td class="fw-bold text-success">Rp {{ number_format($guru->saldo_wajib, 0, ',', '.') }}</td>
                        <td>
                            <button type="button" class="btn btn-info btn-sm fw-bold px-3 text-white" data-bs-toggle="modal" data-bs-target="#modalDetail{{ $guru->id }}">
                                <i class="fa-solid fa-clock-rotate-left me-1"></i> Detail
                            </button>
                            <button type="button" class="btn btn-primary btn-sm btn-primary-custom fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalSetor{{ $guru->id }}">
                                <i class="fa-solid fa-plus me-1"></i> Input
                            </button>
                            <button type="button" class="btn btn-danger btn-sm fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTarik{{ $guru->id }}">
                                <i class="fa-solid fa-minus me-1"></i> Tarik
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center py-4">Belum ada data guru.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted" style="font-size: 13px;">
                Menampilkan {{ $gurus->firstItem() ?? 0 }} - {{ $gurus->lastItem() ?? 0 }} dari {{ $gurus->total() }} data
            </div>
            <div>
                {{ $gurus->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
</div>

@foreach($gurus as $guru)
<!-- Modal Setor -->
<div class="modal fade" id="modalSetor{{ $guru->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('simpanan-guru.store') }}" method="POST">
            @csrf
            <input type="hidden" name="anggota_id" value="{{ $guru->id }}">
            <input type="hidden" name="jenis_simpanan" value="wajib">
            <input type="hidden" name="jenis_transaksi" value="masuk">
            
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Input Simpanan Wajib</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nama Guru</label>
                        <input type="text" class="form-control" value="{{ $guru->nama_anggota }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Transaksi</label>
                        <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" style="font-size:14px; font-weight:600;">Nominal (Rp)</label>
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3 fw-bold btn-quick-nominal" data-amount="150000" data-input-target="rupiahNominalSetor{{ $guru->id }}" data-real-target="realNominalSetor{{ $guru->id }}" style="font-size: 13px; border-radius: 6px;">Rp 150.000</button>
                        </div>
                        <input type="text" id="rupiahNominalSetor{{ $guru->id }}" class="form-control format-rupiah" data-target="realNominalSetor{{ $guru->id }}" required>
                        <input type="hidden" name="jumlah" id="realNominalSetor{{ $guru->id }}" required>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold">Simpan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tarik -->
<div class="modal fade" id="modalTarik{{ $guru->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('simpanan-guru.store') }}" method="POST">
            @csrf
            <input type="hidden" name="anggota_id" value="{{ $guru->id }}">
            <input type="hidden" name="jenis_simpanan" value="wajib">
            <input type="hidden" name="jenis_transaksi" value="keluar">
            
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tarik Saldo Wajib</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Saldo Saat Ini</label>
                        <input type="text" class="form-control text-success fw-bold" value="Rp {{ number_format($guru->saldo_wajib, 0, ',', '.') }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Penarikan</label>
                        <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal Tarikan (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalTarik{{ $guru->id }}" required>
                        <input type="hidden" name="jumlah" id="realNominalTarik{{ $guru->id }}" required>
                        <small class="text-muted" style="font-size:11px;">Tidak bisa lebih dari saldo saat ini.</small>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-danger px-4 fw-bold">Tarik Dana</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail Histori -->
<div class="modal fade" id="modalDetail{{ $guru->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Histori Simpanan Wajib - {{ $guru->nama_anggota }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive mt-3">
                    <table class="table table-sm">
                        <thead>
                                <th>Waktu</th>
                                <th>Jenis Transaksi</th>
                                <th>Nominal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($guru->simpanans as $history)
                            <tr>
                                <td>{{ date('d/m/Y H:i', strtotime($history->waktu_transaksi)) }}</td>
                                <td>
                                    <span class="badge bg-{{ $history->jenis_transaksi == 'masuk' ? 'success' : 'danger' }}">
                                        {{ strtoupper($history->jenis_transaksi) }}
                                    </span>
                                </td>
                                <td class="fw-bold text-{{ $history->jenis_transaksi == 'masuk' ? 'success' : 'danger' }}">
                                    Rp {{ number_format($history->jumlah, 0, ',', '.') }}
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-simpanan" 
                                                data-id="{{ $history->id }}"
                                                data-waktu="{{ date('Y-m-d\TH:i', strtotime($history->waktu_transaksi)) }}"
                                                data-jumlah="{{ $history->jumlah }}"
                                                data-nama="{{ $guru->nama_anggota }}"
                                                data-tipe="{{ $history->jenis_transaksi == 'masuk' ? 'Setoran' : 'Penarikan' }}"
                                                title="Edit">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <form action="{{ route('simpanan-guru.destroy', $history->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus transaksi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center">Belum ada histori.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('simpanan-guru.wajib.pdf', ['id' => $guru->id, 'format' => 'pdf']) }}" class="btn btn-outline-danger btn-sm fw-bold">
                    <i class="fa-solid fa-file-pdf me-1"></i> Unduh PDF
                </a>
                <a href="{{ route('simpanan-guru.wajib.pdf', ['id' => $guru->id, 'format' => 'excel']) }}" class="btn btn-outline-success btn-sm fw-bold">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endforeach

<!-- Modal Edit Simpanan -->
<div class="modal fade" id="modalEditSimpanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditSimpanan" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Transaksi <span id="editTipeLabel"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nama Guru</label>
                        <input type="text" id="editNamaGuru" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Transaksi</label>
                        <input type="datetime-local" class="form-control" name="waktu_transaksi" id="editWaktu" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal (Rp)</label>
                        <input type="text" class="form-control format-rupiah" id="editTampilJumlah" data-target="realEditJumlah" required>
                        <input type="hidden" name="jumlah" id="realEditJumlah" required>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold">Update</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Input Global -->
<div class="modal fade" id="modalInputGlobal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('simpanan-guru.store') }}" method="POST">
            @csrf
            <input type="hidden" name="jenis_simpanan" value="wajib">
            <input type="hidden" name="jenis_transaksi" value="masuk">
            
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Input Simpanan Wajib</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Pilih Guru</label>
                        <select name="anggota_id" id="selectGuruGlobal" class="form-select" required>
                            <option value="" selected disabled>-- Pilih Guru --</option>
                            @foreach($semuaGuru as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_anggota }} ({{ $g->kode_anggota }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Transaksi</label>
                        <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" style="font-size:14px; font-weight:600;">Nominal (Rp)</label>
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3 fw-bold btn-quick-nominal" data-amount="150000" data-input-target="rupiahNominalGlobal" data-real-target="realNominalGlobal" style="font-size: 13px; border-radius: 6px;">Rp 150.000</button>
                        </div>
                        <input type="text" id="rupiahNominalGlobal" class="form-control format-rupiah" data-target="realNominalGlobal" required>
                        <input type="hidden" name="jumlah" id="realNominalGlobal" required>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold">Simpan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('selectGuruGlobal')) {
        new TomSelect("#selectGuruGlobal", {
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            }
        });
    }
    function formatRupiah(angka) {
        return parseInt(angka, 10).toLocaleString('id-ID');
    }

    // Initialize Rupiah Formatter for all .format-rupiah even for dynamic ones
    function initRupiahFormat() {
        const inputs = document.querySelectorAll('.format-rupiah');
        inputs.forEach(input => {
            const targetId = input.getAttribute('data-target');
            const hiddenInput = document.getElementById(targetId);
            
            // Only add listener if not already added
            if (!input.dataset.initialized) {
                input.dataset.initialized = 'true';
                input.addEventListener('input', function(e) {
                    let val = this.value.replace(/[^0-9]/g, '');
                    if (hiddenInput) hiddenInput.value = val;
                    if(val) {
                        this.value = parseInt(val, 10).toLocaleString('id-ID');
                    } else {
                        this.value = '';
                    }
                });
            }
        });
    }

    initRupiahFormat();

    // Handle Quick Nominal Button click
    document.querySelectorAll('.btn-quick-nominal').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const amount = this.getAttribute('data-amount');
            const inputTargetId = this.getAttribute('data-input-target');
            const realTargetId = this.getAttribute('data-real-target');
            
            const visibleInput = document.getElementById(inputTargetId);
            const hiddenInput = document.getElementById(realTargetId);
            
            if (visibleInput) {
                visibleInput.value = parseInt(amount, 10).toLocaleString('id-ID');
            }
            if (hiddenInput) {
                hiddenInput.value = amount;
            }
        });
    });

    // Handle Edit Button Click
    const modalEditS = new bootstrap.Modal(document.getElementById('modalEditSimpanan'));
    document.querySelectorAll('.btn-edit-simpanan').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const waktu = this.dataset.waktu;
            const jumlah = this.dataset.jumlah;
            const nama = this.dataset.nama;
            const tipe = this.dataset.tipe;

            document.getElementById('editTipeLabel').innerText = tipe;
            document.getElementById('editNamaGuru').value = nama;
            document.getElementById('editWaktu').value = waktu;
            document.getElementById('editTampilJumlah').value = formatRupiah(jumlah);
            document.getElementById('realEditJumlah').value = jumlah;
            document.getElementById('formEditSimpanan').action = "{{ url('simpanan-guru') }}/" + id;

            modalEditS.show();
        });
    });
});
</script>
@endsection
