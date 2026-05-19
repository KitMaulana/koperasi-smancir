@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <h4 class="mb-0" style="color: var(--smancir-blue); font-weight: 700;">Data Penting</h4>
        <p class="text-muted mb-0 mt-1">Kelola dokumen format PDF/Lainnya yang ditautkan dari Google Drive.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-plus-circle me-1"></i> Tambah Data Penting</h6>
            </div>
            <div class="card-body">
                <form action="{{ route('data-penting.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama File / Dokumen</label>
                        <input type="text" name="nama_file" class="form-control" placeholder="Contoh: Laporan Tahunan 2023" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Link Google Drive (URL)</label>
                        <input type="url" name="link_drive" class="form-control" placeholder="https://drive.google.com/..." required>
                        <small class="text-muted">Pastikan setting sharing di Drive sudah "Anyone with the link can view".</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold d-block">Tampilkan Untuk:</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="is_guru" id="checkGuru" value="1">
                            <label class="form-check-label" for="checkGuru">Guru</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="is_siswa" id="checkSiswa" value="1">
                            <label class="form-check-label" for="checkSiswa">Siswa</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                        <i class="fa-solid fa-save me-1"></i> Simpan Data
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="fa-solid fa-database me-1"></i> Daftar Dokumen</h6>
            </div>
            <div class="card-body p-0">
                @if(session('success'))
                    <div class="alert alert-success m-3 border-0">{{ session('success') }}</div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">No</th>
                                <th>Nama File</th>
                                <th>Target</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dataPentings as $index => $data)
                            <tr>
                                <td class="ps-3">{{ $dataPentings->firstItem() + $index }}</td>
                                <td>
                                    <div class="fw-bold">{{ $data->nama_file }}</div>
                                    <small class="text-primary truncate-text" style="max-width: 250px; display: block;">{{ $data->link_drive }}</small>
                                </td>
                                <td>
                                    @if($data->is_guru)
                                        <span class="badge bg-success">Guru</span>
                                    @endif
                                    @if($data->is_siswa)
                                        <span class="badge bg-info text-dark">Siswa</span>
                                    @endif
                                    @if(!$data->is_guru && !$data->is_siswa)
                                        <span class="badge bg-secondary">Hanya Admin</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-info btn-preview" 
                                                data-url="{{ $data->link_drive }}" 
                                                data-title="{{ $data->nama_file }}" title="Pratinjau">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <a href="{{ $data->link_drive }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Buka Link">
                                            <i class="fa-solid fa-external-link"></i>
                                        </a>
                                        <form action="{{ route('data-penting.destroy', $data) }}" method="POST" onsubmit="return confirm('Hapus data ini?');" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">Belum ada data penting yang diunggah.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-3">
                    {{ $dataPentings->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold text-primary" id="previewModalLabel">Pratinjau Dokumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div id="loader" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Memuat dokumen dari Google Drive...</p>
                </div>
                <iframe id="previewIframe" src="" width="100%" height="600px" style="display: none; border: none;"></iframe>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
    const previewIframe = document.getElementById('previewIframe');
    const previewLabel = document.getElementById('previewModalLabel');
    const loader = document.getElementById('loader');

    document.querySelectorAll('.btn-preview').forEach(button => {
        button.addEventListener('click', function() {
            let originalUrl = this.getAttribute('data-url');
            let title = this.getAttribute('data-title');
            
            let previewUrl = originalUrl;
            if (originalUrl.includes('drive.google.com')) {
                previewUrl = originalUrl.replace(/\/view(\?.*)?$/, '/preview');
                previewUrl = previewUrl.replace(/\/edit(\?.*)?$/, '/preview');
            }

            previewLabel.textContent = title;
            loader.style.display = 'block';
            previewIframe.style.display = 'none';
            previewIframe.src = previewUrl;

            previewModal.show();

            previewIframe.onload = function() {
                loader.style.display = 'none';
                previewIframe.style.display = 'block';
            };
        });
    });

    document.getElementById('previewModal').addEventListener('hidden.bs.modal', function () {
        previewIframe.src = '';
    });
});
</script>

<style>
    .truncate-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>
@endsection
