@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--smancir-blue);">
            <i class="fa-solid fa-database me-2"></i> Backup & Restore Database
        </h4>
        <div class="text-muted" style="font-size: 13px;">
            Kelola backup database untuk menjaga keamanan data koperasi.
            <span class="badge {{ $driver === 'sqlite' ? 'bg-info' : 'bg-success' }} bg-opacity-75 ms-1" style="font-size: 11px;">{{ strtoupper($driver) }}</span>
            <span class="ms-1">Ukuran: <strong>{{ $dbSize > 1048576 ? number_format($dbSize / 1048576, 1) . ' MB' : number_format($dbSize / 1024, 1) . ' KB' }}</strong></span>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" style="border-radius: 10px; font-size: 14px;">
    <i class="fa-solid fa-check-circle me-2"></i>{!! session('success') !!}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert" style="border-radius: 10px; font-size: 14px;">
    <i class="fa-solid fa-exclamation-triangle me-2"></i>{!! session('error') !!}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Action Cards --}}
<div class="row g-3 mb-4">
    {{-- Create Backup Card --}}
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px; background: linear-gradient(135deg, #0A3D73, #1a6dd4);">
                        <i class="fa-solid fa-download text-white" style="font-size: 20px;"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0">Buat Backup Baru</h5>
                        <span class="text-muted" style="font-size: 12px;">Simpan salinan database saat ini</span>
                    </div>
                </div>
                <form action="{{ route('backup.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold" style="font-size: 13px;">Label / Catatan (opsional)</label>
                        <input type="text" name="label" class="form-control" placeholder="Contoh: sebelum-tutup-buku, akhir-bulan-april ..." style="border-radius: 8px; font-size: 13px;">
                    </div>
                    <button type="submit" id="btnBackup" class="btn btn-primary-custom w-100 fw-bold" style="border-radius: 8px;" onclick="const btn=this; const oldHtml=btn.innerHTML; btn.disabled=true; btn.innerHTML='<i class=\'fa-solid fa-spinner fa-spin me-2\'></i> Sedang membuat backup...'; btn.form.submit(); setTimeout(()=>{ btn.disabled=false; btn.innerHTML=oldHtml; }, 5000);">
                        <i class="fa-solid fa-hard-drive me-2"></i> Backup Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Restore from Upload Card --}}
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 14px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px; background: linear-gradient(135deg, #e67e22, #f39c12);">
                        <i class="fa-solid fa-upload text-white" style="font-size: 20px;"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0">Restore dari File</h5>
                        <span class="text-muted" style="font-size: 12px;">Upload file backup untuk mengembalikan data</span>
                    </div>
                </div>
                <form action="{{ route('backup.upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold" style="font-size: 13px;">Pilih File Backup ({{ $driver === 'sqlite' ? '.sqlite' : '.sql' }})</label>
                        <input type="file" name="backup_file" class="form-control" accept="{{ $driver === 'sqlite' ? '.sqlite,.db,.sqlite3' : '.sql' }}" required style="border-radius: 8px; font-size: 13px;">
                    </div>
                    <button type="submit" class="btn btn-warning w-100 fw-bold text-white" style="border-radius: 8px;" onclick="return confirm('PERINGATAN: Restore akan mengganti SELURUH database saat ini dengan file yang diupload.\n\nBackup otomatis akan dibuat sebelum proses restore.\n\nLanjutkan?')">
                        <i class="fa-solid fa-rotate-left me-2"></i> Restore dari Upload
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Tips --}}
<div class="alert border-0 shadow-sm mb-4" style="border-radius: 12px; background: linear-gradient(135deg, #e8f4fd, #d0eafc); border-left: 4px solid var(--smancir-blue) !important;">
    <div class="d-flex align-items-start">
        <i class="fa-solid fa-lightbulb me-3 mt-1" style="color: var(--smancir-blue); font-size: 18px;"></i>
        <div style="font-size: 13px;">
            <strong style="color: var(--smancir-blue);">Tips Backup Rutin:</strong>
            <ul class="mb-0 mt-1" style="padding-left: 18px;">
                <li>Lakukan backup <strong>setiap hari kerja</strong> atau setiap selesai input data transaksi.</li>
                <li>Gunakan label yang jelas agar mudah dicari jika diperlukan restore.</li>
                <li>Simpan file backup di <strong>Google Drive / Flashdisk</strong> sebagai cadangan tambahan.</li>
                <li>Sebelum proses <strong>Tutup Buku</strong>, pastikan sudah membuat backup terlebih dahulu.</li>
            </ul>
        </div>
    </div>
