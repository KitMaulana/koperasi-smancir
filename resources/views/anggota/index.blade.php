@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <h4 class="mb-0" style="color: var(--smancir-blue, #0d6efd); font-weight: 700;">Data Anggota Koperasi</h4>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <div class="card-header text-white d-flex justify-content-between align-items-center py-3" style="background: linear-gradient(135deg, var(--smancir-blue, #0d6efd) 0%, #0056b3 100%);">
        <h5 class="mb-0 fw-bold" style="font-size: 16px;"><i class="bi bi-people-fill me-2"></i>Daftar Anggota</h5>
        <div class="d-flex align-items-center">
            <form action="{{ route('anggota.index') }}" method="GET" class="me-2 d-flex align-items-center">
                @if(request('status_filter'))
                    <input type="hidden" name="status_filter" value="{{ request('status_filter') }}">
                @endif
                @if(request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                    <option value="10" {{ (isset($perPage) && $perPage == 10) ? 'selected' : '' }}>10 Baris</option>
                    <option value="100" {{ (isset($perPage) && $perPage == 100) ? 'selected' : '' }}>100 Baris</option>
                    <option value="1000" {{ (isset($perPage) && $perPage == 1000) ? 'selected' : '' }}>1000 Baris</option>
                </select>
            </form>
            <button type="button" id="btnBulkDelete" class="btn btn-danger btn-sm fw-bold shadow-sm me-2 d-none">
                <i class="fa-solid fa-trash-can me-1"></i> Hapus Terpilih
            </button>
            <a href="{{ route('anggota.create') }}" class="btn btn-light btn-sm fw-bold shadow-sm me-2" style="color: var(--smancir-blue, #0d6efd);">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-plus-circle me-1" viewBox="0 0 16 16">
                    <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/>
                    <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
                </svg>
                Tambah Anggota
            </a>
            <button type="button" class="btn btn-light btn-sm fw-bold shadow-sm me-2" data-bs-toggle="modal" data-bs-target="#importModal" style="color: var(--smancir-blue, #0d6efd);">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-file-earmark-excel me-1" viewBox="0 0 16 16">
                  <path d="M5.884 6.68a.5.5 0 1 0-.768.64L7.349 10l-2.233 2.68a.5.5 0 0 0 .768.64L8 10.781l2.116 2.54a.5.5 0 0 0 .768-.641L8.651 10l2.233-2.68a.5.5 0 0 0-.768-.64L8 9.219l-2.116-2.54z"/>
                  <path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/>
                </svg>
                Import Excel
            </button>
            <a href="{{ route('anggota.export', ['status_filter' => request('status_filter', 'aktif'), 'search' => request('search')]) }}" class="btn btn-light btn-sm fw-bold shadow-sm" style="color: #198754;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-download me-1" viewBox="0 0 16 16">
                    <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                    <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                </svg>
                Export Excel
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        @if (session('success'))
            <div class="alert alert-success m-3 border-0 shadow-sm">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warning m-3 border-0 shadow-sm">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('warning') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger m-3 border-0 shadow-sm">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger m-3 border-0 shadow-sm">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mx-3 mt-3 mb-1 alert alert-light border border-primary border-opacity-25 shadow-sm d-flex align-items-center justify-content-between py-2 px-3 rounded-3" style="background: linear-gradient(90deg, #f0f7ff 0%, #ffffff 100%); font-size: 13px;">
            <div>
                <i class="fa-solid fa-user-shield text-primary me-2"></i>
                <strong>Proteksi Keanggotaan & Akuntansi Aktif:</strong>
                Terdapat <strong>{{ $adminSummary['total_admin_users'] ?? 0 }} Akun Admin / Operator Sistem</strong> yang berfungsi khusus sebagai penginput data sehingga <strong>otomatis tidak dihitung</strong> dalam Jumlah Anggota maupun Perhitungan Akuntansi.
            </div>
            <a href="{{ route('users.index', ['role' => 'admin']) }}" class="btn btn-sm btn-outline-primary fw-semibold ms-2 text-nowrap" style="font-size: 12px;">
                <i class="fa-solid fa-users-gear me-1"></i> Kelola Operator
            </a>
        </div>

        @if(isset($statusFilter) && $statusFilter == 'operator')
            <div class="mx-3 mt-2 mb-1 alert alert-warning border-0 shadow-sm py-2 px-3" style="font-size: 13px;">
                <i class="fa-solid fa-circle-info me-1"></i>
                <strong>Daftar Akun Operator / Admin (Dikecualikan):</strong> Data di bawah ini terdeteksi memiliki hak akses Admin / Operator pada sistem. Seluruh baris di tab ini <strong>dikecualikan secara otomatis</strong> dari Total Anggota Aktif, Simpanan, Pinjaman, dan Laporan Akuntansi. Anda dapat menekan tombol <strong>"Jadikan Operator Murni"</strong> untuk menghapusnya dari tabel anggota tanpa menghapus akun login pengguna.
            </div>
        @endif

        <div class="px-3 pt-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center border-bottom pb-2 gap-3">
            <ul class="nav nav-pills flex-grow-1" id="anggotaTab" role="tablist" style="border-bottom: none !important;">
                <li class="nav-item">
                    <a class="nav-link fw-bold px-4 rounded-pill {{ (!isset($statusFilter) || $statusFilter == 'aktif') ? 'active' : 'text-secondary' }}" 
                       href="{{ route('anggota.index', ['status_filter' => 'aktif', 'per_page' => $perPage, 'search' => request('search')]) }}">
                       <i class="fa-solid fa-user-check me-1"></i> Anggota Aktif <span class="badge bg-light text-primary ms-1">{{ $totalAktif ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item ms-2">
                    <a class="nav-link fw-bold px-4 rounded-pill {{ (isset($statusFilter) && $statusFilter == 'nonaktif') ? 'active bg-secondary' : 'text-secondary' }}" 
                       href="{{ route('anggota.index', ['status_filter' => 'nonaktif', 'per_page' => $perPage, 'search' => request('search')]) }}">
                       <i class="fa-solid fa-user-large-slash me-1"></i> Mantan Anggota <span class="badge bg-light text-secondary ms-1">{{ $totalNonaktif ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item ms-2">
                    <a class="nav-link fw-bold px-4 rounded-pill {{ (isset($statusFilter) && $statusFilter == 'operator') ? 'active bg-dark text-white' : 'text-secondary' }}" 
                       href="{{ route('anggota.index', ['status_filter' => 'operator', 'per_page' => $perPage, 'search' => request('search')]) }}"
                       title="Akun Admin/Operator yang tidak dihitung dalam jumlah anggota & akuntansi">
                       <i class="fa-solid fa-user-shield me-1"></i> Akun Operator / Admin (Dikecualikan) <span class="badge {{ (isset($statusFilter) && $statusFilter == 'operator') ? 'bg-warning text-dark' : 'bg-light text-dark' }} ms-1">{{ $totalOperator ?? 0 }}</span>
                    </a>
                </li>
            </ul>
            <div class="pe-md-2 pb-2 pb-md-0">
                <form action="{{ route('anggota.index') }}" method="GET" class="d-flex">
                    @if(request('status_filter'))
                        <input type="hidden" name="status_filter" value="{{ request('status_filter') }}">
                    @endif
                    @if(request('per_page'))
                        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                    @endif
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" name="search" class="form-control" placeholder="Cari nama..." value="{{ request('search') }}">
                        @if(request('search'))
                            <a href="{{ route('anggota.index', array_filter(request()->except('search'))) }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-center" type="button">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        @endif
                        <button class="btn btn-primary d-flex align-items-center justify-content-center" type="submit" style="background-color: var(--smancir-blue, #0d6efd);">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width: 40px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selectAll">
                                </div>
                            </th>
                            <th>No</th>
                            <th>No Anggota</th>
                            <th>Nama</th>
                            <th>J. Kelamin</th>
                            <th>Jenis Anggota</th>
                            <th>Alamat</th>
                            <th>No Hp</th>
                            <th>Status</th>
                            <th class="pe-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($anggotas as $index => $anggota)
                        <tr>
                            <td class="ps-4">
                                <div class="form-check">
                                    <input class="form-check-input row-checkbox" type="checkbox" name="ids[]" value="{{ $anggota->id }}">
                                </div>
                            </td>
                            <td>{{ $anggotas->firstItem() + $index }}</td>
                        <td class="fw-semibold">{{ $anggota->kode_anggota }}</td>
                        <td>{{ $anggota->nama_anggota }}</td>
                        <td>{{ $anggota->jenis_kelamin }}</td>
                        <td>
                            @if($anggota->isAdminOperator())
                                <span class="badge bg-dark"><i class="fa-solid fa-user-shield me-1"></i>Operator ({{ $anggota->user->role ?? 'admin' }})</span>
                            @elseif($anggota->jenis_anggota == 'guru')
                                <span class="badge bg-info text-dark">Guru</span>
                            @else
                                <span class="badge bg-secondary">Siswa</span>
                            @endif
                        </td>
                        <td><small>{{ Str::limit($anggota->alamat, 30) }}</small></td>
                        <td>{{ $anggota->no_hp }}</td>
                        <td>
                            @if($anggota->isAdminOperator())
                                <span class="badge bg-warning bg-opacity-25 text-dark border border-warning">
                                    <i class="fa-solid fa-ban text-danger me-1"></i>Dikecualikan (Non-Anggota & Non-Akuntansi)
                                </span>
                            @elseif(strtolower($anggota->status) == 'aktif')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Aktif</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">{{ ucfirst($anggota->status) }}</span>
                            @endif
                        </td>
                        <td class="pe-4 text-center">
                            <div class="btn-group" role="group">
                                @if($anggota->isAdminOperator())
                                    <form action="{{ route('anggota.unlink_operator', $anggota->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Jadikan akun ini Murni Operator? Data di tabel anggota akan dihapus namun akun login pengguna tetap aktif sebagai Admin/Operator.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-dark me-1" title="Hapus dari Daftar Anggota (Akun Login Admin Tetap Aktif)">
                                            <i class="fa-solid fa-user-gear me-1"></i> Jadikan Operator Murni
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('anggota.toggle_status', $anggota) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin {{ strtolower($anggota->status) == 'aktif' ? 'menonaktifkan anggota ini (menjadi mantan anggota)' : 'mengaktifkan kembali anggota ini' }}?');">
                                        @csrf
                                        @method('PATCH')
                                        @if(strtolower($anggota->status) == 'aktif')
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Nonaktifkan (Jadikan Mantan)">
                                                <i class="fa-solid fa-user-slash"></i>
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Aktifkan Kembali">
                                                <i class="fa-solid fa-user-check"></i>
                                            </button>
                                        @endif
                                    </form>
                                @endif
                                <a href="{{ route('anggota.edit', $anggota) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-pencil-square" viewBox="0 0 16 16">
                                      <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z"/>
                                      <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5v11z"/>
                                    </svg>
                                </a>
                                <form action="{{ route('anggota.destroy', $anggota) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data anggota ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-trash" viewBox="0 0 16 16">
                                          <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6z"/>
                                          <path fill-rule="evenodd" d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1v1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4H4.118zM2.5 3V2h11v1h-11z"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                            <div class="mb-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-inbox text-secondary" viewBox="0 0 16 16">
                                  <path d="M4.98 4a.5.5 0 0 0-.39.188L1.54 8H6a.5.5 0 0 1 .5.5 1.5 1.5 0 1 0 3 0A.5.5 0 0 1 10 8h4.46l-3.05-3.812A.5.5 0 0 0 11.02 4H4.98zm-1.17-.437A1.5 1.5 0 0 1 4.98 3h6.04a1.5 1.5 0 0 1 1.17.563l3.7 4.625A.5.5 0 0 1 16 8.5V13a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V8.5a.5.5 0 0 1 .11-.312l3.7-4.625zM3.81 8.563A1.5 1.5 0 0 1 4.98 9h6.04a1.5 1.5 0 0 1 1.17-.437z"/>
                                </svg>
                            </div>
                            Belum ada data anggota.
                        </td>
                    </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="p-3 border-top d-flex justify-content-end mb-0 pb-0">
            {{ $anggotas->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

<form id="realBulkDeleteForm" action="{{ route('anggota.bulk_delete') }}" method="POST" style="display:none;">
    @csrf
    <div id="bulkDeleteInputs"></div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.row-checkbox');
        const btnBulkDelete = document.getElementById('btnBulkDelete');
        const realBulkDeleteForm = document.getElementById('realBulkDeleteForm');
        const bulkDeleteInputs = document.getElementById('bulkDeleteInputs');

        function toggleBulkDeleteButton() {
            const checkedCount = document.querySelectorAll('.row-checkbox:checked').length;
            if (checkedCount > 0) {
                btnBulkDelete.classList.remove('d-none');
            } else {
                btnBulkDelete.classList.add('d-none');
            }
        }

        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = selectAll.checked;
            });
            toggleBulkDeleteButton();
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (!this.checked) {
                    selectAll.checked = false;
                } else {
                    const allChecked = document.querySelectorAll('.row-checkbox:checked').length === checkboxes.length;
                    selectAll.checked = allChecked;
                }
                toggleBulkDeleteButton();
            });
        });

        btnBulkDelete.addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin menghapus data anggota yang dipilih?')) {
                const checkedCheckboxes = document.querySelectorAll('.row-checkbox:checked');
                bulkDeleteInputs.innerHTML = '';
                checkedCheckboxes.forEach(cb => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = cb.value;
                    bulkDeleteInputs.appendChild(input);
                });
                realBulkDeleteForm.submit();
            }
        });
    });
