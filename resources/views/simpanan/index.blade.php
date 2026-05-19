@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h4 class="mb-0" style="color: var(--smancir-blue, #0d6efd); font-weight: 700;">Data Simpanan Koperasi</h4>
        <a href="{{ route('simpanan.create') }}" class="btn btn-light btn-sm fw-bold shadow-sm" style="color: var(--smancir-blue, #0d6efd);">
            <i class="bi bi-plus-circle me-1"></i> Tambah Simpanan
        </a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <div class="card-body p-4 text-center">
        <h5 class="text-muted">Modul Simpanan Backend Berhasil Diinstal!</h5>
        <p class="mb-0">Controller, Migration, dan Model sudah bekerja. Tampilan tabel sedang disiapkan sesuai permintaan selanjutnya.</p>
    </div>
</div>
@endsection
