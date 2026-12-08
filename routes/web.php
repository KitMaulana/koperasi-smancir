<?php

use Illuminate\Support\Facades\Route;

use App\Models\Anggota;
use App\Models\Simpanan;
use App\Models\Pinjaman;

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\SimpananController;
use App\Http\Controllers\SimpananGuruController;
use App\Http\Controllers\SimpananSiswaController;
use App\Http\Controllers\PinjamanController;

use App\Http\Controllers\AuthController;

use App\Http\Controllers\ActivityLogController;

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Sementara untuk Migrasi di Hostinger
Route::get('/jalankan-migrasi-koperasi', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return '<h3>Migrasi database Koperasi berhasil dijalankan di Hostinger!</h3><p>Semua tabel telah sukses dibuat di MySQL Hostinger Anda.</p>';
    } catch (\Exception $e) {
        return '<h3>Gagal menjalankan migrasi:</h3><pre>' . $e->getMessage() . '</pre>';
    }
});

Route::get('/jalankan-backfill-koperasi', function () {
    try {
        $users = \App\Models\User::all();
        $updatedCount = 0;
        foreach ($users as $user) {
            if (\Illuminate\Support\Facades\Hash::check('budiutama123', $user->password)) {
                $user->password_plain = 'budiutama123';
                $user->save();
                $updatedCount++;
            }
        }
        return "<h3>Backfill Password Berhasil!</h3><p>Berhasil memperbarui {$updatedCount} user dengan password_plain = 'budiutama123' di Hosting.</p>";
    } catch (\Exception $e) {
        return '<h3>Gagal menjalankan backfill:</h3><pre>' . $e->getMessage() . '</pre>';
    }
});

// Fallback Route untuk menyajikan berkas storage jika symlink dinonaktifkan di shared hosting
Route::get('/storage/{folder}/{filename}', function ($folder, $filename) {
    $path = storage_path('app/public/' . $folder . '/' . $filename);
    if (!file_exists($path)) {
        abort(404);
    }
    $file = file_get_contents($path);
    $type = mime_content_type($path);
    return response($file)->header('Content-Type', $type);
})->where('folder', '[a-zA-Z0-9_\-]+')->where('filename', '[a-zA-Z0-9_\-\.]+');

// Presentation Slide Deck (Printable to PDF)
Route::get('/presentation', [\App\Http\Controllers\PresentationController::class, 'index'])->name('presentation');

