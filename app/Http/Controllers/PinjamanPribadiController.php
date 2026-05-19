<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\Pinjaman;
use Illuminate\Support\Facades\Auth;

class PinjamanPribadiController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        if (!$user->anggota_id) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data anggota.');
        }

        if ($user->role !== 'guru') {
            return redirect()->route('dashboard');
        }

        $anggota = Anggota::findOrFail($user->anggota_id);
        
        // Ambil semua riwayat pinjaman untuk ditampilkan detailnya, tapi yang aktif untuk summary
        $pinjamans = Pinjaman::where('anggota_id', $anggota->id)
            ->with(['angsurans' => function($q) {
                $q->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc');
            }])
            ->orderBy('id', 'desc')
            ->get();
            
        $pinjamanAktif = $pinjamans->where('status', 'berjalan')->first();

        // Variabel untuk summary
        $summary = null;
        if ($pinjamanAktif) {
            $terbayarPokok = $pinjamanAktif->angsurans->sum('pokok_angsuran');
            $sisaPokok = $pinjamanAktif->jumlah_pinjam - $terbayarPokok;
            $angsuranMasuk = $pinjamanAktif->angsurans->count();

            $summary = [
                'pinjaman_aktif' => $pinjamanAktif,
                'terbayar_pokok' => $terbayarPokok,
                'sisa_pokok' => max(0, $sisaPokok),
                'angsuran_masuk' => $angsuranMasuk,
                'jasa_per_bulan' => $pinjamanAktif->hitungTotalJasaPerBulan()
            ];
        }

        return view('pinjaman-pribadi.index', compact('anggota', 'pinjamans', 'summary'));
    }

    public function pdf()
    {
        $user = Auth::user();
        if (!$user->anggota_id) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data anggota.');
        }

        if ($user->role !== 'guru') {
            abort(403);
        }

        $anggota = Anggota::with([
            'pinjamans' => function ($q) {
                $q->with(['angsurans' => function($query) {
                    $query->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc');
                }])->orderBy('id', 'desc');
            }
        ])->findOrFail($user->anggota_id);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.angsuran-history', [
            'anggota' => $anggota,
            'title' => 'Histori Keseluruhan Pinjaman'
        ]);

        return $pdf->download('histori-pinjaman-' . $anggota->nama_anggota . '.pdf');
    }
}
