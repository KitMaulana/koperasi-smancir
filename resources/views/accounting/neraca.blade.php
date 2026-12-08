@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Neraca (Balance Sheet)</h4>
    <div class="d-flex align-items-center gap-2">
        @php
            $exportParams = $mode === 'bulanan'
                ? ['year' => $selectedYear, 'month' => $selectedMonth]
                : ['mode' => 'tanggal', 'per_tanggal' => $positionDate->toDateString()];
        @endphp
        <form action="{{ route('accounting.neraca') }}" method="GET" class="d-inline-flex align-items-center flex-wrap m-0 gap-2" id="neracaFilterForm">
            <span class="fw-bold text-secondary">Periode:</span>
            <select name="mode" id="neracaMode" class="form-select form-select-sm" style="width: auto;">
                <option value="bulanan" {{ $mode === 'bulanan' ? 'selected' : '' }}>Bulanan / Tahunan</option>
                <option value="tanggal" {{ $mode === 'tanggal' ? 'selected' : '' }}>Per Tanggal</option>
                <option value="rentang" {{ $mode === 'rentang' ? 'selected' : '' }}>Rentang Tanggal</option>
            </select>
            <span class="neraca-mode neraca-mode-bulanan d-inline-flex gap-2 {{ $mode === 'bulanan' ? '' : 'd-none' }}">
                <select name="month" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                    <option value="">Semua Bulan (Tahunan)</option>
                    @foreach([
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ] as $mVal => $mName)
                        <option value="{{ $mVal }}" {{ isset($selectedMonth) && $selectedMonth == $mVal ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
                <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </span>
            <span class="neraca-mode neraca-mode-tanggal d-inline-flex gap-2 {{ $mode === 'tanggal' ? '' : 'd-none' }}">
                <input type="date" name="per_tanggal" class="form-control form-control-sm" style="width: auto;"
                       value="{{ $mode === 'tanggal' ? $positionDate->toDateString() : now()->toDateString() }}">
            </span>
            <span class="neraca-mode neraca-mode-rentang d-inline-flex align-items-center gap-2 {{ $mode === 'rentang' ? '' : 'd-none' }}">
                <input type="date" name="start_date" class="form-control form-control-sm" style="width: auto;"
                       value="{{ $mode === 'rentang' && $rangeStart ? $rangeStart->toDateString() : now()->startOfYear()->toDateString() }}">
                <span class="text-secondary small">s/d</span>
                <input type="date" name="end_date" class="form-control form-control-sm" style="width: auto;"
                       value="{{ $mode === 'rentang' ? $positionDate->toDateString() : now()->toDateString() }}">
            </span>
            <button type="submit" class="btn btn-primary btn-sm fw-bold neraca-apply {{ $mode === 'bulanan' ? 'd-none' : '' }}"><i class="fa fa-filter me-1"></i>Terapkan</button>
        </form>
        <div style="height: 24px; width: 1px; background-color: #dee2e6;" class="mx-1"></div>
        <a href="{{ route('accounting.neraca.export', array_merge(['format' => 'pdf'], $exportParams)) }}" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.neraca.export', array_merge(['format' => 'excel'], $exportParams)) }}" class="btn btn-outline-success btn-sm fw-bold"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modeSel = document.getElementById('neracaMode');
    if (!modeSel) return;
    var form = document.getElementById('neracaFilterForm');
    function syncMode() {
        var m = modeSel.value;
        form.querySelectorAll('.neraca-mode').forEach(function (el) {
            var active = el.classList.contains('neraca-mode-' + m);
            el.classList.toggle('d-none', !active);
            // Hanya kirim input milik mode aktif agar URL tetap bersih
            el.querySelectorAll('input, select').forEach(function (i) { i.disabled = !active; });
        });
        form.querySelector('.neraca-apply').classList.toggle('d-none', m === 'bulanan');
    }
    modeSel.addEventListener('change', function () {
        syncMode();
        if (modeSel.value === 'bulanan') form.submit();
    });
    syncMode();
});
</script>

