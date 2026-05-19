<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$acc = App\Models\AccountingAccount::where('code', '1.1.1')->first();
$details = App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
    ->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
    ->whereYear('accounting_journals.transaction_date', 2026)
    ->select('accounting_journal_details.debit', 'accounting_journal_details.credit', 'accounting_journals.description', 'accounting_journals.transaction_date')
    ->orderBy('accounting_journals.transaction_date')
    ->get();

echo "Transactions for Kas Utama (2026):\n";
foreach ($details as $d) {
    printf("%-12s | %-40s | Debit: %15s | Credit: %15s\n", 
        $d->transaction_date, 
        substr($d->description, 0, 40), 
        number_format($d->debit, 0), 
        number_format($d->credit, 0)
    );
}
