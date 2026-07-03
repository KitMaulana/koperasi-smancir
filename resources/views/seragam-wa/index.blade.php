@extends('layouts.app')

@section('content')
<div class="row mb-4 align-items-center" style="font-family: 'Nunito', sans-serif;">
    <div class="col-md-6">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue); font-size: 22px;">
            <i class="fa-brands fa-whatsapp text-success me-2"></i>Manajemen WA Seragam
        </h4>
        <div class="text-muted" style="font-size: 13px;">Kelola prospek, penawaran, pengingat tagihan, dan konfirmasi seragam lewat WhatsApp</div>
    </div>
</div>

{{-- Selector Tahun Pelajaran & Dashboard Stats --}}
<div class="card border-0 shadow-sm rounded-3 mb-4" style="font-family: 'Nunito', sans-serif; background: linear-gradient(135deg, #ffffff, #f8fafc);">
    <div class="card-body p-3">
        <div class="row align-items-center g-3">
            <div class="col-md-4 border-end-md" style="border-color: #e2e8f0;">
                <label class="form-label fw-bold mb-1 text-secondary" style="font-size: 11px; letter-spacing: 0.5px;">TAHUN PELAJARAN</label>
                <div class="d-flex gap-2 align-items-center">
                    <select class="form-select form-select-sm fw-bold border-2" style="border-color: #cbd5e1; font-size: 14px; min-width: 180px;" onchange="window.location.href = '{{ route('seragam.wa.index') }}?setting_id=' + this.value;">
                        @foreach($tahunPelajarans as $tp)
                            <option value="{{ $tp->id }}" {{ $selectedSettingId == $tp->id ? 'selected' : '' }}>
                                Tahun Pelajaran {{ $tp->tahun_pelajaran }} {{ $tp->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-primary btn-sm fw-bold text-nowrap px-3 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahTahunPelajaran">
                        <i class="fa-solid fa-calendar-plus"></i> Tambah
                    </button>
                </div>
            </div>
            <div class="col-md-8">
                <div class="row text-center text-md-start">
                    <div class="col-4 border-end" style="border-color: #e2e8f0;">
                        <div class="text-muted" style="font-size: 10px; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px;">Total Prospek WA</div>
                        <div class="fw-extrabold h4 mb-0 text-primary mt-1" style="font-weight: 800;">{{ $totalProspek }} <span style="font-size: 11px; font-weight: normal;" class="text-muted">siswa</span></div>
                    </div>
                    <div class="col-4 border-end" style="border-color: #e2e8f0;">
                        <div class="text-muted" style="font-size: 10px; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px;">Total Penjualan</div>
                        <div class="fw-extrabold h4 mb-0 text-success mt-1" style="font-weight: 800;">{{ $totalPenjualan }} <span style="font-size: 11px; font-weight: normal;" class="text-muted">siswa</span></div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted" style="font-size: 10px; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px;">Butuh Verifikasi</div>
                        <div class="fw-extrabold h4 mb-0 text-danger mt-1" style="font-weight: 800;">{{ $totalWaitingConfirm }} <span style="font-size: 11px; font-weight: normal;" class="text-muted">pesanan</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Global Status Alerts --}}
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4 py-2" role="alert" style="font-size: 13px;">
    <i class="fa-solid fa-check-circle me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4 py-2" role="alert" style="font-size: 13px;">
    <i class="fa-solid fa-exclamation-circle me-1"></i> {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4 py-2" role="alert" style="font-size: 13px;">
    <ul class="mb-0">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Central Navigation Tabs --}}
