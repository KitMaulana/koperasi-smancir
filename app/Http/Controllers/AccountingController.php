<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;
use App\Models\AccountingAccount;
use App\Exports\ReportExport;
use App\Exports\ComprehensiveFinancialExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class AccountingController extends Controller
{
    public function jurnal(Request $request)
    {
        $baseQuery = AccountingJournal::query();

        if ($request->filled('start_date')) {
            $baseQuery->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $baseQuery->whereDate('transaction_date', '<=', $request->end_date);
        }

        $totals = AccountingJournalDetail::join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
            ->when($request->filled('start_date'), function ($q) use ($request) {
                $q->whereDate('accounting_journals.transaction_date', '>=', $request->start_date);
            })
            ->when($request->filled('end_date'), function ($q) use ($request) {
                $q->whereDate('accounting_journals.transaction_date', '<=', $request->end_date);
            })
            ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->first();

        $totalDebit = $totals->total_debit ?? 0;
        $totalCredit = $totals->total_credit ?? 0;

        $query = $baseQuery->with([
            'details.account',
            'details' => function ($q) {
                $q->orderBy('debit', 'desc'); // Show debits first in each journal entry
            }
        ]);

        $journals = $query->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(20)->appends($request->query());

        $accounts = AccountingAccount::orderBy('code', 'asc')->get();

        return view('accounting.jurnal', compact('journals', 'accounts', 'totalDebit', 'totalCredit'));
    }

    public function storeJurnal(Request $request)
    {
        $request->validate([
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:500',
            'accounts' => 'required|array|min:2',
            'accounts.*.account_id' => 'required|exists:accounting_accounts,id',
            'accounts.*.debit' => 'nullable',
            'accounts.*.credit' => 'nullable',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->transaction_date)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $totalDebit = 0;
        $totalCredit = 0;
        $validAccounts = [];

        foreach ($request->accounts as $acc) {
            // Remove Rp and dots from input
            $debitStr = preg_replace('/[^0-9]/', '', $acc['debit'] ?? '0');
            $creditStr = preg_replace('/[^0-9]/', '', $acc['credit'] ?? '0');

            $debit = floatval($debitStr ?: 0);
            $credit = floatval($creditStr ?: 0);

            if ($debit == 0 && $credit == 0)
                continue;

            $totalDebit += $debit;
            $totalCredit += $credit;

            $validAccounts[] = [
                'accounting_account_id' => $acc['account_id'],
                'debit' => $debit,
                'credit' => $credit
            ];
        }

        if (count($validAccounts) < 2) {
            return back()->with('error', 'Minimal harus ada 2 baris transaksi yang terisi.');
        }

        if ($totalDebit !== $totalCredit) {
            return back()->with('error', 'Total Debit (Rp ' . number_format($totalDebit, 0, ',', '.') . ') dan Kredit (Rp ' . number_format($totalCredit, 0, ',', '.') . ') tidak seimbang/Balance!');
        }

        // Generate Reference Code
        $prefix = 'JU';
        $lastJournal = AccountingJournal::where('reference_code', 'like', $prefix . '%')->orderBy('id', 'desc')->first();
        if (!$lastJournal) {
            $ref = $prefix . '-0001';
        } else {
            $lastNumber = intval(substr($lastJournal->reference_code, strlen($prefix) + 1));
            $ref = $prefix . '-' . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        }

        $journal = AccountingJournal::create([
            'transaction_date' => $request->transaction_date,
            'reference_code' => $ref,
            'description' => $request->description,
            'source_model' => 'Manual',
            'source_id' => null,
            'anggota_id' => null,
        ]);

        foreach ($validAccounts as $va) {
            $journal->details()->create($va);
        }

        return back()->with('success', 'Jurnal Umum berhasil ditambahkan secara manual.');
    }

    public function updateJurnal(Request $request, $id)
    {
        $request->validate([
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:500',
            'accounts' => 'required|array|min:2',
            'accounts.*.account_id' => 'required|exists:accounting_accounts,id',
            'accounts.*.debit' => 'nullable',
            'accounts.*.credit' => 'nullable',
        ]);

        $journal = AccountingJournal::findOrFail($id);

        if ($journal->source_model !== 'Manual') {
            return back()->with('error', 'Gagal: Jurnal otomatis tidak dapat diedit melalui menu ini.');
        }

        if (\App\Models\AccountingPeriod::isClosed($request->transaction_date) || \App\Models\AccountingPeriod::isClosed($journal->transaction_date)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $totalDebit = 0;
        $totalCredit = 0;
        $validAccounts = [];

        foreach ($request->accounts as $acc) {
            $debitStr = preg_replace('/[^0-9]/', '', $acc['debit'] ?? '0');
            $creditStr = preg_replace('/[^0-9]/', '', $acc['credit'] ?? '0');

            $debit = floatval($debitStr ?: 0);
            $credit = floatval($creditStr ?: 0);

            if ($debit == 0 && $credit == 0)
                continue;

            $totalDebit += $debit;
            $totalCredit += $credit;

            $validAccounts[] = [
                'accounting_account_id' => $acc['account_id'],
                'debit' => $debit,
                'credit' => $credit
            ];
        }

        if (count($validAccounts) < 2) {
            return back()->with('error', 'Minimal harus ada 2 baris transaksi yang terisi.');
        }

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            return back()->with('error', 'Total Debit (Rp ' . number_format($totalDebit, 0, ',', '.') . ') dan Kredit (Rp ' . number_format($totalCredit, 0, ',', '.') . ') tidak seimbang/Balance!');
        }

        \DB::transaction(function () use ($journal, $request, $validAccounts) {
            $journal->update([
                'transaction_date' => $request->transaction_date,
                'description' => $request->description,
            ]);

            $journal->details()->delete();

            foreach ($validAccounts as $va) {
                $journal->details()->create($va);
            }
        });

        return back()->with('success', 'Jurnal Umum berhasil diperbarui.');
    }

    public function destroyJurnal($id)
    {
        $journal = AccountingJournal::findOrFail($id);

        if ($journal->source_model !== 'Manual') {
            return back()->with('error', 'Gagal: Jurnal otomatis tidak dapat dihapus melalui menu ini.');
        }

        if (\App\Models\AccountingPeriod::isClosed($journal->transaction_date)) {
            return back()->with('error', 'Gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($journal) {
            $journal->details()->delete();
            $journal->delete();
        });

        return back()->with('success', 'Jurnal Umum berhasil dihapus.');
    }

    public function bukuBesar(Request $request)
    {
        $accounts = AccountingAccount::orderBy('code', 'asc')->get();
        $selectedAccount = null;
        $details = null;
        $openingBalance = 0;

        if ($request->filled('account_id')) {
            $selectedAccount = AccountingAccount::find($request->account_id);

            if ($selectedAccount) {
                // Fetch details for the selected account
                $query = AccountingJournalDetail::with('journal')
                    ->where('accounting_account_id', $selectedAccount->id)
                    ->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
                    ->select('accounting_journal_details.*', 'accounting_journals.transaction_date')
                    ->orderBy('accounting_journals.transaction_date', 'asc')
                    ->orderBy('accounting_journal_details.id', 'asc');

                if ($request->filled('start_date')) {
                    $query->whereDate('accounting_journals.transaction_date', '>=', $request->start_date);
                    // TODO calculate opening balance prior to start_date
                }
                if ($request->filled('end_date')) {
                    $query->whereDate('accounting_journals.transaction_date', '<=', $request->end_date);
                }

                $details = $query->get();
            }
        }

        return view('accounting.buku-besar', compact('accounts', 'selectedAccount', 'details', 'openingBalance'));
    }

    public function neracaLajur(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        $maxDate = $selectedMonth ? \Carbon\Carbon::create($selectedYear, $selectedMonth)->endOfMonth()->toDateString() : ($selectedYear . '-12-31');

        $accounts = AccountingAccount::with([
            'journalDetails' => function ($q) use ($maxDate) {
                $q->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id');
                $q->whereDate('accounting_journals.transaction_date', '<=', $maxDate);
                $q->where('accounting_journals.source_model', '!=', 'Closing');
            }
        ])->orderBy('code', 'asc')->get();

        $worksheet = [];

        $totals = [
            'ns_d' => 0,
            'ns_k' => 0,
            'ajp_d' => 0,
            'ajp_k' => 0,
            'nsd_d' => 0,
            'nsd_k' => 0,
            'lr_d' => 0,
            'lr_k' => 0,
            'nrc_d' => 0,
            'nrc_k' => 0,
        ];

        foreach ($accounts as $acc) {
            $sumDebit = $acc->journalDetails->sum('debit');
            $sumKredit = $acc->journalDetails->sum('credit');

            $saldoD = 0;
            $saldoK = 0;

            if ($acc->normal_balance == 'debit') {
                $saldo = $sumDebit - $sumKredit;
                if ($saldo > 0)
                    $saldoD = $saldo;
                else if ($saldo < 0)
                    $saldoK = abs($saldo);
            } else {
                $saldo = $sumKredit - $sumDebit;
                if ($saldo > 0)
                    $saldoK = $saldo;
                else if ($saldo < 0)
                    $saldoD = abs($saldo);
            }

            if ($saldoD == 0 && $saldoK == 0)
                continue;

            $row = [
                'code' => $acc->code,
                'name' => $acc->name,
                'ns_d' => $saldoD,
                'ns_k' => $saldoK,
                'ajp_d' => 0,
                'ajp_k' => 0,
                'nsd_d' => $saldoD,
                'nsd_k' => $saldoK,
                'lr_d' => 0,
                'lr_k' => 0,
                'nrc_d' => 0,
                'nrc_k' => 0,
            ];

            if ($acc->type == 'Pendapatan' || $acc->type == 'Beban') {
                $row['lr_d'] = $saldoD;
                $row['lr_k'] = $saldoK;
            } else {
                $row['nrc_d'] = $saldoD;
                $row['nrc_k'] = $saldoK;
            }

            $totals['ns_d'] += $row['ns_d'];
            $totals['ns_k'] += $row['ns_k'];
            $totals['ajp_d'] += $row['ajp_d'];
            $totals['ajp_k'] += $row['ajp_k'];
            $totals['nsd_d'] += $row['nsd_d'];
            $totals['nsd_k'] += $row['nsd_k'];
            $totals['lr_d'] += $row['lr_d'];
            $totals['lr_k'] += $row['lr_k'];
            $totals['nrc_d'] += $row['nrc_d'];
            $totals['nrc_k'] += $row['nrc_k'];

            $worksheet[] = $row;
        }

        $shu_d = 0;
        $shu_k = 0;
        $shu = $totals['lr_k'] - $totals['lr_d'];
        if ($shu > 0) {
            $shu_d = $shu;
            $totals['nrc_k'] += $shu;
        } else {
            $shu_k = abs($shu);
            $totals['nrc_d'] += abs($shu);
        }

        $totals['lr_d'] += $shu_d;
        $totals['lr_k'] += $shu_k;

        return view('accounting.neraca-lajur', compact('worksheet', 'totals', 'shu', 'shu_d', 'shu_k', 'availableYears', 'selectedYear', 'selectedMonth'));
    }

    public function neracaSaldo(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $data = $this->getNeracaSaldoData($startDate, $endDate, $selectedYear, $selectedMonth);
        $data['availableYears'] = $availableYears;

        return view('accounting.neraca-saldo', $data);
    }

    private function getNeracaSaldoData($startDate = null, $endDate = null, $selectedYear = null, $selectedMonth = null)
    {
        if ($startDate && $endDate && $startDate > $endDate) {
            $temp = $startDate;
            $startDate = $endDate;
            $endDate = $temp;
        }

        $accounts = AccountingAccount::with([
            'journalDetails' => function ($q) use ($startDate, $endDate, $selectedYear, $selectedMonth) {
                $q->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id');
                $q->where('accounting_journals.source_model', '!=', 'Closing');

                if ($startDate || $endDate) {
                    if ($startDate) {
                        $q->whereDate('accounting_journals.transaction_date', '>=', $startDate);
                    }
                    if ($endDate) {
                        $q->whereDate('accounting_journals.transaction_date', '<=', $endDate);
                    }
                } else {
                    $maxDate = $selectedMonth 
                        ? \Carbon\Carbon::create($selectedYear, $selectedMonth)->endOfMonth()->toDateString() 
                        : ($selectedYear . '-12-31');
                    $q->whereDate('accounting_journals.transaction_date', '<=', $maxDate);
                }
            }
        ])->orderBy('code', 'asc')->get();

        $accountBalances = [];
        $totalDebit = 0;
        $totalKredit = 0;

        foreach ($accounts as $acc) {
            $sumDebit = $acc->journalDetails->sum('debit');
            $sumKredit = $acc->journalDetails->sum('credit');

            $saldoDebit = 0;
            $saldoKredit = 0;

            if ($acc->normal_balance == 'debit') {
                $saldo = $sumDebit - $sumKredit;
                if ($saldo > 0)
                    $saldoDebit = $saldo;
                else if ($saldo < 0)
                    $saldoKredit = abs($saldo);
            } else {
                $saldo = $sumKredit - $sumDebit;
                if ($saldo > 0)
                    $saldoKredit = $saldo;
                else if ($saldo < 0)
                    $saldoDebit = abs($saldo);
            }

            if ($saldoDebit > 0 || $saldoKredit > 0) {
                $accountBalances[] = [
                    'code' => $acc->code,
                    'name' => $acc->name,
                    'saldo_debit' => $saldoDebit,
                    'saldo_kredit' => $saldoKredit
                ];
                $totalDebit += $saldoDebit;
                $totalKredit += $saldoKredit;
            }
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        if ($startDate || $endDate) {
            if ($startDate && $endDate) {
                if ($startDate == $endDate) {
                    $periodLabel = date('d', strtotime($startDate)) . ' ' . $monthNames[(int)date('m', strtotime($startDate))] . ' ' . date('Y', strtotime($startDate));
                } else {
                    $periodLabel = date('d', strtotime($startDate)) . ' ' . $monthNames[(int)date('m', strtotime($startDate))] . ' ' . date('Y', strtotime($startDate)) 
                        . ' s/d ' . date('d', strtotime($endDate)) . ' ' . $monthNames[(int)date('m', strtotime($endDate))] . ' ' . date('Y', strtotime($endDate));
                }
                $periodStr = $startDate . '_sd_' . $endDate;
            } elseif ($startDate) {
                $periodLabel = 'Mulai ' . date('d', strtotime($startDate)) . ' ' . $monthNames[(int)date('m', strtotime($startDate))] . ' ' . date('Y', strtotime($startDate));
                $periodStr = 'mulai_' . $startDate;
            } else {
                $periodLabel = 'Sampai ' . date('d', strtotime($endDate)) . ' ' . $monthNames[(int)date('m', strtotime($endDate))] . ' ' . date('Y', strtotime($endDate));
                $periodStr = 'sampai_' . $endDate;
            }
        } else {
            if ($selectedMonth && isset($monthNames[$selectedMonth])) {
                $periodLabel = 'Bulan ' . $monthNames[$selectedMonth] . ' ' . $selectedYear;
                $periodStr = $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT);
            } else {
                $periodLabel = 'Tahun ' . $selectedYear;
                $periodStr = (string)$selectedYear;
            }
        }

        return [
            'accountBalances' => $accountBalances,
            'totalDebit' => $totalDebit,
            'totalKredit' => $totalKredit,
            'periodLabel' => $periodLabel,
            'periodStr' => $periodStr,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth
        ];
    }

    public function shu(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);

        $pendapatanAccounts = AccountingAccount::where('type', 'Pendapatan')->get();
        $bebanAccounts = AccountingAccount::where('type', 'Beban')->get();

        $pendapatanBalances = $this->getShuBalances($pendapatanAccounts, $selectedYear, $selectedMonth);
        $bebanBalances = $this->getShuBalances($bebanAccounts, $selectedYear, $selectedMonth);

        $totalPendapatan = collect($pendapatanBalances)->sum('saldo');
        $totalBeban = collect($bebanBalances)->sum('saldo');

        $shu = $totalPendapatan - $totalBeban;

        return view('accounting.shu', compact('pendapatanBalances', 'bebanBalances', 'totalPendapatan', 'totalBeban', 'shu', 'availableYears', 'selectedYear', 'selectedMonth'));
    }

    public function ekuitas(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->get();

        $totalPendapatan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $totalBeban = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        $modalAwal = 0;
        foreach ($ekuitasAccounts as $acc) {
            $openingSum = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)->where('is_opening', true);
                });

            if ($openingSum->exists()) {
                $sumD = $openingSum->sum('debit');
                $sumC = $openingSum->sum('credit');
                $modalAwal += $acc->normal_balance == 'kredit' ? ($sumC - $sumD) : ($sumD - $sumC);
            } else {
                $sumD = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($selectedYear) {
                        $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                    })->sum('debit');
                $sumC = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($selectedYear) {
                        $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                    })->sum('credit');
                $modalAwal += $acc->normal_balance == 'kredit' ? ($sumC - $sumD) : ($sumD - $sumC);
            }
        }

        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, true, $selectedMonth);
        $penambahanModal = collect($ekuitasBalances)->sum('saldo');

        $modalAkhir = $modalAwal + $penambahanModal + $shu;

        return view('accounting.ekuitas', compact('ekuitasBalances', 'modalAwal', 'penambahanModal', 'shu', 'modalAkhir', 'availableYears', 'selectedYear', 'selectedMonth'));
    }

    public function neraca(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);

        $kewajibanAccounts = AccountingAccount::where('type', 'Kewajiban')->orderBy('code')->get();
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->orderBy('code')->get();

        $totalPendapatan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $totalBeban = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        // Group aset
        $asetLancarAccounts = AccountingAccount::where('type', 'Aset Lancar')->orderBy('code')->get();
        $asetTetapAccounts = AccountingAccount::where('type', 'Aset Tetap')->orderBy('code')->get();

        $asetLancarBalances = $this->getBalances($asetLancarAccounts, $selectedYear, false, $selectedMonth);
        $asetTetapBalances = $this->getBalances($asetTetapAccounts, $selectedYear, false, $selectedMonth);
        $kewajibanBalances = $this->getBalances($kewajibanAccounts, $selectedYear, false, $selectedMonth);
        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, false, $selectedMonth);

        $totalAsetLancar = collect($asetLancarBalances)->sum('saldo');
        $totalAsetTetap = collect($asetTetapBalances)->sum('saldo');
        $totalAset = $totalAsetLancar + $totalAsetTetap;
        $totalKewajiban = collect($kewajibanBalances)->sum('saldo');
        $totalEkuitas = collect($ekuitasBalances)->sum('saldo') + $shu;

        return view('accounting.neraca', compact(
            'asetLancarBalances', 'asetTetapBalances', 'kewajibanBalances', 'ekuitasBalances',
            'totalAsetLancar', 'totalAsetTetap', 'totalAset', 'totalKewajiban', 'totalEkuitas',
            'shu', 'availableYears', 'selectedYear', 'selectedMonth'
        ));
    }

    public function closingIndex()
    {
        $periods = \App\Models\AccountingPeriod::orderBy('year', 'desc')->orderBy('month', 'desc')->get();
        return view('accounting.closing', compact('periods'));
    }

    public function closePeriod(Request $request)
    {
        $request->validate([
            'year' => 'required|integer',
            'month' => 'required|integer' // 0 for yearly
        ]);

        $year = $request->year;
        $month = $request->month;

        if ($month == 0) {
            // Annual Closing Logic
            // 1. Calculate SHU for the year
            $pendapatanAccounts = AccountingAccount::where('type', 'Pendapatan')->get();
            $bebanAccounts = AccountingAccount::where('type', 'Beban')->get();

            $totalPendapatan = 0;
            foreach ($pendapatanAccounts as $acc) {
                $sumD = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('debit');
                $sumC = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('credit');
                $totalPendapatan += ($sumC - $sumD); // Pendapatan normal balance is Credit
            }

            $totalBeban = 0;
            foreach ($bebanAccounts as $acc) {
                $sumD = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('debit');
                $sumC = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('credit');
                $totalBeban += ($sumD - $sumC); // Beban normal balance is Debit
            }

            $shu = $totalPendapatan - $totalBeban;

            // 2. Create Closing Journal Entry (JU-CLO)
            $lastJournal = AccountingJournal::where('reference_code', 'like', 'JU-CLO%')->orderBy('id', 'desc')->first();
            if (!$lastJournal) {
                $ref = 'JU-CLO-0001';
            } else {
                $lastNumber = intval(substr($lastJournal->reference_code, 7));
                $ref = 'JU-CLO-' . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            }

            $journal = AccountingJournal::create([
                'transaction_date' => $year . '-12-31',
                'reference_code' => $ref,
                'description' => 'Jurnal Penutup Tahun ' . $year,
                'source_model' => 'Closing',
            ]);

            // Merenolkan Pendapatan (Debit)
            foreach ($pendapatanAccounts as $acc) {
                $sumD = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('debit');
                $sumC = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('credit');
                $balance = $sumC - $sumD;
                if ($balance != 0) {
                    $journal->details()->create([
                        'accounting_account_id' => $acc->id,
                        'debit' => $balance,
                        'credit' => 0
                    ]);
                }
            }

            // Merenolkan Beban (Credit)
            foreach ($bebanAccounts as $acc) {
                $sumD = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('debit');
                $sumC = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year);
                    })->sum('credit');
                $balance = $sumD - $sumC;
                if ($balance != 0) {
                    $journal->details()->create([
                        'accounting_account_id' => $acc->id,
                        'debit' => 0,
                        'credit' => $balance
                    ]);
                }
            }

            // Selisihnya ke Ekuitas (Simpanan Wajib/Sukarela atau Modal)
            // For now, let's put it in a specific Equity account if exists, or just the first Equity one.
            $equityAcc = AccountingAccount::where('code', '3.1.2')->first() ?: AccountingAccount::where('type', 'Ekuitas')->first();
            if ($equityAcc && $shu != 0) {
                $journal->details()->create([
                    'accounting_account_id' => $equityAcc->id,
                    'debit' => 0,
                    'credit' => $shu
                ]);
            }
        }

        \App\Models\AccountingPeriod::updateOrCreate(
            ['year' => $year, 'month' => $month],
            ['is_closed' => true, 'closed_at' => now()]
        );

        return back()->with('success', 'Tutup Buku untuk periode tersebut berhasil dilakukan.');
    }

    public function reopenPeriod($id)
    {
        $period = \App\Models\AccountingPeriod::findOrFail($id);
        $year = $period->year;
        $month = $period->month;

        \DB::transaction(function () use ($period, $year, $month) {
            if ($month == 0) {
                // If yearly, delete the closing journals
                $closingJournals = AccountingJournal::where('source_model', 'Closing')
                    ->whereYear('transaction_date', $year)
                    ->get();
                
                foreach ($closingJournals as $cj) {
                    $cj->details()->delete();
                    $cj->delete();
                }
            }

            $period->delete();
        });

        return back()->with('success', 'Periode akuntansi berhasil dibuka kembali.');
    }

    // Helper methods
    private function getYearFilter(Request $request)
    {
        $years = \App\Models\AccountingJournal::select('transaction_date')
            ->orderBy('transaction_date', 'desc')
            ->get()
            ->map(function ($journal) {
                return date('Y', strtotime($journal->transaction_date));
            })
            ->unique()
            ->values()
            ->toArray();

        if (empty($years))
            $years = [date('Y')];

        $selectedYear = (int) $request->get('year', current($years));
        return [$years, $selectedYear];
    }

    private function getMonthFilter(Request $request)
    {
        $selectedMonth = $request->filled('month') ? (int) $request->month : null;
        return $selectedMonth;
    }

    private function getShuBalances($accounts, $year, $month = null)
    {
        $balances = [];
        foreach ($accounts as $acc) {
            $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($year, $month) {
                    $q->whereYear('transaction_date', $year)
                        ->where('source_model', '!=', 'Closing')
                        ->where('is_opening', false);
                    if ($month) {
                        $q->whereMonth('transaction_date', '<=', $month);
                    }
                })->sum('debit');

            $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($year, $month) {
                    $q->whereYear('transaction_date', $year)
                        ->where('source_model', '!=', 'Closing')
                        ->where('is_opening', false);
                    if ($month) {
                        $q->whereMonth('transaction_date', '<=', $month);
                    }
                })->sum('credit');

            $saldo = $acc->normal_balance == 'debit' ? ($sumDebit - $sumKredit) : ($sumKredit - $sumDebit);

            $balances[] = [
                'name' => $acc->name,
                'saldo' => $saldo
            ];
        }
        return $balances;
    }

    private function getBalances($accounts, $year, $strictYear = false, $month = null)
    {
        $balances = [];
        foreach ($accounts as $acc) {
            if ($strictYear) {
                // Movement within the year (excluding opening balances)
                $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year, $month) {
                        $q->whereYear('transaction_date', $year)->where('is_opening', false);
                        if ($month) {
                            $q->whereMonth('transaction_date', '<=', $month);
                        }
                    })->sum('debit');
                $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year, $month) {
                        $q->whereYear('transaction_date', $year)->where('is_opening', false);
                        if ($month) {
                            $q->whereMonth('transaction_date', '<=', $month);
                        }
                    })->sum('credit');
            } else {
                // Balance at year end (History + manual Opening for that year)
                $openingSum = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year) {
                        $q->whereYear('transaction_date', $year)->where('is_opening', true);
                    });

                if ($openingSum->exists()) {
                    // Start from this year's manual opening + movements in this year
                    $startD = $openingSum->sum('debit');
                    $startK = $openingSum->sum('credit');

                    $moveD = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                        ->whereHas('journal', function ($q) use ($year, $month) {
                            $q->whereYear('transaction_date', $year)->where('is_opening', false);
                            if ($month) {
                                $q->whereMonth('transaction_date', '<=', $month);
                            }
                        })->sum('debit');
                    $moveK = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                        ->whereHas('journal', function ($q) use ($year, $month) {
                            $q->whereYear('transaction_date', $year)->where('is_opening', false);
                            if ($month) {
                                $q->whereMonth('transaction_date', '<=', $month);
                            }
                        })->sum('credit');

                    $sumDebit = $startD + $moveD;
                    $sumKredit = $startK + $moveK;
                } else {
                    // Accumulation from history
                    $maxDate = $month ? \Carbon\Carbon::create($year, $month)->endOfMonth()->toDateString() : ($year . '-12-31');
                    $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                        ->whereHas('journal', function ($q) use ($maxDate) {
                            $q->whereDate('transaction_date', '<=', $maxDate);
                        })->sum('debit');
                    $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                        ->whereHas('journal', function ($q) use ($maxDate) {
                            $q->whereDate('transaction_date', '<=', $maxDate);
                        })->sum('credit');
                }
            }

            $saldo = $acc->normal_balance == 'debit' ? ($sumDebit - $sumKredit) : ($sumKredit - $sumDebit);

            if ($saldo != 0) {
                $balances[] = [
                    'code' => $acc->code,
                    'name' => $acc->name,
                    'saldo' => $saldo
                ];
            }
        }
        return $balances;
    }

    public function saldoAwalIndex(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $accounts = AccountingAccount::orderBy('code')->get();

        // Get existing opening balances for this year
        $openingJournal = AccountingJournal::with('details')
            ->whereYear('transaction_date', $selectedYear)
            ->where('is_opening', true)
            ->first();

        $openingBalances = [];
        if ($openingJournal) {
            foreach ($openingJournal->details as $detail) {
                $openingBalances[$detail->accounting_account_id] = [
                    'debit' => $detail->debit,
                    'credit' => $detail->credit
                ];
            }
        }

        // Also provide "Current Suggested Balance" (Last year closing)
        $suggestedBalances = [];
        foreach ($accounts as $acc) {
            $sumD = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                })->sum('debit');
            $sumK = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                })->sum('credit');

            $saldo = $acc->normal_balance == 'debit' ? ($sumD - $sumK) : ($sumK - $sumD);
            $suggestedBalances[$acc->id] = $saldo;
        }

        return view('accounting.saldo-awal', compact('accounts', 'openingBalances', 'suggestedBalances', 'availableYears', 'selectedYear'));
    }

    public function saldoAwalStore(Request $request)
    {
        $request->validate([
            'year' => 'required|integer',
            'balances' => 'required|array'
        ]);

        $year = $request->year;

        // Date for opening balance is always Jan 1st of that year
        $date = $year . '-01-01';

        if (\App\Models\AccountingPeriod::isClosed($date)) {
            return back()->with('error', 'Gagal: Periode akuntansi tersebut sudah ditutup.');
        }

        $totalDebit = 0;
        $totalCredit = 0;
        $validData = [];

        foreach ($request->balances as $accountId => $data) {
            $debit = floatval(preg_replace('/[^0-9]/', '', $data['debit'] ?? '0'));
            $credit = floatval(preg_replace('/[^0-9]/', '', $data['credit'] ?? '0'));

            if ($debit == 0 && $credit == 0)
                continue;

            $totalDebit += $debit;
            $totalCredit += $credit;

            $validData[] = [
                'accounting_account_id' => $accountId,
                'debit' => $debit,
                'credit' => $credit
            ];
        }

        if ($totalDebit !== $totalCredit) {
            return back()->with('error', 'Total Debit dan Kredit harus seimbang (Balance)! Selisih: ' . number_format(abs($totalDebit - $totalCredit)));
        }

        // Delete existing opening journal for this year if any
        AccountingJournal::whereYear('transaction_date', $year)
            ->where('is_opening', true)
            ->delete();

        if (count($validData) > 0) {
            $journal = AccountingJournal::create([
                'transaction_date' => $date,
                'reference_code' => 'SA-' . $year,
                'description' => 'Saldo Awal Tahun ' . $year,
                'is_opening' => true,
                'source_model' => 'Manual'
            ]);

            foreach ($validData as $d) {
                $journal->details()->create($d);
            }
        }

        return back()->with('success', 'Saldo Awal berhasil diperbarui.');
    }

    public function bukuBesarPembantu(Request $request)
    {
        // Get all guru members
        $guruList = \App\Models\Anggota::where('jenis_anggota', 'guru')
            ->where('status', 'aktif')
            ->orderBy('nama_anggota', 'asc')
            ->get();

        $selectedGuru = null;

        // 5 sub buku besar pembantu
        $entriesSimpananPokok = collect();
        $entriesSimpananWajib = collect();
        $entriesSimpananSukarela = collect();
        $entriesJasa = collect();
        $entriesAngsuranPokok = collect();

        if ($request->filled('anggota_id')) {
            $selectedGuru = \App\Models\Anggota::find($request->anggota_id);

            if ($selectedGuru) {

                // ============================================================
                // 1. SIMPANAN POKOK
                // ============================================================
                $simpananPokokArr = [];
                $spQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                    ->where('jenis_simpanan', 'pokok');
                if ($request->filled('start_date')) {
                    $spQuery->whereDate('waktu_transaksi', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $spQuery->whereDate('waktu_transaksi', '<=', $request->end_date);
                }
                foreach ($spQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
                    $simpananPokokArr[] = [
                        'tanggal' => $s->waktu_transaksi,
                        'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Pokok' : 'Penarikan Simpanan Pokok',
                        'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                        'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                        'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                    ];
                }
                $entriesSimpananPokok = collect($simpananPokokArr);

                // ============================================================
                // 2. SIMPANAN WAJIB
                // ============================================================
                $simpananWajibArr = [];
                $swQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                    ->where('jenis_simpanan', 'wajib');
                if ($request->filled('start_date')) {
                    $swQuery->whereDate('waktu_transaksi', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $swQuery->whereDate('waktu_transaksi', '<=', $request->end_date);
                }
                foreach ($swQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
                    $simpananWajibArr[] = [
                        'tanggal' => $s->waktu_transaksi,
                        'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Wajib' : 'Penarikan Simpanan Wajib',
                        'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                        'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                        'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                    ];
                }
                $entriesSimpananWajib = collect($simpananWajibArr);

                // ============================================================
                // 3. SIMPANAN SUKARELA
                // ============================================================
                $simpananSukarelaArr = [];
                $ssQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                    ->where('jenis_simpanan', 'sukarela');
                if ($request->filled('start_date')) {
                    $ssQuery->whereDate('waktu_transaksi', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $ssQuery->whereDate('waktu_transaksi', '<=', $request->end_date);
                }
                foreach ($ssQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
                    $simpananSukarelaArr[] = [
                        'tanggal' => $s->waktu_transaksi,
                        'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Sukarela' : 'Penarikan Simpanan Sukarela',
                        'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                        'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                        'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                    ];
                }
                $entriesSimpananSukarela = collect($simpananSukarelaArr);

                // ============================================================
                // 4. JASA PINJAMAN (bunga/jasa dari angsuran)
                // ============================================================
                $jasaArr = [];
                $angsuranJasaQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($selectedGuru) {
                    $q->where('anggota_id', $selectedGuru->id);
                })->with('pinjaman');
                if ($request->filled('start_date')) {
                    $angsuranJasaQuery->whereDate('waktu_bayar', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $angsuranJasaQuery->whereDate('waktu_bayar', '<=', $request->end_date);
                }
                foreach ($angsuranJasaQuery->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc')->get() as $a) {
                    if ($a->bunga_jasa > 0) {
                        $jasaArr[] = [
                            'tanggal' => $a->waktu_bayar,
                            'keterangan' => 'Pembayaran Jasa Pinjaman',
                            'ref' => 'AGS-' . str_pad($a->id, 4, '0', STR_PAD_LEFT),
                            'debit' => $a->bunga_jasa,
                            'credit' => 0,
                        ];
                    }
                }
                $entriesJasa = collect($jasaArr);

                // ============================================================
                // 5. ANGSURAN POKOK (pencairan + pembayaran pokok)
                // ============================================================
                $angsuranPokokArr = [];

                // 5a. Pencairan Pinjaman → Kredit (piutang timbul)
                $pinjamanQuery = \App\Models\Pinjaman::where('anggota_id', $selectedGuru->id);
                if ($request->filled('start_date')) {
                    $pinjamanQuery->whereDate('tanggal_pinjam', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $pinjamanQuery->whereDate('tanggal_pinjam', '<=', $request->end_date);
                }
                foreach ($pinjamanQuery->orderBy('tanggal_pinjam', 'asc')->get() as $p) {
                    if ($p->isTopup() && $p->sisa_pokok_lama > 0) {
                        $angsuranPokokArr[] = [
                            'tanggal' => $p->tanggal_pinjam,
                            'sort_id' => 99000 + $p->id,
                            'keterangan' => 'Pelunasan Rollover Top-Up (Sisa Pokok)',
                            'ref' => 'PJM-' . str_pad($p->parent_pinjaman_id, 4, '0', STR_PAD_LEFT),
                            'debit' => $p->sisa_pokok_lama,
                            'credit' => 0,
                        ];
                    }

                    $angsuranPokokArr[] = [
                        'tanggal' => $p->tanggal_pinjam,
                        'sort_id' => 100000 + $p->id,
                        'keterangan' => 'Pencairan Pinjaman (Rp ' . number_format($p->jumlah_pinjam, 0, ',', '.') . ')',
                        'ref' => 'PJM-' . str_pad($p->id, 4, '0', STR_PAD_LEFT),
                        'debit' => 0,
                        'credit' => $p->jumlah_pinjam,
                    ];
                }

                // 5b. Pembayaran Angsuran Pokok → Debit (piutang berkurang)
                $angsuranPokokQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($selectedGuru) {
                    $q->where('anggota_id', $selectedGuru->id);
                })->with('pinjaman');
                if ($request->filled('start_date')) {
                    $angsuranPokokQuery->whereDate('waktu_bayar', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $angsuranPokokQuery->whereDate('waktu_bayar', '<=', $request->end_date);
                }
                foreach ($angsuranPokokQuery->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc')->get() as $a) {
                    if ($a->pokok_angsuran > 0) {
                        $angsuranPokokArr[] = [
                            'tanggal' => $a->waktu_bayar,
                            'sort_id' => 200000 + $a->id,
                            'keterangan' => 'Bayar Angsuran Pokok',
                            'ref' => 'AGS-' . str_pad($a->id, 4, '0', STR_PAD_LEFT),
                            'debit' => $a->pokok_angsuran,
                            'credit' => 0,
                        ];
                    }
                }

                // Sort by date then by sort_id
                usort($angsuranPokokArr, function ($a, $b) {
                    $cmp = strcmp($a['tanggal'], $b['tanggal']);
                    if ($cmp !== 0) return $cmp;
                    return ($a['sort_id'] ?? 0) - ($b['sort_id'] ?? 0);
                });

                // Remove sort_id before passing to view
                $angsuranPokokArr = array_map(function ($item) {
                    unset($item['sort_id']);
                    return $item;
                }, $angsuranPokokArr);

                $entriesAngsuranPokok = collect($angsuranPokokArr);
            }
        }

        return view('accounting.buku-besar-pembantu', compact(
            'guruList',
            'selectedGuru',
            'entriesSimpananPokok',
            'entriesSimpananWajib',
            'entriesSimpananSukarela',
            'entriesJasa',
            'entriesAngsuranPokok'
        ));
    }

    /**
     * Cetak Buku Besar Pembantu — semua 5 sub buku dalam 1 halaman print.
     */
    public function bukuBesarPembantuPrint(Request $request)
    {
        if (!$request->filled('anggota_id')) {
            return redirect()->route('accounting.buku_besar_pembantu')
                ->with('error', 'Pilih anggota terlebih dahulu sebelum mencetak.');
        }

        $selectedGuru = \App\Models\Anggota::find($request->anggota_id);
        if (!$selectedGuru) {
            return redirect()->route('accounting.buku_besar_pembantu')
                ->with('error', 'Anggota tidak ditemukan.');
        }

        // Reuse the same query logic as bukuBesarPembantu
        // 1. SIMPANAN POKOK
        $simpananPokokArr = [];
        $spQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
            ->where('jenis_simpanan', 'pokok');
        if ($request->filled('start_date')) {
            $spQuery->whereDate('waktu_transaksi', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $spQuery->whereDate('waktu_transaksi', '<=', $request->end_date);
        }
        foreach ($spQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
            $simpananPokokArr[] = [
                'tanggal' => $s->waktu_transaksi,
                'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Pokok' : 'Penarikan Simpanan Pokok',
                'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
            ];
        }
        $entriesSimpananPokok = collect($simpananPokokArr);

        // 2. SIMPANAN WAJIB
        $simpananWajibArr = [];
        $swQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
            ->where('jenis_simpanan', 'wajib');
        if ($request->filled('start_date')) {
            $swQuery->whereDate('waktu_transaksi', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $swQuery->whereDate('waktu_transaksi', '<=', $request->end_date);
        }
        foreach ($swQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
            $simpananWajibArr[] = [
                'tanggal' => $s->waktu_transaksi,
                'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Wajib' : 'Penarikan Simpanan Wajib',
                'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
            ];
        }
        $entriesSimpananWajib = collect($simpananWajibArr);

        // 3. SIMPANAN SUKARELA
        $simpananSukarelaArr = [];
        $ssQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
            ->where('jenis_simpanan', 'sukarela');
        if ($request->filled('start_date')) {
            $ssQuery->whereDate('waktu_transaksi', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $ssQuery->whereDate('waktu_transaksi', '<=', $request->end_date);
        }
        foreach ($ssQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
            $simpananSukarelaArr[] = [
                'tanggal' => $s->waktu_transaksi,
                'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Sukarela' : 'Penarikan Simpanan Sukarela',
                'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
            ];
        }
        $entriesSimpananSukarela = collect($simpananSukarelaArr);

        // 4. JASA PINJAMAN
        $jasaArr = [];
        $angsuranJasaQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($selectedGuru) {
            $q->where('anggota_id', $selectedGuru->id);
        })->with('pinjaman');
        if ($request->filled('start_date')) {
            $angsuranJasaQuery->whereDate('waktu_bayar', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $angsuranJasaQuery->whereDate('waktu_bayar', '<=', $request->end_date);
        }
        foreach ($angsuranJasaQuery->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc')->get() as $a) {
            if ($a->bunga_jasa > 0) {
                $jasaArr[] = [
                    'tanggal' => $a->waktu_bayar,
                    'keterangan' => 'Pembayaran Jasa Pinjaman',
                    'ref' => 'AGS-' . str_pad($a->id, 4, '0', STR_PAD_LEFT),
                    'debit' => $a->bunga_jasa,
                    'credit' => 0,
                ];
            }
        }
        $entriesJasa = collect($jasaArr);

        // 5. ANGSURAN POKOK
        $angsuranPokokArr = [];

        // 5a. Pencairan Pinjaman
        $pinjamanQuery = \App\Models\Pinjaman::where('anggota_id', $selectedGuru->id);
        if ($request->filled('start_date')) {
            $pinjamanQuery->whereDate('tanggal_pinjam', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $pinjamanQuery->whereDate('tanggal_pinjam', '<=', $request->end_date);
        }
        foreach ($pinjamanQuery->orderBy('tanggal_pinjam', 'asc')->get() as $p) {
            if ($p->isTopup() && $p->sisa_pokok_lama > 0) {
                $angsuranPokokArr[] = [
                    'tanggal' => $p->tanggal_pinjam,
                    'sort_id' => 99000 + $p->id,
                    'keterangan' => 'Pelunasan Rollover Top-Up (Sisa Pokok)',
                    'ref' => 'PJM-' . str_pad($p->parent_pinjaman_id, 4, '0', STR_PAD_LEFT),
                    'debit' => $p->sisa_pokok_lama,
                    'credit' => 0,
                ];
            }

            $angsuranPokokArr[] = [
                'tanggal' => $p->tanggal_pinjam,
                'sort_id' => 100000 + $p->id,
                'keterangan' => 'Pencairan Pinjaman (Rp ' . number_format($p->jumlah_pinjam, 0, ',', '.') . ')',
                'ref' => 'PJM-' . str_pad($p->id, 4, '0', STR_PAD_LEFT),
                'debit' => 0,
                'credit' => $p->jumlah_pinjam,
            ];
        }

        // 5b. Pembayaran Angsuran Pokok
        $angsuranPokokQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($selectedGuru) {
            $q->where('anggota_id', $selectedGuru->id);
        })->with('pinjaman');
        if ($request->filled('start_date')) {
            $angsuranPokokQuery->whereDate('waktu_bayar', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $angsuranPokokQuery->whereDate('waktu_bayar', '<=', $request->end_date);
        }
        foreach ($angsuranPokokQuery->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc')->get() as $a) {
            if ($a->pokok_angsuran > 0) {
                $angsuranPokokArr[] = [
                    'tanggal' => $a->waktu_bayar,
                    'sort_id' => 200000 + $a->id,
                    'keterangan' => 'Bayar Angsuran Pokok',
                    'ref' => 'AGS-' . str_pad($a->id, 4, '0', STR_PAD_LEFT),
                    'debit' => $a->pokok_angsuran,
                    'credit' => 0,
                ];
            }
        }

        usort($angsuranPokokArr, function ($a, $b) {
            $cmp = strcmp($a['tanggal'], $b['tanggal']);
            if ($cmp !== 0) return $cmp;
            return ($a['sort_id'] ?? 0) - ($b['sort_id'] ?? 0);
        });

        $angsuranPokokArr = array_map(function ($item) {
            unset($item['sort_id']);
            return $item;
        }, $angsuranPokokArr);

        $entriesAngsuranPokok = collect($angsuranPokokArr);

        return view('accounting.buku-besar-pembantu-print', compact(
            'selectedGuru',
            'entriesSimpananPokok',
            'entriesSimpananWajib',
            'entriesSimpananSukarela',
            'entriesJasa',
            'entriesAngsuranPokok'
        ));
    }

    /**
     * Export Buku Besar Pembantu semua guru aktif ke ZIP berisi PDF per anggota.
     */
    public function bukuBesarPembantuExportAll(Request $request)
    {
        // Ambil semua guru aktif
        $guruList = \App\Models\Anggota::where('jenis_anggota', 'guru')
            ->where('status', 'aktif')
            ->orderBy('nama_anggota', 'asc')
            ->get();

        if ($guruList->isEmpty()) {
            return redirect()->route('accounting.buku_besar_pembantu')
                ->with('error', 'Tidak ada anggota guru aktif.');
        }

        // Buat folder temporary di storage
        $tempDir = storage_path('app/temp/buku-besar-pembantu-' . time());
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Periode label untuk nama file
        $periodeLabel = '';
        if ($startDate && $endDate) {
            $periodeLabel = date('d-m-Y', strtotime($startDate)) . '_sd_' . date('d-m-Y', strtotime($endDate));
        } elseif ($startDate) {
            $periodeLabel = 'dari_' . date('d-m-Y', strtotime($startDate));
        } elseif ($endDate) {
            $periodeLabel = 'sd_' . date('d-m-Y', strtotime($endDate));
        } else {
            $periodeLabel = 'semua-periode';
        }

        $subtitle = '';
        if ($startDate || $endDate) {
            $subtitle = 'Periode: ' . ($startDate ? date('d/m/Y', strtotime($startDate)) : 'Awal') . ' s/d ' . ($endDate ? date('d/m/Y', strtotime($endDate)) : 'Sekarang');
        }

        $pdfFiles = [];

        foreach ($guruList as $index => $guru) {
            // 1. SIMPANAN POKOK
            $simpananPokokArr = [];
            $spQuery = \App\Models\Simpanan::where('anggota_id', $guru->id)
                ->where('jenis_simpanan', 'pokok');
            if ($startDate) {
                $spQuery->whereDate('waktu_transaksi', '>=', $startDate);
            }
            if ($endDate) {
                $spQuery->whereDate('waktu_transaksi', '<=', $endDate);
            }
            foreach ($spQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
                $simpananPokokArr[] = [
                    'tanggal' => $s->waktu_transaksi,
                    'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Pokok' : 'Penarikan Simpanan Pokok',
                    'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                    'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                    'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                ];
            }
            $entriesSimpananPokok = collect($simpananPokokArr);

            // 2. SIMPANAN WAJIB
            $simpananWajibArr = [];
            $swQuery = \App\Models\Simpanan::where('anggota_id', $guru->id)
                ->where('jenis_simpanan', 'wajib');
            if ($startDate) {
                $swQuery->whereDate('waktu_transaksi', '>=', $startDate);
            }
            if ($endDate) {
                $swQuery->whereDate('waktu_transaksi', '<=', $endDate);
            }
            foreach ($swQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
                $simpananWajibArr[] = [
                    'tanggal' => $s->waktu_transaksi,
                    'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Wajib' : 'Penarikan Simpanan Wajib',
                    'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                    'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                    'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                ];
            }
            $entriesSimpananWajib = collect($simpananWajibArr);

            // 3. SIMPANAN SUKARELA
            $simpananSukarelaArr = [];
            $ssQuery = \App\Models\Simpanan::where('anggota_id', $guru->id)
                ->where('jenis_simpanan', 'sukarela');
            if ($startDate) {
                $ssQuery->whereDate('waktu_transaksi', '>=', $startDate);
            }
            if ($endDate) {
                $ssQuery->whereDate('waktu_transaksi', '<=', $endDate);
            }
            foreach ($ssQuery->orderBy('waktu_transaksi', 'asc')->orderBy('id', 'asc')->get() as $s) {
                $simpananSukarelaArr[] = [
                    'tanggal' => $s->waktu_transaksi,
                    'keterangan' => $s->jenis_transaksi == 'masuk' ? 'Setoran Simpanan Sukarela' : 'Penarikan Simpanan Sukarela',
                    'ref' => 'SMP-' . str_pad($s->id, 4, '0', STR_PAD_LEFT),
                    'debit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
                    'credit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                ];
            }
            $entriesSimpananSukarela = collect($simpananSukarelaArr);

            // 4. JASA PINJAMAN
            $jasaArr = [];
            $angsuranJasaQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($guru) {
                $q->where('anggota_id', $guru->id);
            })->with('pinjaman');
            if ($startDate) {
                $angsuranJasaQuery->whereDate('waktu_bayar', '>=', $startDate);
            }
            if ($endDate) {
                $angsuranJasaQuery->whereDate('waktu_bayar', '<=', $endDate);
            }
            foreach ($angsuranJasaQuery->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc')->get() as $a) {
                if ($a->bunga_jasa > 0) {
                    $jasaArr[] = [
                        'tanggal' => $a->waktu_bayar,
                        'keterangan' => 'Pembayaran Jasa Pinjaman',
                        'ref' => 'AGS-' . str_pad($a->id, 4, '0', STR_PAD_LEFT),
                        'debit' => $a->bunga_jasa,
                        'credit' => 0,
                    ];
                }
            }
            $entriesJasa = collect($jasaArr);

            // 5. ANGSURAN POKOK
            $angsuranPokokArr = [];

            $pinjamanQuery = \App\Models\Pinjaman::where('anggota_id', $guru->id);
            if ($startDate) {
                $pinjamanQuery->whereDate('tanggal_pinjam', '>=', $startDate);
            }
            if ($endDate) {
                $pinjamanQuery->whereDate('tanggal_pinjam', '<=', $endDate);
            }
            foreach ($pinjamanQuery->orderBy('tanggal_pinjam', 'asc')->get() as $p) {
                if ($p->isTopup() && $p->sisa_pokok_lama > 0) {
                    $angsuranPokokArr[] = [
                        'tanggal' => $p->tanggal_pinjam,
                        'sort_id' => 99000 + $p->id,
                        'keterangan' => 'Pelunasan Rollover Top-Up (Sisa Pokok)',
                        'ref' => 'PJM-' . str_pad($p->parent_pinjaman_id, 4, '0', STR_PAD_LEFT),
                        'debit' => $p->sisa_pokok_lama,
                        'credit' => 0,
                    ];
                }

                $angsuranPokokArr[] = [
                    'tanggal' => $p->tanggal_pinjam,
                    'sort_id' => 100000 + $p->id,
                    'keterangan' => 'Pencairan Pinjaman (Rp ' . number_format($p->jumlah_pinjam, 0, ',', '.') . ')',
                    'ref' => 'PJM-' . str_pad($p->id, 4, '0', STR_PAD_LEFT),
                    'debit' => 0,
                    'credit' => $p->jumlah_pinjam,
                ];
            }

            $angsuranPokokQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($guru) {
                $q->where('anggota_id', $guru->id);
            })->with('pinjaman');
            if ($startDate) {
                $angsuranPokokQuery->whereDate('waktu_bayar', '>=', $startDate);
            }
            if ($endDate) {
                $angsuranPokokQuery->whereDate('waktu_bayar', '<=', $endDate);
            }
            foreach ($angsuranPokokQuery->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc')->get() as $a) {
                if ($a->pokok_angsuran > 0) {
                    $angsuranPokokArr[] = [
                        'tanggal' => $a->waktu_bayar,
                        'sort_id' => 200000 + $a->id,
                        'keterangan' => 'Bayar Angsuran Pokok',
                        'ref' => 'AGS-' . str_pad($a->id, 4, '0', STR_PAD_LEFT),
                        'debit' => $a->pokok_angsuran,
                        'credit' => 0,
                    ];
                }
            }

            usort($angsuranPokokArr, function ($a, $b) {
                $cmp = strcmp($a['tanggal'], $b['tanggal']);
                if ($cmp !== 0) return $cmp;
                return ($a['sort_id'] ?? 0) - ($b['sort_id'] ?? 0);
            });

            $angsuranPokokArr = array_map(function ($item) {
                unset($item['sort_id']);
                return $item;
            }, $angsuranPokokArr);

            $entriesAngsuranPokok = collect($angsuranPokokArr);

            // Hitung saldo
            $saldoPokok = $entriesSimpananPokok->sum('debit') - $entriesSimpananPokok->sum('credit');
            $saldoWajib = $entriesSimpananWajib->sum('debit') - $entriesSimpananWajib->sum('credit');
            $saldoSukarela = $entriesSimpananSukarela->sum('debit') - $entriesSimpananSukarela->sum('credit');
            $saldoJasa = $entriesJasa->sum('debit') - $entriesJasa->sum('credit');
            $saldoAngsuran = $entriesAngsuranPokok->sum('debit') - $entriesAngsuranPokok->sum('credit');

            // Generate PDF
            $data = [
                'title' => 'BUKU BESAR PEMBANTU',
                'subtitle' => $subtitle ?: 'Seluruh Periode',
                'selectedGuru' => $guru,
                'entriesSimpananPokok' => $entriesSimpananPokok,
                'entriesSimpananWajib' => $entriesSimpananWajib,
                'entriesSimpananSukarela' => $entriesSimpananSukarela,
                'entriesJasa' => $entriesJasa,
                'entriesAngsuranPokok' => $entriesAngsuranPokok,
                'saldoPokok' => $saldoPokok,
                'saldoWajib' => $saldoWajib,
                'saldoSukarela' => $saldoSukarela,
                'saldoJasa' => $saldoJasa,
                'saldoAngsuran' => $saldoAngsuran,
            ];

            $pdf = Pdf::loadView('pdf.buku-besar-pembantu', $data)->setPaper('a4', 'portrait');

            // Simpan PDF ke file temporary
            $safeNama = preg_replace('/[^a-zA-Z0-9\-\_]/', '_', $guru->nama_anggota);
            $pdfFilename = str_pad($index + 1, 3, '0', STR_PAD_LEFT) . '_' . $guru->kode_anggota . '_' . $safeNama . '.pdf';
            $pdfPath = $tempDir . DIRECTORY_SEPARATOR . $pdfFilename;
            file_put_contents($pdfPath, $pdf->output());
            $pdfFiles[] = $pdfPath;
        }

        // Buat file ZIP
        $zipFilename = 'Buku_Besar_Pembantu_Semua_Guru_' . $periodeLabel . '.zip';
        $zipPath = $tempDir . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            // Cleanup temp files
            array_map('unlink', $pdfFiles);
            rmdir($tempDir);
            return redirect()->route('accounting.buku_besar_pembantu')
                ->with('error', 'Gagal membuat file ZIP.');
        }

        foreach ($pdfFiles as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();

        // Bersihkan file PDF temporary, sisakan ZIP
        foreach ($pdfFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        // Download ZIP dan hapus setelahnya
        $response = response()->download($zipPath, $zipFilename)->deleteFileAfterSend(true);
        if ($request->filled('download_token')) {
            $response->headers->setCookie(cookie('download_completed', $request->download_token, 1, '/', null, false, false));
        }
        return $response;
    }

    public function jurnalExport(Request $request)
    {
        $baseQuery = AccountingJournal::query();

        if ($request->filled('start_date')) {
            $baseQuery->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $baseQuery->whereDate('transaction_date', '<=', $request->end_date);
        }

        $totals = AccountingJournalDetail::join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
            ->when($request->filled('start_date'), function ($q) use ($request) {
                $q->whereDate('accounting_journals.transaction_date', '>=', $request->start_date);
            })
            ->when($request->filled('end_date'), function ($q) use ($request) {
                $q->whereDate('accounting_journals.transaction_date', '<=', $request->end_date);
            })
            ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->first();

        $totalDebit = $totals->total_debit ?? 0;
        $totalCredit = $totals->total_credit ?? 0;

        $query = $baseQuery->with([
            'details.account',
            'details' => function ($q) {
                $q->orderBy('debit', 'desc');
            }
        ]);

        $journals = $query->orderBy('transaction_date', 'asc')->orderBy('id', 'asc')->get();
        $data = compact('journals', 'totalDebit', 'totalCredit');
        $format = $request->get('format', 'pdf');

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.jurnal', $data, 'Jurnal Umum'), 'jurnal-umum.xlsx');
        }

        return Pdf::loadView('pdf.jurnal', $data)->setPaper('a4', 'landscape')->download('jurnal-umum.pdf');
    }

    public function bukuBesarExport(Request $request)
    {
        $accounts = AccountingAccount::orderBy('code', 'asc')->get();
        $selectedAccount = null;
        $details = null;
        $openingBalance = 0;

        if ($request->filled('account_id')) {
            $selectedAccount = AccountingAccount::find($request->account_id);
            if ($selectedAccount) {
                $query = AccountingJournalDetail::with('journal')
                    ->where('accounting_account_id', $selectedAccount->id)
                    ->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
                    ->select('accounting_journal_details.*', 'accounting_journals.transaction_date')
                    ->orderBy('accounting_journals.transaction_date', 'asc')
                    ->orderBy('accounting_journal_details.id', 'asc');

                if ($request->filled('start_date')) {
                    $query->whereDate('accounting_journals.transaction_date', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $query->whereDate('accounting_journals.transaction_date', '<=', $request->end_date);
                }
                $details = $query->get();
            }
        }

        $data = compact('selectedAccount', 'details', 'openingBalance');
        $format = $request->get('format', 'pdf');
        $filename = 'buku-besar-' . ($selectedAccount ? $selectedAccount->code : 'all');

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.buku-besar', $data, 'Buku Besar'), $filename . '.xlsx');
        }

        return Pdf::loadView('pdf.buku-besar', $data)->setPaper('a4', 'portrait')->download($filename . '.pdf');
    }

    /**
     * Export Buku Besar Utama semua akun ke ZIP berisi PDF per akun.
     */
    public function bukuBesarExportAll(Request $request)
    {
        $accounts = AccountingAccount::orderBy('code', 'asc')->get();

        if ($accounts->isEmpty()) {
            return redirect()->route('accounting.buku_besar')
                ->with('error', 'Tidak ada akun akuntansi.');
        }

        $tempDir = storage_path('app/temp/buku-besar-utama-' . time());
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $periodeLabel = '';
        if ($startDate && $endDate) {
            $periodeLabel = date('d-m-Y', strtotime($startDate)) . '_sd_' . date('d-m-Y', strtotime($endDate));
        } elseif ($startDate) {
            $periodeLabel = 'dari_' . date('d-m-Y', strtotime($startDate));
        } elseif ($endDate) {
            $periodeLabel = 'sd_' . date('d-m-Y', strtotime($endDate));
        } else {
            $periodeLabel = 'semua-periode';
        }

        $subtitleDate = '';
        if ($startDate || $endDate) {
            $subtitleDate = 'Periode: ' . ($startDate ? date('d/m/Y', strtotime($startDate)) : 'Awal') . ' s/d ' . ($endDate ? date('d/m/Y', strtotime($endDate)) : 'Sekarang');
        }

        $pdfFiles = [];

        foreach ($accounts as $index => $acc) {
            $query = AccountingJournalDetail::with('journal')
                ->where('accounting_account_id', $acc->id)
                ->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
                ->select('accounting_journal_details.*', 'accounting_journals.transaction_date')
                ->orderBy('accounting_journals.transaction_date', 'asc')
                ->orderBy('accounting_journal_details.id', 'asc');

            if ($startDate) {
                $query->whereDate('accounting_journals.transaction_date', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('accounting_journals.transaction_date', '<=', $endDate);
            }

            $details = $query->get();
            $openingBalance = 0;

            $data = [
                'title' => 'BUKU BESAR UTAMA',
                'subtitle' => $acc->code . ' - ' . $acc->name . ($subtitleDate ? ' (' . $subtitleDate . ')' : ''),
                'selectedAccount' => $acc,
                'details' => $details,
                'openingBalance' => $openingBalance,
            ];

            $pdf = Pdf::loadView('pdf.buku-besar', $data)->setPaper('a4', 'portrait');

            $safeCode = preg_replace('/[^a-zA-Z0-9\-\_]/', '_', $acc->code);
            $safeName = preg_replace('/[^a-zA-Z0-9\-\_]/', '_', $acc->name);
            $pdfFilename = str_pad($index + 1, 3, '0', STR_PAD_LEFT) . '_' . $safeCode . '_' . $safeName . '.pdf';
            $pdfPath = $tempDir . DIRECTORY_SEPARATOR . $pdfFilename;
            file_put_contents($pdfPath, $pdf->output());
            $pdfFiles[] = $pdfPath;
        }

        $zipFilename = 'Buku_Besar_Utama_Semua_Akun_' . $periodeLabel . '.zip';
        $zipPath = $tempDir . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            array_map('unlink', $pdfFiles);
            rmdir($tempDir);
            return redirect()->route('accounting.buku_besar')
                ->with('error', 'Gagal membuat file ZIP.');
        }

        foreach ($pdfFiles as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();

        foreach ($pdfFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        $response = response()->download($zipPath, $zipFilename)->deleteFileAfterSend(true);
        if ($request->filled('download_token')) {
            $response->headers->setCookie(cookie('download_completed', $request->download_token, 1, '/', null, false, false));
        }
        return $response;
    }

    public function neracaExport(Request $request)
    {
        list($years, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);

        $kewajibanAccounts = AccountingAccount::where('type', 'Kewajiban')->orderBy('code')->get();
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->orderBy('code')->get();

        $totalPendapatan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $totalBeban = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        // Group aset
        $asetLancarAccounts = AccountingAccount::where('type', 'Aset Lancar')->orderBy('code')->get();
        $asetTetapAccounts = AccountingAccount::where('type', 'Aset Tetap')->orderBy('code')->get();

        $asetLancarBalances = $this->getBalances($asetLancarAccounts, $selectedYear, false, $selectedMonth);
        $asetTetapBalances = $this->getBalances($asetTetapAccounts, $selectedYear, false, $selectedMonth);
        $kewajibanBalances = $this->getBalances($kewajibanAccounts, $selectedYear, false, $selectedMonth);
        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, false, $selectedMonth);

        $totalAsetLancar = collect($asetLancarBalances)->sum('saldo');
        $totalAsetTetap = collect($asetTetapBalances)->sum('saldo');
        $totalAset = $totalAsetLancar + $totalAsetTetap;
        $totalKewajiban = collect($kewajibanBalances)->sum('saldo');
        $totalEkuitas = collect($ekuitasBalances)->sum('saldo') + $shu;

        $data = compact(
            'asetLancarBalances', 'asetTetapBalances', 'kewajibanBalances', 'ekuitasBalances',
            'totalAsetLancar', 'totalAsetTetap', 'totalAset', 'totalKewajiban', 'totalEkuitas',
            'shu', 'selectedYear', 'selectedMonth'
        );
        $format = $request->get('format', 'pdf');
        $periodStr = $selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : $selectedYear;

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.neraca', $data, 'Neraca'), 'neraca-' . $periodStr . '.xlsx');
        }

        return Pdf::loadView('pdf.neraca', $data)->setPaper('a4', 'portrait')->download('neraca-' . $periodStr . '.pdf');
    }

    public function shuExport(Request $request)
    {
        list($years, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);

        $pendapatanAccounts = AccountingAccount::where('type', 'Pendapatan')->get();
        $bebanAccounts = AccountingAccount::where('type', 'Beban')->get();

        $pendapatanBalances = $this->getShuBalances($pendapatanAccounts, $selectedYear, $selectedMonth);
        $bebanBalances = $this->getShuBalances($bebanAccounts, $selectedYear, $selectedMonth);

        $totalPendapatan = collect($pendapatanBalances)->sum('saldo');
        $totalBeban = collect($bebanBalances)->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        $data = compact('pendapatanBalances', 'bebanBalances', 'totalPendapatan', 'totalBeban', 'shu', 'selectedYear', 'selectedMonth');
        $format = $request->get('format', 'pdf');
        $periodStr = $selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : $selectedYear;

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.shu', $data, 'SHU'), 'shu-' . $periodStr . '.xlsx');
        }

        return Pdf::loadView('pdf.shu', $data)->setPaper('a4', 'portrait')->download('shu-' . $periodStr . '.pdf');
    }

    public function neracaSaldoExport(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $data = $this->getNeracaSaldoData($startDate, $endDate, $selectedYear, $selectedMonth);
        $data['subtitle'] = 'Periode ' . $data['periodLabel'];

        if ($request->get('format') == 'excel') {
            return Excel::download(new ReportExport('pdf.neraca-saldo', $data, 'Neraca Saldo'), 'neraca-saldo-' . $data['periodStr'] . '.xlsx');
        }
        return Pdf::loadView('pdf.neraca-saldo', $data)->download('neraca-saldo-' . $data['periodStr'] . '.pdf');
    }

    public function neracaLajurExport(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        $maxDate = $selectedMonth ? \Carbon\Carbon::create($selectedYear, $selectedMonth)->endOfMonth()->toDateString() : ($selectedYear . '-12-31');

        $accounts = AccountingAccount::with([
            'journalDetails' => function ($q) use ($maxDate) {
                $q->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id');
                $q->whereDate('accounting_journals.transaction_date', '<=', $maxDate);
                $q->where('accounting_journals.source_model', '!=', 'Closing');
            }
        ])->orderBy('code', 'asc')->get();

        $worksheet = [];
        $totals = ['ns_d' => 0, 'ns_k' => 0, 'ajp_d' => 0, 'ajp_k' => 0, 'nsd_d' => 0, 'nsd_k' => 0, 'lr_d' => 0, 'lr_k' => 0, 'nrc_d' => 0, 'nrc_k' => 0];

        foreach ($accounts as $acc) {
            $sumDebit = $acc->journalDetails->sum('debit');
            $sumKredit = $acc->journalDetails->sum('credit');
            $saldoD = 0;
            $saldoK = 0;
            if ($acc->normal_balance == 'debit') {
                $saldo = $sumDebit - $sumKredit;
                if ($saldo > 0)
                    $saldoD = $saldo;
                else if ($saldo < 0)
                    $saldoK = abs($saldo);
            } else {
                $saldo = $sumKredit - $sumDebit;
                if ($saldo > 0)
                    $saldoK = $saldo;
                else if ($saldo < 0)
                    $saldoD = abs($saldo);
            }
            if ($saldoD == 0 && $saldoK == 0)
                continue;
            $row = ['code' => $acc->code, 'name' => $acc->name, 'ns_d' => $saldoD, 'ns_k' => $saldoK, 'ajp_d' => 0, 'ajp_k' => 0, 'nsd_d' => $saldoD, 'nsd_k' => $saldoK, 'lr_d' => 0, 'lr_k' => 0, 'nrc_d' => 0, 'nrc_k' => 0];
            if ($acc->type == 'Pendapatan' || $acc->type == 'Beban') {
                $row['lr_d'] = $saldoD;
                $row['lr_k'] = $saldoK;
            } else {
                $row['nrc_d'] = $saldoD;
                $row['nrc_k'] = $saldoK;
            }
            $totals['ns_d'] += $row['ns_d'];
            $totals['ns_k'] += $row['ns_k'];
            $totals['nsd_d'] += $row['nsd_d'];
            $totals['nsd_k'] += $row['nsd_k'];
            $totals['lr_d'] += $row['lr_d'];
            $totals['lr_k'] += $row['lr_k'];
            $totals['nrc_d'] += $row['nrc_d'];
            $totals['nrc_k'] += $row['nrc_k'];
            $worksheet[] = $row;
        }
        $shu = $totals['lr_k'] - $totals['lr_d'];
        $shu_d = $shu > 0 ? $shu : 0;
        $shu_k = $shu < 0 ? abs($shu) : 0;
        if ($shu > 0)
            $totals['nrc_k'] += $shu;
        else
            $totals['nrc_d'] += abs($shu);
        $totals['lr_d'] += $shu_d;
        $totals['lr_k'] += $shu_k;

        $data = compact('worksheet', 'totals', 'shu', 'shu_d', 'shu_k', 'selectedYear', 'selectedMonth');
        $periodStr = $selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : $selectedYear;

        if ($request->get('format') == 'excel') {
            return Excel::download(new ReportExport('pdf.neraca-lajur', $data, 'Neraca Lajur'), 'neraca-lajur-' . $periodStr . '.xlsx');
        }
        return Pdf::loadView('pdf.neraca-lajur', $data)->setPaper('a4', 'landscape')->download('neraca-lajur-' . $periodStr . '.pdf');
    }

    public function ekuitasExport(Request $request)
    {
        list($years, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->get();

        $totalPendapatan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $totalBeban = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        $modalAwal = 0;
        foreach ($ekuitasAccounts as $acc) {
            $openingSum = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)->where('is_opening', true);
                });

            if ($openingSum->exists()) {
                $sumD = $openingSum->sum('debit');
                $sumC = $openingSum->sum('credit');
                $modalAwal += $acc->normal_balance == 'kredit' ? ($sumC - $sumD) : ($sumD - $sumC);
            } else {
                $sumD = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($selectedYear) {
                        $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                    })->sum('debit');
                $sumC = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($selectedYear) {
                        $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                    })->sum('credit');
                $modalAwal += $acc->normal_balance == 'kredit' ? ($sumC - $sumD) : ($sumD - $sumC);
            }
        }

        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, true, $selectedMonth);
        $penambahanModal = collect($ekuitasBalances)->sum('saldo');
        $modalAkhir = $modalAwal + $penambahanModal + $shu;

        $data = compact('ekuitasBalances', 'modalAwal', 'penambahanModal', 'shu', 'modalAkhir', 'selectedYear', 'selectedMonth');
        $periodStr = $selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : $selectedYear;

        if ($request->get('format') == 'excel') {
            return Excel::download(new ReportExport('pdf.ekuitas', $data, 'Laporan Perubahan Ekuitas'), 'perubahan-ekuitas-' . $periodStr . '.xlsx');
        }
        return Pdf::loadView('pdf.ekuitas', $data)->download('perubahan-ekuitas-' . $periodStr . '.pdf');
    }

    public function neracaKomparatif(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);

        // Tahun pembanding: default = tahun sebelum tahun berjalan
        $yearCompare = (int) $request->get('year_compare', $selectedYear - 1);

        // Ambil semua akun berdasarkan tipe
        $asetLancarAccounts = AccountingAccount::where('type', 'Aset Lancar')->orderBy('code')->get();
        $asetTetapAccounts = AccountingAccount::where('type', 'Aset Tetap')->orderBy('code')->get();
        $kewajibanAccounts = AccountingAccount::where('type', 'Kewajiban')->orderBy('code')->get();
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->orderBy('code')->get();

        // Hitung saldo untuk TAHUN BERJALAN
        $asetLancarBerjalan = $this->getBalances($asetLancarAccounts, $selectedYear, false, $selectedMonth);
        $asetTetapBerjalan = $this->getBalances($asetTetapAccounts, $selectedYear, false, $selectedMonth);
        $kewajibanBerjalan = $this->getBalances($kewajibanAccounts, $selectedYear, false, $selectedMonth);
        $ekuitasBerjalan = $this->getBalances($ekuitasAccounts, $selectedYear, false, $selectedMonth);

        $totalPendapatanBerjalan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $totalBebanBerjalan = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $shuBerjalan = $totalPendapatanBerjalan - $totalBebanBerjalan;

        // Hitung saldo untuk TAHUN PEMBANDING
        $asetLancarPembanding = $this->getBalances($asetLancarAccounts, $yearCompare, false, $selectedMonth);
        $asetTetapPembanding = $this->getBalances($asetTetapAccounts, $yearCompare, false, $selectedMonth);
        $kewajibanPembanding = $this->getBalances($kewajibanAccounts, $yearCompare, false, $selectedMonth);
        $ekuitasPembanding = $this->getBalances($ekuitasAccounts, $yearCompare, false, $selectedMonth);

        $totalPendapatanPembanding = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $yearCompare, $selectedMonth))->sum('saldo');
        $totalBebanPembanding = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $yearCompare, $selectedMonth))->sum('saldo');
        $shuPembanding = $totalPendapatanPembanding - $totalBebanPembanding;

        // Gabungkan data komparatif per kelompok akun
        $komparatifAsetLancar = $this->buildKomparatifRows($asetLancarBerjalan, $asetLancarPembanding);
        $komparatifAsetTetap = $this->buildKomparatifRows($asetTetapBerjalan, $asetTetapPembanding);
        $komparatifKewajiban = $this->buildKomparatifRows($kewajibanBerjalan, $kewajibanPembanding);
        $komparatifEkuitas = $this->buildKomparatifRows($ekuitasBerjalan, $ekuitasPembanding);

        // Hitung sub-total per kelompok
        $subTotalAsetLancar = $this->calcSubTotal($komparatifAsetLancar);
        $subTotalAsetTetap = $this->calcSubTotal($komparatifAsetTetap);
        $subTotalKewajiban = $this->calcSubTotal($komparatifKewajiban);
        $subTotalEkuitas = $this->calcSubTotal($komparatifEkuitas);

        // Total Aset
        $totalAsetBerjalan = $subTotalAsetLancar['berjalan'] + $subTotalAsetTetap['berjalan'];
        $totalAsetPembanding = $subTotalAsetLancar['pembanding'] + $subTotalAsetTetap['pembanding'];
        $totalAsetSelisih = $totalAsetBerjalan - $totalAsetPembanding;
        $totalAsetPersen = $totalAsetPembanding != 0 ? round(($totalAsetSelisih / abs($totalAsetPembanding)) * 100, 2) : 0;

        // Total Kewajiban
        $totalKewajibanBerjalan = $subTotalKewajiban['berjalan'];
        $totalKewajibanPembanding = $subTotalKewajiban['pembanding'];

        // Total Ekuitas (termasuk SHU)
        $totalEkuitasBerjalan = $subTotalEkuitas['berjalan'] + $shuBerjalan;
        $totalEkuitasPembanding = $subTotalEkuitas['pembanding'] + $shuPembanding;

        // Total Kewajiban + Ekuitas
        $totalPasivaBerjalan = $totalKewajibanBerjalan + $totalEkuitasBerjalan;
        $totalPasivaPembanding = $totalKewajibanPembanding + $totalEkuitasPembanding;
        $totalPasivaSelisih = $totalPasivaBerjalan - $totalPasivaPembanding;
        $totalPasivaPersen = $totalPasivaPembanding != 0 ? round(($totalPasivaSelisih / abs($totalPasivaPembanding)) * 100, 2) : 0;

        return view('accounting.neraca-komparatif', compact(
            'availableYears', 'selectedYear', 'yearCompare', 'selectedMonth',
            'komparatifAsetLancar', 'komparatifAsetTetap',
            'komparatifKewajiban', 'komparatifEkuitas',
            'subTotalAsetLancar', 'subTotalAsetTetap',
            'subTotalKewajiban', 'subTotalEkuitas',
            'shuBerjalan', 'shuPembanding',
            'totalAsetBerjalan', 'totalAsetPembanding', 'totalAsetSelisih', 'totalAsetPersen',
            'totalKewajibanBerjalan', 'totalKewajibanPembanding',
            'totalEkuitasBerjalan', 'totalEkuitasPembanding',
            'totalPasivaBerjalan', 'totalPasivaPembanding', 'totalPasivaSelisih', 'totalPasivaPersen'
        ));
    }

    public function neracaKomparatifExport(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        $yearCompare = (int) $request->get('year_compare', $selectedYear - 1);

        $asetLancarAccounts = AccountingAccount::where('type', 'Aset Lancar')->orderBy('code')->get();
        $asetTetapAccounts = AccountingAccount::where('type', 'Aset Tetap')->orderBy('code')->get();
        $kewajibanAccounts = AccountingAccount::where('type', 'Kewajiban')->orderBy('code')->get();
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->orderBy('code')->get();

        $asetLancarBerjalan = $this->getBalances($asetLancarAccounts, $selectedYear, false, $selectedMonth);
        $asetTetapBerjalan = $this->getBalances($asetTetapAccounts, $selectedYear, false, $selectedMonth);
        $kewajibanBerjalan = $this->getBalances($kewajibanAccounts, $selectedYear, false, $selectedMonth);
        $ekuitasBerjalan = $this->getBalances($ekuitasAccounts, $selectedYear, false, $selectedMonth);

        $shuBerjalan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear, $selectedMonth))->sum('saldo')
            - collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear, $selectedMonth))->sum('saldo');

        $asetLancarPembanding = $this->getBalances($asetLancarAccounts, $yearCompare, false, $selectedMonth);
        $asetTetapPembanding = $this->getBalances($asetTetapAccounts, $yearCompare, false, $selectedMonth);
        $kewajibanPembanding = $this->getBalances($kewajibanAccounts, $yearCompare, false, $selectedMonth);
        $ekuitasPembanding = $this->getBalances($ekuitasAccounts, $yearCompare, false, $selectedMonth);

        $shuPembanding = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $yearCompare, $selectedMonth))->sum('saldo')
            - collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $yearCompare, $selectedMonth))->sum('saldo');

        $komparatifAsetLancar = $this->buildKomparatifRows($asetLancarBerjalan, $asetLancarPembanding);
        $komparatifAsetTetap = $this->buildKomparatifRows($asetTetapBerjalan, $asetTetapPembanding);
        $komparatifKewajiban = $this->buildKomparatifRows($kewajibanBerjalan, $kewajibanPembanding);
        $komparatifEkuitas = $this->buildKomparatifRows($ekuitasBerjalan, $ekuitasPembanding);

        $subTotalAsetLancar = $this->calcSubTotal($komparatifAsetLancar);
        $subTotalAsetTetap = $this->calcSubTotal($komparatifAsetTetap);
        $subTotalKewajiban = $this->calcSubTotal($komparatifKewajiban);
        $subTotalEkuitas = $this->calcSubTotal($komparatifEkuitas);

        $totalAsetBerjalan = $subTotalAsetLancar['berjalan'] + $subTotalAsetTetap['berjalan'];
        $totalAsetPembanding = $subTotalAsetLancar['pembanding'] + $subTotalAsetTetap['pembanding'];
        $totalAsetSelisih = $totalAsetBerjalan - $totalAsetPembanding;
        $totalAsetPersen = $totalAsetPembanding != 0 ? round(($totalAsetSelisih / abs($totalAsetPembanding)) * 100, 2) : 0;

        $totalKewajibanBerjalan = $subTotalKewajiban['berjalan'];
        $totalKewajibanPembanding = $subTotalKewajiban['pembanding'];
        $totalEkuitasBerjalan = $subTotalEkuitas['berjalan'] + $shuBerjalan;
        $totalEkuitasPembanding = $subTotalEkuitas['pembanding'] + $shuPembanding;
        $totalPasivaBerjalan = $totalKewajibanBerjalan + $totalEkuitasBerjalan;
        $totalPasivaPembanding = $totalKewajibanPembanding + $totalEkuitasPembanding;
        $totalPasivaSelisih = $totalPasivaBerjalan - $totalPasivaPembanding;
        $totalPasivaPersen = $totalPasivaPembanding != 0 ? round(($totalPasivaSelisih / abs($totalPasivaPembanding)) * 100, 2) : 0;

        $data = compact(
            'selectedYear', 'yearCompare', 'selectedMonth',
            'komparatifAsetLancar', 'komparatifAsetTetap',
            'komparatifKewajiban', 'komparatifEkuitas',
            'subTotalAsetLancar', 'subTotalAsetTetap',
            'subTotalKewajiban', 'subTotalEkuitas',
            'shuBerjalan', 'shuPembanding',
            'totalAsetBerjalan', 'totalAsetPembanding', 'totalAsetSelisih', 'totalAsetPersen',
            'totalKewajibanBerjalan', 'totalKewajibanPembanding',
            'totalEkuitasBerjalan', 'totalEkuitasPembanding',
            'totalPasivaBerjalan', 'totalPasivaPembanding', 'totalPasivaSelisih', 'totalPasivaPersen'
        );

        $format = $request->get('format', 'pdf');
        $periodStr = $selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : $selectedYear;

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.neraca-komparatif', $data, 'Neraca Komparatif'), 'neraca-komparatif-' . $periodStr . '-vs-' . $yearCompare . '.xlsx');
        }

        return Pdf::loadView('pdf.neraca-komparatif', $data)->setPaper('a4', 'landscape')->download('neraca-komparatif-' . $periodStr . '-vs-' . $yearCompare . '.pdf');
    }

    /**
     * Menggabungkan data saldo berjalan dan pembanding per nama akun.
     * Menghasilkan array komparatif dengan selisih dan persentase.
     */
    private function buildKomparatifRows(array $balancesBerjalan, array $balancesPembanding): array
    {
        $mapBerjalan = [];
        foreach ($balancesBerjalan as $b) {
            $mapBerjalan[$b['name']] = $b['saldo'];
        }

        $mapPembanding = [];
        foreach ($balancesPembanding as $b) {
            $mapPembanding[$b['name']] = $b['saldo'];
        }

        // Gabungkan semua nama akun unik, pertahankan urutan
        $allNames = [];
        foreach ($balancesBerjalan as $b) {
            if (!in_array($b['name'], $allNames)) {
                $allNames[] = $b['name'];
            }
        }
        foreach ($balancesPembanding as $b) {
            if (!in_array($b['name'], $allNames)) {
                $allNames[] = $b['name'];
            }
        }

        $rows = [];
        foreach ($allNames as $name) {
            $berjalan = $mapBerjalan[$name] ?? 0;
            $pembanding = $mapPembanding[$name] ?? 0;
            $selisih = $berjalan - $pembanding;
            $persen = $pembanding != 0 ? round(($selisih / abs($pembanding)) * 100, 2) : 0;

            $rows[] = [
                'name' => $name,
                'berjalan' => $berjalan,
                'pembanding' => $pembanding,
                'selisih' => $selisih,
                'persen' => $persen,
            ];
        }

        return $rows;
    }

    /**
     * Menghitung sub-total dari array komparatif rows.
     */
    private function calcSubTotal(array $rows): array
    {
        $berjalan = 0;
        $pembanding = 0;
        foreach ($rows as $row) {
            $berjalan += $row['berjalan'];
            $pembanding += $row['pembanding'];
        }
        $selisih = $berjalan - $pembanding;
        $persen = $pembanding != 0 ? round(($selisih / abs($pembanding)) * 100, 2) : 0;

        return [
            'berjalan' => $berjalan,
            'pembanding' => $pembanding,
            'selisih' => $selisih,
            'persen' => $persen,
        ];
    }

    public function laporanKeseluruhan(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);

        $compiled = $this->compileFinancialData($selectedYear, $selectedMonth);

        return view('accounting.laporan-keseluruhan', compact('compiled', 'availableYears', 'selectedYear', 'selectedMonth'));
    }

    public function laporanKeseluruhanExport(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);

        $compiled = $this->compileFinancialData($selectedYear, $selectedMonth);
        $format = $request->get('format', 'pdf');
        $periodStr = $selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : $selectedYear;

        if ($format == 'excel') {
            return Excel::download(new ComprehensiveFinancialExport($compiled), 'laporan-keuangan-keseluruhan-' . $periodStr . '.xlsx');
        }

        return Pdf::loadView('pdf.laporan-keseluruhan', $compiled)->setPaper('a4', 'portrait')->download('laporan-keuangan-keseluruhan-' . $periodStr . '.pdf');
    }

    private function compileFinancialData($selectedYear, $selectedMonth = null)
    {
        // 1. NERACA DATA
        $kewajibanAccounts = AccountingAccount::where('type', 'Kewajiban')->orderBy('code')->get();
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->orderBy('code')->get();

        $totalPendapatan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $totalBeban = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear, $selectedMonth))->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        $asetLancarAccounts = AccountingAccount::where('type', 'Aset Lancar')->orderBy('code')->get();
        $asetTetapAccounts = AccountingAccount::where('type', 'Aset Tetap')->orderBy('code')->get();

        $asetLancarBalances = $this->getBalances($asetLancarAccounts, $selectedYear, false, $selectedMonth);
        $asetTetapBalances = $this->getBalances($asetTetapAccounts, $selectedYear, false, $selectedMonth);
        $kewajibanBalances = $this->getBalances($kewajibanAccounts, $selectedYear, false, $selectedMonth);
        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, false, $selectedMonth);

        $totalAsetLancar = collect($asetLancarBalances)->sum('saldo');
        $totalAsetTetap = collect($asetTetapBalances)->sum('saldo');
        $totalAset = $totalAsetLancar + $totalAsetTetap;
        $totalKewajiban = collect($kewajibanBalances)->sum('saldo');
        $totalEkuitas = collect($ekuitasBalances)->sum('saldo') + $shu;

        $neracaData = [
            'asetLancarBalances' => $asetLancarBalances,
            'asetTetapBalances' => $asetTetapBalances,
            'kewajibanBalances' => $kewajibanBalances,
            'ekuitasBalances' => $ekuitasBalances,
            'totalAsetLancar' => $totalAsetLancar,
            'totalAsetTetap' => $totalAsetTetap,
            'totalAset' => $totalAset,
            'totalKewajiban' => $totalKewajiban,
            'totalEkuitas' => $totalEkuitas,
            'shu' => $shu,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth
        ];

        // 2. SHU DATA
        $pendapatanAccounts = AccountingAccount::where('type', 'Pendapatan')->get();
        $bebanAccounts = AccountingAccount::where('type', 'Beban')->get();

        $pendapatanBalances = $this->getShuBalances($pendapatanAccounts, $selectedYear, $selectedMonth);
        $bebanBalances = $this->getShuBalances($bebanAccounts, $selectedYear, $selectedMonth);

        $totalPendapatan = collect($pendapatanBalances)->sum('saldo');
        $totalBeban = collect($bebanBalances)->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        $shuData = [
            'pendapatanBalances' => $pendapatanBalances,
            'bebanBalances' => $bebanBalances,
            'totalPendapatan' => $totalPendapatan,
            'totalBeban' => $totalBeban,
            'shu' => $shu,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth
        ];

        // 3. EKUITAS DATA
        $modalAwal = 0;
        foreach ($ekuitasAccounts as $acc) {
            $openingSum = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)->where('is_opening', true);
                });

            if ($openingSum->exists()) {
                $sumD = $openingSum->sum('debit');
                $sumC = $openingSum->sum('credit');
                $modalAwal += $acc->normal_balance == 'kredit' ? ($sumC - $sumD) : ($sumD - $sumC);
            } else {
                $sumD = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($selectedYear) {
                        $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                    })->sum('debit');
                $sumC = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($selectedYear) {
                        $q->whereDate('transaction_date', '<', $selectedYear . '-01-01');
                    })->sum('credit');
                $modalAwal += $acc->normal_balance == 'kredit' ? ($sumC - $sumD) : ($sumD - $sumC);
            }
        }

        $ekuitasBalancesStrict = $this->getBalances($ekuitasAccounts, $selectedYear, true, $selectedMonth);
        $penambahanModal = collect($ekuitasBalancesStrict)->sum('saldo');
        $modalAkhir = $modalAwal + $penambahanModal + $shu;

        $ekuitasData = [
            'ekuitasBalances' => $ekuitasBalancesStrict,
            'modalAwal' => $modalAwal,
            'penambahanModal' => $penambahanModal,
            'shu' => $shu,
            'modalAkhir' => $modalAkhir,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth
        ];

        // 4. NERACA SALDO DATA
        $maxDate = $selectedMonth ? \Carbon\Carbon::create($selectedYear, $selectedMonth)->endOfMonth()->toDateString() : ($selectedYear . '-12-31');

        $accounts = AccountingAccount::orderBy('code', 'asc')->get();
        $accountBalances = [];
        $totalDebit = 0;
        $totalKredit = 0;

        foreach ($accounts as $acc) {
            $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($maxDate) {
                    $q->whereDate('transaction_date', '<=', $maxDate)->where('source_model', '!=', 'Closing');
                })->sum('debit');

            $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($maxDate) {
                    $q->whereDate('transaction_date', '<=', $maxDate)->where('source_model', '!=', 'Closing');
                })->sum('credit');

            $saldoDebit = 0;
            $saldoKredit = 0;
            if ($acc->normal_balance == 'debit') {
                $saldo = $sumDebit - $sumKredit;
                if ($saldo > 0)
                    $saldoDebit = $saldo;
                else if ($saldo < 0)
                    $saldoKredit = abs($saldo);
            } else {
                $saldo = $sumKredit - $sumDebit;
                if ($saldo > 0)
                    $saldoKredit = $saldo;
                else if ($saldo < 0)
                    $saldoDebit = abs($saldo);
            }

            if ($saldoDebit > 0 || $saldoKredit > 0) {
                $accountBalances[] = [
                    'code' => $acc->code,
                    'name' => $acc->name,
                    'saldo_debit' => $saldoDebit,
                    'saldo_kredit' => $saldoKredit
                ];
                $totalDebit += $saldoDebit;
                $totalKredit += $saldoKredit;
            }
        }

        $neracaSaldoData = [
            'accountBalances' => $accountBalances,
            'totalDebit' => $totalDebit,
            'totalKredit' => $totalKredit,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth
        ];

        return [
            'neraca' => $neracaData,
            'shu' => $shuData,
            'ekuitas' => $ekuitasData,
            'neraca_saldo' => $neracaSaldoData
        ];
    }

    public function taxCalculator(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        
        // Actual Revenue (Sum of credit - sum of debit for Pendapatan accounts)
        $pendapatanAccounts = AccountingAccount::where('type', 'Pendapatan')->get();
        $actualRevenue = 0;
        foreach ($pendapatanAccounts as $acc) {
            $sumD = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)
                      ->where('source_model', '!=', 'Closing')
                      ->where('is_opening', false);
                })->sum('debit');
            $sumC = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)
                      ->where('source_model', '!=', 'Closing')
                      ->where('is_opening', false);
                })->sum('credit');
            $actualRevenue += ($sumC - $sumD); // Pendapatan normal balance is Credit
        }

        // Actual Beban (Sum of debit - sum of credit for Beban accounts)
        $bebanAccounts = AccountingAccount::where('type', 'Beban')->get();
        $actualBeban = 0;
        foreach ($bebanAccounts as $acc) {
            $sumD = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)
                      ->where('source_model', '!=', 'Closing')
                      ->where('is_opening', false);
                })->sum('debit');
            $sumC = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)
                      ->where('source_model', '!=', 'Closing')
                      ->where('is_opening', false);
                })->sum('credit');
            $actualBeban += ($sumD - $sumC); // Beban normal balance is Debit
        }

        $actualShu = $actualRevenue - $actualBeban;

        return response()
            ->view('accounting.tax-calculator', compact('availableYears', 'selectedYear', 'actualRevenue', 'actualShu'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');
    }

    public function taxCalculatorExport(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        
        $revenue = floatval($request->get('revenue', 0));
        $shu = floatval($request->get('shu', 0));
        $koreksiPositif = floatval($request->get('koreksi_positif', 0));
        $koreksiNegatif = floatval($request->get('koreksi_negatif', 0));
        
        $pkp = $shu + $koreksiPositif - $koreksiNegatif;
        if ($pkp < 0) $pkp = 0;

        // PPh Final PP 55/2022 (0.5% of gross revenue)
        $pphFinal = $revenue * 0.005;

        // PPh Pasal 31E (Normal corporate tax with 50% discount facility)
        if ($revenue <= 0) {
            $pph31e = 0;
            $portionFasilitas = 0;
            $portionNonFasilitas = 0;
            $taxFasilitas = 0;
            $taxNonFasilitas = 0;
        } else if ($revenue <= 4800000000) {
            $pph31e = $pkp * 0.11;
            $portionFasilitas = $pkp;
            $portionNonFasilitas = 0;
            $taxFasilitas = $pph31e;
            $taxNonFasilitas = 0;
        } else if ($revenue <= 50000000000) {
            $portionFasilitas = (4800000000 / $revenue) * $pkp;
            $portionNonFasilitas = $pkp - $portionFasilitas;
            $taxFasilitas = $portionFasilitas * 0.11;
            $taxNonFasilitas = $portionNonFasilitas * 0.22;
            $pph31e = $taxFasilitas + $taxNonFasilitas;
        } else {
            $pph31e = $pkp * 0.22;
            $portionFasilitas = 0;
            $portionNonFasilitas = $pkp;
            $taxFasilitas = 0;
            $taxNonFasilitas = $pph31e;
        }

        // Sanksi & Denda Pajak (UU KUP & UU HPP)
        $dendaLaporBadan = floatval($request->get('denda_lapor_badan', 0));
        $dendaLaporPpn = floatval($request->get('denda_lapor_ppn', 0));
        $dendaLaporLain = floatval($request->get('denda_lapor_lain', 0));
        $bulanTerlambatBayar = intval($request->get('bulan_terlambat_bayar', 0));
        $bungaRate = floatval($request->get('bunga_rate', 0.9)) / 100; // e.g. 0.9% per month

        $totalDendaLapor = $dendaLaporBadan + $dendaLaporPpn + $dendaLaporLain;
        
        $sanksiBungaFinal = $pphFinal * $bungaRate * $bulanTerlambatBayar;
        $totalBayarFinal = $pphFinal + $totalDendaLapor + $sanksiBungaFinal;

        $sanksiBunga31e = $pph31e * $bungaRate * $bulanTerlambatBayar;
        $totalBayar31e = $pph31e + $totalDendaLapor + $sanksiBunga31e;

        $data = compact(
            'selectedYear', 'revenue', 'shu', 'koreksiPositif', 'koreksiNegatif', 'pkp', 
            'pphFinal', 'pph31e', 'portionFasilitas', 'portionNonFasilitas', 'taxFasilitas', 'taxNonFasilitas',
            'dendaLaporBadan', 'dendaLaporPpn', 'dendaLaporLain', 'bulanTerlambatBayar', 'bungaRate',
            'totalDendaLapor', 'sanksiBungaFinal', 'totalBayarFinal', 'sanksiBunga31e', 'totalBayar31e'
        );

        return Pdf::loadView('pdf.tax-calculator', $data)->setPaper('a4', 'portrait')->download('simulasi-pajak-koperasi-' . $selectedYear . '.pdf');
    }
}
