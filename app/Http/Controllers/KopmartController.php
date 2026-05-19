<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KopmartTransaction;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class KopmartController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $month = $request->input('month', 0); // 0 means all months
        $year = $request->input('year', date('Y'));

        // Calculate Saldo Awal (before start date)
        $querySaldoAwal = KopmartTransaction::query();
        if ($month > 0) {
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
        } else {
            $querySaldoAwal->whereYear('tanggal', '<', $year);
        }
        $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');

        // Fetch display data
        $query = KopmartTransaction::query();
        if ($month > 0) {
            $query->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
        } else {
            $query->whereYear('tanggal', $year);
        }
        
        $currentTransactions = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();
        
        $runningSaldo = $saldoAwal;
        foreach ($currentTransactions as $trx) {
            $runningSaldo += $trx->debit;
            $runningSaldo -= $trx->kredit;
            $trx->saldo = $runningSaldo;
        }

        $allTransactionsReverse = $currentTransactions->reverse();

        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $items = $allTransactionsReverse->slice(($page - 1) * $perPage, $perPage)->values();
        $transactions = new \Illuminate\Pagination\LengthAwarePaginator($items, $allTransactionsReverse->count(), $perPage, $page, [
            'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            'query' => $request->query(),
        ]);

        $totalDebit = $currentTransactions->sum('debit');
        $totalKredit = $currentTransactions->sum('kredit');
        $totalSaldo = $runningSaldo;

        $isSqlite = \DB::getDriverName() === 'sqlite';
        $yearRaw = $isSqlite ? "strftime('%Y', tanggal)" : "YEAR(tanggal)";
        $availableYears = KopmartTransaction::selectRaw("$yearRaw as year")->distinct()->orderBy('year', 'desc')->pluck('year');
        if ($availableYears->isEmpty()) $availableYears = [date('Y')];

        return view('kopmart.index', compact('transactions', 'perPage', 'totalDebit', 'totalKredit', 'totalSaldo', 'month', 'year', 'availableYears', 'saldoAwal'));
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'pdf');
        $month = $request->input('month', 0);
        $year = $request->input('year', date('Y'));

        $querySaldoAwal = KopmartTransaction::query();
        if ($month > 0) {
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
        } else {
            $querySaldoAwal->whereYear('tanggal', '<', $year);
        }
        $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');

        $query = KopmartTransaction::query();
        if ($month > 0) {
            $query->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
        } else {
            $query->whereYear('tanggal', $year);
        }
        
        $transactions = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();
        
        $runningSaldo = $saldoAwal;
        foreach ($transactions as $trx) {
            $runningSaldo += $trx->debit;
            $runningSaldo -= $trx->kredit;
            $trx->saldo = $runningSaldo;
        }

        $totalDebit = $transactions->sum('debit');
        $totalKredit = $transactions->sum('kredit');
        $totalSaldo = $runningSaldo;

        $monthName = $month > 0 ? ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$month] : 'Semua Bulan';
        $title = 'Laporan Pembukuan Kopmart';
        $subtitle = "Periode: $monthName $year";

        $data = [
            'transactions' => $transactions,
            'totalDebit' => $totalDebit,
            'totalKredit' => $totalKredit,
            'totalSaldo' => $totalSaldo,
            'saldoAwal' => $saldoAwal,
            'title' => $title,
            'subtitle' => $subtitle,
            'month' => $month
        ];

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.kopmart', $data, $title), 'laporan-kopmart.xlsx');
        }

        return Pdf::loadView('pdf.kopmart', $data)->download('laporan-kopmart.pdf');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'keterangan' => 'required|string|max:500',
            'jenis' => 'required|in:debit,kredit',
            'nominal' => 'required|numeric|min:1',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->tanggal)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        KopmartTransaction::create([
            'tanggal' => $request->tanggal,
            'keterangan' => $request->keterangan,
            'debit' => $request->jenis == 'debit' ? $request->nominal : 0,
            'kredit' => $request->jenis == 'kredit' ? $request->nominal : 0,
        ]);

        return back()->with('success', 'Transaksi Kopmart berhasil disimpan!');
    }

    public function update(Request $request, $id)
    {
        $trx = KopmartTransaction::findOrFail($id);

        $request->validate([
            'tanggal' => 'required|date',
            'keterangan' => 'required|string|max:500',
            'jenis' => 'required|in:debit,kredit',
            'nominal' => 'required|numeric|min:1',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->tanggal)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $trx->update([
            'tanggal' => $request->tanggal,
            'keterangan' => $request->keterangan,
            'debit' => $request->jenis == 'debit' ? $request->nominal : 0,
            'kredit' => $request->jenis == 'kredit' ? $request->nominal : 0,
        ]);

        return back()->with('success', 'Transaksi Kopmart berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $trx = KopmartTransaction::findOrFail($id);
        
        if (\App\Models\AccountingPeriod::isClosed($trx->tanggal)) {
            return back()->with('error', 'Hapus gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $trx->delete();
        return back()->with('success', 'Transaksi berhasil dihapus!');
    }
}
