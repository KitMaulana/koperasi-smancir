@extends('layouts.app')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0 fw-bold" style="color: var(--smancir-blue);">Jurnal Umum</h4>
        <div>
            <a href="{{ route('accounting.jurnal.export', ['format' => 'pdf', 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}"
                class="btn btn-outline-danger fw-bold"><i class="fa-solid fa-file-pdf"></i> PDF</a>
            <a href="{{ route('accounting.jurnal.export', ['format' => 'excel', 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}"
                class="btn btn-outline-success fw-bold ms-2"><i class="fa-solid fa-file-excel"></i> Excel</a>
            <button type="button" class="btn btn-primary fw-bold ms-2" data-bs-toggle="modal"
                data-bs-target="#modalJurnal"><i class="fa-solid fa-plus me-1"></i> Jurnal Baru (Manual)</button>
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
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('accounting.jurnal') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" style="font-size:13px; font-weight:600;">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" style="font-size:13px; font-weight:600;">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary fw-bold px-4"><i class="fa-solid fa-filter"></i>
                        Filter</button>
                    @if(request('start_date') || request('end_date'))
                        <a href="{{ route('accounting.jurnal') }}" class="btn btn-light ms-2"><i class="fa-solid fa-times"></i>
                            Reset</a>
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
                            <th width="10%">TANGGAL</th>
                            <th width="12%">REF</th>
                            <th width="30%">KETERANGAN / NAMA AKUN</th>
                            <th width="10%">REF AKUN</th>
                            <th width="12%">DEBIT (Rp)</th>
                            <th width="12%">KREDIT (Rp)</th>
                            <th width="14%">AKSI</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 13px;">
                        @forelse($journals as $journal)
                            @foreach($journal->details as $index => $detail)
                                <tr>
                                    @if($index == 0)
                                        <td rowspan="{{ $journal->details->count() }}" class="text-center align-top fw-bold">
                                            {{ date('d-m-Y', strtotime($journal->transaction_date)) }}
                                        </td>
                                        <td rowspan="{{ $journal->details->count() }}" class="text-center align-top text-muted">
                                            {{ $journal->reference_code }}
                                        </td>
                                    @endif
                                    <td>
                                        @if($detail->debit > 0)
                                            <div class="fw-bold">{{ $detail->account->name }}</div>
                                        @else
                                            <div class="ps-4">{{ $detail->account->name }}</div>
                                        @endif

                                        @if($index == 0)
                                            <div class="text-muted mt-1" style="font-size: 11px; font-style: italic;">
                                                ({{ $journal->description }})
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $detail->account->code }}</td>
                                    <td class="text-end text-success fw-bold">
                                        {{ $detail->debit > 0 ? number_format($detail->debit, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="text-end text-danger fw-bold">
                                        {{ $detail->credit > 0 ? number_format($detail->credit, 0, ',', '.') : '-' }}
                                    </td>
                                    @if($index == 0)
                                        <td rowspan="{{ $journal->details->count() }}" class="text-center align-middle">
                                            @if($journal->source_model == 'Manual')
                                                <div class="d-flex justify-content-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                                                        data-journal="{{ json_encode($journal->load('details.account')) }}"
                                                        title="Edit Jurnal">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <form action="{{ route('accounting.jurnal.delete', $journal->id) }}" method="POST"
                                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus jurnal ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Jurnal">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-muted border" style="font-size: 10px;">Otomatis</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">Tidak ada data jurnal pada periode tersebut.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light text-center" style="font-size: 13px; border-top: 2px solid #dee2e6;">
                        <tr>
                            <td colspan="4" class="text-end fw-bold align-middle py-3">TOTAL (PERIODE TERPILIH)</td>
                            <td class="text-end fw-bold text-success align-middle" style="font-size: 14px;">Rp
                                {{ number_format($totalDebit, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-danger align-middle" style="font-size: 14px;">Rp
                                {{ number_format($totalCredit, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @if($journals->hasPages())
            <div class="card-footer bg-white border-top-0 pt-3">
                {{ $journals->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
    </div>

    <!-- Modal Jurnal -->
    <div class="modal fade" id="modalJurnal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form action="{{ route('accounting.jurnal.store') }}" method="POST" id="formJurnal">
                @csrf
                <div class="modal-content" style="border-radius: 12px;">
                    <div class="modal-header border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold">Input Jurnal Manual</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:14px; font-weight:600;">Tanggal</label>
                                <input type="date" name="transaction_date" class="form-control" value="{{ date('Y-m-d') }}"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" style="font-size:14px; font-weight:600;">Keterangan /
                                    Deskripsi</label>
                                <input type="text" name="description" class="form-control"
                                    placeholder="Misal: Saldo Awal Tanah, Pembelian ATK" required>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered mb-2">
                                <thead class="table-light text-center" style="font-size:13px;">
                                    <tr>
                                        <th width="45%">AKUN (COA)</th>
                                        <th width="25%">DEBIT (Rp)</th>
                                        <th width="25%">KREDIT (Rp)</th>
                                        <th width="5%"></th>
                                    </tr>
                                </thead>
                                <tbody id="jurnalBody">
                                    <!-- Baris Pertama -->
                                    <tr>
                                        <td>
                                            <select name="accounts[0][account_id]"
                                                class="form-select form-select-sm account-select" required>
                                                <option value="">-- Pilih Akun --</option>
                                                @foreach($accounts as $acc)
                                                    <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input type="text" name="accounts[0][debit]"
                                                class="form-control form-control-sm format-uang debit-input"
                                                placeholder="0"></td>
                                        <td><input type="text" name="accounts[0][credit]"
                                                class="form-control form-control-sm format-uang credit-input"
                                                placeholder="0"></td>
                                        <td class="text-center align-middle">
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-row"
                                                style="padding: 2px 6px;"><i class="fa fa-times"></i></button>
                                        </td>
                                    </tr>
                                    <!-- Baris Kedua -->
                                    <tr>
                                        <td>
                                            <select name="accounts[1][account_id]"
                                                class="form-select form-select-sm account-select" required>
                                                <option value="">-- Pilih Akun --</option>
                                                @foreach($accounts as $acc)
                                                    <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input type="text" name="accounts[1][debit]"
                                                class="form-control form-control-sm format-uang debit-input"
                                                placeholder="0"></td>
                                        <td><input type="text" name="accounts[1][credit]"
                                                class="form-control form-control-sm format-uang credit-input"
                                                placeholder="0"></td>
                                        <td class="text-center align-middle">
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-row"
                                                style="padding: 2px 6px;"><i class="fa fa-times"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td class="text-end fw-bold align-middle">TOTAL BALANCE</td>
                                        <td class="fw-bold text-success align-middle"><span id="totDebit">Rp 0</span></td>
                                        <td class="fw-bold text-danger align-middle"><span id="totCredit">Rp 0</span></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <button type="button" class="btn btn-sm btn-light border fw-bold mb-3" id="addRowBtn"><i
                                class="fa-solid fa-plus me-1"></i> Tambah Baris Baru</button>

                        <div class="alert alert-warning py-2 mb-2" style="font-size: 13px; display: none;"
                            id="balanceAlert">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> Total Debit dan Kredit belum seimbang!
                        </div>

                        <div class="d-flex justify-content-end mt-2 border-top pt-3">
                            <button type="submit" class="btn btn-primary px-4 fw-bold" id="btnSubmitJurnal" disabled>Simpan
                                Jurnal</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let rowIndex = 2;
            const tbody = document.getElementById('jurnalBody');
            const addBtn = document.getElementById('addRowBtn');
            const modalJurnal = document.getElementById('modalJurnal');
            const formJurnal = document.getElementById('formJurnal');
            const modalTitle = modalJurnal.querySelector('.modal-title');
            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'PUT';

            let accountsOptionsHtml = document.querySelector('.account-select').innerHTML;

            function formatRupiah(number) {
                return new Intl.NumberFormat('id-ID').format(number);
            }

            function calculateTotal() {
                let totalD = 0;
                let totalC = 0;
                document.querySelectorAll('.debit-input').forEach(inp => {
                    let val = inp.value.replace(/[^0-9]/g, '');
                    if (val) totalD += parseInt(val, 10);
                });
                document.querySelectorAll('.credit-input').forEach(inp => {
                    let val = inp.value.replace(/[^0-9]/g, '');
                    if (val) totalC += parseInt(val, 10);
                });

                document.getElementById('totDebit').innerText = 'Rp ' + formatRupiah(totalD);
                document.getElementById('totCredit').innerText = 'Rp ' + formatRupiah(totalC);

                const btnSubmit = document.getElementById('btnSubmitJurnal');
                const alertBox = document.getElementById('balanceAlert');

                if (totalD === totalC && totalD > 0) {
                    btnSubmit.disabled = false;
                    alertBox.style.display = 'none';
                } else {
                    btnSubmit.disabled = true;
                    alertBox.style.display = 'block';
                }
            }

            function attachEventsToRow(row) {
                const d_input = row.querySelector('.debit-input');
                const c_input = row.querySelector('.credit-input');

                [d_input, c_input].forEach(inp => {
                    inp.addEventListener('input', function () {
                        let val = this.value.replace(/[^0-9]/g, '');
                        if (val) {
                            this.value = parseInt(val, 10).toLocaleString('id-ID');
                        } else {
                            this.value = '';
                        }
                        calculateTotal();
                    });
                });

                const remBtn = row.querySelector('.remove-row');
                remBtn.addEventListener('click', function () {
                    if (tbody.children.length > 2) {
                        row.remove();
                        calculateTotal();
                    } else {
                        alert('Minimal harus ada 2 baris transaksi!');
                    }
                });
            }

            document.querySelectorAll('#jurnalBody tr').forEach(row => attachEventsToRow(row));

            addBtn.addEventListener('click', function () {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                <td>
                    <select name="accounts[${rowIndex}][account_id]" class="form-select form-select-sm account-select" required>
                        ${accountsOptionsHtml}
                    </select>
                </td>
                <td><input type="text" name="accounts[${rowIndex}][debit]" class="form-control form-control-sm format-uang debit-input" placeholder="0"></td>
                <td><input type="text" name="accounts[${rowIndex}][credit]" class="form-control form-control-sm format-uang credit-input" placeholder="0"></td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-row" style="padding: 2px 6px;"><i class="fa fa-times"></i></button>
                </td>
            `;
                tbody.appendChild(tr);
                attachEventsToRow(tr);
                rowIndex++;
            });

            // Edit Functionality
            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function () {
                    const journal = JSON.parse(this.getAttribute('data-journal'));

                    // Reset modal for Edit
                    modalTitle.innerText = 'Edit Jurnal Manual (' + journal.reference_code + ')';
                    formJurnal.action = "{{ url('accounting/jurnal') }}/" + journal.id;

                    if (!formJurnal.querySelector('input[name="_method"]')) {
                        formJurnal.appendChild(methodInput);
                    }

                    modalJurnal.querySelector('input[name="transaction_date"]').value = journal.transaction_date;
                    modalJurnal.querySelector('input[name="description"]').value = journal.description;

                    // Clear rows and populate
                    tbody.innerHTML = '';
                    journal.details.forEach((det, idx) => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                        <td>
                            <select name="accounts[${idx}][account_id]" class="form-select form-select-sm account-select" required>
                                ${accountsOptionsHtml}
                            </select>
                        </td>
                        <td><input type="text" name="accounts[${idx}][debit]" class="form-control form-control-sm format-uang debit-input" value="${det.debit > 0 ? formatRupiah(det.debit) : ''}" placeholder="0"></td>
                        <td><input type="text" name="accounts[${idx}][credit]" class="form-control form-control-sm format-uang credit-input" value="${det.credit > 0 ? formatRupiah(det.credit) : ''}" placeholder="0"></td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-row" style="padding: 2px 6px;"><i class="fa fa-times"></i></button>
                        </td>
                    `;
                        tbody.appendChild(tr);
                        tr.querySelector('.account-select').value = det.accounting_account_id;
                        attachEventsToRow(tr);
                    });

                    rowIndex = journal.details.length;
                    calculateTotal();

                    const bootstrapModal = new bootstrap.Modal(modalJurnal);
                    bootstrapModal.show();
                });
            });

            // Reset modal when opened via "Jurnal Baru"
            document.querySelector('[data-bs-target="#modalJurnal"]').addEventListener('click', function () {
                modalTitle.innerText = 'Input Jurnal Manual';
                formJurnal.action = "{{ route('accounting.jurnal.store') }}";
                if (formJurnal.querySelector('input[name="_method"]')) {
                    formJurnal.querySelector('input[name="_method"]').remove();
                }
                formJurnal.reset();

                // Restore default 2 rows
                tbody.innerHTML = `
                <tr>
                    <td><select name="accounts[0][account_id]" class="form-select form-select-sm account-select" required>${accountsOptionsHtml}</select></td>
                    <td><input type="text" name="accounts[0][debit]" class="form-control form-control-sm format-uang debit-input" placeholder="0"></td>
                    <td><input type="text" name="accounts[0][credit]" class="form-control form-control-sm format-uang credit-input" placeholder="0"></td>
                    <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-row" style="padding: 2px 6px;"><i class="fa fa-times"></i></button></td>
                </tr>
                <tr>
                    <td><select name="accounts[1][account_id]" class="form-select form-select-sm account-select" required>${accountsOptionsHtml}</select></td>
                    <td><input type="text" name="accounts[1][debit]" class="form-control form-control-sm format-uang debit-input" placeholder="0"></td>
                    <td><input type="text" name="accounts[1][credit]" class="form-control form-control-sm format-uang credit-input" placeholder="0"></td>
                    <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-row" style="padding: 2px 6px;"><i class="fa fa-times"></i></button></td>
                </tr>
            `;
                document.querySelectorAll('#jurnalBody tr').forEach(row => attachEventsToRow(row));
                rowIndex = 2;
                calculateTotal();
            });
        });
    </script>
@endsection