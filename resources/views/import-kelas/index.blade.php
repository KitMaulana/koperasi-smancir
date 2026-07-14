@extends('layouts.app')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--smancir-blue);">
                <i class="fa-solid fa-file-import me-2"></i>Import Kelas Massal
            </h4>
            <p class="text-muted mb-0" style="font-size: 13px;">
                Update kolom kelas & jenis kelamin dari file CSV pembagian kelas
            </p>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-exclamation me-2"></i>{!! session('error') !!}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i>{!! session('success') !!}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- ======== COMMIT RESULT ======== --}}
    @if(session('commitResult'))
    @php $cr = session('commitResult'); $cs = $cr['summary']; @endphp
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-success text-white fw-bold">
            <i class="fa-solid fa-circle-check me-2"></i>Laporan Hasil Import
        </div>
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 text-center" style="background: #e8f5e9;">
                        <div class="fs-3 fw-bold text-success">{{ $cs['updated_kelas'] }}</div>
                        <small class="text-muted">Kelas Diupdate</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 text-center" style="background: #e3f2fd;">
                        <div class="fs-3 fw-bold text-primary">{{ $cs['gender_filled'] }}</div>
                        <small class="text-muted">JK Diisi</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 text-center" style="background: #fff3e0;">
                        <div class="fs-3 fw-bold text-warning">{{ $cs['gender_fixed'] }}</div>
                        <small class="text-muted">JK Diperbaiki</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="p-3 rounded-3 text-center" style="background: #fce4ec;">
                        <div class="fs-3 fw-bold text-danger">{{ $cs['not_found'] }}</div>
                        <small class="text-muted">Tidak Ditemukan</small>
                    </div>
                </div>
            </div>

            @if(!empty($cs['per_rombel']))
            <h6 class="fw-bold mt-3"><i class="fa-solid fa-chart-bar me-1"></i> Update Per Rombel</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="table-light"><tr><th>Rombel</th><th>Jumlah Update</th></tr></thead>
                    <tbody>
                        @foreach($cs['per_rombel'] as $rombel => $count)
                        <tr><td>{{ $rombel }}</td><td>{{ $count }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            <div class="mt-3">
                <span class="badge bg-secondary"><i class="fa-solid fa-database me-1"></i>Backup: {{ $cr['backup_file'] }}</span>
            </div>
        </div>
    </div>
    @endif

    {{-- ======== FORM UPLOAD ======== --}}
    @if(!isset($preview) || !$preview)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: var(--smancir-blue); color: #fff;">
            <span><i class="fa-solid fa-upload me-2"></i>Upload / Pilih File CSV</span>
            <a href="{{ route('import-kelas.template') }}" class="btn btn-sm btn-light text-dark fw-bold">
                <i class="fa-solid fa-download me-1"></i>Unduh Template CSV
            </a>
        </div>
        <div class="card-body">
            <form action="{{ route('import-kelas.preview') }}" method="POST" enctype="multipart/form-data" id="formPreview">
                @csrf

                <div class="row g-3">
                    {{-- Setting --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Tahun Pelajaran (Setting) <span class="text-danger">*</span></label>
                        <select name="setting_id" class="form-select" required>
                            @foreach($settings as $s)
                            <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                {{ $s->tahun_pelajaran }} {{ $s->is_active ? '(Aktif)' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Overwrite --}}
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="overwrite_kelas" value="1" id="overwriteKelas">
                            <label class="form-check-label fw-bold" for="overwriteKelas">
                                <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>
                                Timpa kelas yang sudah ada
                            </label>
                            <div class="text-muted" style="font-size: 12px;">Jika dicentang, kelas yang sudah terisi akan di-overwrite dengan nilai dari CSV</div>
                        </div>
                    </div>

                    {{-- Upload File --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Upload File CSV Baru</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" id="csvFileInput">
                        <div class="text-muted" style="font-size: 12px;">
                            Format header: <code>nisn,nama,lp,kelas</code> — Maks 2MB | 
                            <a href="{{ route('import-kelas.template') }}" class="text-primary fw-bold text-decoration-none">
                                <i class="fa-solid fa-download me-1"></i>Unduh Template CSV
                            </a>
                        </div>
                    </div>

                    {{-- Existing files --}}
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Atau Gunakan File yang Sudah Ada</label>
                        <select name="existing_file" class="form-select" id="existingFileSelect">
                            <option value="">-- Pilih file di storage --</option>
                            @foreach($existingFiles as $ef)
                            @php
                                $filename = basename($ef['path']);
                                $isSelected = ($filename === 'data_kelas_X_2026-2027.csv' || (str_contains($filename, 'data_kelas') && count($existingFiles) === 1));
                            @endphp
                            <option value="{{ $ef['path'] }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $ef['name'] }} ({{ number_format($ef['size']/1024, 1) }} KB)
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-magnifying-glass me-2"></i>Preview (Dry-Run)
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ======== PREVIEW RESULT ======== --}}
    @if(isset($preview) && $preview)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold" style="background: var(--smancir-blue); color: #fff;">
            <i class="fa-solid fa-eye me-2"></i>Preview Hasil Import — {{ $setting->tahun_pelajaran }}
            <span class="badge bg-warning text-dark ms-2">DRY-RUN — Belum ada yang disimpan</span>
        </div>
        <div class="card-body">
            {{-- Summary Cards --}}
            <div class="row g-3 mb-4">
                <div class="col-md-2 col-4">
                    <div class="p-3 rounded-3 text-center" style="background: #e8f5e9; border-left: 4px solid #4caf50;">
                        <div class="fs-4 fw-bold text-success">{{ count($matched) }}</div>
                        <small class="text-muted fw-bold">Siap Update</small>
                    </div>
                </div>
                <div class="col-md-2 col-4">
                    <div class="p-3 rounded-3 text-center" style="background: #fce4ec; border-left: 4px solid #e53935;">
                        <div class="fs-4 fw-bold text-danger">{{ count($not_found) }}</div>
                        <small class="text-muted fw-bold">Tidak Ditemukan</small>
                    </div>
                </div>
                <div class="col-md-2 col-4">
                    <div class="p-3 rounded-3 text-center" style="background: #fff8e1; border-left: 4px solid #ff9800;">
                        <div class="fs-4 fw-bold text-warning">{{ count($ambiguous) }}</div>
                        <small class="text-muted fw-bold">Ambigu</small>
                    </div>
                </div>
                <div class="col-md-2 col-4">
                    <div class="p-3 rounded-3 text-center" style="background: #f3e5f5; border-left: 4px solid #9c27b0;">
                        <div class="fs-4 fw-bold" style="color: #9c27b0;">{{ count($skipped_kelas) }}</div>
                        <small class="text-muted fw-bold">Dilewati</small>
                    </div>
                </div>
                <div class="col-md-2 col-4">
                    <div class="p-3 rounded-3 text-center" style="background: #e3f2fd; border-left: 4px solid #1976d2;">
                        <div class="fs-4 fw-bold text-primary">{{ $gender_fill }}</div>
                        <small class="text-muted fw-bold">JK Akan Diisi</small>
                    </div>
                </div>
                <div class="col-md-2 col-4">
                    <div class="p-3 rounded-3 text-center" style="background: #fff3e0; border-left: 4px solid #e65100;">
                        <div class="fs-4 fw-bold" style="color: #e65100;">{{ count($gender_mismatch) }}</div>
                        <small class="text-muted fw-bold">Selisih JK</small>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mb-3" style="font-size: 13px;">
                <span class="badge bg-light text-dark border">Total CSV: {{ $total_csv }}</span>
                <span class="badge bg-light text-dark border">Total DB ({{ $setting->tahun_pelajaran }}): {{ $total_db }}</span>
                <span class="badge bg-light text-dark border">JK Sudah Sesuai: {{ $gender_match }}</span>
            </div>

            @if(!empty($csv_errors))
            <div class="alert alert-warning mb-3">
                <h6 class="fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Peringatan Parse CSV</h6>
                <ul class="mb-0" style="font-size: 13px;">
                    @foreach($csv_errors as $err)
                    <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- FORM COMMIT --}}
            <form action="{{ route('import-kelas.commit') }}" method="POST" id="formCommit">
                @csrf

                {{-- TABS --}}
                <ul class="nav nav-tabs mb-3" id="previewTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tabMatched" type="button">
                            <i class="fa-solid fa-check-circle text-success me-1"></i>Siap Update <span class="badge bg-success">{{ count($matched) }}</span>
                        </button>
                    </li>
                    @if(count($gender_mismatch) > 0)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tabGenderMismatch" type="button">
                            <i class="fa-solid fa-venus-mars text-danger me-1"></i>Selisih JK <span class="badge bg-danger">{{ count($gender_mismatch) }}</span>
                        </button>
                    </li>
                    @endif
                    @if(count($not_found) > 0)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tabNotFound" type="button">
                            <i class="fa-solid fa-circle-xmark text-danger me-1"></i>Tidak Ditemukan <span class="badge bg-danger">{{ count($not_found) }}</span>
                        </button>
                    </li>
                    @endif
                    @if(count($ambiguous) > 0)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tabAmbiguous" type="button">
                            <i class="fa-solid fa-question-circle text-warning me-1"></i>Ambigu <span class="badge bg-warning text-dark">{{ count($ambiguous) }}</span>
                        </button>
                    </li>
                    @endif
                    @if(count($skipped_kelas) > 0)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tabSkipped" type="button">
                            <i class="fa-solid fa-forward text-secondary me-1"></i>Dilewati <span class="badge bg-secondary">{{ count($skipped_kelas) }}</span>
                        </button>
                    </li>
                    @endif
                    @if(!empty($per_rombel))
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tabRombel" type="button">
                            <i class="fa-solid fa-chart-bar text-info me-1"></i>Per Rombel
                        </button>
                    </li>
                    @endif
                </ul>

                <div class="tab-content" id="previewTabContent">
                    {{-- TAB: Siap Update --}}
                    <div class="tab-pane fade show active" id="tabMatched" role="tabpanel">
                        @if(count($matched) > 0)
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-hover align-middle" style="font-size: 13px;">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width:40px;">#</th>
                                        <th>Nama (CSV)</th>
                                        <th>Nama (DB)</th>
                                        <th>NISN</th>
                                        <th>Kelas Baru</th>
                                        <th>JK (DB)</th>
                                        <th>JK (CSV)</th>
                                        <th>Aksi JK</th>
                                        <th>Match</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($matched as $i => $m)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $m['nama_csv'] }}</td>
                                        <td>{{ $m['nama_db'] }}</td>
                                        <td><code>{{ $m['nisn'] }}</code></td>
                                        <td><span class="badge bg-primary">{{ $m['kelas_baru'] }}</span></td>
                                        <td>
                                            @if($m['jk_db'])
                                                <span class="badge {{ $m['jk_db'] == 'L' ? 'bg-info' : 'bg-pink' }}">{{ $m['jk_db'] }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td><span class="badge {{ $m['jk_csv'] == 'L' ? 'bg-info' : 'bg-pink' }}">{{ $m['jk_csv'] }}</span></td>
                                        <td>
                                            @if($m['gender_action'] == 'fill')
                                                <span class="badge bg-success"><i class="fa-solid fa-plus me-1"></i>Isi</span>
                                            @elseif($m['gender_action'] == 'match')
                                                <span class="badge bg-secondary"><i class="fa-solid fa-check me-1"></i>Sesuai</span>
                                            @elseif($m['gender_action'] == 'mismatch')
                                                <span class="badge bg-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>Selisih</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-light text-dark border">{{ $m['match_method'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @else
                        <div class="text-center text-muted py-4">Tidak ada data yang cocok untuk diupdate.</div>
                        @endif
                    </div>

                    {{-- TAB: Selisih JK --}}
                    @if(count($gender_mismatch) > 0)
                    <div class="tab-pane fade" id="tabGenderMismatch" role="tabpanel">
                        <div class="alert alert-danger mb-3">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i>
                            <strong>SELISIH JENIS KELAMIN — Perlu Review Manual</strong><br>
                            <span style="font-size: 13px;">Siswa-siswa berikut memiliki jenis kelamin di database yang BERBEDA dengan CSV. Centang baris yang ingin diperbaiki mengikuti CSV.</span>
                        </div>
                        <div class="mb-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAllGender">
                                <i class="fa-solid fa-check-double me-1"></i>Pilih Semua
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnDeselectAllGender">
                                <i class="fa-solid fa-xmark me-1"></i>Hapus Semua
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover align-middle" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:40px;"><input type="checkbox" id="checkAllGender"></th>
                                        <th>Nama (DB)</th>
                                        <th>NISN</th>
                                        <th>Kelas</th>
                                        <th>JK di Database</th>
                                        <th>JK di CSV</th>
                                        <th>Match</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($gender_mismatch as $gm)
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="fix_gender[]" value="{{ $gm['student_id'] }}" class="form-check-input gender-check">
                                        </td>
                                        <td>{{ $gm['nama_db'] }}</td>
                                        <td><code>{{ $gm['nisn'] }}</code></td>
                                        <td>{{ $gm['csv_kelas'] }}</td>
                                        <td>
                                            <span class="badge bg-danger">{{ $gm['db_gender'] ?: '(kosong)' }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">{{ $gm['csv_gender'] }}</span>
                                            <small class="text-muted">(dari CSV)</small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border">{{ $gm['match_method'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    {{-- TAB: Tidak Ditemukan --}}
                    @if(count($not_found) > 0)
                    <div class="tab-pane fade" id="tabNotFound" role="tabpanel">
                        <div class="alert alert-warning mb-3">
                            <i class="fa-solid fa-circle-xmark me-2"></i>
                            Siswa-siswa berikut ada di CSV tapi <strong>tidak ditemukan</strong> di database untuk setting {{ $setting->tahun_pelajaran }}.
                        </div>
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-hover align-middle" style="font-size: 13px;">
                                <thead class="table-light sticky-top">
                                    <tr><th>#</th><th>NISN</th><th>Nama</th><th>JK</th><th>Kelas</th><th>Baris CSV</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($not_found as $i => $nf)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td><code>{{ $nf['nisn'] }}</code></td>
                                        <td>{{ $nf['nama'] }}</td>
                                        <td>{{ $nf['lp'] }}</td>
                                        <td>{{ $nf['kelas'] }}</td>
                                        <td>{{ $nf['line'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    {{-- TAB: Ambigu --}}
                    @if(count($ambiguous) > 0)
                    <div class="tab-pane fade" id="tabAmbiguous" role="tabpanel">
                        <div class="alert alert-warning mb-3">
                            <i class="fa-solid fa-question-circle me-2"></i>
                            Siswa-siswa berikut cocok dengan <strong>lebih dari satu record</strong> di database. Perlu review manual.
                        </div>
                        @foreach($ambiguous as $amb)
                        <div class="card mb-2 border-warning">
                            <div class="card-body p-2" style="font-size: 13px;">
                                <strong>CSV:</strong> {{ $amb['csv']['nama'] }} (NISN: {{ $amb['csv']['nisn'] }}, Kelas: {{ $amb['csv']['kelas'] }})<br>
                                <strong>Alasan:</strong> {{ $amb['reason'] }}<br>
                                <strong>Kandidat di DB:</strong>
                                <ul class="mb-0 mt-1">
                                    @foreach($amb['candidates'] as $c)
                                    <li>ID {{ $c['id'] }}: {{ $c['nama'] }} (NISN: {{ $c['nisn'] ?? '-' }}, Kelas: {{ $c['kelas'] ?? '-' }})</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    {{-- TAB: Dilewati --}}
                    @if(count($skipped_kelas) > 0)
                    <div class="tab-pane fade" id="tabSkipped" role="tabpanel">
                        <div class="alert alert-info mb-3">
                            <i class="fa-solid fa-forward me-2"></i>
                            Siswa-siswa berikut <strong>sudah memiliki kelas</strong> dan dilewati. Centang opsi "Timpa kelas yang sudah ada" untuk mengoverwrite.
                        </div>
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-hover align-middle" style="font-size: 13px;">
                                <thead class="table-light sticky-top">
                                    <tr><th>#</th><th>Nama</th><th>NISN</th><th>Kelas di DB</th><th>Kelas di CSV</th><th>Match</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($skipped_kelas as $i => $sk)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $sk['db']['nama'] }}</td>
                                        <td><code>{{ $sk['csv']['nisn'] }}</code></td>
                                        <td><span class="badge bg-secondary">{{ $sk['db']['kelas'] }}</span></td>
                                        <td><span class="badge bg-primary">{{ $sk['csv']['kelas'] }}</span></td>
                                        <td><span class="badge bg-light text-dark border">{{ $sk['match_method'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    {{-- TAB: Per Rombel --}}
                    @if(!empty($per_rombel))
                    <div class="tab-pane fade" id="tabRombel" role="tabpanel">
                        <h6 class="fw-bold mb-3">Ringkasan Update Per Rombel</h6>
                        <div class="row g-2">
                            @foreach($per_rombel as $rombel => $count)
                            <div class="col-md-3 col-4">
                                <div class="p-3 rounded-3 text-center border">
                                    <div class="fs-5 fw-bold" style="color: var(--smancir-blue);">{{ $count }}</div>
                                    <small class="text-muted fw-bold">{{ $rombel }}</small>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Action Buttons --}}
                <div class="mt-4 d-flex gap-2 flex-wrap">
                    @if(count($matched) > 0)
                    <button type="submit" class="btn btn-success btn-lg" onclick="return confirm('Yakin ingin melakukan import? Backup otomatis akan dibuat sebelumnya.')">
                        <i class="fa-solid fa-download me-2"></i>Proses Import ({{ count($matched) }} siswa)
                    </button>
                    @endif
                    <a href="{{ route('import-kelas.index') }}" class="btn btn-outline-secondary btn-lg">
                        <i class="fa-solid fa-arrow-left me-2"></i>Kembali & Upload Ulang
                    </a>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ======== HISTORY LOG ======== --}}
    @if(isset($importLogs) && $importLogs->count() > 0)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold" style="background: #f8f9fa;">
            <i class="fa-solid fa-clock-rotate-left me-2"></i>Riwayat Import Terakhir
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>User</th>
                            <th>File</th>
                            <th>Kelas Update</th>
                            <th>JK Diisi</th>
                            <th>JK Fix</th>
                            <th>Tidak Ditemukan</th>
                            <th>Backup</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($importLogs as $log)
                        @php $ls = $log->summary ?? []; @endphp
                        <tr>
                            <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $log->user->name ?? '-' }}</td>
                            <td><code>{{ $log->filename }}</code></td>
                            <td>{{ $ls['updated_kelas'] ?? 0 }}</td>
                            <td>{{ $ls['gender_filled'] ?? 0 }}</td>
                            <td>{{ $ls['gender_fixed'] ?? 0 }}</td>
                            <td>{{ $ls['not_found'] ?? 0 }}</td>
                            <td>
                                @if($log->backup_file)
                                <span class="badge bg-secondary">{{ basename($log->backup_file) }}</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

<style>
    .bg-pink { background-color: #e91e9c !important; color: #fff; }
    .nav-tabs .nav-link { font-size: 13px; padding: 8px 12px; }
    .nav-tabs .nav-link.active { border-bottom: 3px solid var(--smancir-blue); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Disable existing file select when file is uploaded and vice versa
    const csvInput = document.getElementById('csvFileInput');
    const existingSelect = document.getElementById('existingFileSelect');

    if (csvInput && existingSelect) {
        csvInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                existingSelect.value = '';
                existingSelect.disabled = true;
            } else {
                existingSelect.disabled = false;
            }
        });

        existingSelect.addEventListener('change', function() {
            if (this.value) {
                csvInput.value = '';
                csvInput.disabled = true;
            } else {
                csvInput.disabled = false;
            }
        });
    }

    // Gender mismatch: Select All / Deselect All
    const checkAll = document.getElementById('checkAllGender');
    const btnSelectAll = document.getElementById('btnSelectAllGender');
    const btnDeselectAll = document.getElementById('btnDeselectAllGender');
    const genderChecks = document.querySelectorAll('.gender-check');

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            genderChecks.forEach(cb => cb.checked = this.checked);
        });
    }
    if (btnSelectAll) {
        btnSelectAll.addEventListener('click', function() {
            genderChecks.forEach(cb => cb.checked = true);
            if (checkAll) checkAll.checked = true;
        });
    }
    if (btnDeselectAll) {
        btnDeselectAll.addEventListener('click', function() {
            genderChecks.forEach(cb => cb.checked = false);
            if (checkAll) checkAll.checked = false;
        });
    }
});
</script>
@endsection
