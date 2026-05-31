<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SeragamWaSiswa;
use App\Models\SeragamWaSetting;
use App\Models\PenjualanSeragam;
use App\Models\PembayaranSeragam;
use App\Models\Anggota;
use App\Services\WhatsAppService;
use App\Imports\SeragamWaSiswaImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;

class SeragamWaController extends Controller
{
    /**
     * Display the WA Management dashboard with tabs.
     */
    public function index(Request $request)
    {
        $settings = SeragamWaSetting::getSettings();
        $search = $request->input('search');

        // Fetch all academic years
        $tahunPelajarans = \App\Models\SettingPenjualanSeragam::orderBy('created_at', 'desc')->get();

        // Get selected setting_id
        $selectedSettingId = $request->input('setting_id');
        if (!$selectedSettingId) {
            $activeYearSetting = \App\Models\SettingPenjualanSeragam::where('is_active', true)->orderBy('created_at', 'desc')->first() 
                ?? \App\Models\SettingPenjualanSeragam::orderBy('created_at', 'desc')->first();
            $selectedSettingId = $activeYearSetting ? $activeYearSetting->id : null;
        } else {
            $activeYearSetting = \App\Models\SettingPenjualanSeragam::find($selectedSettingId);
        }

        // Tab 1 & 2: Targeted Students
        $siswasQuery = SeragamWaSiswa::query();
        if ($selectedSettingId) {
            $siswasQuery->where('setting_id', $selectedSettingId);
        } else {
            $siswasQuery->whereNull('setting_id');
        }

        if ($search) {
            $siswasQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('jalur_pendaftaran', 'like', "%{$search}%");
            });
        }
        $siswas = $siswasQuery->orderBy('nama_lengkap', 'asc')->paginate(50, ['*'], 'page_siswa')->withQueryString();

        // Tab 3: Pending Payments / Belum Bayar
        $belumBayarList = collect();
        if ($activeYearSetting) {
            $penjualans = PenjualanSeragam::where('setting_id', $activeYearSetting->id)
                ->with(['pembayarans'])
                ->get();

            foreach ($penjualans as $p) {
                $target = $p->getTargetTagihan();
                $bayar = $p->totalTerbayar();
                
                // Belum bayar if target > 0 and sisa hutang > 0
                if ($target > 0 && $bayar < $target) {
                    // Match WA
                    $match = SeragamWaSiswa::where('nama_lengkap', 'like', "%{$p->nama_siswa}%")
                        ->where('setting_id', $selectedSettingId)
                        ->first()
                        ?? SeragamWaSiswa::where('nama_lengkap', 'like', "%{$p->nama_siswa}%")->first();
                        
                    $waAnak = $match ? $match->no_wa_anak : null;
                    $waOrtu = $match ? $match->no_wa_ortu : null;

                    if (!$waAnak) {
                        $memberMatch = Anggota::where('nama_anggota', 'like', "%{$p->nama_siswa}%")->first();
                        $waAnak = $memberMatch ? $memberMatch->no_hp : null;
                    }

                    $p->wa_anak = $waAnak;
                    $p->wa_ortu = $waOrtu;
                    $p->target_tagihan = $target;
                    $p->total_terbayar = $bayar;
                    $p->sisa_hutang = $target - $bayar;

                    $belumBayarList->push($p);
                }
            }
        }

        // Tab 4: Confirm Order (Pending payments waiting validation)
        $pendingPaymentsQuery = PembayaranSeragam::with('penjualan.setting')
            ->where('status', 'pending');

        if ($selectedSettingId) {
            $pendingPaymentsQuery->whereHas('penjualan', function($q) use ($selectedSettingId) {
                $q->where('setting_id', $selectedSettingId);
            });
        }

        $pendingPayments = $pendingPaymentsQuery->orderBy('created_at', 'desc')->get();

        foreach ($pendingPayments as $payment) {
            if ($payment->penjualan) {
                $match = SeragamWaSiswa::where('nama_lengkap', 'like', "%{$payment->penjualan->nama_siswa}%")
                    ->where('setting_id', $selectedSettingId)
                    ->first()
                    ?? SeragamWaSiswa::where('nama_lengkap', 'like', "%{$payment->penjualan->nama_siswa}%")->first();
                    
                $waAnak = $match ? $match->no_wa_anak : null;
                $waOrtu = $match ? $match->no_wa_ortu : null;

                if (!$waAnak) {
                    $memberMatch = Anggota::where('nama_anggota', 'like', "%{$payment->penjualan->nama_siswa}%")->first();
                    $waAnak = $memberMatch ? $memberMatch->no_hp : null;
                }

                $payment->wa_anak = $waAnak;
                $payment->wa_ortu = $waOrtu;
            }
        }

        // Also get verified payments that haven't received confirmation WA
        $verifiedPaymentsQuery = PembayaranSeragam::with('penjualan.setting')
            ->where('status', 'verified')
            ->where(function($q) {
                $q->whereNull('status_wa_konfirmasi')
                  ->orWhere('status_wa_konfirmasi', '!=', 'terkirim');
            });

        if ($selectedSettingId) {
            $verifiedPaymentsQuery->whereHas('penjualan', function($q) use ($selectedSettingId) {
                $q->where('setting_id', $selectedSettingId);
            });
        }

        $verifiedPayments = $verifiedPaymentsQuery->orderBy('updated_at', 'desc')->get();

        foreach ($verifiedPayments as $payment) {
            if ($payment->penjualan) {
                $match = SeragamWaSiswa::where('nama_lengkap', 'like', "%{$payment->penjualan->nama_siswa}%")
                    ->where('setting_id', $selectedSettingId)
                    ->first()
                    ?? SeragamWaSiswa::where('nama_lengkap', 'like', "%{$payment->penjualan->nama_siswa}%")->first();
                    
                $waAnak = $match ? $match->no_wa_anak : null;
                $waOrtu = $match ? $match->no_wa_ortu : null;

                if (!$waAnak) {
                    $memberMatch = Anggota::where('nama_anggota', 'like', "%{$payment->penjualan->nama_siswa}%")->first();
                    $waAnak = $memberMatch ? $memberMatch->no_hp : null;
                }

                $payment->wa_anak = $waAnak;
                $payment->wa_ortu = $waOrtu;
            }
        }

        // Section 3: Verified and already received confirmation WA
        $confirmedPaymentsQuery = PembayaranSeragam::with('penjualan.setting')
            ->where('status', 'verified')
            ->where('status_wa_konfirmasi', 'terkirim');

        if ($selectedSettingId) {
            $confirmedPaymentsQuery->whereHas('penjualan', function($q) use ($selectedSettingId) {
                $q->where('setting_id', $selectedSettingId);
            });
        }

        $confirmedPayments = $confirmedPaymentsQuery->orderBy('updated_at', 'desc')->get();

        foreach ($confirmedPayments as $payment) {
            if ($payment->penjualan) {
                $match = SeragamWaSiswa::where('nama_lengkap', 'like', "%{$payment->penjualan->nama_siswa}%")
                    ->where('setting_id', $selectedSettingId)
                    ->first()
                    ?? SeragamWaSiswa::where('nama_lengkap', 'like', "%{$payment->penjualan->nama_siswa}%")->first();
                    
                $waAnak = $match ? $match->no_wa_anak : null;
                $waOrtu = $match ? $match->no_wa_ortu : null;

                if (!$waAnak) {
                    $memberMatch = Anggota::where('nama_anggota', 'like', "%{$payment->penjualan->nama_siswa}%")->first();
                    $waAnak = $memberMatch ? $memberMatch->no_hp : null;
                }

                $payment->wa_anak = $waAnak;
                $payment->wa_ortu = $waOrtu;
            }
        }

        // Stats for the Year selector card
        $totalProspek = $selectedSettingId ? SeragamWaSiswa::where('setting_id', $selectedSettingId)->count() : 0;
        $totalPenjualan = $activeYearSetting ? $activeYearSetting->penjualans()->count() : 0;
        $totalWaitingConfirm = count($pendingPayments);

        return view('seragam-wa.index', compact(
            'settings', 
            'siswas', 
            'belumBayarList', 
            'pendingPayments', 
            'verifiedPayments',
            'confirmedPayments',
            'search', 
            'activeYearSetting',
            'tahunPelajarans',
            'selectedSettingId',
            'totalProspek',
            'totalPenjualan',
            'totalWaitingConfirm'
        ));
    }

    /**
     * Store new targeted student.
     */
    public function storeSiswa(Request $request)
    {
        $request->validate([
            'setting_id' => 'required|exists:setting_penjualan_seragams,id',
            'nama_lengkap' => 'required|string|max:255',
            'jalur_pendaftaran' => 'required|string|max:100',
            'no_wa_anak' => 'nullable|string|max:20',
            'no_wa_ortu' => 'nullable|string|max:20',
        ]);

        SeragamWaSiswa::create($request->all());

        return back()->with('success', 'Siswa baru berhasil ditambahkan!');
    }

    /**
     * Update targeted student.
     */
    public function updateSiswa(Request $request, $id)
    {
        $siswa = SeragamWaSiswa::findOrFail($id);

        $request->validate([
            'setting_id' => 'required|exists:setting_penjualan_seragams,id',
            'nama_lengkap' => 'required|string|max:255',
            'jalur_pendaftaran' => 'required|string|max:100',
            'no_wa_anak' => 'nullable|string|max:20',
            'no_wa_ortu' => 'nullable|string|max:20',
        ]);

        $siswa->update($request->all());

        return back()->with('success', 'Data siswa berhasil diperbarui!');
    }

    /**
     * Delete targeted student.
     */
    public function destroySiswa($id)
    {
        $siswa = SeragamWaSiswa::findOrFail($id);
        $siswa->delete();

        return back()->with('success', 'Data siswa berhasil dihapus!');
    }

    /**
     * Bulk delete targeted students.
     */
    public function bulkDestroySiswa(Request $request)
    {
        $ids = $request->input('ids');
        if (empty($ids) || !is_array($ids)) {
            return back()->with('error', 'Tidak ada data siswa yang dipilih untuk dihapus.');
        }

        SeragamWaSiswa::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' data siswa berhasil dihapus sekaligus.');
    }

    /**
     * Import targeted students from Excel/CSV.
     */
    public function importSiswa(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:5120',
            'setting_id' => 'required|exists:setting_penjualan_seragams,id'
        ]);

        try {
            $settingId = $request->input('setting_id');
            Excel::import(new SeragamWaSiswaImport($settingId), $request->file('file'));
            return back()->with('success', 'Data target siswa berhasil diimpor!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengimpor data: ' . $e->getMessage());
        }
    }

    /**
     * Save custom templates.
     */
    public function saveSettings(Request $request)
    {
        $request->validate([
            'template_penawaran' => 'required|string',
            'template_reminder' => 'required|string',
            'template_konfirmasi' => 'required|string',
        ]);

        $settings = SeragamWaSetting::getSettings();
        $settings->update($request->all());

        return back()->with('success', 'Templat pesan WhatsApp berhasil diperbarui!');
    }

    /**
     * Send offer (Penawaran) WhatsApp messages.
     */
    public function sendPenawaran(Request $request)
    {
        $ids = $request->input('ids');
        $recipientType = $request->input('recipient_type', 'keduanya'); // anak, ortu, keduanya

        if (empty($ids) || !is_array($ids)) {
            return back()->with('error', 'Tidak ada siswa yang dipilih.');
        }

        $settings = SeragamWaSetting::getSettings();
        $template = $settings->template_penawaran;

        $successCount = 0;
        $failCount = 0;
        $errorMessage = '';

        $siswas = SeragamWaSiswa::whereIn('id', $ids)->get();

        foreach ($siswas as $siswa) {
            // Parse template
            $pesan = $template;
            $pesan = str_replace('{nama}', $siswa->nama_lengkap, $pesan);
            $pesan = str_replace('{jalur}', $siswa->jalur_pendaftaran, $pesan);
            $pesan = str_replace('{link}', url('/pesan-seragam'), $pesan);

            $targets = [];
            if (($recipientType == 'anak' || $recipientType == 'keduanya') && !empty($siswa->no_wa_anak)) {
                $targets[] = $siswa->no_wa_anak;
            }
            if (($recipientType == 'ortu' || $recipientType == 'keduanya') && !empty($siswa->no_wa_ortu)) {
                $targets[] = $siswa->no_wa_ortu;
            }

            if (empty($targets)) {
                $failCount++;
                $siswa->update([
                    'status_wa' => 'gagal',
                    'wa_sent_at' => now(),
                    'wa_error' => 'Nomor WhatsApp tidak terisi / kosong.',
                ]);
                continue;
            }

            $sentToAny = false;
            $errors = [];
            foreach ($targets as $target) {
                $result = WhatsAppService::send($target, $pesan);
                if ($result['success']) {
                    $sentToAny = true;
                } else {
                    $errors[] = $result['response'];
                }
            }

            if ($sentToAny) {
                $successCount++;
                $siswa->update([
                    'status_wa' => 'terkirim',
                    'wa_sent_at' => now(),
                    'wa_error' => null,
                ]);
            } else {
                $failCount++;
                $errorMessage = implode(' | ', $errors);
                $siswa->update([
                    'status_wa' => 'gagal',
                    'wa_sent_at' => now(),
                    'wa_error' => $errorMessage,
                ]);
            }
        }

        if ($successCount > 0) {
            $msg = "Berhasil mengirimkan penawaran ke {$successCount} siswa.";
            if ($failCount > 0) {
                $msg .= " Gagal mengirim ke {$failCount} siswa (Nomor WA tidak valid/belum diisi).";
            }
            return back()->with('success', $msg)->with('tab', 'penawaran');
        }

        return back()->with('error', 'Gagal mengirimkan pesan penawaran. ' . ($errorMessage ?: 'Nomor WhatsApp tidak valid atau kosong.'))->with('tab', 'penawaran');
    }

    /**
     * Send unpaid (Reminder) WhatsApp messages.
     */
    public function sendReminder(Request $request)
    {
        $ids = $request->input('ids'); // IDs of PenjualanSeragam records
        $recipientType = $request->input('recipient_type', 'keduanya');

        if (empty($ids) || !is_array($ids)) {
            return back()->with('error', 'Tidak ada siswa yang dipilih.');
        }

        $settings = SeragamWaSetting::getSettings();
        $template = $settings->template_reminder;

        $successCount = 0;
        $failCount = 0;
        $errorMessage = '';

        $penjualans = PenjualanSeragam::whereIn('id', $ids)->get();

        foreach ($penjualans as $p) {
            // Match phone numbers
            $match = SeragamWaSiswa::where('nama_lengkap', 'like', "%{$p->nama_siswa}%")->first();
            $waAnak = $match ? $match->no_wa_anak : null;
            $waOrtu = $match ? $match->no_wa_ortu : null;

            if (!$waAnak) {
                $memberMatch = Anggota::where('nama_anggota', 'like', "%{$p->nama_siswa}%")->first();
                $waAnak = $memberMatch ? $memberMatch->no_hp : null;
            }

            $targets = [];
            if (($recipientType == 'anak' || $recipientType == 'keduanya') && !empty($waAnak)) {
                $targets[] = $waAnak;
            }
            if (($recipientType == 'ortu' || $recipientType == 'keduanya') && !empty($waOrtu)) {
                $targets[] = $waOrtu;
            }

            if (empty($targets)) {
                $failCount++;
                $p->update([
                    'status_wa_reminder' => 'gagal',
                    'wa_reminder_sent_at' => now(),
                    'wa_reminder_error' => 'Nomor WhatsApp anak maupun orang tua tidak terpasang/ditemukan.',
                ]);
                continue;
            }

            // Parse template
            $sisaHutang = $p->getSisaHutang();
            $pesan = $template;
            $pesan = str_replace('{nama}', $p->nama_siswa, $pesan);
            $pesan = str_replace('{nominal}', 'Rp ' . number_format($sisaHutang, 0, ',', '.'), $pesan);
            $pesan = str_replace('{tagihan}', 'Rp ' . number_format($p->getTargetTagihan(), 0, ',', '.'), $pesan);

            $sentToAny = false;
            $errors = [];
            foreach ($targets as $target) {
                $result = WhatsAppService::send($target, $pesan);
                if ($result['success']) {
                    $sentToAny = true;
                } else {
                    $errors[] = $result['response'];
                }
            }

            if ($sentToAny) {
                $successCount++;
                $p->update([
                    'status_wa_reminder' => 'terkirim',
                    'wa_reminder_sent_at' => now(),
                    'wa_reminder_error' => null,
                ]);
            } else {
                $failCount++;
                $errorMessage = implode(' | ', $errors);
                $p->update([
                    'status_wa_reminder' => 'gagal',
                    'wa_reminder_sent_at' => now(),
                    'wa_reminder_error' => $errorMessage,
                ]);
            }
        }

        if ($successCount > 0) {
            $msg = "Berhasil mengirimkan pengingat ke {$successCount} siswa.";
            if ($failCount > 0) {
                $msg .= " Gagal ke {$failCount} siswa (WA tidak ditemukan).";
            }
            return back()->with('success', $msg)->with('tab', 'reminder');
        }

        return back()->with('error', 'Gagal mengirimkan pengingat. ' . ($errorMessage ?: 'Nomor WhatsApp tidak terdaftar di sistem.'))->with('tab', 'reminder');
    }

    /**
     * Send verified order confirmation WhatsApp message.
     */
    public function sendKonfirmasi(Request $request)
    {
        $id = $request->input('pembayaran_id'); // verified PembayaranSeragam id
        $recipientType = $request->input('recipient_type', 'keduanya');

        $payment = PembayaranSeragam::with('penjualan.setting')->findOrFail($id);
        $p = $payment->penjualan;

        if (!$p) {
            return back()->with('error', 'Pemesanan tidak ditemukan.');
        }

        // Match phone numbers
        $match = SeragamWaSiswa::where('nama_lengkap', 'like', "%{$p->nama_siswa}%")->first();
        $waAnak = $match ? $match->no_wa_anak : null;
        $waOrtu = $match ? $match->no_wa_ortu : null;

        if (!$waAnak) {
            $memberMatch = Anggota::where('nama_anggota', 'like', "%{$p->nama_siswa}%")->first();
            $waAnak = $memberMatch ? $memberMatch->no_hp : null;
        }

        $targets = [];
        if (($recipientType == 'anak' || $recipientType == 'keduanya') && !empty($waAnak)) {
            $targets[] = $waAnak;
        }
        if (($recipientType == 'ortu' || $recipientType == 'keduanya') && !empty($waOrtu)) {
            $targets[] = $waOrtu;
        }

        if (empty($targets)) {
            $payment->update([
                'status_wa_konfirmasi' => 'gagal',
                'wa_konfirmasi_sent_at' => now(),
                'wa_konfirmasi_error' => 'Nomor WhatsApp tidak terpasang/ditemukan.',
            ]);
            return back()->with('error', 'Nomor WhatsApp siswa maupun orang tua tidak ditemukan. Silakan tambahkan nomor WA terlebih dahulu di tab 1.')->with('tab', 'konfirmasi');
        }

        $settings = SeragamWaSetting::getSettings();
        $template = $settings->template_konfirmasi;

        // Parse template
        $pesan = $template;
        $pesan = str_replace('{nama}', $p->nama_siswa, $pesan);
        $pesan = str_replace('{jadwal_pengukuran}', $p->jadwal_pengukuran ?: 'Segera diinformasikan / menyusul', $pesan);

        $sentCount = 0;
        $errors = [];
        foreach ($targets as $target) {
            $result = WhatsAppService::send($target, $pesan);
            if ($result['success']) {
                $sentCount++;
            } else {
                $errors[] = $result['response'];
            }
        }

        if ($sentCount > 0) {
            $payment->update([
                'status_wa_konfirmasi' => 'terkirim',
                'wa_konfirmasi_sent_at' => now(),
                'wa_konfirmasi_error' => null,
            ]);
            return back()->with('success', "Pesan konfirmasi pesanan berhasil dikirim ke {$sentCount} nomor.")->with('tab', 'konfirmasi');
        }

        $errorMessage = implode(' | ', $errors);
        $payment->update([
            'status_wa_konfirmasi' => 'gagal',
            'wa_konfirmasi_sent_at' => now(),
            'wa_konfirmasi_error' => $errorMessage,
        ]);
        return back()->with('error', 'Gagal mengirimkan pesan konfirmasi. ' . $errorMessage)->with('tab', 'konfirmasi');
    }

    /**
     * Accept (verify) payment and prepare WhatsApp trigger.
     */
    public function verifikasiPembayaran(Request $request, $id)
    {
        $pembayaran = PembayaranSeragam::findOrFail($id);
        
        // Mark as verified
        $pembayaran->update(['status' => 'verified']);

        if ($request->filled('jadwal_pengukuran')) {
            $pembayaran->penjualan->update([
                'jadwal_pengukuran' => $request->jadwal_pengukuran
            ]);
        }

        // Auto record as sales is handled because status is 'verified',
        // which contributes to sales totalTerbayar() calculations.

        return back()->with('success', 'Pembayaran berhasil diverifikasi! Klik tombol "Kirim WA" pada tabel di bawah untuk mengirim pesan konfirmasi ke siswa/orang tua.');
    }

    /**
     * Reject payment.
     */
    public function tolakPembayaran(Request $request, $id)
    {
        $pembayaran = PembayaranSeragam::findOrFail($id);
        
        $request->validate([
            'alasan' => 'required|string|max:255'
        ]);

        $pembayaran->update([
            'status' => 'rejected',
            'keterangan' => $request->alasan
        ]);

        $waStatus = '';
        if ($request->boolean('kirim_wa')) {
            $p = $pembayaran->penjualan;
            if ($p) {
                // Match phone numbers
                $match = SeragamWaSiswa::where('nama_lengkap', 'like', "%{$p->nama_siswa}%")->first();
                $waAnak = $match ? $match->no_wa_anak : null;
                $waOrtu = $match ? $match->no_wa_ortu : null;

                if (!$waAnak) {
                    $memberMatch = Anggota::where('nama_anggota', 'like', "%{$p->nama_siswa}%")->first();
                    $waAnak = $memberMatch ? $memberMatch->no_hp : null;
                }

                $targets = [];
                if (!empty($waAnak)) {
                    $targets[] = $waAnak;
                }
                if (!empty($waOrtu)) {
                    $targets[] = $waOrtu;
                }

                if (!empty($targets)) {
                    $settings = SeragamWaSetting::getSettings();
                    $template = $settings->template_penolakan ?? "Yth. Wali Murid / Siswa {nama},\n\nPembayaran seragam Anda sebesar {nominal} terpaksa kami tolak dengan alasan:\n\"{alasan}\"\n\nSilakan lakukan konfirmasi ulang dengan mengunggah bukti transfer yang valid melalui portal pemesanan online.\n\nTerima kasih,\nKoperasi Budi Utama";

                    // Parse template
                    $pesan = $template;
                    $pesan = str_replace('{nama}', $p->nama_siswa, $pesan);
                    $pesan = str_replace('{nominal}', 'Rp ' . number_format($pembayaran->nominal_transfer ?? $pembayaran->jumlah_bayar, 0, ',', '.'), $pesan);
                    $pesan = str_replace('{alasan}', $request->alasan, $pesan);

                    $sentCount = 0;
                    $errors = [];
                    foreach ($targets as $target) {
                        $result = \App\Services\WhatsAppService::send($target, $pesan);
                        if ($result['success']) {
                            $sentCount++;
                        } else {
                            $errors[] = $result['response'];
                        }
                    }

                    if ($sentCount > 0) {
                        $pembayaran->update([
                            'status_wa_konfirmasi' => 'terkirim',
                            'wa_konfirmasi_sent_at' => now(),
                            'wa_konfirmasi_error' => null,
                        ]);
                        $waStatus = ' dan notifikasi WhatsApp berhasil dikirim ke ' . $sentCount . ' nomor';
                    } else {
                        $errorMessage = implode(' | ', $errors);
                        $pembayaran->update([
                            'status_wa_konfirmasi' => 'gagal',
                            'wa_konfirmasi_sent_at' => now(),
                            'wa_konfirmasi_error' => $errorMessage,
                        ]);
                        $waStatus = ' namun gagal mengirim WhatsApp: ' . $errorMessage;
                    }
                } else {
                    $waStatus = ' namun tidak ada nomor WhatsApp terdaftar untuk mengirim notifikasi';
                }
            }
        }

        return back()->with('success', 'Pembayaran berhasil ditolak dengan alasan: "' . $request->alasan . '"' . $waStatus . '.');
    }

    /**
     * Cancel payment verification.
     */
    public function batalVerifikasi($id)
    {
        $pembayaran = PembayaranSeragam::findOrFail($id);
        $pembayaran->update([
            'status' => 'pending',
            'status_wa_konfirmasi' => 'belum_dikirim',
            'wa_konfirmasi_sent_at' => null,
            'wa_konfirmasi_error' => null
        ]);

        return back()->with('success', 'Verifikasi pembayaran berhasil dibatalkan dan kembali ke status Menunggu Verifikasi.')->with('tab', 'konfirmasi');
    }

    /**
     * Download CSV template for WA targeted student imports.
     */
    public function template()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_target_wa.csv"',
        ];

        $columns = ['nama_lengkap', 'jalur_pendaftaran', 'no_whatsapp_anak', 'no_whatsapp_orang_tua'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['Budi Santoso', 'Zonasi', '081234567890', '089876543210']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Store new academic year from the WA dashboard.
     */
    public function storeTahunPelajaran(Request $request)
    {
        $request->validate([
            'tahun_pelajaran' => 'required|string|max:20|unique:setting_penjualan_seragams,tahun_pelajaran',
            'harga_paket' => 'required|numeric|min:0',
        ]);

        // Default uniform list
        $jenisSeragam = ["Putih Abu", "Pramuka", "Olahraga", "Batik", "Almamater"];

        // Deactivate all others
        \App\Models\SettingPenjualanSeragam::query()->update(['is_active' => false]);

        $setting = \App\Models\SettingPenjualanSeragam::create([
            'tahun_pelajaran' => $request->tahun_pelajaran,
            'jenis_seragam' => $jenisSeragam,
            'harga_paket' => $request->harga_paket,
            'is_active' => true,
        ]);

        return redirect()->route('seragam.wa.index', ['setting_id' => $setting->id])
            ->with('success', 'Tahun pelajaran baru berhasil ditambahkan dan diaktifkan!');
    }
}
