@extends('layouts.app')

@section('title', 'Pengaturan Web Seragam')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-gear me-2 text-primary"></i>Pengaturan Web Seragam</h4>
            <p class="text-muted mb-0" style="font-size: 13px;">Kelola konten dan akses portal publik pemesanan seragam</p>
        </div>
        <a href="{{ url('/pesan-seragam') }}" target="_blank" class="btn btn-outline-primary btn-sm fw-bold" style="border-radius: 10px;">
            <i class="fa-solid fa-external-link-alt me-1"></i> Buka Web Publik
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; font-weight: 600;">
        <i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(!$setting)
    <div class="card shadow-sm border-0" style="border-radius: 16px;">
        <div class="card-body text-center py-5">
            <i class="fa-solid fa-exclamation-triangle text-warning" style="font-size: 48px;"></i>
            <h5 class="fw-bold mt-3">Belum Ada Tahun Pelajaran Aktif</h5>
            <p class="text-muted">Silakan buat tahun pelajaran terlebih dahulu di menu <b>Manajemen Web Seragam → Data Penjualan</b>.</p>
            <a href="{{ route('seragam.index') }}" class="btn btn-primary fw-bold" style="border-radius: 10px;">
                <i class="fa-solid fa-arrow-right me-1"></i> Buka Data Penjualan
            </a>
        </div>
    </div>
    @else
    <form action="{{ route('setting-web-seragam.update') }}" method="POST">
        @csrf

        <input type="hidden" name="setting_id" value="{{ $setting->id }}">

        <div class="row g-4">
            {{-- Kolom Kiri: Pengaturan Utama --}}
            <div class="col-lg-7">
                {{-- Card 1: Informasi Tahun Pelajaran --}}
                <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-calendar-alt text-primary me-2"></i>Informasi Tahun Pelajaran Aktif</h6>
                        <p class="text-muted mb-0" style="font-size: 12px;">Data ini akan tampil di portal publik siswa</p>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">Tahun Pelajaran</label>
                                <input type="text" name="tahun_pelajaran" class="form-control fw-bold @error('tahun_pelajaran') is-invalid @enderror" 
                                       value="{{ old('tahun_pelajaran', $setting->tahun_pelajaran) }}" 
                                       placeholder="Contoh: 2026/2027" style="border-radius: 10px;">
                                @error('tahun_pelajaran')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold" style="font-size: 13px;">Harga Paket Seragam (Rp)</label>
                                <input type="number" name="harga_paket" class="form-control fw-bold @error('harga_paket') is-invalid @enderror" 
                                       value="{{ old('harga_paket', (int)$setting->harga_paket) }}" 
                                       placeholder="1350000" style="border-radius: 10px;">
                                @error('harga_paket')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label fw-bold" style="font-size: 13px;">Deskripsi Paket (Tampil di Portal Publik)</label>
                            <textarea name="deskripsi_publik" class="form-control @error('deskripsi_publik') is-invalid @enderror" 
                                      rows="4" placeholder="Contoh:&#10;Seragam Putih Abu&#10;Seragam Pramuka&#10;Seragam Olahraga&#10;Dasi & Ikat Pinggang" 
                                      style="border-radius: 10px; font-size: 13px;">{{ old('deskripsi_publik', $setting->deskripsi_publik) }}</textarea>
                            <div class="form-text" style="font-size: 11px;">Pisahkan per baris untuk setiap item paket.</div>
                            @error('deskripsi_publik')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Card 2: WhatsApp Admin --}}
                <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                        <h6 class="fw-bold mb-1"><i class="fa-brands fa-whatsapp text-success me-2"></i>Kontak WhatsApp Petugas</h6>
                        <p class="text-muted mb-0" style="font-size: 12px;">Nomor dan pesan default saat siswa klik "Hubungi Petugas"</p>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold" style="font-size: 13px;">Nomor WhatsApp Admin</label>
                            <div class="input-group" style="border-radius: 10px; overflow: hidden;">
                                <span class="input-group-text bg-light fw-bold" style="font-size: 13px;">+</span>
                                <input type="text" name="no_wa_admin" class="form-control fw-bold @error('no_wa_admin') is-invalid @enderror" 
                                       value="{{ old('no_wa_admin', $setting->no_wa_admin) }}" 
                                       placeholder="6281234567890" inputmode="numeric">
                            </div>
                            <div class="form-text" style="font-size: 11px;">Format: 6281234567890 (tanpa + atau spasi)</div>
                            @error('no_wa_admin')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div>
                            <label class="form-label fw-bold" style="font-size: 13px;">Pesan Default WhatsApp</label>
                            <textarea name="pesan_wa_default" class="form-control @error('pesan_wa_default') is-invalid @enderror" 
                                      rows="3" placeholder="Contoh: Halo koperasi budi utama, saya butuh bantuan terkait seragam" 
                                      style="border-radius: 10px; font-size: 13px;">{{ old('pesan_wa_default', $setting->pesan_wa_default) }}</textarea>
                            <div class="form-text" style="font-size: 11px;">Pesan ini akan otomatis terisi saat siswa klik tombol "Hubungi Petugas".</div>
                            @error('pesan_wa_default')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Toggle & Info --}}
            <div class="col-lg-5">
                {{-- Card 3: Toggle Portal --}}
                <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-globe text-info me-2"></i>Status Portal Publik</h6>
                        <p class="text-muted mb-0" style="font-size: 12px;">Kontrol akses portal pemesanan seragam online</p>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3" 
                             style="background: {{ $setting->is_portal_aktif ? '#F0FDF4' : '#FEF2F2' }}; border: 2px solid {{ $setting->is_portal_aktif ? '#86EFAC' : '#FECACA' }};">
                            <div>
                                <div class="fw-bold" style="font-size: 14px; color: {{ $setting->is_portal_aktif ? '#166534' : '#991B1B' }};">
                                    <i class="fa-solid {{ $setting->is_portal_aktif ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                    Portal {{ $setting->is_portal_aktif ? 'AKTIF' : 'NONAKTIF' }}
                                </div>
                                <div style="font-size: 11px; color: {{ $setting->is_portal_aktif ? '#15803D' : '#B91C1C' }}; margin-top: 2px;">
                                    {{ $setting->is_portal_aktif ? 'Siswa dapat mengakses portal pemesanan' : 'Portal ditutup, siswa tidak dapat mengakses' }}
                                </div>
                            </div>
                            <div class="form-check form-switch" style="transform: scale(1.5);">
                                <input class="form-check-input" type="checkbox" name="is_portal_aktif" id="togglePortal"
                                       {{ $setting->is_portal_aktif ? 'checked' : '' }}
                                       onchange="updateToggleVisual(this)">
                            </div>
                        </div>
                        <div class="mt-3 p-3 bg-light rounded-3" style="font-size: 12px; color: #64748B;">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Jika portal dinonaktifkan, siswa akan melihat halaman <b>"Mohon Maaf Website Sedang Dalam Perbaikan"</b>.
                        </div>
                    </div>
                </div>

                {{-- Card 4: Info Ringkasan --}}
                <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border-left: 4px solid #3B82F6 !important;">
                    <div class="card-body px-4 py-3">
                        <h6 class="fw-bold mb-3" style="font-size: 14px;"><i class="fa-solid fa-circle-info text-primary me-2"></i>Catatan Penting</h6>
                        <ul style="font-size: 12px; color: #64748B; padding-left: 18px; margin: 0; line-height: 2;">
                            <li>Tahun pelajaran dan harga paket yang diubah di sini akan langsung mempengaruhi portal publik.</li>
                            <li>Harga paket berlaku per tahun pelajaran. Siswa yang terdaftar di tahun berbeda akan mengikuti harga tahun tersebut.</li>
                            <li>Toggle portal berlaku <b>global</b> untuk semua tahun pelajaran.</li>
                            <li>Nomor WhatsApp harus dalam format internasional tanpa tanda <b>+</b>.</li>
                        </ul>
                    </div>
                </div>

                {{-- Card 5: Daftar Tahun Pelajaran --}}
                <div class="card shadow-sm border-0" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-list-ol text-secondary me-2"></i>Semua Tahun Pelajaran</h6>
                    </div>
                    <div class="card-body px-4 pb-4 pt-2">
                        @forelse($allSettings as $s)
                        <div class="d-flex align-items-center justify-content-between py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div>
                                <span class="fw-bold" style="font-size: 13px;">{{ $s->tahun_pelajaran }}</span>
                                <span class="text-muted" style="font-size: 11px;">— Rp {{ number_format($s->harga_paket, 0, ',', '.') }}</span>
                            </div>
                            @if($s->is_active)
                            <span class="badge bg-success" style="font-size: 10px;">AKTIF</span>
                            @else
                            <span class="badge bg-secondary" style="font-size: 10px;">NONAKTIF</span>
                            @endif
                        </div>
                        @empty
                        <p class="text-muted text-center mb-0" style="font-size: 13px;">Belum ada data.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Tombol Simpan --}}
        <div class="mt-4 mb-5">
            <button type="submit" class="btn btn-primary fw-bold px-5 py-3" style="border-radius: 14px; font-size: 15px; box-shadow: 0 4px 15px rgba(10, 61, 115, 0.3);">
                <i class="fa-solid fa-floppy-disk me-2"></i>Simpan Pengaturan
            </button>
        </div>
    </form>
    @endif
</div>

<script>
function updateToggleVisual(checkbox) {
    const wrapper = checkbox.closest('.d-flex');
    const statusText = wrapper.querySelector('.fw-bold');
    const subText = wrapper.querySelector('div[style*="font-size: 11px"]');
    
    if (checkbox.checked) {
        wrapper.style.background = '#F0FDF4';
        wrapper.style.borderColor = '#86EFAC';
        statusText.style.color = '#166534';
        statusText.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Portal AKTIF';
        subText.style.color = '#15803D';
        subText.innerText = 'Siswa dapat mengakses portal pemesanan';
    } else {
        wrapper.style.background = '#FEF2F2';
        wrapper.style.borderColor = '#FECACA';
        statusText.style.color = '#991B1B';
        statusText.innerHTML = '<i class="fa-solid fa-times-circle me-1"></i> Portal NONAKTIF';
        subText.style.color = '#B91C1C';
        subText.innerText = 'Portal ditutup, siswa tidak dapat mengakses';
    }
}
</script>
@endsection
