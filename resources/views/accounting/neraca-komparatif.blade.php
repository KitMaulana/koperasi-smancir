@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Neraca Komparatif</h4>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <form action="{{ route('accounting.neraca_komparatif') }}" method="GET" class="d-inline-flex align-items-center m-0 gap-2 flex-wrap">
            <div class="d-flex align-items-center gap-1">
                <span class="fw-bold text-secondary" style="font-size: 13px; white-space: nowrap;">Bulan:</span>
                <select name="month" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                    <option value="">Semua Bulan (Tahunan)</option>
                    @foreach([
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ] as $mVal => $mName)
                        <option value="{{ $mVal }}" {{ isset($selectedMonth) && $selectedMonth == $mVal ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex align-items-center gap-1">
                <span class="fw-bold text-secondary" style="font-size: 13px; white-space: nowrap;">Tahun Berjalan:</span>
                <select name="year" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex align-items-center gap-1">
                <span class="fw-bold text-secondary" style="font-size: 13px; white-space: nowrap;">vs Tahun:</span>
                <select name="year_compare" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $yearCompare == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                    @if(!in_array($yearCompare, $availableYears))
                        <option value="{{ $yearCompare }}" selected>{{ $yearCompare }}</option>
                    @endif
                </select>
            </div>
        </form>
        <div style="height: 24px; width: 1px; background-color: #dee2e6;" class="mx-1"></div>
        <a href="{{ route('accounting.neraca_komparatif.export', ['format' => 'pdf', 'year' => $selectedYear, 'year_compare' => $yearCompare, 'month' => $selectedMonth]) }}" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.neraca_komparatif.export', ['format' => 'excel', 'year' => $selectedYear, 'year_compare' => $yearCompare, 'month' => $selectedMonth]) }}" class="btn btn-outline-success btn-sm fw-bold"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white text-center py-4 border-bottom-0">
        <h5 class="fw-bold mb-1">KOPERASI BUDI UTAMA</h5>
        <h6 class="text-muted fw-bold">NERACA KOMPARATIF</h6>
        <p class="text-muted mb-0" style="font-size: 13px;">
            Per @if(isset($selectedMonth) && $selectedMonth) 31 {{ [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] }} @else 31 Desember @endif {{ $selectedYear }} dan {{ $yearCompare }}
        </p>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0" style="font-size: 13px;">
                <thead>
                    <tr class="text-center" style="background-color: var(--smancir-blue); color: #fff;">
                        <th style="width: 35%; text-align: left; padding: 10px 12px;">Keterangan</th>
                        <th style="width: 16%;">Tahun {{ $selectedYear }} (Rp)</th>
                        <th style="width: 16%;">Tahun {{ $yearCompare }} (Rp)</th>
                        <th style="width: 16%;">Naik / (Turun) Rp</th>
                        <th style="width: 7%;">%</th>
                    </tr>
                </thead>
                <tbody>

                    {{-- ===================== ASET ===================== --}}
                    <tr style="background-color: #e8f0fe;">
                        <td colspan="5" class="fw-bold" style="padding: 8px 12px; color: var(--smancir-blue); font-size: 14px;">
                            <i class="fa-solid fa-building-columns me-1"></i> ASET
                        </td>
                    </tr>

                    {{-- Aset Lancar --}}
                    <tr style="background-color: #f8f9fa;">
                        <td colspan="5" class="fw-bold fst-italic" style="padding: 6px 12px 6px 24px; font-size: 12px; color: #555;">
                            Aset Lancar
                        </td>
                    </tr>
                    @forelse($komparatifAsetLancar as $row)
                    <tr>
                        <td style="padding-left: 36px;">{{ $row['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
                        <td class="text-end {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
                        </td>
                        <td class="text-center {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['persen'] >= 0 ? '' : '' }}{{ number_format($row['persen'], 1) }}%
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td style="padding-left: 36px;" class="text-muted fst-italic">Belum ada data aset lancar</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-center">0%</td>
                    </tr>
                    @endforelse
                    <tr style="background-color: #f0f4fb;">
                        <td class="fw-bold" style="padding-left: 24px;">Sub Total Aset Lancar</td>
                        <td class="text-end fw-bold">{{ number_format($subTotalAsetLancar['berjalan'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold">{{ number_format($subTotalAsetLancar['pembanding'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $subTotalAsetLancar['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $subTotalAsetLancar['selisih'] < 0 ? '(' . number_format(abs($subTotalAsetLancar['selisih']), 0, ',', '.') . ')' : number_format($subTotalAsetLancar['selisih'], 0, ',', '.') }}
                        </td>
                        <td class="text-center fw-bold {{ $subTotalAsetLancar['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($subTotalAsetLancar['persen'], 1) }}%</td>
                    </tr>

                    {{-- Aset Tetap --}}
                    <tr style="background-color: #f8f9fa;">
                        <td colspan="5" class="fw-bold fst-italic" style="padding: 6px 12px 6px 24px; font-size: 12px; color: #555;">
                            Aset Tetap
                        </td>
                    </tr>
                    @forelse($komparatifAsetTetap as $row)
                    <tr>
                        <td style="padding-left: 36px;">{{ $row['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
                        <td class="text-end {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
                        </td>
                        <td class="text-center {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($row['persen'], 1) }}%</td>
                    </tr>
                    @empty
                    <tr>
                        <td style="padding-left: 36px;" class="text-muted fst-italic">Belum ada data aset tetap</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-center">0%</td>
                    </tr>
                    @endforelse
                    <tr style="background-color: #f0f4fb;">
                        <td class="fw-bold" style="padding-left: 24px;">Sub Total Aset Tetap</td>
                        <td class="text-end fw-bold">{{ number_format($subTotalAsetTetap['berjalan'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold">{{ number_format($subTotalAsetTetap['pembanding'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $subTotalAsetTetap['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $subTotalAsetTetap['selisih'] < 0 ? '(' . number_format(abs($subTotalAsetTetap['selisih']), 0, ',', '.') . ')' : number_format($subTotalAsetTetap['selisih'], 0, ',', '.') }}
                        </td>
                        <td class="text-center fw-bold {{ $subTotalAsetTetap['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($subTotalAsetTetap['persen'], 1) }}%</td>
                    </tr>

                    {{-- TOTAL ASET --}}
                    <tr style="background-color: #dbe7f5; border-top: 2px solid var(--smancir-blue);">
                        <td class="fw-bold" style="padding: 10px 12px; font-size: 14px; color: var(--smancir-blue);">TOTAL ASET</td>
                        <td class="text-end fw-bold" style="font-size: 14px; color: var(--smancir-blue);">{{ number_format($totalAsetBerjalan, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold" style="font-size: 14px;">{{ number_format($totalAsetPembanding, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $totalAsetSelisih >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">
                            {{ $totalAsetSelisih < 0 ? '(' . number_format(abs($totalAsetSelisih), 0, ',', '.') . ')' : number_format($totalAsetSelisih, 0, ',', '.') }}
                        </td>
                        <td class="text-center fw-bold {{ $totalAsetSelisih >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">{{ number_format($totalAsetPersen, 1) }}%</td>
                    </tr>

                    {{-- Spasi pemisah --}}
                    <tr><td colspan="5" style="padding: 4px; border: none;"></td></tr>

                    {{-- ===================== KEWAJIBAN ===================== --}}
                    <tr style="background-color: #fff8e1;">
                        <td colspan="5" class="fw-bold" style="padding: 8px 12px; color: #e65100; font-size: 14px;">
                            <i class="fa-solid fa-hand-holding-dollar me-1"></i> KEWAJIBAN
                        </td>
                    </tr>
                    @forelse($komparatifKewajiban as $row)
                    <tr>
                        <td style="padding-left: 24px;">{{ $row['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
                        <td class="text-end {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
                        </td>
                        <td class="text-center {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($row['persen'], 1) }}%</td>
                    </tr>
                    @empty
                    <tr>
                        <td style="padding-left: 24px;" class="text-muted fst-italic">Belum ada data kewajiban</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-center">0%</td>
                    </tr>
                    @endforelse

                    @php
                        $totalKewSelisih = $totalKewajibanBerjalan - $totalKewajibanPembanding;
                        $totalKewPersen = $totalKewajibanPembanding != 0 ? round(($totalKewSelisih / abs($totalKewajibanPembanding)) * 100, 2) : 0;
                    @endphp
                    <tr style="background-color: #fff3e0; border-top: 2px solid #e65100;">
                        <td class="fw-bold" style="padding: 10px 12px; font-size: 14px; color: #e65100;">TOTAL KEWAJIBAN</td>
                        <td class="text-end fw-bold" style="font-size: 14px; color: #e65100;">{{ number_format($totalKewajibanBerjalan, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold" style="font-size: 14px;">{{ number_format($totalKewajibanPembanding, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $totalKewSelisih >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">
                            {{ $totalKewSelisih < 0 ? '(' . number_format(abs($totalKewSelisih), 0, ',', '.') . ')' : number_format($totalKewSelisih, 0, ',', '.') }}
                        </td>
                        <td class="text-center fw-bold {{ $totalKewSelisih >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">{{ number_format($totalKewPersen, 1) }}%</td>
                    </tr>

                    {{-- Spasi pemisah --}}
                    <tr><td colspan="5" style="padding: 4px; border: none;"></td></tr>

                    {{-- ===================== EKUITAS ===================== --}}
                    <tr style="background-color: #e8f5e9;">
                        <td colspan="5" class="fw-bold" style="padding: 8px 12px; color: #2e7d32; font-size: 14px;">
                            <i class="fa-solid fa-wallet me-1"></i> EKUITAS (MODAL)
                        </td>
                    </tr>
                    @forelse($komparatifEkuitas as $row)
                    <tr>
                        <td style="padding-left: 24px;">{{ $row['name'] }}</td>
                        <td class="text-end fw-bold">{{ number_format($row['berjalan'], 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($row['pembanding'], 0, ',', '.') }}</td>
                        <td class="text-end {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['selisih'] < 0 ? '(' . number_format(abs($row['selisih']), 0, ',', '.') . ')' : number_format($row['selisih'], 0, ',', '.') }}
                        </td>
                        <td class="text-center {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($row['persen'], 1) }}%</td>
                    </tr>
                    @empty
                    <tr>
                        <td style="padding-left: 24px;" class="text-muted fst-italic">Belum ada data ekuitas</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-end">0</td>
                        <td class="text-center">0%</td>
                    </tr>
                    @endforelse
                    {{-- SHU Berjalan --}}
                    @php
                        $shuSelisih = $shuBerjalan - $shuPembanding;
                        $shuPersen = $shuPembanding != 0 ? round(($shuSelisih / abs($shuPembanding)) * 100, 2) : 0;
                    @endphp
                    <tr>
                        <td style="padding-left: 24px;" class="text-muted">SHU Berjalan</td>
                        <td class="text-end fw-bold {{ $shuBerjalan >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($shuBerjalan, 0, ',', '.') }}</td>
                        <td class="text-end {{ $shuPembanding >= 0 ? '' : 'text-danger' }}">{{ number_format($shuPembanding, 0, ',', '.') }}</td>
                        <td class="text-end {{ $shuSelisih >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $shuSelisih < 0 ? '(' . number_format(abs($shuSelisih), 0, ',', '.') . ')' : number_format($shuSelisih, 0, ',', '.') }}
                        </td>
                        <td class="text-center {{ $shuSelisih >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($shuPersen, 1) }}%</td>
                    </tr>

                    @php
                        $totalEkuSelisih = $totalEkuitasBerjalan - $totalEkuitasPembanding;
                        $totalEkuPersen = $totalEkuitasPembanding != 0 ? round(($totalEkuSelisih / abs($totalEkuitasPembanding)) * 100, 2) : 0;
                    @endphp
                    <tr style="background-color: #e8f5e9; border-top: 2px solid #2e7d32;">
                        <td class="fw-bold" style="padding: 10px 12px; font-size: 14px; color: #2e7d32;">TOTAL EKUITAS</td>
                        <td class="text-end fw-bold" style="font-size: 14px; color: #2e7d32;">{{ number_format($totalEkuitasBerjalan, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold" style="font-size: 14px;">{{ number_format($totalEkuitasPembanding, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $totalEkuSelisih >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">
                            {{ $totalEkuSelisih < 0 ? '(' . number_format(abs($totalEkuSelisih), 0, ',', '.') . ')' : number_format($totalEkuSelisih, 0, ',', '.') }}
                        </td>
                        <td class="text-center fw-bold {{ $totalEkuSelisih >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 14px;">{{ number_format($totalEkuPersen, 1) }}%</td>
                    </tr>

                    {{-- Spasi pemisah --}}
                    <tr><td colspan="5" style="padding: 4px; border: none;"></td></tr>

                    {{-- ===================== TOTAL KEWAJIBAN + EKUITAS ===================== --}}
                    <tr style="background-color: #263238; border-top: 3px double #333;">
                        <td class="fw-bold" style="padding: 12px; font-size: 14px; color: #fff;">TOTAL KEWAJIBAN & EKUITAS</td>
                        <td class="text-end fw-bold" style="font-size: 14px; color: #fff;">{{ number_format($totalPasivaBerjalan, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold" style="font-size: 14px; color: #ddd;">{{ number_format($totalPasivaPembanding, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold" style="font-size: 14px; color: {{ $totalPasivaSelisih >= 0 ? '#4caf50' : '#ef5350' }};">
                            {{ $totalPasivaSelisih < 0 ? '(' . number_format(abs($totalPasivaSelisih), 0, ',', '.') . ')' : number_format($totalPasivaSelisih, 0, ',', '.') }}
                        </td>
                        <td class="text-center fw-bold" style="font-size: 14px; color: {{ $totalPasivaSelisih >= 0 ? '#4caf50' : '#ef5350' }};">{{ number_format($totalPasivaPersen, 1) }}%</td>
                    </tr>

                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Ringkasan Keseimbangan --}}
<div class="row mt-4" style="max-width: 100%;">
    <div class="col-md-6 mb-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body text-center py-3">
                <div class="text-muted fw-bold mb-1" style="font-size: 11px; letter-spacing: 1px;">TAHUN {{ $selectedYear }}</div>
                @php $balanced1 = ($totalAsetBerjalan == $totalPasivaBerjalan); @endphp
                <div class="d-flex justify-content-center align-items-center gap-3">
                    <div>
                        <div style="font-size: 11px; color: #888;">Total Aset</div>
                        <div class="fw-bold" style="font-size: 16px; color: var(--smancir-blue);">{{ number_format($totalAsetBerjalan, 0, ',', '.') }}</div>
                    </div>
                    <div style="font-size: 20px; color: {{ $balanced1 ? '#4caf50' : '#ef5350' }};">
                        <i class="fa-solid {{ $balanced1 ? 'fa-equals' : 'fa-not-equal' }}"></i>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #888;">Kewajiban + Ekuitas</div>
                        <div class="fw-bold" style="font-size: 16px;">{{ number_format($totalPasivaBerjalan, 0, ',', '.') }}</div>
                    </div>
                </div>
                @if($balanced1)
                    <span class="badge bg-success mt-2"><i class="fa-solid fa-check-circle me-1"></i>SEIMBANG (BALANCED)</span>
                @else
                    <span class="badge bg-danger mt-2"><i class="fa-solid fa-triangle-exclamation me-1"></i>TIDAK SEIMBANG</span>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body text-center py-3">
                <div class="text-muted fw-bold mb-1" style="font-size: 11px; letter-spacing: 1px;">TAHUN {{ $yearCompare }}</div>
                @php $balanced2 = ($totalAsetPembanding == $totalPasivaPembanding); @endphp
                <div class="d-flex justify-content-center align-items-center gap-3">
                    <div>
                        <div style="font-size: 11px; color: #888;">Total Aset</div>
                        <div class="fw-bold" style="font-size: 16px; color: var(--smancir-blue);">{{ number_format($totalAsetPembanding, 0, ',', '.') }}</div>
                    </div>
                    <div style="font-size: 20px; color: {{ $balanced2 ? '#4caf50' : '#ef5350' }};">
                        <i class="fa-solid {{ $balanced2 ? 'fa-equals' : 'fa-not-equal' }}"></i>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #888;">Kewajiban + Ekuitas</div>
                        <div class="fw-bold" style="font-size: 16px;">{{ number_format($totalPasivaPembanding, 0, ',', '.') }}</div>
                    </div>
                </div>
                @if($balanced2)
                    <span class="badge bg-success mt-2"><i class="fa-solid fa-check-circle me-1"></i>SEIMBANG (BALANCED)</span>
                @else
                    <span class="badge bg-danger mt-2"><i class="fa-solid fa-triangle-exclamation me-1"></i>TIDAK SEIMBANG</span>
                @endif
            </div>
        </div>
    </div>
</div>

@if($selectedYear == $yearCompare)
<div class="mt-2 px-1">
    <div class="alert alert-warning d-flex align-items-center">
        <i class="fa-solid fa-circle-info fs-4 me-3"></i>
        <div>
            <strong>Perhatian:</strong> Tahun Berjalan dan Tahun Pembanding sama ({{ $selectedYear }}). Untuk melihat perbandingan yang bermakna, pilih tahun yang berbeda.
        </div>
    </div>
</div>
@endif

@endsection
