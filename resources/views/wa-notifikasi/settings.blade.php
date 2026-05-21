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
                    
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">Koneksi API (Fonnte)</h5>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary">Token API Fonnte</label>
                        <input type="text" name="fonnte_token" class="form-control" value="{{ $setting->fonnte_token }}" placeholder="Masukkan token Fonnte Anda di sini...">
                        <div class="form-text">Dapatkan token di <a href="https://fonnte.com" target="_blank">fonnte.com</a>. Biarkan kosong jika ingin mematikan pengiriman WA.</div>
                    </div>
                    
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" {{ $setting->is_active ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-dark" for="is_active">Aktifkan Pengiriman WhatsApp Otomatis</label>
                    </div>

                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">Template Pesan</h5>
                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        <i class="fa-solid fa-info-circle me-1"></i> <strong>Variabel yang tersedia:</strong><br>
                        <code>{nama}</code> : Nama Anggota<br>
                        <code>{nominal}</code> : Nominal Transaksi (sudah diformat Rp)<br>
                        <code>{tanggal}</code> : Waktu Transaksi<br>
                        Tambahan khusus Simpanan: <code>{jenis_simpanan}</code>, <code>{saldo}</code><br>
                        Tambahan khusus Angsuran: <code>{angsuran_ke}</code>, <code>{sisa_pinjaman}</code>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary"><i class="fa-solid fa-wallet text-primary me-1"></i> Template Transaksi Simpanan</label>
                        <textarea name="template_simpanan" class="form-control" rows="5" required>{{ $setting->template_simpanan }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary"><i class="fa-solid fa-hand-holding-dollar text-success me-1"></i> Template Pencairan Pinjaman</label>
                        <textarea name="template_pinjaman" class="form-control" rows="5" required>{{ $setting->template_pinjaman }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary"><i class="fa-solid fa-money-bill-transfer text-warning me-1"></i> Template Pembayaran Angsuran</label>
                        <textarea name="template_angsuran" class="form-control" rows="5" required>{{ $setting->template_angsuran }}</textarea>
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
                    1. Pastikan Anda memiliki akun <strong>Fonnte</strong> yang aktif.<br>
                    2. Masukkan Token API pada form di samping.<br>
                    3. Setiap kali Anda menambahkan data <strong>Simpanan Masuk</strong>, <strong>Pencairan Pinjaman</strong>, atau <strong>Pembayaran Angsuran</strong>, sistem akan secara otomatis membuat draf pesan di antrean berdasarkan template yang diatur di sini.<br>
                    4. Anda bisa melihat draf pesan di halaman <a href="{{ route('wa-notifikasi.index') }}">Notifikasi WA</a>.<br>
                    5. Klik <strong>"Kirim Semua Pending"</strong> untuk mengirim pesan-pesan tersebut secara massal tanpa membuat website menjadi lambat.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