<div class="card shadow-sm border-0 rounded-3" style="max-width: 1000px; margin: 0 auto;">
    <div class="card-header bg-white text-center py-4 border-bottom-0">
        <h5 class="fw-bold mb-1">KOPERASI BUDI UTAMA</h5>
        <h6 class="text-muted fw-bold">NERACA LAPORAN KEUANGAN</h6>
        <p class="text-secondary mb-0" style="font-size: 12px;">{{ $periodLabel }}</p>
    </div>

    @if($rangeRows)
    @php
        $fmtN = fn ($v) => number_format($v, 0, ',', '.');
        $awalLabel = 'Posisi Awal (' . $rangeStart->copy()->locale('id')->translatedFormat('j M Y') . ')';
        $akhirLabel = 'Posisi Akhir (' . $positionDate->copy()->locale('id')->translatedFormat('j M Y') . ')';
        $sections = [
            ['title' => 'AKTIVA LANCAR', 'key' => 'asetLancarBalances', 'color' => 'text-primary'],
            ['title' => 'AKTIVA TETAP', 'key' => 'asetTetapBalances', 'color' => 'text-primary'],
            ['title' => 'KEWAJIBAN', 'key' => 'kewajibanBalances', 'color' => 'text-warning'],
            ['title' => 'EKUITAS', 'key' => 'ekuitasBalances', 'color' => 'text-success'],
        ];
    @endphp
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle" style="font-size: 13px;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Akun</th>
                        <th class="text-end">{{ $awalLabel }}</th>
                        <th class="text-end">Perubahan</th>
                        <th class="text-end pe-4">{{ $akhirLabel }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sections as $sec)
                        <tr><td colspan="4" class="ps-3 pt-3 fw-bold {{ $sec['color'] }}" style="font-size: 11.5px;">{{ $sec['title'] }}</td></tr>
                        @forelse($rangeRows[$sec['key']] as $r)
                            <tr>
                                <td class="ps-4">{{ $r['name'] }}</td>
                                <td class="text-end">{{ $fmtN($r['pembanding']) }}</td>
                                <td class="text-end {{ $r['selisih'] > 0 ? 'text-success' : ($r['selisih'] < 0 ? 'text-danger' : 'text-muted') }}">{{ $r['selisih'] > 0 ? '+' : '' }}{{ $fmtN($r['selisih']) }}</td>
                                <td class="text-end fw-bold pe-4">{{ $fmtN($r['berjalan']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="ps-4 text-muted fst-italic">Tidak ada saldo</td></tr>
                        @endforelse
                        @if($sec['key'] === 'ekuitasBalances')
                            <tr>
                                <td class="ps-4 text-muted">SHU Berjalan</td>
                                <td class="text-end">{{ $fmtN($awal['shu']) }}</td>
                                <td class="text-end">{{ ($shu - $awal['shu']) > 0 ? '+' : '' }}{{ $fmtN($shu - $awal['shu']) }}</td>
                                <td class="text-end fw-bold pe-4">{{ $fmtN($shu) }}</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td class="ps-4">TOTAL ASET</td>
                        <td class="text-end">{{ $fmtN($awal['totalAset']) }}</td>
                        <td class="text-end">{{ $fmtN($totalAset - $awal['totalAset']) }}</td>
                        <td class="text-end pe-4 text-primary">{{ $fmtN($totalAset) }}</td>
                    </tr>
                    <tr>
                        <td class="ps-4">TOTAL KEWAJIBAN &amp; EKUITAS</td>
                        <td class="text-end {{ round($awal['totalAset'] - ($awal['totalKewajiban'] + $awal['totalEkuitas']), 2) == 0 ? '' : 'text-danger' }}">{{ $fmtN($awal['totalKewajiban'] + $awal['totalEkuitas']) }}</td>
                        <td class="text-end">{{ $fmtN(($totalKewajiban + $totalEkuitas) - ($awal['totalKewajiban'] + $awal['totalEkuitas'])) }}</td>
                        <td class="text-end pe-4 {{ round($totalAset - ($totalKewajiban + $totalEkuitas), 2) == 0 ? 'text-success' : 'text-danger' }}">{{ $fmtN($totalKewajiban + $totalEkuitas) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="px-4 py-2 text-muted border-top" style="font-size: 11px;">
            Posisi awal = saldo sesaat sebelum tanggal mulai. Bila tanggal mulai 1 Januari, posisi awal sama dengan Saldo Awal tahun tersebut.
        </div>
    </div>
    @else
    <div class="card-body p-0">
        <div class="row g-0">
            <!-- SISI KIRI: ASET -->
            <div class="col-md-6 border-end">
                <div class="p-4">
                    <h6 class="fw-bold text-primary mb-3 align-items-center d-flex"><i class="fa-solid fa-building-columns me-2"></i> ASET (AKTIVA)</h6>
                    
                    <div class="fw-bold text-secondary mb-1 ps-2" style="font-size: 11px;">AKTIVA LANCAR</div>
                    <table class="table table-borderless mb-4 table-sm">
                        @forelse($asetLancarBalances as $aset)
                        <tr>
                            <td class="ps-3">{{ $aset['name'] }}</td>
                            <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td class="ps-3 text-muted fst-italic">Belum ada aset lancar</td>
                            <td class="text-end">0</td>
                        </tr>
                        @endforelse
                        <tr class="table-light">
                            <td class="fw-bold ps-2" style="font-size: 12.5px;">Subtotal Aktiva Lancar</td>
                            <td class="text-end fw-bold" style="font-size: 12.5px;">{{ number_format($totalAsetLancar, 0, ',', '.') }}</td>
                        </tr>
                    </table>

                    <div class="fw-bold text-secondary mb-1 ps-2" style="font-size: 11px;">AKTIVA TETAP</div>
                    <table class="table table-borderless mb-0 table-sm">
                        @forelse($asetTetapBalances as $aset)
                        <tr>
                            <td class="ps-3">{{ $aset['name'] }}</td>
                            <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td class="ps-3 text-muted fst-italic">Belum ada aset tetap</td>
                            <td class="text-end">0</td>
                        </tr>
                        @endforelse
                        <tr class="table-light">
                            <td class="fw-bold ps-2" style="font-size: 12.5px;">Subtotal Aktiva Tetap</td>
                            <td class="text-end fw-bold" style="font-size: 12.5px;">{{ number_format($totalAsetTetap, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- SISI KANAN: KEWAJIBAN & EKUITAS -->
            <div class="col-md-6 border-end">
                <div class="p-4">
                    <h6 class="fw-bold text-warning mb-3 align-items-center d-flex"><i class="fa-solid fa-hand-holding-dollar me-2"></i> KEWAJIBAN (PASIVA)</h6>
                    
                    <table class="table table-borderless mb-4 table-sm">
                        @forelse($kewajibanBalances as $kew)
                        <tr>
                            <td>{{ $kew['name'] }}</td>
                            <td class="text-end fw-bold">{{ number_format($kew['saldo'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td class="text-muted fst-italic">Belum ada kewajiban</td>
                            <td class="text-end">0</td>
                        </tr>
                        @endforelse
                    </table>

                    <h6 class="fw-bold text-success mb-3 align-items-center d-flex"><i class="fa-solid fa-wallet me-2"></i> EKUITAS (MODAL)</h6>
                    
                    <table class="table table-borderless mb-0 table-sm">
                        @forelse($ekuitasBalances as $eku)
                        <tr>
                            <td>{{ $eku['name'] }}</td>
                            <td class="text-end fw-bold {{ $eku['saldo'] < 0 ? 'text-danger' : '' }}">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td class="text-muted fst-italic">Belum ada ekuitas terinput</td>
                            <td class="text-end">0</td>
                        </tr>
                        @endforelse
                        <!-- SHU is part of equity in neraca -->
                        <tr>
                            <td class="text-muted">SHU Berjalan</td>
                            <td class="text-end fw-bold {{ $shu >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($shu, 0, ',', '.') }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>

        <!-- TOTAL FOOTER -->
        <div class="row g-0 table-light border-top">
            <div class="col-md-6 border-end py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="fw-bold fs-6">TOTAL ASET</div>
                <div class="fw-bold fs-5 text-primary">{{ number_format($totalAset, 0, ',', '.') }}</div>
            </div>
            <div class="col-md-6 border-end py-3 px-4 d-flex justify-content-between align-items-center bg-light">
                <div class="fw-bold fs-6">TOTAL KEWAJIBAN & EKUITAS</div>
                <div class="fw-bold fs-5 {{ $totalAset == ($totalKewajiban + $totalEkuitas) ? 'text-success' : 'text-danger' }}">
                    {{ number_format($totalKewajiban + $totalEkuitas, 0, ',', '.') }}
                </div>
            </div>
        </div>

    </div>
    @endif
</div>

@if(round($totalAset - ($totalKewajiban + $totalEkuitas), 2) != 0)
<div class="mt-4 px-3" style="max-width: 1000px; margin: 0 auto;">
    <div class="alert alert-danger d-flex align-items-center">
        <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
        <div>
            <strong>Peringatan Neraca Tidak Seimbang (Unbalanced)!</strong><br>
            Total Aset (Aktiva) tidak sama dengan Total Kewajiban & Ekuitas (Pasiva). Hal ini dapat terjadi bila ada jurnal manual atau perubahan skema akun yang tidak seimbang.
        </div>
    </div>
</div>
@endif

@endsection
