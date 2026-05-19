@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Manajemen Saldo Awal</h4>
    <div>
        <form action="{{ route('accounting.saldo_awal') }}" method="GET" class="d-inline-flex">
            <select name="year" class="form-select form-select-sm me-2" onchange="this.form.submit()">
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endforeach
            </select>
        </form>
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

<div class="alert alert-info d-flex align-items-center" role="alert">
    <i class="fa-solid fa-circle-info me-3 fs-4"></i>
    <div>
        <strong>Informasi:</strong> Halaman ini digunakan untuk menginput atau mengedit saldo awal akun di awal tahun {{ $selectedYear }}. 
        Jika diisi, sistem akan menggunakan angka ini sebagai saldo awal dan <strong>mengabaikan</strong> akumulasi dari tahun-tahun sebelumnya khusus untuk tahun ini.
    </div>
</div>

<form action="{{ route('accounting.saldo_awal.store') }}" method="POST" id="formSaldoAwal">
    @csrf
    <input type="hidden" name="year" value="{{ $selectedYear }}">
    
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="10%">KODE</th>
                            <th width="30%">NAMA AKUN</th>
                            <th width="20%" class="text-center text-muted"><small>SALDO AKHIR TAHUN LALU (Saran)</small></th>
                            <th width="20%">DEBIT (Rp)</th>
                            <th width="20%">KREDIT (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $acc)
                            <tr>
                                <td class="fw-bold">{{ $acc->code }}</td>
                                <td>{{ $acc->name }}</td>
                                <td class="text-center text-muted">
                                    {{ number_format($suggestedBalances[$acc->id] ?? 0, 0, ',', '.') }}
                                    <br><small>({{ $acc->normal_balance == 'debit' ? 'D' : 'K' }})</small>
                                </td>
                                <td>
                                    <input type="text" 
                                           name="balances[{{ $acc->id }}][debit]" 
                                           class="form-control form-control-sm format-uang debit-input" 
                                           value="{{ number_format($openingBalances[$acc->id]['debit'] ?? 0, 0, ',', '.') }}"
                                           placeholder="0">
                                </td>
                                <td>
                                    <input type="text" 
                                           name="balances[{{ $acc->id }}][credit]" 
                                           class="form-control form-control-sm format-uang credit-input" 
                                           value="{{ number_format($openingBalances[$acc->id]['credit'] ?? 0, 0, ',', '.') }}"
                                           placeholder="0">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-end text-uppercase">Total Balance</td>
                            <td class="text-success"><span id="totalDebitDisplay">Rp 0</span></td>
                            <td class="text-danger"><span id="totalCreditDisplay">Rp 0</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3">
            <div id="balanceStatus" class="fw-bold">
                <!-- Status balance akan muncul di sini via JS -->
            </div>
            <button type="submit" id="btnSave" class="btn btn-primary px-5 fw-bold shadow-sm">
                <i class="fa-solid fa-save me-2"></i> Simpan Saldo Awal {{ $selectedYear }}
            </button>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function formatRupiah(number) {
        return new Intl.NumberFormat('id-ID').format(number);
    }

    function calculateTotals() {
        let totalD = 0;
        let totalC = 0;

        document.querySelectorAll('.debit-input').forEach(inp => {
            let val = inp.value.replace(/[^0-9]/g, '');
            if(val) totalD += parseInt(val, 10);
        });

        document.querySelectorAll('.credit-input').forEach(inp => {
            let val = inp.value.replace(/[^0-9]/g, '');
            if(val) totalC += parseInt(val, 10);
        });

        document.getElementById('totalDebitDisplay').innerText = 'Rp ' + formatRupiah(totalD);
        document.getElementById('totalCreditDisplay').innerText = 'Rp ' + formatRupiah(totalC);

        const statusDiv = document.getElementById('balanceStatus');
        const btnSave = document.getElementById('btnSave');

        if (totalD === totalC) {
            if (totalD > 0) {
                statusDiv.innerHTML = '<span class="text-success"><i class="fa-solid fa-check-circle me-1"></i> Balance / Seimbang</span>';
                btnSave.disabled = false;
            } else {
                statusDiv.innerHTML = '<span class="text-muted"><i class="fa-solid fa-info-circle me-1"></i> Input saldo untuk memulai</span>';
                btnSave.disabled = true;
            }
        } else {
            let diff = Math.abs(totalD - totalC);
            statusDiv.innerHTML = `<span class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> Tidak Seimbang (Selisih: Rp ${formatRupiah(diff)})</span>`;
            btnSave.disabled = true;
        }
    }

    // Attach input listeners
    document.querySelectorAll('.format-uang').forEach(input => {
        input.addEventListener('input', function() {
            let val = this.value.replace(/[^0-9]/g, '');
            if (val) {
                this.value = parseInt(val, 10).toLocaleString('id-ID');
            } else {
                this.value = '';
            }
            calculateTotals();
        });
    });

    // Initial calculation
    calculateTotals();
});
</script>
@endsection
