@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Laporan Sisa Hasil Usaha (SHU)</h4>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('accounting.shu') }}" method="GET" class="d-inline-flex align-items-center m-0 gap-2">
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
        <a href="{{ route('accounting.shu.export', ['format' => 'pdf', 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.shu.export', ['format' => 'excel', 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-success btn-sm fw-bold"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header bg-white text-center py-4 border-bottom-0">
        <h5 class="fw-bold mb-1">KOPERASI BUDI UTAMA</h5>
        <h6 class="text-muted fw-bold">LAPORAN SISA HASIL USAHA (SHU)</h6>
        <p class="text-secondary mb-0" style="font-size: 12px;">
            Periode: 1 Januari s/d @if(isset($selectedMonth) && $selectedMonth) 31 {{ [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$selectedMonth] }} @else 31 Desember @endif {{ $selectedYear }}
        </p>
        <div class="mt-2">
            <span class="badge bg-light text-secondary border" style="font-size: 11px; font-weight: 500;">
                <i class="fa-solid fa-user-shield text-primary me-1"></i> Perhitungan Murni Anggota Koperasi (Akun Admin/Operator Dikecualikan)
            </span>
        </div>
    </div>
    <div class="card-body p-4 pt-1">
        <table class="table table-borderless mb-0">
            <tbody>
                <!-- PENDAPATAN -->
                <tr>
                    <td colspan="2" class="fw-bold text-success fs-6"><i class="fa-solid fa-money-bill-trend-up me-2"></i> PENDAPATAN</td>
                </tr>
                @forelse($pendapatanBalances as $acc)
                <tr>
                    <td class="ps-4">{{ $acc['name'] }}</td>
                    <td class="text-end">
                        {{ number_format($acc['saldo'], 0, ',', '.') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td class="ps-4 text-muted fst-italic">- Belum ada data pendapatan</td>
                    <td class="text-end">0</td>
                </tr>
                @endforelse
                <tr class="border-top">
                    <td class="fw-bold ps-4">TOTAL PENDAPATAN</td>
                    <td class="text-end fw-bold text-success fs-6">{{ number_format($totalPendapatan, 0, ',', '.') }}</td>
                </tr>
                
                <tr><td colspan="2" style="height: 20px;"></td></tr>

                <!-- BEBAN -->
                <tr>
                    <td colspan="2" class="fw-bold text-danger fs-6"><i class="fa-solid fa-money-bill-transfer me-2"></i> BEBAN OPERASIONAL</td>
                </tr>
                @forelse($bebanBalances as $acc)
                <tr>
                    <td class="ps-4">{{ $acc['name'] }}</td>
                    <td class="text-end">
                        ({{ number_format($acc['saldo'], 0, ',', '.') }})
                    </td>
                </tr>
                @empty
                <tr>
                    <td class="ps-4 text-muted fst-italic">- Belum ada data beban</td>
                    <td class="text-end">(0)</td>
                </tr>
                @endforelse
                <tr class="border-top">
                    <td class="fw-bold ps-4">TOTAL BEBAN</td>
                    <td class="text-end fw-bold text-danger fs-6">({{ number_format($totalBeban, 0, ',', '.') }})</td>
                </tr>

                <tr><td colspan="2" style="height: 20px;"></td></tr>

                <!-- SISA HASIL USAHA -->
                <tr class="table-light">
                    <td class="fw-bold fs-5 py-3 ps-4">SISA HASIL USAHA (SHU) BERSIH</td>
                    <td class="text-end fw-bold fs-5 py-3 {{ $shu >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($shu, 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
