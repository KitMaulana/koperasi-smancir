<?php

namespace App\Http\Controllers;

use App\Models\BukuKasSeragam;
use App\Models\SettingPenjualanSeragam;
use Illuminate\Http\Request;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class BukuKasSeragamController extends Controller
{
    public function index(Request $request)
    {
        $settings = SettingPenjualanSeragam::orderBy('created_at', 'desc')->get();
        $tahunTersedia = $settings->pluck('tahun_pelajaran')->unique()->values();
        
        $tahunFilter = $request->input('tahun_pelajaran');
        if (!$tahunFilter && $tahunTersedia->count() > 0) {
            $tahunFilter = $tahunTersedia[0];
        }

        $month = $request->input('month', 0);
        $year = $request->input('year', date('Y'));

        // Calculate Saldo Awal
        $querySaldoAwal = BukuKasSeragam::query();
        if ($tahunFilter) {
            $querySaldoAwal->where('tahun_pelajaran', $tahunFilter);
        }

        if ($month > 0) {
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
        }
        $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');

        $query = BukuKasSeragam::query();
        if ($tahunFilter) {
            $query->where('tahun_pelajaran', $tahunFilter);
        }
        if ($month > 0) {
            $query->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
        }

        $kasData = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();

        $saldo = $saldoAwal;
        foreach ($kasData as $item) {
            $saldo += ($item->debit - $item->kredit);
            $item->saldo_berjalan = $saldo;
        }

        $isSqlite = \DB::getDriverName() === 'sqlite';
        $yearRaw = $isSqlite ? "strftime('%Y', tanggal)" : "YEAR(tanggal)";
        $availableYears = BukuKasSeragam::selectRaw("$yearRaw as year")->distinct()->orderBy('year', 'desc')->pluck('year');
        if ($availableYears->isEmpty()) $availableYears = [date('Y')];

        return view('seragam.buku-kas', compact('kasData', 'tahunTersedia', 'tahunFilter', 'settings', 'month', 'year', 'availableYears', 'saldoAwal'));
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'pdf');
        $tahunFilter = $request->get('tahun_pelajaran');
        $month = $request->input('month', 0);
        $year = $request->input('year', date('Y'));

        $querySaldoAwal = BukuKasSeragam::query();
        if ($tahunFilter) {
            $querySaldoAwal->where('tahun_pelajaran', $tahunFilter);
        }
        if ($month > 0) {
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
        }
        $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');

        $query = BukuKasSeragam::query();
        if ($tahunFilter) {
            $query->where('tahun_pelajaran', $tahunFilter);
        }
        if ($month > 0) {
            $query->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
        }

        $kasData = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();

        $saldo = $saldoAwal;
        foreach ($kasData as $item) {
            $saldo += ($item->debit - $item->kredit);
            $item->saldo_berjalan = $saldo;
        }

        $monthName = $month > 0 ? ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$month] : 'Semua Bulan';
        $title = 'Buku Kas Penjualan Seragam';
        $subtitle = "Periode: $monthName $year" . ($tahunFilter ? " (Tahun Pelajaran: $tahunFilter)" : "");
        
        $data = [
            'kasData' => $kasData,
            'saldoAwal' => $saldoAwal,
            'title' => $title,
            'subtitle' => $subtitle,
            'month' => $month
        ];

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.seragam-kas', $data, $title), 'kas-seragam.xlsx');
        }

        return Pdf::loadView('pdf.seragam-kas', $data)->download('kas-seragam.pdf');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'keterangan' => 'required|string|max:255',
            'kredit' => 'required|numeric|min:0',
            'debit' => 'required|numeric|min:0',
            'tahun_pelajaran' => 'required|string',
        ]);

        BukuKasSeragam::create($request->all());

        return back()->with('success', 'Data kas berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $kas = BukuKasSeragam::findOrFail($id);
        
        $request->validate([
            'tanggal' => 'required|date',
            'keterangan' => 'required|string|max:255',
            'kredit' => 'required|numeric|min:0',
            'debit' => 'required|numeric|min:0',
            'tahun_pelajaran' => 'required|string',
        ]);

        $kas->update($request->all());

        return back()->with('success', 'Data kas berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $kas = BukuKasSeragam::findOrFail($id);
        $kas->delete();

        return back()->with('success', 'Data kas berhasil dihapus!');
    }
}
