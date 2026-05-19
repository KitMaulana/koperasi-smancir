@extends('layouts.app')

@section('content')
<div class="row mb-3">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Data Pengguna</h4>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body">
        
        <!-- Top Toolbar -->
        <div class="row mb-3">
            <div class="col-md-6 d-flex gap-2">
                <form action="{{ route('users.index') }}" method="GET" class="d-flex gap-2 w-100">
                    <select name="role" class="form-select w-auto" onchange="this.form.submit()">
                        <option value="">Semua Posisi</option>
                        <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin (Super)</option>
                        <option value="admin_ksp" {{ request('role') == 'admin_ksp' ? 'selected' : '' }}>Admin KSP</option>
                        <option value="admin_kopmart" {{ request('role') == 'admin_kopmart' ? 'selected' : '' }}>Admin Kopmart</option>
                        <option value="admin_tabsis" {{ request('role') == 'admin_tabsis' ? 'selected' : '' }}>Admin Tabsis</option>
                        <option value="admin_psas" {{ request('role') == 'admin_psas' ? 'selected' : '' }}>Admin PSAS</option>
                        <option value="guru" {{ request('role') == 'guru' ? 'selected' : '' }}>Guru</option>
                        <option value="siswa" {{ request('role') == 'siswa' ? 'selected' : '' }}>Siswa</option>
                    </select>
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Cari pengguna berdasarkan nama atau email..." name="search" value="{{ request('search') }}">
                        <button class="btn btn-primary btn-primary-custom" type="submit"><i class="fa-solid fa-search"></i></button>
                    </div>
                </form>
            </div>
            <div class="col-md-6 d-flex justify-content-md-end gap-2 mt-2 mt-md-0">
                <button type="button" class="btn btn-success" style="font-weight: 600;" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                    Import Excel
                </button>
                <a href="{{ route('users.create') }}" class="btn btn-primary btn-primary-custom" style="font-weight: 600;">Tambah</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="5%">NO</th>
                        <th width="40%">PENGGUNA</th>
                        <th width="25%">POSISI</th>
                        <th width="30%">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $user)
                    <tr>
                        <td>{{ $users->firstItem() + $index }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                                <div>
                                    <div class="fw-bold">{{ $user->name }}</div>
                                    <div class="text-muted" style="font-size: 12px;">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-uppercase fw-bold" style="font-size: 12px; color: #555;">
                            {{ str_replace('_', ' ', $user->role) }}
                        </td>
                        <td>
                            <a href="{{ route('users.edit', $user->id) }}" class="btn btn-warning btn-sm text-white px-3" style="font-weight: 600; border-radius: 6px;">
                                <i class="fa-solid fa-edit me-1"></i> Edit
                            </a>
                            <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm px-3" style="font-weight: 600; border-radius: 6px;">
                                    <i class="fa-solid fa-trash me-1"></i> Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center py-4">Belum ada data pengguna.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end mt-3">
            {{ $users->links() }}
        </div>

    </div>
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius: 12px;">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold" id="importExcelModalLabel">Import Pengguna via Excel</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        
        <div class="mb-4 d-flex justify-content-between align-items-center bg-light p-3 rounded">
            <span style="font-size: 14px; font-weight: 600;">Download Template Excel:</span>
            <a href="{{ route('users.template') }}" class="btn btn-primary btn-sm px-3 shadow-sm" style="border-radius: 6px;">
                <i class="fa-solid fa-download me-1"></i> Download
            </a>
        </div>

        <form action="{{ route('users.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label class="form-label" style="font-size: 14px; font-weight: 600;">Upload File Excel:</label>
                <input class="form-control" type="file" name="file" accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" required>
            </div>
            
            <div class="d-flex justify-content-end gap-2 mt-4">
                <button type="button" class="btn border shadow-sm px-4" data-bs-dismiss="modal" style="background-color: #e2e8f0; font-weight: 600;">Batal</button>
                <button type="submit" class="btn btn-success px-4 shadow-sm" style="font-weight: 600;">Upload</button>
            </div>
        </form>

      </div>
    </div>
  </div>
</div>

@endsection
