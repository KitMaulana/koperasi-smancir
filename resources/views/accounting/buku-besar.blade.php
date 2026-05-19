@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Buku Besar Utama</h4>
    @if($selectedAccount)
    <div>
        <a href="{{ route('accounting.buku_besar.export', ['format' => 'pdf', 'account_id' => request('account_id'), 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="btn btn-outline-danger fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.buku_besar.export', ['format' => 'excel', 'account_id' => request('account_id'), 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="btn btn-outline-success fw-bold ms-2"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
    @endif
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-body">
        <form action="{{ route('accounting.buku_besar') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" style="font-size:13px; font-weight:600;">Pilih Akun</label>
                <select name="account_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">-- Pilih Akun --</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                            {{ $acc->code }} - {{ $acc->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size:13px; font-weight:600;">Periode Mulai</label>
                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size:13px; font-weight:600;">Periode Akhir</label>
                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary fw-bold w-100"><i class="fa-solid fa-filter"></i> Tampilkan</button>
            </div>
        </form>
    </div>
</div>

@if($selectedAccount)
<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white py-3 border-bottom-0">
        <h6 class="mb-0 fw-bold">Akun: {{ $selectedAccount->code }} - {{ $selectedAccount->name }} ({{ $selectedAccount->type }})</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered mb-0 align-middle">
                <thead class="table-light text-center align-middle" style="font-size: 13px;">
                    <tr>
                        <th rowspan="2" width="12%">TANGGAL</th>
                        <th rowspan="2" width="25%">KETERANGAN</th>
                        <th rowspan="2" width="13%">REF</th>
                        <th rowspan="2" width="15%">DEBIT (Rp)</th>
                        <th rowspan="2" width="15%">KREDIT (Rp)</th>
                        <th colspan="2" width="20%">SALDO (Rp)</th>
                    </tr>
                    <tr>
                        <th width="10%">DEBIT</th>
                        <th width="10%">KREDIT</th>
                    </tr>
                </thead>
                <tbody style="font-size: 13px;">
                    @php
                        $runningDebit = 0;
                        $runningCredit = 0;
                        // Handle opening balance based on normal balance if there was one
                        if ($selectedAccount->normal_balance == 'debit') {
                            $runningDebit = $openingBalance;
                        } else {
                            $runningCredit = $openingBalance;
                        }
                    @endphp

                    @if($openingBalance > 0)
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Saldo Awal</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end fw-bold">{{ $runningDebit > 0 ? number_format($runningDebit, 0, ',', '.') : '-' }}</td>
                            <td class="text-end fw-bold">{{ $runningCredit > 0 ? number_format($runningCredit, 0, ',', '.') : '-' }}</td>
                        </tr>
                    @endif

                    @forelse($details as $detail)
                        @php
                            if ($selectedAccount->normal_balance == 'debit') {
                                $runningDebit += $detail->debit;
                                $runningDebit -= $detail->credit;
                                if ($runningDebit < 0) {
                                    $runningCredit = abs($runningDebit);
                                    $runningDebit = 0;
                                } else {
                                    $runningCredit = 0;
                                }
                            } else {
                                $runningCredit += $detail->credit;
                                $runningCredit -= $detail->debit;
                                if ($runningCredit < 0) {
                                    $runningDebit = abs($runningCredit);
                                    $runningCredit = 0;
                                } else {
                                    $runningDebit = 0;
                                }
                            }
                        @endphp
                        <tr>
                            <td class="text-center">{{ date('d-m-Y', strtotime($detail->transaction_date)) }}</td>
                            <td>{{ $detail->journal->description }}</td>
                            <td class="text-center text-muted">{{ $detail->journal->reference_code }}</td>
                            <td class="text-end text-success">{{ $detail->debit > 0 ? number_format($detail->debit, 0, ',', '.') : '-' }}</td>
                            <td class="text-end text-danger">{{ $detail->credit > 0 ? number_format($detail->credit, 0, ',', '.') : '-' }}</td>
                            <td class="text-end fw-bold bg-light">{{ $runningDebit > 0 ? number_format($runningDebit, 0, ',', '.') : '-' }}</td>
                            <td class="text-end fw-bold bg-light">{{ $runningCredit > 0 ? number_format($runningCredit, 0, ',', '.') : '-' }}</td>
                        </tr>
                    @empty
                        @if($openingBalance == 0)
                        <tr>
                            <td colspan="7" class="text-center py-4">Tidak ada mutasi pada periode tersebut.</td>
                        </tr>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@else
<div class="alert alert-info text-center py-5">
    <h5><i class="fa-solid fa-book-open mb-3 fs-1 text-muted"></i></h5>
    <h6 class="fw-bold">Pilih Akun Terlebih Dahulu</h6>
    <p class="text-muted" style="font-size: 13px;">Silakan pilih akun dari dropdown di atas untuk melihat detail Buku Besar.</p>
</div>
@endif
@endsection
