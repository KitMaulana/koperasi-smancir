@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-4">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Dana Transit (Sirkulasi)</h4>
    </div>
    <div class="col-md-8">
        <div class="d-flex justify-content-end align-items-center">
            <form action="{{ route('dana-transit.index') }}" method="GET" class="d-flex me-2 align-items-center">
                <input type="text" name="search" class="form-control w-auto me-2" placeholder="Cari keterangan..." value="{{ request('search') }}" style="border-radius: 8px;">
                <select name="per_page" class="form-select w-auto me-2" onchange="this.form.submit()" style="border-radius: 8px;">
                    @foreach([10, 50, 100, 1000] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }} data</option>
                    @endforeach
                </select>
                <select name="filter" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px;">
                    <option value="semua" {{ $filter == 'semua' ? 'selected' : '' }}>Semua Jenis</option>
                    <option value="masuk" {{ $filter == 'masuk' ? 'selected' : '' }}>Masuk</option>
                    <option value="keluar" {{ $filter == 'keluar' ? 'selected' : '' }}>Keluar</option>
                </select>
                <button type="submit" class="btn btn-primary ms-1" style="border-radius: 8px;" title="Cari"><i class="fa fa-search"></i></button>
                @if($filter !== 'semua' || request('search'))
                    <a href="{{ route('dana-transit.index') }}" class="btn btn-light ms-1" style="border-radius: 8px;" title="Reset Filter & Pencarian"><i class="fa fa-times"></i></a>
                @endif
            </form>
            <button type="button" class="btn btn-primary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTambahTransit" style="border-radius: 8px;">
                <i class="fa-solid fa-plus me-1"></i> Input Manual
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

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-success text-white shadow-sm border-0 rounded-3">
            <div class="card-body p-3 text-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.8;">Total Dana Masuk</h6>
                <h4 class="mb-0 fw-bold">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-danger text-white shadow-sm border-0 rounded-3 mt-3 mt-md-0">
            <div class="card-body p-3 text-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.8;">Total Dana Keluar</h6>
                <h4 class="mb-0 fw-bold">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-secondary text-white shadow-sm border-0 rounded-3 mt-3 mt-md-0">
            <div class="card-body p-3 text-center">
                <h6 class="text-uppercase mb-1" style="font-size: 11px; opacity:0.8;">Saldo Transit Saat Ini</h6>
                <h4 class="mb-0 fw-bold">Rp {{ number_format($saldoTransit, 0, ',', '.') }}</h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="5%">NO</th>
                        <th width="15%">WAKTU</th>
                        <th width="10%">JENIS</th>
                        <th width="15%">SUMBER</th>
                        <th width="15%">NOMINAL</th>
                        <th width="20%">KETERANGAN</th>
                        <th width="15%">LAWAN AKUN</th>
                        <th width="10%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksis as $index => $transaksi)
                    <tr class="{{ $transaksi->jenis == 'masuk' ? 'table-success-light' : 'table-danger-light' }}">
                        <td>{{ $transaksis->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold" style="font-size: 13px;">{{ date('d/m/Y', strtotime($transaksi->waktu_transaksi)) }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ date('H:i', strtotime($transaksi->waktu_transaksi)) }}</div>
                        </td>
                        <td>
                            @if($transaksi->jenis == 'masuk')
                                <span class="badge bg-success">Masuk</span>
                            @else
                                <span class="badge bg-danger">Keluar</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary text-capitalize">{{ $transaksi->sumber }}</span>
                        </td>
                        <td class="fw-bold text-{{ $transaksi->jenis == 'masuk' ? 'success' : 'danger' }}">
                            Rp {{ number_format($transaksi->jumlah, 0, ',', '.') }}
                        </td>
                        <td>
                            <span style="font-size: 13px;">{{ $transaksi->keterangan ?? '-' }}</span>
                        </td>
                        <td>
                            @if($transaksi->account)
                                <div class="fw-bold" style="font-size: 12px; color: var(--smancir-blue);">{{ $transaksi->account->code }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $transaksi->account->name }}</div>
                            @elseif($transaksi->sumber == 'manual')
                                <span class="badge bg-warning text-dark">Belum diset</span>
                            @else
                                <span class="text-muted" style="font-size: 11px;">Otomatis Sistem</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-outline-warning btn-sm fw-bold px-2" title="Edit" data-bs-toggle="modal" data-bs-target="#modalEditTransit{{ $transaksi->id }}">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('dana-transit.destroy', $transaksi->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ $transaksi->sumber == 'manual' ? 'Hapus transaksi ini?' : 'PERINGATAN: Ini adalah transaksi sistem. Hapus transaksi ini?' }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm fw-bold px-2" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>

                            <!-- Modal Edit Transit -->
                            <div class="modal fade" id="modalEditTransit{{ $transaksi->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form action="{{ route('dana-transit.update', $transaksi->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-content" style="border-radius: 12px; text-align: left;">
                                            <div class="modal-header border-bottom-0 pb-0">
                                                <h5 class="modal-title fw-bold">Edit Transaksi Dana Transit</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                @if($transaksi->sumber != 'manual')
                                                    <div class="alert alert-warning py-2 mb-3" style="font-size: 12px;">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Transaksi ini berasal dari sistem ({{ $transaksi->sumber }}). Mengedit di sini tidak akan mengubah data di modul asalnya.
                                                    </div>
                                                @endif
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Jenis Transaksi</label>
                                                    <select name="jenis" class="form-select" required>
                                                        <option value="masuk" {{ $transaksi->jenis == 'masuk' ? 'selected' : '' }}>Masuk (Penambahan Dana)</option>
                                                        <option value="keluar" {{ $transaksi->jenis == 'keluar' ? 'selected' : '' }}>Keluar (Pengurangan Dana)</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Waktu Transaksi</label>
                                                    <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ date('Y-m-d\TH:i', strtotime($transaksi->waktu_transaksi)) }}" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Nominal (Rp)</label>
                                                    <input type="text" class="form-control format-rupiah" data-target="realNominalTransitEdit{{ $transaksi->id }}" value="{{ number_format($transaksi->jumlah, 0, ',', '.') }}" required>
                                                    <input type="hidden" name="jumlah" id="realNominalTransitEdit{{ $transaksi->id }}" value="{{ $transaksi->jumlah }}" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Lawan Akun (Akun Jurnal)</label>
                                                    <select name="accounting_account_id" class="form-select" required>
                                                        <option value="" disabled>-- Pilih Akun --</option>
                                                        @foreach($accounts as $acc)
                                                            <option value="{{ $acc->id }}" {{ $transaksi->accounting_account_id == $acc->id ? 'selected' : '' }}>
                                                                {{ $acc->code }} - {{ $acc->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <div class="form-text" style="font-size: 11px;">Pilih akun yang akan berpasangan dengan Kas Utama di Jurnal Umum.</div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Keterangan</label>
                                                    <textarea name="keterangan" class="form-control" rows="3" required>{{ $transaksi->keterangan }}</textarea>
                                                </div>
                                                <div class="d-flex justify-content-end mt-4">
                                                    <button type="submit" class="btn btn-warning px-4 fw-bold">Simpan Perubahan</button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">Belum ada transaksi dana transit.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted" style="font-size: 13px;">
                Menampilkan {{ $transaksis->firstItem() ?? 0 }} - {{ $transaksis->lastItem() ?? 0 }} dari {{ $transaksis->total() }} data
            </div>
            <div>
                {{ $transaksis->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
</div>

<!-- Modal Tambah Manual -->
<div class="modal fade" id="modalTambahTransit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('dana-transit.store') }}" method="POST">
            @csrf
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Input Dana Transit Manual</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        Gunakan input manual ini untuk dana tak terduga, penambahan saldo sirkulasi dari sumber luar, atau penyesuaian.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jenis Transaksi</label>
                        <select name="jenis" class="form-select" required>
                            <option value="masuk">Masuk (Penambahan Dana)</option>
                            <option value="keluar">Keluar (Pengurangan Dana)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Waktu Transaksi</label>
                        <input type="datetime-local" class="form-control" name="waktu_transaksi" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalTransit" required>
                        <input type="hidden" name="jumlah" id="realNominalTransit" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Lawan Akun (Akun Jurnal)</label>
                        <select name="accounting_account_id" class="form-select" required>
                            <option value="" selected disabled>-- Pilih Akun --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text" style="font-size: 11px;">
                            Contoh: Untuk **Pengeluaran ATK**, pilih akun **Beban ATK**.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Dana awal sirkulasi / Pembelian ATK mendadak..." required></textarea>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold">Simpan Transaksi</button>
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

<style>
    .table-success-light { background-color: rgba(25, 135, 84, 0.05); }
    .table-danger-light { background-color: rgba(220, 53, 69, 0.05); }
</style>
@endsection
