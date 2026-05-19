@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h4 class="mb-0" style="color: var(--smancir-blue, #0d6efd); font-weight: 700;">Edit Anggota Koperasi</h4>
        <a href="{{ route('anggota.index') }}" class="btn btn-outline-secondary btn-sm fw-bold">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left me-1" viewBox="0 0 16 16">
              <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
            </svg>
            Kembali
        </a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <div class="card-header text-white py-3" style="background: linear-gradient(135deg, var(--smancir-blue, #0d6efd) 0%, #0056b3 100%);">
        <h5 class="mb-0 fw-bold" style="font-size: 16px;"><i class="bi bi-person-fill-gear me-2"></i>Formulir Edit Anggota</h5>
    </div>
    <div class="card-body p-4">
        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('anggota.update', $anggotum) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="kode_anggota" class="form-label fw-bold">No Anggota <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="kode_anggota" name="kode_anggota" value="{{ old('kode_anggota', $anggotum->kode_anggota) }}" required placeholder="Contoh: ANG-001">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="nama_anggota" class="form-label fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nama_anggota" name="nama_anggota" value="{{ old('nama_anggota', $anggotum->nama_anggota) }}" required placeholder="Masukkan Nama Lengkap">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="jenis_anggota" class="form-label fw-bold">Jenis Anggota <span class="text-danger">*</span></label>
                    <select class="form-select" id="jenis_anggota" name="jenis_anggota" required>
                        <option value="" disabled>-- Pilih Jenis Anggota --</option>
                        <option value="guru" {{ old('jenis_anggota', $anggotum->jenis_anggota) == 'guru' ? 'selected' : '' }}>Guru / Pegawai</option>
                        <option value="siswa" {{ old('jenis_anggota', $anggotum->jenis_anggota) == 'siswa' ? 'selected' : '' }}>Siswa</option>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Jenis Kelamin <span class="text-danger">*</span></label>
                    <select name="jenis_kelamin" class="form-select" required>
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="L" {{ old('jenis_kelamin', $anggotum->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('jenis_kelamin', $anggotum->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Kelas (Hanya untuk Siswa)</label>
                    <input type="text" name="kelas" class="form-control" value="{{ old('kelas', $anggotum->kelas) }}" placeholder="MIPA 1 / IPS 2">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="no_hp" class="form-label fw-bold">No. HP / WhatsApp</label>
                    <input type="text" class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp', $anggotum->no_hp) }}" placeholder="Contoh: 081234567890">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label fw-bold">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $anggotum->email) }}" placeholder="Contoh: email@contoh.com">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label fw-bold">Ubah Password Akun Pengguna</label>
                    <input type="text" class="form-control" id="password" name="password" value="{{ old('password') }}" placeholder="Kosongkan jika tidak ingin mengubah password">
                    <div class="form-text" style="font-size: 11px;">Jika dikosongkan, password tidak akan diubah. Berlaku untuk menu login/akun pengguna.</div>
                </div>
                
                <div class="col-md-12 mb-3">
                    <label for="alamat" class="form-label fw-bold">Alamat Lengkap</label>
                    <textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap anggota">{{ old('alamat', $anggotum->alamat) }}</textarea>
                </div>

                <div class="col-md-6 mb-4">
                    <label for="status" class="form-label fw-bold">Status Keanggotaan <span class="text-danger">*</span></label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="aktif" {{ old('status', $anggotum->status) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status', $anggotum->status) == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end border-top pt-3">
                <button type="reset" class="btn btn-light border-0 shadow-sm me-2">Reset</button>
                <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm" style="background-color: var(--smancir-blue, #0d6efd);">
                    <i class="bi bi-save me-1"></i> Perbarui Data
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
