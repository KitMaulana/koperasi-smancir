<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettingPenjualanSeragam;
use App\Models\PenjualanSeragam;
use App\Models\PembayaranSeragam;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class PemesananPublikController extends Controller
{
    /**
     * Show the public ordering page for seragam
     */
    public function index()
    {
        // Get active setting (current tahun pelajaran)
        $setting = SettingPenjualanSeragam::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->first();

        // Cek apakah portal ditutup (global check: jika setting aktif ada dan is_portal_aktif false)
        $isPortalAktif = $setting ? ($setting->is_portal_aktif ?? true) : true;

        return view('pemesanan.index', compact('setting', 'isPortalAktif'));
    }

    /**
     * Calculate unique transfer code from NISN (last 3 digits)
     */
    private function getKodeUnik($nisn)
    {
        // Get last 3 digits of NISN
        $last3 = substr($nisn, -3);
        return (int) $last3;
    }

    /**
     * Calculate transfer amount = base amount + unique code from NISN
     * The unique code replaces the last 3 digits of the amount
     */
    private function getNominalTransfer($sisaHutang, $nisn)
    {
        $kodeUnik = $this->getKodeUnik($nisn);
        // Floor to nearest 1000, then add unique code
        $base = floor($sisaHutang / 1000) * 1000;
        return $base + $kodeUnik;
    }

    /**
     * Look up student by NISN (AJAX)
     */
    public function cariSiswa(Request $request)
    {
        $request->validate([
            'nisn' => 'required|string|min:3|max:20',
        ]);

        $nisn = $request->nisn;

        // Get active setting
        $setting = SettingPenjualanSeragam::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$setting) {
            return response()->json([
                'found' => false,
                'message' => 'Belum ada tahun pelajaran aktif. Hubungi admin.',
            ]);
        }

        // Search student by NISN in the active tahun pelajaran
        $siswa = PenjualanSeragam::with('setting', 'pembayarans')
            ->where('setting_id', $setting->id)
            ->where('nisn', $nisn)
            ->first();

        if (!$siswa) {
            return response()->json([
                'found' => false,
                'message' => 'NISN tidak ditemukan di data pemesanan seragam tahun ' . $setting->tahun_pelajaran . '. Pastikan NISN Anda sudah didaftarkan oleh admin.',
            ]);
        }

        $targetTagihan = $siswa->getTargetTagihan();
        $totalTerbayar = $siswa->totalTerbayar();
        $sisaHutang = $siswa->getSisaHutang();
        $isLunas = $siswa->isLunas();

        // Determine if student effectively already has an order via the public portal:
        // Only consider online orders, not admin-set beli_paket
        $hasPembayarans = PembayaranSeragam::where('penjualan_seragam_id', $siswa->id)->exists();
        $effectivelyOrdered = $siswa->is_pesan_online || $hasPembayarans;

        if (!$effectivelyOrdered) {
            // Student hasn't ordered yet - show harga_paket as target
            $targetTagihan = $setting->harga_paket;
            $sisaHutang = $setting->harga_paket - $totalTerbayar;
            $isLunas = $totalTerbayar >= $setting->harga_paket;
        }

        // Calculate unique transfer code (last 3 digits of NISN)
        $kodeUnik = $this->getKodeUnik($nisn);
        
        // Use rencana_bayar if available, otherwise use sisaHutang
        $baseAmount = ($siswa->rencana_bayar > 0) ? $siswa->rencana_bayar : $sisaHutang;
        if ($baseAmount > $sisaHutang) {
            $baseAmount = $sisaHutang;
        }
        $nominalTransfer = $baseAmount > 0 ? $this->getNominalTransfer($baseAmount, $nisn) : 0;

        // Get payment history
        $pembayarans = PembayaranSeragam::where('penjualan_seragam_id', $siswa->id)
            ->orderBy('tanggal_bayar', 'desc')
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'tanggal' => $p->tanggal_bayar->format('d M Y'),
                    'jumlah' => number_format($p->jumlah_bayar, 0, ',', '.'),
                    'keterangan' => $p->keterangan ?: 'Pembayaran',
                    'status' => $p->status,
                ];
            });

        // Cek apakah ada pembayaran pending
        $hasPending = PembayaranSeragam::where('penjualan_seragam_id', $siswa->id)
            ->where('status', 'pending')
            ->exists();

        // Ambil pembayaran paling baru untuk menentukan status peringatan penolakan
        $latestPayment = PembayaranSeragam::where('penjualan_seragam_id', $siswa->id)
            ->orderBy('updated_at', 'desc')
            ->first();

        $rejectedReason = ($latestPayment && $latestPayment->status === 'rejected') 
            ? $latestPayment->keterangan 
            : null;

        return response()->json([
            'found' => true,
            'siswa' => [
                'id' => $siswa->id,
                'nama_siswa' => $siswa->nama_siswa,
                'nisn' => $siswa->nisn,
                'asal_smp' => $siswa->asal_smp,
                'kelas' => $siswa->kelas,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'tahun_pelajaran' => $setting->tahun_pelajaran,
                'beli_paket' => $siswa->beli_paket,
                'is_pesan_online' => $effectivelyOrdered,
                'jadwal_pengukuran' => $siswa->jadwal_pengukuran,
                'has_pending' => $hasPending,
                'rejected_reason' => $rejectedReason,
                'rencana_bayar' => $siswa->rencana_bayar,
            ],
            'tagihan' => [
                'target' => $targetTagihan,
                'target_format' => 'Rp ' . number_format($targetTagihan, 0, ',', '.'),
                'terbayar' => $totalTerbayar,
                'terbayar_format' => 'Rp ' . number_format($totalTerbayar, 0, ',', '.'),
                'sisa' => $sisaHutang,
                'sisa_format' => 'Rp ' . number_format($sisaHutang, 0, ',', '.'),
                'is_lunas' => $isLunas,
            ],
            'transfer' => [
                'kode_unik' => $kodeUnik,
                'nominal_transfer' => $nominalTransfer,
                'nominal_transfer_format' => 'Rp ' . number_format($nominalTransfer, 0, ',', '.'),
                'bank' => 'Bank Syariah Indonesia (BSI)',
                'no_rekening' => '1986202567',
                'atas_nama' => 'Koperasi Budi Utama Seragam',
            ],
            'setting' => [
                'jenis_seragam' => $setting->jenis_seragam,
                'harga_paket' => $setting->harga_paket,
                'deskripsi_publik' => $setting->deskripsi_publik,
                'no_wa_admin' => $setting->no_wa_admin,
                'pesan_wa_default' => $setting->pesan_wa_default,
            ],
            'pembayarans' => $pembayarans,
        ]);
    }

    /**
     * Process order submission (konfirmasi pesan seragam)
     */
    public function submit(Request $request)
    {
        $request->validate([
            'nisn' => 'required|string',
            'pernyataan' => 'required|accepted',
            'rencana_bayar' => 'nullable|numeric|min:0'
        ]);

        $setting = SettingPenjualanSeragam::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$setting) {
            return response()->json(['error' => 'Tahun pelajaran tidak aktif'], 400);
        }

        $siswa = PenjualanSeragam::where('setting_id', $setting->id)
            ->where('nisn', $request->nisn)
            ->first();

        if (!$siswa) {
            return response()->json(['error' => 'Siswa tidak ditemukan'], 404);
        }

        if ($request->rencana_bayar > $setting->harga_paket) {
            return response()->json(['error' => 'Rencana nominal pembayaran tidak boleh melebihi total harga paket (Rp ' . number_format($setting->harga_paket, 0, ',', '.') . ')'], 400);
        }

        $siswa->update([
            'beli_paket' => true,
            'is_pesan_online' => true,
            'pemesanan_online_at' => now(),
            'rencana_bayar' => $request->rencana_bayar
        ]);

        return response()->json(['success' => true]);
    }
    /**
     * Process payment confirmation upload
     */
    public function konfirmasiBayar(Request $request)
    {
        $request->validate([
            'nisn' => 'required|string',
            'nominal_transfer' => 'required|numeric|min:1',
            'tanggal_transfer' => 'required|date',
            'bukti_transfer' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $siswa = PenjualanSeragam::where('nisn', $request->nisn)->first();

        if (!$siswa) {
            return response()->json(['error' => 'Data tidak valid'], 400);
        }

        // Limit 1 pending request
        $hasPending = PembayaranSeragam::where('penjualan_seragam_id', $siswa->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return response()->json(['error' => 'Anda masih memiliki permintaan pembayaran yang menunggu verifikasi. Tunggu maksimal 1x24 jam atau batalkan permintaan sebelumnya.'], 400);
        }

        $nisnLength = strlen($siswa->nisn);
        $kodeUnik = 0;
        if ($nisnLength >= 3) {
            $kodeUnik = (int) substr($siswa->nisn, -3);
        }
        $jumlahBayarBersih = $request->nominal_transfer - $kodeUnik;
        if ($jumlahBayarBersih <= 0) {
            $jumlahBayarBersih = $request->nominal_transfer; // fallback
        }

        $sisaHutang = $siswa->getSisaHutang();
        if ($jumlahBayarBersih > $sisaHutang) {
            return response()->json([
                'error' => 'Nominal transfer bersih (Rp ' . number_format($jumlahBayarBersih, 0, ',', '.') . ') tidak boleh melebihi sisa tagihan Anda (Rp ' . number_format($sisaHutang, 0, ',', '.') . '). Silakan masukkan nominal yang sesuai.'
            ], 400);
        }

        $path = $request->file('bukti_transfer')->store('bukti_transfer_seragam', 'public');

        PembayaranSeragam::create([
            'penjualan_seragam_id' => $siswa->id,
            'jumlah_bayar' => $jumlahBayarBersih,
            'tanggal_bayar' => $request->tanggal_transfer,
            'waktu_bayar' => now(),
            'keterangan' => 'Konfirmasi Siswa',
            'status' => 'pending',
            'bukti_transfer' => $path,
            'nominal_transfer' => $request->nominal_transfer
        ]);

        return response()->json(['success' => true]);
    }
    public function updateRencanaBayar(Request $request)
    {
        $request->validate([
            'nisn' => 'required|string',
            'rencana_bayar' => 'required|numeric|min:0'
        ]);

        $setting = SettingPenjualanSeragam::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$setting) return response()->json(['error' => 'Tahun aktif tidak ditemukan'], 404);

        $siswa = PenjualanSeragam::where('setting_id', $setting->id)
            ->where('nisn', $request->nisn)
            ->first();

        if (!$siswa) return response()->json(['error' => 'Siswa tidak ditemukan'], 404);

        $sisaHutang = $siswa->getSisaHutang();
        if ($request->rencana_bayar > $sisaHutang) {
            return response()->json([
                'error' => 'Nominal rencana bayar tidak boleh melebihi sisa tagihan Anda (Rp ' . number_format($sisaHutang, 0, ',', '.') . ')'
            ], 400);
        }

        $siswa->update(['rencana_bayar' => $request->rencana_bayar]);

        $kodeUnik = $this->getKodeUnik($siswa->nisn);
        $nominalTransfer = $this->getNominalTransfer($request->rencana_bayar, $siswa->nisn);

        return response()->json([
            'success' => true,
            'nominal_transfer' => $nominalTransfer,
            'nominal_transfer_format' => 'Rp ' . number_format($nominalTransfer, 0, ',', '.')
        ]);
    }

    /**
     * Batal Bayar (hapus status pending)
     */
    public function batalBayar(Request $request)
    {
        $request->validate([
            'nisn' => 'required|string'
        ]);

        $siswa = PenjualanSeragam::where('nisn', $request->nisn)->first();
        if (!$siswa) return response()->json(['error' => 'Data tidak valid'], 400);

        // Cari pembayaran pending dan hapus
        $pendingPayment = PembayaranSeragam::where('penjualan_seragam_id', $siswa->id)
            ->where('status', 'pending')
            ->first();

        if ($pendingPayment) {
            // Hapus file bukti transfer jika ada
            if ($pendingPayment->bukti_transfer && \Illuminate\Support\Facades\Storage::disk('public')->exists($pendingPayment->bukti_transfer)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pendingPayment->bukti_transfer);
            }
            $pendingPayment->delete();
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Tidak ada pembayaran tertunda yang bisa dibatalkan.'], 400);
    }

    /**
     * Kwitansi Pembayaran
     */
    public function kwitansi($id)
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Hanya admin yang dapat mencetak kwitansi.');
        }

        $pembayaran = PembayaranSeragam::with('penjualan.setting')->findOrFail($id);

        if ($pembayaran->status !== 'verified') {
            abort(403, 'Kwitansi belum bisa diunduh karena pembayaran belum diverifikasi.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pemesanan.kwitansi', compact('pembayaran'))
                ->setPaper('a4', 'portrait');
                
        return $pdf->download('Kwitansi_Seragam_'.$pembayaran->penjualan->nisn.'_'.date('Ymd').'.pdf');
    }
}
