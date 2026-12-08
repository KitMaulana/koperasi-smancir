@extends('layouts.app')

@section('content')
@php
    $fmtRp = fn ($v) => ($v < 0 ? '-Rp ' : 'Rp ') . number_format(abs($v), 0, ',', '.');
    $fmtTgl = fn ($d) => \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('j F Y');
@endphp

<div class="row mb-3 align-items-center">
    <div class="col-md-8">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);"><i class="fa-solid fa-money-bill-wave me-2"></i>Kas Opname</h4>
        <div class="text-muted" style="font-size: 12px;">Hitung uang fisik kas, bandingkan dengan saldo Buku Kas pada tanggal yang sama, dan simpan sebagai berita acara.</div>
    </div>
    <div class="col-md-4 mt-2 mt-md-0 text-md-end">
        <a href="{{ route('dana-transit.index') }}" class="btn btn-outline-secondary fw-bold px-3" style="border-radius: 8px; font-size: 13px;">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Buku Kas
        </a>
    </div>
</div>

@foreach(['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $cls)
    @if(session($key))
        <div class="alert alert-{{ $cls }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3">
    {{-- Form hitung fisik --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-3">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-calculator me-1 text-primary"></i>Hitung Uang Fisik</h6>
                <form action="{{ route('kas-opname.store') }}" method="POST" id="formOpname">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1" style="font-size: 12px;">Tanggal Opname</label>
                        <input type="date" name="tanggal" id="opnameTanggal" class="form-control form-control-sm"
                               value="{{ old('tanggal', $today->toDateString()) }}" max="{{ $today->toDateString() }}" required>
                    </div>

                    <div class="fw-bold text-secondary mb-1" style="font-size: 11px;">UANG TUNAI (JUMLAH LEMBAR / KEPING)</div>
                    <table class="table table-sm align-middle mb-2" style="font-size: 12.5px;">
                        <tbody>
                            @foreach($pecahan as $nominal)
                                <tr>
                                    <td class="text-nowrap">Rp {{ number_format($nominal, 0, ',', '.') }}</td>
                                    <td style="width: 110px;">
                                        <input type="number" min="0" step="1" name="pecahan[{{ $nominal }}]" data-nominal="{{ $nominal }}"
                                               class="form-control form-control-sm text-end opname-lembar" value="{{ old('pecahan.' . $nominal) }}" placeholder="0">
                                    </td>
                                    <td class="text-end text-nowrap text-muted opname-subtotal" data-nominal="{{ $nominal }}">0</td>
                                </tr>
                            @endforeach
                            <tr class="table-light fw-bold">
                                <td colspan="2">Total Tunai</td>
                                <td class="text-end text-nowrap" id="opnameTotalTunai">Rp 0</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold mb-1" style="font-size: 12px;">Saldo Rekening Bank (Rp)</label>
                            <input type="number" min="0" step="1" name="saldo_bank" class="form-control form-control-sm text-end opname-uang" value="{{ old('saldo_bank') }}" placeholder="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold mb-1" style="font-size: 12px;">Lain-lain (Rp)</label>
                            <input type="number" min="0" step="1" name="lain_lain" class="form-control form-control-sm text-end opname-uang" value="{{ old('lain_lain') }}" placeholder="0">
                        </div>
                        <div class="col-12">
                            <input type="text" name="keterangan_lain" class="form-control form-control-sm" maxlength="255"
                                   value="{{ old('keterangan_lain') }}" placeholder="Keterangan lain-lain (mis. kas kecil di bendahara)">
                        </div>
                    </div>

                    <div class="border rounded-3 p-2 mb-3" style="background: #f8fafc; font-size: 13px;">
                        <div class="d-flex justify-content-between"><span>Total uang fisik</span><span class="fw-bold" id="opnameFisik">Rp 0</span></div>
                        <div class="d-flex justify-content-between"><span>Saldo Buku Kas <span class="text-muted" id="opnameBukuTgl">({{ $fmtTgl($today) }})</span></span><span class="fw-bold" id="opnameBuku" data-value="{{ round($saldoHariIni['saldo'], 2) }}">{{ $fmtRp($saldoHariIni['saldo']) }}</span></div>
                        <hr class="my-1">
                        <div class="d-flex justify-content-between"><span class="fw-bold">Selisih (fisik − buku)</span><span class="fw-bold" id="opnameSelisih">-</span></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1" style="font-size: 12px;">Catatan / Penjelasan Selisih</label>
                        <textarea name="catatan" class="form-control form-control-sm" rows="2" maxlength="2000" placeholder="Contoh: dihitung bersama Ketua dan Pengawas">{{ old('catatan') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary fw-bold w-100"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Berita Acara</button>
                    <div class="text-muted mt-2" style="font-size: 11px;">
                        Kas opname hanya mencatat hasil hitung, tidak membuat jurnal. Jika ada selisih, telusuri transaksinya lebih dulu, lalu koreksi lewat transaksi Buku Kas bila memang perlu.
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Riwayat --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-3">
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left me-1 text-primary"></i>Riwayat Kas Opname</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12.5px;">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th class="text-end">Fisik</th>
                                <th class="text-end">Buku Kas</th>
                                <th class="text-end">Selisih</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($opnames as $op)
                                <tr>
                                    <td class="text-nowrap">
                                        {{ $fmtTgl($op->tanggal) }}
                                        <div class="text-muted" style="font-size: 10.5px;">{{ $op->user?->name ?? '-' }}</div>
                                    </td>
                                    <td class="text-end text-nowrap">{{ $fmtRp($op->saldo_fisik) }}</td>
                                    <td class="text-end text-nowrap">{{ $fmtRp($op->saldo_buku) }}</td>
                                    <td class="text-end text-nowrap fw-bold {{ $op->status === 'cocok' ? 'text-success' : 'text-danger' }}">{{ $fmtRp($op->selisih) }}</td>
                                    <td>
                                        @if($op->status === 'cocok')
                                            <span class="badge bg-success">Cocok</span>
                                        @elseif($op->status === 'lebih')
                                            <span class="badge bg-warning text-dark">Fisik Lebih</span>
                                        @else
                                            <span class="badge bg-danger">Fisik Kurang</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('kas-opname.print', $op) }}" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2" title="Cetak Berita Acara"><i class="fa-solid fa-print"></i></a>
                                        @if($isSuperAdmin)
                                            <form action="{{ route('kas-opname.destroy', $op) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus berita acara kas opname ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @if($op->catatan)
                                    <tr><td colspan="6" class="text-muted border-top-0 pt-0" style="font-size: 11px;"><i class="fa-regular fa-note-sticky me-1"></i>{{ $op->catatan }}</td></tr>
                                @endif
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kas opname.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-2">{{ $opnames->links('pagination::bootstrap-5') }}</div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var fmt = function (v) { return (v < 0 ? '-Rp ' : 'Rp ') + Math.abs(Math.round(v)).toLocaleString('id-ID'); };
    var bukuEl = document.getElementById('opnameBuku');
    var tglEl = document.getElementById('opnameTanggal');

    function recalc() {
        var tunai = 0;
        document.querySelectorAll('.opname-lembar').forEach(function (i) {
            var sub = (parseInt(i.value, 10) || 0) * parseInt(i.dataset.nominal, 10);
            tunai += sub;
            document.querySelector('.opname-subtotal[data-nominal="' + i.dataset.nominal + '"]').textContent = sub.toLocaleString('id-ID');
        });
        var lain = 0;
        document.querySelectorAll('.opname-uang').forEach(function (i) { lain += parseFloat(i.value) || 0; });
        var fisik = tunai + lain;
        var buku = parseFloat(bukuEl.dataset.value) || 0;
        var selisih = fisik - buku;
        document.getElementById('opnameTotalTunai').textContent = fmt(tunai);
        document.getElementById('opnameFisik').textContent = fmt(fisik);
        var selEl = document.getElementById('opnameSelisih');
        selEl.textContent = fisik > 0 ? fmt(selisih) + (Math.abs(selisih) < 1 ? ' (Cocok)' : (selisih > 0 ? ' (Lebih)' : ' (Kurang)')) : '-';
        selEl.className = 'fw-bold ' + (fisik > 0 ? (Math.abs(selisih) < 1 ? 'text-success' : 'text-danger') : '');
    }

    tglEl.addEventListener('change', function () {
        if (!tglEl.value) return;
        fetch('{{ route('kas-opname.saldo') }}?tanggal=' + encodeURIComponent(tglEl.value), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                bukuEl.dataset.value = d.saldo_buku;
                bukuEl.textContent = fmt(d.saldo_buku);
                document.getElementById('opnameBukuTgl').textContent = '(' + new Date(d.tanggal + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) + ')';
                recalc();
            });
    });
    document.querySelectorAll('.opname-lembar, .opname-uang').forEach(function (i) { i.addEventListener('input', recalc); });
    recalc();
});
</script>
@endsection
