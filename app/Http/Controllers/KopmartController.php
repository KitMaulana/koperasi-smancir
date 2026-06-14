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
        $sort = $request->input('sort', 'asc');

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

        $displayTransactions = $sort === 'desc' ? $currentTransactions->reverse() : $currentTransactions;

        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $items = $displayTransactions->slice(($page - 1) * $perPage, $perPage)->values();
        $transactions = new \Illuminate\Pagination\LengthAwarePaginator($items, $displayTransactions->count(), $perPage, $page, [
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

        return view('kopmart.index', compact('transactions', 'perPage', 'totalDebit', 'totalKredit', 'totalSaldo', 'month', 'year', 'availableYears', 'saldoAwal', 'sort'));
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'pdf');
        $month = $request->input('month', 0);
        $year = $request->input('year', date('Y'));
        $sort = $request->input('sort', 'asc');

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

        if ($sort === 'desc') {
            $transactions = $transactions->reverse();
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

    public function infografis(Request $request)
    {
        $user = auth()->user();
        if (!$user || !in_array($user->role, ['admin', 'admin_kopmart'])) {
            abort(403, 'Unauthorized action.');
        }

        $month = $request->input('month', date('n'));
        $year = $request->input('year', date('Y'));

        $query = KopmartTransaction::query();
        if ($month > 0) {
            $query->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
        } else {
            $query->whereYear('tanggal', $year);
        }
        
        $transactions = $query->orderBy('tanggal', 'asc')->get();

        $chartData = [];
        if ($month > 0) {
            // Daily Chart
            $daysInMonth = \Carbon\Carbon::createFromDate($year, $month, 1)->daysInMonth;
            
            $labels = [];
            $debits = [];
            $kredits = [];
            
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $labels[] = str_pad($d, 2, '0', STR_PAD_LEFT);
                $debits[$d] = 0;
                $kredits[$d] = 0;
            }
            
            foreach ($transactions as $trx) {
                $day = (int)date('j', strtotime($trx->tanggal));
                if (isset($debits[$day])) {
                    $debits[$day] += $trx->debit;
                    $kredits[$day] += $trx->kredit;
                }
            }
            
            $chartData = [
                'labels' => $labels,
                'debit' => array_values($debits),
                'kredit' => array_values($kredits),
            ];
        } else {
            // Monthly Chart
            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            $debits = array_fill(1, 12, 0);
            $kredits = array_fill(1, 12, 0);
            
            foreach ($transactions as $trx) {
                $m = (int)date('n', strtotime($trx->tanggal));
                if (isset($debits[$m])) {
                    $debits[$m] += $trx->debit;
                    $kredits[$m] += $trx->kredit;
                }
            }
            
            $chartData = [
                'labels' => $labels,
                'debit' => array_values($debits),
                'kredit' => array_values($kredits),
            ];
        }

        $isSqlite = \DB::getDriverName() === 'sqlite';
        $yearRaw = $isSqlite ? "strftime('%Y', tanggal)" : "YEAR(tanggal)";
        $availableYears = KopmartTransaction::selectRaw("$yearRaw as year")->distinct()->orderBy('year', 'desc')->pluck('year');
        if ($availableYears->isEmpty()) $availableYears = [date('Y')];

        $totalDebit = $transactions->sum('debit');
        $totalKredit = $transactions->sum('kredit');
        $totalNetto = $totalDebit - $totalKredit;

        return view('kopmart.infografis', compact('chartData', 'month', 'year', 'availableYears', 'totalDebit', 'totalKredit', 'totalNetto'));
    }
}
