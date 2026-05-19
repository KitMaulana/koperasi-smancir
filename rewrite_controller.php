<?php
$content = file_get_contents('c:/xampp/htdocs/koperasi-smancir/app/Http/Controllers/AccountingController.php');

$search1 = <<<'CODE'
    public function neracaSaldo(Request $request)
    {
        $accounts = AccountingAccount::with(['journalDetails' => function($q) use ($request) {
            $q->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id');
            if ($request->filled('end_date')) {
                $q->whereDate('accounting_journals.transaction_date', '<=', $request->end_date);
            }
        }])->orderBy('code', 'asc')->get();
CODE;

$replace1 = <<<'CODE'
    public function neracaSaldo(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);

        $accounts = AccountingAccount::with(['journalDetails' => function($q) use ($selectedYear) {
            $q->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id');
            $q->whereDate('accounting_journals.transaction_date', '<=', $selectedYear . '-12-31');
        }])->orderBy('code', 'asc')->get();
CODE;

$content = str_replace($search1, $replace1, $content);

$search2 = "return view('accounting.neraca-saldo', compact('accountBalances', 'totalDebit', 'totalKredit'));";
$replace2 = "return view('accounting.neraca-saldo', compact('accountBalances', 'totalDebit', 'totalKredit', 'availableYears', 'selectedYear'));";

$content = str_replace($search2, $replace2, $content);

$search3 = <<<'CODE'
    public function shu(Request $request)
    {
        // Simple SHU: Pendapatan - Beban
        $pendapatanAccounts = AccountingAccount::where('type', 'Pendapatan')->get();
        $bebanAccounts = AccountingAccount::where('type', 'Beban')->get();

        $totalPendapatan = $this->calculateSum($pendapatanAccounts, $request);
        $totalBeban = $this->calculateSum($bebanAccounts, $request);

        $shu = $totalPendapatan - $totalBeban;

        return view('accounting.shu', compact('pendapatanAccounts', 'bebanAccounts', 'totalPendapatan', 'totalBeban', 'shu'));
    }
CODE;

$replace3 = <<<'CODE'
    public function shu(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);

        $pendapatanAccounts = AccountingAccount::where('type', 'Pendapatan')->get();
        $bebanAccounts = AccountingAccount::where('type', 'Beban')->get();

        $pendapatanBalances = $this->getShuBalances($pendapatanAccounts, $selectedYear);
        $bebanBalances = $this->getShuBalances($bebanAccounts, $selectedYear);

        $totalPendapatan = collect($pendapatanBalances)->sum('saldo');
        $totalBeban = collect($bebanBalances)->sum('saldo');

        $shu = $totalPendapatan - $totalBeban;

        return view('accounting.shu', compact('pendapatanBalances', 'bebanAccounts', 'totalPendapatan', 'totalBeban', 'shu', 'availableYears', 'selectedYear'));
    }
CODE;

$content = str_replace($search3, $replace3, $content);

$search4 = <<<'CODE'
    public function ekuitas(Request $request)
    {
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->get();
        // Laba bersih (SHU) from Pendapatan - Beban is also part of the change
        $totalPendapatan = $this->calculateSum(AccountingAccount::where('type', 'Pendapatan')->get(), $request);
        $totalBeban = $this->calculateSum(AccountingAccount::where('type', 'Beban')->get(), $request);
        $shu = $totalPendapatan - $totalBeban;

        $modalAwal = 0; // Simplified for now
        $penambahanModal = $this->calculateSum($ekuitasAccounts, $request);

        $modalAkhir = $modalAwal + $penambahanModal + $shu;

        return view('accounting.ekuitas', compact('ekuitasAccounts', 'modalAwal', 'penambahanModal', 'shu', 'modalAkhir'));
    }
CODE;

$replace4 = <<<'CODE'
    public function ekuitas(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);

        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->get();
        
        $totalPendapatan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear))->sum('saldo');
        $totalBeban = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear))->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        $modalAwal = 0;
        foreach ($ekuitasAccounts as $acc) {
            $sumD = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function($q) use ($selectedYear) { $q->whereDate('transaction_date', '<', $selectedYear . '-01-01'); })->sum('debit');
            $sumC = \App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function($q) use ($selectedYear) { $q->whereDate('transaction_date', '<', $selectedYear . '-01-01'); })->sum('credit');
            $modalAwal += $acc->normal_balance == 'kredit' ? ($sumC - $sumD) : ($sumD - $sumC);
        }

        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, true);
        $penambahanModal = collect($ekuitasBalances)->sum('saldo');

        $modalAkhir = $modalAwal + $penambahanModal + $shu;

        return view('accounting.ekuitas', compact('ekuitasBalances', 'modalAwal', 'penambahanModal', 'shu', 'modalAkhir', 'availableYears', 'selectedYear'));
    }
CODE;

$content = str_replace($search4, $replace4, $content);

