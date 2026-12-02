@extends('layouts.app')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-6">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Periode & Tutup Buku</h4>
        <p class="text-muted mb-0" style="font-size: 14px;">Kelola periode akuntansi dan lakukan finalisasi laporan keuangan.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Pratinjau Jurnal Penutup (langkah 2 Tutup Buku Tahunan) --}}
@if($preview)
<div class="card shadow-sm border-0 rounded-3 mb-4 border-start border-4 border-danger">
    <div class="card-header bg-white fw-bold border-bottom-0 pt-3 d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-eye me-1"></i> Pratinjau Jurnal Penutup Tahun {{ $preview['year'] }}</span>
        <a href="{{ route('accounting.closing') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
    </div>
    <div class="card-body">
        @if($preview['already_closed'])
            <div class="alert alert-warning mb-3">Tahun {{ $preview['year'] }} sudah ditutup. Buka kembali periodenya di tabel histori bila ingin mengulang.</div>
        @endif
        <div class="row g-3 mb-3 text-center">
            <div class="col-md-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Total Pendapatan</small><b>Rp {{ number_format($preview['totalPendapatan'], 0, ',', '.') }}</b></div></div>
            <div class="col-md-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Total Beban</small><b>Rp {{ number_format($preview['totalBeban'], 0, ',', '.') }}</b></div></div>
            <div class="col-md-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">{{ $preview['shu'] < 0 ? 'Defisit' : 'SHU' }} dipindahkan ke {{ $preview['equity']?->code }}</small><b class="{{ $preview['shu'] < 0 ? 'text-danger' : 'text-success' }}">Rp {{ $preview['shu'] < 0 ? '−' : '' }}{{ number_format(abs($preview['shu']), 0, ',', '.') }}</b></div></div>
        </div>
        @if(empty($preview['lines']))
            <p class="text-muted mb-0">Tidak ada saldo Pendapatan/Beban pada tahun {{ $preview['year'] }}. Tutup Buku hanya akan mengunci periode tanpa jurnal penutup.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light"><tr><th>Kode</th><th>Akun</th><th class="text-end">Debit</th><th class="text-end">Kredit</th></tr></thead>
                    <tbody>
                        @foreach($preview['lines'] as $line)
                            <tr class="{{ $line['account']->type === 'Ekuitas' ? 'fw-bold table-warning' : '' }}">
                                <td>{{ $line['account']->code }}</td>
                                <td>{{ $line['account']->name }}</td>
                                <td class="text-end">{{ $line['debit'] ? number_format($line['debit'], 0, ',', '.') : '' }}</td>
                                <td class="text-end">{{ $line['credit'] ? number_format($line['credit'], 0, ',', '.') : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold"><tr><td colspan="2" class="text-end">Total</td><td class="text-end">{{ number_format($preview['totalDebit'], 0, ',', '.') }}</td><td class="text-end">{{ number_format($preview['totalCredit'], 0, ',', '.') }}</td></tr></tfoot>
                </table>
            </div>
        @endif
        @if(! $preview['already_closed'])
            <form action="{{ route('accounting.closing.store') }}" method="POST" onsubmit="return confirm('Proses TUTUP BUKU TAHUN {{ $preview['year'] }} dengan jurnal penutup di atas? Transaksi tahun {{ $preview['year'] }} akan dikunci.')">
                @csrf
                <input type="hidden" name="month" value="0">
                <input type="hidden" name="year" value="{{ $preview['year'] }}">
                <button type="submit" class="btn btn-danger fw-bold" {{ round($preview['totalDebit'], 2) != round($preview['totalCredit'], 2) ? 'disabled' : '' }}>
                    <i class="fa-solid fa-lock me-1"></i> Proses Tutup Buku Tahun {{ $preview['year'] }}
                </button>
                <span class="text-muted small ms-2">Bisa dibatalkan lewat "Buka Kembali" di tabel histori (jurnal penutup ikut dihapus).</span>
            </form>
        @endif
    </div>
</div>
@endif

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white fw-bold border-bottom-0 pt-3">
                <i class="fa-solid fa-calendar-check me-1"></i> Tutup Buku Tahunan
            </div>
            <div class="card-body">
                <p class="text-muted" style="font-size: 13px;">Proses ini menghasilkan Jurnal Penutup untuk merenolkan akun Pendapatan & Beban, lalu memindahkan SHU/defisit ke <b>3.1.6 SHU Tahun Lalu (Belum Dibagi)</b>. Anda akan melihat pratinjau jurnalnya lebih dulu.</p>

                <form action="{{ route('accounting.closing') }}" method="GET">
                    <div class="mb-3">
                        <label class="form-label" style="font-size: 13px; font-weight: 600;">Pilih Tahun Anggaran</label>
                        <select name="preview_year" class="form-select" required>
                            @for($y = date('Y'); $y >= 2024; $y--)
                                <option value="{{ $y }}" {{ ($preview['year'] ?? null) == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <button type="submit" class="btn btn-danger w-100 fw-bold">
                        <i class="fa-solid fa-eye me-1"></i> Pratinjau Jurnal Penutup
                    </button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white fw-bold border-bottom-0 pt-3">
                <i class="fa-solid fa-clock me-1"></i> Tutup Buku Bulanan
            </div>
            <div class="card-body">
                <p class="text-muted" style="font-size: 13px;">Hanya mengunci transaksi pada bulan tertentu agar tidak bisa diubah lagi.</p>
                
                <form action="{{ route('accounting.closing.store') }}" method="POST">
                    @csrf
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <select name="month" class="form-select" required>
                                @foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $idx => $m)
                                    <option value="{{ $idx + 1 }}" {{ (date('m')-1 == $idx) ? 'selected' : '' }}>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <select name="year" class="form-select" required>
                                @for($y = date('Y'); $y >= 2024; $y--)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="fa-solid fa-file-signature me-1"></i> Tutup Buku Bulanan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white fw-bold border-bottom-0 pt-3">
                <i class="fa-solid fa-list-check me-1"></i> Histori Periode Tertutup
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Periode</th>
                                <th>Tipe</th>
                                <th>Status</th>
                                <th>Waktu Penutupan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($periods as $p)
                            <tr>
                                <td class="fw-bold">
                                    @if($p->month == 0)
                                        Tahun {{ $p->year }}
                                    @else
                                        {{ ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$p->month] }} {{ $p->year }}
                                    @endif
                                </td>
                                <td>
                                    @if($p->month == 0)
                                        <span class="badge bg-danger">TAHUNAN</span>
                                    @else
                                        <span class="badge bg-info">BULANAN</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-success"><i class="fa fa-check-circle me-1"></i> CLOSED</span>
                                </td>
                                <td class="text-muted" style="font-size: 12px;">
                                    {{ date('d/m/Y H:i', strtotime($p->closed_at)) }}
                                </td>
                                <td>
                                    <form action="{{ route('accounting.closing.reopen', $p->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin MEMBUKA KEMBALI periode ini? {{ $p->month == 0 ? 'Ini juga akan menghapus Jurnal Penutup yang sudah dibuat.' : '' }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-warning btn-sm fw-bold">
                                            <i class="fa-solid fa-lock-open me-1"></i> Buka Kembali
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Belum ada periode yang ditutup.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
