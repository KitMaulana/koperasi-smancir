@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0" style="color: var(--smancir-blue); font-weight: 700;">Dokumen Penting</h4>
            <p class="text-muted mb-0 mt-1">Daftar dokumen dan informasi resmi dari Koperasi Budi Utama.</p>
        </div>
        @if(auth()->check() && auth()->user()->role == 'guru')
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary fw-bold px-3" style="border-radius: 8px;">
                <i class="fa-solid fa-arrow-left me-1"></i> KEMBALI
            </a>
        @endif
    </div>
</div>

<div class="row">
    @forelse($documents as $doc)
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card h-100 shadow-sm border-0 rounded-3 transition-hover">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center mb-3">
                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-3 p-3 me-3">
                        <i class="fa-solid fa-file-pdf fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold">{{ $doc->nama_file }}</h6>
                        <small class="text-muted">Dibagikan pada {{ $doc->created_at->format('d M Y') }}</small>
                    </div>
                </div>
                <div class="mt-auto">
                    <button type="button" 
                            class="btn btn-primary-custom w-100 fw-bold py-2 shadow-sm btn-preview" 
                            data-url="{{ $doc->link_drive }}" 
                            data-title="{{ $doc->nama_file }}">
                        <i class="fa-solid fa-eye me-1"></i> Lihat Dokumen
                    </button>
                    <a href="{{ $doc->link_drive }}" target="_blank" class="btn btn-outline-secondary w-100 fw-bold py-2 mt-2 shadow-sm">
                        <i class="fa-solid fa-download me-1"></i> Buka / Unduh
                    </a>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card shadow-sm border-0 rounded-3 py-5 text-center">
            <div class="card-body">
                <i class="fa-solid fa-folder-open fa-3x text-muted mb-3 d-block"></i>
                <h5 class="text-muted">Belum ada dokumen yang dibagikan.</h5>
                <p class="text-muted small">Cek kembali nanti untuk pembaruan informasi dari kami.</p>
            </div>
        </div>
    </div>
    @endforelse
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
                <a id="externalLink" href="#" target="_blank" class="btn btn-primary fw-bold px-4">
                    <i class="fa-solid fa-external-link me-1"></i> Buka Fullscreen
                </a>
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
    const externalLink = document.getElementById('externalLink');
    const loader = document.getElementById('loader');

    document.querySelectorAll('.btn-preview').forEach(button => {
        button.addEventListener('click', function() {
            let originalUrl = this.getAttribute('data-url');
            let title = this.getAttribute('data-title');
            
            // Transform Google Drive link to Preview link
            let previewUrl = originalUrl;
            if (originalUrl.includes('drive.google.com')) {
                // If it's a view link, convert to preview
                previewUrl = originalUrl.replace(/\/view(\?.*)?$/, '/preview');
                previewUrl = previewUrl.replace(/\/edit(\?.*)?$/, '/preview');
            }

            previewLabel.textContent = title;
            externalLink.href = originalUrl;
            
            // Show loader, hide iframe
            loader.style.display = 'block';
            previewIframe.style.display = 'none';
            previewIframe.src = previewUrl;

            previewModal.show();

            // When iframe loads, hide loader
            previewIframe.onload = function() {
                loader.style.display = 'none';
                previewIframe.style.display = 'block';
            };
        });
    });

    // Clear src when modal closed
    document.getElementById('previewModal').addEventListener('hidden.bs.modal', function () {
        previewIframe.src = '';
    });
});
</script>

<style>
    .transition-hover {
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }
    .transition-hover:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .icon-box {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>
@endsection
