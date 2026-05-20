<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\Simpanan;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class SimpananGuruController extends Controller
{
    public function pokok(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);
        $query = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif');

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }

        $gurus = $query->with(['simpanans' => function($q) {
                    $q->where('jenis_simpanan', 'pokok')->orderBy('waktu_transaksi', 'asc');
                }])->paginate($perPage)->appends($request->query());
        
        foreach ($gurus as $guru) {
            $guru->saldo_pokok = $guru->simpanans->where('jenis_transaksi', 'masuk')->sum('jumlah')
                               - $guru->simpanans->where('jenis_transaksi', 'keluar')->sum('jumlah');
        }

        $semuaGuru = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif')->orderBy('nama_anggota')->get();

        return view('simpanan-guru.pokok', compact('gurus', 'semuaGuru', 'search', 'perPage'));
    }

    public function wajib(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);
        $query = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif');

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }

        $gurus = $query->with(['simpanans' => function($q) {
                    $q->where('jenis_simpanan', 'wajib')->orderBy('waktu_transaksi', 'asc');
                }])->paginate($perPage)->appends($request->query());
        
        foreach ($gurus as $guru) {
            $guru->saldo_wajib = $guru->simpanans->where('jenis_transaksi', 'masuk')->sum('jumlah')
                               - $guru->simpanans->where('jenis_transaksi', 'keluar')->sum('jumlah');
        }

        $semuaGuru = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif')->orderBy('nama_anggota')->get();

        return view('simpanan-guru.wajib', compact('gurus', 'semuaGuru', 'search', 'perPage'));
    }

    public function sukarela(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);
        $query = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif');

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }

        $gurus = $query->with(['simpanans' => function($q) {
                    $q->where('jenis_simpanan', 'sukarela')->orderBy('waktu_transaksi', 'asc');
                }])->paginate($perPage)->appends($request->query());
        
        foreach ($gurus as $guru) {
            $guru->saldo_sukarela = $guru->simpanans->where('jenis_transaksi', 'masuk')->sum('jumlah')
                                  - $guru->simpanans->where('jenis_transaksi', 'keluar')->sum('jumlah');
        }

        $semuaGuru = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif')->orderBy('nama_anggota')->get();

        return view('simpanan-guru.sukarela', compact('gurus', 'semuaGuru', 'search', 'perPage'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'anggota_id' => 'required|exists:anggotas,id',
            'jenis_simpanan' => 'required|in:pokok,wajib,sukarela',
            'jenis_transaksi' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:1',
            'waktu_transaksi' => 'required|date'
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $simpanan = Simpanan::create([
            'anggota_id' => $request->anggota_id,
            'jenis_simpanan' => $request->jenis_simpanan,
            'jenis_transaksi' => $request->jenis_transaksi,
            'jumlah' => $request->jumlah,
            'waktu_transaksi' => $request->waktu_transaksi,
        ]);

        $accountingService = app(\App\Services\AccountingService::class);
        $accountingService->recordSimpanan($simpanan);

        // SYNC DANA TRANSIT
        \App\Models\DanaTransit::create([
            'jenis' => $request->jenis_transaksi, // masuk/keluar
            'jumlah' => $request->jumlah,
            'keterangan' => "Simpanan " . ucfirst($request->jenis_simpanan) . " - " . $simpanan->anggota->nama_anggota,
            'sumber' => 'simpanan',
            'referensi_id' => $simpanan->id,
            'waktu_transaksi' => $request->waktu_transaksi
        ]);

        return back()->with('success', 'Transaksi berhasil disimpan!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'jumlah' => 'required|numeric|min:1',
            'waktu_transaksi' => 'required|date'
        ]);

        $simpanan = Simpanan::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi) || \App\Models\AccountingPeriod::isClosed($simpanan->waktu_transaksi)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($simpanan, $request) {
            $simpanan->update([
                'jumlah' => $request->jumlah,
                'waktu_transaksi' => $request->waktu_transaksi,
            ]);

            $accountingService = app(\App\Services\AccountingService::class);
            // Delete old journal and record new one
            $accountingService->deleteJournal('Simpanan', $simpanan->id);
            $accountingService->recordSimpanan($simpanan);

            // SYNC DANA TRANSIT
            $danaTransit = \App\Models\DanaTransit::where('sumber', 'simpanan')->where('referensi_id', $simpanan->id)->first();
            if ($danaTransit) {
                $danaTransit->update([
                    'jumlah' => $request->jumlah,
                    'waktu_transaksi' => $request->waktu_transaksi,
                    'keterangan' => "Simpanan " . ucfirst($simpanan->jenis_simpanan) . " - " . $simpanan->anggota->nama_anggota
                ]);
            } else {
                // If somehow it doesn't exist, create it
                \App\Models\DanaTransit::create([
                    'jenis' => $simpanan->jenis_transaksi,
                    'jumlah' => $request->jumlah,
                    'keterangan' => "Simpanan " . ucfirst($simpanan->jenis_simpanan) . " - " . $simpanan->anggota->nama_anggota,
                    'sumber' => 'simpanan',
                    'referensi_id' => $simpanan->id,
                    'waktu_transaksi' => $request->waktu_transaksi
                ]);
            }
        });

        return back()->with('success', 'Transaksi berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $simpanan = Simpanan::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($simpanan->waktu_transaksi)) {
            return back()->with('error', 'Hapus gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($simpanan) {
            $accountingService = app(\App\Services\AccountingService::class);
            $accountingService->deleteJournal('Simpanan', $simpanan->id);
            
            // SYNC DANA TRANSIT
            \App\Models\DanaTransit::where('sumber', 'simpanan')->where('referensi_id', $simpanan->id)->delete();
            
            $simpanan->delete();
        });

        return back()->with('success', 'Transaksi berhasil dihapus!');
    }

    public function pokokPdf($id, Request $request)
    {
        return $this->exportHistory($id, 'pokok', $request->get('format', 'pdf'));
    }

    public function wajibPdf($id, Request $request)
    {
        return $this->exportHistory($id, 'wajib', $request->get('format', 'pdf'));
    }

    public function sukarelaPdf($id, Request $request)
    {
        return $this->exportHistory($id, 'sukarela', $request->get('format', 'pdf'));
    }

    private function exportHistory($anggotaId, $jenisSimpanan, $format)
    {
        $anggota = Anggota::findOrFail($anggotaId);
        $histori = Simpanan::where('anggota_id', $anggotaId)
                    ->where('jenis_simpanan', $jenisSimpanan)
                    ->orderBy('waktu_transaksi', 'asc') // Fixed: Ascending as requested
                    ->get();
        
        $totalMasuk = $histori->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalKeluar = $histori->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $saldo = $totalMasuk - $totalKeluar;

        $title = 'Histori Simpanan ' . ucfirst($jenisSimpanan);
        $data = [
            'anggota' => $anggota,
            'histori' => $histori,
            'saldo' => $saldo,
            'title' => $title
        ];

        if ($format == 'excel') {
            return Excel::download(new ReportExport('pdf.simpanan-history', $data, $title), 'histori-' . $jenisSimpanan . '-' . $anggota->nama_anggota . '.xlsx');
        }

        return Pdf::loadView('pdf.simpanan-history', $data)->download('histori-' . $jenisSimpanan . '-' . $anggota->nama_anggota . '.pdf');
    }
}
