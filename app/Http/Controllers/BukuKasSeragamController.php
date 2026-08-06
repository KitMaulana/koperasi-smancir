<?php

namespace App\Http\Controllers;

use App\Models\BukuKasSeragam;
use App\Models\SettingPenjualanSeragam;
use App\Models\TahunAnggaran;
use Illuminate\Http\Request;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class BukuKasSeragamController extends Controller
{
    public function index(Request $request)
    {
        $tahunTersedia = TahunAnggaran::where('jenis', 'seragam')->orderBy('tahun', 'desc')->pluck('tahun');
        
        $tahunFilter = $request->input('tahun_anggaran');
        if (!$tahunFilter && $tahunTersedia->count() > 0) {
            $tahunFilter = $tahunTersedia[0];
        }

        $tahunAnggaranRecord = TahunAnggaran::where('tahun', $tahunFilter)->where('jenis', 'seragam')->first();
        $isClosed = $tahunAnggaranRecord ? $tahunAnggaranRecord->is_closed : false;

        $month = $request->input('month', 0);
        $year = $tahunFilter ?: date('Y');

        // Calculate Saldo Awal
        $saldoAwal = 0;
        if ($month > 0) {
            $querySaldoAwal = BukuKasSeragam::query();
            if ($tahunFilter) {
                $querySaldoAwal->where('tahun_anggaran', $tahunFilter);
            }
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
            $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');
        }

        $query = BukuKasSeragam::query();
        if ($tahunFilter) {
            $query->where('tahun_anggaran', $tahunFilter);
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

        $settings = SettingPenjualanSeragam::orderBy('created_at', 'desc')->get();

        return view('seragam.buku-kas', compact('kasData', 'tahunTersedia', 'tahunFilter', 'settings', 'month', 'year', 'saldoAwal', 'tahunAnggaranRecord', 'isClosed'));
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'pdf');
        $tahunFilter = $request->get('tahun_anggaran');
        $month = $request->input('month', 0);
        $year = $tahunFilter ?: date('Y');

        $saldoAwal = 0;
        if ($month > 0) {
            $querySaldoAwal = BukuKasSeragam::query();
            if ($tahunFilter) {
                $querySaldoAwal->where('tahun_anggaran', $tahunFilter);
            }
            $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $querySaldoAwal->where('tanggal', '<', $startDate);
            $saldoAwal = $querySaldoAwal->sum('debit') - $querySaldoAwal->sum('kredit');
        }

        $query = BukuKasSeragam::query();
        if ($tahunFilter) {
            $query->where('tahun_anggaran', $tahunFilter);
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
        $subtitle = "Periode: $monthName $year" . ($tahunFilter ? " (Tahun Anggaran: $tahunFilter)" : "");
        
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
            'tahun_anggaran' => 'required|string',
        ]);

        $tahunAnggaran = TahunAnggaran::where('tahun', $request->tahun_anggaran)
            ->where('jenis', 'seragam')
            ->first();
            
        if ($tahunAnggaran && $tahunAnggaran->is_closed) {
            return back()->withErrors(['error' => 'Transaksi tidak dapat ditambahkan karena Tahun Anggaran ini sudah ditutup.']);
        }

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
            'tahun_anggaran' => 'required|string',
        ]);

        $oldTahun = TahunAnggaran::where('tahun', $kas->tahun_anggaran)->where('jenis', 'seragam')->first();
        if ($oldTahun && $oldTahun->is_closed) {
            return back()->withErrors(['error' => 'Transaksi tidak dapat diubah karena Tahun Anggaran asal sudah ditutup.']);
        }
        
        $newTahun = TahunAnggaran::where('tahun', $request->tahun_anggaran)->where('jenis', 'seragam')->first();
        if ($newTahun && $newTahun->is_closed) {
            return back()->withErrors(['error' => 'Transaksi tidak dapat dipindahkan ke Tahun Anggaran yang sudah ditutup.']);
        }

        $kas->update($request->all());

        return back()->with('success', 'Data kas berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $kas = BukuKasSeragam::findOrFail($id);
        
        $tahunAnggaran = TahunAnggaran::where('tahun', $kas->tahun_anggaran)->where('jenis', 'seragam')->first();
        if ($tahunAnggaran && $tahunAnggaran->is_closed) {
            return back()->withErrors(['error' => 'Transaksi tidak dapat dihapus karena Tahun Anggaran ini sudah ditutup.']);
        }

        $kas->delete();

        return back()->with('success', 'Data kas berhasil dihapus!');
    }
}