</div>

{{-- Backup History Table --}}
<div class="card border-0 shadow-sm" style="border-radius: 14px;">
    <div class="card-header bg-white border-bottom-0 px-4 pt-4 pb-0">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left me-2 text-muted"></i> Riwayat Backup</h5>
            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-2" style="font-size: 13px;">
                {{ count($backups) }} backup tersimpan
            </span>
        </div>
    </div>
    <div class="card-body px-4 pb-4">
        @if(count($backups) === 0)
        <div class="text-center py-5">
            <i class="fa-solid fa-box-open text-muted" style="font-size: 48px;"></i>
            <p class="text-muted mt-3 fw-bold">Belum ada backup database.</p>
            <p class="text-muted" style="font-size: 13px;">Klik tombol "Backup Sekarang" di atas untuk membuat backup pertama Anda.</p>
        </div>
        @else
        <div class="table-responsive">
            <table class="table table-hover align-middle" style="font-size: 13px;">
                <thead>
                    <tr class="table-light">
                        <th class="fw-bold" style="width: 5%;">NO</th>
                        <th class="fw-bold" style="width: 40%;">NAMA FILE</th>
                        <th class="fw-bold text-center" style="width: 12%;">UKURAN</th>
                        <th class="fw-bold text-center" style="width: 20%;">TANGGAL & WAKTU</th>
                        <th class="fw-bold text-center" style="width: 23%;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($backups as $i => $backup)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px; min-width: 32px; background: {{ str_contains($backup['filename'], 'before_restore') || str_contains($backup['filename'], 'before_upload') ? '#fff3cd' : '#e8f4fd' }};">
                                    <i class="fa-solid {{ str_contains($backup['filename'], 'before_restore') || str_contains($backup['filename'], 'before_upload') ? 'fa-shield text-warning' : 'fa-database' }}" style="font-size: 14px; {{ str_contains($backup['filename'], 'before_restore') || str_contains($backup['filename'], 'before_upload') ? '' : 'color: var(--smancir-blue);' }}"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark" style="word-break: break-all;">{{ $backup['filename'] }}</div>
                                    @if(str_contains($backup['filename'], 'before_restore') || str_contains($backup['filename'], 'before_upload'))
                                    <span class="badge bg-warning bg-opacity-10 text-warning" style="font-size: 10px;">Auto-backup keamanan</span>
                                    @endif
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size: 9px;">{{ $backup['type'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="text-center fw-bold text-muted">{{ $backup['size_formatted'] }}</td>
                        <td class="text-center">{{ $backup['created_at_formatted'] }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm shadow-sm">
                                <a href="{{ route('backup.download', $backup['filename']) }}" class="btn btn-outline-primary" title="Download">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                                <button type="button" class="btn btn-outline-success" title="Restore" onclick="confirmRestore('{{ $backup['filename'] }}')">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                                <button type="button" class="btn btn-outline-danger" title="Hapus" onclick="confirmDelete('{{ $backup['filename'] }}')">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>

{{-- Hidden Forms for Restore and Delete --}}
<form id="restoreForm" method="POST" style="display: none;">
    @csrf
</form>
<form id="deleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<script>
function confirmRestore(filename) {
    if(confirm('⚠️ PERINGATAN RESTORE DATABASE ⚠️\n\nDatabase saat ini akan DIGANTI dengan backup:\n"' + filename + '"\n\nBackup keamanan otomatis akan dibuat sebelum restore.\n\nApakah Anda yakin ingin melanjutkan?')) {
        const form = document.getElementById('restoreForm');
        form.action = '/backup/restore/' + filename;
        form.submit();
    }
}

function confirmDelete(filename) {
    if(confirm('Hapus file backup:\n"' + filename + '"?\n\nFile yang dihapus tidak bisa dikembalikan.')) {
        const form = document.getElementById('deleteForm');
        form.action = '/backup/' + filename;
        form.submit();
    }
}
</script>
@endsection
