@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-6">
        <a href="{{ route('seragam.index') }}" class="text-decoration-none text-muted mb-2 d-inline-block" style="font-size: 13px;">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Penjualan Seragam
        </a>
        <h4 class="mb-0 fw-bold" style="color: var(--primary);">Konfirmasi Pembayaran</h4>
        <div class="text-muted" style="font-size: 13px;">Daftar pembayaran siswa yang menunggu verifikasi</div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="font-size: 13px;">
    <i class="fa-solid fa-check-circle me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr style="font-size: 12px;">
                        <th class="text-center" width="50">NO</th>
                        <th>NAMA SISWA (NISN)</th>
                        <th>TAHUN PELAJARAN</th>
                        <th>TGL TRANSFER</th>
                        <th class="text-end">NOMINAL TRANSFER</th>
                        <th class="text-center">BUKTI</th>
                        <th class="text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingPayments as $index => $payment)
                    <tr style="font-size: 13px;">
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>
                            <div class="fw-bold text-primary">{{ $payment->penjualan->nama_siswa ?? '-' }}</div>
                            <div class="text-muted" style="font-size: 11px;">NISN: {{ $payment->penjualan->nisn ?? '-' }}</div>
                        </td>
                        <td>{{ $payment->penjualan->setting->tahun_pelajaran ?? '-' }}</td>
                        <td>{{ $payment->tanggal_bayar ? $payment->tanggal_bayar->format('d/m/Y') : '-' }}</td>
                        <td class="text-end fw-bold text-success">
                            Rp {{ number_format($payment->nominal_transfer ?? $payment->jumlah_bayar, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($payment->bukti_transfer)
                                <button type="button" class="btn btn-sm btn-outline-info" onclick="showBukti('{{ asset('storage/' . $payment->bukti_transfer) }}')">
                                    <i class="fa-solid fa-image me-1"></i> Lihat
                                </button>
                            @else
                                <span class="text-muted fst-italic">Tidak ada</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-success fw-bold d-inline-block" onclick="showVerifikasiModal({{ $payment->id }}, '{{ $payment->penjualan->nama_siswa ?? '-' }}')">
                                <i class="fa-solid fa-check me-1"></i> Verifikasi
                            </button>
                            <form action="{{ route('seragam.konfirmasi.tolak', $payment->id) }}" method="POST" class="d-inline-block ms-1">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger fw-bold" onclick="return confirm('Tolak pembayaran ini?')">
                                    <i class="fa-solid fa-times"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-check-circle" style="font-size: 40px; color: #cbd5e1; margin-bottom: 12px;"></i>
                            <div class="fw-bold" style="font-size: 15px;">Semua Beres!</div>
                            <div style="font-size: 13px;">Tidak ada konfirmasi pembayaran yang tertunda.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Bukti --}}
<div class="modal fade" id="modalBukti" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border: none;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Bukti Transfer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <img id="imgBukti" src="" class="img-fluid rounded shadow-sm" style="max-height: 70vh;" alt="Bukti Transfer">
            </div>
        </div>
    </div>
</div>

{{-- Modal Verifikasi --}}
<div class="modal fade" id="modalVerifikasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: 12px; border: none;">
            <form id="formVerifikasi" method="POST">
                @csrf
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold text-success">Verifikasi Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 pt-2">
                    <div class="mb-3">
                        <p>Anda akan memverifikasi pembayaran untuk <strong id="verifikasiNamaSiswa" class="text-primary"></strong>. Pastikan dana sudah masuk ke rekening koperasi.</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary" style="font-size: 13px;">Keterangan / Jadwal Pengukuran Seragam (Opsional)</label>
                        <input type="text" class="form-control" name="jadwal_pengukuran" placeholder="Contoh: Pengukuran dilakukan pada hari Senin, 10 Juli 2026 jam 08:00 WIB di Koperasi">
                        <small class="text-muted" style="font-size: 11px;">Keterangan ini akan muncul di web portal publik saat siswa mengecek status pembayarannya.</small>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold"><i class="fa-solid fa-check me-1"></i> Konfirmasi & Verifikasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showBukti(url) {
    document.getElementById('imgBukti').src = url;
    new bootstrap.Modal(document.getElementById('modalBukti')).show();
}

function showVerifikasiModal(id, nama) {
    document.getElementById('verifikasiNamaSiswa').textContent = nama;
    document.getElementById('formVerifikasi').action = '/seragam/konfirmasi/' + id + '/verifikasi';
    new bootstrap.Modal(document.getElementById('modalVerifikasi')).show();
}
</script>
@endsection