</script>

<!-- Modal Import -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
  <div class="modal-dialog">
    <form action="{{ route('anggota.import') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-content border-0 shadow">
        <div class="modal-header text-white" style="background-color: var(--smancir-blue, #0d6efd);">
            <h5 class="modal-title" id="importModalLabel">Import Data Anggota</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="alert alert-info py-2" style="font-size: 13px;">
                Berbasis Excel (.xlsx/.xls/.csv). Baris pertama harus berisi judul kolom: <strong>kode_anggota</strong>, <strong>nama_anggota</strong>, <strong>jenis_kelamin</strong>, <strong>jenis_anggota</strong>, <strong>alamat</strong>, <strong>no_hp</strong>, <strong>email</strong>, <strong>password</strong>, <strong>status</strong>.
                <br><small class="text-muted">Kolom <b>password</b> opsional. Jika dikosongkan, password default <b>budiutama123</b> akan digunakan.</small>
                <div class="mt-2 text-end">
                    <a href="{{ route('anggota.template') }}" class="btn btn-sm btn-outline-primary" style="font-size: 12px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" class="bi bi-download me-1" viewBox="0 0 16 16">
                          <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                          <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                        </svg>
                        Download Template CSV
                    </a>
                </div>
            </div>
            <div class="mb-3">
                <label for="fileExcel" class="form-label fw-bold">Pilih File</label>
                <input class="form-control" type="file" id="fileExcel" name="file" required accept=".xlsx,.xls,.csv">
            </div>
        </div>
        <div class="modal-footer bg-light">
            <button type="button" class="btn btn-secondary border-0" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary" style="background-color: var(--smancir-blue, #0d6efd);">Upload file</button>
        </div>
        </div>
    </form>
  </div>
</div>
@endsection
