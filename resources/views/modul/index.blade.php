@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-6">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);"><i class="fa-solid fa-book me-2"></i>Penjualan Modul Pelajaran</h4>
        <div class="text-muted" style="font-size: 13px;">Pilih tahun pelajaran untuk mengelola penjualan modul pelajaran</div>
    </div>
    <div class="col-md-6 text-end">
        <button type="button" class="btn btn-primary fw-bold px-4" data-bs-toggle="modal" data-bs-target="#modalTambahTahun" style="border-radius: 8px;">
            <i class="fa-solid fa-plus me-1"></i> Tambah Tahun Pelajaran
        </button>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show py-2" role="alert" style="font-size: 13px;">
    <i class="fa-solid fa-check-circle me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show py-2" role="alert" style="font-size: 13px;">
    <i class="fa-solid fa-exclamation-circle me-1"></i> {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if($settings->isEmpty())
<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body text-center py-5">
        <i class="fa-solid fa-book text-muted mb-3" style="font-size: 48px;"></i>
        <h5 class="text-muted fw-bold">Belum Ada Tahun Pelajaran</h5>
        <p class="text-muted" style="font-size: 13px;">Klik tombol "Tambah Tahun Pelajaran" untuk memulai konfigurasi penjualan modul pelajaran.</p>
    </div>
</div>
@else
<div class="row">
    @foreach($settings as $setting)
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 rounded-3 h-100" style="transition: transform 0.2s; cursor: pointer;"
             onmouseenter="this.style.transform='translateY(-4px)'" onmouseleave="this.style.transform='none'">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                            <i class="fa-solid fa-calendar-alt me-2"></i>{{ $setting->tahun_pelajaran }}
                        </h5>
                        <div class="text-muted" style="font-size: 11px;">
                            {{ count($setting->jenis_modul ?? []) }} jenis modul | Paket: Rp {{ number_format($setting->harga_paket, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm border-0" data-bs-toggle="dropdown" style="border-radius: 50%; width: 32px; height: 32px; padding: 0;">
                            <i class="fa-solid fa-ellipsis-v"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size: 13px;">
                            <li>
                                <button class="dropdown-item" onclick="openEditSetting({{ json_encode($setting) }})">
                                    <i class="fa-solid fa-pen me-2 text-warning"></i> Edit Setting
                                </button>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('modul.setting.destroy', $setting->id) }}" method="POST" onsubmit="return confirm('Hapus tahun {{ $setting->tahun_pelajaran }}? Semua data siswa & pembayaran di tahun ini akan ikut terhapus.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="fa-solid fa-trash me-2"></i> Hapus Tahun
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- Badges jenis modul --}}
                <div class="mb-3">
                    @foreach($setting->jenis_modul ?? [] as $jm)
                    <span class="badge bg-primary bg-opacity-10 text-primary me-1 mb-1" style="font-size: 10px; font-weight: 600;">{{ $jm }}</span>
                    @endforeach
                </div>

                {{-- Stats --}}
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="bg-light rounded-2 p-2 text-center">
                            <div class="fw-bold" style="font-size: 18px; color: var(--smancir-blue);">{{ $setting->total_siswa }}</div>
                            <div class="text-muted" style="font-size: 10px; font-weight: 600;">TOTAL SISWA</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="bg-success bg-opacity-10 rounded-2 p-2 text-center">
                            <div class="fw-bold text-success" style="font-size: 18px;">{{ $setting->total_lunas }}</div>
                            <div class="text-muted" style="font-size: 10px; font-weight: 600;">LUNAS</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="bg-success bg-opacity-10 rounded-2 p-2 text-center">
                            <div class="fw-bold text-success" style="font-size: 12px;">Rp {{ number_format($setting->total_dana_masuk, 0, ',', '.') }}</div>
                            <div class="text-muted" style="font-size: 10px; font-weight: 600;">DANA MASUK</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="bg-danger bg-opacity-10 rounded-2 p-2 text-center">
                            <div class="fw-bold text-danger" style="font-size: 12px;">Rp {{ number_format($setting->total_hutang, 0, ',', '.') }}</div>
                            <div class="text-muted" style="font-size: 10px; font-weight: 600;">TOTAL HUTANG</div>
                        </div>
                    </div>
                </div>

                <a href="{{ route('modul.detail', $setting->id) }}" class="btn btn-primary w-100 fw-bold" style="border-radius: 8px;">
                    <i class="fa-solid fa-arrow-right me-1"></i> Kelola Penjualan
                </a>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- Modal Tambah Tahun Pelajaran --}}
