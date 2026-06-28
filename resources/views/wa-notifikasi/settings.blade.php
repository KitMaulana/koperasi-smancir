@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('wa-notifikasi.index') }}" class="text-decoration-none text-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
        <h4 class="fw-bold text-dark mt-2"><i class="fa-solid fa-gear text-primary me-2"></i> Pengaturan WhatsApp</h4>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                
                @if(session('success'))
                    <div class="alert alert-success rounded-3 shadow-sm border-0 border-start border-5 border-success mb-4">
                        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                    </div>
                @endif
                
                @if($errors->any())
                    <div class="alert alert-danger rounded-3 shadow-sm border-0 border-start border-5 border-danger mb-4">
                        <ul class="mb-0">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('wa-notifikasi.settings.save') }}" method="POST">
                    @csrf
                    
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">Koneksi API Kirimin.id</h5>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary">API Key Kirimin.id</label>
                        <input type="text" name="kirimin_api_key" class="form-control" value="{{ $setting->kirimin_api_key }}" placeholder="Masukkan API Key Kirimin.id (kgw_live_...)">
                        <div class="form-text">Dapatkan API Key di dashboard Kirimin.id pada tab <strong>API Keys</strong>.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary">WhatsApp Device ID (Kirimin.id WABA)</label>
                        <input type="text" name="kirimin_device_id" class="form-control" value="{{ $setting->kirimin_device_id }}" placeholder="Masukkan WhatsApp Device ID (clxyz...)">
                        <div class="form-text">Dapatkan Device ID di dashboard Kirimin.id pada tab/halaman integrasi WhatsApp Anda (contoh: <code>clxyz001wba</code>).</div>
                    </div>

                    <!-- Hidden legacy Fonnte token input to satisfy validation or database requirements -->
                    <input type="hidden" name="fonnte_token" value="{{ $setting->fonnte_token }}">
                    
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" {{ $setting->is_active ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-dark" for="is_active">Aktifkan Pengiriman WhatsApp Otomatis</label>
                    </div>

                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">Template Pesan & ID WABA</h5>
                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        <i class="fa-solid fa-info-circle me-1"></i> <strong>Penting untuk Kirimin.id (WABA):</strong><br>
                        Pastikan variabel di dashboard Kirimin.id diurutkan dengan benar (mulai dari <code>1</code>). Format teks di bawah ini digunakan untuk menampilkan pratinjau (*preview*) pesan di riwayat pengiriman website.
                    </div>

                    <!-- SIMPANAN -->
                    <div class="card border bg-light shadow-sm rounded-3 mb-4">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-wallet me-1"></i> Notifikasi Simpanan</h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold text-secondary text-xs">ID Template Simpanan (di Kirimin.id)</label>
                                <input type="text" name="template_simpanan_id" class="form-control" value="{{ $setting->template_simpanan_id }}" required placeholder="Contoh: notifikasi_simpanan">
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-bold text-secondary">Format Pratinjau Pesan</label>
                                <textarea name="template_simpanan" class="form-control" rows="4" required>{{ $setting->template_simpanan }}</textarea>
                                <div class="form-text" style="font-size: 11px;">Variabel tersedia: <code>{nama}</code> (1), <code>{jenis_simpanan}</code> (2), <code>{nominal}</code> (3), <code>{tanggal}</code> (4)</div>
                            </div>
                        </div>
                    </div>

                    <!-- PINJAMAN -->
                    <div class="card border bg-light shadow-sm rounded-3 mb-4">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-hand-holding-dollar me-1"></i> Notifikasi Pencairan Pinjaman</h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold text-secondary">ID Template Pinjaman (di Kirimin.id)</label>
                                <input type="text" name="template_pinjaman_id" class="form-control" value="{{ $setting->template_pinjaman_id }}" required placeholder="Contoh: notifikasi_pinjaman">
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-bold text-secondary">Format Pratinjau Pesan</label>
                                <textarea name="template_pinjaman" class="form-control" rows="4" required>{{ $setting->template_pinjaman }}</textarea>
                                <div class="form-text" style="font-size: 11px;">Variabel tersedia: <code>{nama}</code> (1), <code>{nominal}</code> (2), <code>{tanggal}</code> (3)</div>
                            </div>
                        </div>
                    </div>

                    <!-- ANGSURAN -->
                    <div class="card border bg-light shadow-sm rounded-3 mb-4">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-warning mb-3"><i class="fa-solid fa-money-bill-transfer me-1"></i> Notifikasi Pembayaran Angsuran</h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold text-secondary">ID Template Angsuran (di Kirimin.id)</label>
                                <input type="text" name="template_angsuran_id" class="form-control" value="{{ $setting->template_angsuran_id }}" required placeholder="Contoh: notifikasi_angsuran">
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-bold text-secondary">Format Pratinjau Pesan</label>
                                <textarea name="template_angsuran" class="form-control" rows="4" required>{{ $setting->template_angsuran }}</textarea>
                                <div class="form-text" style="font-size: 11px;">Variabel tersedia: <code>{nama}</code> (1), <code>{nominal}</code> (2), <code>{tanggal}</code> (3)</div>
                            </div>
                        </div>
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold shadow px-5">
                            <i class="fa-solid fa-save me-2"></i> Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 bg-light rounded-4">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-question text-info me-2"></i> Cara Kerja</h5>
                <p class="text-secondary small" style="line-height: 1.6;">
                    1. Pastikan Anda memiliki akun <strong>Kirimin.id</strong> dengan perangkat WhatsApp yang sudah aktif.<br>
                    2. Buat template pesan (Simpanan, Pinjaman, Angsuran) di dashboard Kirimin.id dengan struktur variabel berurutan <code>{{1}}</code>, <code>{{2}}</code>, dst.<br>
                    3. Masukkan <strong>API Key</strong> dan masing-masing <strong>ID Template</strong> yang sudah disetujui pada form di samping.<br>
                    4. Setiap kali terjadi transaksi baru, sistem akan otomatis menyusun pesan draf ke antrean.<br>
                    5. Anda bisa melihat status dan mengirim pesan-pesan tersebut di halaman <a href="{{ route('wa-notifikasi.index') }}">Notifikasi WA</a> secara massal.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
