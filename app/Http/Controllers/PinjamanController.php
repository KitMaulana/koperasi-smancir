<?php

namespace App\Http\Controllers;

use App\Models\Pinjaman;
use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\AccountingPeriod;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PinjamanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);
        $query = Anggota::where('jenis_anggota', 'guru');

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }

        $gurusp = $query->with([
                'pinjamans' => function ($q) {
                    $q->with(['angsurans' => function($sq) {
                        $sq->orderBy('waktu_bayar', 'asc');
                    }])->orderBy('id', 'asc');
                }
            ])->paginate($perPage)->appends($request->query());

        // Ambil daftar tahun yang sudah dilakukan Tutup Buku Tahunan (month = 0 dan is_closed = true)
        $closedYears = AccountingPeriod::where('month', 0)
            ->where('is_closed', true)
            ->pluck('year')
            ->map(fn($y) => (int) $y)
            ->toArray();

        foreach ($gurusp as $guru) {
            $pinjaman = $guru->pinjamans->where('status', 'berjalan')->last() ?? $guru->pinjamans->last();
            if ($pinjaman) {
                $guru->pinjaman_berjalan = $pinjaman;
                $guru->terbayar_pokok = $pinjaman->angsurans->sum('pokok_angsuran');
                $guru->sisa_pinjaman = $pinjaman->jumlah_pinjam - $guru->terbayar_pokok;
            } else {
                $guru->pinjaman_berjalan = null;
            }

            // Kolom terbayar jasa hanya menjumlahkan tahun 2026 (tahun 2025 ke bawah dianggap sudah tutup buku)
            // dan akan ter-reset jika tahun 2026 telah dilakukan tutup buku tahunan
            $guru->terbayar_jasa = $guru->pinjamans->flatMap->angsurans
                ->filter(function ($angsuran) use ($closedYears) {
                    $year = (int) date('Y', strtotime($angsuran->waktu_bayar));
                    return $year == 2026 && !in_array($year, $closedYears);
                })
                ->sum('bunga_jasa');
        }

        // Fetch all guru for the select modal (not limited by pagination)
        $semuaGuru = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif')->with(['pinjamans' => function ($q) {
            $q->with(['angsurans' => function($sq) {
                $sq->orderBy('waktu_bayar', 'asc');
            }])->orderBy('id', 'asc');
        }])->get();
        foreach ($semuaGuru as $guru) {
            $lastPinjaman = $guru->pinjamans->where('status', 'berjalan')->last() ?? $guru->pinjamans->last();
            $guru->pinjaman_berjalan = $lastPinjaman ?? null;
            if ($lastPinjaman && $lastPinjaman->status == 'berjalan') {
                $guru->sisa_pokok_aktif = $lastPinjaman->jumlah_pinjam - $lastPinjaman->angsurans->sum('pokok_angsuran');
                $guru->jasa_aktif = $lastPinjaman->dana_cair * 0.005;
            } else {
                $guru->sisa_pokok_aktif = 0;
                $guru->jasa_aktif = 0;
            }
        }

        return view('pinjaman.index', compact('gurusp', 'semuaGuru', 'search', 'perPage'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'anggota_id' => 'required|exists:anggotas,id',
            'jumlah_pinjam' => 'required|numeric|min:1',
            'lama_angsuran' => 'required|integer|min:1',
            'tanggal_pinjam' => 'required|date',
        ]);

        if (\App\Models\Anggota::isAdminOperatorId($request->anggota_id)) {
            return back()->with('error', 'Pengajuan ditolak: Akun Admin / Operator hanya berfungsi sebagai operator penginput data dan tidak dihitung sebagai anggota maupun akuntansi koperasi.');
        }

        if (\App\Models\AccountingPeriod::isClosed($request->tanggal_pinjam)) {
            return back()->with('error', 'Pencairan gagal: Periode akuntansi untuk tanggal pinjaman tersebut sudah ditutup (Closed).');
        }

        // Lock: prevent double submissions for the same member within 3 seconds
        $lockKey = 'lock_pinjaman_' . $request->anggota_id;
        if (!\Illuminate\Support\Facades\Cache::add($lockKey, true, 3)) {
            return back()->with('error', 'Gagal: Transaksi sedang diproses. Mohon tunggu 3 detik untuk menginput data baru pada nama yang sama.');
        }

        // Check if guru has an active loan (Top-Up scenario)
        $pinjamanAktif = Pinjaman::where('anggota_id', $request->anggota_id)
            ->where('status', 'berjalan')
            ->latest('id')
            ->first();

        if ($pinjamanAktif) {
            // === TOP-UP SCENARIO ===
            $sisaPokokLama = $pinjamanAktif->jumlah_pinjam - $pinjamanAktif->angsurans()->sum('pokok_angsuran');
            $jasaLama = $pinjamanAktif->dana_cair * 0.005; // jasa dari pinjaman lama
            $nominalTopupBaru = $request->jumlah_pinjam; // dana baru yang dicairkan
            $totalPinjamanBaru = $sisaPokokLama + $nominalTopupBaru; // total pokok gabungan

            // Tandai pinjaman lama sebagai lunas (Top-Up pinjaman)
            $pinjamanAktif->update(['status' => 'lunas']);

            // Buat pinjaman baru (top-up)
            $pinjaman = new Pinjaman();
            $pinjaman->anggota_id = $request->anggota_id;
            $pinjaman->parent_pinjaman_id = $pinjamanAktif->id;
            $pinjaman->jumlah_pinjam = $totalPinjamanBaru;
            $pinjaman->lama_angsuran = $request->lama_angsuran;
            $pinjaman->bunga = 0;
            $pinjaman->status = 'berjalan';
            $pinjaman->tanggal_pinjam = $request->tanggal_pinjam;
            $pinjaman->sisa_pokok_lama = $sisaPokokLama;
            $pinjaman->jasa_lama = $jasaLama;
            $pinjaman->terbayar_pokok_lama = 0;
            $pinjaman->dana_cair = $nominalTopupBaru;
            $pinjaman->save();

            // Dana Transit: hanya dana baru yang dicairkan
            \App\Models\DanaTransit::create([
                'jenis' => 'keluar',
                'jumlah' => $nominalTopupBaru,
                'keterangan' => 'Pencairan Top-Up pinjaman untuk anggota: ' . \App\Models\Anggota::find($request->anggota_id)->nama_anggota . ' (Sisa pokok lama: Rp ' . number_format($sisaPokokLama, 0, ',', '.') . ')',
                'sumber' => 'pinjaman',
                'referensi_id' => $pinjaman->id,
                'waktu_transaksi' => $request->tanggal_pinjam . ' ' . now()->format('H:i:s'),
            ]);

            // Jurnal: hanya dana baru yang dicairkan
            $accountingService = app(\App\Services\AccountingService::class);
            $accountingService->recordPinjamanTopup($pinjaman, $nominalTopupBaru, $sisaPokokLama);

            // QUEUE WHATSAPP NOTIFICATION
            $anggota = \App\Models\Anggota::find($request->anggota_id);
            \App\Services\WhatsAppService::queue($anggota, 'Pinjaman', $pinjaman->id, [
                'nama' => $anggota->nama_anggota,
                'nominal' => 'Rp ' . number_format($totalPinjamanBaru, 0, ',', '.'),
                'tanggal' => \Carbon\Carbon::parse($request->tanggal_pinjam)->translatedFormat('d F Y')
            ]);

            return redirect()->route('pinjaman.index')->with('success',
                'Top-Up pinjaman berhasil! Dana cair: Rp ' . number_format($nominalTopupBaru, 0, ',', '.') .
                ', Sisa pokok lama: Rp ' . number_format($sisaPokokLama, 0, ',', '.') .
                ', Total pinjaman baru: Rp ' . number_format($totalPinjamanBaru, 0, ',', '.')
            );
        }

        // === PINJAMAN BARU BIASA ===
        $pinjaman = new Pinjaman();
        $pinjaman->anggota_id = $request->anggota_id;
        $pinjaman->jumlah_pinjam = $request->jumlah_pinjam;
        $pinjaman->lama_angsuran = $request->lama_angsuran;
        $pinjaman->bunga = 0;
        $pinjaman->status = 'berjalan';
        $pinjaman->tanggal_pinjam = $request->tanggal_pinjam;
        $pinjaman->dana_cair = $request->jumlah_pinjam;
        $pinjaman->save();

        \App\Models\DanaTransit::create([
            'jenis' => 'keluar',
            'jumlah' => $pinjaman->jumlah_pinjam,
            'keterangan' => 'Pencairan pinjaman untuk anggota: ' . \App\Models\Anggota::find($request->anggota_id)->nama_anggota,
            'sumber' => 'pinjaman',
            'referensi_id' => $pinjaman->id,
            'waktu_transaksi' => $request->tanggal_pinjam . ' ' . now()->format('H:i:s'),
        ]);

        $accountingService = app(\App\Services\AccountingService::class);
        $accountingService->recordPinjaman($pinjaman);

        // QUEUE WHATSAPP NOTIFICATION
        $anggota = \App\Models\Anggota::find($request->anggota_id);
        \App\Services\WhatsAppService::queue($anggota, 'Pinjaman', $pinjaman->id, [
            'nama' => $anggota->nama_anggota,
            'nominal' => 'Rp ' . number_format($pinjaman->jumlah_pinjam, 0, ',', '.'),
            'tanggal' => \Carbon\Carbon::parse($request->tanggal_pinjam)->translatedFormat('d F Y')
        ]);

        return redirect()->route('pinjaman.index')->with('success', 'Pengajuan pinjaman berhasil dan berjalan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'jumlah_pinjam' => 'required|numeric|min:1',
            'lama_angsuran' => 'required|integer|min:1',
            'tanggal_pinjam' => 'required|date'
        ]);

        $pinjaman = Pinjaman::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($request->tanggal_pinjam) || \App\Models\AccountingPeriod::isClosed($pinjaman->tanggal_pinjam)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        // Jika jumlah pinjam berubah, pastikan belum ada angsuran
        if ($request->jumlah_pinjam != $pinjaman->jumlah_pinjam && $pinjaman->angsurans()->count() > 0) {
            return back()->with('error', 'Gagal: Nominal pinjaman tidak bisa diubah karena sudah ada riwayat angsuran. Silakan hapus angsuran terlebih dahulu jika ingin mengubah nominal pinjaman.');
        }

        $danaCair = $pinjaman->isTopup()
            ? ($request->jumlah_pinjam - (float) $pinjaman->sisa_pokok_lama)
            : (float) $request->jumlah_pinjam;

        if ($pinjaman->isTopup() && $danaCair <= 0) {
            return back()->with('error', 'Gagal: Nominal total pinjaman Top-Up harus lebih besar dari sisa pokok pinjaman lama (Rp ' . number_format((float) $pinjaman->sisa_pokok_lama, 0, ',', '.') . ').');
        }

        \DB::transaction(function () use ($pinjaman, $request, $danaCair) {
            $pinjaman->update([
                'jumlah_pinjam' => $request->jumlah_pinjam,
                'lama_angsuran' => $request->lama_angsuran,
                'tanggal_pinjam' => $request->tanggal_pinjam,
                'dana_cair' => $danaCair,
            ]);

            // Update Dana Transit
            $danaTransit = \App\Models\DanaTransit::where('sumber', 'pinjaman')->where('referensi_id', $pinjaman->id)->first();
            if ($danaTransit) {
                $danaTransit->update([
                    'jumlah' => $danaCair,
                    'waktu_transaksi' => $request->tanggal_pinjam
                ]);
            }

            // Update Jurnal (hormati status exclude_mode apabila transaksi memang dikecualikan dari jurnal)
            $accountingService = app(\App\Services\AccountingService::class);
            $accountingService->deleteJournal('Pinjaman', $pinjaman->id);
            $shouldSkipJournal = $danaTransit && ($danaTransit->exclude_calculation || in_array($danaTransit->exclude_mode, ['journal', 'all'], true));
            if (!$shouldSkipJournal) {
                if ($pinjaman->isTopup()) {
                    $accountingService->recordPinjamanTopup($pinjaman, $danaCair, $pinjaman->sisa_pokok_lama);
                } else {
                    $accountingService->recordPinjaman($pinjaman);
                }
            }
        });

        return back()->with('success', 'Data Pinjaman berhasil diperbarui.');
    }

    public function storeAngsuran(Request $request)
    {
        $request->validate([
            'pinjaman_id' => 'required|exists:pinjamans,id',
            'jumlah_bayar' => 'required|numeric|min:1',
            'waktu_bayar' => 'required|date'
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_bayar)) {
            return back()->with('error', 'Pembayaran gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $pinjaman = Pinjaman::findOrFail($request->pinjaman_id);

        // Lock: prevent double submissions for the same member within 3 seconds
        $lockKey = 'lock_angsuran_' . $pinjaman->anggota_id;
        if (!\Illuminate\Support\Facades\Cache::add($lockKey, true, 3)) {
            return back()->with('error', 'Gagal: Transaksi sedang diproses. Mohon tunggu 3 detik untuk menginput data baru pada nama yang sama.');
        }
        $jumlahB = $request->jumlah_bayar;

        // === Hitung Jasa Berlapis (Default) ===
        $jasaBaruDefault = $pinjaman->dana_cair * 0.005;
        $jasaLamaDefault = 0;

        if ($pinjaman->isTopup() && !$pinjaman->pokokLamaSudahLunas()) {
            $jasaLamaDefault = $pinjaman->jasa_lama;
        }

        $totalJasaDefault = $jasaBaruDefault + $jasaLamaDefault;
        $pokokDefault = max(0, $jumlahB - $totalJasaDefault);

        // Jika ada input manual, gunakan itu. Jika tidak, gunakan default hitungan sistem.
        $totalJasa = $request->has('bunga_jasa') ? $request->bunga_jasa : $totalJasaDefault;
        $pokok = $request->has('pokok_angsuran') ? $request->pokok_angsuran : $pokokDefault;

        if ($totalJasa === null || $totalJasa === '') {
            $totalJasa = 0;
        } else {
            $totalJasa = (float) $totalJasa;
        }

        if ($pokok === null || $pokok === '') {
            $pokok = 0;
        } else {
            $pokok = (float) $pokok;
        }

        // Validasi agar total tetap sama dengan jumlah bayar
        if (abs(($totalJasa + $pokok) - $jumlahB) > 0.1) { // tolerance for rounding
             $pokok = $jumlahB - $totalJasa; // Paksa pokok menyesuaikan jasa jika ada selisih
        }

        // Cek sisa pinjaman keseluruhan untuk mencegah minus
        $terbayarPokokSebelumnya = $pinjaman->angsurans()->sum('pokok_angsuran');
        $sisaPokokKeseluruhan = $pinjaman->jumlah_pinjam - $terbayarPokokSebelumnya;

        if ($pokok > $sisaPokokKeseluruhan) {
            $maxBayar = $sisaPokokKeseluruhan + $totalJasa;
            return back()->with('error', 'Pembayaran ditolak: Sisa pokok pinjaman saat ini adalah Rp ' . number_format($sisaPokokKeseluruhan, 0, ',', '.') . '. Maksimal nominal yang dapat dibayar (pokok + jasa) adalah Rp ' . number_format($maxBayar, 0, ',', '.'));
        }

        // === Update tracker terbayar_pokok_lama ===
        $pokokMasukLama = 0;
        if ($pinjaman->isTopup() && !$pinjaman->pokokLamaSudahLunas() && $pokok > 0) {
            $sisaPokokLama = $pinjaman->sisaPokokLamaBelumLunas();
            $pokokMasukLama = min($pokok, $sisaPokokLama);
            $pinjaman->terbayar_pokok_lama += $pokokMasukLama;
            $pinjaman->save();
        }

        $angsuran = \App\Models\Angsuran::create([
            'pinjaman_id' => $pinjaman->id,
            'jumlah_bayar' => $jumlahB,
            'bunga_jasa' => $totalJasa,
            'pokok_angsuran' => $pokok,
            'waktu_bayar' => \Carbon\Carbon::parse($request->waktu_bayar)->format('Y-m-d H:i:s')
        ]);

        \App\Models\DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => $jumlahB,
            'keterangan' => 'Pembayaran angsuran pinjaman atas nama: ' . $pinjaman->anggota->nama_anggota,
            'sumber' => 'angsuran',
            'referensi_id' => $angsuran->id,
            'waktu_transaksi' => \Carbon\Carbon::parse($request->waktu_bayar)->format('Y-m-d H:i:s'),
        ]);

        $accountingService = app(\App\Services\AccountingService::class);
        $accountingService->recordAngsuran($angsuran);

        // Check if lunas
        $terbayarPokok = $pinjaman->angsurans()->sum('pokok_angsuran');
        $sisaPokok = $pinjaman->jumlah_pinjam - $terbayarPokok;
        if ($sisaPokok <= 0) {
            $pinjaman->update(['status' => 'lunas']);
        }

        // QUEUE WHATSAPP NOTIFICATION
        $anggota = \App\Models\Anggota::find($pinjaman->anggota_id);
        $angsuranKe = $pinjaman->angsurans()->count();
        \App\Services\WhatsAppService::queue($anggota, 'Angsuran', $angsuran->id, [
            'nama' => $anggota->nama_anggota,
            'nominal' => 'Rp ' . number_format($jumlahB, 0, ',', '.'),
            'angsuran_ke' => $angsuranKe,
            'tanggal' => \Carbon\Carbon::parse($request->waktu_bayar)->translatedFormat('d F Y'),
            'sisa_pinjaman' => 'Rp ' . number_format(max(0, $sisaPokok), 0, ',', '.')
        ]);

        if ($sisaPokok <= 0) {
            return back()->with('success', 'Angsuran berhasil dibayar dan Pinjaman Lunas!');
        }

        return back()->with('success', 'Angsuran berhasil dibayar!');
    }

    public function updateAngsuran(Request $request, $id)
    {
        $request->validate([
            'jumlah_bayar' => 'required|numeric|min:1',
            'waktu_bayar' => 'required|date'
        ]);

        $angsuran = \App\Models\Angsuran::findOrFail($id);
        $pinjaman = $angsuran->pinjaman;

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_bayar) || \App\Models\AccountingPeriod::isClosed($angsuran->waktu_bayar)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($angsuran, $pinjaman, $request) {
            // Recalculate pokok & jasa (Default)
            $jasaBaruDefault = $pinjaman->dana_cair * 0.005;
            $jasaLamaDefault = ($pinjaman->isTopup() && !$pinjaman->pokokLamaSudahLunas()) ? $pinjaman->jasa_lama : 0;
            $totalJasaDefault = $jasaBaruDefault + $jasaLamaDefault;
            $pokokDefault = max(0, $request->jumlah_bayar - $totalJasaDefault);

            // Gunakan manual jika ada, else default
            $totalJasa = $request->has('bunga_jasa') ? $request->bunga_jasa : $totalJasaDefault;
            $pokok = $request->has('pokok_angsuran') ? $request->pokok_angsuran : $pokokDefault;

            if ($totalJasa === null || $totalJasa === '') {
                $totalJasa = 0;
            } else {
                $totalJasa = (float) $totalJasa;
            }

            if ($pokok === null || $pokok === '') {
                $pokok = 0;
            } else {
                $pokok = (float) $pokok;
            }

            // Sync total
            if (abs(($totalJasa + $pokok) - $request->jumlah_bayar) > 0.1) {
                $pokok = $request->jumlah_bayar - $totalJasa;
            }

            $angsuran->update([
                'jumlah_bayar' => $request->jumlah_bayar,
                'bunga_jasa' => $totalJasa,
                'pokok_angsuran' => $pokok,
                'waktu_bayar' => \Carbon\Carbon::parse($request->waktu_bayar)->format('Y-m-d H:i:s')
            ]);

            // Update track terbayar_pokok_lama if top-up
            if ($pinjaman->isTopup()) {
                $this->recalculatePokokLama($pinjaman);
            }

            // Update Dana Transit
            $danaTransit = \App\Models\DanaTransit::where('sumber', 'angsuran')->where('referensi_id', $angsuran->id)->first();
            if ($danaTransit) {
                $danaTransit->update([
                    'jumlah' => $request->jumlah_bayar,
                    'waktu_transaksi' => \Carbon\Carbon::parse($request->waktu_bayar)->format('Y-m-d H:i:s')
                ]);
            }

            // Update Jurnal
            $accountingService = app(\App\Services\AccountingService::class);
            $accountingService->deleteJournal('Angsuran', $angsuran->id);
            $accountingService->recordAngsuran($angsuran);

            // Re-check lunas status
            $terbayarPokok = $pinjaman->angsurans()->sum('pokok_angsuran');
            if ($pinjaman->jumlah_pinjam - $terbayarPokok <= 0) {
                $pinjaman->update(['status' => 'lunas']);
            } else {
                // Jangan ubah status pinjaman lama menjadi 'berjalan' jika sudah di-topup
                if (!$pinjaman->topupPinjaman()->exists()) {
                    $pinjaman->update(['status' => 'berjalan']);
                }
            }
        });

        return back()->with('success', 'Data Angsuran berhasil diperbarui.');
    }

    public function pdf($id, Request $request)
    {
        $anggota = Anggota::with([
            'pinjamans' => function ($q) {
                $q->with('angsurans')->orderBy('tanggal_pinjam', 'asc');
            }
        ])->findOrFail($id);

        $title = 'Histori Keseluruhan Pinjaman';
        $data = [
            'anggota' => $anggota,
            'title' => $title
        ];

        if ($request->get('format') == 'excel') {
            return Excel::download(new ReportExport('pdf.angsuran-history', $data, $title), 'histori-pinjaman-' . $anggota->nama_anggota . '.xlsx');
        }

        return Pdf::loadView('pdf.angsuran-history', $data)->download('histori-pinjaman-' . $anggota->nama_anggota . '.pdf');
    }

    public function destroy($id)
    {
        $pinjaman = Pinjaman::with(['angsurans', 'parentPinjaman'])->findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($pinjaman->tanggal_pinjam)) {
            return back()->with('error', 'Penghapusan gagal: Periode akuntansi pencairan pinjaman ini sudah ditutup (Closed).');
        }

        foreach ($pinjaman->angsurans as $angsuran) {
            if (\App\Models\AccountingPeriod::isClosed($angsuran->waktu_bayar)) {
                return back()->with('error', 'Penghapusan gagal: Terdapat riwayat angsuran pada periode akuntansi yang sudah ditutup (Closed).');
            }
        }

        if ($pinjaman->topupPinjaman()->exists()) {
            return back()->with('error', 'Penghapusan gagal: Pinjaman ini sudah diteruskan ke pinjaman Top-Up. Hapus pinjaman Top-Up turunannya terlebih dahulu.');
        }

        \DB::transaction(function () use ($pinjaman) {
            $accountingService = app(\App\Services\AccountingService::class);

            foreach ($pinjaman->angsurans as $angsuran) {
                \App\Models\DanaTransit::where('sumber', 'angsuran')->where('referensi_id', $angsuran->id)->delete();
                $accountingService->deleteJournal('Angsuran', $angsuran->id);
                $angsuran->delete();
            }

            \App\Models\DanaTransit::where('sumber', 'pinjaman')->where('referensi_id', $pinjaman->id)->delete();

            // If this was a top-up, revert the parent pinjaman to berjalan
            if ($pinjaman->isTopup() && $pinjaman->parentPinjaman) {
                $pinjaman->parentPinjaman->update(['status' => 'berjalan']);
            }

            $accountingService->deleteJournal('Pinjaman', $pinjaman->id);
            $pinjaman->delete();
        });

        return back()->with('success', 'Data Pinjaman beserta riwayat angsuran berhasil dihapus.');
    }

    public function destroyAngsuran($id)
    {
        $angsuran = \App\Models\Angsuran::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($angsuran->waktu_bayar)) {
            return back()->with('error', 'Penghapusan gagal: Periode akuntansi angsuran tersebut sudah ditutup (Closed).');
        }

        $pinjaman = $angsuran->pinjaman;

        \DB::transaction(function () use ($angsuran, $pinjaman) {
            // Cleanup Dana Transit
            \App\Models\DanaTransit::where('sumber', 'angsuran')->where('referensi_id', $angsuran->id)->delete();

            // Cleanup Accounting Journal
            $accountingService = app(\App\Services\AccountingService::class);
            $accountingService->deleteJournal('Angsuran', $angsuran->id);

            $angsuran->delete();

            // Recalculate terbayar_pokok_lama from remaining angsurans if top-up
            if ($pinjaman->isTopup()) {
                $this->recalculatePokokLama($pinjaman);
            }

            // Check if pinjaman needs to be reverted to berjalan
            if ($pinjaman->status == 'lunas') {
                // Jangan ubah status pinjaman lama menjadi 'berjalan' jika sudah di-topup
                if (!$pinjaman->topupPinjaman()->exists()) {
                    $terbayarPokok = $pinjaman->angsurans()->sum('pokok_angsuran');
                    if ($pinjaman->jumlah_pinjam - $terbayarPokok > 0) {
                        $pinjaman->update(['status' => 'berjalan']);
                    }
                }
            }
        });

        return back()->with('success', 'Data Angsuran berhasil dihapus.');
    }

    /**
     * Recalculate terbayar_pokok_lama from scratch based on remaining angsurans
     */
    private function recalculatePokokLama(Pinjaman $pinjaman)
    {
        if (!$pinjaman->isTopup()) return;

        $totalPokokTerbayar = 0;
        $sisaPokokLama = $pinjaman->sisa_pokok_lama;
        $terbayarPokokLama = 0;

        // Replay all angsurans in order
        $angsurans = $pinjaman->angsurans()->orderBy('waktu_bayar', 'asc')->orderBy('id', 'asc')->get();
        foreach ($angsurans as $ang) {
            $pokok = $ang->pokok_angsuran;
            if ($pokok > 0 && $terbayarPokokLama < $sisaPokokLama) {
                $masukLama = min($pokok, $sisaPokokLama - $terbayarPokokLama);
                $terbayarPokokLama += $masukLama;
            }
        }

        $pinjaman->update(['terbayar_pokok_lama' => $terbayarPokokLama]);
    }
}
