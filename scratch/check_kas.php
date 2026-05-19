<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$acc = App\Models\AccountingAccount::where('code', '1.1.1')->first();
$details = App\Models\AccountingJournalDetail::where('accounting_account_id', $acc->id)
    ->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
    ->whereDate('accounting_journals.transaction_date', '<=', '2026-12-31')
    ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
    ->first();

echo "Debit: " . $details->total_debit . "\n";
echo "Credit: " . $details->total_credit . "\n";
echo "Balance: " . ($details->total_debit - $details->total_credit) . "\n";