// === Pemesanan Seragam Publik (Siswa, tanpa auth) ===
Route::get('/pesan-seragam', [\App\Http\Controllers\PemesananPublikController::class, 'index'])->name('pemesanan.seragam');
Route::post('/pesan-seragam/cari', [\App\Http\Controllers\PemesananPublikController::class, 'cariSiswa'])->name('pemesanan.cari');
Route::post('/pesan-seragam/submit', [\App\Http\Controllers\PemesananPublikController::class, 'submit'])->name('pemesanan.submit');
Route::post('/pesan-seragam/update-rencana', [\App\Http\Controllers\PemesananPublikController::class, 'updateRencanaBayar'])->name('pemesanan.update_rencana');
Route::post('/pesan-seragam/konfirmasi-bayar', [\App\Http\Controllers\PemesananPublikController::class, 'konfirmasiBayar'])->name('pemesanan.konfirmasi_bayar');
Route::post('/pesan-seragam/batal-bayar', [\App\Http\Controllers\PemesananPublikController::class, 'batalBayar'])->name('pemesanan.batal_bayar');
Route::get('/pesan-seragam/kwitansi/{id}', [\App\Http\Controllers\PemesananPublikController::class, 'kwitansi'])->name('pemesanan.kwitansi');
Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
        $user = auth()->user();

        // Admin data
        $totalAnggota = Anggota::where('status', 'aktif')->count();
        $totalGuru = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif')->count();
        $totalSiswa = Anggota::where('jenis_anggota', 'siswa')->where('status', 'aktif')->count();
        $totalSimpananMasuk = Simpanan::where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalSimpananKeluar = Simpanan::where('jenis_transaksi', 'keluar')->sum('jumlah');
        $totalSimpanan = $totalSimpananMasuk - $totalSimpananKeluar;

        $totalSimpananGuruMasuk = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalSimpananGuruKeluar = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $totalSimpananGuru = $totalSimpananGuruMasuk - $totalSimpananGuruKeluar;

        $totalSimpananSiswaMasuk = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'siswa');
        })->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalSimpananSiswaKeluar = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'siswa');
        })->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $totalSimpananSiswa = $totalSimpananSiswaMasuk - $totalSimpananSiswaKeluar;

        // Breakdown Simpanan Guru (Pokok, Wajib, Sukarela)
        $totalSimpananPokokGuruMasuk = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_simpanan', 'pokok')->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalSimpananPokokGuruKeluar = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_simpanan', 'pokok')->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $totalSimpananPokokGuru = $totalSimpananPokokGuruMasuk - $totalSimpananPokokGuruKeluar;

        $totalSimpananWajibGuruMasuk = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_simpanan', 'wajib')->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalSimpananWajibGuruKeluar = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_simpanan', 'wajib')->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $totalSimpananWajibGuru = $totalSimpananWajibGuruMasuk - $totalSimpananWajibGuruKeluar;

        $totalSimpananSukarelaGuruMasuk = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_simpanan', 'sukarela')->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalSimpananSukarelaGuruKeluar = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_simpanan', 'sukarela')->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $totalSimpananSukarelaGuru = $totalSimpananSukarelaGuruMasuk - $totalSimpananSukarelaGuruKeluar;

        $totalPinjamanBerjalan = Pinjaman::where('status', 'berjalan')
            ->whereDoesntHave('topupPinjaman')
            ->sum('jumlah_pinjam');
        $totalAntrianPinjaman = \App\Models\AntrianPinjaman::where('status', 'menunggu')->count();
        $totalNominalAntrian = \App\Models\AntrianPinjaman::where('status', 'menunggu')->sum('nominal');

        $transitMasuk = \App\Models\DanaTransit::where('jenis', 'masuk')
            ->whereNotIn('exclude_mode', ['dashboard', 'all', 'alokasi_dana'])
            ->whereNotIn('sumber', ['alokasi_awal', 'alokasi_shu'])
            ->where('exclude_calculation', false)
            ->sum('jumlah');
        $transitKeluar = \App\Models\DanaTransit::where('jenis', 'keluar')
            ->whereNotIn('exclude_mode', ['dashboard', 'all', 'alokasi_dana'])
            ->where('exclude_calculation', false)
            ->sum('jumlah');
        $saldoTransit = $transitMasuk - $transitKeluar;
        $specialFundDashboard = \App\Models\DanaTransit::getSpecialFundSummary();
        $totalDanaKhususDashboard = $specialFundDashboard['totals']['saldo_akhir'] ?? 0;
        $kasBebasDashboard = $saldoTransit - $totalDanaKhususDashboard;

        $kopmartDebit = \App\Models\KopmartTransaction::sum('debit');
        $kopmartKredit = \App\Models\KopmartTransaction::sum('kredit');
        $saldoKopmart = $kopmartDebit - $kopmartKredit;

        // Kopmart Dashboard Chart data
        $kopmartMonth = $request->input('kopmart_month', 0); // default to all months
        $kopmartYear = $request->input('kopmart_year', date('Y'));

        $kopmartQuery = \App\Models\KopmartTransaction::query();
        if ($kopmartMonth > 0) {
            $kopmartQuery->whereMonth('tanggal', $kopmartMonth)->whereYear('tanggal', $kopmartYear);
        } else {
            $kopmartQuery->whereYear('tanggal', $kopmartYear);
        }
        
        $kopmartTrxs = $kopmartQuery->orderBy('tanggal', 'asc')->get();

        $kopmartDashboardChart = [];
        if ($kopmartMonth > 0) {
            $daysInMonth = \Carbon\Carbon::createFromDate($kopmartYear, $kopmartMonth, 1)->daysInMonth;
            $labels = [];
            $debits = [];
            $kredits = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $labels[] = str_pad($d, 2, '0', STR_PAD_LEFT);
                $debits[$d] = 0;
                $kredits[$d] = 0;
            }
            foreach ($kopmartTrxs as $trx) {
                $day = (int)date('j', strtotime($trx->tanggal));
                if (isset($debits[$day])) {
                    $debits[$day] += $trx->debit;
                    $kredits[$day] += $trx->kredit;
                }
            }
            $kopmartDashboardChart = [
                'labels' => $labels,
                'debit' => array_values($debits),
                'kredit' => array_values($kredits),
            ];
        } else {
            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            $debits = array_fill(1, 12, 0);
            $kredits = array_fill(1, 12, 0);
            foreach ($kopmartTrxs as $trx) {
                $m = (int)date('n', strtotime($trx->tanggal));
                if (isset($debits[$m])) {
                    $debits[$m] += $trx->debit;
                    $kredits[$m] += $trx->kredit;
                }
            }
            $kopmartDashboardChart = [
                'labels' => $labels,
                'debit' => array_values($debits),
                'kredit' => array_values($kredits),
            ];
        }

        $isSqlite = \DB::getDriverName() === 'sqlite';
        $yearRaw = $isSqlite ? "strftime('%Y', tanggal)" : "YEAR(tanggal)";
        $kopmartAvailableYears = \App\Models\KopmartTransaction::selectRaw("$yearRaw as year")->distinct()->orderBy('year', 'desc')->pluck('year');
        if ($kopmartAvailableYears->isEmpty()) $kopmartAvailableYears = [date('Y')];

        // Year Filtering for Seragam & Modul
        $tahunSeragam = \App\Models\SettingPenjualanSeragam::pluck('tahun_pelajaran')->toArray();
        $tahunModul = \App\Models\SettingModulPelajaran::pluck('tahun_pelajaran')->toArray();
        $tahunPelajaranList = array_unique(array_merge($tahunSeragam, $tahunModul));
        rsort($tahunPelajaranList);

        $selectedTahun = $request->get('tahun_pelajaran', $tahunPelajaranList[0] ?? null);

        // Penjualan Seragam Summary (Filtered)
        $seragamSiswa = 0;
        $seragamDanaMasuk = 0;
        $seragamHutang = 0;
        $seragamLunas = 0;
        $seragamSettings = \App\Models\SettingPenjualanSeragam::when($selectedTahun, function ($q) use ($selectedTahun) {
            return $q->where('tahun_pelajaran', $selectedTahun);
        })->get();

        foreach ($seragamSettings as $ss) {
            $penjualans = $ss->penjualans()->with('pembayarans')->get();
            $seragamSiswa += $penjualans->count();
            foreach ($penjualans as $p) {
                $target = $p->getTargetTagihan();
                $bayar = $p->totalTerbayar();
                $seragamDanaMasuk += $bayar;
                if ($target > 0) {
                    $sisa = max(0, $target - $bayar);
                    $seragamHutang += $sisa;
                    if ($bayar >= $target)
                        $seragamLunas++;
                }
            }
        }

        // Penjualan Modul Summary (Filtered)
        $modulSiswa = 0;
        $modulDanaMasuk = 0;
        $modulHutang = 0;
        $modulLunas = 0;
        $modulSettings = \App\Models\SettingModulPelajaran::when($selectedTahun, function ($q) use ($selectedTahun) {
            return $q->where('tahun_pelajaran', $selectedTahun);
        })->get();

        foreach ($modulSettings as $ms) {
            $penjualans = $ms->penjualans()->with('pembayarans')->get();
            $modulSiswa += $penjualans->count();
            foreach ($penjualans as $p) {
                $target = $p->getTargetTagihan();
                $bayar = $p->totalTerbayar();
                $modulDanaMasuk += $bayar;
                if ($target > 0) {
                    $sisa = max(0, $target - $bayar);
                    $modulHutang += $sisa;
                    if ($bayar >= $target)
                        $modulLunas++;
                }
            }
        }

        // Buku Kas Seragam Infographics (Saldo Akhir, Total Debit, Total Kredit)
        $totalDebitKasSeragam = \App\Models\BukuKasSeragam::where('tahun_anggaran', $selectedTahun)->sum('debit');
        $totalKreditKasSeragam = \App\Models\BukuKasSeragam::where('tahun_anggaran', $selectedTahun)->sum('kredit');
        $saldoKasSeragam = $totalDebitKasSeragam - $totalKreditKasSeragam;

        // Buku Kas Modul Infographics (Saldo Akhir, Total Debit, Total Kredit)
        $totalDebitKasModul = \App\Models\BukuKasModul::where('tahun_anggaran', $selectedTahun)->sum('debit');
        $totalKreditKasModul = \App\Models\BukuKasModul::where('tahun_anggaran', $selectedTahun)->sum('kredit');
        $saldoKasModul = $totalDebitKasModul - $totalKreditKasModul;

        // Guru Data (Personal)
        $guruSimpananWajib = 0;
        $guruSimpananSukarela = 0;
        $guruSisaHutang = 0;

        // Siswa Data (Personal)
        $siswaTotalSaldo = 0;

        if ($user->role == 'guru' && $user->anggota_id) {
            $guruSimpananWajib = Simpanan::where('anggota_id', $user->anggota_id)->where('jenis_simpanan', 'wajib')->where('jenis_transaksi', 'masuk')->sum('jumlah') - Simpanan::where('anggota_id', $user->anggota_id)->where('jenis_simpanan', 'wajib')->where('jenis_transaksi', 'keluar')->sum('jumlah');

            $guruSimpananSukarela = Simpanan::where('anggota_id', $user->anggota_id)->where('jenis_simpanan', 'sukarela')->where('jenis_transaksi', 'masuk')->sum('jumlah') - Simpanan::where('anggota_id', $user->anggota_id)->where('jenis_simpanan', 'sukarela')->where('jenis_transaksi', 'keluar')->sum('jumlah');

            $pinjamansAktif = Pinjaman::where('anggota_id', $user->anggota_id)
                ->where('status', 'berjalan')
                ->whereDoesntHave('topupPinjaman')
                ->with('angsurans')
                ->get();
            $guruSisaHutang = 0;
            foreach ($pinjamansAktif as $pinjaman) {
                $terbayarPokok = $pinjaman->angsurans->sum('pokok_angsuran');
                $guruSisaHutang += max(0, $pinjaman->jumlah_pinjam - $terbayarPokok);
            }
        }

        if ($user->role == 'siswa' && $user->anggota_id) {
            $siswaTotalSaldo = Simpanan::where('anggota_id', $user->anggota_id)->where('jenis_transaksi', 'masuk')->sum('jumlah') - Simpanan::where('anggota_id', $user->anggota_id)->where('jenis_transaksi', 'keluar')->sum('jumlah');
        }

        return view('welcome', compact(
            'totalAnggota',
            'totalGuru',
            'totalSiswa',
            'totalSimpanan',
            'totalSimpananGuru',
            'totalSimpananSiswa',
            'totalPinjamanBerjalan',
            'totalAntrianPinjaman',
            'totalNominalAntrian',
            'saldoTransit',
            'saldoKopmart',
            'guruSimpananWajib',
            'guruSimpananSukarela',
            'guruSisaHutang',
            'siswaTotalSaldo',
            'seragamSiswa',
            'seragamDanaMasuk',
            'seragamHutang',
            'seragamLunas',
            'modulSiswa',
            'modulDanaMasuk',
            'modulHutang',
            'modulLunas',
            'tahunPelajaranList',
            'selectedTahun',
            'totalSimpananPokokGuru',
            'totalSimpananWajibGuru',
            'totalSimpananSukarelaGuru',
            'kopmartDashboardChart',
            'kopmartMonth',
            'kopmartYear',
            'kopmartAvailableYears',
            'saldoKasSeragam',
            'saldoKasModul',
            'totalDebitKasSeragam',
            'totalKreditKasSeragam',
            'totalDebitKasModul',
            'totalKreditKasModul'
        ) + [
            'adminExclusionSummary' => \App\Models\Anggota::getAdminOperatorSummary(),
            'totalDanaKhususDashboard' => $totalDanaKhususDashboard,
            'kasBebasDashboard' => $kasBebasDashboard,
        ]);
    })->name('dashboard');

    Route::get('/profil', [\App\Http\Controllers\ProfileController::class, 'index'])->name('profil.index');
    Route::put('/profil/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profil.password');

    // Backup & Restore Database
    Route::get('/backup', [\App\Http\Controllers\BackupController::class, 'index'])->name('backup.index');
    Route::post('/backup', [\App\Http\Controllers\BackupController::class, 'store'])->name('backup.store');
    Route::get('/backup/download/{filename}', [\App\Http\Controllers\BackupController::class, 'download'])->name('backup.download');
    Route::post('/backup/restore/{filename}', [\App\Http\Controllers\BackupController::class, 'restore'])->name('backup.restore');
    Route::post('/backup/upload', [\App\Http\Controllers\BackupController::class, 'upload'])->name('backup.upload');
    Route::delete('/backup/{filename}', [\App\Http\Controllers\BackupController::class, 'destroy'])->name('backup.destroy');

    Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
    Route::post('/anggota/bulk-delete', [AnggotaController::class, 'bulkDestroy'])->name('anggota.bulk_delete');

    // WhatsApp Notifications
    Route::get('/admin/wa-notifikasi', [\App\Http\Controllers\WhatsappNotificationController::class, 'index'])->name('wa-notifikasi.index');
    Route::get('/admin/wa-notifikasi/settings', [\App\Http\Controllers\WhatsappNotificationController::class, 'settings'])->name('wa-notifikasi.settings');
    Route::post('/admin/wa-notifikasi/settings', [\App\Http\Controllers\WhatsappNotificationController::class, 'saveSettings'])->name('wa-notifikasi.settings.save');
    Route::post('/admin/wa-notifikasi/send/{id}', [\App\Http\Controllers\WhatsappNotificationController::class, 'sendSingle'])->name('wa-notifikasi.send-single');
    Route::get('/admin/wa-notifikasi/check-status/{id}', [\App\Http\Controllers\WhatsappNotificationController::class, 'checkStatus'])->name('wa-notifikasi.check-status');
    Route::get('/admin/wa-notifikasi/pending-ids', [\App\Http\Controllers\WhatsappNotificationController::class, 'getPendingIds'])->name('wa-notifikasi.pending-ids');
    Route::delete('/admin/wa-notifikasi/{id}', [\App\Http\Controllers\WhatsappNotificationController::class, 'destroy'])->name('wa-notifikasi.destroy');
    Route::post('/admin/wa-notifikasi/bulk-delete', [\App\Http\Controllers\WhatsappNotificationController::class, 'bulkDestroy'])->name('wa-notifikasi.bulk-delete');
    Route::get('/anggota/create', [AnggotaController::class, 'create'])->name('anggota.create');
    Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
    Route::get('/anggota/{anggotum}/edit', [AnggotaController::class, 'edit'])->name('anggota.edit');
    Route::put('/anggota/{anggotum}', [AnggotaController::class, 'update'])->name('anggota.update');
    Route::delete('/anggota/{anggotum}', [AnggotaController::class, 'destroy'])->name('anggota.destroy');
    Route::post('/anggota/import', [AnggotaController::class, 'import'])->name('anggota.import');
    Route::patch('/anggota/{anggota}/toggle-status', [AnggotaController::class, 'toggleStatus'])->name('anggota.toggle_status');
    Route::post('/anggota/{id}/unlink-operator', [AnggotaController::class, 'unlinkOperator'])->name('anggota.unlink_operator');
    Route::get('/anggota/template', [AnggotaController::class, 'template'])->name('anggota.template');
    Route::get('/anggota/export', [AnggotaController::class, 'exportExcel'])->name('anggota.export');

    // Users
    Route::post('/users/import', [\App\Http\Controllers\UserController::class, 'import'])->name('users.import');
    Route::get('/users/template', [\App\Http\Controllers\UserController::class, 'template'])->name('users.template');
    Route::resource('users', \App\Http\Controllers\UserController::class);

    // History Akun
    Route::get('/history-akun', [ActivityLogController::class, 'index'])->name('history-akun.index');

    // Statistik Pengunjung
    Route::get('/statistik-pengunjung', [\App\Http\Controllers\LoginLogController::class, 'index'])->name('statistik-pengunjung.index');

    // Kartu Login
    Route::get('/kartu-login/guru', [\App\Http\Controllers\KartuLoginController::class, 'guru'])->name('kartu-login.guru');
    Route::get('/kartu-login/siswa', [\App\Http\Controllers\KartuLoginController::class, 'siswa'])->name('kartu-login.siswa');
    Route::get('/kartu-login/print/{id}', [\App\Http\Controllers\KartuLoginController::class, 'printSingle'])->name('kartu-login.print-single');
    Route::post('/kartu-login/print-bulk', [\App\Http\Controllers\KartuLoginController::class, 'printBulk'])->name('kartu-login.print-bulk');
    Route::get('/kartu-login/print-all', [\App\Http\Controllers\KartuLoginController::class, 'printAll'])->name('kartu-login.print-all');

    // Simpanan Guru
    Route::prefix('simpanan-guru')->group(function () {
        Route::get('/pokok', [SimpananGuruController::class, 'pokok'])->name('simpanan-guru.pokok');
        Route::get('/wajib', [SimpananGuruController::class, 'wajib'])->name('simpanan-guru.wajib');
        Route::get('/sukarela', [SimpananGuruController::class, 'sukarela'])->name('simpanan-guru.sukarela');
        Route::post('/store', [SimpananGuruController::class, 'store'])->name('simpanan-guru.store');
        Route::put('/{id}', [SimpananGuruController::class, 'update'])->name('simpanan-guru.update');
        Route::delete('/{id}', [SimpananGuruController::class, 'destroy'])->name('simpanan-guru.destroy');
        Route::get('/pokok/pdf/{id}', [SimpananGuruController::class, 'pokokPdf'])->name('simpanan-guru.pokok.pdf');
        Route::get('/wajib/pdf/{id}', [SimpananGuruController::class, 'wajibPdf'])->name('simpanan-guru.wajib.pdf');
        Route::get('/sukarela/pdf/{id}', [SimpananGuruController::class, 'sukarelaPdf'])->name('simpanan-guru.sukarela.pdf');
    });

    // Data Penting
    Route::get('/data-penting', [\App\Http\Controllers\DataPentingController::class, 'index'])->name('data-penting.index');
    Route::post('/data-penting', [\App\Http\Controllers\DataPentingController::class, 'store'])->name('data-penting.store');
    Route::delete('/data-penting/{dataPenting}', [\App\Http\Controllers\DataPentingController::class, 'destroy'])->name('data-penting.destroy');
    Route::get('/dokumen-penting', [\App\Http\Controllers\DataPentingController::class, 'memberIndex'])->name('data-penting.member');

    // Simpanan Siswa
    Route::prefix('simpanan-siswa')->group(function () {
        Route::get('/', [SimpananSiswaController::class, 'index'])->name('simpanan-siswa.index');
        Route::post('/store', [SimpananSiswaController::class, 'store'])->name('simpanan-siswa.store');
        Route::put('/{id}', [SimpananSiswaController::class, 'update'])->name('simpanan-siswa.update');
        Route::delete('/{id}', [SimpananSiswaController::class, 'destroy'])->name('simpanan-siswa.destroy');
        Route::get('/pdf/{id}', [SimpananSiswaController::class, 'pdf'])->name('simpanan-siswa.pdf');
    });

    // Simpanan Pribadi (Guru & Siswa)
    Route::get('/simpanan-saya', [\App\Http\Controllers\SimpananPribadiController::class, 'index'])->name('simpanan-saya.index');
    Route::get('/simpanan-saya/{jenis}/pdf', [\App\Http\Controllers\SimpananPribadiController::class, 'pdf'])->name('simpanan-saya.pdf');

    // Pinjaman Pribadi (Guru)
    Route::get('/pinjaman-saya', [\App\Http\Controllers\PinjamanPribadiController::class, 'index'])->name('pinjaman-saya.index');
    Route::get('/pinjaman-saya/pdf', [\App\Http\Controllers\PinjamanPribadiController::class, 'pdf'])->name('pinjaman-saya.pdf');

    // Dana Transit
    Route::get('/dana-transit', [\App\Http\Controllers\DanaTransitController::class, 'index'])->name('dana-transit.index');
    Route::post('/dana-transit', [\App\Http\Controllers\DanaTransitController::class, 'store'])->name('dana-transit.store');
    Route::put('/dana-transit/{id}', [\App\Http\Controllers\DanaTransitController::class, 'update'])->name('dana-transit.update');
    Route::delete('/dana-transit/{id}', [\App\Http\Controllers\DanaTransitController::class, 'destroy'])->name('dana-transit.destroy');
    Route::patch('/dana-transit/{id}/toggle-calculation', [\App\Http\Controllers\DanaTransitController::class, 'toggleCalculation'])->name('dana-transit.toggle-calculation');
    Route::post('/dana-transit/bulk-action', [\App\Http\Controllers\DanaTransitController::class, 'bulkAction'])->name('dana-transit.bulk-action');

    // Kas Opname (berita acara hitung fisik kas vs Buku Kas)
    Route::get('/dana-transit/kas-opname', [\App\Http\Controllers\KasOpnameController::class, 'index'])->name('kas-opname.index');
    Route::get('/dana-transit/kas-opname/saldo', [\App\Http\Controllers\KasOpnameController::class, 'saldo'])->name('kas-opname.saldo');
    Route::post('/dana-transit/kas-opname', [\App\Http\Controllers\KasOpnameController::class, 'store'])->name('kas-opname.store');
    Route::get('/dana-transit/kas-opname/{kasOpname}/cetak', [\App\Http\Controllers\KasOpnameController::class, 'print'])->name('kas-opname.print');
    Route::delete('/dana-transit/kas-opname/{kasOpname}', [\App\Http\Controllers\KasOpnameController::class, 'destroy'])->name('kas-opname.destroy');

    // Pembukuan Kopmart
    Route::get('/kopmart/infografis', [\App\Http\Controllers\KopmartController::class, 'infografis'])->name('kopmart.infografis');
    Route::get('/kopmart', [\App\Http\Controllers\KopmartController::class, 'index'])->name('kopmart.index');
    Route::get('/kopmart/export', [\App\Http\Controllers\KopmartController::class, 'export'])->name('kopmart.export');
    Route::post('/kopmart', [\App\Http\Controllers\KopmartController::class, 'store'])->name('kopmart.store');
    Route::put('/kopmart/{id}', [\App\Http\Controllers\KopmartController::class, 'update'])->name('kopmart.update');
    Route::delete('/kopmart/{id}', [\App\Http\Controllers\KopmartController::class, 'destroy'])->name('kopmart.destroy');

    // Penjualan Seragam
    Route::get('/seragam', [\App\Http\Controllers\PenjualanSeragamController::class, 'index'])->name('seragam.index');
    // Manajemen WA Seragam
    Route::get('/seragam-wa', [\App\Http\Controllers\SeragamWaController::class, 'index'])->name('seragam.wa.index');
    // Infografis Penjualan Seragam
    Route::get('/seragam-infografis', [\App\Http\Controllers\SeragamInfografisController::class, 'index'])->name('seragam.infografis.index');
    Route::post('/seragam-wa/siswa', [\App\Http\Controllers\SeragamWaController::class, 'storeSiswa'])->name('seragam.wa.store');
    Route::put('/seragam-wa/siswa/{id}', [\App\Http\Controllers\SeragamWaController::class, 'updateSiswa'])->name('seragam.wa.update');
    Route::delete('/seragam-wa/siswa/{id}', [\App\Http\Controllers\SeragamWaController::class, 'destroySiswa'])->name('seragam.wa.destroy');
    Route::post('/seragam-wa/siswa/bulk-delete', [\App\Http\Controllers\SeragamWaController::class, 'bulkDestroySiswa'])->name('seragam.wa.bulk_delete');
    Route::post('/seragam-wa/siswa/import', [\App\Http\Controllers\SeragamWaController::class, 'importSiswa'])->name('seragam.wa.import');
    Route::post('/seragam-wa/tahun-pelajaran', [\App\Http\Controllers\SeragamWaController::class, 'storeTahunPelajaran'])->name('seragam.wa.tahun_pelajaran.store');
    Route::get('/seragam-wa/template', [\App\Http\Controllers\SeragamWaController::class, 'template'])->name('seragam.wa.template');
    Route::post('/seragam-wa/settings', [\App\Http\Controllers\SeragamWaController::class, 'saveSettings'])->name('seragam.wa.settings.save');
    Route::post('/seragam-wa/send-penawaran', [\App\Http\Controllers\SeragamWaController::class, 'sendPenawaran'])->name('seragam.wa.send_penawaran');
    Route::post('/seragam-wa/send-pengukuran', [\App\Http\Controllers\SeragamWaController::class, 'sendPengukuran'])->name('seragam.wa.send_pengukuran');
    Route::get('/seragam-wa/check-status/{id}', [\App\Http\Controllers\SeragamWaController::class, 'checkStatus'])->name('seragam.wa.check-status');
    Route::post('/seragam-wa/send-reminder', [\App\Http\Controllers\SeragamWaController::class, 'sendReminder'])->name('seragam.wa.send_reminder');
    Route::post('/seragam-wa/send-konfirmasi', [\App\Http\Controllers\SeragamWaController::class, 'sendKonfirmasi'])->name('seragam.wa.send_konfirmasi');

    Route::get('/seragam/konfirmasi', function() {
        return redirect()->route('seragam.wa.index', ['tab' => 'konfirmasi']);
    })->name('seragam.konfirmasi.index');
    Route::post('/seragam-wa/konfirmasi/{id}/verifikasi', [\App\Http\Controllers\SeragamWaController::class, 'verifikasiPembayaran'])->name('seragam.konfirmasi.verifikasi');
    Route::post('/seragam-wa/konfirmasi/{id}/tolak', [\App\Http\Controllers\SeragamWaController::class, 'tolakPembayaran'])->name('seragam.konfirmasi.tolak');
    Route::post('/seragam-wa/konfirmasi/{id}/batal-verifikasi', [\App\Http\Controllers\SeragamWaController::class, 'batalVerifikasi'])->name('seragam.konfirmasi.batal_verifikasi');
    Route::post('/seragam/setting/{settingId}/jalur', [\App\Http\Controllers\PenjualanSeragamController::class, 'updateJalur'])->name('seragam.jalur.update');
    Route::post('/seragam-wa/settings/jalur', [\App\Http\Controllers\SeragamWaController::class, 'updateJalur'])->name('seragam.wa.jalur.update');

    Route::post('/seragam/setting', [\App\Http\Controllers\PenjualanSeragamController::class, 'storeSetting'])->name('seragam.setting.store');
    Route::put('/seragam/setting/{id}', [\App\Http\Controllers\PenjualanSeragamController::class, 'updateSetting'])->name('seragam.setting.update');
    Route::delete('/seragam/setting/{id}', [\App\Http\Controllers\PenjualanSeragamController::class, 'destroySetting'])->name('seragam.setting.destroy');
    Route::get('/seragam/{settingId}/detail', [\App\Http\Controllers\PenjualanSeragamController::class, 'detail'])->name('seragam.detail');
    Route::get('/seragam/{settingId}/export', [\App\Http\Controllers\PenjualanSeragamController::class, 'exportExcel'])->name('seragam.export');
    Route::get('/seragam/{settingId}/export-pdf', [\App\Http\Controllers\PenjualanSeragamController::class, 'exportPdf'])->name('seragam.export_pdf');
    Route::get('/seragam/{settingId}/rekap-keuangan-pdf', [\App\Http\Controllers\PenjualanSeragamController::class, 'rekapKeuanganPdf'])->name('seragam.rekap_keuangan_pdf');
    Route::post('/seragam/store', [\App\Http\Controllers\PenjualanSeragamController::class, 'store'])->name('seragam.store');
    Route::get('/seragam/template', [\App\Http\Controllers\PenjualanSeragamController::class, 'template'])->name('seragam.template');
    Route::post('/seragam/import', [\App\Http\Controllers\PenjualanSeragamController::class, 'import'])->name('seragam.import');
    Route::post('/seragam/update-inline', [\App\Http\Controllers\PenjualanSeragamController::class, 'updateInline'])->name('seragam.update_inline');
    Route::post('/seragam/bayar', [\App\Http\Controllers\PenjualanSeragamController::class, 'storePembayaran'])->name('seragam.bayar');
    Route::put('/seragam/bayar/{id}', [\App\Http\Controllers\PenjualanSeragamController::class, 'updatePembayaran'])->name('seragam.bayar.update');
    Route::delete('/seragam/bayar/{id}', [\App\Http\Controllers\PenjualanSeragamController::class, 'destroyPembayaran'])->name('seragam.bayar.destroy');
    Route::get('/seragam/histori/{id}', [\App\Http\Controllers\PenjualanSeragamController::class, 'getHistoriPembayaran'])->name('seragam.histori');
    Route::delete('/seragam/{id}', [App\Http\Controllers\PenjualanSeragamController::class, 'destroy'])->name('seragam.destroy');

    // Import Kelas Massal
    Route::get('/admin/import-kelas', [\App\Http\Controllers\ImportKelasController::class, 'index'])->name('import-kelas.index');
    Route::get('/admin/import-kelas/template', [\App\Http\Controllers\ImportKelasController::class, 'template'])->name('import-kelas.template');
    Route::post('/admin/import-kelas/preview', [\App\Http\Controllers\ImportKelasController::class, 'preview'])->name('import-kelas.preview');
    Route::post('/admin/import-kelas/commit', [\App\Http\Controllers\ImportKelasController::class, 'commit'])->name('import-kelas.commit');

    // Pengaturan Web Seragam
    Route::get('/pengaturan-web-seragam', [\App\Http\Controllers\SettingWebSeragamController::class, 'index'])->name('setting-web-seragam.index');
    Route::post('/pengaturan-web-seragam', [\App\Http\Controllers\SettingWebSeragamController::class, 'update'])->name('setting-web-seragam.update');

    // Buku Kas Seragam
    Route::get('/seragam-kas', [\App\Http\Controllers\BukuKasSeragamController::class, 'index'])->name('seragam.kas.index');
    Route::get('/seragam-kas/export', [\App\Http\Controllers\BukuKasSeragamController::class, 'export'])->name('seragam.kas.export');
    Route::post('/seragam-kas', [\App\Http\Controllers\BukuKasSeragamController::class, 'store'])->name('seragam.kas.store');
    Route::put('/seragam-kas/{id}', [\App\Http\Controllers\BukuKasSeragamController::class, 'update'])->name('seragam.kas.update');
    Route::delete('/seragam-kas/{id}', [\App\Http\Controllers\BukuKasSeragamController::class, 'destroy'])->name('seragam.kas.destroy');

    // Penjualan Modul Pelajaran
    Route::get('/modul', [\App\Http\Controllers\PenjualanModulController::class, 'index'])->name('modul.index');
    Route::post('/modul/setting', [\App\Http\Controllers\PenjualanModulController::class, 'storeSetting'])->name('modul.setting.store');
    Route::put('/modul/setting/{id}', [\App\Http\Controllers\PenjualanModulController::class, 'updateSetting'])->name('modul.setting.update');
    Route::delete('/modul/setting/{id}', [\App\Http\Controllers\PenjualanModulController::class, 'destroySetting'])->name('modul.setting.destroy');
    Route::get('/modul/{settingId}/detail', [\App\Http\Controllers\PenjualanModulController::class, 'detail'])->name('modul.detail');
    Route::get('/modul/{settingId}/export', [\App\Http\Controllers\PenjualanModulController::class, 'exportExcel'])->name('modul.export');
    Route::get('/modul/{settingId}/export-pdf', [\App\Http\Controllers\PenjualanModulController::class, 'exportPdf'])->name('modul.export_pdf');
    Route::get('/modul/{settingId}/rekap-keuangan-pdf', [\App\Http\Controllers\PenjualanModulController::class, 'rekapKeuanganPdf'])->name('modul.rekap_keuangan_pdf');
    Route::get('/modul/template', [\App\Http\Controllers\PenjualanModulController::class, 'template'])->name('modul.template');
    Route::post('/modul/store', [\App\Http\Controllers\PenjualanModulController::class, 'store'])->name('modul.store');
    Route::post('/modul/import', [\App\Http\Controllers\PenjualanModulController::class, 'import'])->name('modul.import');
    Route::post('/modul/update-inline', [\App\Http\Controllers\PenjualanModulController::class, 'updateInline'])->name('modul.update_inline');
    Route::post('/modul/bayar', [\App\Http\Controllers\PenjualanModulController::class, 'storePembayaran'])->name('modul.bayar');
    Route::put('/modul/bayar/{id}', [\App\Http\Controllers\PenjualanModulController::class, 'updatePembayaran'])->name('modul.bayar.update');
    Route::delete('/modul/bayar/{id}', [\App\Http\Controllers\PenjualanModulController::class, 'destroyPembayaran'])->name('modul.bayar.destroy');
    Route::get('/modul/histori/{id}', [\App\Http\Controllers\PenjualanModulController::class, 'getHistoriPembayaran'])->name('modul.histori');
    Route::delete('/modul/{id}', [\App\Http\Controllers\PenjualanModulController::class, 'destroy'])->name('modul.destroy');

    // Buku Kas Modul
    Route::get('/modul-kas', [\App\Http\Controllers\BukuKasModulController::class, 'index'])->name('modul.kas.index');
    Route::get('/modul-kas/export', [\App\Http\Controllers\BukuKasModulController::class, 'export'])->name('modul.kas.export');
    Route::post('/modul-kas', [\App\Http\Controllers\BukuKasModulController::class, 'store'])->name('modul.kas.store');
    Route::put('/modul-kas/{id}', [\App\Http\Controllers\BukuKasModulController::class, 'update'])->name('modul.kas.update');
    Route::delete('/modul-kas/{id}', [\App\Http\Controllers\BukuKasModulController::class, 'destroy'])->name('modul.kas.destroy');

    // Tahun Anggaran
    Route::post('/tahun-anggaran', [\App\Http\Controllers\TahunAnggaranController::class, 'store'])->name('tahun-anggaran.store');
    Route::post('/tahun-anggaran/close', [\App\Http\Controllers\TahunAnggaranController::class, 'close'])->name('tahun-anggaran.close');

    // Akuntansi & Laporan
    Route::prefix('accounting')->group(function () {
        Route::get('/jurnal', [\App\Http\Controllers\AccountingController::class, 'jurnal'])->name('accounting.jurnal');
        Route::post('/jurnal', [\App\Http\Controllers\AccountingController::class, 'storeJurnal'])->name('accounting.jurnal.store');
        Route::put('/jurnal/{id}', [\App\Http\Controllers\AccountingController::class, 'updateJurnal'])->name('accounting.jurnal.update');
        Route::delete('/jurnal/{id}', [\App\Http\Controllers\AccountingController::class, 'destroyJurnal'])->name('accounting.jurnal.delete');

        Route::get('/saldo-awal', [\App\Http\Controllers\AccountingController::class, 'saldoAwalIndex'])->name('accounting.saldo_awal');
        Route::post('/saldo-awal', [\App\Http\Controllers\AccountingController::class, 'saldoAwalStore'])->name('accounting.saldo_awal.store');

        Route::get('/buku-besar', [\App\Http\Controllers\AccountingController::class, 'bukuBesar'])->name('accounting.buku_besar');
        Route::get('/buku-besar-pembantu', [\App\Http\Controllers\AccountingController::class, 'bukuBesarPembantu'])->name('accounting.buku_besar_pembantu');
        Route::get('/buku-besar-pembantu/cetak', [\App\Http\Controllers\AccountingController::class, 'bukuBesarPembantuPrint'])->name('accounting.buku_besar_pembantu.print');
        Route::get('/buku-besar-pembantu/export-semua', [\App\Http\Controllers\AccountingController::class, 'bukuBesarPembantuExportAll'])->name('accounting.buku_besar_pembantu.export_all');
        Route::get('/rekapitulasi-anggota', [\App\Http\Controllers\AccountingController::class, 'rekapitulasiAnggota'])->name('accounting.rekapitulasi_anggota');
        Route::get('/rekapitulasi-anggota/export', [\App\Http\Controllers\AccountingController::class, 'rekapitulasiAnggotaExport'])->name('accounting.rekapitulasi_anggota.export');
        Route::post('/rekapitulasi-anggota/reconcile', [\App\Http\Controllers\AccountingController::class, 'reconcileSync'])->name('accounting.rekapitulasi_anggota.reconcile');

        Route::get('/neraca-lajur', [\App\Http\Controllers\AccountingController::class, 'neracaLajur'])->name('accounting.neraca_lajur');
        Route::get('/neraca-saldo', [\App\Http\Controllers\AccountingController::class, 'neracaSaldo'])->name('accounting.neraca_saldo');
        Route::get('/shu', [\App\Http\Controllers\AccountingController::class, 'shu'])->name('accounting.shu');
        Route::get('/ekuitas', [\App\Http\Controllers\AccountingController::class, 'ekuitas'])->name('accounting.ekuitas');
        Route::get('/neraca', [\App\Http\Controllers\AccountingController::class, 'neraca'])->name('accounting.neraca');
        Route::get('/neraca-komparatif', [\App\Http\Controllers\AccountingController::class, 'neracaKomparatif'])->name('accounting.neraca_komparatif');
        Route::get('/closing', [\App\Http\Controllers\AccountingController::class, 'closingIndex'])->name('accounting.closing');
        Route::post('/closing', [\App\Http\Controllers\AccountingController::class, 'closePeriod'])->name('accounting.closing.store');
        Route::delete('/closing/{id}', [\App\Http\Controllers\AccountingController::class, 'reopenPeriod'])->name('accounting.closing.reopen');

        // Laporan Keuangan Keseluruhan
        Route::get('/laporan-keseluruhan', [\App\Http\Controllers\AccountingController::class, 'laporanKeseluruhan'])->name('accounting.laporan_keseluruhan');
        Route::get('/laporan-keseluruhan/export', [\App\Http\Controllers\AccountingController::class, 'laporanKeseluruhanExport'])->name('accounting.laporan_keseluruhan.export');

        // Kalkulator Pajak Koperasi
        Route::get('/tax-calculator', [\App\Http\Controllers\AccountingController::class, 'taxCalculator'])->name('accounting.tax_calculator');
        Route::get('/tax-calculator/export', [\App\Http\Controllers\AccountingController::class, 'taxCalculatorExport'])->name('accounting.tax_calculator.export');

        // Chart of Accounts (Daftar Akun)
        Route::resource('/accounts', \App\Http\Controllers\AccountingAccountController::class)->names([
            'index' => 'accounting.accounts.index',
            'store' => 'accounting.accounts.store',
            'update' => 'accounting.accounts.update',
            'destroy' => 'accounting.accounts.destroy',
        ]);

        // Exports
        Route::get('/jurnal/export', [\App\Http\Controllers\AccountingController::class, 'jurnalExport'])->name('accounting.jurnal.export');
        Route::get('/buku-besar/export', [\App\Http\Controllers\AccountingController::class, 'bukuBesarExport'])->name('accounting.buku_besar.export');
        Route::get('/buku-besar/export-semua', [\App\Http\Controllers\AccountingController::class, 'bukuBesarExportAll'])->name('accounting.buku_besar.export_all');
        Route::get('/neraca/export', [\App\Http\Controllers\AccountingController::class, 'neracaExport'])->name('accounting.neraca.export');
        Route::get('/shu/export', [\App\Http\Controllers\AccountingController::class, 'shuExport'])->name('accounting.shu.export');
        Route::get('/ekuitas/export', [\App\Http\Controllers\AccountingController::class, 'ekuitasExport'])->name('accounting.ekuitas.export');
        Route::get('/neraca-saldo/export', [\App\Http\Controllers\AccountingController::class, 'neracaSaldoExport'])->name('accounting.neraca_saldo.export');
        Route::get('/neraca-lajur/export', [\App\Http\Controllers\AccountingController::class, 'neracaLajurExport'])->name('accounting.neraca_lajur.export');
        Route::get('/neraca-komparatif/export', [\App\Http\Controllers\AccountingController::class, 'neracaKomparatifExport'])->name('accounting.neraca_komparatif.export');
    });

    // Antrian Pinjaman
    Route::get('/antrian-pinjaman', [\App\Http\Controllers\AntrianPinjamanController::class, 'index'])->name('antrian-pinjaman.index');
    Route::post('/antrian-pinjaman', [\App\Http\Controllers\AntrianPinjamanController::class, 'store'])->name('antrian-pinjaman.store');
    Route::patch('/antrian-pinjaman/{id}/approve', [\App\Http\Controllers\AntrianPinjamanController::class, 'approve'])->name('antrian-pinjaman.approve');
    Route::delete('/antrian-pinjaman/{id}', [\App\Http\Controllers\AntrianPinjamanController::class, 'destroy'])->name('antrian-pinjaman.destroy');

    Route::prefix('pinjaman')->group(function () {
        Route::get('/', [PinjamanController::class, 'index'])->name('pinjaman.index');
        Route::post('/store', [PinjamanController::class, 'store'])->name('pinjaman.store');
        Route::put('/{id}', [PinjamanController::class, 'update'])->name('pinjaman.update');
        Route::delete('/{id}', [PinjamanController::class, 'destroy'])->name('pinjaman.destroy');
        Route::post('/angsuran', [PinjamanController::class, 'storeAngsuran'])->name('pinjaman.angsuran.store');
        Route::put('/angsuran/{id}', [PinjamanController::class, 'updateAngsuran'])->name('pinjaman.angsuran.update');
        Route::delete('/angsuran/{id}', [PinjamanController::class, 'destroyAngsuran'])->name('pinjaman.angsuran.delete');
        Route::get('/pdf/{id}', [PinjamanController::class, 'pdf'])->name('pinjaman.pdf');
    });

    // Analisis & Prediksi Otomatis Simpan Pinjam
    Route::prefix('analisis-ksp')->group(function () {
        Route::get('/', [\App\Http\Controllers\AnalisisKspController::class, 'index'])->name('analisis-ksp.index');
        Route::get('/export', [\App\Http\Controllers\AnalisisKspController::class, 'export'])->name('analisis-ksp.export');
    });

    // Surat Perintah Membayar (SPM)
    Route::get('/spm', [\App\Http\Controllers\SpmController::class, 'index'])->name('spm.index');
    Route::post('/spm', [\App\Http\Controllers\SpmController::class, 'store'])->name('spm.store');
    Route::post('/spm/{spm}/approve', [\App\Http\Controllers\SpmController::class, 'approve'])->name('spm.approve');
    Route::post('/spm/{spm}/reject', [\App\Http\Controllers\SpmController::class, 'reject'])->name('spm.reject');
    Route::get('/spm/{spm}/print', [\App\Http\Controllers\SpmController::class, 'printPdf'])->name('spm.print');
});
