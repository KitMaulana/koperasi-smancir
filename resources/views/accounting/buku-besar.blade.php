@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Buku Besar Utama</h4>
    <div class="d-flex gap-2">
        <a href="#" data-bs-toggle="modal" data-bs-target="#modalExportSemuaBukuBesar" class="btn btn-outline-danger fw-bold"><i class="fa-solid fa-file-zipper"></i> Export Semua Akun (ZIP)</a>
        @if($selectedAccount)
        <a href="{{ route('accounting.buku_besar.export', ['format' => 'pdf', 'account_id' => request('account_id'), 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="btn btn-outline-danger fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a href="{{ route('accounting.buku_besar.export', ['format' => 'excel', 'account_id' => request('account_id'), 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="btn btn-outline-success fw-bold"><i class="fa-solid fa-file-excel"></i> Excel</a>
        @endif
    </div>
</div>

{{-- Modal Export Semua Akun Buku Besar --}}
<div class="modal fade" id="modalExportSemuaBukuBesar" tabindex="-1" aria-labelledby="modalExportSemuaBukuBesarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background: linear-gradient(135deg, #0A3D73 0%, #1565C0 100%);">
                <h5 class="modal-title text-white fw-bold" id="modalExportSemuaBukuBesarLabel">
                    <i class="fa-solid fa-file-zipper me-2"></i>Export Buku Besar Utama — Semua Akun
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formExportSemuaBukuBesar" action="{{ route('accounting.buku_besar.export_all') }}" method="GET">
                <div class="modal-body">
                    <div class="alert alert-info py-2 mb-3" style="font-size: 12px;">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Sistem akan menghasilkan <strong>1 file PDF per akun akuntansi</strong>, kemudian mengumpulkannya dalam <strong>1 file ZIP</strong> untuk di-download.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold" style="font-size: 13px;">Periode Mulai</label>
                            <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                            <small class="text-muted">Kosongkan untuk dari awal</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold" style="font-size: 13px;">Periode Akhir</label>
                            <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                            <small class="text-muted">Kosongkan untuk sampai sekarang</small>
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded-3 bg-light" style="font-size: 12px;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="fa-solid fa-list-check text-primary"></i>
                            <strong>Total Akun: {{ \App\Models\AccountingAccount::count() }} akun</strong>
                        </div>
                        <div class="text-muted">
                            <i class="fa-solid fa-clock me-1"></i> Proses mungkin memakan waktu beberapa saat tergantung jumlah akun dan transaksi.
                        </div>
                    </div>

                    <div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="errorExportBukuBesar" style="font-size: 12px;"></div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-bold" id="btnExportSubmitBukuBesar">
                        <i class="fa-solid fa-download me-1"></i> Download ZIP
                    </button>
                </div>
            </form>
        </div>
    </div>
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const formExport = document.getElementById('formExportSemuaBukuBesar');
        const btnExport = document.getElementById('btnExportSubmitBukuBesar');
        const modalEl = document.getElementById('modalExportSemuaBukuBesar');
        const errorBox = document.getElementById('errorExportBukuBesar');

        if (!formExport || !btnExport) return;

        const labelAwal = btnExport.innerHTML;
        let controller = null;

        const tampilProses = function(teks) {
            btnExport.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> ' + teks;
        };

        // Menutup modal membatalkan proses yang sedang berjalan.
        modalEl.addEventListener('hidden.bs.modal', function() {
            if (controller) controller.abort();
        });

        formExport.addEventListener('submit', async function(e) {
            e.preventDefault();
            if (controller) return;

            controller = new AbortController();
            btnExport.disabled = true;
            errorBox.classList.add('d-none');
            tampilProses('Memproses... Mohon tunggu');

            const params = new URLSearchParams(new FormData(formExport));

            try {
                let offset = 0;
                let total = 1;

                // PDF dibuat bertahap agar tidak ada request yang melewati batas waktu server.
                while (offset < total) {
                    params.set('offset', offset);
                    const res = await fetch(formExport.action + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json' },
                        signal: controller.signal
                    });
                    if (!res.ok) throw new Error('Server membalas kode ' + res.status);

                    const data = await res.json();
                    params.set('job', data.job);
                    offset = data.next;
                    total = data.total;
                    tampilProses('Memproses akun ' + offset + ' dari ' + total);
                }

                params.delete('offset');
                params.set('download', 1);
                window.location.href = formExport.action + '?' + params.toString();

                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            } catch (err) {
                if (err.name !== 'AbortError') {
                    errorBox.textContent = 'Export gagal: ' + err.message + '. Muat ulang halaman lalu coba lagi.';
                    errorBox.classList.remove('d-none');
                }
            } finally {
                controller = null;
                btnExport.disabled = false;
                btnExport.innerHTML = labelAwal;
            }
        });
    });
</script>
@endpush
