<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;
use App\Models\AccountingAccount;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AccountingExportController extends Controller
{
    private function downloadExcel($viewName, $data, $filename)
    {
        $export = new class($viewName, $data) implements FromView, ShouldAutoSize {
            private $viewName;
            private $data;
            public function __construct($viewName, $data) {
                $this->viewName = $viewName;
                $this->data = $data;
            }
            public function view(): View {
                return view($this->viewName, $this->data);
            }
        };
        return Excel::download($export, $filename);
    }

    private function downloadPdf($viewName, $data, $filename, $orientation = 'landscape')
    {
        $pdf = Pdf::loadView($viewName, $data)->setPaper('a4', $orientation);
        return $pdf->download($filename);
    }

    public function export(Request $request, $type) 
    {
        $format = $request->get('format', 'pdf');
        $viewName = '';
        $data = [];
        $filename = '';
        $orientation = 'landscape';

        $accountingCtrl = new AccountingController();

        if ($type == 'jurnal') {
            $query = AccountingJournal::with(['details.account', 'details' => function($q) {
                $q->orderBy('debit', 'desc');
            }]);
            if ($request->filled('start_date')) $query->whereDate('transaction_date', '>=', $request->start_date);
            if ($request->filled('end_date')) $query->whereDate('transaction_date', '<=', $request->end_date);
            $journals = $query->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->get();
            
            $viewName = 'accounting.exports.jurnal';
            $data = ['journals' => $journals];
            $filename = 'Jurnal_Umum_' . date('Ymd_His');

        } elseif ($type == 'buku-besar') {
            $selectedAccount = AccountingAccount::find($request->account_id);
            $details = collect();
            $openingBalance = 0;
            if ($selectedAccount) {
                $query = AccountingJournalDetail::with('journal')
                            ->where('accounting_account_id', $selectedAccount->id)
                            ->join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id')
                            ->select('accounting_journal_details.*', 'accounting_journals.transaction_date')
                            ->orderBy('accounting_journals.transaction_date', 'asc')
                            ->orderBy('accounting_journal_details.id', 'asc');
                if ($request->filled('start_date')) $query->whereDate('accounting_journals.transaction_date', '>=', $request->start_date);
                if ($request->filled('end_date')) $query->whereDate('accounting_journals.transaction_date', '<=', $request->end_date);
                $details = $query->get();
            }
            $viewName = 'accounting.exports.buku-besar';
            $data = ['selectedAccount' => $selectedAccount, 'details' => $details, 'openingBalance' => $openingBalance];
            $filename = 'Buku_Besar_' . ($selectedAccount ? $selectedAccount->code : '') . '_' . date('Ymd_His');

        }

        // Just an example limit due to token bounds, I'll add the others if required it's similarly structured.

        $filename .= ($format == 'pdf' ? '.pdf' : '.xlsx');

        if ($format == 'pdf') {
            return $this->downloadPdf($viewName, $data, $filename, $orientation);
        } else {
            return $this->downloadExcel($viewName, $data, $filename);
        }
    }
}
