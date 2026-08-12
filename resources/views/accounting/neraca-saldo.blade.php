@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Neraca Saldo</h4>
        <small class="text-muted"><i class="fa-solid fa-calendar-days me-1"></i> Periode: <strong>{{ $periodLabel }}</strong></small>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('accounting.neraca_saldo.export', ['format' => 'pdf', 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'month' => request('month'), 'year' => $selectedYear]) }}" class="btn btn-outline-danger btn-sm fw-bold px-3">
            <i class="fa-solid fa-file-pdf me-1"></i> PDF
        </a>
        <a href="{{ route('accounting.neraca_saldo.export', ['format' => 'excel', 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'month' => request('month'), 'year' => $selectedYear]) }}" class="btn btn-outline-success btn-sm fw-bold px-3">
            <i class="fa-solid fa-file-excel me-1"></i> Excel
        </a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body p-3">
        <form action="{{ route('accounting.neraca_saldo') }}" method="GET" class="row g-2 align-items-end" id="formFilterNeracaSaldo">
            <div class="col-md-3">
                <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 12px;">Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}" placeholder="DD/MM/YYYY">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 12px;">Tanggal Akhir</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}" placeholder="DD/MM/YYYY">
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 12px;">Bulan (Preset)</label>
                <select name="month" class="form-select form-select-sm">
                    <option value="">Semua Bulan</option>
                    @foreach([
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ] as $mVal => $mName)
                        <option value="{{ $mVal }}" {{ !request('start_date') && !request('end_date') && isset($selectedMonth) && $selectedMonth == $mVal ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 12px;">Tahun</label>
                <select name="year" class="form-select form-select-sm">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm fw-bold w-100">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                @if(request('start_date') || request('end_date') || request('month'))
                    <a href="{{ route('accounting.neraca_saldo') }}" class="btn btn-light btn-sm border" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered mb-0 align-middle">
                <thead class="table-light text-center" style="font-size: 13px;">
                    <tr>
                        <th width="15%">KODE AKUN</th>
                        <th width="45%">NAMA AKUN</th>
                        <th width="20%">DEBIT (Rp)</th>
                        <th width="20%">KREDIT (Rp)</th>
                    </tr>
                </thead>
                <tbody style="font-size: 13px;">
                    @forelse($accountBalances as $acc)
                        <tr>
                            <td class="text-center">{{ $acc['code'] }}</td>
                            <td class="fw-bold">{{ $acc['name'] }}</td>
                            <td class="text-end text-success fw-bold">
                                {{ $acc['saldo_debit'] > 0 ? number_format($acc['saldo_debit'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="text-end text-danger fw-bold">
                                {{ $acc['saldo_kredit'] > 0 ? number_format($acc['saldo_kredit'], 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-folder-open me-1"></i> Belum ada data neraca saldo pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light" style="font-size: 13px;">
                    <tr>
                        <th colspan="2" class="text-end">TOTAL</th>
                        <th class="text-end text-success fs-6">{{ number_format($totalDebit, 0, ',', '.') }}</th>
                        <th class="text-end text-danger fs-6">{{ number_format($totalKredit, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

@if($totalDebit != $totalKredit && ($totalDebit > 0 || $totalKredit > 0))
<div class="alert alert-danger mt-4 d-flex align-items-center">
    <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
    <div>
        <strong>Peringatan!</strong> Neraca saldo Anda saat ini tidak seimbang (Total Debit dan Kredit berbeda). Hal ini mengindikasikan adanya ketidaksesuaian pencatatan.
    </div>
</div>
@endif

@endsection

