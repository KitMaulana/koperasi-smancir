<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SeragamWaSiswa;
use App\Models\SettingPenjualanSeragam;
use App\Models\PenjualanSeragam;
use App\Models\PembayaranSeragam;
use App\Models\Anggota;

class SeragamInfografisController extends Controller
{
    /**
     * Display premium uniform sales infographics dashboard.
     */
    public function index(Request $request)
    {
        // Fetch all academic years
        $tahunPelajarans = SettingPenjualanSeragam::orderBy('created_at', 'desc')->get();

        // Get selected setting_id
        $selectedSettingId = $request->input('setting_id');
        if (!$selectedSettingId) {
            $activeYearSetting = SettingPenjualanSeragam::where('is_active', true)->orderBy('created_at', 'desc')->first() 
                ?? SettingPenjualanSeragam::orderBy('created_at', 'desc')->first();
            $selectedSettingId = $activeYearSetting ? $activeYearSetting->id : null;
        } else {
            $activeYearSetting = SettingPenjualanSeragam::find($selectedSettingId);
        }

        // 1. Load Sales & Payments for the selected year
        $penjualans = collect();
        if ($selectedSettingId) {
            $penjualans = PenjualanSeragam::where('setting_id', $selectedSettingId)
                ->with(['pembayarans' => function($q) {
                    $q->where('status', 'verified');
                }])
                ->get();
        }

        // 2. Financial Metrics Calculations
        $potensialOmzet = 0;
        $realisasiPenerimaan = 0;
        $sisaPiutang = 0;

        foreach ($penjualans as $p) {
            $target = $p->getTargetTagihan();
            $bayar = $p->totalTerbayar();
            $sisa = $p->getSisaHutang();

            $potensialOmzet += $target;
            $realisasiPenerimaan += $bayar;
            $sisaPiutang += $sisa;
        }

        $pelunasanPersen = $potensialOmzet > 0 ? ($realisasiPenerimaan / $potensialOmzet) * 100 : 0;

        // 3. Transactions Breakdown
        $totalSiswaPembeli = $penjualans->count();
        $beliPaketCount = $penjualans->where('beli_paket', true)->count();
        $beliSatuanCount = $penjualans->where('beli_paket', false)->count();

        // 4. WA Conversion Analytics
        $totalProspek = $selectedSettingId ? SeragamWaSiswa::where('setting_id', $selectedSettingId)->count() : 0;
        
        // Count Conversions (names matching sales)
        $prospekNames = $selectedSettingId ? SeragamWaSiswa::where('setting_id', $selectedSettingId)->pluck('nama_lengkap')->toArray() : [];
        $pembeliNames = $penjualans->pluck('nama_siswa')->toArray();
        $terkonversiCount = 0;
        foreach ($prospekNames as $pName) {
            foreach ($pembeliNames as $bName) {
                if (strcasecmp($pName, $bName) == 0 || stripos($bName, $pName) !== false || stripos($pName, $bName) !== false) {
                    $terkonversiCount++;
                    break;
                }
            }
        }

        $konversiPersen = $totalProspek > 0 ? ($terkonversiCount / $totalProspek) * 100 : 0;

        // 5. Gender & Jalur Masuk Demographic Distribution
        $genderDistribution = ['L' => 0, 'P' => 0];
        $jalurDistribution = [];
        foreach ($penjualans as $p) {
            $g = strtoupper($p->jenis_kelamin ?: '');
            if ($g == 'L' || $g == 'P') {
                $genderDistribution[$g]++;
            }

            $jalur = $p->jalur_masuk ?: 'Lainnya';
            $jalurDistribution[$jalur] = ($jalurDistribution[$jalur] ?? 0) + 1;
        }

        // Sort Jalur descending
        arsort($jalurDistribution);

        // 6. Sizes Inventory Distribution Segmented by Gender
        $uniformTypes = $activeYearSetting ? $activeYearSetting->getJenisSeragamList() : [];
        $sizeDistribution = [];
        $totalPerUniform = [];

        foreach ($uniformTypes as $type) {
            $sizeDistribution[$type] = [
                'L' => [],   // Male sizes
                'P' => [],   // Female sizes
                'all' => []  // Combined sizes
            ];
            $totalPerUniform[$type] = 0;
        }

        foreach ($penjualans as $p) {
            $gender = strtoupper($p->jenis_kelamin ?: 'L');
            if ($gender !== 'L' && $gender !== 'P') {
                $gender = 'L'; // Fallback for sizing segmentation
            }
            $detail = $p->detail_seragam ?? [];

            foreach ($uniformTypes as $type) {
                if (isset($detail[$type])) {
                    $ukuran = strtoupper(trim($detail[$type]['ukuran'] ?? ''));
                    if ($ukuran !== '') {
                        $sizeDistribution[$type][$gender][$ukuran] = ($sizeDistribution[$type][$gender][$ukuran] ?? 0) + 1;
                        $sizeDistribution[$type]['all'][$ukuran] = ($sizeDistribution[$type]['all'][$ukuran] ?? 0) + 1;
                        $totalPerUniform[$type]++;
                    }
                }
            }
        }

        // Sort size keys logically for each uniform type
        $sizeOrder = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL', '4XL', '5XL', '6XL', 'JUMBO', 'SATUAN'];
        foreach ($uniformTypes as $type) {
            foreach (['L', 'P', 'all'] as $gKey) {
                uksort($sizeDistribution[$type][$gKey], function($a, $b) use ($sizeOrder) {
                    $posA = array_search($a, $sizeOrder);
                    $posB = array_search($b, $sizeOrder);
                    if ($posA !== false && $posB !== false) {
                        return $posA - $posB;
                    }
                    if ($posA !== false) return -1;
                    if ($posB !== false) return 1;
                    return strcmp($a, $b);
                });
            }
        }

        // 7. Logistic Distribution Status
        $distributionStatus = [];
        foreach ($uniformTypes as $type) {
            $distributionStatus[$type] = ['dibagikan' => 0, 'belum' => 0];
        }

        foreach ($penjualans as $p) {
            $detail = $p->detail_seragam ?? [];
            foreach ($uniformTypes as $type) {
                if (isset($detail[$type])) {
                    $ukuran = trim($detail[$type]['ukuran'] ?? '');
                    if ($ukuran !== '') {
                        $status = $detail[$type]['status'] ?? false;
                        if ($status) {
                            $distributionStatus[$type]['dibagikan']++;
                        } else {
                            $distributionStatus[$type]['belum']++;
                        }
                    }
                }
            }
        }

        // 8. Generate dynamic Strategic Advisory Notes (Ketua Koperasi's Persona)
        $advisoryNotes = [];
        $piutangRatio = $potensialOmzet > 0 ? ($sisaPiutang / $potensialOmzet) : 0;
        
        if ($potensialOmzet > 0) {
            if ($piutangRatio > 0.3) {
                $advisoryNotes[] = [
                    'type' => 'danger',
                    'icon' => 'fa-solid fa-triangle-exclamation',
                    'title' => 'Evaluasi Arus Kas (Cashflow) & Piutang Siswa',
                    'text' => 'Peringatan: Jumlah piutang siswa yang belum melunasi cicilan seragam saat ini mencapai ' . number_format($piutangRatio * 100, 1) . '% (' . number_format($sisaPiutang, 0, ',', '.') . ' IDR) dari omzet potensial. Ketua Koperasi menganjurkan untuk segera memicu pengiriman pesan pengingat tagihan (WA Reminder) secara massal di Tab 3 menu WA Seragam guna meminimalkan tunggakan sebelum tahun ajaran baru dimulai.'
                ];
            } elseif ($piutangRatio > 0.08) {
                $advisoryNotes[] = [
                    'type' => 'warning',
                    'icon' => 'fa-solid fa-circle-exclamation',
                    'title' => 'Monitoring Cicilan Piutang',
                    'text' => 'Catatan Koperasi: Rasio piutang siswa berada di level ' . number_format($piutangRatio * 100, 1) . '% (' . number_format($sisaPiutang, 0, ',', '.') . ' IDR). Ini termasuk dalam batas pemantauan. Mohon instruksikan admin untuk melakukan pengingat berkala secara sopan via WhatsApp kepada wali murid yang sisa pembayarannya di atas 500 ribu.'
                ];
            } else {
                $advisoryNotes[] = [
                    'type' => 'success',
                    'icon' => 'fa-solid fa-circle-check',
                    'title' => 'Kolektibilitas Pembayaran Sangat Baik',
                    'text' => 'Luar Biasa: Pelunasan tagihan seragam telah mencapai ' . number_format($pelunasanPersen, 1) . '%! Arus kas Koperasi sangat sehat dan aman untuk operasional maupun pemesanan inventaris tambahan.'
                ];
            }
        }

        if ($totalProspek > 0) {
            if ($konversiPersen < 40) {
                $advisoryNotes[] = [
                    'type' => 'danger',
                    'icon' => 'fa-solid fa-chart-line-down',
                    'title' => 'Rendahnya Konversi Pemasaran Seragam',
                    'text' => 'Evaluasi Strategis: Tingkat konversi dari prospek WhatsApp yang diimpor menjadi pembeli riil baru mencapai ' . number_format($konversiPersen, 1) . '%. Direkomendasikan untuk meninjau kembali templat pesan penawaran di Tab 5, menyematkan link pemesanan online secara jelas, atau memicu pesan ulang (follow-up) di jam aktif (pukul 19.00 - 21.00 WIB) saat orang tua siswa santai di rumah.'
                ];
            } elseif ($konversiPersen < 75) {
                $advisoryNotes[] = [
                    'type' => 'info',
                    'icon' => 'fa-solid fa-bullhorn',
                    'title' => 'Optimalisasi Konversi Pemasaran',
                    'text' => 'Analisis Promosi: Tingkat konversi promosi saat ini berada di angka ' . number_format($konversiPersen, 1) . '% (' . $terkonversiCount . ' dari ' . $totalProspek . ' prospek). Untuk mendorong sisa prospek yang belum memesan, disarankan mengirimkan penawaran penutup dengan penekanan pada batasan kuota kain seragam dari pabrik.'
                ];
            } else {
                $advisoryNotes[] = [
                    'type' => 'success',
                    'icon' => 'fa-solid fa-square-poll-vertical',
                    'title' => 'Efektivitas Kampanye Promosi Maksimal',
                    'text' => 'Sangat Sukses: Konversi promosi WhatsApp mencapai ' . number_format($konversiPersen, 1) . '%! Promosi digital terintegrasi Fonnte terbukti sangat efektif menekan biaya cetak brosur fisik dan menghemat waktu admin.'
                ];
            }
        } else {
            $advisoryNotes[] = [
                'type' => 'secondary',
                'icon' => 'fa-solid fa-folder-open',
                'title' => 'Rekomendasi Pemasaran',
                'text' => 'Data target prospek WA belum diimpor untuk tahun pelajaran ini. Silakan unggah daftar calon siswa baru di Tab 1 menu WA Seragam agar Koperasi dapat menganalisis respons promosi.'
            ];
        }

        // Logistic Distribution Advice
        $totalBarang = 0;
        $totalDiambil = 0;
        foreach ($distributionStatus as $status) {
            $totalBarang += $status['dibagikan'] + $status['belum'];
            $totalDiambil += $status['dibagikan'];
        }
        $logisticRatio = $totalBarang > 0 ? ($totalDiambil / $totalBarang) : 0;
        
        if ($logisticRatio < 0.5 && $totalBarang > 0) {
            $advisoryNotes[] = [
                'type' => 'warning',
                'icon' => 'fa-solid fa-boxes-stacked',
                'title' => 'Manajemen Gudang: Antrean Pengambilan Barang',
                'text' => 'Logistik: Sebanyak ' . number_format((1 - $logisticRatio) * 100, 1) . '% seragam yang terbayar masih tersimpan di gudang koperasi. Guna mencegah kerumunan dan antrean panjang yang melelahkan siswa saat hari pertama sekolah, instruksikan admin mengirimkan WhatsApp pengumuman jadwal pengambilan seragam bertahap berdasarkan abjad nama.'
            ];
        } elseif ($totalBarang > 0) {
            $advisoryNotes[] = [
                'type' => 'success',
                'icon' => 'fa-solid fa-truck-ramp-box',
                'title' => 'Distribusi Logistik Berjalan Lancar',
                'text' => 'Distribusi Aman: Sebagian besar seragam (' . number_format($logisticRatio * 100, 1) . '%) telah diserahkan secara sukses kepada siswa. Sisa seragam di gudang aman dan tertata dengan baik.'
            ];
        }

        return view('seragam-infografis.index', compact(
            'tahunPelajarans',
            'selectedSettingId',
            'activeYearSetting',
            'potensialOmzet',
            'realisasiPenerimaan',
            'sisaPiutang',
            'pelunasanPersen',
            'totalSiswaPembeli',
            'beliPaketCount',
            'beliSatuanCount',
            'totalProspek',
            'terkonversiCount',
            'konversiPersen',
            'genderDistribution',
            'jalurDistribution',
            'uniformTypes',
            'sizeDistribution',
            'totalPerUniform',
            'distributionStatus',
            'advisoryNotes'
        ));
    }
}
