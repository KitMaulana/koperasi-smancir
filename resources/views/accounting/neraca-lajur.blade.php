@extends('layouts.app')

@section('content')
<style>
    .table-lajur th, .table-lajur td {
        vertical-align: middle;
        text-align: right;
        font-size: 0.85rem;
    }
    .table-lajur th {
        text-align: center;
        background-color: #f8f9fc;
    }
    .table-lajur .text-left {
        text-align: left;
    }
    .table-lajur .text-center {
        text-align: center;
    }
    .col-group {
        border-bottom: 1px solid #dee2e6;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Neraca Lajur (Worksheet)</h4>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('accounting.neraca_lajur') }}" method="GET" class="d-inline-flex align-items-center m-0 gap-2">
            <span class="fw-bold text-secondary">Periode:</span>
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
        </form>
        <div style="height: 24px; width: 1px; background-color: #dee2e6;" class="mx-1"></div>
        <a href="{{ route('accounting.rekapitulasi_anggota', ['year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-primary btn-sm fw-bold"><i class="fa-solid fa-scale-balanced"></i> Rekonsiliasi Anggota</a>
        <a href="{{ route('accounting.neraca_lajur.export', ['format' => 'pdf', 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.neraca_lajur.export', ['format' => 'excel', 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-success btn-sm fw-bold"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white text-center py-4 border-bottom-0">
        <h5 class="fw-bold mb-1">KOPERASI BUDI UTAMA</h5>
        <h6 class="text-muted fw-bold">NERACA LAJUR (FORMAT 10 KOLOM)</h6>
        <div class="text-muted small">
            Per @if(isset($selectedMonth) && $selectedMonth) {{ [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] }} @else 31 Desember @endif {{ $selectedYear }}
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0 table-lajur">
                <thead>
                    <tr>
                        <th rowspan="2" class="align-middle" style="width: 50px;">Kode</th>
                        <th rowspan="2" class="align-middle text-left" style="min-width: 150px;">Nama Akun</th>
                        <th colspan="2" class="col-group">Neraca Saldo</th>
                        <th colspan="2" class="col-group">Penyesuaian</th>
                        <th colspan="2" class="col-group">NS Disesuaikan</th>
                        <th colspan="2" class="col-group">Laba/Rugi</th>
                        <th colspan="2" class="col-group">Neraca Akhir</th>
                    </tr>
                    <tr>
                        <th>Debit</th>
                        <th>Kredit</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($worksheet as $row)
                    <tr>
                        <td class="text-center">{{ $row['code'] }}</td>
                        <td class="text-left">{{ $row['name'] }}</td>
                        <!-- Neraca Saldo -->
                        <td>{{ $row['ns_d'] > 0 ? number_format($row['ns_d'], 0, ',', '.') : '-' }}</td>
                        <td>{{ $row['ns_k'] > 0 ? number_format($row['ns_k'], 0, ',', '.') : '-' }}</td>
                        <!-- Penyesuaian -->
                        <td>{{ $row['ajp_d'] > 0 ? number_format($row['ajp_d'], 0, ',', '.') : '-' }}</td>
                        <td>{{ $row['ajp_k'] > 0 ? number_format($row['ajp_k'], 0, ',', '.') : '-' }}</td>
                        <!-- NS Disesuaikan -->
                        <td>{{ $row['nsd_d'] > 0 ? number_format($row['nsd_d'], 0, ',', '.') : '-' }}</td>
                        <td>{{ $row['nsd_k'] > 0 ? number_format($row['nsd_k'], 0, ',', '.') : '-' }}</td>
                        <!-- Laba/Rugi -->
                        <td>{{ $row['lr_d'] > 0 ? number_format($row['lr_d'], 0, ',', '.') : '-' }}</td>
                        <td>{{ $row['lr_k'] > 0 ? number_format($row['lr_k'], 0, ',', '.') : '-' }}</td>
                        <!-- Neraca Akhir -->
                        <td>{{ $row['nrc_d'] > 0 ? number_format($row['nrc_d'], 0, ',', '.') : '-' }}</td>
                        <td>{{ $row['nrc_k'] > 0 ? number_format($row['nrc_k'], 0, ',', '.') : '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="text-center text-muted py-4">Belum ada pergerakan saldo hingga tahun berjalan.</td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot class="fw-bold table-light">
                    <!-- Base Totals -->
                    <tr>
                        <td colspan="2" class="text-center">JUMLAH</td>
                        <td>{{ number_format($totals['ns_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['ns_k'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['ajp_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['ajp_k'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nsd_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nsd_k'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['lr_d'] - $shu_d, 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['lr_k'] - $shu_k, 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nrc_d'] - $shu_k, 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nrc_k'] - $shu_d, 0, ',', '.') }}</td>
                    </tr>
                    <!-- SHU / Net Income Row -->
                    <tr>
                        <td colspan="2" class="text-center">{{ $shu >= 0 ? 'SISA HASIL USAHA (BERSIH)' : 'RUGI BERSIH' }}</td>
                        <td colspan="6" class="border-end-0"></td>
                        <td>{{ $shu_d > 0 ? number_format($shu_d, 0, ',', '.') : '-' }}</td>
                        <td>{{ $shu_k > 0 ? number_format($shu_k, 0, ',', '.') : '-' }}</td>
                        <td>{{ $shu_k > 0 ? number_format($shu_k, 0, ',', '.') : '-' }}</td>
                        <td>{{ $shu_d > 0 ? number_format($shu_d, 0, ',', '.') : '-' }}</td>
                    </tr>
                    <!-- Final Totals -->
                    <tr class="table-primary border-primary">
                        <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
                        <td>{{ number_format($totals['ns_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['ns_k'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['ajp_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['ajp_k'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nsd_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nsd_k'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['lr_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['lr_k'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nrc_d'], 0, ',', '.') }}</td>
                        <td>{{ number_format($totals['nrc_k'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
