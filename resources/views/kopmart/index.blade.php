@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-4">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Pembukuan Kopmart</h4>
    </div>
    <div class="col-md-8">
        <div class="d-flex justify-content-end align-items-center flex-wrap gap-2">
            <form action="{{ route('kopmart.index') }}" method="GET" class="d-flex align-items-center gap-2">
                <select name="month" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600;">
                    <option value="0" {{ $month == 0 ? 'selected' : '' }}>Semua Bulan</option>
                    @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $idx => $m)
                        <option value="{{ $idx + 1 }}" {{ $month == $idx + 1 ? 'selected' : '' }}>{{ $m }}</option>
                    @endforeach
                </select>
                <select name="year" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600;">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
                <select name="per_page" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px;">
                    @foreach([10, 50, 100, 1000] as $pp)
                        <option value="{{ $pp }}" {{ $perPage == $pp ? 'selected' : '' }}>{{ $pp }} baris</option>
                    @endforeach
                </select>
                <select name="sort" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600;">
                    <option value="asc" {{ $sort == 'asc' ? 'selected' : '' }}>Terlama ke Terbaru</option>
                    <option value="desc" {{ $sort == 'desc' ? 'selected' : '' }}>Terbaru ke Terlama</option>
                </select>
            </form>
            <div class="dropdown d-inline-block">
                <button class="btn btn-outline-primary fw-bold dropdown-toggle" type="button" data-bs-toggle="dropdown" style="border-radius: 8px;">
                    <i class="fa-solid fa-file-export me-1"></i> Cetak Laporan
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('kopmart.export', ['format' => 'pdf', 'month' => $month, 'year' => $year, 'sort' => $sort]) }}">
                            <i class="fa-solid fa-file-pdf me-2 text-danger"></i> Export PDF
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('kopmart.export', ['format' => 'excel', 'month' => $month, 'year' => $year, 'sort' => $sort]) }}">
                            <i class="fa-solid fa-file-excel me-2 text-success"></i> Export Excel
                        </a>
                    </li>
                </ul>
            </div>
            <button type="button" class="btn btn-primary fw-bold px-3 ms-2" data-bs-toggle="modal" data-bs-target="#modalTambahKopmart" style="border-radius: 8px;">
                <i class="fa-solid fa-plus me-1"></i> Tambah Transaksi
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

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body">
        <div class="row text-center">
            <div class="col-md-4 border-end">
                <div class="text-muted fw-bold mb-1" style="font-size: 12px;">TOTAL DEBIT (MASUK)</div>
                <div class="h4 mb-0 fw-bold text-success">Rp {{ number_format($totalDebit, 0, ',', '.') }}</div>
            </div>
            <div class="col-md-4 border-end">
                <div class="text-muted fw-bold mb-1" style="font-size: 12px;">TOTAL KREDIT (KELUAR)</div>
                <div class="h4 mb-0 fw-bold text-danger">Rp {{ number_format($totalKredit, 0, ',', '.') }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted fw-bold mb-1" style="font-size: 12px;">SALDO AKHIR</div>
                <div class="h4 mb-0 fw-bold text-primary">Rp {{ number_format($totalSaldo, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle table-bordered">
                <thead class="table-light text-center">
                    <tr>
                        <th width="5%">NO</th>
                        <th width="12%">
                            <a href="{{ route('kopmart.index', array_merge(request()->query(), ['sort' => $sort == 'asc' ? 'desc' : 'asc', 'page' => 1])) }}" class="text-decoration-none text-dark d-flex align-items-center justify-content-center gap-1">
                                TANGGAL
                                @if($sort == 'asc')
                                    <i class="fa-solid fa-sort-up text-primary" style="font-size: 14px; position: relative; top: 3px;"></i>
                                @else
                                    <i class="fa-solid fa-sort-down text-primary" style="font-size: 14px; position: relative; top: -3px;"></i>
                                @endif
                            </a>
                        </th>
                        <th width="30%">KETERANGAN</th>
                        <th width="15%">DEBIT (Masuk)</th>
                        <th width="15%">KREDIT (Keluar)</th>
                        <th width="15%">SALDO</th>
                        <th width="8%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @if($month > 0)
                    <tr class="table-info">
                        <td class="text-center text-muted">-</td>
                        <td class="text-center text-muted">-</td>
                        <td class="fw-bold">SALDO AWAL (S/D BULAN SEBELUMNYA)</td>
                        <td class="text-end text-muted">-</td>
                        <td class="text-end text-muted">-</td>
                        <td class="text-end fw-bold text-primary">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</td>
                        <td class="text-center">-</td>
                    </tr>
                    @endif
                    @forelse($transactions as $index => $trx)
                    <tr>
                        <td class="text-center">{{ $transactions->firstItem() + $index }}</td>
                        <td class="text-center">{{ date('d/m/Y', strtotime($trx->tanggal)) }}</td>
                        <td>{{ $trx->keterangan }}</td>
                        <td class="text-end text-success fw-bold">{{ $trx->debit > 0 ? 'Rp ' . number_format($trx->debit, 0, ',', '.') : '-' }}</td>
                        <td class="text-end text-danger fw-bold">{{ $trx->kredit > 0 ? 'Rp ' . number_format($trx->kredit, 0, ',', '.') : '-' }}</td>
                        <td class="text-end fw-bold text-primary">Rp {{ number_format($trx->saldo, 0, ',', '.') }}</td>
                        <td class="text-center">
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm" type="button" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size: 13px;">
                                    <li>
                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalEditKopmart{{ $trx->id }}">
                                            <i class="fa-solid fa-pen-to-square me-2 text-warning"></i> Edit
                                        </a>
                                    </li>
                                    <li>
                                        <form action="{{ route('kopmart.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini? Saldo akan dihitung ulang secara otomatis.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="fa-solid fa-trash me-2"></i> Hapus
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>

                            <!-- Modal Edit Transaksi -->
                            <div class="modal fade text-start" id="modalEditKopmart{{ $trx->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form action="{{ route('kopmart.update', $trx->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-header border-bottom-0 pb-0">
                                                <h5 class="modal-title fw-bold">Edit Transaksi Kopmart</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Tanggal</label>
                                                    <input type="date" class="form-control" name="tanggal" value="{{ $trx->tanggal }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Jenis Transaksi</label>
                                                    <select name="jenis" class="form-select" required>
                                                        <option value="debit" {{ $trx->debit > 0 ? 'selected' : '' }}>Pemasukan (Debit)</option>
                                                        <option value="kredit" {{ $trx->kredit > 0 ? 'selected' : '' }}>Pengeluaran (Kredit)</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Keterangan</label>
                                                    <input type="text" class="form-control" name="keterangan" value="{{ $trx->keterangan }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" style="font-size:14px;">Nominal (Rp)</label>
                                                    @php $nominal = $trx->kredit > 0 ? $trx->kredit : $trx->debit; @endphp
                                                    <input type="text" class="form-control format-rupiah" data-target="editRealNominal{{ $trx->id }}" value="{{ number_format($nominal, 0, ',', '.') }}" required>
                                                    <input type="hidden" name="nominal" id="editRealNominal{{ $trx->id }}" value="{{ (int)$nominal }}" required>
                                                </div>
                                                <div class="d-flex justify-content-end mt-4">
                                                    <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold">Update Transaksi</button>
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
                        <td colspan="7" class="text-center py-4">Belum ada transaksi Kopmart.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted" style="font-size: 13px;">
                Menampilkan {{ $transactions->firstItem() ?? 0 }} - {{ $transactions->lastItem() ?? 0 }} dari {{ $transactions->total() }} data
            </div>
            <div>
                {{ $transactions->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>
</div>

<!-- Modal Tambah Transaksi -->
<div class="modal fade" id="modalTambahKopmart" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('kopmart.store') }}" method="POST">
            @csrf
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Transaksi Kopmart</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Tanggal</label>
                        <input type="date" class="form-control" name="tanggal" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jenis Transaksi</label>
                        <select name="jenis" class="form-select" required>
                            <option value="debit">Pemasukan (Debit)</option>
                            <option value="kredit">Pengeluaran (Kredit)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Keterangan</label>
                        <input type="text" class="form-control" name="keterangan" placeholder="Contoh: Penjualan harian / Pembelian stok air minum..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Nominal (Rp)</label>
                        <input type="text" class="form-control format-rupiah" data-target="realNominalKopmart" required>
                        <input type="hidden" name="nominal" id="realNominalKopmart" required>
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
@endsection
