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
@if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('warning') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Status Saldo Awal yang tersimpan --}}
@if($openingStatus)
    @if(round($openingStatus['total_debit'], 2) != round($openingStatus['total_credit'], 2))
        <div class="alert alert-danger" role="alert">
            <i class="fa-solid fa-scale-unbalanced me-1"></i>
            <strong>Saldo Awal {{ $selectedYear }} yang tersimpan tidak seimbang.</strong>
            Total Debit Rp {{ number_format($openingStatus['total_debit'], 0, ',', '.') }} ≠ Total Kredit Rp {{ number_format($openingStatus['total_credit'], 0, ',', '.') }}.
        </div>
    @endif
    @if($openingStatus['partial'])
        <div class="alert alert-warning" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            <strong>Saldo Awal hanya diisi untuk {{ $openingStatus['filled'] }} dari {{ $openingStatus['accounts'] }} akun.</strong>
            Akun lain masih memakai akumulasi transaksi tahun-tahun sebelumnya, sehingga Neraca bisa tidak seimbang.
            Centang <em>Override penuh</em> di bawah bila semua akun yang tidak diisi seharusnya bersaldo awal 0.
        </div>
    @endif
    @if($openingStatus['neraca_gap'] != 0)
        <div class="alert alert-warning" role="alert">
            <i class="fa-solid fa-calculator me-1"></i>
            Dengan Saldo Awal saat ini, <strong>Neraca {{ $selectedYear }} selisih Rp {{ number_format(abs($openingStatus['neraca_gap']), 0, ',', '.') }}</strong>.
        </div>
    @elseif($openingStatus['full_override'])
        <div class="alert alert-success" role="alert">
            <i class="fa-solid fa-check-circle me-1"></i> Override penuh aktif dan Neraca {{ $selectedYear }} seimbang.
        </div>
    @endif
@endif

<div class="alert alert-info d-flex align-items-center" role="alert">
    <i class="fa-solid fa-circle-info me-3 fs-4"></i>
    <div>
        <strong>Informasi:</strong> Halaman ini digunakan untuk menginput atau mengedit saldo awal akun di awal tahun {{ $selectedYear }}. 
        Akun yang diisi memakai angka ini sebagai saldo awal dan <strong>mengabaikan</strong> akumulasi tahun-tahun sebelumnya.
        Akun yang <strong>tidak diisi</strong> tetap memakai akumulasi tahun lalu, kecuali opsi <em>Override penuh</em> dicentang.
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
        <div class="card-footer bg-white py-3">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="full_override" value="1" id="fullOverride" {{ ($openingStatus['full_override'] ?? false) ? 'checked' : '' }}>
                <label class="form-check-label fw-semibold" for="fullOverride">
                    Override penuh: semua akun yang tidak diisi dianggap saldo awal 0
                </label>
                <div class="form-text">Aktifkan bila Saldo Awal {{ $selectedYear }} disalin dari laporan (mis. buku RAT) dan transaksi sebelum {{ $selectedYear }} di sistem tidak boleh terbawa lagi, termasuk Pendapatan & Beban tahun lalu.</div>
            </div>
            <div id="partialWarning" class="text-warning small fw-semibold mb-2" style="display:none"></div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3 border-top-0 pt-0">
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
        const fullOverride = document.getElementById('fullOverride').checked;

        // Peringatan: hanya sebagian akun diisi tanpa override penuh.
        let filled = 0;
        const rows = document.querySelectorAll('#formSaldoAwal tbody tr');
        rows.forEach(tr => {
            const d = (tr.querySelector('.debit-input')?.value || '').replace(/[^0-9]/g, '');
            const c = (tr.querySelector('.credit-input')?.value || '').replace(/[^0-9]/g, '');
            if ((d && parseInt(d, 10) > 0) || (c && parseInt(c, 10) > 0)) filled++;
        });
        const partialWarning = document.getElementById('partialWarning');
        if (!fullOverride && filled > 0 && filled < rows.length) {
            partialWarning.style.display = '';
            partialWarning.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i> Hanya ' + filled + ' dari ' + rows.length + ' akun diisi. Akun lain tetap memakai akumulasi tahun-tahun sebelumnya. Aktifkan "Override penuh" bila akun lain seharusnya 0.';
        } else {
            partialWarning.style.display = 'none';
        }

        if (totalD === totalC) {
            if (totalD > 0 || fullOverride) {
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

    document.getElementById('fullOverride').addEventListener('change', calculateTotals);

    // Initial calculation
    calculateTotals();
});
</script>
@endsection