<div class="modal fade" id="modalTambahTahun" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('modul.setting.store') }}" method="POST">
            @csrf
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-2 text-primary"></i>Tambah Tahun Pelajaran Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Tahun Pelajaran</label>
                        <input type="text" class="form-control" name="tahun_pelajaran" required placeholder="Contoh: 2026/2027">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jenis Modul yang Dijual</label>
                        <textarea class="form-control" name="jenis_modul_text" required rows="3" placeholder="Ketik nama modul dipisah koma.&#10;Contoh: Matematika, Fisika, Kimia, Biologi, Bahasa Inggris"></textarea>
                        <div class="form-text" style="font-size: 11px;">Pisahkan dengan koma. Admin bebas menentukan jenis modul tiap tahun.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Harga Paket (Rp)</label>
                        <input type="text" class="form-control format-rupiah-setting" data-target="realHargaPaket" placeholder="Contoh: 500.000">
                        <input type="hidden" name="harga_paket" id="realHargaPaket" value="0" required>
                        <div class="form-text" style="font-size: 11px;">Harga satu set (paket) untuk seluruh modul. Untuk siswa satuan, admin bisa set tagihan manual per siswa.</div>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Simpan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Tahun Pelajaran --}}
<div class="modal fade" id="modalEditSetting" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditSetting" method="POST">
            @csrf @method('PUT')
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen me-2 text-warning"></i>Edit Setting Tahun</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Tahun Pelajaran</label>
                        <input type="text" class="form-control" name="tahun_pelajaran" id="editTahun" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Jenis Modul</label>
                        <textarea class="form-control" name="jenis_modul_text" id="editJenis" required rows="3"></textarea>
                        <div class="form-text" style="font-size: 11px;">Pisahkan dengan koma.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:14px; font-weight:600;">Harga Paket (Rp)</label>
                        <input type="text" class="form-control format-rupiah-setting" data-target="realEditHargaPaket" id="editHargaPaketDisplay">
                        <input type="hidden" name="harga_paket" id="realEditHargaPaket" required>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-warning px-4 fw-bold text-white">Update</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.format-rupiah-setting').forEach(input => {
        const hiddenInput = document.getElementById(input.getAttribute('data-target'));
        input.addEventListener('input', function() {
            let val = this.value.replace(/[^0-9]/g, '');
            hiddenInput.value = val;
            if(val) this.value = parseInt(val, 10).toLocaleString('id-ID');
            else this.value = '';
        });
    });
});

function openEditSetting(setting) {
    document.getElementById('formEditSetting').action = '/modul/setting/' + setting.id;
    document.getElementById('editTahun').value = setting.tahun_pelajaran;

    let jenisList = setting.jenis_modul;
    if (typeof jenisList === 'string') jenisList = JSON.parse(jenisList);
    document.getElementById('editJenis').value = jenisList.join(', ');

    let harga = parseInt(setting.harga_paket) || 0;
    document.getElementById('realEditHargaPaket').value = harga;
    document.getElementById('editHargaPaketDisplay').value = harga > 0 ? harga.toLocaleString('id-ID') : '';

    new bootstrap.Modal(document.getElementById('modalEditSetting')).show();
}
</script>
@endsection
