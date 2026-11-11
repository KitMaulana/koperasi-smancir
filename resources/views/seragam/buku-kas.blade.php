@extends('layouts.app')

@section('content')
<div class="row mb-4 align-items-center">
    <div class="col-md-5">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Buku Kas Penjualan Seragam</h4>
        <p class="text-muted mb-0">
            Tahun Anggaran: <span class="badge bg-primary-subtle text-primary border-0 fw-bold">{{ $tahunFilter ?: 'Semua' }}</span>
            @if($tahunAnggaranRecord)
                @if($isClosed)
                    <span class="badge bg-danger-subtle text-danger border-0 fw-bold ms-1"><i class="fa-solid fa-lock me-1"></i>Tutup Buku</span>
                @else
                    <span class="badge bg-success-subtle text-success border-0 fw-bold ms-1"><i class="fa-solid fa-lock-open me-1"></i>Aktif</span>
                @endif
            @endif
        </p>
    </div>
    <div class="col-md-7">
        <div class="d-flex justify-content-md-end align-items-center flex-wrap gap-2">
            <form action="{{ route('seragam.kas.index') }}" method="GET" class="d-flex align-items-center gap-2">
                <select name="month" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600;">
                    <option value="0" {{ $month == 0 ? 'selected' : '' }}>Semua Bulan</option>
                    @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $idx => $m)
                        <option value="{{ $idx + 1 }}" {{ $month == $idx + 1 ? 'selected' : '' }}>{{ $m }}</option>
                    @endforeach
                </select>

                <select name="tahun_anggaran" class="form-select w-auto" onchange="this.form.submit()" style="border-radius: 8px; font-weight: 600;">
                    <option value="">-- Pilih Tahun Anggaran --</option>
                    @foreach($tahunTersedia as $th)
                        <option value="{{ $th }}" {{ $tahunFilter == $th ? 'selected' : '' }}>{{ $th }}</option>
                    @endforeach
                </select>
            </form>
            <div class="dropdown d-inline-block">
                <button class="btn btn-outline-primary fw-bold dropdown-toggle" type="button" data-bs-toggle="dropdown" style="border-radius: 8px;">
                    <i class="fa-solid fa-file-export me-1"></i> Cetak Laporan
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('seragam.kas.export', ['format' => 'pdf', 'tahun_anggaran' => $tahunFilter, 'month' => $month, 'year' => $year]) }}">
                            <i class="fa-solid fa-file-pdf me-2 text-danger"></i> Export PDF
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('seragam.kas.export', ['format' => 'excel', 'tahun_anggaran' => $tahunFilter, 'month' => $month, 'year' => $year]) }}">
                            <i class="fa-solid fa-file-excel me-2 text-success"></i> Export Excel
                        </a>
                    </li>
                </ul>
            </div>
            
            @if($tahunFilter && !$isClosed)
            <button type="button" class="btn btn-outline-danger fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTutupBuku" style="border-radius: 8px;">
                <i class="fa-solid fa-lock me-1"></i> Tutup Buku
            </button>
            @endif
            <button type="button" class="btn btn-outline-secondary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTambahTahun" style="border-radius: 8px;">
                <i class="fa-solid fa-calendar-plus me-1"></i> + Tahun Anggaran
            </button>

            @if(!$isClosed)
            <button type="button" class="btn btn-primary fw-bold px-3 ms-md-2" data-bs-toggle="modal" data-bs-target="#modalTambahKas" style="border-radius: 8px;">
                <i class="fa-solid fa-plus me-1"></i> Tambah Transaksi
            </button>
            @else
            <button type="button" class="btn btn-secondary fw-bold px-3 ms-md-2" disabled style="border-radius: 8px; cursor: not-allowed;">
                <i class="fa-solid fa-lock me-1"></i> Kas Ditutup
            </button>
            @endif
        </div>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card shadow-sm border-0 rounded-3 mb-4 overflow-hidden">
    <div class="card-body p-0">
        <div class="row g-0 text-center">
            @php
                $totalDebit = $kasData->sum('debit');
                $totalKredit = $kasData->sum('kredit');
                $saldoAkhir = $saldoAwal + $totalDebit - $totalKredit;
            @endphp
            <div class="col-md-4 py-4 border-end bg-light-subtle">
                <div class="text-muted fw-bold mb-1" style="font-size: 11px; letter-spacing: 1px;">TOTAL DEBIT (PEMASUKAN)</div>
                <div class="h4 mb-0 fw-bold text-success">Rp {{ number_format($totalDebit, 0, ',', '.') }}</div>
            </div>
            <div class="col-md-4 py-4 border-end bg-light-subtle">
                <div class="text-muted fw-bold mb-1" style="font-size: 11px; letter-spacing: 1px;">TOTAL KREDIT (PENGELUARAN)</div>
                <div class="h4 mb-0 fw-bold text-danger">Rp {{ number_format($totalKredit, 0, ',', '.') }}</div>
            </div>
            <div class="col-md-4 py-4 bg-white">
                <div class="text-muted fw-bold mb-1" style="font-size: 11px; letter-spacing: 1px;">SALDO AKHIR</div>
                <div class="h3 mb-0 fw-bold {{ $saldoAkhir >= 0 ? 'text-primary' : 'text-danger' }}">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle table-bordered">
                <thead class="table-light text-center" style="font-size: 13px;">
                    <tr>
                        <th width="5%">NO</th>
                        <th width="12%">TANGGAL</th>
                        <th width="35%">KETERANGAN</th>
                        <th width="15%">DEBIT (Pemasukan)</th>
                        <th width="15%">KREDIT (Pengeluaran)</th>
                        <th width="15%">SALDO</th>
                        <th width="5%">AKSI</th>
                    </tr>
                </thead>
                <tbody style="font-size: 13.5px;">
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
                    @forelse($kasData as $index => $item)
                    <tr>
                        <td class="text-center text-muted">{{ $index + 1 }}</td>
                        <td class="text-center">{{ $item->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $item->keterangan }}</td>
                        <td class="text-end text-success fw-bold">{{ $item->debit > 0 ? 'Rp ' . number_format($item->debit, 0, ',', '.') : '-' }}</td>
                        <td class="text-end text-danger fw-bold">{{ $item->kredit > 0 ? 'Rp ' . number_format($item->kredit, 0, ',', '.') : '-' }}</td>
                        <td class="text-end fw-bold text-primary">Rp {{ number_format($item->saldo_berjalan, 0, ',', '.') }}</td>
                        <td class="text-center">
                            @if(!$isClosed)
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm" type="button" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size: 13px;">
                                    <li>
                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalEditKas{{ $item->id }}">
                                            <i class="fa-solid fa-pen-to-square me-2 text-warning"></i> Edit
                                        </a>
                                    </li>
                                    <li>
                                        <form action="{{ route('seragam.kas.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="fa-solid fa-trash me-2"></i> Hapus
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                            @else
                            <span class="badge bg-secondary-subtle text-secondary border-0" style="font-size: 11px;"><i class="fa-solid fa-lock me-1"></i> Terkunci</span>
                            @endif

                            <!-- Modal Edit -->
                            <div class="modal fade text-start" id="modalEditKas{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form action="{{ route('seragam.kas.update', $item->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Transaksi Kas</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Tahun Anggaran</label>
                                                    <select name="tahun_anggaran" class="form-select" required>
                                                        @foreach($tahunTersedia as $th)
                                                            <option value="{{ $th }}" {{ $item->tahun_anggaran == $th ? 'selected' : '' }}>{{ $th }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Tanggal</label>
                                                    <input type="date" class="form-control" name="tanggal" value="{{ $item->tanggal->format('Y-m-d') }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Keterangan</label>
                                                    <input type="text" class="form-control" name="keterangan" value="{{ $item->keterangan }}" required>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-bold text-success">Debit (Pemasukan) Rp</label>
                                                        <input type="text" class="form-control format-rupiah" data-target="editDebit{{ $item->id }}" value="{{ number_format($item->debit, 0, ',', '.') }}">
                                                        <input type="hidden" name="debit" id="editDebit{{ $item->id }}" value="{{ $item->debit }}">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-bold text-danger">Kredit (Pengeluaran) Rp</label>
                                                        <input type="text" class="form-control format-rupiah" data-target="editKredit{{ $item->id }}" value="{{ number_format($item->kredit, 0, ',', '.') }}">
                                                        <input type="hidden" name="kredit" id="editKredit{{ $item->id }}" value="{{ $item->kredit }}">
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end mt-3">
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
                        <td colspan="7" class="text-center py-5 text-muted italic">Belum ada data kas untuk tahun anggaran ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambahKas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('seragam.kas.store') }}" method="POST">
            @csrf
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold">Tambah Transaksi Kas Seragam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tahun Anggaran</label>
                        <select name="tahun_anggaran" class="form-select" required>
                            @foreach($tahunTersedia as $th)
                                <option value="{{ $th }}" {{ $tahunFilter == $th ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tanggal</label>
                        <input type="date" class="form-control" name="tanggal" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Keterangan</label>
                        <input type="text" class="form-control" name="keterangan" placeholder="Masukan keterangan transaksi..." required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-success">Debit (Pemasukan) Rp</label>
                            <input type="text" class="form-control format-rupiah" data-target="addDebit" value="0">
                            <input type="hidden" name="debit" id="addDebit" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-danger">Kredit (Pengeluaran) Rp</label>
                            <input type="text" class="form-control format-rupiah" data-target="addKredit" value="0">
                            <input type="hidden" name="kredit" id="addKredit" value="0">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary btn-primary-custom px-4 fw-bold shadow-sm">Simpan Transaksi</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Tahun Anggaran -->
<div class="modal fade" id="modalTambahTahun" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tahun-anggaran.store') }}" method="POST">
            @csrf
            <input type="hidden" name="jenis" value="seragam">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold">Tambah Tahun Anggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tahun Anggaran Baru</label>
                        <input type="text" class="form-control" name="tahun" placeholder="Contoh: 2026 atau 2026/2027" required>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Tahun</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tutup Buku -->
<div class="modal fade" id="modalTutupBuku" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tahun-anggaran.close') }}" method="POST">
            @csrf
            <input type="hidden" name="jenis" value="seragam">
            <input type="hidden" name="tahun" value="{{ $tahunFilter }}">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> Konfirmasi Tutup Buku</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin melakukan <strong>Tutup Buku</strong> untuk Tahun Anggaran <strong>{{ $tahunFilter }}</strong>?</p>
                    <p class="text-danger fw-bold"><i class="fa-solid fa-circle-info me-1"></i> Setelah ditutup, transaksi pada tahun ini tidak dapat ditambah, diedit, atau dihapus kembali.</p>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="button" class="btn btn-light fw-bold me-2 shadow-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4 shadow-sm">Ya, Tutup Buku</button>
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
        const targetId = input.getAttribute('data-target');
        const hiddenInput = document.getElementById(targetId);
        
        input.addEventListener('input', function(e) {
            let val = this.value.replace(/[^0-9]/g, '');
            hiddenInput.value = val || 0;
            if(val) {
                this.value = parseInt(val, 10).toLocaleString('id-ID');
            } else {
                this.value = '0';
                hiddenInput.value = 0;
            }
        });

        // Initialize display
        let initialVal = hiddenInput.value || 0;
        if(initialVal > 0) {
            input.value = parseInt(initialVal, 10).toLocaleString('id-ID');
        }
    });
});
</script>
@endsection
