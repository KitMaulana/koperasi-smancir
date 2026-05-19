@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Neraca Saldo</h4>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('accounting.neraca_saldo') }}" method="GET" class="d-inline-flex align-items-center m-0">
            <span class="me-2 fw-bold text-secondary">Awal s/d. Tahun:</span>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
        <div style="height: 24px; width: 1px; background-color: #dee2e6;" class="mx-1"></div>
        <a href="{{ route('accounting.neraca_saldo.export', ['format' => 'pdf', 'year' => $selectedYear]) }}" class="btn btn-outline-danger btn-sm fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.neraca_saldo.export', ['format' => 'excel', 'year' => $selectedYear]) }}" class="btn btn-outline-success btn-sm fw-bold"><i class="fa-solid fa-file-excel"></i> Excel</a>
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
                            <td colspan="4" class="text-center py-4">Belum ada data neraca saldo.</td>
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
