@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-4">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Antrian Pinjaman</h4>
    </div>
    <div class="col-md-8">
        <div class="d-flex justify-content-end align-items-center">
            <form action="{{ route('antrian-pinjaman.index') }}" method="GET" class="d-flex me-2 align-items-center">
                <select name="per_page" class="form-select w-auto me-2" onchange="this.form.submit()" style="border-radius: 8px;">
                    @foreach([10, 50, 100, 1000] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }} data</option>
                    @endforeach
                </select>
                <select name="filter" class="form-select w-auto me-2" onchange="this.form.submit()" style="border-radius: 8px;">
                    <option value="menunggu" {{ $filter == 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                    <option value="tersalurkan" {{ $filter == 'tersalurkan' ? 'selected' : '' }}>Tersalurkan</option>
                    <option value="semua" {{ $filter == 'semua' ? 'selected' : '' }}>Semua</option>
                </select>
                <input type="text" name="search" class="form-control w-auto" placeholder="Cari nama anggota..." value="{{ $search ?? '' }}" style="border-radius: 8px;">
                <button type="submit" class="btn btn-primary ms-2" style="border-radius: 8px;"><i class="fa fa-search"></i></button>
                @if(($search ?? false) || ($filter ?? 'menunggu') !== 'menunggu')
                    <a href="{{ route('antrian-pinjaman.index') }}" class="btn btn-light ms-1" style="border-radius: 8px;"><i class="fa fa-times"></i></a>
                @endif
            </form>
            <button type="button" class="btn btn-primary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTambahAntrian" style="border-radius: 8px;">
                <i class="fa-solid fa-plus me-1"></i> Tambah Antrian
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
                        <th width="20%">NAMA ANGGOTA</th>
                        <th width="20%">NOMINAL</th>
                        <th width="25%">KETERANGAN</th>
                        <th width="15%">TANGGAL</th>
                        <th width="15%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($antrians as $index => $antrian)
                    <tr class="{{ $antrian->status == 'tersalurkan' ? 'table-success' : '' }}">
                        <td>{{ $antrians->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold">{{ $antrian->anggota->nama_anggota }}</div>
                            <div class="text-muted" style="font-size: 12px;">{{ $antrian->anggota->kode_anggota }}</div>
                        </td>
                        <td class="fw-bold text-primary">Rp {{ number_format($antrian->nominal, 0, ',', '.') }}</td>
                        <td>
                            <span style="font-size: 13px;">{{ $antrian->keterangan ?? '-' }}</span>
                        </td>
                        <td>
                            <div style="font-size: 13px;">{{ date('d/m/Y', strtotime($antrian->tanggal_pengajuan)) }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ date('H:i', strtotime($antrian->tanggal_pengajuan)) }}</div>
                        </td>
                        <td>
                            @if($antrian->status == 'menunggu')
                                <form action="{{ route('antrian-pinjaman.approve', $antrian->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Tandai pinjaman ini sebagai tersalurkan?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-success btn-sm fw-bold px-3" title="Tandai Tersalurkan">
                                        <i class="fa-solid fa-check me-1"></i> Salurkan
                                    </button>
                                </form>
                                <form action="{{ route('antrian-pinjaman.destroy', $antrian->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus antrian ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm fw-bold px-2" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            @else
                                <span class="badge bg-success px-3 py-2" style="font-size: 12px;">
                                    <i class="fa-solid fa-circle-check me-1"></i> Tersalurkan
                                </span>
                                @if($antrian->tanggal_tersalurkan)
                                    <div class="text-muted mt-1" style="font-size: 11px;">{{ date('d/m/Y H:i', strtotime($antrian->tanggal_tersalurkan)) }}</div>
                                @endif
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4">Belum ada antrian pinjaman.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted" style="font-size: 13px;">
                Menampilkan {{ $antrians->firstItem() ?? 0 }} - {{ $antrians->lastItem() ?? 0 }} dari {{ $antrians->total() }} data
            </div>
            <div>
                {{ $antrians->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
</div>

<!-- Modal Tambah Antrian -->
<div class="modal fade" id="modalTambahAntrian" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('antrian-pinjaman.store') }}" method="POST">
            @csrf
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Antrian Pinjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Pilih Anggota</label>
                        <select name="anggota_id" class="form-select" required>
                            <option value="">-- Pilih Anggota --</option>
                            @foreach($guruList as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_anggota }} ({{ $g->kode_anggota }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal Pinjaman (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalAntrian" required>
                        <input type="hidden" name="nominal" id="realNominalAntrian" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Keperluan biaya pendidikan anak..."></textarea>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold">Tambah Antrian</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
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
        });
    });
});
</script>
@endsection
