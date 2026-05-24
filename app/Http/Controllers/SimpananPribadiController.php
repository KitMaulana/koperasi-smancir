<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\Simpanan;
use Illuminate\Support\Facades\Auth;

class SimpananPribadiController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Ensure user has an anggota_id
        if (!$user->anggota_id) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data anggota.');
        }

        $anggota = Anggota::findOrFail($user->anggota_id);
        
        if ($user->role == 'guru') {
            // Pokok
            $saldoPokok = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'pokok')
                ->where('jenis_transaksi', 'masuk')
                ->sum('jumlah') 
                - Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'pokok')
                ->where('jenis_transaksi', 'keluar')
                ->sum('jumlah');
            
            $historiPokok = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'pokok')
                ->orderBy('waktu_transaksi', 'desc')
                ->paginate(5, ['*'], 'page_pokok')
                ->appends(request()->query());

            // Wajib
            $saldoWajib = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'wajib')
                ->where('jenis_transaksi', 'masuk')
                ->sum('jumlah') 
                - Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'wajib')
                ->where('jenis_transaksi', 'keluar')
                ->sum('jumlah');

            $historiWajib = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'wajib')
                ->orderBy('waktu_transaksi', 'desc')
                ->paginate(5, ['*'], 'page_wajib')
                ->appends(request()->query());

            // Sukarela
            $saldoSukarela = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'sukarela')
                ->where('jenis_transaksi', 'masuk')
                ->sum('jumlah') 
                - Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'sukarela')
                ->where('jenis_transaksi', 'keluar')
                ->sum('jumlah');

            $historiSukarela = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', 'sukarela')
                ->orderBy('waktu_transaksi', 'desc')
                ->paginate(5, ['*'], 'page_sukarela')
                ->appends(request()->query());

            return view('simpanan-pribadi.index', compact('anggota', 'historiPokok', 'saldoPokok', 'historiWajib', 'saldoWajib', 'historiSukarela', 'saldoSukarela'));
        } elseif ($user->role == 'siswa') {
            // Tabungan Siswa
            $saldoTabungan = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_transaksi', 'masuk')
                ->sum('jumlah') 
                - Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_transaksi', 'keluar')
                ->sum('jumlah');

            $historiTabungan = Simpanan::where('anggota_id', $anggota->id)
                ->orderBy('waktu_transaksi', 'desc')
                ->paginate(10)
                ->appends(request()->query());

            return view('simpanan-pribadi.index', compact('anggota', 'historiTabungan', 'saldoTabungan'));
        }

        return redirect()->route('dashboard');
    }

    public function pdf($jenis)
    {
        $user = Auth::user();
        if (!$user->anggota_id) {
            return back()->with('error', 'Akun Anda belum terhubung dengan data anggota.');
        }

        $anggota = Anggota::findOrFail($user->anggota_id);

        if ($user->role == 'guru') {
            if (!in_array($jenis, ['pokok', 'wajib', 'sukarela'])) {
                abort(404);
            }
            
            $histori = Simpanan::where('anggota_id', $anggota->id)
                ->where('jenis_simpanan', $jenis)
                ->orderBy('waktu_transaksi', 'desc')
                ->get();
                
            $title = 'Histori Simpanan ' . ucfirst($jenis);
            $filename = 'histori-simpanan-' . $jenis . '-' . $anggota->nama_anggota . '.pdf';

        } elseif ($user->role == 'siswa') {
            $histori = Simpanan::where('anggota_id', $anggota->id)
                ->orderBy('waktu_transaksi', 'desc')
                ->get();
                
            $title = 'Histori Tabungan Siswa';
            $filename = 'histori-tabungan-siswa-' . $anggota->nama_anggota . '.pdf';
        } else {
            abort(403);
        }

        $totalMasuk = $histori->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalKeluar = $histori->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $saldo = $totalMasuk - $totalKeluar;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.simpanan-history', [
            'anggota' => $anggota,
            'histori' => $histori,
            'saldo' => $saldo,
            'title' => $title
        ]);

        return $pdf->download($filename);
    }
}