<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-5" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <div class="card-header bg-white border-0 pt-3 px-3">
        <ul class="nav nav-pills nav-fill border-bottom pb-2" id="waTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold px-3 py-2 rounded-pill active" id="input-tab" data-bs-toggle="tab" data-bs-target="#input" type="button" role="tab">
                    <i class="fa-solid fa-user-plus me-1"></i> 1. Input Data Siswa
                </button>
            </li>
            <li class="nav-item ms-1" role="presentation">
                <button class="nav-link fw-bold px-3 py-2 rounded-pill" id="penawaran-tab" data-bs-toggle="tab" data-bs-target="#penawaran" type="button" role="tab">
                    <i class="fa-solid fa-paper-plane me-1"></i> 2. Kirim Penawaran
                </button>
            </li>
            <li class="nav-item ms-1" role="presentation">
                <button class="nav-link fw-bold px-3 py-2 rounded-pill text-info" id="pengukuran-tab" data-bs-toggle="tab" data-bs-target="#pengukuran" type="button" role="tab">
                    <i class="fa-solid fa-calendar-check me-1"></i> 3. Undang Pengukuran
                </button>
            </li>
            <li class="nav-item ms-1" role="presentation">
                <button class="nav-link fw-bold px-3 py-2 rounded-pill text-warning" id="reminder-tab" data-bs-toggle="tab" data-bs-target="#reminder" type="button" role="tab">
                    <i class="fa-solid fa-bell me-1"></i> 4. Pengingat Tagihan
                </button>
            </li>
            <li class="nav-item ms-1" role="presentation">
                <button class="nav-link fw-bold px-3 py-2 rounded-pill text-success position-relative" id="konfirmasi-tab" data-bs-toggle="tab" data-bs-target="#konfirmasi" type="button" role="tab">
                    <i class="fa-solid fa-clipboard-check me-1"></i> 5. Konfirmasi Pesanan
                    @php $pendingCount = $pendingPayments->count(); @endphp
                    @if($pendingCount > 0)
                        <span class="badge bg-danger rounded-pill ms-1" style="font-size: 10px;">{{ $pendingCount }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item ms-1" role="presentation">
                <button class="nav-link fw-bold px-3 py-2 rounded-pill text-secondary" id="template-tab" data-bs-toggle="tab" data-bs-target="#template" type="button" role="tab">
                    <i class="fa-solid fa-gears me-1"></i> 6. Templat & Pengaturan WA
                </button>
            </li>
            <li class="nav-item ms-1" role="presentation">
                <button class="nav-link fw-bold px-3 py-2 rounded-pill text-danger position-relative" id="failed-logs-tab" data-bs-toggle="tab" data-bs-target="#failed-logs" type="button" role="tab">
                    <i class="fa-solid fa-circle-exclamation me-1"></i> 7. Log Gagal Kirim
                    @php $failedCount = $failedLogs->count(); @endphp
                    @if($failedCount > 0)
                        <span class="badge bg-danger rounded-pill ms-1" style="font-size: 10px;">{{ $failedCount }}</span>
                    @endif
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-0">
        {{-- Global Jalur & Limit Filter --}}
        <div class="bg-light border-bottom px-4 py-3 d-flex flex-wrap justify-content-end align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="small fw-bold text-secondary"><i class="fa-solid fa-list me-1"></i> Tampilkan:</span>
                <select class="form-select form-select-sm w-auto border border-secondary border-opacity-25 shadow-sm bg-white rounded-pill fw-bold text-dark px-3" onchange="const activeTab = document.querySelector('#waTabs button.active').id.replace('-tab', ''); window.location.href = '{{ route('seragam.wa.index', ['setting_id' => $selectedSettingId, 'search' => $search, 'jalur' => $jalur]) }}&per_page=' + this.value + '&tab=' + activeTab">
                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10 data</option>
                    <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20 data</option>
                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50 data</option>
                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100 data</option>
                </select>
            </div>
            
            <div class="d-flex align-items-center gap-2">
                <span class="small fw-bold text-secondary"><i class="fa-solid fa-filter me-1"></i> Filter Global Jalur:</span>
                <select class="form-select form-select-sm w-auto border border-secondary border-opacity-25 shadow-sm bg-white rounded-pill fw-bold text-dark px-3" onchange="const activeTab = document.querySelector('#waTabs button.active').id.replace('-tab', ''); window.location.href = '{{ route('seragam.wa.index', ['setting_id' => $selectedSettingId, 'search' => $search, 'per_page' => $perPage]) }}&jalur=' + this.value + '&tab=' + activeTab">
                    <option value="semua" {{ $jalur == 'semua' ? 'selected' : '' }}>Semua Jalur</option>
                    @foreach($listJalur as $jl)
                        <option value="{{ $jl }}" {{ $jalur == $jl ? 'selected' : '' }}>{{ $jl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="tab-content" id="waTabsContent">

            {{-- TAB 1: INPUT DATA SISWA --}}
            <div class="tab-pane fade show active p-4" id="input" role="tabpanel">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h5 class="fw-bold mb-1" style="color: var(--smancir-blue);"><i class="fa-solid fa-users me-2"></i>Target Data Prospek Siswa</h5>
                        <p class="text-muted mb-0" style="font-size: 12px;">Daftar siswa baru yang akan ditawarkan pemesanan seragam lewat WA</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" id="btnBulkDeleteSiswa" class="btn btn-danger btn-sm fw-bold shadow-sm d-none">
                            <i class="fa-solid fa-trash-can me-1"></i> Hapus Terpilih
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalImportSiswa">
                            <i class="fa-solid fa-file-excel me-1"></i> Import Excel
                        </button>
                        <button type="button" class="btn btn-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Siswa
                        </button>
                    </div>
                </div>

                {{-- Search & Pagination Header --}}
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <form action="{{ route('seragam.wa.index') }}" method="GET" class="d-flex align-items-center flex-grow-1 max-width-md" style="max-width: 320px;">
                        <input type="hidden" name="setting_id" value="{{ $selectedSettingId }}">
                        <input type="hidden" name="jalur" value="{{ $jalur }}">
                        <input type="hidden" name="per_page" value="{{ $perPage }}">
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control" placeholder="Cari nama atau jalur..." value="{{ $search }}">
                            @if($search)
                                <a href="{{ route('seragam.wa.index', ['setting_id' => $selectedSettingId, 'jalur' => $jalur, 'per_page' => $perPage]) }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-center" type="button">
                                    <i class="fa-solid fa-xmark"></i>
                                </a>
                            @endif
                            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </div>
                    </form>
                </div>

                <div class="table-responsive rounded shadow-sm border">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 12px;">
                                <th class="text-center" width="40">
                                    <input class="form-check-input" type="checkbox" id="selectAllSiswa">
                                </th>
                                <th class="text-center" width="50">NO</th>
                                <th>NAMA LENGKAP</th>
                                <th>JALUR PENDAFTARAN</th>
                                <th>NO WHATSAPP ANAK</th>
                                <th>NO WHATSAPP ORANG TUA</th>
                                <th class="text-center" width="120">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($siswas as $index => $siswa)
                            <tr style="font-size: 13px;">
                                <td class="text-center">
                                    <input class="form-check-input row-checkbox" type="checkbox" name="ids[]" value="{{ $siswa->id }}">
                                </td>
                                <td class="text-center">{{ $siswas->firstItem() + $index }}</td>
                                <td class="fw-bold text-primary">{{ $siswa->nama_lengkap }}</td>
                                <td><span class="badge bg-secondary">{{ $siswa->jalur_pendaftaran }}</span></td>
                                <td>
                                    @if($siswa->no_wa_anak)
                                        <a href="https://wa.me/{{ $siswa->no_wa_anak }}" target="_blank" class="text-success text-decoration-none fw-semibold">
                                            <i class="fa-brands fa-whatsapp text-success me-1"></i>+{{ $siswa->no_wa_anak }}
                                        </a>
                                    @else
                                        <span class="text-muted fst-italic">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($siswa->no_wa_ortu)
                                        <a href="https://wa.me/{{ $siswa->no_wa_ortu }}" target="_blank" class="text-success text-decoration-none fw-semibold">
                                            <i class="fa-brands fa-whatsapp text-success me-1"></i>+{{ $siswa->no_wa_ortu }}
                                        </a>
                                    @else
                                        <span class="text-muted fst-italic">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-warning py-1 px-2 me-1" onclick="openEditSiswa({{ json_encode($siswa) }})">
                                        <i class="fa-solid fa-edit"></i>
                                    </button>
                                    <form action="{{ route('seragam.wa.destroy', $siswa->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Hapus siswa ini dari target WA?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger py-1 px-2" type="submit">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-users" style="font-size: 40px; color: #cbd5e1; margin-bottom: 12px;"></i>
                                    <div class="fw-bold" style="font-size: 15px;">Belum Ada Target Siswa</div>
                                    <div style="font-size: 13px;">Silakan tambahkan secara manual atau import dari file Excel.</div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 px-3">
                    {{ $siswas->links('pagination::bootstrap-5') }}
                </div>
            </div>

            {{-- TAB 2: KIRIM PENAWARAN --}}
            <div class="tab-pane fade p-4" id="penawaran" role="tabpanel">
                <div class="alert alert-info border-0 shadow-sm py-3 mb-4 rounded-3 d-flex align-items-start gap-3">
                    <i class="fa-solid fa-circle-info text-info mt-1" style="font-size: 20px;"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Panduan Pengiriman Penawaran (Marketing WA)</h6>
                        <p class="mb-0" style="font-size: 12px;">
                            Pilih siswa di bawah, lalu tentukan kemana Anda ingin mengirim pesan penawaran (Anak, Orang Tua, atau Keduanya). Isi pesan penawaran otomatis mengambil dari templat yang dapat dikonfigurasi di **Tab 5**.
                        </p>
                    </div>
                </div>

                <form id="formKirimPenawaran" action="{{ route('seragam.wa.send_penawaran') }}" method="POST">
                    @csrf
                    <div class="row mb-3 g-3 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-secondary mb-1" style="font-size: 12px;">Tujuan Kirim WhatsApp</label>
                            <select name="recipient_type" class="form-select form-select-sm" required>
                                <option value="keduanya">Kirim ke Anak & Orang Tua (Keduanya)</option>
                                <option value="anak">Kirim ke Nomor Anak Saja</option>
                                <option value="ortu">Kirim ke Nomor Orang Tua Saja</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end pt-3">
                            <button type="submit" id="btnBulkPenawaran" class="btn btn-primary btn-sm fw-bold shadow-sm d-none">
                                <i class="fa-solid fa-paper-plane me-1"></i> Kirim Penawaran Bulk (<span id="bulkPenawaranCount">0</span>)
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive rounded shadow-sm border mb-4">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr style="font-size: 12px;">
                                    <th class="text-center" width="40">
                                        <input class="form-check-input" type="checkbox" id="selectAllPenawaran">
                                    </th>
                                    <th>NAMA LENGKAP</th>
                                    <th>JALUR</th>
                                    <th>WA ANAK</th>
                                    <th>WA ORANG TUA</th>
                                    <th class="text-center">STATUS WA</th>
                                    <th class="text-center" width="150">AKSI INSTAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($siswas as $siswa)
                                <tr style="font-size: 13px;">
                                    <td class="text-center">
                                        <input class="form-check-input penawaran-checkbox" type="checkbox" name="ids[]" value="{{ $siswa->id }}">
                                    </td>
                                    <td class="fw-bold">{{ $siswa->nama_lengkap }}</td>
                                    <td><span class="badge bg-secondary">{{ $siswa->jalur_pendaftaran }}</span></td>
                                    <td>
                                        @if($siswa->no_wa_anak)
                                            <span class="text-success"><i class="fa-brands fa-whatsapp me-1"></i>+{{ $siswa->no_wa_anak }}</span>
                                        @else
                                            <span class="text-muted fst-italic">Kosong</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($siswa->no_wa_ortu)
                                            <span class="text-success"><i class="fa-brands fa-whatsapp me-1"></i>+{{ $siswa->no_wa_ortu }}</span>
                                        @else
                                            <span class="text-muted fst-italic">Kosong</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($siswa->status_wa == 'terkirim')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" title="Terkirim pada: {{ $siswa->wa_sent_at }}">
                                                <i class="fa-solid fa-circle-check me-1"></i> Terkirim
                                            </span>
                                        @elseif($siswa->status_wa == 'gagal')
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" title="Error: {{ $siswa->wa_error }}">
                                                <i class="fa-solid fa-circle-xmark me-1"></i> Gagal
                                            </span>
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                                Belum Dikirim
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($siswa->status_wa == 'terkirim' || $siswa->status_wa == 'gagal')
                                            <button type="button" class="btn btn-outline-primary btn-sm fw-bold py-1" onclick="kirimPenawaranInstan({{ $siswa->id }})" title="Kirim Ulang">
                                                <i class="fa-solid fa-rotate-right me-1"></i> Kirim Ulang
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-success btn-sm fw-bold py-1" onclick="kirimPenawaranInstan({{ $siswa->id }})">
                                                <i class="fa-solid fa-paper-plane me-1"></i> Kirim WA
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">Belum ada target siswa prospek.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 px-3 mb-4">
                        {{ $siswas->links('pagination::bootstrap-5') }}
                    </div>
                </form>
            </div>

            {{-- TAB 3: UNDANG PENGUKURAN --}}
            <div class="tab-pane fade p-4" id="pengukuran" role="tabpanel">
                <div class="alert alert-info border-0 shadow-sm py-3 mb-4 rounded-3 d-flex align-items-start gap-3">
                    <i class="fa-solid fa-circle-info text-info mt-1" style="font-size: 20px;"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Panduan Pengiriman Undangan Pengukuran Seragam</h6>
                        <p class="mb-0" style="font-size: 12px;">
                            Pilih siswa di bawah, tentukan tanggal dan waktu pelaksanaan pengukuran seragam, lalu tentukan kemana Anda ingin mengirim pesan (Anak, Orang Tua, atau Keduanya). Isi pesan otomatis mengambil dari templat WABA yang dapat dikonfigurasi di **Tab 6**.
                        </p>
                    </div>
                </div>

                <form id="formKirimPengukuran" action="{{ route('seragam.wa.send_pengukuran') }}" method="POST">
                    @csrf
                    <div class="row mb-3 g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-secondary mb-1" style="font-size: 12px;">Tanggal Pengukuran</label>
                            <input type="text" name="tanggal_pengukuran" class="form-control form-control-sm" required placeholder="Contoh: Senin, 29 Juni 2026">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-secondary mb-1" style="font-size: 12px;">Waktu Pengukuran</label>
                            <input type="text" name="waktu_pengukuran" class="form-control form-control-sm" required placeholder="Contoh: 08:00 - 12:00 WIB">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-secondary mb-1" style="font-size: 12px;">Tujuan Kirim WhatsApp</label>
                            <select name="recipient_type" class="form-select form-select-sm" required>
                                <option value="keduanya">Kirim ke Anak & Orang Tua (Keduanya)</option>
                                <option value="anak">Kirim ke Nomor Anak Saja</option>
                                <option value="ortu">Kirim ke Nomor Orang Tua Saja</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="btnBulkPengukuran" class="btn btn-info text-white btn-sm fw-bold shadow-sm d-none w-100">
                                <i class="fa-solid fa-paper-plane me-1"></i> Kirim Undangan Bulk (<span id="bulkPengukuranCount">0</span>)
                            </button>
                        </div>
                    </div>

                    <div id="progressContainerPengukuran" class="mb-4 d-none">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-secondary" id="progressTextPengukuran">Mengirim pesan...</span>
                            <span class="fw-bold text-info" id="progressPercentagePengukuran">0%</span>
                        </div>
                        <div class="progress" style="height: 10px; border-radius: 10px;">
                            <div id="progressBarPengukuran" class="progress-bar bg-info progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;"></div>
                        </div>
                    </div>

                    <div class="table-responsive rounded shadow-sm border mb-4">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr style="font-size: 12px;">
                                    <th class="text-center" width="40">
                                        <input class="form-check-input" type="checkbox" id="selectAllPengukuran">
                                    </th>
                                    <th>NAMA LENGKAP</th>
                                    <th>JALUR</th>
                                    <th>WA ANAK</th>
                                    <th>WA ORANG TUA</th>
                                    <th class="text-center">STATUS WA</th>
                                    <th class="text-center" width="150">AKSI INSTAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($siswas as $siswa)
                                <tr style="font-size: 13px;">
                                    <td class="text-center">
                                        <input class="form-check-input pengukuran-checkbox" type="checkbox" name="ids[]" value="{{ $siswa->id }}">
                                    </td>
                                    <td class="fw-bold">{{ $siswa->nama_lengkap }}</td>
                                    <td><span class="badge bg-secondary">{{ $siswa->jalur_pendaftaran }}</span></td>
                                    <td>
                                        @if($siswa->no_wa_anak)
                                            <span class="text-success"><i class="fa-brands fa-whatsapp me-1"></i>+{{ $siswa->no_wa_anak }}</span>
                                        @else
                                            <span class="text-muted fst-italic">Kosong</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($siswa->no_wa_ortu)
                                            <span class="text-success"><i class="fa-brands fa-whatsapp me-1"></i>+{{ $siswa->no_wa_ortu }}</span>
                                        @else
                                            <span class="text-muted fst-italic">Kosong</span>
                                        @endif
                                    </td>
                                    <td class="text-center" id="status-col-seragam-{{ $siswa->id }}">
                                        @if($siswa->status_wa == 'pending')
                                            <span class="badge bg-warning text-dark border border-warning" title="Terkirim pada: {{ $siswa->wa_sent_at }}">
                                                <i class="fa-solid fa-clock me-1"></i> Pending
                                            </span>
                                        @elseif($siswa->status_wa == 'accepted')
                                            <span class="badge bg-secondary text-white border border-secondary" title="Terkirim pada: {{ $siswa->wa_sent_at }}">
                                                <i class="fa-solid fa-square-check me-1"></i> Diterima
                                            </span>
                                        @elseif($siswa->status_wa == 'sent')
                                            <span class="badge bg-info text-dark border border-info" title="Terkirim pada: {{ $siswa->wa_sent_at }}">
                                                <i class="fa-solid fa-check me-1"></i> Terkirim
                                            </span>
                                        @elseif($siswa->status_wa == 'delivered')
                                            <span class="badge bg-success text-white border border-success" title="Terkirim pada: {{ $siswa->wa_sent_at }}">
                                                <i class="fa-solid fa-check-double me-1"></i> Sampai
                                            </span>
                                        @elseif($siswa->status_wa == 'read')
                                            <span class="badge bg-primary text-white border border-primary" title="Terkirim pada: {{ $siswa->wa_sent_at }}">
                                                <i class="fa-solid fa-check-double me-1"></i> Dibaca
                                            </span>
                                        @elseif($siswa->status_wa == 'failed' || $siswa->status_wa == 'gagal')
                                            <span class="badge bg-danger text-white border border-danger" title="Error: {{ $siswa->wa_error }}">
                                                <i class="fa-solid fa-circle-xmark me-1"></i> Gagal
                                            </span>
                                            <a href="javascript:void(0)" class="btn-show-seragam-log small text-danger mt-1 d-block text-center" data-log="{{ $siswa->wa_error }}" style="font-size: 11px; text-decoration: underline; cursor: pointer;">Lihat Log</a>
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                                Belum Dikirim
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            @if($siswa->status_wa != 'belum_dikirim')
                                                <button type="button" class="btn btn-outline-primary btn-sm fw-bold py-1 px-2" onclick="kirimPengukuranInstan({{ $siswa->id }})" title="Kirim Ulang">
                                                    <i class="fa-solid fa-rotate-right me-1"></i> Kirim Ulang
                                                </button>
                                                @if(!empty($siswa->wa_message_id))
                                                    <button type="button" class="btn btn-outline-info btn-sm fw-bold py-1 px-2 btn-check-seragam-status" data-id="{{ $siswa->id }}" title="Cek Status Pengiriman (Meta)">
                                                        <i class="fa-solid fa-arrows-rotate"></i>
                                                    </button>
                                                @endif
                                            @else
                                                <button type="button" class="btn btn-success btn-sm fw-bold py-1 px-2" onclick="kirimPengukuranInstan({{ $siswa->id }})">
                                                    <i class="fa-solid fa-paper-plane me-1"></i> Kirim WA
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">Belum ada target siswa prospek.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 px-3 mb-4">
                        {{ $siswas->links('pagination::bootstrap-5') }}
                    </div>
                </form>
            </div>

            {{-- TAB 4: PENGINGAT TAGIHAN --}}
            <div class="tab-pane fade p-4" id="reminder" role="tabpanel">
                <div class="alert alert-warning border-0 shadow-sm py-3 mb-4 rounded-3 d-flex align-items-start gap-3 bg-warning bg-opacity-10">
                    <i class="fa-solid fa-triangle-exclamation text-warning mt-1" style="font-size: 20px;"></i>
                    <div>
                        <h6 class="fw-bold mb-1 text-warning-emphasis">Daftar Tagihan Pending Pemesanan Seragam</h6>
                        <p class="mb-0 text-dark-emphasis" style="font-size: 12px;">
                            Menampilkan siswa dari data penjualan tahun pelajaran <strong>{{ $activeYearSetting->tahun_pelajaran ?? '-' }}</strong> yang sudah memesan seragam tetapi statusnya <strong>belum lunas / belum transfer konfirmasi</strong>. Anda dapat mengirimkan pengingat instan sekali klik ke WA Siswa atau Orang Tua.
                        </p>
                    </div>
                </div>

                <form id="formKirimReminder" action="{{ route('seragam.wa.send_reminder') }}" method="POST">
                    @csrf
                    <div class="row mb-3 g-3 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-secondary mb-1" style="font-size: 12px;">Tujuan Kirim WhatsApp</label>
                            <select name="recipient_type" class="form-select form-select-sm" required>
                                <option value="keduanya">Kirim ke Anak & Orang Tua (Keduanya)</option>
                                <option value="anak">Kirim ke Nomor Anak Saja</option>
                                <option value="ortu">Kirim ke Nomor Orang Tua Saja</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end pt-3">
                            <button type="submit" id="btnBulkReminder" class="btn btn-warning text-white btn-sm fw-bold shadow-sm d-none">
                                <i class="fa-solid fa-bell me-1"></i> Kirim Pengingat Bulk (<span id="bulkReminderCount">0</span>)
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive rounded shadow-sm border mb-4">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr style="font-size: 12px;">
                                    <th class="text-center" width="40">
                                        <input class="form-check-input" type="checkbox" id="selectAllReminder">
                                    </th>
                                    <th>NAMA SISWA</th>
                                    <th class="text-center">NISN</th>
                                    <th class="text-end">HARGA PAKET / TARGET</th>
                                    <th class="text-end">TERBAYAR</th>
                                    <th class="text-end">SISA HUTANG</th>
                                    <th>NOMOR WA</th>
                                    <th class="text-center">STATUS REMINDER</th>
                                    <th class="text-center" width="150">AKSI INSTAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($belumBayarList as $p)
                                <tr style="font-size: 13px;">
                                    <td class="text-center">
                                        <input class="form-check-input reminder-checkbox" type="checkbox" name="ids[]" value="{{ $p->id }}">
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $p->nama_siswa }}</div>
                                        <div class="text-muted" style="font-size: 11px;">Jalur: {{ $p->jalur_masuk ?? '-' }}</div>
                                    </td>
                                    <td class="text-center">{{ $p->nisn }}</td>
                                    <td class="text-end">Rp {{ number_format($p->target_tagihan, 0, ',', '.') }}</td>
                                    <td class="text-end text-success">Rp {{ number_format($p->total_terbayar, 0, ',', '.') }}</td>
                                    <td class="text-end text-danger fw-bold">Rp {{ number_format($p->sisa_hutang, 0, ',', '.') }}</td>
                                    <td>
                                        @if($p->wa_anak || $p->wa_ortu)
                                            <small class="d-block text-success">
                                                @if($p->wa_anak) <div><i class="fa-brands fa-whatsapp"></i> Anak: +{{ $p->wa_anak }}</div> @endif
                                                @if($p->wa_ortu) <div><i class="fa-brands fa-whatsapp"></i> Ortu: +{{ $p->wa_ortu }}</div> @endif
                                            </small>
                                        @else
                                            <span class="badge bg-danger rounded-pill" style="font-size: 10px;">WA Belum Diinput</span>
                                            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" style="font-size: 11px;" onclick="quickMapSiswa('{{ $p->nama_siswa }}', '{{ $p->jalur_masuk }}')">
                                                Petakan WA
                                            </button>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($p->status_wa_reminder == 'terkirim')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" title="Terkirim pada: {{ $p->wa_reminder_sent_at }}">
                                                <i class="fa-solid fa-circle-check me-1"></i> Terkirim
                                            </span>
                                        @elseif($p->status_wa_reminder == 'gagal')
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" title="Error: {{ $p->wa_reminder_error }}">
                                                <i class="fa-solid fa-circle-xmark me-1"></i> Gagal
                                            </span>
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                                Belum Dikirim
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($p->wa_anak || $p->wa_ortu)
                                            @if($p->status_wa_reminder == 'terkirim' || $p->status_wa_reminder == 'gagal')
                                                <button type="button" class="btn btn-outline-warning btn-sm fw-bold py-1" onclick="kirimReminderInstan({{ $p->id }})" title="Kirim Ulang">
                                                    <i class="fa-solid fa-rotate-right me-1"></i> Kirim Ulang
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-warning text-white btn-sm fw-bold py-1" onclick="kirimReminderInstan({{ $p->id }})">
                                                    <i class="fa-solid fa-bell me-1"></i> Ingatkan
                                                </button>
                                            @endif
                                        @else
                                            <button type="button" class="btn btn-secondary btn-sm fw-bold py-1" disabled>
                                                <i class="fa-solid fa-bell me-1"></i> Ingatkan
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-circle-check" style="font-size: 40px; color: #cbd5e1; margin-bottom: 12px;"></i>
                                        <div class="fw-bold" style="font-size: 15px;">Semua Beres!</div>
                                        <div style="font-size: 13px;">Tidak ada tagihan tertunda di tahun pelajaran ini.</div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>

            {{-- TAB 4: KONFIRMASI PESANAN --}}
            <div class="tab-pane fade p-4" id="konfirmasi" role="tabpanel">
                <div class="mb-4">
                    <h5 class="fw-bold mb-1" style="color: var(--smancir-blue);"><i class="fa-solid fa-bell text-warning me-2"></i>1. Menunggu Verifikasi Pembayaran</h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Daftar pembayaran siswa via web seragam yang butuh validasi mutasi admin</p>
                </div>

                <div class="table-responsive rounded shadow-sm border mb-5">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 12px;">
                                <th class="text-center" width="50">NO</th>
                                <th>NAMA SISWA (NISN)</th>
                                <th>TAHUN PELAJARAN</th>
                                <th>TGL TRANSFER</th>
                                <th class="text-end">NOMINAL TRANSFER</th>
                                <th class="text-center">BUKTI</th>
                                <th class="text-center" width="220">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pendingPayments as $index => $payment)
                            <tr style="font-size: 13px;">
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-primary">{{ $payment->penjualan->nama_siswa ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 11px;">NISN: {{ $payment->penjualan->nisn ?? '-' }}</div>
                                </td>
                                <td>{{ $payment->penjualan->setting->tahun_pelajaran ?? '-' }}</td>
                                <td>{{ $payment->tanggal_bayar ? $payment->tanggal_bayar->format('d/m/Y') : '-' }}</td>
                                <td class="text-end fw-bold text-success">
                                    Rp {{ number_format($payment->nominal_transfer ?? $payment->jumlah_bayar, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @if($payment->bukti_transfer)
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="showBukti('{{ asset('storage/' . $payment->bukti_transfer) }}')">
                                            <i class="fa-solid fa-image me-1"></i> Lihat
                                        </button>
                                    @else
                                        <span class="text-muted fst-italic">Tidak ada</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-success fw-bold d-inline-block py-1" onclick="showVerifikasiModal({{ $payment->id }}, '{{ $payment->penjualan->nama_siswa ?? '-' }}')">
                                        <i class="fa-solid fa-check me-1"></i> Terima Pesanan
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger fw-bold py-1 ms-1" onclick="showTolakModal({{ $payment->id }}, '{{ $payment->penjualan->nama_siswa ?? '-' }}')">
                                        <i class="fa-solid fa-times me-1"></i> Tolak
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-check-double text-success mb-2" style="font-size: 32px;"></i>
                                    <div>Tidak ada konfirmasi pembayaran yang tertunda.</div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- VERIFIED ORDERS SECTION --}}
                <div class="mb-4 pt-3">
                    <h5 class="fw-bold mb-1 text-success"><i class="fa-solid fa-square-check me-2"></i>2. Pembayaran Terverifikasi & Kirim WA Konfirmasi</h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Pesan konfirmasi pesanan (Kwitansi / Pengukuran) dapat dikirimkan ke nomor WhatsApp siswa/ortu secara manual di sini</p>
                </div>

                <div class="table-responsive rounded shadow-sm border mb-4">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 12px;">
                                <th class="text-center" width="50">NO</th>
                                <th>NAMA SISWA</th>
                                <th class="text-center">TGL VERIFIKASI</th>
                                <th class="text-end">NOMINAL</th>
                                <th>JADWAL PENGUKURAN</th>
                                <th>WHATSAPP TERPASANG</th>
                                <th class="text-center">STATUS WA</th>
                                <th class="text-center" width="180">NOTIFIKASI WA</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($verifiedPayments as $index => $vp)
                            <tr style="font-size: 13px;">
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $vp->penjualan->nama_siswa ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 11px;">NISN: {{ $vp->penjualan->nisn ?? '-' }}</div>
                                </td>
                                <td class="text-center">{{ $vp->updated_at ? $vp->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                <td class="text-end fw-bold text-success">Rp {{ number_format($vp->jumlah_bayar, 0, ',', '.') }}</td>
                                <td class="text-secondary" style="font-size: 12px;">{{ $vp->penjualan->jadwal_pengukuran ?: 'Belum diisi' }}</td>
                                <td>
                                    @if($vp->wa_anak || $vp->wa_ortu)
                                        <small class="d-block text-success">
                                            @if($vp->wa_anak) <div><i class="fa-brands fa-whatsapp"></i> Anak: +{{ $vp->wa_anak }}</div> @endif
                                            @if($vp->wa_ortu) <div><i class="fa-brands fa-whatsapp"></i> Ortu: +{{ $vp->wa_ortu }}</div> @endif
                                        </small>
                                    @else
                                        <span class="text-danger fst-italic" style="font-size: 11px;">Belum dipetakan</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($vp->status_wa_konfirmasi == 'terkirim')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" title="Terkirim pada: {{ $vp->wa_konfirmasi_sent_at }}">
                                            <i class="fa-solid fa-circle-check me-1"></i> Terkirim
                                        </span>
                                    @elseif($vp->status_wa_konfirmasi == 'gagal')
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" title="Error: {{ $vp->wa_konfirmasi_error }}">
                                            <i class="fa-solid fa-circle-xmark me-1"></i> Gagal
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                            Belum Dikirim
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-column gap-1 align-items-center" style="max-width: 150px; margin: 0 auto;">
                                        @if($vp->wa_anak || $vp->wa_ortu)
                                            @if($vp->status_wa_konfirmasi == 'terkirim' || $vp->status_wa_konfirmasi == 'gagal')
                                                <button type="button" class="btn btn-outline-success btn-sm fw-bold w-100" onclick="kirimKonfirmasiInstan({{ $vp->id }})" title="Kirim Ulang">
                                                    <i class="fa-solid fa-rotate-right me-1"></i> Kirim Ulang WA
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-success btn-sm fw-bold w-100" onclick="kirimKonfirmasiInstan({{ $vp->id }})">
                                                    <i class="fa-solid fa-paper-plane me-1"></i> Kirim WA Terima
                                                </button>
                                            @endif
                                        @else
                                            <button type="button" class="btn btn-outline-secondary btn-sm fw-bold w-100" onclick="quickMapSiswa('{{ $vp->penjualan->nama_siswa ?? '' }}', '{{ $vp->penjualan->jalur_masuk ?? '' }}')">
                                                <i class="fa-solid fa-link me-1"></i> Petakan & Kirim
                                            </button>
                                        @endif
                                        
                                        <form action="{{ route('seragam.konfirmasi.batal_verifikasi', $vp->id) }}" method="POST" class="w-100" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan verifikasi pembayaran untuk {{ $vp->penjualan->nama_siswa ?? '' }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-danger btn-sm fw-bold w-100" style="font-size: 11px;">
                                                <i class="fa-solid fa-rotate-left me-1"></i> Batal Verifikasi
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">Belum ada pembayaran yang diverifikasi.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- SECTION 3: CONFIRMED ORDERS SECTION --}}
                <div class="mb-4 pt-3">
                    <h5 class="fw-bold mb-1 text-primary"><i class="fa-solid fa-check-double me-2"></i>3. Pembayaran Selesai & Terkonfirmasi WA</h5>
                    <p class="text-muted mb-0" style="font-size: 12px;">Daftar pembayaran yang sudah diverifikasi dan sukses dikirimi pesan konfirmasi WA</p>
                </div>

                <div class="table-responsive rounded shadow-sm border mb-4">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 12px;">
                                <th class="text-center" width="50">NO</th>
                                <th>NAMA SISWA</th>
                                <th class="text-center">TGL VERIFIKASI</th>
                                <th class="text-end">NOMINAL</th>
                                <th>JADWAL PENGUKURAN</th>
                                <th>WHATSAPP TERPASANG</th>
                                <th class="text-center">STATUS WA</th>
                                <th class="text-center" width="180">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($confirmedPayments as $index => $cp)
                            <tr style="font-size: 13px;">
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $cp->penjualan->nama_siswa ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 11px;">NISN: {{ $cp->penjualan->nisn ?? '-' }}</div>
                                </td>
                                <td class="text-center">{{ $cp->updated_at ? $cp->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                <td class="text-end fw-bold text-success">Rp {{ number_format($cp->jumlah_bayar, 0, ',', '.') }}</td>
                                <td class="text-secondary" style="font-size: 12px;">{{ $cp->penjualan->jadwal_pengukuran ?: 'Belum diisi' }}</td>
                                <td>
                                    @if($cp->wa_anak || $cp->wa_ortu)
                                        <small class="d-block text-success">
                                            @if($cp->wa_anak) <div><i class="fa-brands fa-whatsapp"></i> Anak: +{{ $cp->wa_anak }}</div> @endif
                                            @if($cp->wa_ortu) <div><i class="fa-brands fa-whatsapp"></i> Ortu: +{{ $cp->wa_ortu }}</div> @endif
                                        </small>
                                    @else
                                        <span class="text-danger fst-italic" style="font-size: 11px;">Belum dipetakan</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" title="Terkirim pada: {{ $cp->wa_konfirmasi_sent_at }}">
                                        <i class="fa-solid fa-circle-check me-1"></i> Terkirim
                                    </span>
                                </td>
                                <td class="text-center">
                                    <form action="{{ route('seragam.konfirmasi.batal_verifikasi', $cp->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan verifikasi pembayaran untuk {{ $cp->penjualan->nama_siswa ?? '' }}? Status akan kembali menjadi Menunggu Verifikasi.')">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger btn-sm fw-bold">
                                            <i class="fa-solid fa-rotate-left me-1"></i> Batal Verifikasi
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">Belum ada pembayaran terkonfirmasi WA.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 5: PENGATURAN TEMPLAT --}}
            <div class="tab-pane fade p-4" id="template" role="tabpanel">
                <div class="d-flex align-items-center mb-4">
                    <h5 class="fw-bold mb-0 text-secondary"><i class="fa-solid fa-envelope-open-text me-2"></i>Pengaturan Templat Pesan WhatsApp</h5>
                </div>

                <form action="{{ route('seragam.wa.settings.save') }}" method="POST">
                    @csrf
                    <div class="row g-4">
                        <div class="col-md-12">
                            <div class="card bg-light border-0 py-2 px-3 rounded">
                                <h6 class="fw-bold text-secondary mb-2" style="font-size: 13px;">Variabel / Tag Dinamis yang Tersedia:</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-white text-dark border">{nama} <small class="text-muted">(Nama Lengkap Siswa)</small></span>
                                    <span class="badge bg-white text-dark border">{jalur} <small class="text-muted">(Jalur Pendaftaran)</small></span>
                                    <span class="badge bg-white text-dark border">{nominal} <small class="text-muted">(Nominal sisa hutang / transfer)</small></span>
                                    <span class="badge bg-white text-dark border">{tagihan} <small class="text-muted">(Total target tagihan)</small></span>
                                    <span class="badge bg-white text-dark border">{jadwal_pengukuran} <small class="text-muted">(Jadwal pengukuran baju)</small></span>
                                    <span class="badge bg-white text-dark border">{link} <small class="text-muted">(Link portal pemesanan online)</small></span>
                                    <span class="badge bg-white text-dark border">{alasan} <small class="text-muted">(Alasan penolakan pembayaran)</small></span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold"><i class="fa-solid fa-shirt text-primary me-1"></i>1. Templat Pesan Penawaran (Menu 2)</label>
                            <div class="mb-2">
                                <label class="form-label text-secondary small mb-1">ID Template WABA (Kirimin.id)</label>
                                <input type="text" name="template_penawaran_id" class="form-control" value="{{ $settings->template_penawaran_id }}" required placeholder="Contoh: seragam_penawaran">
                            </div>
                            <textarea class="form-control" name="template_penawaran" rows="5" style="font-family: monospace; font-size: 13px;">{{ $settings->template_penawaran }}</textarea>
                            <div class="form-text" style="font-size: 11px;">Dikirimkan untuk menawarkan pemesanan seragam ke siswa target.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold"><i class="fa-solid fa-calendar-check text-info me-1"></i>2. Templat Pesan Undangan Pengukuran (Menu 3)</label>
                            <div class="mb-2">
                                <label class="form-label text-secondary small mb-1">ID Template WABA (Kirimin.id)</label>
                                <input type="text" name="template_pengukuran_id" class="form-control" value="{{ $settings->template_pengukuran_id }}" required placeholder="Contoh: seragam_pengukuran">
                            </div>
                            <textarea class="form-control" name="template_pengukuran" rows="5" style="font-family: monospace; font-size: 13px;">{{ $settings->template_pengukuran }}</textarea>
                            <div class="form-text" style="font-size: 11px;">Dikirimkan untuk mengundang siswa agar melakukan proses pengukuran seragam.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold"><i class="fa-solid fa-circle-exclamation text-warning me-1"></i>3. Templat Pesan Pengingat Tagihan (Menu 4)</label>
                            <div class="mb-2">
                                <label class="form-label text-secondary small mb-1">ID Template WABA (Kirimin.id)</label>
                                <input type="text" name="template_reminder_id" class="form-control" value="{{ $settings->template_reminder_id }}" required placeholder="Contoh: seragam_reminder">
                            </div>
                            <textarea class="form-control" name="template_reminder" rows="5" style="font-family: monospace; font-size: 13px;">{{ $settings->template_reminder }}</textarea>
                            <div class="form-text" style="font-size: 11px;">Dikirimkan sebagai reminder kepada siswa yang belum melunasi pembayarannya.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold"><i class="fa-solid fa-check-double text-success me-1"></i>4. Templat Penerimaan / Konfirmasi Pesanan (Menu 5)</label>
                            <div class="mb-2">
                                <label class="form-label text-secondary small mb-1">ID Template WABA (Kirimin.id)</label>
                                <input type="text" name="template_konfirmasi_id" class="form-control" value="{{ $settings->template_konfirmasi_id }}" required placeholder="Contoh: seragam_konfirmasi">
                            </div>
                            <textarea class="form-control" name="template_konfirmasi" rows="5" style="font-family: monospace; font-size: 13px;">{{ $settings->template_konfirmasi }}</textarea>
                            <div class="form-text" style="font-size: 11px;">Dikirimkan secara instan jika admin memverifikasi pembayaran bukti transfer seragam.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold"><i class="fa-solid fa-circle-xmark text-danger me-1"></i>5. Templat Pesan Penolakan Pembayaran (Menu 5 - Tolak)</label>
                            <div class="mb-2">
                                <label class="form-label text-secondary small mb-1">ID Template WABA (Kirimin.id)</label>
                                <input type="text" name="template_penolakan_id" class="form-control" value="{{ $settings->template_penolakan_id }}" required placeholder="Contoh: seragam_penolakan">
                            </div>
                            <textarea class="form-control" name="template_penolakan" rows="5" style="font-family: monospace; font-size: 13px;">{{ $settings->template_penolakan }}</textarea>
                            <div class="form-text" style="font-size: 11px;">Dikirimkan secara instan jika admin menolak konfirmasi pembayaran seragam dan mencentang kirim WA.</div>
                        </div>

                        <div class="col-md-12 text-end pt-3">
                            <button type="submit" class="btn btn-primary px-4 fw-bold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Templat
                            </button>
                        </div>
                    </div>
                </form>

                <hr class="my-5">

                <div class="d-flex align-items-center mb-4">
                    <h5 class="fw-bold mb-0 text-secondary"><i class="fa-solid fa-sliders me-2"></i>Pengaturan Pilihan Jalur Pendaftaran (WA)</h5>
                </div>

                <div class="row g-4">
                    <div class="col-md-5">
                        <div class="card border border-light shadow-sm p-4 h-100" style="border-radius: 12px; background-color: #fff;">
                            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-plus-circle text-primary me-2"></i>Tambah Jalur Pendaftaran Baru</h6>
                            <form action="{{ route('seragam.wa.jalur.update') }}" method="POST">
                                @csrf
                                <input type="hidden" name="action" value="add">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-secondary">Nama Jalur Pendaftaran</label>
                                    <input type="text" name="jalur" class="form-control" placeholder="Contoh: Jalur Khusus Prestasi SMANCIR" required style="border-radius: 8px;">
                                </div>
                                <button type="submit" class="btn btn-primary w-100 fw-bold" style="border-radius: 8px;">
                                    <i class="fa-solid fa-plus me-1"></i> Tambah Jalur
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <div class="card border border-light shadow-sm p-4 h-100" style="border-radius: 12px; background-color: #fff;">
                            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-list text-primary me-2"></i>Daftar Pilihan Jalur Pendaftaran WA</h6>
                            <div class="table-responsive rounded border" style="max-height: 250px; overflow-y: auto;">
                                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Nama Jalur</th>
                                            <th class="text-center" width="100">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($listJalur as $jl)
                                            <tr>
                                                <td class="fw-semibold text-dark">{{ $jl }}</td>
                                                <td class="text-center">
                                                    <form action="{{ route('seragam.wa.jalur.update') }}" method="POST" onsubmit="return confirm('Hapus jalur pendaftaran ini?')" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="jalur" value="{{ $jl }}">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger border-0" style="padding: 2px 6px;">
                                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="2" class="text-center text-muted py-3">Belum ada jalur pendaftaran yang dikonfigurasi.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 7: LOG GAGAL KIRIM --}}
            <div class="tab-pane fade p-4" id="failed-logs" role="tabpanel">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h5 class="fw-bold mb-1 text-danger"><i class="fa-solid fa-circle-exclamation me-2"></i>Log Pesan WhatsApp Gagal Kirim</h5>
                        <p class="text-muted mb-0" style="font-size: 12px;">Daftar pengiriman pesan WhatsApp ke siswa/orang tua yang gagal dalam lingkup pengelolaan seragam</p>
                    </div>
                </div>

                <div class="table-responsive rounded shadow-sm border">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 12px;">
                                <th class="text-center" width="50">NO</th>
                                <th>PENERIMA</th>
                                <th>TIPE PESAN</th>
                                <th>NO WHATSAPP ANAK</th>
                                <th>NO WHATSAPP ORANG TUA</th>
                                <th>LOG ERROR</th>
                                <th>WAKTU GAGAL</th>
                                <th class="text-center" width="220">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($failedLogs as $index => $log)
                            <tr style="font-size: 13px;">
                                <td class="text-center fw-bold text-secondary">{{ $index + 1 }}</td>
                                <td class="fw-bold text-dark">{{ $log->nama_penerima }}</td>
                                <td>
                                    @if($log->type == 'prospek')
                                        <span class="badge bg-primary text-white rounded-pill" style="font-size: 11px;">Penawaran / Undangan</span>
                                    @elseif($log->type == 'reminder')
                                        <span class="badge bg-warning text-dark rounded-pill" style="font-size: 11px;">Pengingat Tagihan</span>
                                    @elseif($log->type == 'konfirmasi')
                                        <span class="badge bg-success text-white rounded-pill" style="font-size: 11px;">Konfirmasi Pesanan</span>
                                    @endif
                                </td>
                                <td>
                                    @if($log->no_wa_anak)
                                        <a href="https://wa.me/{{ $log->no_wa_anak }}" target="_blank" class="text-decoration-none text-success fw-bold">
                                            <i class="fa-brands fa-whatsapp me-1"></i>+{{ $log->no_wa_anak }}
                                        </a>
                                    @else
                                        <span class="text-muted italic" style="font-style: italic;">Kosong</span>
                                    @endif
                                </td>
                                <td>
                                    @if($log->no_wa_ortu)
                                        <a href="https://wa.me/{{ $log->no_wa_ortu }}" target="_blank" class="text-decoration-none text-success fw-bold">
                                            <i class="fa-brands fa-whatsapp me-1"></i>+{{ $log->no_wa_ortu }}
                                        </a>
                                    @else
                                        <span class="text-muted italic" style="font-style: italic;">Kosong</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-danger" style="font-size: 12px; max-width: 300px; max-height: 80px; overflow-y: auto; white-space: pre-wrap;" title="{{ $log->error_msg }}">{{ $log->error_msg ?? 'Unknown error' }}</div>
                                </td>
                                <td>
                                    <span class="text-secondary" style="font-size: 12px;">{{ $log->waktu_gagal ? $log->waktu_gagal->format('d/m/Y H:i') : '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-wrap justify-content-center gap-1">
                                        @if($log->type == 'prospek')
                                            <button type="button" class="btn btn-outline-primary btn-sm fw-bold py-1 px-2" onclick="kirimPenawaranInstan({{ $log->id }})" title="Kirim Penawaran Ulang">
                                                <i class="fa-solid fa-rotate-right me-1"></i> Penawaran
                                            </button>
                                            <button type="button" class="btn btn-outline-info btn-sm fw-bold py-1 px-2" onclick="kirimPengukuranInstanLog({{ $log->id }})" title="Kirim Undangan Ulang">
                                                <i class="fa-solid fa-rotate-right me-1"></i> Undangan
                                            </button>
                                        @elseif($log->type == 'reminder')
                                            <button type="button" class="btn btn-outline-warning btn-sm fw-bold py-1 px-2" onclick="kirimReminderInstanLog({{ $log->id }})" title="Kirim Pengingat Ulang">
                                                <i class="fa-solid fa-rotate-right me-1"></i> Pengingat
                                            </button>
                                        @elseif($log->type == 'konfirmasi')
                                            <button type="button" class="btn btn-outline-success btn-sm fw-bold py-1 px-2" onclick="kirimKonfirmasiInstan({{ $log->id }})" title="Kirim Konfirmasi Ulang">
                                                <i class="fa-solid fa-rotate-right me-1"></i> Konfirmasi
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-secondary">
                                    <i class="fa-regular fa-face-smile fs-2 mb-2 text-success"></i>
                                    <p class="mb-0 fw-bold">Luar biasa! Tidak ada pengiriman WA yang gagal.</p>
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

{{-- MODALS SECTION --}}

{{-- Modal Tambah Tahun Pelajaran Baru --}}
<div class="modal fade" id="modalTambahTahunPelajaran" tabindex="-1" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
    <div class="modal-dialog">
        <form action="{{ route('seragam.wa.tahun_pelajaran.store') }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-calendar-plus me-2"></i>Tambah Tahun Pelajaran Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tahun Pelajaran</label>
                        <input type="text" class="form-control" name="tahun_pelajaran" required placeholder="Contoh: 2026/2027">
                        <div class="form-text" style="font-size: 11px;">Gunakan format tahun pelajaran standar (misal: 2026/2027).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Harga Paket Seragam (Rp)</label>
                        <input type="number" class="form-control" name="harga_paket" required min="0" placeholder="Masukkan harga paket, contoh: 1200000" value="0">
                        <div class="form-text" style="font-size: 11px;">Ini adalah harga default untuk tagihan paket seragam di tahun pelajaran tersebut.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan & Aktifkan</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Siswa (Tab 1) --}}
<div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
    <div class="modal-dialog">
        <form action="{{ route('seragam.wa.store') }}" method="POST">
            @csrf
            <input type="hidden" name="setting_id" value="{{ $selectedSettingId }}">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Tambah Target Siswa</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" required placeholder="Masukkan nama lengkap siswa...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jalur Pendaftaran</label>
                        <select name="jalur_pendaftaran" class="form-select" required>
                            @foreach($listJalur as $jl)
                                <option value="{{ $jl }}">{{ $jl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nomor WhatsApp Siswa (Anak)</label>
                        <input type="text" class="form-control" name="no_wa_anak" placeholder="Contoh: 081234567890">
                        <div class="form-text" style="font-size: 11px;">Format angka bebas, sistem akan memformat otomatis ke format internasional (62).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nomor WhatsApp Orang Tua</label>
                        <input type="text" class="form-control" name="no_wa_ortu" placeholder="Contoh: 089876543210">
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Target</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Siswa (Tab 1) --}}
<div class="modal fade" id="modalEditSiswa" tabindex="-1" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
    <div class="modal-dialog">
        <form id="formEditSiswa" method="POST">
            @csrf @method('PUT')
            <input type="hidden" name="setting_id" value="{{ $selectedSettingId }}">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-pen me-2"></i>Edit Data Target Siswa</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" id="editNama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jalur Pendaftaran</label>
                        <select name="jalur_pendaftaran" id="editJalur" class="form-select" required>
                            @foreach($listJalur as $jl)
                                <option value="{{ $jl }}">{{ $jl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nomor WhatsApp Siswa (Anak)</label>
                        <input type="text" class="form-control" name="no_wa_anak" id="editWaAnak">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nomor WhatsApp Orang Tua</label>
                        <input type="text" class="form-control" name="no_wa_ortu" id="editWaOrtu">
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-white fw-bold">Perbarui</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Import Excel Siswa Target (Tab 1) --}}
<div class="modal fade" id="modalImportSiswa" tabindex="-1" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
    <div class="modal-dialog">
        <form action="{{ route('seragam.wa.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="setting_id" value="{{ $selectedSettingId }}">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-file-excel me-2"></i>Import Target Siswa WA</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        Silakan unggah file Excel/CSV. Kolom header baris pertama harus berisi:
                        <strong>nama_lengkap</strong>, <strong>jalur_pendaftaran</strong>, <strong>no_whatsapp_anak</strong>, dan <strong>no_whatsapp_orang_tua</strong>.
                        <div class="mt-2 text-end">
                            <a href="{{ route('seragam.wa.template') }}" class="btn btn-sm btn-outline-primary fw-bold" style="font-size: 11px; background: white;">
                                <i class="fa-solid fa-download me-1"></i> Download Template CSV
                            </a>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Pilih File Excel/CSV</label>
                        <input type="file" name="file" class="form-control" required accept=".xlsx,.xls,.csv">
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Upload</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Verifikasi Pembayaran (Tab 4) --}}
<div class="modal fade" id="modalVerifikasi" tabindex="-1" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
    <div class="modal-dialog">
        <form id="formVerifikasi" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-clipboard-check me-2"></i>Terima & Verifikasi Pesanan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <p class="mb-1" style="font-size:13px;">Anda akan menerima pesanan & memverifikasi bukti transfer untuk <strong id="verifikasiNamaSiswa" class="text-primary"></strong>.</p>
                        <p class="text-muted" style="font-size:12px;">Pastikan dana sudah benar-benar masuk di mutasi rekening koperasi Anda.</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jadwal Pengukuran Seragam (Opsional)</label>
                        <input type="text" class="form-control" name="jadwal_pengukuran" placeholder="Contoh: Senin, 10 Juni 2026 Jam 09.00 di Koperasi">
                        <div class="form-text" style="font-size: 11px;">Jadwal pengukuran ini akan disematkan di dalam pesan WA konfirmasi.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold"><i class="fa-solid fa-check me-1"></i> Verifikasi Pembayaran</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tolak Pembayaran (Tab 4) --}}
<div class="modal fade" id="modalTolak" tabindex="-1" aria-hidden="true" style="font-family: 'Nunito', sans-serif;">
    <div class="modal-dialog">
        <form id="formTolak" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-circle-xmark me-2"></i>Tolak Pembayaran Seragam</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <p class="mb-1" style="font-size:13px;">Anda akan menolak pembayaran bukti transfer untuk <strong id="tolakNamaSiswa" class="text-danger"></strong>.</p>
                        <p class="text-muted" style="font-size:12px;">Siswa akan dapat melihat alasan penolakan ini saat mengecek status di portal pemesanan online.</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Alasan Penolakan (Wajib)</label>
                        <textarea class="form-control" name="alasan" required rows="3" placeholder="Contoh: Bukti transfer tidak jelas / nominal transfer tidak sesuai"></textarea>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="kirim_wa" id="tolakKirimWa" value="1" checked>
                        <label class="form-check-input-label fw-bold" for="tolakKirimWa">
                            <i class="fa-brands fa-whatsapp text-success me-1"></i> Kirim Notifikasi WhatsApp Penolakan ke Siswa
                        </label>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-bold"><i class="fa-solid fa-times me-1"></i> Tolak Pembayaran</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Lihat Bukti Transfer --}}
<div class="modal fade" id="modalBukti" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Bukti Transfer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <img id="imgBukti" src="" class="img-fluid rounded shadow-sm" style="max-height: 70vh;" alt="Bukti Transfer">
            </div>
        </div>
    </div>
</div>

{{-- Modal Detail Log WhatsApp Seragam --}}
<div class="modal fade" id="modalSeragamLogDetail" tabindex="-1" aria-labelledby="modalSeragamLogDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="modalSeragamLogDetailLabel"><i class="fa-solid fa-bug text-danger me-2"></i> Log Error WhatsApp Seragam</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-0 rounded-3 mb-3" style="font-size: 13px;">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Pesan gagal dikirim karena kesalahan berikut.
                </div>
                <pre class="p-3 bg-light rounded-3 text-secondary mb-0" style="font-family: monospace; font-size: 12px; max-height: 250px; overflow-y: auto; white-space: pre-wrap;" id="seragamLogContent"></pre>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-secondary rounded-pill fw-bold" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Kirim Konfirmasi WA Instan (Tab 4) --}}
<form id="formKirimKonfirmasi" action="{{ route('seragam.wa.send_konfirmasi') }}" method="POST" style="display:none;">
    @csrf
    <input type="hidden" name="pembayaran_id" id="konfirmasiPembayaranId">
    <input type="hidden" name="recipient_type" id="konfirmasiRecipientType" value="keduanya">
</form>

{{-- JS SCRIPT CODE --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ----------------------------------------
    // Tab Persistence Utility
    // ----------------------------------------
    const hash = window.location.hash || getQueryParam('tab');
    if (hash) {
        const cleanedHash = hash.replace('#', '');
        const tabEl = document.querySelector(`#${cleanedHash}-tab`);
        if (tabEl) {
            bootstrap.Tab.getInstance(tabEl)?.show() || new bootstrap.Tab(tabEl).show();
        }
    }

    function getQueryParam(name) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(name);
    }

    // ----------------------------------------
    // Checkbox Management: Tab 1 (Target Siswa)
    // ----------------------------------------
    const selectAllSiswa = document.getElementById('selectAllSiswa');
    const checkboxesSiswa = document.querySelectorAll('.row-checkbox');
    const btnBulkDeleteSiswa = document.getElementById('btnBulkDeleteSiswa');

    if (selectAllSiswa) {
        selectAllSiswa.addEventListener('change', function() {
            checkboxesSiswa.forEach(cb => cb.checked = selectAllSiswa.checked);
            toggleSiswaBulkDeleteButton();
        });

        checkboxesSiswa.forEach(cb => {
            cb.addEventListener('change', function() {
                selectAllSiswa.checked = (document.querySelectorAll('.row-checkbox:checked').length === checkboxesSiswa.length);
                toggleSiswaBulkDeleteButton();
            });
        });

        function toggleSiswaBulkDeleteButton() {
            const checkedCount = document.querySelectorAll('.row-checkbox:checked').length;
            if (checkedCount > 0) {
                btnBulkDeleteSiswa.classList.remove('d-none');
            } else {
                btnBulkDeleteSiswa.classList.add('d-none');
            }
        }

        btnBulkDeleteSiswa.addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin menghapus data target siswa yang terpilih?')) {
                const checked = document.querySelectorAll('.row-checkbox:checked');
                const form = document.createElement('form');
                form.action = "{{ route('seragam.wa.bulk_delete') }}";
                form.method = 'POST';
                
                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = "{{ csrf_token() }}";
                form.appendChild(csrf);

                checked.forEach(cb => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = cb.value;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // ----------------------------------------
    // Checkbox Management: Tab 2 (Penawaran)
    // ----------------------------------------
    const selectAllPenawaran = document.getElementById('selectAllPenawaran');
    const checkboxesPenawaran = document.querySelectorAll('.penawaran-checkbox');
    const btnBulkPenawaran = document.getElementById('btnBulkPenawaran');
    const bulkPenawaranCount = document.getElementById('bulkPenawaranCount');

    if (selectAllPenawaran) {
        selectAllPenawaran.addEventListener('change', function() {
            checkboxesPenawaran.forEach(cb => cb.checked = selectAllPenawaran.checked);
            updatePenawaranBulkUI();
        });

        checkboxesPenawaran.forEach(cb => {
            cb.addEventListener('change', function() {
                selectAllPenawaran.checked = (document.querySelectorAll('.penawaran-checkbox:checked').length === checkboxesPenawaran.length);
                updatePenawaranBulkUI();
            });
        });

        function updatePenawaranBulkUI() {
            const checkedCount = document.querySelectorAll('.penawaran-checkbox:checked').length;
            if (checkedCount > 0) {
                btnBulkPenawaran.classList.remove('d-none');
                bulkPenawaranCount.textContent = checkedCount;
            } else {
                btnBulkPenawaran.classList.add('d-none');
            }
        }
    }

    // ----------------------------------------
    // Checkbox Management: Tab 3 (Pengukuran)
    // ----------------------------------------
    const selectAllPengukuran = document.getElementById('selectAllPengukuran');
    const checkboxesPengukuran = document.querySelectorAll('.pengukuran-checkbox');
    const btnBulkPengukuran = document.getElementById('btnBulkPengukuran');
    const bulkPengukuranCount = document.getElementById('bulkPengukuranCount');

    if (selectAllPengukuran) {
        selectAllPengukuran.addEventListener('change', function() {
            checkboxesPengukuran.forEach(cb => cb.checked = selectAllPengukuran.checked);
            updatePengukuranBulkUI();
        });

        checkboxesPengukuran.forEach(cb => {
            cb.addEventListener('change', function() {
                selectAllPengukuran.checked = (document.querySelectorAll('.pengukuran-checkbox:checked').length === checkboxesPengukuran.length);
                updatePengukuranBulkUI();
            });
        });

        function updatePengukuranBulkUI() {
            const checkedCount = document.querySelectorAll('.pengukuran-checkbox:checked').length;
            if (checkedCount > 0) {
                btnBulkPengukuran.classList.remove('d-none');
                bulkPengukuranCount.textContent = checkedCount;
            } else {
                btnBulkPengukuran.classList.add('d-none');
            }
        }

        if (btnBulkPengukuran) {
            btnBulkPengukuran.addEventListener('click', function(e) {
                e.preventDefault();

                const tanggal = document.querySelector('#pengukuran input[name="tanggal_pengukuran"]').value;
                const waktu = document.querySelector('#pengukuran input[name="waktu_pengukuran"]').value;
                const recipientType = document.querySelector('#pengukuran select[name="recipient_type"]').value;

                if (!tanggal || !waktu) {
                    alert("Silakan isi Tanggal dan Waktu pengukuran terlebih dahulu!");
                    return;
                }

                const checkedCbs = document.querySelectorAll('.pengukuran-checkbox:checked');
                const ids = Array.from(checkedCbs).map(cb => cb.value);

                if (ids.length === 0) {
                    alert("Silakan pilih minimal satu siswa!");
                    return;
                }

                if (!confirm(`Kirim undangan pengukuran ke ${ids.length} siswa dengan jeda 10 detik antar pesan untuk menghindari dianggap spam oleh Meta? Jendela ini jangan ditutup selama proses berlangsung.`)) {
                    return;
                }

                // Hide button during process
                btnBulkPengukuran.classList.add('d-none');
                
                const progressContainer = document.getElementById('progressContainerPengukuran');
                const progressBar = document.getElementById('progressBarPengukuran');
                const progressText = document.getElementById('progressTextPengukuran');
                const progressPercentage = document.getElementById('progressPercentagePengukuran');

                progressContainer.classList.remove('d-none');

                let currentIndex = 0;
                let successCount = 0;
                let failCount = 0;

                function processNextSeragam() {
                    if (currentIndex >= ids.length) {
                        // Done
                        progressText.innerHTML = `Selesai! ${successCount} Berhasil, ${failCount} Gagal.`;
                        progressPercentage.innerHTML = '100%';
                        progressBar.style.width = '100%';
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                        return;
                    }

                    const id = ids[currentIndex];
                    const pct = Math.round((currentIndex / ids.length) * 100);

                    progressBar.style.width = pct + '%';
                    progressPercentage.innerHTML = pct + '%';
                    progressText.innerHTML = `Mengirim pesan ${currentIndex + 1} dari ${ids.length}...`;

                    // Highlight row
                    const checkbox = document.querySelector(`.pengukuran-checkbox[value="${id}"]`);
                    const row = checkbox ? checkbox.closest('tr') : null;
                    if (row) {
                        row.style.backgroundColor = '#f8f9fa';
                    }

                    fetch("{{ route('seragam.wa.send_pengukuran') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': "{{ csrf_token() }}",
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            ids: [id],
                            tanggal_pengukuran: tanggal,
                            waktu_pengukuran: waktu,
                            recipient_type: recipientType
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (row) row.style.backgroundColor = '';
                        if (data.success) {
                            successCount++;
                            updateSeragamStatusBadge(id, data.status);
                        } else {
                            failCount++;
                            updateSeragamStatusBadge(id, 'failed', data.log || data.message);
                        }
                    })
                    .catch(err => {
                        if (row) row.style.backgroundColor = '';
                        failCount++;
                        updateSeragamStatusBadge(id, 'failed', 'Terjadi kesalahan koneksi.');
                    })
                    .finally(() => {
                        currentIndex++;
                        // 10 seconds delay as requested!
                        setTimeout(processNextSeragam, 10000);
                    });
                }

                processNextSeragam();
            });
        }
    }

    // ----------------------------------------
    // Checkbox Management: Tab 4 (Reminder Tagihan)
    // ----------------------------------------
    const selectAllReminder = document.getElementById('selectAllReminder');
    const checkboxesReminder = document.querySelectorAll('.reminder-checkbox');
    const btnBulkReminder = document.getElementById('btnBulkReminder');
    const bulkReminderCount = document.getElementById('bulkReminderCount');

    if (selectAllReminder) {
        selectAllReminder.addEventListener('change', function() {
            checkboxesReminder.forEach(cb => cb.checked = selectAllReminder.checked);
            updateReminderBulkUI();
        });

        checkboxesReminder.forEach(cb => {
            cb.addEventListener('change', function() {
                selectAllReminder.checked = (document.querySelectorAll('.reminder-checkbox:checked').length === checkboxesReminder.length);
                updateReminderBulkUI();
            });
        });

        function updateReminderBulkUI() {
            const checkedCount = document.querySelectorAll('.reminder-checkbox:checked').length;
            if (checkedCount > 0) {
                btnBulkReminder.classList.remove('d-none');
                bulkReminderCount.textContent = checkedCount;
            } else {
                btnBulkReminder.classList.add('d-none');
            }
        }
    }
});

// ----------------------------------------
// Quick Helpers & Instants Modals
// ----------------------------------------
function openEditSiswa(siswa) {
    document.getElementById('formEditSiswa').action = '/seragam-wa/siswa/' + siswa.id;
    document.getElementById('editNama').value = siswa.nama_lengkap;
    document.getElementById('editJalur').value = siswa.jalur_pendaftaran;
    document.getElementById('editWaAnak').value = siswa.no_wa_anak || '';
    document.getElementById('editWaOrtu').value = siswa.no_wa_ortu || '';

    new bootstrap.Modal(document.getElementById('modalEditSiswa')).show();
}

function quickMapSiswa(nama, jalur) {
    document.getElementById('modalTambahSiswa').querySelector('[name="nama_lengkap"]').value = nama;
    document.getElementById('modalTambahSiswa').querySelector('[name="jalur_pendaftaran"]').value = jalur || 'Zonasi';
    
    // Switch to Tab 1 first
    const tabEl = document.querySelector('#input-tab');
    bootstrap.Tab.getInstance(tabEl)?.show() || new bootstrap.Tab(tabEl).show();

    new bootstrap.Modal(document.getElementById('modalTambahSiswa')).show();
}

function kirimPenawaranInstan(id) {
    const form = document.createElement('form');
    form.action = "{{ route('seragam.wa.send_penawaran') }}";
    form.method = 'POST';

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = "{{ csrf_token() }}";
    form.appendChild(csrf);

    const inputId = document.createElement('input');
    inputId.type = 'hidden';
    inputId.name = 'ids[]';
    inputId.value = id;
    form.appendChild(inputId);

    const inputRec = document.createElement('input');
    inputRec.type = 'hidden';
    inputRec.name = 'recipient_type';
    inputRec.value = document.querySelector('#penawaran select[name="recipient_type"]').value;
    form.appendChild(inputRec);

    document.body.appendChild(form);
    form.submit();
}

function kirimPengukuranInstan(id) {
    const tanggal = document.querySelector('#pengukuran input[name="tanggal_pengukuran"]').value;
    const waktu = document.querySelector('#pengukuran input[name="waktu_pengukuran"]').value;

    if (!tanggal || !waktu) {
        alert("Silakan isi Tanggal dan Waktu pengukuran terlebih dahulu di bagian atas tab!");
        return;
    }

    const form = document.createElement('form');
    form.action = "{{ route('seragam.wa.send_pengukuran') }}";
    form.method = 'POST';

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = "{{ csrf_token() }}";
    form.appendChild(csrf);

    const inputId = document.createElement('input');
    inputId.type = 'hidden';
    inputId.name = 'ids[]';
    inputId.value = id;
    form.appendChild(inputId);

    const inputTanggal = document.createElement('input');
    inputTanggal.type = 'hidden';
    inputTanggal.name = 'tanggal_pengukuran';
    inputTanggal.value = tanggal;
    form.appendChild(inputTanggal);

    const inputWaktu = document.createElement('input');
    inputWaktu.type = 'hidden';
    inputWaktu.name = 'waktu_pengukuran';
    inputWaktu.value = waktu;
    form.appendChild(inputWaktu);

    const inputRec = document.createElement('input');
    inputRec.type = 'hidden';
    inputRec.name = 'recipient_type';
    inputRec.value = document.querySelector('#pengukuran select[name="recipient_type"]').value;
    form.appendChild(inputRec);

    document.body.appendChild(form);
    form.submit();
}

function kirimReminderInstan(id) {
    const form = document.createElement('form');
    form.action = "{{ route('seragam.wa.send_reminder') }}";
    form.method = 'POST';

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = "{{ csrf_token() }}";
    form.appendChild(csrf);

    const inputId = document.createElement('input');
    inputId.type = 'hidden';
    inputId.name = 'ids[]';
    inputId.value = id;
    form.appendChild(inputId);

    const inputRec = document.createElement('input');
    inputRec.type = 'hidden';
    inputRec.name = 'recipient_type';
    inputRec.value = document.querySelector('#reminder select[name="recipient_type"]').value;
    form.appendChild(inputRec);

    document.body.appendChild(form);
    form.submit();
}

function kirimPengukuranInstanLog(id) {
    const tanggalInput = document.querySelector('#pengukuran input[name="tanggal_pengukuran"]');
    const waktuInput = document.querySelector('#pengukuran input[name="waktu_pengukuran"]');
    const tanggal = tanggalInput ? tanggalInput.value : '';
    const waktu = waktuInput ? waktuInput.value : '';

    if (!tanggal || !waktu) {
        alert("Silakan isi Tanggal dan Waktu pengukuran terlebih dahulu di tab '3. Undang Pengukuran'!");
        return;
    }
    
    const form = document.createElement('form');
    form.action = "{{ route('seragam.wa.send_pengukuran') }}";
    form.method = 'POST';

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = "{{ csrf_token() }}";
    form.appendChild(csrf);

    const inputId = document.createElement('input');
    inputId.type = 'hidden';
    inputId.name = 'ids[]';
    inputId.value = id;
    form.appendChild(inputId);

    const inputTanggal = document.createElement('input');
    inputTanggal.type = 'hidden';
    inputTanggal.name = 'tanggal_pengukuran';
    inputTanggal.value = tanggal;
    form.appendChild(inputTanggal);

    const inputWaktu = document.createElement('input');
    inputWaktu.type = 'hidden';
    inputWaktu.name = 'waktu_pengukuran';
    inputWaktu.value = waktu;
    form.appendChild(inputWaktu);

    const inputRec = document.createElement('input');
    inputRec.type = 'hidden';
    inputRec.name = 'recipient_type';
    const recSelect = document.querySelector('#pengukuran select[name="recipient_type"]');
    inputRec.value = recSelect ? recSelect.value : 'keduanya';
    form.appendChild(inputRec);

    document.body.appendChild(form);
    form.submit();
}

function kirimReminderInstanLog(id) {
    const form = document.createElement('form');
    form.action = "{{ route('seragam.wa.send_reminder') }}";
    form.method = 'POST';

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = "{{ csrf_token() }}";
    form.appendChild(csrf);

    const inputId = document.createElement('input');
    inputId.type = 'hidden';
    inputId.name = 'ids[]';
    inputId.value = id;
    form.appendChild(inputId);

    const inputRec = document.createElement('input');
    inputRec.type = 'hidden';
    inputRec.name = 'recipient_type';
    const recSelect = document.querySelector('#reminder select[name="recipient_type"]');
    inputRec.value = recSelect ? recSelect.value : 'keduanya';
    form.appendChild(inputRec);

    document.body.appendChild(form);
    form.submit();
}

function showBukti(url) {
    document.getElementById('imgBukti').src = url;
    new bootstrap.Modal(document.getElementById('modalBukti')).show();
}

function showVerifikasiModal(id, nama) {
    document.getElementById('verifikasiNamaSiswa').textContent = nama;
    document.getElementById('formVerifikasi').action = '/seragam-wa/konfirmasi/' + id + '/verifikasi';
    new bootstrap.Modal(document.getElementById('modalVerifikasi')).show();
}

function showTolakModal(id, nama) {
    document.getElementById('tolakNamaSiswa').textContent = nama;
    document.getElementById('formTolak').action = '/seragam-wa/konfirmasi/' + id + '/tolak';
    new bootstrap.Modal(document.getElementById('modalTolak')).show();
}

function kirimKonfirmasiInstan(pembayaranId) {
    const selection = confirm("Kirim notifikasi WA Penerimaan Pesanan ke siswa & orang tua?");
    if (selection) {
        document.getElementById('konfirmasiPembayaranId').value = pembayaranId;
        document.getElementById('formKirimKonfirmasi').submit();
    }
}

function escapeHtml(text) {
    if (!text) return '';
    return text
        .toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Check status for Seragam Measurement
document.querySelectorAll('.btn-check-seragam-status').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        checkSeragamWaStatus(id, this);
    });
});

function checkSeragamWaStatus(id, btnElement) {
    btnElement.disabled = true;
    const originalHtml = btnElement.innerHTML;
    btnElement.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    
    fetch(`/admin/seragam-wa/check-status/${id}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': "{{ csrf_token() }}"
        }
    })
    .then(res => res.json())
    .then(data => {
        btnElement.disabled = false;
        btnElement.innerHTML = originalHtml;
        if(data.success) {
            updateSeragamStatusBadge(id, data.status, data.log || '');
        } else {
            alert('Gagal mengecek status: ' + data.message);
        }
    })
    .catch(err => {
        btnElement.disabled = false;
        btnElement.innerHTML = originalHtml;
        alert('Terjadi kesalahan koneksi.');
    });
}

function updateSeragamStatusBadge(id, status, logContent = '') {
    const col = document.getElementById('status-col-seragam-' + id);
    if(col) {
        let badgeHtml = '';
        if(status === 'pending') {
            badgeHtml = '<span class="badge bg-warning text-dark border border-warning"><i class="fa-solid fa-clock me-1"></i> Pending</span>';
        } else if(status === 'accepted') {
            badgeHtml = '<span class="badge bg-secondary text-white border border-secondary"><i class="fa-solid fa-square-check me-1"></i> Diterima</span>';
        } else if(status === 'sent') {
            badgeHtml = '<span class="badge bg-info text-dark border border-info"><i class="fa-solid fa-check me-1"></i> Terkirim</span>';
        } else if(status === 'delivered') {
            badgeHtml = '<span class="badge bg-success text-white border border-success"><i class="fa-solid fa-check-double me-1"></i> Sampai</span>';
        } else if(status === 'read') {
            badgeHtml = '<span class="badge bg-primary text-white border border-primary"><i class="fa-solid fa-check-double me-1"></i> Dibaca</span>';
        } else if(status === 'failed' || status === 'gagal') {
            badgeHtml = '<span class="badge bg-danger text-white border border-danger"><i class="fa-solid fa-circle-xmark me-1"></i> Gagal</span>';
            if (logContent) {
                badgeHtml += `<a href="javascript:void(0)" class="btn-show-seragam-log small text-danger mt-1 d-block text-center" data-log="${escapeHtml(logContent)}" style="font-size: 11px; text-decoration: underline; cursor: pointer;">Lihat Log</a>`;
            }
        } else {
            badgeHtml = `<span class="badge bg-dark text-white border border-dark">${status.charAt(0).toUpperCase() + status.slice(1)}</span>`;
        }
        col.innerHTML = badgeHtml;
    }
}

// Show Seragam Log Detail Modal (using event delegation)
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-show-seragam-log');
    if (btn) {
        e.preventDefault();
        const log = btn.getAttribute('data-log');
        let formattedLog = log;
        try {
            const parsed = JSON.parse(log);
            formattedLog = JSON.stringify(parsed, null, 4);
        } catch(err) {}
        
        document.getElementById('seragamLogContent').textContent = formattedLog || 'Tidak ada log respons.';
        const modalEl = document.getElementById('modalSeragamLogDetail');
        let modal = bootstrap.Modal.getInstance(modalEl);
        if (!modal) {
            modal = new bootstrap.Modal(modalEl);
        }
        modal.show();
    }
});
</script>

@endsection
