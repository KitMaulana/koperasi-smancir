<?php

namespace App\Http\Controllers;

use App\Models\BukuKasModul;
use App\Models\SettingModulPelajaran;
use Illuminate\Http\Request;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class BukuKasModulController extends Controller
{
    public function index(Request $request)
    {
        $settings = SettingModulPelajaran::orderBy('created_at', 'desc')->get();
        $tahunTersedia = $settings->pluck('tahun_pelajaran')->unique()->values();
        
        $tahunFilter = $request->input('tahun_pelajaran');
        if (!$tahunFilter && $tahunTersedia->count() > 0) {
            $tahunFilter = $tahunTersedia[0];
        }

        $month = $request->input('month', 0);
        $year = $request->input('year', date('Y'));

        // Calculate Saldo Awal
        $querySaldoAwal = BukuKasModul::query();
        if ($tahunFilter) {
            $querySaldoAwal->where('tahun_pelajaran', $tahunFilter);
        }

        if ($month > 0) {
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
        }
        $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');

        $query = BukuKasModul::query();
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
        $availableYears = BukuKasModul::selectRaw("$yearRaw as year")->distinct()->orderBy('year', 'desc')->pluck('year');
        if ($availableYears->isEmpty()) $availableYears = [date('Y')];

        return view('modul.buku-kas', compact('kasData', 'tahunTersedia', 'tahunFilter', 'settings', 'month', 'year', 'availableYears', 'saldoAwal'));
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'pdf');
        $tahunFilter = $request->get('tahun_pelajaran');
        $month = $request->input('month', 0);
        $year = $request->input('year', date('Y'));

        $querySaldoAwal = BukuKasModul::query();
        if ($tahunFilter) {
            $querySaldoAwal->where('tahun_pelajaran', $tahunFilter);
        }
        if ($month > 0) {
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
        }
        $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');

        $query = BukuKasModul::query();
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
        $title = 'Buku Kas Penjualan Modul';
        $subtitle = "Periode: $monthName $year" . ($tahunFilter ? " (Tahun Pelajaran: $tahunFilter)" : "");
        
        $data = [
            'kasData' => $kasData,
            'saldoAwal' => $saldoAwal,
            'title' => $title,
            'subtitle' => $subtitle,
            'month' => $month
        ];

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.modul-kas', $data, $title), 'kas-modul.xlsx');
        }

        return Pdf::loadView('pdf.modul-kas', $data)->download('kas-modul.pdf');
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

        BukuKasModul::create($request->all());

        return back()->with('success', 'Data kas berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $kas = BukuKasModul::findOrFail($id);
        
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
        $kas = BukuKasModul::findOrFail($id);
        $kas->delete();

        return back()->with('success', 'Data kas berhasil dihapus!');
    }
}