$search5 = <<<'CODE'
    public function neraca(Request $request)
    {
        $asetAccounts = AccountingAccount::whereIn('type', ['Aset Lancar', 'Aset Tetap'])->orderBy('code')->get();
        $kewajibanAccounts = AccountingAccount::where('type', 'Kewajiban')->orderBy('code')->get();
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->orderBy('code')->get();

        // Calculate SHU to add to Equitas side
        $totalPendapatan = $this->calculateSum(AccountingAccount::where('type', 'Pendapatan')->get(), $request);
        $totalBeban = $this->calculateSum(AccountingAccount::where('type', 'Beban')->get(), $request);
        $shu = $totalPendapatan - $totalBeban;

        $asetBalances = $this->getBalances($asetAccounts, $request);
        $kewajibanBalances = $this->getBalances($kewajibanAccounts, $request);
        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $request);

        $totalAset = collect($asetBalances)->sum('saldo');
        $totalKewajiban = collect($kewajibanBalances)->sum('saldo');
        $totalEkuitas = collect($ekuitasBalances)->sum('saldo') + $shu;

        return view('accounting.neraca', compact('asetBalances', 'kewajibanBalances', 'ekuitasBalances', 'totalAset', 'totalKewajiban', 'totalEkuitas', 'shu'));
    }
CODE;

$replace5 = <<<'CODE'
    public function neraca(Request $request)
    {
        list($availableYears, $selectedYear) = $this->getYearFilter($request);

        $asetAccounts = AccountingAccount::whereIn('type', ['Aset Lancar', 'Aset Tetap'])->orderBy('code')->get();
        $kewajibanAccounts = AccountingAccount::where('type', 'Kewajiban')->orderBy('code')->get();
        $ekuitasAccounts = AccountingAccount::where('type', 'Ekuitas')->orderBy('code')->get();

        $totalPendapatan = collect($this->getShuBalances(AccountingAccount::where('type', 'Pendapatan')->get(), $selectedYear))->sum('saldo');
        $totalBeban = collect($this->getShuBalances(AccountingAccount::where('type', 'Beban')->get(), $selectedYear))->sum('saldo');
        $shu = $totalPendapatan - $totalBeban;

        $asetBalances = $this->getBalances($asetAccounts, $selectedYear, false);
        $kewajibanBalances = $this->getBalances($kewajibanAccounts, $selectedYear, false);
        $ekuitasBalances = $this->getBalances($ekuitasAccounts, $selectedYear, false);

        $totalAset = collect($asetBalances)->sum('saldo');
        $totalKewajiban = collect($kewajibanBalances)->sum('saldo');
        $totalEkuitas = collect($ekuitasBalances)->sum('saldo') + $shu;

        return view('accounting.neraca', compact('asetBalances', 'kewajibanBalances', 'ekuitasBalances', 'totalAset', 'totalKewajiban', 'totalEkuitas', 'shu', 'availableYears', 'selectedYear'));
    }
CODE;

$content = str_replace($search5, $replace5, $content);

$search6 = <<<'CODE'
    // Helper method
    private function calculateSum($accounts, Request $request)
    {
        $sum = 0;
        foreach ($accounts as $acc) {
            $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)->sum('debit');
            $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)->sum('credit');
            if ($acc->normal_balance == 'debit') {
                $sum += ($sumDebit - $sumKredit);
            } else {
                $sum += ($sumKredit - $sumDebit);
            }
        }
        return $sum;
    }

    private function getBalances($accounts, Request $request)
    {
        $balances = [];
        foreach ($accounts as $acc) {
            $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)->sum('debit');
            $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)->sum('credit');
            $saldo = 0;
            if ($acc->normal_balance == 'debit') {
                $saldo = ($sumDebit - $sumKredit);
            } else {
                $saldo = ($sumKredit - $sumDebit);
            }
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
}
CODE;


$replace6 = <<<'CODE'
    // Helper methods
    private function getYearFilter(Request $request)
    {
        $years = \App\Models\AccountingJournal::selectRaw('YEAR(transaction_date) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();
            
        if (empty($years)) $years = [date('Y')];
        
        $selectedYear = (int)$request->get('year', current($years));
        return [$years, $selectedYear];
    }

    private function getShuBalances($accounts, $year)
    {
        $balances = [];
        foreach ($accounts as $acc) {
            $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function($q) use ($year) {
                    $q->whereYear('transaction_date', $year)->where('source_model', '!=', 'Closing');
                })->sum('debit');
                
            $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function($q) use ($year) {
                    $q->whereYear('transaction_date', $year)->where('source_model', '!=', 'Closing');
                })->sum('credit');
                
            $saldo = $acc->normal_balance == 'debit' ? ($sumDebit - $sumKredit) : ($sumKredit - $sumDebit);
            
            $balances[] = [
                'name' => $acc->name,
                'saldo' => $saldo
            ];
        }
        return $balances;
    }

    private function getBalances($accounts, $year, $strictYear = false)
    {
        $balances = [];
        foreach ($accounts as $acc) {
            $sumDebit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function($q) use ($year, $strictYear) {
                    if ($strictYear) {
                        $q->whereYear('transaction_date', $year);
                    } else {
                        $q->whereDate('transaction_date', '<=', $year . '-12-31');
                    }
                })->sum('debit');
                
            $sumKredit = AccountingJournalDetail::where('accounting_account_id', $acc->id)
                ->whereHas('journal', function($q) use ($year, $strictYear) {
                    if ($strictYear) {
                        $q->whereYear('transaction_date', $year);
                    } else {
                        $q->whereDate('transaction_date', '<=', $year . '-12-31');
                    }
                })->sum('credit');
                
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
}
CODE;

$content = str_replace($search6, $replace6, $content);

file_put_contents('c:/xampp/htdocs/koperasi-smancir/app/Http/Controllers/AccountingController.php', $content);
echo "SUCCESS";
