<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;
use App\Models\AccountingAccount;
use App\Exports\ReportExport;
use App\Support\PeriodeLaporan;
use App\Support\KeteranganSelisih;
use App\Exports\RekapAnggotaExport;
use App\Exports\ComprehensiveFinancialExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class AccountingController extends Controller
{
    /** Waktu kerja (detik) tiap request export ZIP Buku Besar. */
    private const BUKU_BESAR_ZIP_BUDGET = 15;

    /** DomPDF melambat tajam pada tabel panjang, jadi tabel PDF dipecah per sekian baris. */
    private const PDF_ROWS_PER_TABLE = 100;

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

        $data = $this->buildTrialBalanceAndWorksheet((int) $selectedYear, $selectedMonth);
        $worksheet = $data['worksheet'];
        $totals = $data['totals'];
        $shu = $data['shu'];
        $shu_d = $data['shu_d'];
        $shu_k = $data['shu_k'];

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

        if ($startDate || $endDate) {
            $accounts = AccountingAccount::with([
                'journalDetails' => function ($q) use ($startDate, $endDate) {
                    $q->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id');
                    $this->excludeClosingJournals($q, 'accounting_journals');

                    if ($startDate) {
                        $q->whereDate('accounting_journals.transaction_date', '>=', $startDate);
                    }
                    if ($endDate) {
                        $q->whereDate('accounting_journals.transaction_date', '<=', $endDate);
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
        } else {
            $tbData = $this->buildTrialBalanceAndWorksheet((int) ($selectedYear ?? date('Y')), $selectedMonth);
            $accountBalances = $tbData['accountBalances'];
            $totalDebit = $tbData['totalDebit'];
            $totalKredit = $tbData['totalKredit'];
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

        $modalAwal = $this->calculateOpeningEquity($ekuitasAccounts, $selectedYear);

        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, true, $selectedMonth);
        $penambahanModal = collect($ekuitasBalances)->sum('saldo');

        $modalAkhir = $modalAwal + $penambahanModal + $shu;

        return view('accounting.ekuitas', compact('ekuitasBalances', 'modalAwal', 'penambahanModal', 'shu', 'modalAkhir', 'availableYears', 'selectedYear', 'selectedMonth'));
    }

    public function neraca(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        [$mode, $asOf, $rangeStart] = $this->resolveNeracaPeriod($request);
        if ($asOf) {
            $selectedYear = (int) $asOf->year;
            $selectedMonth = null;
        }

        $positionDate = $this->positionDate($selectedYear, $selectedMonth, $asOf);
        $position = $this->neracaPosition($positionDate);
        extract($position);

        // Mode rentang: posisi awal periode (sesaat sebelum tanggal mulai) dibandingkan posisi akhir periode.
        $rangeRows = null;
        $awal = null;
        if ($mode === 'rentang' && $rangeStart) {
            $awal = $this->neracaPosition($rangeStart, true);
            $rangeRows = [];
            foreach (['asetLancarBalances', 'asetTetapBalances', 'kewajibanBalances', 'ekuitasBalances'] as $key) {
                $rangeRows[$key] = $this->buildKomparatifRows($position[$key], $awal[$key]);
            }
        }

        $periodLabel = $this->neracaPeriodLabel($mode, $positionDate, $rangeStart, $selectedMonth);

        return view('accounting.neraca', array_merge($position, compact(
            'availableYears', 'selectedYear', 'selectedMonth',
            'mode', 'asOf', 'rangeStart', 'positionDate', 'rangeRows', 'awal', 'periodLabel'
        )));
    }

    /**
     * Mode periode Neraca: 'bulanan' (tahun/bulan), 'tanggal' (per tanggal kustom), 'rentang' (posisi awal vs akhir).
     *
     * @return array{0: string, 1: \Carbon\Carbon|null, 2: \Carbon\Carbon|null}
     */
    private function resolveNeracaPeriod(Request $request): array
    {
        $parse = function (?string $v): ?\Carbon\Carbon {
            if (!$v) {
                return null;
            }
            try {
                return \Carbon\Carbon::parse($v)->startOfDay();
            } catch (\Throwable $e) {
                return null;
            }
        };

        $mode = $request->input('mode', 'bulanan');
        if ($mode === 'rentang') {
            $start = $parse($request->input('start_date'));
            $end = $parse($request->input('end_date'));
            if ($start && $end) {
                if ($start->gt($end)) {
                    [$start, $end] = [$end, $start];
                }

                return ['rentang', $end, $start];
            }
        }
        if ($mode === 'tanggal' && ($date = $parse($request->input('per_tanggal')))) {
            return ['tanggal', $date, null];
        }

        return ['bulanan', null, null];
    }

    private function neracaPeriodLabel(string $mode, \Carbon\Carbon $positionDate, ?\Carbon\Carbon $rangeStart, ?int $selectedMonth): string
    {
        $fmt = fn (\Carbon\Carbon $d) => $d->copy()->locale('id')->translatedFormat('j F Y');
        if ($mode === 'rentang' && $rangeStart) {
            return 'Periode ' . $fmt($rangeStart) . ' s/d ' . $fmt($positionDate);
        }
        if ($mode === 'bulanan' && $selectedMonth) {
            return 'Per ' . $positionDate->copy()->locale('id')->translatedFormat('F Y');
        }

        return 'Per ' . $fmt($positionDate);
    }

    /**
     * Posisi Neraca pada satu tanggal: saldo per akun (roll-forward dari Saldo Awal terakhir) + SHU berjalan
     * (Pendapatan − Beban 1 Januari tahun itu s/d tanggal posisi).
     * $before = true: posisi sesaat SEBELUM $date (posisi awal periode; 1 Januari = tepat Saldo Awal tahun itu).
     */
    private function neracaPosition(\Carbon\Carbon $date, bool $before = false): array
    {
        $service = app(\App\Services\LedgerBalanceService::class);
        $accounts = AccountingAccount::whereIn('type', ['Aset Lancar', 'Aset Tetap', 'Kewajiban', 'Ekuitas', 'Pendapatan', 'Beban'])
            ->orderBy('code')
            ->get();
        $neracaAccounts = $accounts->whereNotIn('type', ['Pendapatan', 'Beban']);
        $sums = $before
            ? $service->sumsBefore($date, $neracaAccounts->pluck('id')->all())
            : $service->sumsAsOf($date, $neracaAccounts->pluck('id')->all());

        $group = function (string $type) use ($neracaAccounts, $sums) {
            $rows = [];
            foreach ($neracaAccounts->where('type', $type) as $acc) {
                $saldo = $this->calculateStatementBalance($acc, (float) ($sums[$acc->id]['d'] ?? 0), (float) ($sums[$acc->id]['c'] ?? 0));
                if ($saldo != 0) {
                    $rows[] = ['code' => $acc->code, 'name' => $acc->name, 'saldo' => $saldo];
                }
            }

            return $rows;
        };

        $plIds = $accounts->whereIn('type', ['Pendapatan', 'Beban'])->pluck('id')->all();
        $plSums = AccountingJournalDetail::join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
            ->whereIn('accounting_journal_details.accounting_account_id', $plIds ?: [0])
            ->where('accounting_journals.is_opening', false)
            ->whereYear('accounting_journals.transaction_date', $date->year)
            ->whereDate('accounting_journals.transaction_date', $before ? '<' : '<=', $date->toDateString())
            ->where(function ($q) {
                $q->whereNull('accounting_journals.source_model')->orWhere('accounting_journals.source_model', '!=', 'Closing');
            })
            ->selectRaw('accounting_journal_details.accounting_account_id as acc_id, SUM(debit) as sum_d, SUM(credit) as sum_c')
            ->groupBy('accounting_journal_details.accounting_account_id')
            ->get()
            ->keyBy('acc_id');
        $totalPendapatan = 0.0;
        $totalBeban = 0.0;
        foreach ($accounts->whereIn('type', ['Pendapatan', 'Beban']) as $acc) {
            $s = $plSums->get($acc->id);
            $saldo = $this->calculateStatementBalance($acc, (float) ($s->sum_d ?? 0), (float) ($s->sum_c ?? 0));
            $acc->type === 'Pendapatan' ? $totalPendapatan += $saldo : $totalBeban += $saldo;
        }
        $shu = $totalPendapatan - $totalBeban;

        $asetLancarBalances = $group('Aset Lancar');
        $asetTetapBalances = $group('Aset Tetap');
        $kewajibanBalances = $group('Kewajiban');
        $ekuitasBalances = $group('Ekuitas');

        $totalAsetLancar = collect($asetLancarBalances)->sum('saldo');
        $totalAsetTetap = collect($asetTetapBalances)->sum('saldo');
        $totalAset = $totalAsetLancar + $totalAsetTetap;
        $totalKewajiban = collect($kewajibanBalances)->sum('saldo');
        $totalEkuitas = collect($ekuitasBalances)->sum('saldo') + $shu;

        return compact(
            'asetLancarBalances', 'asetTetapBalances', 'kewajibanBalances', 'ekuitasBalances',
            'totalAsetLancar', 'totalAsetTetap', 'totalAset', 'totalKewajiban', 'totalEkuitas', 'shu'
        );
    }

    public function closingIndex(Request $request)
    {
        $periods = \App\Models\AccountingPeriod::orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        // Pratinjau Jurnal Penutup sebelum Tutup Buku Tahunan diproses.
        $preview = null;
        if ($request->filled('preview_year')) {
            $previewYear = (int) $request->preview_year;
            $preview = $this->buildAnnualClosingLines($previewYear);
            $preview['year'] = $previewYear;
            $preview['already_closed'] = \App\Models\AccountingPeriod::where('year', $previewYear)->where('month', 0)->where('is_closed', true)->exists();
        }

        return view('accounting.closing', compact('periods', 'preview'));
    }

    /**
     * Akun penampung SHU/defisit Jurnal Penutup: 3.1.6 SHU Tahun Lalu (Belum Dibagi), cadangan 3.1.3 Modal Awal Tahun.
     * TIDAK PERNAH 3.1.2 (Simpanan Wajib Guru) atau "akun Ekuitas pertama" — SHU bukan simpanan anggota.
     */
    private function closingEquityAccount(): ?AccountingAccount
    {
        return AccountingAccount::where('code', '3.1.6')->first()
            ?: AccountingAccount::where('code', '3.1.3')->first();
    }

    /**
     * Susun baris Jurnal Penutup tahun $year: renolkan Pendapatan & Beban, selisihnya (SHU) ke akun penampung.
     * Jurnal penutup lama (source_model = Closing) diabaikan agar tidak menghitung ganda.
     *
     * @return array{lines: list<array{account: AccountingAccount, debit: float, credit: float}>, totalPendapatan: float, totalBeban: float, shu: float, equity: ?AccountingAccount, totalDebit: float, totalCredit: float}
     */
    private function buildAnnualClosingLines(int $year): array
    {
        $sumAnnualTotals = function (int $accountId) use ($year): array {
            $row = AccountingJournalDetail::where('accounting_account_id', $accountId)
                ->whereHas('journal', function ($q) use ($year) {
                    $q->whereYear('transaction_date', $year);
                    $this->excludeClosingJournals($q);
                })
                ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                ->first();

            return [(float) ($row->total_debit ?? 0), (float) ($row->total_credit ?? 0)];
        };

        $lines = [];
        $totalPendapatan = 0.0;
        foreach (AccountingAccount::where('type', 'Pendapatan')->orderBy('code')->get() as $acc) {
            [$sumD, $sumC] = $sumAnnualTotals($acc->id);
            $balance = $sumC - $sumD;
            $totalPendapatan += $balance;
            if ($balance != 0) {
                // Saldo kredit ditutup di Debit; saldo terbalik (debit) ditutup di Kredit — selalu positif.
                $lines[] = ['account' => $acc, 'debit' => $balance > 0 ? $balance : 0.0, 'credit' => $balance < 0 ? abs($balance) : 0.0];
            }
        }

        $totalBeban = 0.0;
        foreach (AccountingAccount::where('type', 'Beban')->orderBy('code')->get() as $acc) {
            [$sumD, $sumC] = $sumAnnualTotals($acc->id);
            $balance = $sumD - $sumC;
            $totalBeban += $balance;
            if ($balance != 0) {
                $lines[] = ['account' => $acc, 'debit' => $balance < 0 ? abs($balance) : 0.0, 'credit' => $balance > 0 ? $balance : 0.0];
            }
        }

        $shu = $totalPendapatan - $totalBeban;
        $equity = $this->closingEquityAccount();
        if ($equity && $shu != 0) {
            // Laba di Kredit, rugi (defisit) di Debit.
            $lines[] = ['account' => $equity, 'debit' => $shu < 0 ? abs($shu) : 0.0, 'credit' => $shu > 0 ? $shu : 0.0];
        }

        return [
            'lines' => $lines,
            'totalPendapatan' => $totalPendapatan,
            'totalBeban' => $totalBeban,
            'shu' => $shu,
            'equity' => $equity,
            'totalDebit' => (float) array_sum(array_column($lines, 'debit')),
            'totalCredit' => (float) array_sum(array_column($lines, 'credit')),
        ];
    }

    public function closePeriod(Request $request)
    {
        $request->validate([
            'year' => 'required|integer',
            'month' => 'required|integer' // 0 for yearly
        ]);

        $year = (int) $request->year;
        $month = (int) $request->month;

        if ($month == 0) {
            // Cegah Jurnal Penutup ganda untuk tahun yang sama.
            if (\App\Models\AccountingPeriod::where('year', $year)->where('month', 0)->where('is_closed', true)->exists()) {
                return back()->with('error', "Gagal: Tahun {$year} sudah ditutup. Buka kembali periodenya dulu bila ingin mengulang Tutup Buku.");
            }

            $closing = $this->buildAnnualClosingLines($year);
            if ($closing['shu'] != 0 && ! $closing['equity']) {
                return back()->with('error', 'Gagal: akun 3.1.6 SHU Tahun Lalu (Belum Dibagi) maupun 3.1.3 Modal Awal Tahun tidak ditemukan. Jalankan migrasi terbaru.');
            }

            \DB::transaction(function () use ($year, $month, $closing) {
                // Create Closing Journal Entry (JU-CLO)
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

                foreach ($closing['lines'] as $line) {
                    $journal->details()->create([
                        'accounting_account_id' => $line['account']->id,
                        'debit' => $line['debit'],
                        'credit' => $line['credit'],
                    ]);
                }

                \App\Models\AccountingPeriod::updateOrCreate(
                    ['year' => $year, 'month' => $month],
                    ['is_closed' => true, 'closed_at' => now()]
                );
            });

            $target = $closing['equity'] ? ($closing['equity']->code . ' ' . $closing['equity']->name) : '-';

            return redirect()->route('accounting.closing')->with('success', "Tutup Buku Tahun {$year} berhasil. SHU " . ($closing['shu'] < 0 ? '(defisit) ' : '') . 'Rp ' . number_format(abs($closing['shu']), 0, ',', '.') . " dipindahkan ke {$target}.");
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

    /**
     * Kecualikan jurnal penutup (Closing) tanpa menghilangkan jurnal yang source_model-nya NULL.
     */
    private function excludeClosingJournals($query, string $table = ''): void
    {
        $col = $table !== '' ? "{$table}.source_model" : 'source_model';
        $query->where(function ($q) use ($col) {
            $q->whereNull($col)->orWhere($col, '!=', 'Closing');
        });
    }

    /**
     * Kecualikan jurnal penutup tahun berjalan saja agar SHU tahun lalu tetap terbawa ke Ekuitas Neraca,
     * namun SHU tahun berjalan tidak terhitung ganda dengan penambahan +$shu.
     */
    private function excludeYearClosingJournals($query, int $year, string $table = ''): void
    {
        $sourceCol = $table !== '' ? "{$table}.source_model" : 'source_model';
        $dateCol = $table !== '' ? "{$table}.transaction_date" : 'transaction_date';
        $query->where(function ($q) use ($sourceCol, $dateCol, $year) {
            $q->whereNull($sourceCol)
                ->orWhere($sourceCol, '!=', 'Closing')
                ->orWhereYear($dateCol, '!=', $year);
        });
    }

    /**
     * Helper tunggal untuk menyusun Neraca Saldo & Neraca Lajur secara konsisten dengan aturan is_opening per akun.
     */
    private function buildTrialBalanceAndWorksheet(int $selectedYear, ?int $selectedMonth): array
    {
        $maxDate = $selectedMonth
            ? \Carbon\Carbon::create($selectedYear, $selectedMonth)->endOfMonth()->toDateString()
            : ($selectedYear . '-12-31');

        // Sama persis dengan Neraca (getBalances): Saldo Awal terakhir (jangkar) + mutasi sejak jangkar s/d tanggal posisi.
        // Jurnal penutup tahun-tahun SEBELUMNYA ikut dihitung (Pendapatan/Beban tahun lalu yang sudah ditutup bernilai nol
        // dan SHU-nya pindah ke 3.1.6); hanya jurnal penutup tahun ini yang dikecualikan.
        $positionSums = app(\App\Services\LedgerBalanceService::class)->sumsAsOf(\Carbon\Carbon::parse($maxDate));

        $accounts = AccountingAccount::orderBy('code', 'asc')->get();

        $worksheet = [];
        $accountBalances = [];
        $openingOverrideCodes = [];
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
        $totalDebit = 0;
        $totalKredit = 0;

        foreach ($accounts as $acc) {
            $pos = $positionSums[$acc->id] ?? ['d' => 0.0, 'c' => 0.0, 'anchor' => null];
            $sumDebit = (float) $pos['d'];
            $sumKredit = (float) $pos['c'];
            // Kode yang Saldo Awal-nya diisi tepat di tahun ini (dipakai rekonsiliasi anggota, semantik lama).
            if ($pos['anchor'] === $selectedYear) {
                $openingOverrideCodes[] = $acc->code;
            }

            $saldoD = 0;
            $saldoK = 0;
            if ($acc->normal_balance == 'debit') {
                $saldo = $sumDebit - $sumKredit;
                if ($saldo > 0) {
                    $saldoD = $saldo;
                } elseif ($saldo < 0) {
                    $saldoK = abs($saldo);
                }
            } else {
                $saldo = $sumKredit - $sumDebit;
                if ($saldo > 0) {
                    $saldoK = $saldo;
                } elseif ($saldo < 0) {
                    $saldoD = abs($saldo);
                }
            }

            if ($saldoD == 0 && $saldoK == 0) {
                continue;
            }

            $accountBalances[] = [
                'code' => $acc->code,
                'name' => $acc->name,
                'saldo_debit' => $saldoD,
                'saldo_kredit' => $saldoK,
            ];
            $totalDebit += $saldoD;
            $totalKredit += $saldoK;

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

        return compact(
            'worksheet',
            'totals',
            'shu',
            'shu_d',
            'shu_k',
            'accountBalances',
            'totalDebit',
            'totalKredit',
            'openingOverrideCodes'
        );
    }

    /**
     * Hitung saldo akun sesuai posisi alaminya pada laporan (Aktiva & Beban = D-K; Kewajiban, Ekuitas & Pendapatan = K-D).
     * Akun kontra (mis. Ekuitas bersaldo normal Debit seperti 3.1.5) bernilai negatif sebagai pengurang kelompoknya.
     */
    private function calculateStatementBalance(AccountingAccount $acc, float $sumDebit, float $sumKredit): float
    {
        $debitNaturalTypes = ['Aset Lancar', 'Aset Tetap', 'Beban'];

        return in_array($acc->type, $debitNaturalTypes, true)
            ? ($sumDebit - $sumKredit)
            : ($sumKredit - $sumDebit);
    }

    /**
     * Hitung total Modal Awal dari daftar akun ekuitas untuk tahun anggaran tertentu.
     */
    private function calculateOpeningEquity($ekuitasAccounts, int $selectedYear): float
    {
        $modalAwal = 0.0;
        // Posisi awal tahun = Saldo Awal tahun ini bila diisi; jika tidak, saldo akhir tahun lalu (roll-forward dari
        // Saldo Awal terakhir, termasuk jurnal penutup tahun lalu), atau akumulasi riwayat bila belum pernah ada Saldo Awal.
        $openingSums = app(\App\Services\LedgerBalanceService::class)->sumsBefore(
            \Carbon\Carbon::create($selectedYear, 1, 1),
            collect($ekuitasAccounts)->pluck('id')->all()
        );
        foreach ($ekuitasAccounts as $acc) {
            $sumD = (float) ($openingSums[$acc->id]['d'] ?? 0);
            $sumC = (float) ($openingSums[$acc->id]['c'] ?? 0);

            $modalAwal += $this->calculateStatementBalance($acc, $sumD, $sumC);
        }

        return $modalAwal;
    }

    /**
     * Batas tanggal mutasi dalam satu tahun: tanggal kustom ($asOf) bila ada, jika tidak s/d akhir bulan $month.
     */
    private function applyYearCutoff($q, $year, $month = null, ?\Carbon\Carbon $asOf = null): void
    {
        $q->whereYear('transaction_date', $year);
        if ($asOf) {
            $q->whereDate('transaction_date', '<=', $asOf->toDateString());
        } elseif ($month) {
            $q->whereMonth('transaction_date', '<=', $month);
        }
    }

    private function getShuBalances($accounts, $year, $month = null, ?\Carbon\Carbon $asOf = null)
    {
        $balances = [];
        foreach ($accounts as $acc) {
            $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($year, $month, $asOf) {
                    $this->applyYearCutoff($q, $year, $month, $asOf);
                    $q->where('is_opening', false);
                    $this->excludeClosingJournals($q);
                })->sum('debit');

            $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($year, $month, $asOf) {
                    $this->applyYearCutoff($q, $year, $month, $asOf);
                    $q->where('is_opening', false);
                    $this->excludeClosingJournals($q);
                })->sum('credit');

            $saldo = $this->calculateStatementBalance($acc, (float) $sumDebit, (float) $sumKredit);

            $balances[] = [
                'name' => $acc->name,
                'saldo' => $saldo
            ];
        }
        return $balances;
    }

    /**
     * Tanggal posisi laporan: tanggal kustom bila ada, jika tidak akhir bulan $month, atau 31 Desember $year.
     */
    private function positionDate($year, $month = null, ?\Carbon\Carbon $asOf = null): \Carbon\Carbon
    {
        if ($asOf) {
            return $asOf->copy();
        }

        return $month
            ? \Carbon\Carbon::create((int) $year, (int) $month, 1)->endOfMonth()
            : \Carbon\Carbon::create((int) $year, 12, 31);
    }

    private function getBalances($accounts, $year, $strictYear = false, $month = null, ?\Carbon\Carbon $asOf = null)
    {
        $positionSums = [];
        if (!$strictYear) {
            // Saldo posisi: Saldo Awal terakhir (jangkar) + mutasi sejak jangkar, s/d tanggal posisi (roll-forward).
            $positionSums = app(\App\Services\LedgerBalanceService::class)->sumsAsOf(
                $this->positionDate($year, $month, $asOf),
                collect($accounts)->pluck('id')->all()
            );
        }

        $balances = [];
        foreach ($accounts as $acc) {
            if ($strictYear) {
                // Movement within the year (excluding opening & closing balances)
                $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year, $month, $asOf) {
                        $this->applyYearCutoff($q, $year, $month, $asOf);
                        $q->where('is_opening', false);
                        $this->excludeClosingJournals($q);
                    })->sum('debit');
                $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                    ->whereHas('journal', function ($q) use ($year, $month, $asOf) {
                        $this->applyYearCutoff($q, $year, $month, $asOf);
                        $q->where('is_opening', false);
                        $this->excludeClosingJournals($q);
                    })->sum('credit');
            } else {
                $sumDebit = $positionSums[$acc->id]['d'] ?? 0;
                $sumKredit = $positionSums[$acc->id]['c'] ?? 0;
            }

            $saldo = $this->calculateStatementBalance($acc, (float) $sumDebit, (float) $sumKredit);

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

    /**
     * Selisih Neraca tahun $year: Total Aset − (Kewajiban + Ekuitas + SHU berjalan). 0 = seimbang.
     * Memakai perhitungan yang sama persis dengan halaman Neraca.
     */
    private function balanceSheetGap(int $year, ?int $month = null): float
    {
        $sum = fn (string $type) => collect($this->getBalances(AccountingAccount::where('type', $type)->get(), $year, false, $month))->sum('saldo');
        $shu = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $year, $month))->sum('saldo')
            - collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $year, $month))->sum('saldo');

        return round(($sum('Aset Lancar') + $sum('Aset Tetap')) - ($sum('Kewajiban') + $sum('Ekuitas') + $shu), 2);
    }

    /**
     * SHU (Pendapatan − Beban) tahun-tahun sebelum $year yang belum punya Jurnal Penutup.
     * Inilah penyebab umum Neraca tidak seimbang: Neraca hanya memuat SHU tahun berjalan, sedangkan
     * dampak kas/piutang dari pendapatan & beban tahun lalu tetap terbawa di akun Aset.
     *
     * @return list<array{year: int, shu: float}>
     */
    private function unclosedPriorShu(int $year): array
    {
        $years = AccountingJournal::whereDate('transaction_date', '<', $year . '-01-01')
            ->pluck('transaction_date')
            ->map(fn ($d) => (int) date('Y', strtotime($d)))
            ->unique()->sort()->values();
        $closedYears = AccountingJournal::where('source_model', 'Closing')
            ->whereDate('transaction_date', '<', $year . '-01-01')
            ->pluck('transaction_date')
            ->map(fn ($d) => (int) date('Y', strtotime($d)))
            ->unique()->all();
        $pendapatanIds = AccountingAccount::where('type', 'Pendapatan')->pluck('id');
        $bebanIds = AccountingAccount::where('type', 'Beban')->pluck('id');

        $out = [];
        foreach ($years as $y) {
            if (in_array($y, $closedYears, true)) {
                continue;
            }
            $sum = function ($ids) use ($y) {
                $q = AccountingJournalDetail::whereIn('accounting_account_id', $ids)
                    ->whereHas('journal', function ($j) use ($y) {
                        $j->whereYear('transaction_date', $y);
                        $this->excludeClosingJournals($j);
                    });

                return [(float) (clone $q)->sum('debit'), (float) (clone $q)->sum('credit')];
            };
            [$pd, $pc] = $sum($pendapatanIds);
            [$bd, $bc] = $sum($bebanIds);
            $shu = round(($pc - $pd) - ($bd - $bc), 2);
            if ($shu != 0) {
                $out[] = ['year' => $y, 'shu' => $shu];
            }
        }

        return $out;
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

        // Status Saldo Awal yang tersimpan (untuk peringatan di halaman).
        $openingStatus = null;
        if ($openingJournal) {
            $details = $openingJournal->details;
            $filled = $details->filter(fn ($d) => (float) $d->debit != 0 || (float) $d->credit != 0)->count();
            $fullOverride = $details->count() >= $accounts->count()
                || $details->contains(fn ($d) => (float) $d->debit == 0 && (float) $d->credit == 0);
            $openingStatus = [
                'total_debit' => (float) $details->sum('debit'),
                'total_credit' => (float) $details->sum('credit'),
                'filled' => $filled,
                'accounts' => $accounts->count(),
                'full_override' => $fullOverride,
                'partial' => ! $fullOverride && $filled < $accounts->count(),
                'neraca_gap' => $this->balanceSheetGap((int) $selectedYear),
            ];
        }

        return view('accounting.saldo-awal', compact('accounts', 'openingBalances', 'suggestedBalances', 'availableYears', 'selectedYear', 'openingStatus'));
    }

    public function saldoAwalStore(Request $request)
    {
        $request->validate([
            'year' => 'required|integer',
            'balances' => 'required|array',
            'full_override' => 'nullable|boolean',
        ]);

        $year = $request->year;
        // Override penuh: akun yang tidak diisi dianggap saldo awal 0 (riwayat sebelum tahun ini diabaikan untuk SEMUA akun).
        $fullOverride = $request->boolean('full_override');

        // Date for opening balance is always Jan 1st of that year
        $date = $year . '-01-01';

        if (\App\Models\AccountingPeriod::isClosed($date)) {
            return back()->with('error', 'Gagal: Periode akuntansi tersebut sudah ditutup.');
        }

        $accountIds = AccountingAccount::pluck('id')->map(fn ($id) => (int) $id)->all();
        $known = array_flip($accountIds);

        $totalDebit = 0;
        $totalCredit = 0;
        $validData = [];
        $seen = [];

        foreach ($request->balances as $accountId => $data) {
            $accountId = (int) $accountId;
            if (! isset($known[$accountId])) {
                continue; // akun tidak dikenal — abaikan
            }
            $debit = floatval(preg_replace('/[^0-9]/', '', $data['debit'] ?? '0'));
            $credit = floatval(preg_replace('/[^0-9]/', '', $data['credit'] ?? '0'));

            if ($debit == 0 && $credit == 0 && ! $fullOverride)
                continue;

            $totalDebit += $debit;
            $totalCredit += $credit;
            $seen[$accountId] = true;

            $validData[] = [
                'accounting_account_id' => $accountId,
                'debit' => $debit,
                'credit' => $credit
            ];
        }

        if ($fullOverride) {
            // Akun yang tidak ikut terkirim di form juga di-nol-kan, termasuk Pendapatan & Beban.
            foreach ($accountIds as $id) {
                if (! isset($seen[$id])) {
                    $validData[] = ['accounting_account_id' => $id, 'debit' => 0, 'credit' => 0];
                }
            }
        }

        if ($totalDebit !== $totalCredit) {
            return back()->with('error', 'Total Debit dan Kredit harus seimbang (Balance)! Selisih: ' . number_format(abs($totalDebit - $totalCredit)));
        }

        \DB::transaction(function () use ($year, $date, $validData) {
            // Hapus detail jurnal lebih dulu sebelum menghapus header opening journal
            $oldOpeningIds = AccountingJournal::whereYear('transaction_date', $year)
                ->where('is_opening', true)
                ->pluck('id');

            if ($oldOpeningIds->isNotEmpty()) {
                AccountingJournalDetail::whereIn('accounting_journal_id', $oldOpeningIds)->delete();
                AccountingJournal::whereIn('id', $oldOpeningIds)->delete();
            }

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
        });

        $msg = 'Saldo Awal berhasil diperbarui.';
        if ($fullOverride) {
            $msg .= ' Override penuh aktif: akun yang tidak diisi dianggap saldo awal 0.';
        }
        $gap = $this->balanceSheetGap((int) $year);
        if ($gap != 0) {
            return back()->with('success', $msg)->with('warning', 'Perhatian: dengan Saldo Awal ini, Neraca ' . $year . ' masih selisih Rp ' . number_format(abs($gap), 0, ',', '.') . ($fullOverride ? '.' : '. Pertimbangkan opsi "Override penuh" bila Saldo Awal diisi hanya untuk sebagian akun.'));
        }

        return back()->with('success', $msg);
    }

    /**
     * Helper untuk mengambil data Buku Besar Pembantu (5 sub-buku) untuk 1 anggota.
     */
    private function getBukuBesarPembantuData($selectedGuru, $startDate = null, $endDate = null)
    {
        // 1. SIMPANAN POKOK
        $simpananPokokArr = [];
        if ($startDate) {
            $masukAwal = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                ->where('jenis_simpanan', 'pokok')
                ->where('jenis_transaksi', 'masuk')
                ->whereDate('waktu_transaksi', '<', $startDate)
                ->sum('jumlah');
            $keluarAwal = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                ->where('jenis_simpanan', 'pokok')
                ->where('jenis_transaksi', 'keluar')
                ->whereDate('waktu_transaksi', '<', $startDate)
                ->sum('jumlah');
            $saldoAwal = $masukAwal - $keluarAwal;
            if ($saldoAwal > 0) {
                $simpananPokokArr[] = [
                    'tanggal' => $startDate,
                    'keterangan' => 'Saldo Awal Simpanan Pokok',
                    'ref' => 'SALDO-AWAL',
                    'debit' => 0,
                    'credit' => $saldoAwal,
                ];
            } elseif ($saldoAwal < 0) {
                $simpananPokokArr[] = [
                    'tanggal' => $startDate,
                    'keterangan' => 'Saldo Awal Simpanan Pokok',
                    'ref' => 'SALDO-AWAL',
                    'debit' => abs($saldoAwal),
                    'credit' => 0,
                ];
            }
        }
        $spQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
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
                'debit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                'credit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
            ];
        }
        $entriesSimpananPokok = collect($simpananPokokArr);

        // 2. SIMPANAN WAJIB
        $simpananWajibArr = [];
        if ($startDate) {
            $masukAwal = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                ->where('jenis_simpanan', 'wajib')
                ->where('jenis_transaksi', 'masuk')
                ->whereDate('waktu_transaksi', '<', $startDate)
                ->sum('jumlah');
            $keluarAwal = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                ->where('jenis_simpanan', 'wajib')
                ->where('jenis_transaksi', 'keluar')
                ->whereDate('waktu_transaksi', '<', $startDate)
                ->sum('jumlah');
            $saldoAwal = $masukAwal - $keluarAwal;
            if ($saldoAwal > 0) {
                $simpananWajibArr[] = [
                    'tanggal' => $startDate,
                    'keterangan' => 'Saldo Awal Simpanan Wajib',
                    'ref' => 'SALDO-AWAL',
                    'debit' => 0,
                    'credit' => $saldoAwal,
                ];
            } elseif ($saldoAwal < 0) {
                $simpananWajibArr[] = [
                    'tanggal' => $startDate,
                    'keterangan' => 'Saldo Awal Simpanan Wajib',
                    'ref' => 'SALDO-AWAL',
                    'debit' => abs($saldoAwal),
                    'credit' => 0,
                ];
            }
        }
        $swQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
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
                'debit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                'credit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
            ];
        }
        $entriesSimpananWajib = collect($simpananWajibArr);

        // 3. SIMPANAN SUKARELA
        $simpananSukarelaArr = [];
        if ($startDate) {
            $masukAwal = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                ->where('jenis_simpanan', 'sukarela')
                ->where('jenis_transaksi', 'masuk')
                ->whereDate('waktu_transaksi', '<', $startDate)
                ->sum('jumlah');
            $keluarAwal = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
                ->where('jenis_simpanan', 'sukarela')
                ->where('jenis_transaksi', 'keluar')
                ->whereDate('waktu_transaksi', '<', $startDate)
                ->sum('jumlah');
            $saldoAwal = $masukAwal - $keluarAwal;
            if ($saldoAwal > 0) {
                $simpananSukarelaArr[] = [
                    'tanggal' => $startDate,
                    'keterangan' => 'Saldo Awal Simpanan Sukarela',
                    'ref' => 'SALDO-AWAL',
                    'debit' => 0,
                    'credit' => $saldoAwal,
                ];
            } elseif ($saldoAwal < 0) {
                $simpananSukarelaArr[] = [
                    'tanggal' => $startDate,
                    'keterangan' => 'Saldo Awal Simpanan Sukarela',
                    'ref' => 'SALDO-AWAL',
                    'debit' => abs($saldoAwal),
                    'credit' => 0,
                ];
            }
        }
        $ssQuery = \App\Models\Simpanan::where('anggota_id', $selectedGuru->id)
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
                'debit' => $s->jenis_transaksi == 'masuk' ? 0 : $s->jumlah,
                'credit' => $s->jenis_transaksi == 'masuk' ? $s->jumlah : 0,
            ];
        }
        $entriesSimpananSukarela = collect($simpananSukarelaArr);

        // 4. JASA PINJAMAN (bunga/jasa dari angsuran)
        $jasaArr = [];
        $angsuranJasaQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($selectedGuru) {
            $q->where('anggota_id', $selectedGuru->id);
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
                    'debit' => 0,
                    'credit' => $a->bunga_jasa,
                ];
            }
        }
        $entriesJasa = collect($jasaArr);

        // 5. ANGSURAN POKOK (pencairan pinjaman + pembayaran pokok)
        $angsuranPokokArr = [];

        // 5a. Saldo Awal Piutang Pinjaman Pokok jika ada start_date
        if ($startDate) {
            $totalPinjamLalu = \App\Models\Pinjaman::where('anggota_id', $selectedGuru->id)
                ->whereDate('tanggal_pinjam', '<', $startDate)
                ->sum('jumlah_pinjam');

            $totalAngsurLalu = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($selectedGuru) {
                $q->where('anggota_id', $selectedGuru->id);
            })->whereDate('waktu_bayar', '<', $startDate)->sum('pokok_angsuran');

            $totalSisaPokokLamaLalu = \App\Models\Pinjaman::where('anggota_id', $selectedGuru->id)
                ->whereNotNull('parent_pinjaman_id')
                ->whereDate('tanggal_pinjam', '<', $startDate)
                ->sum('sisa_pokok_lama');

            $saldoAwalPokok = $totalPinjamLalu - ($totalAngsurLalu + $totalSisaPokokLamaLalu);

            if ($saldoAwalPokok > 0) {
                $angsuranPokokArr[] = [
                    'tanggal' => $startDate,
                    'sort_id' => 1,
                    'keterangan' => 'Saldo Awal Piutang Pinjaman',
                    'ref' => 'SALDO-AWAL',
                    'debit' => $saldoAwalPokok,
                    'credit' => 0,
                ];
            } elseif ($saldoAwalPokok < 0) {
                $angsuranPokokArr[] = [
                    'tanggal' => $startDate,
                    'sort_id' => 1,
                    'keterangan' => 'Saldo Awal Piutang Pinjaman',
                    'ref' => 'SALDO-AWAL',
                    'debit' => 0,
                    'credit' => abs($saldoAwalPokok),
                ];
            }
        }

        // 5b. Pencairan Pinjaman → DEBIT (piutang anggota bertambah / uang keluar dari koperasi)
        $pinjamanQuery = \App\Models\Pinjaman::where('anggota_id', $selectedGuru->id);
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
                    'keterangan' => 'Pelunasan Sisa Pokok Lama (Top-Up Pinjaman)',
                    'ref' => 'PJM-' . str_pad($p->parent_pinjaman_id, 4, '0', STR_PAD_LEFT),
                    'debit' => 0,
                    'credit' => $p->sisa_pokok_lama,
                ];
            }

            $angsuranPokokArr[] = [
                'tanggal' => $p->tanggal_pinjam,
                'sort_id' => 100000 + $p->id,
                'keterangan' => 'Pencairan Pinjaman (Rp ' . number_format($p->jumlah_pinjam, 0, ',', '.') . ')',
                'ref' => 'PJM-' . str_pad($p->id, 4, '0', STR_PAD_LEFT),
                'debit' => $p->jumlah_pinjam,
                'credit' => 0,
            ];
        }

        // 5c. Pembayaran Angsuran Pokok → KREDIT (piutang anggota berkurang / uang masuk ke koperasi)
        $angsuranPokokQuery = \App\Models\Angsuran::whereHas('pinjaman', function ($q) use ($selectedGuru) {
            $q->where('anggota_id', $selectedGuru->id);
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
                    'debit' => 0,
                    'credit' => $a->pokok_angsuran,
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

        // Hitung total saldo
        $saldoPokok = $entriesSimpananPokok->sum('credit') - $entriesSimpananPokok->sum('debit');
        $saldoWajib = $entriesSimpananWajib->sum('credit') - $entriesSimpananWajib->sum('debit');
        $saldoSukarela = $entriesSimpananSukarela->sum('credit') - $entriesSimpananSukarela->sum('debit');
        $saldoJasa = $entriesJasa->sum('credit') - $entriesJasa->sum('debit');
        $saldoAngsuran = $entriesAngsuranPokok->sum('debit') - $entriesAngsuranPokok->sum('credit');

        return [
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
    }

    /**
     * Daftar anggota guru untuk laporan pembantu (termasuk guru nonaktif yang masih memiliki riwayat transaksi).
     */
    private function getGuruListForLaporan(bool $includeNonaktifWithHistory = true)
    {
        return \App\Models\Anggota::where('jenis_anggota', 'guru')
            ->where(function ($q) use ($includeNonaktifWithHistory) {
                $q->where('status', 'aktif');
                if ($includeNonaktifWithHistory) {
                    $q->orWhere(function ($sub) {
                        $sub->where('status', '!=', 'aktif')
                            ->where(function ($rel) {
                                $rel->whereHas('simpanans')->orWhereHas('pinjamans');
                            });
                    });
                }
            })
            ->orderBy('nama_anggota', 'asc')
            ->get();
    }

    public function bukuBesarPembantu(Request $request)
    {
        // Get all guru members (including nonaktif with transaction history)
        $guruList = $this->getGuruListForLaporan(true);

        $selectedGuru = null;

        // 5 sub buku besar pembantu
        $entriesSimpananPokok = collect();
        $entriesSimpananWajib = collect();
        $entriesSimpananSukarela = collect();
        $entriesJasa = collect();
        $entriesAngsuranPokok = collect();
        $saldoPokok = 0;
        $saldoWajib = 0;
        $saldoSukarela = 0;
        $saldoJasa = 0;
        $saldoAngsuran = 0;

        if ($request->filled('anggota_id')) {
            $selectedGuru = \App\Models\Anggota::find($request->anggota_id);

            if ($selectedGuru) {
                $bukuData = $this->getBukuBesarPembantuData($selectedGuru, $request->start_date, $request->end_date);
                $entriesSimpananPokok = $bukuData['entriesSimpananPokok'];
                $entriesSimpananWajib = $bukuData['entriesSimpananWajib'];
                $entriesSimpananSukarela = $bukuData['entriesSimpananSukarela'];
                $entriesJasa = $bukuData['entriesJasa'];
                $entriesAngsuranPokok = $bukuData['entriesAngsuranPokok'];
                $saldoPokok = $bukuData['saldoPokok'];
                $saldoWajib = $bukuData['saldoWajib'];
                $saldoSukarela = $bukuData['saldoSukarela'];
                $saldoJasa = $bukuData['saldoJasa'];
                $saldoAngsuran = $bukuData['saldoAngsuran'];
            }
        }

        return view('accounting.buku-besar-pembantu', compact(
            'guruList',
            'selectedGuru',
            'entriesSimpananPokok',
            'entriesSimpananWajib',
            'entriesSimpananSukarela',
            'entriesJasa',
            'entriesAngsuranPokok',
            'saldoPokok',
            'saldoWajib',
            'saldoSukarela',
            'saldoJasa',
            'saldoAngsuran'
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

        $bukuData = $this->getBukuBesarPembantuData($selectedGuru, $request->start_date, $request->end_date);

        return view('accounting.buku-besar-pembantu-print', array_merge([
            'selectedGuru' => $selectedGuru,
        ], $bukuData));
    }

    /**
     * Export Buku Besar Pembantu semua guru (aktif dan opsional nonaktif bertransaksi) ke ZIP berisi PDF per anggota.
     */
    public function bukuBesarPembantuExportAll(Request $request)
    {
        $includeNonaktif = $request->boolean('include_nonaktif', true);
        $guruList = $this->getGuruListForLaporan($includeNonaktif);

        if ($guruList->isEmpty()) {
            return redirect()->route('accounting.buku_besar_pembantu')
                ->with('error', 'Tidak ada anggota guru untuk diekspor.');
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
            $bukuData = $this->getBukuBesarPembantuData($guru, $startDate, $endDate);

            // Generate PDF
            $data = array_merge([
                'title' => 'BUKU BESAR PEMBANTU',
                'subtitle' => $subtitle ?: 'Seluruh Periode',
                'selectedGuru' => $guru,
            ], $bukuData);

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
        $data = compact('journals', 'totalDebit', 'totalCredit') + [
            'startDate' => $request->input('start_date'),
            'endDate' => $request->input('end_date'),
        ];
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

        $data = compact('selectedAccount', 'details', 'openingBalance') + [
            'title' => 'BUKU BESAR UTAMA',
            'subtitle' => PeriodeLaporan::rentang($request->input('start_date'), $request->input('end_date')),
        ];
        $format = $request->get('format', 'pdf');
        $filename = 'buku-besar-' . ($selectedAccount ? $selectedAccount->code : 'all');

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.buku-besar', $data, 'Buku Besar'), $filename . '.xlsx');
        }

        $data['rowsPerTable'] = self::PDF_ROWS_PER_TABLE;

        return Pdf::loadView('pdf.buku-besar', $data)->setPaper('a4', 'portrait')->download($filename . '.pdf');
    }

    /**
     * Export Buku Besar Utama semua akun ke ZIP berisi PDF per akun.
     *
     * Dikerjakan bertahap supaya tidak kena batas waktu server (504): tiap request
     * membuat PDF selama kurang lebih BUKU_BESAR_ZIP_BUDGET detik lalu membalas
     * JSON berisi posisi berikutnya. Setelah semua akun selesai, request dengan
     * ?download=1 membungkus PDF menjadi ZIP dan mengunduhnya.
     */
    public function bukuBesarExportAll(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'job' => 'nullable|uuid|required_with:download',
            'offset' => 'nullable|integer|min:0',
        ]);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $job = $request->input('job') ?: (string) Str::uuid();
        $tempDir = storage_path('app/temp/buku-besar-utama-' . $job);

        if ($request->boolean('download')) {
            return $this->downloadBukuBesarZip($tempDir, $startDate, $endDate);
        }

        $accounts = AccountingAccount::orderBy('code', 'asc')->get();

        if ($accounts->isEmpty()) {
            return response()->json(['message' => 'Tidak ada akun akuntansi.'], 422);
        }

        if (!$request->filled('job')) {
            $this->cleanupBukuBesarZipDirs();
        }
        File::ensureDirectoryExists($tempDir);
        @set_time_limit(300);

        $subtitleDate = PeriodeLaporan::rentang($startDate, $endDate);

        $next = (int) $request->input('offset', 0);
        $startedAt = microtime(true);

        // Minimal satu akun per request, berhenti setelah anggaran waktu habis.
        while ($next < $accounts->count()) {
            $this->buildBukuBesarPdf($accounts[$next], $next, $tempDir, $startDate, $endDate, $subtitleDate);
            $next++;

            if (microtime(true) - $startedAt >= self::BUKU_BESAR_ZIP_BUDGET) {
                break;
            }
        }

        return response()->json([
            'job' => $job,
            'next' => $next,
            'total' => $accounts->count(),
        ]);
    }

    private function buildBukuBesarPdf(AccountingAccount $acc, int $index, string $tempDir, ?string $startDate, ?string $endDate, string $subtitleDate): void
    {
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

        $pdf = Pdf::loadView('pdf.buku-besar', [
            'title' => 'BUKU BESAR UTAMA',
            'subtitle' => $acc->code . ' - ' . $acc->name . ' (' . $subtitleDate . ')',
            'selectedAccount' => $acc,
            'details' => $query->get(),
            'openingBalance' => 0,
            'rowsPerTable' => self::PDF_ROWS_PER_TABLE,
        ])->setPaper('a4', 'portrait');

        $safeCode = preg_replace('/[^a-zA-Z0-9\-\_]/', '_', $acc->code);
        $safeName = preg_replace('/[^a-zA-Z0-9\-\_]/', '_', $acc->name);
        $pdfFilename = str_pad($index + 1, 3, '0', STR_PAD_LEFT) . '_' . $safeCode . '_' . $safeName . '.pdf';

        file_put_contents($tempDir . DIRECTORY_SEPARATOR . $pdfFilename, $pdf->output());
    }

    private function downloadBukuBesarZip(string $tempDir, ?string $startDate, ?string $endDate)
    {
        $pdfFiles = File::glob($tempDir . DIRECTORY_SEPARATOR . '*.pdf');

        if (empty($pdfFiles)) {
            return redirect()->route('accounting.buku_besar')
                ->with('error', 'File export sudah tidak tersedia. Silakan export ulang.');
        }

        if ($startDate && $endDate) {
            $periodeLabel = date('d-m-Y', strtotime($startDate)) . '_sd_' . date('d-m-Y', strtotime($endDate));
        } elseif ($startDate) {
            $periodeLabel = 'dari_' . date('d-m-Y', strtotime($startDate));
        } elseif ($endDate) {
            $periodeLabel = 'sd_' . date('d-m-Y', strtotime($endDate));
        } else {
            $periodeLabel = 'semua-periode';
        }

        $zipFilename = 'Buku_Besar_Utama_Semua_Akun_' . $periodeLabel . '.zip';
        $zipPath = $tempDir . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            File::deleteDirectory($tempDir);
            return redirect()->route('accounting.buku_besar')
                ->with('error', 'Gagal membuat file ZIP.');
        }

        foreach ($pdfFiles as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();
        File::delete($pdfFiles);

        return response()->download($zipPath, $zipFilename)->deleteFileAfterSend(true);
    }

    /** Hapus folder sisa export yang sudah lebih dari satu jam. */
    private function cleanupBukuBesarZipDirs(): void
    {
        foreach (File::glob(storage_path('app/temp/buku-besar-utama-*')) as $dir) {
            if (File::isDirectory($dir) && File::lastModified($dir) < time() - 3600) {
                File::deleteDirectory($dir);
            }
        }
    }

    public function neracaExport(Request $request)
    {
        list($years, $selectedYear) = $this->getYearFilter($request);
        $selectedMonth = $this->getMonthFilter($request);
        [$mode, $asOf, $rangeStart] = $this->resolveNeracaPeriod($request);
        if ($asOf) {
            $selectedYear = (int) $asOf->year;
            $selectedMonth = null;
        }

        // Ekspor memuat posisi pada tanggal akhir (mode rentang: posisi akhir periode).
        $positionDate = $this->positionDate($selectedYear, $selectedMonth, $asOf);
        $periodLabel = $this->neracaPeriodLabel($mode === 'rentang' ? 'tanggal' : $mode, $positionDate, null, $selectedMonth);
        $data = array_merge($this->neracaPosition($positionDate), compact('selectedYear', 'selectedMonth', 'periodLabel'));

        $format = $request->get('format', 'pdf');
        $periodStr = $asOf
            ? $positionDate->toDateString()
            : ($selectedMonth ? $selectedYear . '-' . str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) : $selectedYear);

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

        $tbData = $this->buildTrialBalanceAndWorksheet((int) $selectedYear, $selectedMonth);
        $worksheet = $tbData['worksheet'];
        $totals = $tbData['totals'];
        $shu = $tbData['shu'];
        $shu_d = $tbData['shu_d'];
        $shu_k = $tbData['shu_k'];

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

        $modalAwal = $this->calculateOpeningEquity($ekuitasAccounts, $selectedYear);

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
        // Penjelasan selisih Neraca: SHU tahun-tahun sebelumnya yang belum ditutup.
        $unclosedShu = $this->unclosedPriorShu((int) $selectedYear);

        return view('accounting.laporan-keseluruhan', compact('compiled', 'availableYears', 'selectedYear', 'selectedMonth', 'unclosedShu'));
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
        $modalAwal = $this->calculateOpeningEquity($ekuitasAccounts, $selectedYear);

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
        $tbData = $this->buildTrialBalanceAndWorksheet((int) $selectedYear, $selectedMonth);

        $neracaSaldoData = [
            'accountBalances' => $tbData['accountBalances'],
            'totalDebit' => $tbData['totalDebit'],
            'totalKredit' => $tbData['totalKredit'],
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
                      ->where('is_opening', false);
                    $this->excludeClosingJournals($q);
                })->sum('debit');
            $sumC = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)
                      ->where('is_opening', false);
                    $this->excludeClosingJournals($q);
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
                      ->where('is_opening', false);
                    $this->excludeClosingJournals($q);
                })->sum('debit');
            $sumC = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function ($q) use ($selectedYear) {
                    $q->whereYear('transaction_date', $selectedYear)
                      ->where('is_opening', false);
                    $this->excludeClosingJournals($q);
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

    /**
     * Halaman Rekapitulasi Saldo Anggota vs Neraca Lajur & Audit Rekonsiliasi Otomatis.
     */
    public function rekapitulasiAnggota(Request $request)
    {
        $data = $this->buildRekapitulasiAndReconciliationData($request);

        return view('accounting.rekapitulasi-anggota', $data);
    }

    /**
     * Export PDF / Excel Rekapitulasi Saldo Anggota beserta Ringkasan Rekonsiliasi Neraca Lajur.
     */
    public function rekapitulasiAnggotaExport(Request $request)
    {
        $data = $this->buildRekapitulasiAndReconciliationData($request);
        $periodStr = $data['selectedMonth']
            ? $data['selectedYear'] . '-' . str_pad((string) $data['selectedMonth'], 2, '0', STR_PAD_LEFT)
            : (string) $data['selectedYear'];

        if ($request->get('format') === 'excel') {
            return Excel::download(
                new RekapAnggotaExport($data),
                'rekapitulasi-anggota-vs-neraca-lajur-' . $periodStr . '.xlsx'
            );
        }

        return Pdf::loadView('pdf.rekapitulasi-anggota', $data)
            ->setPaper('a4', 'landscape')
            ->download('rekapitulasi-anggota-vs-neraca-lajur-' . $periodStr . '.pdf');
    }

    /**
     * Aksi perbaikan rekonsiliasi 1-klik antara Buku Besar Pembantu dan Neraca Lajur.
     */
    public function reconcileSync(Request $request)
    {
        $request->validate([
            'action' => 'required|in:fix_topup_dana_cair,restore_transit_journal,apply_exclude_delete_stale_journal,resync_source_journal,delete_orphan_journal',
            'model_type' => 'nullable|in:Simpanan,Pinjaman,Angsuran',
            'model_id' => 'nullable|integer',
            'transit_id' => 'nullable|integer',
            'journal_id' => 'nullable|integer',
        ]);

        $action = $request->action;
        $accountingService = app(\App\Services\AccountingService::class);

        if ($action === 'fix_topup_dana_cair') {
            $pinjaman = \App\Models\Pinjaman::findOrFail($request->integer('model_id'));
            if (!$pinjaman->isTopup()) {
                return back()->with('error', 'Pinjaman ini bukan merupakan pencairan Top-Up.');
            }
            if (\App\Models\AccountingPeriod::isClosed($pinjaman->tanggal_pinjam)) {
                return back()->with('error', 'Perbaikan gagal: Periode akuntansi pencairan pinjaman ini sudah ditutup (Closed).');
            }
            $expectedDanaCair = (float) $pinjaman->jumlah_pinjam - (float) ($pinjaman->sisa_pokok_lama ?? 0);
            if ($expectedDanaCair <= 0) {
                return back()->with('error', 'Perbaikan otomatis dilewati karena hasil (jumlah_pinjam - sisa_pokok_lama) <= 0. Periksa data pinjaman secara manual.');
            }

            \DB::transaction(function () use ($pinjaman, $expectedDanaCair, $accountingService) {
                $pinjaman->update(['dana_cair' => $expectedDanaCair]);
                $transit = \App\Models\DanaTransit::where('sumber', 'pinjaman')->where('referensi_id', $pinjaman->id)->first();
                if ($transit) {
                    $transit->update(['jumlah' => $expectedDanaCair]);
                }
                $accountingService->syncSourceRecord('Pinjaman', $pinjaman->id, $transit);
            });

            return back()->with('success', 'Berhasil memperbaiki dana_cair Top-Up Pinjaman #' . $pinjaman->id . ' menjadi Rp ' . number_format($expectedDanaCair, 0, ',', '.') . ' dan menyinkronkan jurnal.');
        }

        if ($action === 'restore_transit_journal') {
            $transit = \App\Models\DanaTransit::findOrFail($request->integer('transit_id'));
            if (\App\Models\AccountingPeriod::isClosed($transit->waktu_transaksi)) {
                return back()->with('error', 'Perbaikan gagal: Periode akuntansi transaksi ini sudah ditutup (Closed).');
            }

            \DB::transaction(function () use ($transit, $accountingService) {
                $transit->update([
                    'exclude_mode' => 'none',
                    'exclude_calculation' => false,
                ]);
                $accountingService->syncFromTransit($transit);
            });

            return back()->with('success', 'Status Dana Transit #' . $transit->id . ' dipulihkan ke Hitung Semua dan jurnal akuntansinya telah disinkronkan.');
        }

        if ($action === 'apply_exclude_delete_stale_journal') {
            $transit = \App\Models\DanaTransit::findOrFail($request->integer('transit_id'));
            if (\App\Models\AccountingPeriod::isClosed($transit->waktu_transaksi)) {
                return back()->with('error', 'Perbaikan gagal: Periode akuntansi transaksi ini sudah ditutup (Closed).');
            }

            \DB::transaction(function () use ($transit, $accountingService) {
                $accountingService->syncFromTransit($transit);
            });

            return back()->with('success', 'Jurnal lama untuk transaksi berstatus "' . $transit->exclude_mode . '" (Dana Transit #' . $transit->id . ') berhasil dibersihkan.');
        }

        if ($action === 'resync_source_journal') {
            $modelType = $request->string('model_type')->toString();
            $modelId = $request->integer('model_id');
            if ($modelType === 'Simpanan') {
                $record = \App\Models\Simpanan::findOrFail($modelId);
                $date = $record->waktu_transaksi;
            } elseif ($modelType === 'Pinjaman') {
                $record = \App\Models\Pinjaman::findOrFail($modelId);
                $date = $record->tanggal_pinjam;
            } elseif ($modelType === 'Angsuran') {
                $record = \App\Models\Angsuran::findOrFail($modelId);
                $date = $record->waktu_bayar;
            } else {
                return back()->with('error', 'Jenis sumber tidak valid.');
            }

            if (\App\Models\AccountingPeriod::isClosed($date)) {
                return back()->with('error', 'Sinkronisasi gagal: Periode akuntansi transaksi ini sudah ditutup (Closed).');
            }

            \DB::transaction(function () use ($accountingService, $modelType, $modelId) {
                $accountingService->syncSourceRecord($modelType, $modelId);
            });

            return back()->with('success', "Jurnal $modelType #$modelId berhasil disinkronkan ulang dengan data sumber.");
        }

        // delete_orphan_journal
        $journal = AccountingJournal::withoutGlobalScopes()->findOrFail($request->integer('journal_id'));
        if (!in_array($journal->source_model, ['Simpanan', 'Pinjaman', 'Angsuran'], true)) {
            return back()->with('error', 'Hanya jurnal yatim yang berasal dari Simpanan/Pinjaman/Angsuran yang boleh dihapus lewat menu ini.');
        }
        if (\App\Models\AccountingPeriod::isClosed($journal->transaction_date)) {
            return back()->with('error', 'Penghapusan gagal: Periode akuntansi jurnal tersebut sudah ditutup (Closed).');
        }

        $sourceExists = match ($journal->source_model) {
            'Simpanan' => \App\Models\Simpanan::where('id', $journal->source_id)->exists(),
            'Pinjaman' => \App\Models\Pinjaman::where('id', $journal->source_id)->exists(),
            'Angsuran' => \App\Models\Angsuran::whereHas('pinjaman')->where('id', $journal->source_id)->exists(),
            default => false,
        };
        if ($sourceExists) {
            return back()->with('error', 'Data sumber masih ada; gunakan tombol Sinkronkan Jurnal alih-alih hapus jurnal yatim.');
        }

        \DB::transaction(function () use ($journal) {
            AccountingJournalDetail::withoutGlobalScopes()->where('accounting_journal_id', $journal->id)->delete();
            $journal->delete();
        });

        return back()->with('success', 'Jurnal yatim (' . $journal->reference_code . ') berhasil dihapus dari Neraca Lajur.');
    }

    private function buildRekapitulasiAndReconciliationData(Request $request): array
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);
        $selectedYear = (int) $selectedYear;
        $selectedMonth = $this->getMonthFilter($request);
        $statusFilter = in_array($request->get('status'), ['semua', 'aktif', 'nonaktif'], true) ? $request->get('status') : 'semua';
        $search = trim((string) $request->get('search', ''));

        $maxDate = $selectedMonth
            ? \Carbon\Carbon::create($selectedYear, $selectedMonth)->endOfMonth()->toDateString()
            : ($selectedYear . '-12-31');

        $accountMeta = [
            '3.1.1' => ['member_label' => 'Simpanan Pokok', 'normal' => 'kredit', 'member_key' => 'simp_pokok'],
            '3.1.2' => ['member_label' => 'Simpanan Wajib', 'normal' => 'kredit', 'member_key' => 'simp_wajib'],
            '2.1.1' => ['member_label' => 'Simpanan Sukarela', 'normal' => 'kredit', 'member_key' => 'simp_sukarela'],
            '4.1.1' => ['member_label' => 'Jasa Pinjaman', 'normal' => 'kredit', 'member_key' => 'jasa_pinjaman'],
            '1.1.2' => ['member_label' => 'Sisa Pinjaman (Pokok)', 'normal' => 'debit', 'member_key' => 'sisa_pinjaman'],
        ];

        $tbData = $this->buildTrialBalanceAndWorksheet($selectedYear, $selectedMonth);
        $worksheetByCode = collect($tbData['worksheet'])->keyBy('code');
        $trackedAccounts = AccountingAccount::whereIn('code', array_keys($accountMeta))->get()->keyBy('code');

        $glBalancesByCode = [];
        foreach ($accountMeta as $code => $meta) {
            $wsRow = $worksheetByCode->get($code);
            if ($wsRow) {
                $glBalancesByCode[$code] = $meta['normal'] === 'debit'
                    ? ((float) $wsRow['ns_d'] - (float) $wsRow['ns_k'])
                    : ((float) $wsRow['ns_k'] - (float) $wsRow['ns_d']);
            } else {
                $glBalancesByCode[$code] = 0.0;
            }
        }

        // Aggregasi semua transaksi anggota <= $maxDate (3 query efisien dengan global scope exclude_admin_operator aktif)
        $simpanans = \App\Models\Simpanan::whereIn('jenis_simpanan', ['pokok', 'wajib', 'sukarela'])
            ->whereDate('waktu_transaksi', '<=', $maxDate)
            ->get();

        $pinjamans = \App\Models\Pinjaman::whereDate('tanggal_pinjam', '<=', $maxDate)
            ->get();

        $angsurans = \App\Models\Angsuran::whereDate('waktu_bayar', '<=', $maxDate)
            ->whereHas('pinjaman')
            ->with('pinjaman:id,anggota_id')
            ->get();

        $memberStats = [];
        $ensureMemberSlot = function (int $anggotaId) use (&$memberStats) {
            if (!isset($memberStats[$anggotaId])) {
                $memberStats[$anggotaId] = [
                    'simp_pokok' => 0.0,
                    'simp_wajib' => 0.0,
                    'simp_sukarela' => 0.0,
                    'jasa_pinjaman' => 0.0,
                    'pinjaman_net' => 0.0,
                    'angsuran_pokok' => 0.0,
                    'has_tx' => false,
                ];
            }
        };

        foreach ($simpanans as $s) {
            $ensureMemberSlot((int) $s->anggota_id);
            $signed = $s->jenis_transaksi === 'masuk' ? (float) $s->jumlah : -(float) $s->jumlah;
            $key = 'simp_' . $s->jenis_simpanan;
            $memberStats[(int) $s->anggota_id][$key] += $signed;
            $memberStats[(int) $s->anggota_id]['has_tx'] = true;
        }

        foreach ($pinjamans as $p) {
            $ensureMemberSlot((int) $p->anggota_id);
            $memberStats[(int) $p->anggota_id]['pinjaman_net'] += (float) $p->jumlah_pinjam - (float) ($p->sisa_pokok_lama ?? 0);
            $memberStats[(int) $p->anggota_id]['has_tx'] = true;
        }

        foreach ($angsurans as $a) {
            if (!$a->pinjaman) {
                continue;
            }
            $aid = (int) $a->pinjaman->anggota_id;
            $ensureMemberSlot($aid);
            $memberStats[$aid]['angsuran_pokok'] += (float) $a->pokok_angsuran;
            $memberStats[$aid]['jasa_pinjaman'] += (float) $a->bunga_jasa;
            $memberStats[$aid]['has_tx'] = true;
        }

        $allGurus = \App\Models\Anggota::where('jenis_anggota', 'guru')
            ->orderBy('nama_anggota', 'asc')
            ->get();

        $zeroTotals = fn () => [
            'count' => 0,
            'simp_pokok' => 0.0,
            'simp_wajib' => 0.0,
            'simp_sukarela' => 0.0,
            'jumlah_simpanan' => 0.0,
            'jasa_pinjaman' => 0.0,
            'sisa_pinjaman' => 0.0,
        ];

        $aktifTotals = $zeroTotals();
        $nonaktifTotals = $zeroTotals();
        $allGuruTotals = $zeroTotals();
        $filteredTotals = $zeroTotals();
        $allRows = [];
        $filteredRows = [];

        foreach ($allGurus as $guru) {
            $stat = $memberStats[$guru->id] ?? [
                'simp_pokok' => 0.0,
                'simp_wajib' => 0.0,
                'simp_sukarela' => 0.0,
                'jasa_pinjaman' => 0.0,
                'pinjaman_net' => 0.0,
                'angsuran_pokok' => 0.0,
                'has_tx' => false,
            ];

            $isAktif = $guru->status === 'aktif';
            // Guru nonaktif tanpa histori transaksi sama sekali tidak perlu memenuhi daftar utama
            if (!$isAktif && !$stat['has_tx']) {
                continue;
            }

            $simpPokok = (float) $stat['simp_pokok'];
            $simpWajib = (float) $stat['simp_wajib'];
            $simpSukarela = (float) $stat['simp_sukarela'];
            $jumlahSimpanan = $simpPokok + $simpWajib + $simpSukarela;
            $jasaPinjaman = (float) $stat['jasa_pinjaman'];
            $sisaPinjaman = (float) $stat['pinjaman_net'] - (float) $stat['angsuran_pokok'];

            $row = [
                'id' => $guru->id,
                'kode_anggota' => $guru->kode_anggota,
                'nama_anggota' => $guru->nama_anggota,
                'status' => $guru->status,
                'simp_pokok' => $simpPokok,
                'simp_wajib' => $simpWajib,
                'simp_sukarela' => $simpSukarela,
                'jumlah_simpanan' => $jumlahSimpanan,
                'jasa_pinjaman' => $jasaPinjaman,
                'sisa_pinjaman' => $sisaPinjaman,
                'has_tx' => $stat['has_tx'],
            ];

            $allRows[] = $row;

            $addToBucket = function (array &$bucket) use ($row) {
                $bucket['count']++;
                $bucket['simp_pokok'] += $row['simp_pokok'];
                $bucket['simp_wajib'] += $row['simp_wajib'];
                $bucket['simp_sukarela'] += $row['simp_sukarela'];
                $bucket['jumlah_simpanan'] += $row['jumlah_simpanan'];
                $bucket['jasa_pinjaman'] += $row['jasa_pinjaman'];
                $bucket['sisa_pinjaman'] += $row['sisa_pinjaman'];
            };

            $addToBucket($allGuruTotals);
            if ($isAktif) {
                $addToBucket($aktifTotals);
            } else {
                $addToBucket($nonaktifTotals);
            }

            if ($statusFilter === 'aktif' && !$isAktif) {
                continue;
            }
            if ($statusFilter === 'nonaktif' && $isAktif) {
                continue;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower($guru->kode_anggota . ' ' . $guru->nama_anggota);
                if (!str_contains($haystack, $needle)) {
                    continue;
                }
            }

            $filteredRows[] = $row;
            $addToBucket($filteredTotals);
        }

        // Cek apakah ada transaksi setelah cutoff tanggal $maxDate
        $futureTxCount = \App\Models\Simpanan::whereIn('jenis_simpanan', ['pokok', 'wajib', 'sukarela'])->whereDate('waktu_transaksi', '>', $maxDate)->count()
            + \App\Models\Pinjaman::whereDate('tanggal_pinjam', '>', $maxDate)->count()
            + \App\Models\Angsuran::whereHas('pinjaman')->whereDate('waktu_bayar', '>', $maxDate)->count();

        $audit = $this->detectReconciliationDiscrepancies(
            $selectedYear,
            $selectedMonth,
            $maxDate,
            $accountMeta,
            $trackedAccounts,
            $tbData['openingOverrideCodes'],
            $simpanans,
            $pinjamans,
            $angsurans
        );

        // Urutkan temuan mengikuti urutan akun di tabel ringkasan.
        $urutanAkun = array_flip(array_keys($accountMeta));
        usort($audit['items'], fn ($a, $b) => $urutanAkun[$a['account_code']] <=> $urutanAkun[$b['account_code']]);
        $temuanPerAkun = collect($audit['items'])->groupBy('account_code');

        $reconciliationSummary = [];
        foreach ($accountMeta as $code => $meta) {
            $accObj = $trackedAccounts->get($code);
            $mAktif = $aktifTotals[$meta['member_key']];
            $mNonaktif = $nonaktifTotals[$meta['member_key']];
            $mTotal = $allGuruTotals[$meta['member_key']];
            $glVal = $glBalancesByCode[$code] ?? 0.0;
            $diffVsAll = round($glVal - $mTotal, 2);
            $diffVsAktif = round($glVal - $mAktif, 2);
            $explained = round($audit['explainedByCode'][$code] ?? 0.0, 2);

            $reconciliationSummary[$code] = [
                'code' => $code,
                'account_name' => $accObj ? $accObj->name : $meta['member_label'],
                'member_label' => $meta['member_label'],
                'member_aktif' => $mAktif,
                'member_nonaktif' => $mNonaktif,
                'member_total' => $mTotal,
                'neraca_lajur' => $glVal,
                'diff_vs_all' => $diffVsAll,
                'diff_vs_aktif' => $diffVsAktif,
                'explained_diff' => $explained,
                'residual_diff' => round($diffVsAll - $explained, 2),
                'keterangan' => KeteranganSelisih::ringkas($temuanPerAkun->get($code, collect())->all()),
            ];
        }

        $totalSimpananSummary = [
            'member_aktif' => $aktifTotals['jumlah_simpanan'],
            'member_nonaktif' => $nonaktifTotals['jumlah_simpanan'],
            'member_total' => $allGuruTotals['jumlah_simpanan'],
            'neraca_lajur' => ($glBalancesByCode['3.1.1'] ?? 0) + ($glBalancesByCode['3.1.2'] ?? 0) + ($glBalancesByCode['2.1.1'] ?? 0),
        ];
        $totalSimpananSummary['diff_vs_all'] = round($totalSimpananSummary['neraca_lajur'] - $totalSimpananSummary['member_total'], 2);
        $totalSimpananSummary['diff_vs_aktif'] = round($totalSimpananSummary['neraca_lajur'] - $totalSimpananSummary['member_aktif'], 2);

        return compact(
            'availableYears',
            'selectedYear',
            'selectedMonth',
            'maxDate',
            'statusFilter',
            'search',
            'filteredRows',
            'filteredTotals',
            'aktifTotals',
            'nonaktifTotals',
            'allGuruTotals',
            'reconciliationSummary',
            'totalSimpananSummary',
            'futureTxCount',
            'audit'
        );
    }

    /**
     * Audit mendetail penyebab selisih (GL Neraca Lajur - Total Rekapitulasi Anggota) pada 5 akun anggota.
     */
    private function detectReconciliationDiscrepancies(
        int $selectedYear,
        ?int $selectedMonth,
        string $maxDate,
        array $accountMeta,
        $trackedAccounts,
        array $openingOverrideCodes,
        $simpanans,
        $pinjamans,
        $angsurans
    ): array {
        $items = [];
        $explainedByCode = array_fill_keys(array_keys($accountMeta), 0.0);

        $trackedIdToCode = [];
        foreach ($accountMeta as $code => $meta) {
            if ($acc = $trackedAccounts->get($code)) {
                $trackedIdToCode[$acc->id] = $code;
            }
        }

        $computeTrackedImpacts = function ($details) use ($trackedIdToCode, $accountMeta): array {
            $impacts = [];
            foreach ($details as $d) {
                if (!isset($trackedIdToCode[$d->accounting_account_id])) {
                    continue;
                }
                $code = $trackedIdToCode[$d->accounting_account_id];
                $val = $accountMeta[$code]['normal'] === 'debit'
                    ? ((float) $d->debit - (float) $d->credit)
                    : ((float) $d->credit - (float) $d->debit);
                $impacts[$code] = ($impacts[$code] ?? 0.0) + $val;
            }
            return $impacts;
        };

        $isCodeIncludedInGl = function ($journal, string $code) use ($selectedYear, $openingOverrideCodes): bool {
            if ($journal->source_model === 'Closing') {
                return false;
            }
            if (in_array($code, $openingOverrideCodes, true)) {
                return (int) date('Y', strtotime($journal->transaction_date)) === $selectedYear;
            }
            return true;
        };

        // 0. Jika terdapat Saldo Awal (SA-YYYY) untuk salah satu dari 5 akun, bandingkan nilainya vs mutasi historis < tahun terpilih
        if (!empty($openingOverrideCodes)) {
            $yearOpeningJournals = AccountingJournal::with('details')
                ->whereYear('transaction_date', $selectedYear)
                ->where('is_opening', true)
                ->get();

            $openingNetByCode = array_fill_keys(array_keys($accountMeta), 0.0);
            foreach ($yearOpeningJournals as $oj) {
                foreach ($computeTrackedImpacts($oj->details) as $code => $val) {
                    $openingNetByCode[$code] += $val;
                }
            }

            $preYearcutoff = $selectedYear . '-01-01';
            $preYearMemberNetByCode = array_fill_keys(array_keys($accountMeta), 0.0);
            foreach ($simpanans as $s) {
                if ($s->waktu_transaksi < $preYearcutoff) {
                    $c = $s->jenis_simpanan === 'pokok' ? '3.1.1' : ($s->jenis_simpanan === 'wajib' ? '3.1.2' : '2.1.1');
                    $preYearMemberNetByCode[$c] += $s->jenis_transaksi === 'masuk' ? (float) $s->jumlah : -(float) $s->jumlah;
                }
            }
            foreach ($pinjamans as $p) {
                if ($p->tanggal_pinjam < $preYearcutoff) {
                    $preYearMemberNetByCode['1.1.2'] += (float) $p->jumlah_pinjam - (float) ($p->sisa_pokok_lama ?? 0);
                }
            }
            foreach ($angsurans as $a) {
                if ($a->waktu_bayar < $preYearcutoff) {
                    $preYearMemberNetByCode['1.1.2'] -= (float) $a->pokok_angsuran;
                    $preYearMemberNetByCode['4.1.1'] += (float) $a->bunga_jasa;
                }
            }

            foreach ($openingOverrideCodes as $code) {
                if (!isset($accountMeta[$code])) {
                    continue;
                }
                $diffSa = round($openingNetByCode[$code] - $preYearMemberNetByCode[$code], 2);
                if (abs($diffSa) > 0.01) {
                    $explainedByCode[$code] += $diffSa;
                    $items[] = [
                        'category' => 'saldo_awal_override',
                        'severity' => 'info',
                        'title' => "Override Saldo Awal Tahun {$selectedYear} ({$code})",
                        'description' => "Akun {$code} menggunakan Saldo Awal {$selectedYear} sebesar Rp " . number_format($openingNetByCode[$code], 0, ',', '.') . " (menggantikan total historis anggota pra-{$selectedYear} sebesar Rp " . number_format($preYearMemberNetByCode[$code], 0, ',', '.') . ").",
                        'account_code' => $code,
                        'gl_amount' => $openingNetByCode[$code],
                        'member_amount' => $preYearMemberNetByCode[$code],
                        'impact' => $diffSa,
                        'action' => null,
                    ];
                }
            }
        }

        // Map DanaTransit sumber anggota
        $transitsByKey = \App\Models\DanaTransit::whereIn('sumber', ['simpanan', 'pinjaman', 'angsuran'])
            ->get()
            ->keyBy(fn ($t) => $t->sumber . ':' . $t->referensi_id);

        // Semua jurnal GL-visible <= $maxDate (kecuali Closing)
        $glJournals = AccountingJournal::with('details')
            ->whereDate('transaction_date', '<=', $maxDate)
            ->get()
            ->filter(fn ($j) => $j->source_model !== 'Closing');

        $glJournalsBySource = [];
        foreach ($glJournals as $j) {
            if (in_array($j->source_model, ['Simpanan', 'Pinjaman', 'Angsuran'], true) && $j->source_id) {
                $key = $j->source_model . ':' . $j->source_id;
                $glJournalsBySource[$key][] = $j;
            }
        }

        $computeEffectiveGlForSource = function (string $sourceKey, array $codes) use ($glJournalsBySource, $computeTrackedImpacts, $isCodeIncludedInGl): array {
            $res = array_fill_keys($codes, 0.0);
            $journals = $glJournalsBySource[$sourceKey] ?? [];
            foreach ($journals as $j) {
                $impacts = $computeTrackedImpacts($j->details);
                foreach ($codes as $code) {
                    if ($isCodeIncludedInGl($j, $code)) {
                        $res[$code] += $impacts[$code] ?? 0.0;
                    }
                }
            }
            return [$res, count($journals) > 0];
        };

        // Map non-guru / anggota lookup (untuk cek anomali)
        $anggotaNames = \App\Models\Anggota::withoutGlobalScopes()
            ->pluck('nama_anggota', 'id');
        $nonGuruIds = \App\Models\Anggota::where('jenis_anggota', '!=', 'guru')->pluck('id')->all();

        // Track member items that fall under is_opening year exclusion (so pre-$selectedYear diffs are handled cleanly by block 0!)
        $isPreOverrideYear = function (string $date, string $code) use ($selectedYear, $openingOverrideCodes): bool {
            return in_array($code, $openingOverrideCodes, true)
                && ((int) date('Y', strtotime($date)) < $selectedYear);
        };

        // 1. Audit Simpanan Pokok / Wajib / Sukarela
        foreach ($simpanans as $s) {
            $code = $s->jenis_simpanan === 'pokok' ? '3.1.1' : ($s->jenis_simpanan === 'wajib' ? '3.1.2' : '2.1.1');
            $namaAnggota = $anggotaNames[$s->anggota_id] ?? ('Anggota #' . $s->anggota_id);

            if (in_array((int) $s->anggota_id, $nonGuruIds, true)) {
                // Non-guru tercatat pada simpanan guru -> masuk GL tapi tidak masuk rekap guru!
                list($actualMap) = $computeEffectiveGlForSource('Simpanan:' . $s->id, [$code]);
                $actualGl = $actualMap[$code];
                if (abs($actualGl) > 0.01) {
                    $explainedByCode[$code] += $actualGl;
                    $items[] = [
                        'category' => 'non_guru_member',
                        'severity' => 'warning',
                        'title' => "Simpanan {$s->jenis_simpanan} pada Anggota Non-Guru ({$namaAnggota})",
                        'description' => "Simpanan #{$s->id} ({$s->waktu_transaksi}) masuk ke akun {$code} di Neraca Lajur, tetapi anggota ini bukan berjenis 'guru'.",
                        'account_code' => $code,
                        'gl_amount' => $actualGl,
                        'member_amount' => 0.0,
                        'impact' => $actualGl,
                        'action' => null,
                    ];
                }
                continue;
            }

            if ($isPreOverrideYear($s->waktu_transaksi, $code)) {
                continue;
            }

            $expectedMember = $s->jenis_transaksi === 'masuk' ? (float) $s->jumlah : -(float) $s->jumlah;
            list($actualMap, $hasJournal) = $computeEffectiveGlForSource('Simpanan:' . $s->id, [$code]);
            $actualGl = $actualMap[$code];
            $dt = $transitsByKey->get('simpanan:' . $s->id);
            $isExcluded = $dt && ($dt->exclude_calculation || in_array($dt->exclude_mode, ['journal', 'all'], true));

            if ($isExcluded) {
                $impact = round($actualGl - $expectedMember, 2);
                $explainedByCode[$code] += $impact;
                $items[] = [
                    'category' => 'dana_transit_exclude',
                    'severity' => $hasJournal ? 'danger' : 'warning',
                    'title' => $hasJournal
                        ? "Status Dana Transit '{$dt->exclude_mode}', tapi Jurnal Simpanan #{$s->id} Masih Ada ({$namaAnggota})"
                        : "Simpanan #{$s->id} ({$namaAnggota}) di-set '{$dt->exclude_mode}' di Dana Transit",
                    'description' => $hasJournal
                        ? "Dana Transit #{$dt->id} berstatus '{$dt->exclude_mode}' namun jurnal lamanya belum terhapus sehingga kedua sisi masih mencatat transaksi ini."
                        : "Buku Besar Pembantu tetap menghitung simpanan ini (Rp " . number_format($expectedMember, 0, ',', '.') . "), sedangkan jurnal Neraca Lajur dinonaktifkan oleh status Dana Transit #{$dt->id}.",
                    'account_code' => $code,
                    'gl_amount' => $actualGl,
                    'member_amount' => $expectedMember,
                    'impact' => $impact,
                    'action' => $hasJournal ? 'apply_exclude_delete_stale_journal' : 'restore_transit_journal',
                    'alt_action' => $hasJournal ? 'restore_transit_journal' : null,
                    'is_closed' => \App\Models\AccountingPeriod::isClosed($dt->waktu_transaksi),
                    'transit_id' => $dt->id,
                    'model_type' => 'Simpanan',
                    'model_id' => $s->id,
                ];
            } elseif (!$hasJournal || abs($actualGl - $expectedMember) > 0.01) {
                $impact = round($actualGl - $expectedMember, 2);
                $explainedByCode[$code] += $impact;
                $items[] = [
                    'category' => 'source_journal_mismatch',
                    'severity' => 'danger',
                    'title' => "Jurnal Simpanan #{$s->id} ({$namaAnggota}) Tidak Sinkron",
                    'description' => "Simpanan {$s->jenis_simpanan} tanggal {$s->waktu_transaksi} bernilai Rp " . number_format($expectedMember, 0, ',', '.') . ", tetapi jurnal di Neraca Lajur bernilai Rp " . number_format($actualGl, 0, ',', '.') . ".",
                    'account_code' => $code,
                    'gl_amount' => $actualGl,
                    'member_amount' => $expectedMember,
                    'impact' => $impact,
                    'action' => 'resync_source_journal',
                    'is_closed' => \App\Models\AccountingPeriod::isClosed($s->waktu_transaksi),
                    'model_type' => 'Simpanan',
                    'model_id' => $s->id,
                ];
            }
        }

        // 2. Audit Pinjaman (termasuk korupsi dana_cair Top-Up seperti Pinjaman #70)
        foreach ($pinjamans as $p) {
            $code = '1.1.2';
            $namaAnggota = $anggotaNames[$p->anggota_id] ?? ('Anggota #' . $p->anggota_id);

            if (in_array((int) $p->anggota_id, $nonGuruIds, true)) {
                list($actualMap) = $computeEffectiveGlForSource('Pinjaman:' . $p->id, [$code]);
                $actualGl = $actualMap[$code];
                if (abs($actualGl) > 0.01) {
                    $explainedByCode[$code] += $actualGl;
                    $items[] = [
                        'category' => 'non_guru_member',
                        'severity' => 'warning',
                        'title' => "Pinjaman pada Anggota Non-Guru ({$namaAnggota})",
                        'description' => "Pinjaman #{$p->id} ({$p->tanggal_pinjam}) tercatat pada akun 1.1.2 di Neraca Lajur, tetapi anggota ini bukan 'guru'.",
                        'account_code' => $code,
                        'gl_amount' => $actualGl,
                        'member_amount' => 0.0,
                        'impact' => $actualGl,
                        'action' => null,
                    ];
                }
                continue;
            }

            if ($isPreOverrideYear($p->tanggal_pinjam, $code)) {
                continue;
            }

            $expectedMember = (float) $p->jumlah_pinjam - (float) ($p->sisa_pokok_lama ?? 0);
            list($actualMap, $hasJournal) = $computeEffectiveGlForSource('Pinjaman:' . $p->id, [$code]);
            $actualGl = $actualMap[$code];
            $dt = $transitsByKey->get('pinjaman:' . $p->id);
            $isExcluded = $dt && ($dt->exclude_calculation || in_array($dt->exclude_mode, ['journal', 'all'], true));

            if ($p->isTopup() && abs((float) $p->dana_cair - $expectedMember) > 0.01) {
                $impact = round($actualGl - $expectedMember, 2);
                $explainedByCode[$code] += $impact;
                $items[] = [
                    'category' => 'corrupted_topup_dana_cair',
                    'severity' => 'danger',
                    'title' => "Data dana_cair Top-Up Pinjaman #{$p->id} ({$namaAnggota}) Tidak Konsisten",
                    'description' => "Pinjaman Top-Up #{$p->id} ({$p->tanggal_pinjam}): Total Pinjaman Rp " . number_format($p->jumlah_pinjam, 0, ',', '.') . " dengan Sisa Pokok Lama Rp " . number_format($p->sisa_pokok_lama, 0, ',', '.') . ", seharusnya dana_cair = Rp " . number_format($expectedMember, 0, ',', '.') . ", tetapi tersimpan Rp " . number_format($p->dana_cair, 0, ',', '.') . ".",
                    'account_code' => $code,
                    'gl_amount' => $actualGl,
                    'member_amount' => $expectedMember,
                    'impact' => $impact,
                    'action' => 'fix_topup_dana_cair',
                    'is_closed' => \App\Models\AccountingPeriod::isClosed($p->tanggal_pinjam),
                    'model_type' => 'Pinjaman',
                    'model_id' => $p->id,
                ];
            } elseif ($isExcluded) {
                $impact = round($actualGl - $expectedMember, 2);
                $explainedByCode[$code] += $impact;
                $items[] = [
                    'category' => 'dana_transit_exclude',
                    'severity' => $hasJournal ? 'danger' : 'warning',
                    'title' => $hasJournal
                        ? "Status Dana Transit '{$dt->exclude_mode}', tapi Jurnal Pinjaman #{$p->id} Masih Ada ({$namaAnggota})"
                        : "Pinjaman #{$p->id} ({$namaAnggota}) di-set '{$dt->exclude_mode}' di Dana Transit",
                    'description' => $hasJournal
                        ? "Dana Transit #{$dt->id} berstatus '{$dt->exclude_mode}' (Rp " . number_format($p->dana_cair, 0, ',', '.') . ") namun jurnal lamanya masih tercatat di Neraca Lajur."
                        : "Buku Besar Pembantu tetap menghitung pencairan bersih Rp " . number_format($expectedMember, 0, ',', '.') . " ke Sisa Pinjaman, sedangkan jurnal 1.1.2 dinonaktifkan oleh status Dana Transit #{$dt->id} ('{$dt->exclude_mode}').",
                    'account_code' => $code,
                    'gl_amount' => $actualGl,
                    'member_amount' => $expectedMember,
                    'impact' => $impact,
                    'action' => $hasJournal ? 'apply_exclude_delete_stale_journal' : 'restore_transit_journal',
                    'alt_action' => $hasJournal ? 'restore_transit_journal' : null,
                    'is_closed' => \App\Models\AccountingPeriod::isClosed($dt->waktu_transaksi),
                    'transit_id' => $dt->id,
                    'model_type' => 'Pinjaman',
                    'model_id' => $p->id,
                ];
            } elseif (!$hasJournal || abs($actualGl - $expectedMember) > 0.01) {
                $impact = round($actualGl - $expectedMember, 2);
                $explainedByCode[$code] += $impact;
                $items[] = [
                    'category' => 'source_journal_mismatch',
                    'severity' => 'danger',
                    'title' => "Jurnal Pinjaman #{$p->id} ({$namaAnggota}) Tidak Sinkron",
                    'description' => "Pinjaman tanggal {$p->tanggal_pinjam} bernilai bersih Rp " . number_format($expectedMember, 0, ',', '.') . ", tetapi jurnal 1.1.2 di Neraca Lajur tercatat Rp " . number_format($actualGl, 0, ',', '.') . ".",
                    'account_code' => $code,
                    'gl_amount' => $actualGl,
                    'member_amount' => $expectedMember,
                    'impact' => $impact,
                    'action' => 'resync_source_journal',
                    'is_closed' => \App\Models\AccountingPeriod::isClosed($p->tanggal_pinjam),
                    'model_type' => 'Pinjaman',
                    'model_id' => $p->id,
                ];
            }
        }

        // 3. Audit Angsuran (1.1.2 Piutang Pokok & 4.1.1 Jasa Pinjaman)
        foreach ($angsurans as $a) {
            $aid = (int) ($a->pinjaman->anggota_id ?? 0);
            $namaAnggota = $anggotaNames[$aid] ?? ('Anggota #' . $aid);
            $isNonGuru = in_array($aid, $nonGuruIds, true);

            list($actualMap, $hasJournal) = $computeEffectiveGlForSource('Angsuran:' . $a->id, ['1.1.2', '4.1.1']);
            $dt = $transitsByKey->get('angsuran:' . $a->id);
            $isExcluded = $dt && ($dt->exclude_calculation || in_array($dt->exclude_mode, ['journal', 'all'], true));

            foreach (['1.1.2' => -(float) $a->pokok_angsuran, '4.1.1' => (float) $a->bunga_jasa] as $code => $expectedVal) {
                if (!$isNonGuru && $isPreOverrideYear($a->waktu_bayar, $code)) {
                    continue;
                }
                $expectedMember = $isNonGuru ? 0.0 : $expectedVal;
                $actualGl = $actualMap[$code];
                if (abs($expectedMember) < 0.01 && abs($actualGl) < 0.01) {
                    continue;
                }

                $impact = round($actualGl - $expectedMember, 2);
                if ($isNonGuru) {
                    $explainedByCode[$code] += $impact;
                    $items[] = [
                        'category' => 'non_guru_member',
                        'severity' => 'warning',
                        'title' => "Angsuran pada Anggota Non-Guru ({$namaAnggota})",
                        'description' => "Angsuran #{$a->id} ({$a->waktu_bayar}) masuk ke {$code} Neraca Lajur, tetapi anggota bukan 'guru'.",
                        'account_code' => $code,
                        'gl_amount' => $actualGl,
                        'member_amount' => 0.0,
                        'impact' => $impact,
                        'action' => null,
                    ];
                } elseif ($isExcluded) {
                    $explainedByCode[$code] += $impact;
                    $items[] = [
                        'category' => 'dana_transit_exclude',
                        'severity' => $hasJournal ? 'danger' : 'warning',
                        'title' => $hasJournal
                            ? "Status Dana Transit '{$dt->exclude_mode}', tapi Jurnal Angsuran #{$a->id} Masih Ada ({$namaAnggota})"
                            : "Angsuran #{$a->id} ({$namaAnggota}) di-set '{$dt->exclude_mode}' di Dana Transit",
                        'description' => "Komponen akun {$code} pada Angsuran #{$a->id} ({$a->waktu_bayar}) sebesar Rp " . number_format($expectedMember, 0, ',', '.') . " berstatus Dana Transit '{$dt->exclude_mode}'.",
                        'account_code' => $code,
                        'gl_amount' => $actualGl,
                        'member_amount' => $expectedMember,
                        'impact' => $impact,
                        'action' => $hasJournal ? 'apply_exclude_delete_stale_journal' : 'restore_transit_journal',
                        'alt_action' => $hasJournal ? 'restore_transit_journal' : null,
                        'is_closed' => \App\Models\AccountingPeriod::isClosed($dt->waktu_transaksi),
                        'transit_id' => $dt->id,
                        'model_type' => 'Angsuran',
                        'model_id' => $a->id,
                    ];
                } elseif (!$hasJournal || abs($impact) > 0.01) {
                    $explainedByCode[$code] += $impact;
                    $items[] = [
                        'category' => 'source_journal_mismatch',
                        'severity' => 'danger',
                        'title' => "Jurnal Angsuran #{$a->id} ({$namaAnggota}) Tidak Sinkron pada Akun {$code}",
                        'description' => "Angsuran tanggal {$a->waktu_bayar} berbeda antara Buku Besar Pembantu (Rp " . number_format($expectedMember, 0, ',', '.') . ") dan Neraca Lajur (Rp " . number_format($actualGl, 0, ',', '.') . ").",
                        'account_code' => $code,
                        'gl_amount' => $actualGl,
                        'member_amount' => $expectedMember,
                        'impact' => $impact,
                        'action' => 'resync_source_journal',
                        'is_closed' => \App\Models\AccountingPeriod::isClosed($a->waktu_bayar),
                        'model_type' => 'Angsuran',
                        'model_id' => $a->id,
                    ];
                }
            }
        }

        // 4. Audit Jurnal Yatim (Orphan) & Jurnal Manual/Direct GL pada 5 akun anggota
        $existingSimpananIds = array_flip($simpanans->pluck('id')->all());
        $existingPinjamanIds = array_flip($pinjamans->pluck('id')->all());
        $existingAngsuranIds = array_flip($angsurans->pluck('id')->all());

        // Juga ambil semua ID tanpa batasan tanggal <= $maxDate untuk membedakan yatim vs beda periode tanggal
        $allSimpananDates = \App\Models\Simpanan::pluck('waktu_transaksi', 'id');
        $allPinjamanDates = \App\Models\Pinjaman::pluck('tanggal_pinjam', 'id');
        $allAngsuranDates = \App\Models\Angsuran::whereHas('pinjaman')->pluck('waktu_bayar', 'id');

        foreach ($glJournals as $j) {
            if ($j->is_opening && in_array(date('Y', strtotime($j->transaction_date)), [$selectedYear], true)) {
                // Sudah diaudit di blok Override Saldo Awal
                $impacts = $computeTrackedImpacts($j->details);
                $hasNonOverride = false;
                foreach ($impacts as $code => $val) {
                    if (!in_array($code, $openingOverrideCodes, true)) {
                        $hasNonOverride = true;
                    }
                }
                if (!$hasNonOverride) {
                    continue;
                }
            }

            $impacts = $computeTrackedImpacts($j->details);
            if (empty($impacts)) {
                continue;
            }

            if (in_array($j->source_model, ['Simpanan', 'Pinjaman', 'Angsuran'], true)) {
                $inPeriod = match ($j->source_model) {
                    'Simpanan' => isset($existingSimpananIds[$j->source_id]),
                    'Pinjaman' => isset($existingPinjamanIds[$j->source_id]),
                    'Angsuran' => isset($existingAngsuranIds[$j->source_id]),
                };
                if ($inPeriod) {
                    continue; // Sudah diaudit di langkah 1..3
                }

                $sourceDateOtherPeriod = match ($j->source_model) {
                    'Simpanan' => $allSimpananDates->get($j->source_id),
                    'Pinjaman' => $allPinjamanDates->get($j->source_id),
                    'Angsuran' => $allAngsuranDates->get($j->source_id),
                };

                foreach ($impacts as $code => $val) {
                    if (!$isCodeIncludedInGl($j, $code) || abs($val) < 0.01) {
                        continue;
                    }
                    $explainedByCode[$code] += $val;
                    if ($sourceDateOtherPeriod) {
                        $items[] = [
                            'category' => 'date_cutoff_mismatch',
                            'severity' => 'warning',
                            'title' => "Tanggal Jurnal ({$j->reference_code}) Berbeda Periode dengan {$j->source_model} #{$j->source_id}",
                            'description' => "Jurnal bertanggal {$j->transaction_date} (<= {$maxDate}) sehingga masuk Neraca Lajur, sedangkan data asalnya bertanggal {$sourceDateOtherPeriod} (> {$maxDate}).",
                            'account_code' => $code,
                            'gl_amount' => $val,
                            'member_amount' => 0.0,
                            'impact' => $val,
                            'action' => 'resync_source_journal',
                            'is_closed' => \App\Models\AccountingPeriod::isClosed($j->transaction_date) || \App\Models\AccountingPeriod::isClosed($sourceDateOtherPeriod),
                            'model_type' => $j->source_model,
                            'model_id' => $j->source_id,
                        ];
                    } else {
                        $items[] = [
                            'category' => 'orphan_journal',
                            'severity' => 'danger',
                            'title' => "Jurnal Yatim {$j->reference_code} ({$j->source_model} #{$j->source_id})",
                            'description' => "Data asal {$j->source_model} #{$j->source_id} sudah tidak ditemukan di database anggota, namun jurnalnya ({$j->transaction_date}: {$j->description}) masih tercatat di Neraca Lajur.",
                            'account_code' => $code,
                            'gl_amount' => $val,
                            'member_amount' => 0.0,
                            'impact' => $val,
                            'action' => 'delete_orphan_journal',
                            'is_closed' => \App\Models\AccountingPeriod::isClosed($j->transaction_date),
                            'journal_id' => $j->id,
                        ];
                    }
                }
            } else {
                // Jurnal Manual / DanaTransit manual / source_model NULL yang langsung menyentuh akun anggota
                $sourceLabel = $j->source_model ?: 'Manual/Lainnya';
                foreach ($impacts as $code => $val) {
                    if (!$isCodeIncludedInGl($j, $code) || abs($val) < 0.01) {
                        continue;
                    }
                    if ($j->is_opening && in_array($code, $openingOverrideCodes, true)) {
                        continue;
                    }
                    $explainedByCode[$code] += $val;
                    $items[] = [
                        'category' => 'direct_gl_journal',
                        'severity' => 'info',
                        'title' => "Jurnal Langsung Buku Besar ({$j->reference_code} / {$sourceLabel})",
                        'description' => "Jurnal tanggal {$j->transaction_date} (\"{$j->description}\") mencatat Rp " . number_format($val, 0, ',', '.') . " langsung ke akun {$code} tanpa melalui tabel Simpanan/Pinjaman anggota.",
                        'account_code' => $code,
                        'gl_amount' => $val,
                        'member_amount' => 0.0,
                        'impact' => $val,
                        'action' => null,
                    ];
                }
            }
        }

        return [
            'items' => $items,
            'explainedByCode' => $explainedByCode,
        ];
    }
}
