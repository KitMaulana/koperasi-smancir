@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <h4 class="mb-0" style="color: var(--smancir-blue, #0d6efd); font-weight: 700;">Cetak Kartu Login Siswa</h4>
        <p class="text-muted mb-0 mt-1">Cetak kartu login akun Koperasi untuk Siswa. Format cetak: Kertas F4.</p>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4" style="font-family: 'Nunito', sans-serif; font-size: 14px;">
    <div class="card-header text-white d-flex justify-content-between align-items-center py-3" style="background: linear-gradient(135deg, #198754 0%, #0e6a3e 100%);">
        <h5 class="mb-0 fw-bold" style="font-size: 16px;"><i class="fa-solid fa-id-card me-2"></i>Kartu Login Siswa</h5>
        <div class="d-flex align-items-center gap-2">
            <form action="{{ route('kartu-login.siswa') }}" method="GET" class="d-flex align-items-center">
                <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit();" style="width: auto;">
                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10 Baris</option>
                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100 Baris</option>
                    <option value="1000" {{ $perPage == 1000 ? 'selected' : '' }}>1000 Baris</option>
                </select>
                @if($kelas)<input type="hidden" name="kelas" value="{{ $kelas }}">@endif
                @if($search)<input type="hidden" name="search" value="{{ $search }}">@endif
            </form>
            <button type="button" id="btnPrintSelected" class="btn btn-warning btn-sm fw-bold shadow-sm d-none">
                <i class="fa-solid fa-print me-1"></i> Cetak Terpilih
            </button>
            @if($kelas)
                <a href="{{ route('kartu-login.print-all', ['jenis' => 'siswa', 'kelas' => $kelas]) }}" class="btn btn-light btn-sm fw-bold shadow-sm" target="_blank" style="color: #198754;">
                    <i class="fa-solid fa-print me-1"></i> Cetak Kelas {{ $kelas }}
                </a>
            @endif
            <a href="{{ route('kartu-login.print-all', ['jenis' => 'siswa']) }}" class="btn btn-light btn-sm fw-bold shadow-sm" target="_blank" style="color: #198754;">
                <i class="fa-solid fa-print me-1"></i> Cetak Semua
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        @if (session('success'))
            <div class="alert alert-success m-3 border-0 shadow-sm">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger m-3 border-0 shadow-sm">{{ session('error') }}</div>
        @endif

        <div class="px-3 pt-3 pb-2 d-flex gap-2 flex-wrap">
            <form action="{{ route('kartu-login.siswa') }}" method="GET" class="d-flex gap-2">
                <select name="kelas" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit();">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k }}" {{ $kelas == $k ? 'selected' : '' }}>{{ $k }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama siswa..." value="{{ $search }}" style="max-width: 250px;">
                <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-search"></i></button>
                @if($search || $kelas)
                    <a href="{{ route('kartu-login.siswa') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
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
                        <th>Kelas</th>
                        <th>Email Login</th>
                        <th class="text-center">Preview</th>
                        <th class="text-center pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($anggotas as $index => $anggota)
                    <tr>
                        <td class="ps-4">
                            <div class="form-check">
                                <input class="form-check-input row-checkbox" type="checkbox" value="{{ $anggota->id }}">
                            </div>
                        </td>
                        <td>{{ $anggotas->firstItem() + $index }}</td>
                        <td class="fw-semibold">{{ $anggota->kode_anggota }}</td>
                        <td>{{ $anggota->nama_anggota }}</td>
                        <td><span class="badge bg-secondary">{{ $anggota->kelas ?? '-' }}</span></td>
                        <td>
                            @if($anggota->user)
                                <code class="bg-light px-2 py-1 rounded">{{ $anggota->user->email }}</code>
                            @else
                                <span class="text-muted fst-italic">Belum ada akun</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-inline-block border rounded-2 shadow-sm" style="width: 160px; height: 100px; background: linear-gradient(135deg, #198754 0%, #0e6a3e 100%); overflow: hidden; font-size: 7px; color: white; padding: 6px; position: relative;">
                                <div style="font-weight: 800; font-size: 8px; letter-spacing: 0.5px;">KOPERASI BUDI UTAMA</div>
                                <div style="font-size: 5px; opacity: 0.7; margin-bottom: 4px;">Kartu Login Anggota</div>
                                <hr style="border-color: rgba(255,255,255,0.3); margin: 2px 0;">
                                <div style="font-weight: 700; font-size: 7px; margin-top: 3px;">{{ Str::limit($anggota->nama_anggota, 20) }}</div>
                                <div style="font-size: 5.5px; opacity: 0.8;">{{ $anggota->kode_anggota }}</div>
                                <div style="position: absolute; bottom: 4px; right: 6px; font-size: 5px; opacity: 0.6;">SISWA</div>
                            </div>
                        </td>
                        <td class="text-center pe-4">
                            <a href="{{ route('kartu-login.print-single', $anggota->id) }}" class="btn btn-sm btn-outline-success" target="_blank" title="Cetak Kartu">
                                <i class="fa-solid fa-print"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="fa-solid fa-id-card fa-2x text-secondary mb-2 d-block"></i>
                            Belum ada data siswa.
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

<form id="bulkPrintForm" action="{{ route('kartu-login.print-bulk') }}" method="POST" target="_blank" style="display:none;">
    @csrf
    <input type="hidden" name="jenis" value="siswa">
    <div id="bulkPrintInputs"></div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.row-checkbox');
    const btnPrintSelected = document.getElementById('btnPrintSelected');
    const bulkPrintForm = document.getElementById('bulkPrintForm');
    const bulkPrintInputs = document.getElementById('bulkPrintInputs');

    function toggleBtn() {
        const count = document.querySelectorAll('.row-checkbox:checked').length;
        btnPrintSelected.classList.toggle('d-none', count === 0);
        btnPrintSelected.innerHTML = '<i class="fa-solid fa-print me-1"></i> Cetak ' + count + ' Kartu';
    }

    selectAll.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = selectAll.checked);
        toggleBtn();
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            selectAll.checked = document.querySelectorAll('.row-checkbox:checked').length === checkboxes.length;
            toggleBtn();
        });
    });

    btnPrintSelected.addEventListener('click', function() {
        bulkPrintInputs.innerHTML = '';
        document.querySelectorAll('.row-checkbox:checked').forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            bulkPrintInputs.appendChild(input);
        });
        bulkPrintForm.submit();
    });
});
</script>
@endsection
