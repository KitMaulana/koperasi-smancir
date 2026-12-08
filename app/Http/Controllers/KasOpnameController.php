<?php

namespace App\Http\Controllers;

use App\Models\DanaTransit;
use App\Models\KasOpname;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Kas Opname: hitung uang fisik (tunai per pecahan + saldo rekening + lain-lain), bandingkan dengan saldo Buku Kas
 * pada tanggal yang sama, lalu simpan sebagai berita acara. Tidak membuat jurnal; selisih harus ditelusuri dan,
 * bila perlu, dikoreksi lewat transaksi Buku Kas biasa.
 */
class KasOpnameController extends Controller
{
    /** Peran yang mengelola Buku Kas (sama dengan menu Buku Kas). */
    private const ROLES = ['admin', 'admin_ksp'];

    public function index(Request $request)
    {
        $this->authorizeAccess($request);

        $opnames = KasOpname::with('user')->orderByDesc('tanggal')->orderByDesc('id')->paginate(15);
        $today = now()->startOfDay();
        $saldoHariIni = DanaTransit::kasBalanceAt($today);

        return view('dana-transit.kas-opname', [
            'opnames' => $opnames,
            'pecahan' => KasOpname::PECAHAN,
            'today' => $today,
            'saldoHariIni' => $saldoHariIni,
            'isSuperAdmin' => (bool) $request->user()?->isSuperAdmin(),
        ]);
    }

    /** Saldo Buku Kas & Kas Neraca pada tanggal tertentu (untuk pratinjau selisih di form). */
    public function saldo(Request $request)
    {
        $this->authorizeAccess($request);
        $request->validate(['tanggal' => 'required|date']);

        $kas = DanaTransit::kasBalanceAt(Carbon::parse($request->tanggal));

        return response()->json([
            'tanggal' => Carbon::parse($request->tanggal)->toDateString(),
            'saldo_buku' => round($kas['saldo'], 2),
            'saldo_neraca' => round($kas['kas_neraca'], 2),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess($request);

        $data = $request->validate([
            'tanggal' => 'required|date|before_or_equal:today',
            'pecahan' => 'nullable|array',
            'pecahan.*' => 'nullable|integer|min:0',
            'saldo_bank' => 'nullable|numeric|min:0',
            'lain_lain' => 'nullable|numeric|min:0',
            'keterangan_lain' => 'nullable|string|max:255',
            'catatan' => 'nullable|string|max:2000',
        ]);

        $rincian = [];
        $totalTunai = 0;
        foreach (KasOpname::PECAHAN as $nominal) {
            $lembar = (int) ($data['pecahan'][$nominal] ?? 0);
            if ($lembar > 0) {
                $rincian[(string) $nominal] = $lembar;
                $totalTunai += $lembar * $nominal;
            }
        }
        $saldoBank = (float) ($data['saldo_bank'] ?? 0);
        $lainLain = (float) ($data['lain_lain'] ?? 0);
        $saldoFisik = $totalTunai + $saldoBank + $lainLain;

        if ($saldoFisik <= 0) {
            return back()->withInput()->with('error', 'Isi minimal satu hasil hitung: jumlah lembar/keping uang tunai, saldo rekening, atau lain-lain.');
        }

        // Saldo buku diambil saat disimpan (snapshot) agar berita acara tidak berubah bila transaksi diedit kemudian.
        $kas = DanaTransit::kasBalanceAt(Carbon::parse($data['tanggal']));

        $opname = KasOpname::create([
            'tanggal' => Carbon::parse($data['tanggal'])->toDateString(),
            'rincian_pecahan' => $rincian,
            'total_tunai' => $totalTunai,
            'saldo_bank' => $saldoBank,
            'lain_lain' => $lainLain,
            'keterangan_lain' => $data['keterangan_lain'] ?? null,
            'saldo_fisik' => $saldoFisik,
            'saldo_buku' => round($kas['saldo'], 2),
            'saldo_neraca' => round($kas['kas_neraca'], 2),
            'selisih' => round($saldoFisik - $kas['saldo'], 2),
            'catatan' => $data['catatan'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        $msg = $opname->status === 'cocok'
            ? 'Kas opname tersimpan: uang fisik COCOK dengan saldo Buku Kas.'
            : 'Kas opname tersimpan dengan selisih Rp ' . number_format(abs($opname->selisih), 0, ',', '.')
                . ' (fisik ' . ($opname->status === 'lebih' ? 'lebih' : 'kurang') . ' dari Buku Kas). Telusuri penyebabnya sebelum membuat koreksi.';

        return redirect()->route('kas-opname.index')->with($opname->status === 'cocok' ? 'success' : 'warning', $msg);
    }

    public function print(Request $request, KasOpname $kasOpname)
    {
        $this->authorizeAccess($request);

        return view('dana-transit.kas-opname-print', ['opname' => $kasOpname->load('user'), 'pecahan' => KasOpname::PECAHAN]);
    }

    public function destroy(Request $request, KasOpname $kasOpname)
    {
        $this->authorizeAccess($request);
        if (!$request->user()?->isSuperAdmin()) {
            return back()->with('error', 'Berita acara kas opname hanya dapat dihapus oleh Super Admin.');
        }

        $kasOpname->delete();

        return back()->with('success', 'Berita acara kas opname dihapus.');
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless(in_array($request->user()?->role, self::ROLES, true), 403);
    }
}
