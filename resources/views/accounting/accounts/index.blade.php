@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Daftar Akun (Chart of Accounts)</h4>
    <button type="button" class="btn btn-primary-custom fw-bold" data-bs-toggle="modal" data-bs-target="#addAccountModal">
        <i class="fa-solid fa-plus me-1"></i> Tambah Akun Baru
    </button>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
    <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
    <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
    <i class="fa-solid fa-triangle-exclamation me-2"></i> <strong>Gagal menyimpan data!</strong> Silakan periksa kembali inputan Anda.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-4">
        <p class="text-secondary mb-4">Berikut adalah klasifikasi daftar rekening/akun (Chart of Accounts) yang terdaftar di dalam sistem akuntansi koperasi.</p>

        <div class="accordion" id="coaAccordion">
            @php
                $types = [
                    'Aset Lancar' => ['icon' => 'fa-building-columns', 'color' => 'text-primary'],
                    'Aset Tetap' => ['icon' => 'fa-city', 'color' => 'text-info'],
                    'Kewajiban' => ['icon' => 'fa-hand-holding-dollar', 'color' => 'text-warning'],
                    'Ekuitas' => ['icon' => 'fa-wallet', 'color' => 'text-success'],
                    'Pendapatan' => ['icon' => 'fa-money-bill-trend-up', 'color' => 'text-success'],
                    'Beban' => ['icon' => 'fa-money-bill-transfer', 'color' => 'text-danger'],
                ];
                $index = 0;
            @endphp

            @foreach($groupedAccounts as $type => $accList)
                @php
                    $meta = $types[$type];
                    $index++;
                    $collapseId = 'collapse' . $index;
                    $headingId = 'heading' . $index;
                @endphp
                <div class="accordion-item border-0 mb-3 shadow-sm rounded-3 overflow-hidden">
                    <h2 class="accordion-header" id="{{ $headingId }}">
                        <button class="accordion-button fw-bold fs-6 py-3 {{ $index === 1 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="{{ $index === 1 ? 'true' : 'false' }}" aria-controls="{{ $collapseId }}">
                            <i class="fa-solid {{ $meta['icon'] }} {{ $meta['color'] }} me-2 fs-5"></i> 
                            {{ $type }} 
                            <span class="badge bg-secondary ms-2 rounded-pill font-monospace" style="font-size: 11px;">{{ $accList->count() }} akun</span>
                        </button>
                    </h2>
                    <div id="{{ $collapseId }}" class="accordion-collapse collapse {{ $index === 1 ? 'show' : '' }}" aria-labelledby="{{ $headingId }}" data-bs-parent="#coaAccordion">
                        <div class="accordion-body p-0 border-top bg-white">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped align-middle mb-0" style="font-size: 13.5px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4" style="width: 15%">Kode Akun</th>
                                            <th style="width: 40%">Nama Akun</th>
                                            <th style="width: 25%">Saldo Normal</th>
                                            <th class="pe-4 text-end" style="width: 20%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($accList as $acc)
                                            <tr>
                                                <td class="ps-4 font-monospace fw-bold text-secondary">{{ $acc->code }}</td>
                                                <td class="fw-bold">{{ $acc->name }}</td>
                                                <td>
                                                    @if($acc->normal_balance == 'debit')
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">DEBIT</span>
                                                    @else
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">KREDIT</span>
                                                    @endif
                                                </td>
                                                <td class="pe-4 text-end">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-2 edit-btn" 
                                                            data-id="{{ $acc->id }}" 
                                                            data-code="{{ $acc->code }}" 
                                                            data-name="{{ $acc->name }}" 
                                                            data-type="{{ $acc->type }}" 
                                                            data-balance="{{ $acc->normal_balance }}">
                                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                                    </button>
                                                    
                                                    <form action="{{ route('accounting.accounts.destroy', $acc->id) }}" method="POST" class="d-inline border-0 p-0 m-0 no-disable" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ $acc->name }} ({{ $acc->code }})?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-2">
                                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-muted fst-italic">Belum ada akun terdaftar untuk kategori {{ $type }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- MODAL TAMBAH AKUN -->
