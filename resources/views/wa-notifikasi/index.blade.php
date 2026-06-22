@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold text-dark mb-0"><i class="fa-brands fa-whatsapp text-success me-2"></i> Notifikasi WhatsApp</h4>
    <div>
        <a href="{{ route('wa-notifikasi.settings') }}" class="btn btn-outline-secondary rounded-pill fw-bold">
            <i class="fa-solid fa-gear me-1"></i> Pengaturan Pesan
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        
        <div class="row align-items-center mb-4">
            <div class="col-md-7">
                <form action="{{ route('wa-notifikasi.index') }}" method="GET" class="d-flex gap-3 align-items-center flex-wrap">
                    <div class="d-flex gap-2 align-items-center">
                        <label class="fw-bold text-secondary mb-0">Status:</label>
                        <select name="status" class="form-select rounded-pill w-auto shadow-sm border-0 bg-light" onchange="this.form.submit()">
                            <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>Pending (Antrean)</option>
                            <option value="sent" {{ $status == 'sent' ? 'selected' : '' }}>Terkirim</option>
                            <option value="failed" {{ $status == 'failed' ? 'selected' : '' }}>Gagal</option>
                            <option value="semua" {{ $status == 'semua' ? 'selected' : '' }}>Semua Status</option>
                        </select>
                    </div>
                    
                    <div class="d-flex gap-2 align-items-center">
                        <label class="fw-bold text-secondary mb-0">Tipe Transaksi:</label>
                        <select name="jenis_transaksi" class="form-select rounded-pill w-auto shadow-sm border-0 bg-light" onchange="this.form.submit()">
                            <option value="semua" {{ ($jenis_transaksi ?? 'semua') == 'semua' ? 'selected' : '' }}>Semua Tipe</option>
                            <option value="Simpanan Pokok" {{ ($jenis_transaksi ?? '') == 'Simpanan Pokok' ? 'selected' : '' }}>Simpanan Pokok</option>
                            <option value="Simpanan Wajib" {{ ($jenis_transaksi ?? '') == 'Simpanan Wajib' ? 'selected' : '' }}>Simpanan Wajib</option>
                            <option value="Simpanan Sukarela" {{ ($jenis_transaksi ?? '') == 'Simpanan Sukarela' ? 'selected' : '' }}>Simpanan Sukarela</option>
                            <option value="Pinjaman" {{ ($jenis_transaksi ?? '') == 'Pinjaman' ? 'selected' : '' }}>Pinjaman</option>
                            <option value="Angsuran" {{ ($jenis_transaksi ?? '') == 'Angsuran' ? 'selected' : '' }}>Angsuran</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="col-md-5 text-end">
                <button id="btnHapusTerpilih" class="btn btn-outline-danger rounded-pill fw-bold px-4 shadow d-none me-2">
                    <i class="fa-solid fa-trash me-1"></i> Hapus Terpilih (<span id="selectedCountDisplay">0</span>)
                </button>
                @if($status == 'pending' && $pendingCount > 0)
                    <button id="btnKirimSemua" class="btn btn-success rounded-pill fw-bold px-4 shadow">
                        <i class="fa-solid fa-paper-plane me-1"></i> Kirim Semua Pending (<span id="pendingCountDisplay">{{ $pendingCount }}</span>)
                    </button>
                @endif
            </div>
        </div>

        <div id="progressContainer" class="mb-4 d-none">
            <div class="d-flex justify-content-between mb-1">
                <span class="fw-bold text-secondary" id="progressText">Mengirim pesan...</span>
                <span class="fw-bold text-success" id="progressPercentage">0%</span>
            </div>
            <div class="progress" style="height: 10px; border-radius: 10px;">
                <div id="progressBar" class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;"></div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light text-secondary">
                    <tr>
                        <th width="4%" class="text-center">
                            <input type="checkbox" class="form-check-input" id="checkAll">
                        </th>
                        <th width="5%">No</th>
                        <th width="15%">Penerima</th>
                        <th width="15%">Tipe Transaksi</th>
                        <th width="37%">Isi Pesan</th>
                        <th width="14%">Status / Waktu</th>
                        <th width="10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $index => $notif)
                    <tr id="row-{{ $notif->id }}">
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input select-item" value="{{ $notif->id }}">
                        </td>
                        <td class="text-secondary fw-bold">{{ $notifications->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $notif->anggota->nama_anggota ?? 'Unknown' }}</div>
                            <div class="small text-secondary"><i class="fa-solid fa-phone me-1"></i>{{ $notif->no_hp }}</div>
                        </td>
                        <td>
                            <span class="badge bg-primary rounded-pill">{{ $notif->jenis_transaksi }}</span>
                        </td>
                        <td>
                            <div class="text-secondary" style="font-size: 13px; max-height: 80px; overflow-y: auto; white-space: pre-wrap;">{{ $notif->pesan }}</div>
                        </td>
                        <td id="status-col-{{ $notif->id }}">
                            @if($notif->status == 'pending')
                                <span class="badge bg-warning text-dark rounded-pill"><i class="fa-solid fa-clock me-1"></i> Pending</span>
                            @elseif($notif->status == 'sent')
                                <span class="badge bg-success rounded-pill"><i class="fa-solid fa-check-double me-1"></i> Terkirim</span>
                                <div class="small text-secondary mt-1">{{ $notif->sent_at ? $notif->sent_at->format('d/m/Y H:i') : '' }}</div>
                            @else
                                <span class="badge bg-danger rounded-pill"><i class="fa-solid fa-xmark me-1"></i> Gagal</span>
                                <div class="small text-danger mt-1" style="font-size: 11px;" title="{{ $notif->response_log }}">Lihat Log</div>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <button class="btn btn-sm btn-outline-success rounded-pill btn-send-single" data-id="{{ $notif->id }}" title="{{ $notif->status == 'pending' ? 'Kirim Pesan' : 'Kirim Ulang' }}">
                                    <i class="fa-solid {{ $notif->status == 'pending' ? 'fa-paper-plane' : 'fa-rotate-right' }}"></i>
                                </button>
                                <form action="{{ route('wa-notifikasi.destroy', $notif->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Hapus Pesan">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-secondary">
                            <i class="fa-regular fa-folder-open fs-2 mb-2"></i>
                            <p class="mb-0">Tidak ada data notifikasi untuk status ini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="mt-3">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const btnKirimSemua = document.getElementById('btnKirimSemua');
        const progressContainer = document.getElementById('progressContainer');
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const progressPercentage = document.getElementById('progressPercentage');
        let pendingIds = [];
        let currentIndex = 0;
        let successCount = 0;
        let failCount = 0;

        const csrfToken = '{{ csrf_token() }}';

        // Select elements for bulk actions
        const checkAll = document.getElementById('checkAll');
        const selectItems = document.querySelectorAll('.select-item');
        const btnHapusTerpilih = document.getElementById('btnHapusTerpilih');
        const selectedCountDisplay = document.getElementById('selectedCountDisplay');

        // Function to update Bulk Delete Button state
        function updateBulkDeleteButton() {
            const checkedItems = document.querySelectorAll('.select-item:checked');
            if (checkedItems.length > 0) {
                btnHapusTerpilih.classList.remove('d-none');
                selectedCountDisplay.textContent = checkedItems.length;
            } else {
                btnHapusTerpilih.classList.add('d-none');
            }
        }

        // Toggle Select All
        if (checkAll) {
            checkAll.addEventListener('change', function() {
                selectItems.forEach(item => {
                    item.checked = this.checked;
                });
                updateBulkDeleteButton();
            });
        }

        // Checkbox individual change
        selectItems.forEach(item => {
            item.addEventListener('change', function() {
                if (!this.checked) {
                    if (checkAll) checkAll.checked = false;
                } else {
                    const allChecked = Array.from(selectItems).every(el => el.checked);
                    if (checkAll) checkAll.checked = allChecked;
                }
                updateBulkDeleteButton();
            });
        });

        // Bulk Delete Action
        if (btnHapusTerpilih) {
            btnHapusTerpilih.addEventListener('click', function() {
                const checkedItems = document.querySelectorAll('.select-item:checked');
                const ids = Array.from(checkedItems).map(el => el.value);

                if (ids.length === 0) return;

                if (!confirm(`Apakah Anda yakin ingin menghapus ${ids.length} pesan terpilih?`)) {
                    return;
                }

                this.disabled = true;
                this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menghapus...';

                fetch('{{ route('wa-notifikasi.bulk-delete') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ ids: ids })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        window.location.reload();
                    } else {
                        alert('Gagal menghapus: ' + data.message);
                        this.disabled = false;
                        this.innerHTML = `<i class="fa-solid fa-trash me-1"></i> Hapus Terpilih (<span id="selectedCountDisplay">${ids.length}</span>)`;
                    }
                })
                .catch(err => {
                    alert('Terjadi kesalahan koneksi.');
                    this.disabled = false;
                    this.innerHTML = `<i class="fa-solid fa-trash me-1"></i> Hapus Terpilih (<span id="selectedCountDisplay">${ids.length}</span>)`;
                });
            });
        }

        // Single send
        document.querySelectorAll('.btn-send-single').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                sendWa(id, this);
            });
        });

        if (btnKirimSemua) {
            btnKirimSemua.addEventListener('click', function() {
                if(!confirm('Anda yakin ingin memproses pengiriman semua pesan pending secara massal? Jendela ini jangan ditutup selama proses berlangsung.')) return;
                
                this.disabled = true;
                progressContainer.classList.remove('d-none');
                
                // Fetch pending IDs with the active filter
                const jenisTransaksi = '{{ $jenis_transaksi ?? 'semua' }}';
                fetch(`{{ route('wa-notifikasi.pending-ids') }}?jenis_transaksi=${jenisTransaksi}`)
                    .then(res => res.json())
                    .then(data => {
                        pendingIds = data.ids;
                        if(pendingIds.length === 0) {
                            alert('Tidak ada pesan pending.');
                            window.location.reload();
                            return;
                        }
                        currentIndex = 0;
                        successCount = 0;
                        failCount = 0;
                        processNext();
                    })
                    .catch(err => {
                        alert('Terjadi kesalahan saat memuat data pending.');
                        btnKirimSemua.disabled = false;
                        progressContainer.classList.add('d-none');
                    });
            });
        }

        function processNext() {
            if (currentIndex >= pendingIds.length) {
                // Done
                progressText.innerHTML = `Selesai! ${successCount} Berhasil, ${failCount} Gagal.`;
                progressPercentage.innerHTML = '100%';
                progressBar.style.width = '100%';
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
                return;
            }

            const id = pendingIds[currentIndex];
            const pct = Math.round((currentIndex / pendingIds.length) * 100);
            
            progressBar.style.width = pct + '%';
            progressPercentage.innerHTML = pct + '%';
            progressText.innerHTML = `Mengirim pesan ${currentIndex + 1} dari ${pendingIds.length}...`;

            // Highlight row if on current page
            const row = document.getElementById('row-' + id);
            if (row) {
                row.style.backgroundColor = '#f8f9fa';
            }

            fetch(`/admin/wa-notifikasi/send/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    successCount++;
                    if(row) updateRowSuccess(id);
                } else {
                    failCount++;
                    if(row) updateRowFail(id);
                }
            })
            .catch(err => {
                failCount++;
                if(row) updateRowFail(id);
            })
            .finally(() => {
                currentIndex++;
                // Add small delay to prevent rate limit (1 sec)
                setTimeout(processNext, 1000);
            });
        }

        function sendWa(id, btnElement) {
            btnElement.disabled = true;
            btnElement.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            
            fetch(`/admin/wa-notifikasi/send/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(res => res.json())
            .then(data => {
                btnElement.disabled = false;
                btnElement.innerHTML = '<i class="fa-solid fa-rotate-right"></i>';
                btnElement.setAttribute('title', 'Kirim Ulang');
                if(data.success) {
                    updateRowSuccess(id);
                } else {
                    updateRowFail(id);
                    alert('Gagal: ' + data.message);
                }
            })
            .catch(err => {
                btnElement.disabled = false;
                btnElement.innerHTML = '<i class="fa-solid fa-rotate-right"></i>';
                btnElement.setAttribute('title', 'Kirim Ulang');
                alert('Terjadi kesalahan koneksi.');
            });
        }

        function updateRowSuccess(id) {
            const col = document.getElementById('status-col-' + id);
            if(col) {
                col.innerHTML = '<span class="badge bg-success rounded-pill"><i class="fa-solid fa-check-double me-1"></i> Terkirim</span><div class="small text-secondary mt-1">Baru Saja</div>';
            }
            const row = document.getElementById('row-' + id);
            if(row) {
                row.style.backgroundColor = '';
            }
        }

        function updateRowFail(id) {
            const col = document.getElementById('status-col-' + id);
            if(col) {
                col.innerHTML = '<span class="badge bg-danger rounded-pill"><i class="fa-solid fa-xmark me-1"></i> Gagal</span>';
            }
            const row = document.getElementById('row-' + id);
            if(row) {
                row.style.backgroundColor = '';
            }
        }
    });
</script>
@endpush
