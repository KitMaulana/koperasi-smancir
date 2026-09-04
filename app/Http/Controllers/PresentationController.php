<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\Simpanan;
use App\Models\Pinjaman;

class PresentationController extends Controller
{
    /**
     * Show the presentation slide deck.
     */
    public function index()
    {
        // Gather some real stats for the presentation
        $stats = [
            'total_anggota' => Anggota::where('status', 'aktif')->count(),
            'total_simpanan' => Simpanan::where('jenis_transaksi', 'masuk')->sum('jumlah') - Simpanan::where('jenis_transaksi', 'keluar')->sum('jumlah'),
            'total_pinjaman' => Pinjaman::where('status', 'berjalan')->whereDoesntHave('topupPinjaman')->sum('jumlah_pinjam'),
        ];

        return view('presentation.index', compact('stats'));
    }
}