<div class="modal fade" id="addAccountModal" tabindex="-1" aria-labelledby="addAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('accounting.accounts.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light border-bottom-0 py-3">
                    <h5 class="modal-title fw-bold" id="addAccountModalLabel" style="color: var(--smancir-blue);"><i class="fa-solid fa-circle-plus text-primary me-2"></i> Tambah Akun Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="code" class="form-label fw-bold text-secondary">Kode Rekening / Akun</label>
                        <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code') }}" required placeholder="Contoh: 5.1.3">
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Gunakan format angka dan titik. Pastikan kode unik/belum terdaftar.</div>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label fw-bold text-secondary">Nama Akun</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Beban Konsumsi RAT">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="type" class="form-label fw-bold text-secondary">Klasifikasi Tipe Akun</label>
                        <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                            <option value="" disabled selected>-- Pilih Tipe --</option>
                            <option value="Aset Lancar" {{ old('type') == 'Aset Lancar' ? 'selected' : '' }}>Aset Lancar</option>
                            <option value="Aset Tetap" {{ old('type') == 'Aset Tetap' ? 'selected' : '' }}>Aset Tetap</option>
                            <option value="Kewajiban" {{ old('type') == 'Kewajiban' ? 'selected' : '' }}>Kewajiban</option>
                            <option value="Ekuitas" {{ old('type') == 'Ekuitas' ? 'selected' : '' }}>Ekuitas</option>
                            <option value="Pendapatan" {{ old('type') == 'Pendapatan' ? 'selected' : '' }}>Pendapatan</option>
                            <option value="Beban" {{ old('type') == 'Beban' ? 'selected' : '' }}>Beban</option>
                        </select>
                        @error('type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-2">
                        <label for="normal_balance" class="form-label fw-bold text-secondary">Saldo Normal</label>
                        <select class="form-select @error('normal_balance') is-invalid @enderror" id="normal_balance" name="normal_balance" required>
                            <option value="debit" {{ old('normal_balance') == 'debit' ? 'selected' : '' }}>DEBIT</option>
                            <option value="kredit" {{ old('normal_balance') == 'kredit' ? 'selected' : '' }}>KREDIT</option>
                        </select>
                        @error('normal_balance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Biasanya Aset & Beban bersaldo normal DEBIT; Kewajiban, Ekuitas & Pendapatan bersaldo normal KREDIT.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 py-3">
                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom fw-bold">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT AKUN -->
<div class="modal fade" id="editAccountModal" tabindex="-1" aria-labelledby="editAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <form id="editForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-light border-bottom-0 py-3">
                    <h5 class="modal-title fw-bold" id="editAccountModalLabel" style="color: var(--smancir-blue);"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Edit Akun</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_code" class="form-label fw-bold text-secondary">Kode Rekening / Akun</label>
                        <input type="text" class="form-control" id="edit_code" name="code" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_name" class="form-label fw-bold text-secondary">Nama Akun</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_type" class="form-label fw-bold text-secondary">Klasifikasi Tipe Akun</label>
                        <select class="form-select" id="edit_type" name="type" required>
                            <option value="Aset Lancar">Aset Lancar</option>
                            <option value="Aset Tetap">Aset Tetap</option>
                            <option value="Kewajiban">Kewajiban</option>
                            <option value="Ekuitas">Ekuitas</option>
                            <option value="Pendapatan">Pendapatan</option>
                            <option value="Beban">Beban</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label for="edit_normal_balance" class="form-label fw-bold text-secondary">Saldo Normal</label>
                        <select class="form-select" id="edit_normal_balance" name="normal_balance" required>
                            <option value="debit">DEBIT</option>
                            <option value="kredit">KREDIT</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 py-3">
                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const editButtons = document.querySelectorAll('.edit-btn');
        const editModal = new bootstrap.Modal(document.getElementById('editAccountModal'));
        const editForm = document.getElementById('editForm');
        
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                const code = this.dataset.code;
                const name = this.dataset.name;
                const type = this.dataset.type;
                const balance = this.dataset.balance;
                
                // Set form action dynamically
                editForm.action = `/accounting/accounts/${id}`;
                
                // Populate modal fields
                document.getElementById('edit_code').value = code;
                document.getElementById('edit_name').value = name;
                document.getElementById('edit_type').value = type;
                document.getElementById('edit_normal_balance').value = balance;
                
                // Show modal
                editModal.show();
            });
        });
    });
</script>
@endpush
