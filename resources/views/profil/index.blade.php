@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h4 class="mb-0" style="color: var(--smancir-blue, #0d6efd); font-weight: 700;">Profil Saya</h4>
        @if(auth()->check() && auth()->user()->role == 'guru')
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary fw-bold px-3" style="border-radius: 8px;">
                <i class="fa-solid fa-arrow-left me-1"></i> KEMBALI
            </a>
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 rounded-3 mb-4" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
            <div class="card-header text-white py-3" style="background: linear-gradient(135deg, var(--smancir-blue, #0d6efd) 0%, #0056b3 100%);">
                <h5 class="mb-0 fw-bold" style="font-size: 16px;"><i class="bi bi-person-circle me-2"></i>Informasi Akun</h5>
            </div>
            <div class="card-body p-4">
                <table class="table table-borderless">
                    <tr>
                        <th width="30%">Nama</th>
                        <td width="5%">:</td>
                        <td>{{ $user->name }}</td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td>:</td>
                        <td>{{ $user->email }}</td>
                    </tr>
                    <tr>
                        <th>Role / Posisi</th>
                        <td>:</td>
                        <td><span class="badge bg-secondary text-uppercase">{{ str_replace('_', ' ', $user->role) }}</span></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm border-0 rounded-3 mb-4" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
            <div class="card-header text-white py-3" style="background: linear-gradient(135deg, var(--smancir-blue, #0d6efd) 0%, #0056b3 100%);">
                <h5 class="mb-0 fw-bold" style="font-size: 16px;"><i class="bi bi-shield-lock-fill me-2"></i>Ubah Password</h5>
            </div>
            <div class="card-body p-4">
                @if (session('success'))
                    <div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('profil.password') }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-bold">Password Saat Ini</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold">Password Baru</label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                    </div>
                    
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-bold">Konfirmasi Password Baru</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required minlength="6">
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm" style="background-color: var(--smancir-blue, #0d6efd);">
                            <i class="bi bi-save me-1"></i> Simpan Password Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
