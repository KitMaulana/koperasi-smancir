@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header Page -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);"><i class="fa-solid fa-file-invoice-dollar me-2"></i> Surat Perintah Membayar (SPM)</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">SPM</li>
            </nav>
        </nav>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Main Navigation Tabs -->
    <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
        <div class="card-header bg-white border-0 py-3">
            <ul class="nav nav-pills card-header-pills gap-2" id="spmTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold px-4 rounded-pill" id="my-requests-tab" data-bs-toggle="tab" data-bs-target="#my-requests" type="button" role="tab" aria-controls="my-requests" aria-selected="true">
                        <i class="fa-solid fa-paper-plane me-2"></i> Pengajuan Saya
                    </button>
                </li>
                @if(auth()->user()->isSuperAdmin())
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold px-4 rounded-pill position-relative" id="approvals-tab" data-bs-toggle="tab" data-bs-target="#approvals" type="button" role="tab" aria-controls="approvals" aria-selected="false">
                        <i class="fa-solid fa-stamp me-2"></i> Persetujuan SPM
                        @if($pendingSpms->count() > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="margin-left: -5px; margin-top: 5px;">
                                {{ $pendingSpms->count() }}
                            </span>
                        @endif
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold px-4 rounded-pill" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab" aria-controls="history" aria-selected="false">
                        <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Keputusan
                    </button>
                </li>
                @endif
            </ul>
        </div>
        
        <div class="card-body bg-light p-4">
            <div class="tab-content" id="spmTabContent">
                
                <!-- TAB 1: PENGAJUAN SAYA -->
                <div class="tab-pane fade show active" id="my-requests" role="tabpanel" aria-labelledby="my-requests-tab">
                    <div class="row g-4">
                        <!-- Left Side: Submission Form -->
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-3 h-100">
                                <div class="card-body p-4">
                                    <h5 class="fw-bold mb-4" style="color: var(--smancir-blue);"><i class="fa-solid fa-pen-to-square me-2"></i> Ajukan Pencairan Dana</h5>
                                    
                                    <form action="{{ route('spm.store') }}" method="POST" id="formSubmitSpm">
                                        @csrf
                                        <!-- Purpose/Keperluan -->
                                        <div class="mb-3">
                                            <label for="purpose" class="form-label fw-bold text-secondary">Tujuan / Keperluan Pencairan</label>
                                            <textarea class="form-control" id="purpose" name="purpose" rows="3" placeholder="Contoh: Pembelian ATK untuk persiapan Rapat Anggota Tahunan (RAT) 2026." required></textarea>
                                            <div class="form-text">Jelaskan secara ringkas dan spesifik tujuan pencairan dana.</div>
                                        </div>

                                        <!-- Amount/Nominal -->
                                        <div class="mb-4">
                                            <label for="amount" class="form-label fw-bold text-secondary">Nominal Pencairan (Rp)</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light fw-bold">Rp</span>
                                                <input type="text" class="form-control fw-bold" id="amount" name="amount" inputmode="numeric" placeholder="Masukkan jumlah dana..." required>
                                            </div>
                                            <div class="form-text">Contoh: 1.500.000 (diformat otomatis).</div>
                                        </div>

                                        <!-- Submit Button -->
                                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2 rounded-3">
                                            <i class="fa-solid fa-paper-plane me-2"></i> Kirim Pengajuan SPM
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Right Side: Submission History List -->
                        <div class="col-lg-8">
                            <div class="card border-0 shadow-sm rounded-3 h-100">
                                <div class="card-body p-4">
                                    <h5 class="fw-bold mb-4" style="color: var(--smancir-blue);"><i class="fa-solid fa-list me-2"></i> Riwayat Pengajuan Saya</h5>
                                    
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-light text-secondary">
                                                <tr>
                                                    <th style="width: 5%">No</th>
                                                    <th style="width: 15%">Tanggal</th>
                                                    <th style="width: 20%">Nominal</th>
                                                    <th style="width: 30%">Tujuan / Keperluan</th>
                                                    <th style="width: 15%">Status</th>
                                                    <th style="width: 15%" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($mySpms as $idx => $spm)
                                                    <tr>
                                                        <td>{{ $idx + 1 }}</td>
                                                        <td>
                                                            <small class="d-block fw-bold text-secondary">{{ $spm->created_at->format('d/m/Y') }}</small>
                                                            <small class="text-muted" style="font-size: 11px;">{{ $spm->created_at->format('H:i') }} WIB</small>
                                                        </td>
                                                        <td class="fw-bold text-dark">Rp {{ number_format($spm->amount, 0, ',', '.') }}</td>
                                                        <td>
                                                            <span class="text-secondary" style="font-size: 13.5px;">{{ $spm->purpose }}</span>
                                                        </td>
                                                        <td>
                                                            @if($spm->status === 'pending')
                                                                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-semibold"><i class="fa-solid fa-spinner fa-spin me-1"></i> Pending</span>
                                                            @elseif($spm->status === 'approved')
                                                                <span class="badge bg-success px-3 py-2 rounded-pill fw-semibold"><i class="fa-solid fa-circle-check me-1"></i> Disetujui</span>
                                                            @elseif($spm->status === 'rejected')
                                                                <span class="badge bg-danger px-3 py-2 rounded-pill fw-semibold" data-bs-toggle="tooltip" data-bs-placement="top" title="Alasan: {{ $spm->rejection_reason }}"><i class="fa-solid fa-circle-xmark me-1"></i> Ditolak</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">
                                                            @if($spm->status === 'approved')
                                                                <a href="{{ route('spm.print', $spm->id) }}" class="btn btn-outline-danger btn-sm fw-bold px-3 rounded-pill"><i class="fa-solid fa-file-pdf"></i> Cetak PDF</a>
                                                            @elseif($spm->status === 'rejected')
                                                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="showRejectionReason('{{ addslashes($spm->rejection_reason) }}', '{{ $spm->approver ? addslashes($spm->approver->name) : 'Ketua' }}')">
                                                                    <i class="fa-solid fa-eye"></i> Detail
                                                                </button>
                                                            @else
                                                                <span class="text-muted" style="font-size: 12px;">Menunggu Ketua</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center py-5 text-muted">
                                                            <i class="fa-solid fa-file-invoice-dollar fs-1 mb-3 text-secondary opacity-50"></i>
                                                            <p class="mb-0">Belum ada pengajuan pencairan dana SPM.</p>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(auth()->user()->isSuperAdmin())
                <!-- TAB 2: PERSETUJUAN SPM (KETUA ONLY) -->
                <div class="tab-pane fade" id="approvals" role="tabpanel" aria-labelledby="approvals-tab">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4" style="color: var(--smancir-blue);"><i class="fa-solid fa-stamp me-2"></i> Daftar Pengajuan Butuh Persetujuan</h5>
                            
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light text-secondary">
                                        <tr>
                                            <th style="width: 5%">No</th>
                                            <th style="width: 15%">Tanggal</th>
                                            <th style="width: 20%">Pemohon</th>
                                            <th style="width: 20%">Nominal</th>
                                            <th style="width: 25%">Tujuan / Keperluan</th>
                                            <th style="width: 15%" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($pendingSpms as $idx => $spm)
                                            <tr>
                                                <td>{{ $idx + 1 }}</td>
                                                <td>
                                                    <small class="d-block fw-bold text-secondary">{{ $spm->created_at->format('d/m/Y') }}</small>
                                                    <small class="text-muted" style="font-size: 11px;">{{ $spm->created_at->format('H:i') }} WIB</small>
                                                </td>
                                                <td>
                                                    <strong class="text-dark d-block">{{ $spm->user->name }}</strong>
                                                    <span class="badge bg-secondary text-uppercase" style="font-size: 9px;">{{ str_replace('_', ' ', $spm->user->role) }}</span>
                                                </td>
                                                <td class="fw-bold text-primary">Rp {{ number_format($spm->amount, 0, ',', '.') }}</td>
                                                <td>
                                                    <span class="text-secondary" style="font-size: 13.5px;">{{ $spm->purpose }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <!-- Approve Button -->
                                                        <button type="button" class="btn btn-success btn-sm fw-bold px-3 rounded-pill" onclick="openApproveModal({{ $spm->id }}, '{{ addslashes($spm->user->name) }}', 'Rp {{ number_format($spm->amount, 0, ',', '.') }}')">
                                                            <i class="fa-solid fa-check"></i> Setujui
                                                        </button>
                                                        <!-- Reject Button -->
                                                        <button type="button" class="btn btn-danger btn-sm fw-bold px-3 rounded-pill" onclick="openRejectModal({{ $spm->id }}, '{{ addslashes($spm->user->name) }}', 'Rp {{ number_format($spm->amount, 0, ',', '.') }}')">
                                                            <i class="fa-solid fa-xmark"></i> Tolak
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-5 text-muted">
                                                    <i class="fa-solid fa-circle-check fs-1 mb-3 text-success opacity-50"></i>
                                                    <p class="mb-0">Semua permohonan SPM telah diproses. Tidak ada antrian pending.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: RIWAYAT KEPUTUSAN (KETUA ONLY) -->
                <div class="tab-pane fade" id="history" role="tabpanel" aria-labelledby="history-tab">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4" style="color: var(--smancir-blue);"><i class="fa-solid fa-clock-rotate-left me-2"></i> Riwayat Keputusan Ketua Koperasi</h5>
                            
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light text-secondary">
                                        <tr>
                                            <th style="width: 5%">No</th>
                                            <th style="width: 15%">Tanggal Keputusan</th>
                                            <th style="width: 15%">Pemohon</th>
                                            <th style="width: 15%">Nominal</th>
                                            <th style="width: 25%">Tujuan / Keperluan</th>
                                            <th style="width: 15%">Status / Penandatangan</th>
                                            <th style="width: 10%" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($historySpms as $idx => $spm)
                                            <tr>
                                                <td>{{ $idx + 1 }}</td>
                                                <td>
                                                    <small class="d-block fw-bold text-secondary">{{ $spm->approved_at ? $spm->approved_at->format('d/m/Y') : $spm->updated_at->format('d/m/Y') }}</small>
                                                    <small class="text-muted" style="font-size: 11px;">{{ $spm->approved_at ? $spm->approved_at->format('H:i') : $spm->updated_at->format('H:i') }} WIB</small>
                                                </td>
                                                <td>
                                                    <span class="text-dark d-block fw-semibold">{{ $spm->user->name }}</span>
                                                    <span class="badge bg-light text-secondary border text-uppercase" style="font-size: 8px;">{{ str_replace('_', ' ', $spm->user->role) }}</span>
                                                </td>
                                                <td class="fw-bold text-dark">Rp {{ number_format($spm->amount, 0, ',', '.') }}</td>
                                                <td>
                                                    <span class="text-secondary" style="font-size: 13px;">{{ $spm->purpose }}</span>
                                                </td>
                                                <td>
                                                    @if($spm->status === 'approved')
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="badge bg-success px-2 py-1 rounded-pill"><i class="fa-solid fa-signature"></i> TTE QR</span>
                                                            <small class="text-muted" style="font-size: 10.5px; line-height: 1.1; display: block;" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='text-start'><small>{{ str_replace("\n", '<br>', $spm->qr_code_signature) }}</small></div>">
                                                                Disetujui oleh:<br><strong>{{ $spm->approver ? $spm->approver->name : 'Ketua' }}</strong>
                                                            </small>
                                                        </div>
                                                    @elseif($spm->status === 'rejected')
                                                        <div>
                                                            <span class="badge bg-danger px-2 py-1 rounded-pill"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                                            <small class="d-block text-muted mt-1" style="font-size: 11px; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Alasan: {{ $spm->rejection_reason }}</small>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($spm->status === 'approved')
                                                        <a href="{{ route('spm.print', $spm->id) }}" class="btn btn-outline-danger btn-sm fw-bold px-3 rounded-pill"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                                                    @elseif($spm->status === 'rejected')
                                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="showRejectionReason('{{ addslashes($spm->rejection_reason) }}', '{{ $spm->approver ? addslashes($spm->approver->name) : 'Ketua' }}')">
                                                            <i class="fa-solid fa-eye"></i> Detail
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-5 text-muted">
                                                    <i class="fa-solid fa-clock-rotate-left fs-1 mb-3 text-secondary opacity-50"></i>
                                                    <p class="mb-0">Belum ada riwayat persetujuan SPM yang dicatat.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL MODAL UNTUK INTERAKSI -->

<!-- 1. Modal Konfirmasi Persetujuan (Approve) -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-success text-white py-3 border-0">
                <h5 class="modal-title fw-bold" id="approveModalLabel"><i class="fa-solid fa-circle-check me-2"></i> Konfirmasi Persetujuan SPM</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" id="formApproveSpm">
                @csrf
                <div class="modal-body p-4">
                    <p class="mb-3 text-secondary">Apakah Anda yakin ingin menyetujui permohonan pencairan dana berikut?</p>
                    
                    <div class="bg-light p-3 rounded-3 border mb-3">
                        <div class="row g-2" style="font-size: 14px;">
                            <div class="col-4 text-muted">Pemohon:</div>
                            <div class="col-8"><strong id="approvePemohonText">...</strong></div>
                            
                            <div class="col-4 text-muted">Nominal:</div>
                            <div class="col-8 text-success fw-bold" id="approveNominalText">...</div>
                        </div>
                    </div>

                    <div class="alert alert-info border-0 rounded-3 mb-0" style="font-size: 12.5px; line-height: 1.5;">
                        <i class="fa-solid fa-circle-info me-1"></i> <strong>Informasi TTE:</strong> Persetujuan ini akan secara otomatis membubuhkan Tanda Tangan Elektronik (TTE) berupa QR Code dengan catatan waktu digital (digital timestamp) Ketua Koperasi ke dalam dokumen surat dinas PDF.
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-secondary px-4 fw-semibold rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold rounded-pill"><i class="fa-solid fa-stamp"></i> Setujui & Tanda Tangan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Modal Penolakan (Reject) -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white py-3 border-0">
                <h5 class="modal-title fw-bold" id="rejectModalLabel"><i class="fa-solid fa-circle-xmark me-2"></i> Formulir Penolakan SPM</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" id="formRejectSpm">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-secondary" style="font-size: 14px;">Masukkan alasan/keterangan penolakan untuk permohonan pencairan dana milik <strong id="rejectPemohonText">...</strong> sebesar <strong id="rejectNominalText" class="text-danger">...</strong>:</p>
                    
                    <div class="mb-0">
                        <label for="rejection_reason" class="form-label fw-bold text-secondary">Alasan / Keterangan Penolakan</label>
                        <textarea class="form-control border-danger" id="rejection_reason" name="rejection_reason" rows="4" placeholder="Contoh: Lampiran nota estimasi belanja belum disertakan, harap ajukan ulang." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-secondary px-4 fw-semibold rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger px-4 fw-bold rounded-pill"><i class="fa-solid fa-paper-plane"></i> Kirim Penolakan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Modal Detail Penolakan (View Reason) -->
<div class="modal fade" id="detailReasonModal" tabindex="-1" aria-labelledby="detailReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-secondary text-white py-3 border-0">
                <h5 class="modal-title fw-bold" id="detailReasonModalLabel"><i class="fa-solid fa-circle-info me-2"></i> Detail Penolakan SPM</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-1">Ditolak oleh:</p>
                <h6 class="fw-bold text-dark mb-3" id="viewReasonApprover">...</h6>
                
                <p class="text-muted small mb-1">Alasan / Keterangan Penolakan:</p>
                <div class="bg-light p-3 rounded-3 border text-secondary" id="viewReasonText" style="font-size: 14px; white-space: pre-line; line-height: 1.5;">
                    ...
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-3">
                <button type="button" class="btn btn-secondary px-4 fw-semibold rounded-pill" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Tooltip Initialization
    document.addEventListener('DOMContentLoaded', function () {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });

    // 1. Open Approve Modal
    function openApproveModal(id, pemohon, nominal) {
        document.getElementById('approvePemohonText').textContent = pemohon;
        document.getElementById('approveNominalText').textContent = nominal;
        
        // Update form action dynamically
        const form = document.getElementById('formApproveSpm');
        form.action = `/spm/${id}/approve`;
        
        // Show Modal
        const myModal = new bootstrap.Modal(document.getElementById('approveModal'));
        myModal.show();
    }

    // 2. Open Reject Modal
    function openRejectModal(id, pemohon, nominal) {
        document.getElementById('rejectPemohonText').textContent = pemohon;
        document.getElementById('rejectNominalText').textContent = nominal;
        document.getElementById('rejection_reason').value = '';
        
        // Update form action dynamically
        const form = document.getElementById('formRejectSpm');
        form.action = `/spm/${id}/reject`;
        
        // Show Modal
        const myModal = new bootstrap.Modal(document.getElementById('rejectModal'));
        myModal.show();
    }

    // 3. Show Rejection Reason Detail
    function showRejectionReason(reason, approver) {
        document.getElementById('viewReasonApprover').textContent = approver;
        document.getElementById('viewReasonText').textContent = reason;
        
        // Show Modal
        const myModal = new bootstrap.Modal(document.getElementById('detailReasonModal'));
        myModal.show();
    }

    // 4. Format Rupiah for SPM Amount Input
    const amountInput = document.getElementById('amount');
    if (amountInput) {
        const formatInput = (input) => {
            let val = input.value.replace(/[^0-9]/g, '');
            if (val) {
                input.value = parseInt(val, 10).toLocaleString('id-ID');
            } else {
                input.value = '';
            }
        };

        if (amountInput.value) {
            formatInput(amountInput);
        }

        amountInput.addEventListener('input', function () {
            formatInput(this);
        });
    }
</script>
@endsection
