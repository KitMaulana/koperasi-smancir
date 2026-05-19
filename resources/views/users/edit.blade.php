@extends('layouts.app')

@section('content')
<div class="row mb-3">
    <div class="col-12">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Formulir Pengguna</h4>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-4">
        <form action="{{ route('users.update', $user->id) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="form-label fw-bold" style="font-size: 14px;">Nama Pengguna</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold" style="font-size: 14px;">Posisi</label>
                    <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                        <option value="admin" {{ old('role', $user->role) == 'admin' ? 'selected' : '' }}>Admin (Super)</option>
                        <option value="admin_ksp" {{ old('role', $user->role) == 'admin_ksp' ? 'selected' : '' }}>Admin KSP</option>
                        <option value="admin_kopmart" {{ old('role', $user->role) == 'admin_kopmart' ? 'selected' : '' }}>Admin Kopmart</option>
                        <option value="admin_tabsis" {{ old('role', $user->role) == 'admin_tabsis' ? 'selected' : '' }}>Admin Tabsis</option>
                        <option value="admin_psas" {{ old('role', $user->role) == 'admin_psas' ? 'selected' : '' }}>Admin PSAS</option>
                        <option value="guru" {{ old('role', $user->role) == 'guru' ? 'selected' : '' }}>Guru</option>
                        <option value="siswa" {{ old('role', $user->role) == 'siswa' ? 'selected' : '' }}>Siswa</option>
                    </select>
                    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold" style="font-size: 14px;">Username</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-2">
                <label class="form-label fw-bold" style="font-size: 14px;">Kata Sandi</label>
                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="••••••••••••">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="text-muted mb-4" style="font-size: 12px;">Biarkan kosong jika tidak ingin mengubah kata sandi</div>

            <div class="mb-5">
                <label class="form-label fw-bold" style="font-size: 14px;">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••••••">
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('users.index') }}" class="btn text-muted" style="font-weight: 600;">Batal</a>
                <button type="submit" class="btn btn-primary px-4 shadow-sm btn-primary-custom" style="font-weight: 600; border-radius: 6px;">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
