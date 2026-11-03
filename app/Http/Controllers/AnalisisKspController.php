<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Models\Angsuran;
use App\Models\Simpanan;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class AnalisisKspController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildAnalysisData($request);
        return view('analisis-ksp.index', $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildAnalysisData($request);
        $data['title'] = 'LAPORAN ANALISIS PREDIKSI & REALISASI PENDAPATAN SIMPAN PINJAM & TABUNGAN SUKARELA';
        $data['subtitle'] = 'Periode: ' . $data['periodLabel'] . ' | Metode: ' . $data['predictionModeLabel'];

        $pdf = Pdf::loadView('pdf.analisis-ksp', $data)->setPaper('a4', 'landscape');
        $filename = 'analisis-prediksi-ksp-' . strtolower(str_replace([' ', '/'], '-', $data['periodShortLabel'])) . '.pdf';
        return $pdf->download($filename);
    }

    private function buildAnalysisData(Request $request): array
    {
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // 1. Collect Available Years
        $isSqlite = \DB::getDriverName() === 'sqlite';
        $yearAngsuranExpr = $isSqlite ? "strftime('%Y', waktu_bayar)" : "YEAR(waktu_bayar)";
        $yearPinjamanExpr = $isSqlite ? "strftime('%Y', tanggal_pinjam)" : "YEAR(tanggal_pinjam)";
        $yearSimpananExpr = $isSqlite ? "strftime('%Y', waktu_transaksi)" : "YEAR(waktu_transaksi)";

        $yearsAngsuran = Angsuran::selectRaw("$yearAngsuranExpr as yr")->distinct()->pluck('yr')->toArray();
        $yearsPinjaman = Pinjaman::selectRaw("$yearPinjamanExpr as yr")->distinct()->pluck('yr')->toArray();
        $yearsSimpanan = Simpanan::selectRaw("$yearSimpananExpr as yr")->distinct()->pluck('yr')->toArray();
        $availableYears = array_unique(array_filter(array_merge($yearsAngsuran, $yearsPinjaman, $yearsSimpanan, [date('Y'), '2026'])));
        rsort($availableYears);

        // 2. Resolve Filter Parameters
        $filterType = $request->input('filter_type', 'bulanan'); // mingguan, bulanan, tahunan, custom
        if (!in_array($filterType, ['mingguan', 'bulanan', 'tahunan', 'custom'])) {
            $filterType = 'bulanan';
        }

        $predictionMode = $request->input('prediction_mode', 'hybrid_3_history');
        if (!in_array($predictionMode, ['hybrid_3_history', 'weighted_3_history', 'kontrak_ideal'])) {
            $predictionMode = 'hybrid_3_history';
        }

        $predictionModeLabels = [
            'hybrid_3_history' => 'Rata-rata 3x Histori Terakhir (Smart Hybrid)',
            'weighted_3_history' => 'Pembobotan Tren 3x Terakhir (Weighted Moving Average)',
            'kontrak_ideal' => 'Standar Kontrak Pinjaman + Rata-rata Tabungan',
        ];
        $predictionModeLabel = $predictionModeLabels[$predictionMode];

        $selectedYear = (int) $request->input('year', $availableYears[0] ?? date('Y'));

        // Smart default month: if not explicitly requested, pick latest month in selectedYear that has angsuran, or current month
        if ($request->filled('month')) {
            $selectedMonth = max(1, min(12, (int) $request->input('month')));
        } else {
            $latestAngsuranInYear = Angsuran::whereYear('waktu_bayar', $selectedYear)->max('waktu_bayar');
            if ($latestAngsuranInYear) {
                $selectedMonth = (int) Carbon::parse($latestAngsuranInYear)->month;
            } else {
                $selectedMonth = (int) date('n');
            }
        }

        $selectedWeek = max(1, min(4, (int) $request->input('week', 1)));
        $statusFilter = $request->input('status_bayar', 'semua'); // semua, sudah_bayar, belum_bayar
        $search = trim($request->input('search', ''));

        // Determine Start Date, End Date, and Period Multiplier
        if ($filterType === 'mingguan') {
            $monthStart = Carbon::createFromDate($selectedYear, $selectedMonth, 1);
            $daysInMonth = $monthStart->daysInMonth;
            $weekRanges = [
                1 => [1, 7],
                2 => [8, 14],
                3 => [15, 21],
                4 => [22, $daysInMonth],
            ];
            [$dStart, $dEnd] = $weekRanges[$selectedWeek];
            $startDate = Carbon::createFromDate($selectedYear, $selectedMonth, $dStart)->startOfDay();
            $endDate = Carbon::createFromDate($selectedYear, $selectedMonth, $dEnd)->endOfDay();
            $effectiveMonths = 0.25;
            $periodLabel = "Minggu ke-{$selectedWeek} ({$dStart} - {$dEnd} {$monthNames[$selectedMonth]} {$selectedYear})";
            $periodShortLabel = "Minggu-{$selectedWeek}-{$monthNames[$selectedMonth]}-{$selectedYear}";
        } elseif ($filterType === 'tahunan') {
            $startDate = Carbon::createFromDate($selectedYear, 1, 1)->startOfDay();
            $endDate = Carbon::createFromDate($selectedYear, 12, 31)->endOfDay();
            $effectiveMonths = 12.0;
            $periodLabel = "Tahunan (1 Januari s/d 31 Desember {$selectedYear})";
            $periodShortLabel = "Tahun-{$selectedYear}";
        } elseif ($filterType === 'custom') {
            $defaultStart = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->format('Y-m-d');
            $defaultEnd = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->endOfMonth()->format('Y-m-d');
            $startDate = Carbon::parse($request->input('start_date', $defaultStart))->startOfDay();
            $endDate = Carbon::parse($request->input('end_date', $defaultEnd))->endOfDay();
            if ($startDate->gt($endDate)) {
                [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
            }
            $diffDays = max(1, (int) round($startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay())) + 1);
            $effectiveMonths = max(0.25, round($diffDays / 30.4375, 2));
            $periodLabel = $startDate->translatedFormat('d M Y') . ' s/d ' . $endDate->translatedFormat('d M Y') . " ({$diffDays} Hari)";
            $periodShortLabel = $startDate->format('Ymd') . '-' . $endDate->format('Ymd');
        } else {
            // bulanan (default)
            $startDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->startOfDay();
            $endDate = Carbon::createFromDate($selectedYear, $selectedMonth, 1)->endOfMonth()->endOfDay();
            $effectiveMonths = 1.0;
            $periodLabel = "Bulan {$monthNames[$selectedMonth]} {$selectedYear}";
            $periodShortLabel = "{$monthNames[$selectedMonth]}-{$selectedYear}";
        }

        // 3. Load Members (Guru) with Loans, Installments, and Savings
        $gurus = Anggota::where('jenis_anggota', 'guru')
            ->with([
                'pinjamans' => function ($q) {
                    $q->with(['angsurans' => function ($sq) {
                        $sq->orderBy('waktu_bayar', 'asc');
                    }, 'topupPinjaman'])->orderBy('id', 'asc');
                },
                'simpanans' => function ($q) {
                    $q->orderBy('waktu_transaksi', 'asc');
                }
            ])
            ->orderBy('nama_anggota', 'asc')
            ->get();

        $memberAnalysis = [];
        $sukarelaMemberAnalysis = [];

        // Summary Accumulators for Loans (Pinjaman & Jasa)
        $totalPrediksiPokok = 0;
        $totalPrediksiJasa = 0;
        $totalPrediksiAngsuranKotor = 0;

        $totalRealisasiPokok = 0;
        $totalRealisasiJasa = 0;
        $totalRealisasiAngsuranKotor = 0;

        // Monthly Full Reference (1-month baseline)
        $totalPrediksiBulananPenuhPokok = 0;
        $totalPrediksiBulananPenuhJasa = 0;
        $totalPrediksiBulananPenuhSukarela = 0;
        $totalPrediksiBulananPenuhWajib = 0;

        // Counters for Loans
        $countPeminjamAktif = 0;
        $countSudahBayar = 0;
        $countBelumBayar = 0;
        $potensiSisaPokokBelumMasuk = 0;
        $potensiSisaJasaBelumMasuk = 0;
        $potensiSisaKotorBelumMasuk = 0;

        // Counters & Accumulators for Tabungan Sukarela & Simpanan Wajib
        $totalPrediksiSimpananSukarela = 0;
        $totalPrediksiSimpananWajib = 0;
        $totalPrediksiSimpananPokok = 0;

        $countPenabungSukarela = 0;
        $countSudahSetorSukarela = 0;
        $countBelumSetorSukarela = 0;
        $potensiSisaSukarelaBelumMasuk = 0;
        $totalSaldoSukarelaKeseluruhan = 0;

        foreach ($gurus as $guru) {
            $simpananMasukAll = $guru->simpanans->where('jenis_transaksi', 'masuk');
            $simpananKeluarAll = $guru->simpanans->where('jenis_transaksi', 'keluar');

            // =========================================================================
            // A. ANALISIS TABUNGAN SUKARELA PER ANGGOTA (3X HISTORI SETOR TERAKHIR)
            // =========================================================================
            $sukarelaMasukAll = $simpananMasukAll->where('jenis_simpanan', 'sukarela')->sortByDesc('waktu_transaksi')->values();
            $sukarelaKeluarAll = $simpananKeluarAll->where('jenis_simpanan', 'sukarela');
            $saldoSukarelaGuru = max(0, $sukarelaMasukAll->sum('jumlah') - $sukarelaKeluarAll->sum('jumlah'));
            $totalSaldoSukarelaKeseluruhan += $saldoSukarelaGuru;

            // Filter 3x setoran sukarela sebelum $startDate (fallback ke 3x terakhir jika awal periode)
            $sukarelaBefore = $sukarelaMasukAll->filter(function ($s) use ($startDate) {
                return Carbon::parse($s->waktu_transaksi)->lt($startDate);
            })->take(3)->values();

            $last3Sukarela = $sukarelaBefore->isNotEmpty() ? $sukarelaBefore : $sukarelaMasukAll->take(3)->values();

            $predBulananSukarelaGuru = 0;
            $avgSukarela3 = 0;
            $weightedSukarela3 = 0;

            if ($last3Sukarela->isNotEmpty()) {
                $avgSukarela3 = round($last3Sukarela->avg('jumlah'));
                $weights = [3, 2, 1];
                $wSum = 0;
                $wTot = 0;
                foreach ($last3Sukarela as $idx => $sItem) {
                    $w = $weights[$idx] ?? 1;
                    $wSum += $sItem->jumlah * $w;
                    $wTot += $w;
                }
                $weightedSukarela3 = $wTot > 0 ? round($wSum / $wTot) : $avgSukarela3;

                $predBulananSukarelaGuru = ($predictionMode === 'weighted_3_history') ? $weightedSukarela3 : $avgSukarela3;
            }

            $predSukarelaPeriodeGuru = round($predBulananSukarelaGuru * $effectiveMonths);

            // Realisasi Sukarela di periode [$startDate, $endDate]
            $sukarelaInPeriodMasuk = $guru->simpanans
                ->where('jenis_simpanan', 'sukarela')
                ->where('jenis_transaksi', 'masuk')
                ->filter(fn($s) => Carbon::parse($s->waktu_transaksi)->between($startDate, $endDate));

            $sukarelaInPeriodKeluar = $guru->simpanans
                ->where('jenis_simpanan', 'sukarela')
                ->where('jenis_transaksi', 'keluar')
                ->filter(fn($s) => Carbon::parse($s->waktu_transaksi)->between($startDate, $endDate));

            $realSukarelaMasukGuru = round($sukarelaInPeriodMasuk->sum('jumlah'));
            $realSukarelaKeluarGuru = round($sukarelaInPeriodKeluar->sum('jumlah'));
            $sudahSetorSukarelaGuru = $realSukarelaMasukGuru > 0;
            $sisaPotensiSukarelaGuru = max(0, $predSukarelaPeriodeGuru - $realSukarelaMasukGuru);

            if ($last3Sukarela->isNotEmpty() || $realSukarelaMasukGuru > 0 || $saldoSukarelaGuru > 0) {
                $countPenabungSukarela++;
                if ($sudahSetorSukarelaGuru) {
                    $countSudahSetorSukarela++;
                } else {
                    $countBelumSetorSukarela++;
                }

                $totalPrediksiBulananPenuhSukarela += $predBulananSukarelaGuru;
                $totalPrediksiSimpananSukarela += $predSukarelaPeriodeGuru;
                $potensiSisaSukarelaBelumMasuk += $sisaPotensiSukarelaGuru;

                $formattedSukarelaHistory = $last3Sukarela->map(function ($sh) {
                    return [
                        'tanggal' => Carbon::parse($sh->waktu_transaksi)->translatedFormat('d M Y'),
                        'jumlah' => $sh->jumlah,
                    ];
                })->toArray();

                $sukarelaRow = [
                    'anggota_id' => $guru->id,
                    'nama_anggota' => $guru->nama_anggota,
                    'kode_anggota' => $guru->kode_anggota,
                    'saldo_sukarela' => $saldoSukarelaGuru,
                    'history_count' => $last3Sukarela->count(),
                    'history_list' => $formattedSukarelaHistory,
                    'avg_sukarela_3' => $avgSukarela3,
                    'pred_bulanan' => $predBulananSukarelaGuru,
                    'pred_sukarela' => $predSukarelaPeriodeGuru,
                    'real_sukarela_masuk' => $realSukarelaMasukGuru,
                    'real_sukarela_keluar' => $realSukarelaKeluarGuru,
                    'sudah_setor' => $sudahSetorSukarelaGuru,
                    'sisa_potensi' => $sisaPotensiSukarelaGuru,
                    'capaian_persen' => $predSukarelaPeriodeGuru > 0 ? round(($realSukarelaMasukGuru / $predSukarelaPeriodeGuru) * 100, 1) : 0,
                ];

                $matchSearch = $search === '' || stripos($guru->nama_anggota, $search) !== false || stripos($guru->kode_anggota ?? '', $search) !== false;
                if ($matchSearch) {
                    $sukarelaMemberAnalysis[] = $sukarelaRow;
                }
            }

            // =========================================================================
            // B. SIMPANAN WAJIB PER ANGGOTA (3X HISTORI SETOR TERAKHIR)
            // =========================================================================
            $wajibMasukAll = $simpananMasukAll->where('jenis_simpanan', 'wajib')->sortByDesc('waktu_transaksi')->values();
            $wajibBefore = $wajibMasukAll->filter(fn($s) => Carbon::parse($s->waktu_transaksi)->lt($startDate))->take(3);
            $last3Wajib = $wajibBefore->isNotEmpty() ? $wajibBefore : $wajibMasukAll->take(3);

            if ($last3Wajib->isNotEmpty()) {
                $avgWajib = round($last3Wajib->avg('jumlah'));
                $totalPrediksiBulananPenuhWajib += $avgWajib;
                $totalPrediksiSimpananWajib += round($avgWajib * $effectiveMonths);
            }

            // =========================================================================
            // C. PINJAMAN & ANGSURAN PREDICTION PER ANGGOTA (3X HISTORI BAYAR TERAKHIR)
            // =========================================================================
            $activePinjaman = $guru->pinjamans
                ->filter(function ($p) use ($endDate) {
                    return Carbon::parse($p->tanggal_pinjam)->lte($endDate);
                })
                ->where('status', 'berjalan')
                ->filter(function ($p) {
                    return $p->topupPinjaman === null;
                })
                ->last();

            if (!$activePinjaman) {
                $activePinjaman = $guru->pinjamans->filter(function ($p) use ($startDate, $endDate) {
                    return $p->angsurans->contains(function ($a) use ($startDate, $endDate) {
                        $dt = Carbon::parse($a->waktu_bayar);
                        return $dt->between($startDate, $endDate);
                    });
                })->last();
            }

            if (!$activePinjaman) {
                continue;
            }

            $allAngsuransPinjaman = $activePinjaman->angsurans;
            $pokokSebelumPeriode = $allAngsuransPinjaman->filter(function ($a) use ($startDate) {
                return Carbon::parse($a->waktu_bayar)->lt($startDate);
            })->sum('pokok_angsuran');

            $sisaPokokAwalPeriode = max(0, $activePinjaman->jumlah_pinjam - $pokokSebelumPeriode);
            $totalPokokTerbayarSemua = $allAngsuransPinjaman->sum('pokok_angsuran');
            $sisaPokokSaatIni = max(0, $activePinjaman->jumlah_pinjam - $totalPokokTerbayarSemua);

            // Realisasi within [$startDate, $endDate] across all loans of this member
            $angsuransInPeriod = $guru->pinjamans->flatMap->angsurans->filter(function ($a) use ($startDate, $endDate) {
                $dt = Carbon::parse($a->waktu_bayar);
                return $dt->between($startDate, $endDate);
            });

            $realPokok = round($angsuransInPeriod->sum('pokok_angsuran'));
            $realJasa = round($angsuransInPeriod->sum('bunga_jasa'));
            $realTotal = round($angsuransInPeriod->sum('jumlah_bayar'));
            $realCount = $angsuransInPeriod->count();

            if ($sisaPokokAwalPeriode <= 0 && $realTotal <= 0) {
                continue;
            }

            // Collect Member's Last 3 Installment Payments
            $allMemberAngsurans = $guru->pinjamans->flatMap->angsurans->sortByDesc('waktu_bayar')->values();
            $historyBeforePeriod = $allMemberAngsurans->filter(function ($a) use ($startDate) {
                return Carbon::parse($a->waktu_bayar)->lt($startDate);
            })->take(3)->values();

            $historySource = 'sebelum_periode';
            if ($historyBeforePeriod->isNotEmpty()) {
                $last3Payments = $historyBeforePeriod;
            } else {
                $last3Payments = $allMemberAngsurans->take(3)->values();
                $historySource = $last3Payments->isNotEmpty() ? 'histori_berjalan' : 'kontrak_pinjaman';
            }

            $histCount = $last3Payments->count();

            // Contractual baseline
            $kontrakPokokBulanan = round($activePinjaman->jumlah_pinjam / max(1, $activePinjaman->lama_angsuran));
            $kontrakJasaBulanan = round($activePinjaman->hitungTotalJasaPerBulan());

            if ($histCount > 0) {
                $avgPokok3 = round($last3Payments->avg('pokok_angsuran'));
                $avgJasa3 = round($last3Payments->avg('bunga_jasa'));
                $avgTotal3 = round($last3Payments->avg('jumlah_bayar'));

                $weights = [3, 2, 1];
                $wSumPokok = 0;
                $wSumJasa = 0;
                $wTotalWeight = 0;
                foreach ($last3Payments as $idx => $pay) {
                    $w = $weights[$idx] ?? 1;
                    $wSumPokok += $pay->pokok_angsuran * $w;
                    $wSumJasa += $pay->bunga_jasa * $w;
                    $wTotalWeight += $w;
                }
                $weightedPokok3 = $wTotalWeight > 0 ? round($wSumPokok / $wTotalWeight) : $avgPokok3;
                $weightedJasa3 = $wTotalWeight > 0 ? round($wSumJasa / $wTotalWeight) : $avgJasa3;

                $avgDayOfMonth = (int) round($last3Payments->avg(function ($a) {
                    return (int) Carbon::parse($a->waktu_bayar)->day;
                }));
            } else {
                $avgPokok3 = $kontrakPokokBulanan;
                $avgJasa3 = $kontrakJasaBulanan;
                $avgTotal3 = $kontrakPokokBulanan + $kontrakJasaBulanan;
                $weightedPokok3 = $kontrakPokokBulanan;
                $weightedJasa3 = $kontrakJasaBulanan;
                $avgDayOfMonth = 28;
            }

            $typicalWeek = $avgDayOfMonth <= 7 ? 1 : ($avgDayOfMonth <= 14 ? 2 : ($avgDayOfMonth <= 21 ? 3 : 4));

            if ($predictionMode === 'kontrak_ideal' || $histCount === 0) {
                $basePredPokok = $kontrakPokokBulanan;
                $basePredJasa = $kontrakJasaBulanan;
            } elseif ($predictionMode === 'weighted_3_history') {
                $basePredPokok = $weightedPokok3 > 0 ? $weightedPokok3 : $kontrakPokokBulanan;
                $basePredJasa = $weightedJasa3 > 0 ? $weightedJasa3 : $kontrakJasaBulanan;
            } else {
                $basePredPokok = $avgPokok3 > 0 ? $avgPokok3 : $kontrakPokokBulanan;
                $basePredJasa = $avgJasa3 > 0 ? $avgJasa3 : $kontrakJasaBulanan;
            }

            $predBulananPokok = min($sisaPokokAwalPeriode, $basePredPokok);
            $predBulananJasa = $sisaPokokAwalPeriode > 0 ? $basePredJasa : 0;

            $totalPrediksiBulananPenuhPokok += $predBulananPokok;
            $totalPrediksiBulananPenuhJasa += $predBulananJasa;

            // Scale to Selected Filter Period
            if ($filterType === 'bulanan') {
                $predPokok = $predBulananPokok;
                $predJasa = $predBulananJasa;
            } elseif ($filterType === 'mingguan') {
                $predPokok = round($predBulananPokok * 0.25);
                $predJasa = round($predBulananJasa * 0.25);
            } elseif ($filterType === 'tahunan') {
                $loanStart = Carbon::parse($activePinjaman->tanggal_pinjam);
                $maxMonthsInYear = ($loanStart->year == $selectedYear) ? max(1, 12 - $loanStart->month + 1) : 12;
                $monthsToPayoff = $basePredPokok > 0 ? (int) ceil($sisaPokokAwalPeriode / $basePredPokok) : $maxMonthsInYear;
                $activeMonthsInYear = min($maxMonthsInYear, max(1, $monthsToPayoff));

                $predPokok = min($sisaPokokAwalPeriode, round($basePredPokok * $activeMonthsInYear));
                $predJasa = round($basePredJasa * $activeMonthsInYear);
            } else {
                $predPokok = min($sisaPokokAwalPeriode, round($basePredPokok * $effectiveMonths));
                $predJasa = round($basePredJasa * $effectiveMonths);
            }

            $predTotal = $predPokok + $predJasa;

            if ($histCount === 0) {
                $polaLabel = 'Pinjaman Baru (Kontrak)';
                $polaBadge = 'secondary';
            } elseif ($basePredPokok >= $kontrakPokokBulanan * 1.15) {
                $polaLabel = 'Akselerasi (Bayar > Standar)';
                $polaBadge = 'primary';
            } elseif ($basePredPokok >= $kontrakPokokBulanan * 0.85) {
                $polaLabel = 'Konsisten / Lancar';
                $polaBadge = 'success';
            } else {
                $polaLabel = 'Cicilan Ringan (< Kontrak)';
                $polaBadge = 'warning';
            }

            $sudahBayar = $realTotal > 0;
            $sisaPotensiPokok = max(0, $predPokok - $realPokok);
            $sisaPotensiJasa = max(0, $predJasa - $realJasa);
            $sisaPotensiTotal = max(0, $predTotal - $realTotal);

            $countPeminjamAktif++;
            if ($sudahBayar) {
                $countSudahBayar++;
            } else {
                $countBelumBayar++;
            }

            $totalPrediksiPokok += $predPokok;
            $totalPrediksiJasa += $predJasa;
            $totalPrediksiAngsuranKotor += $predTotal;

            $totalRealisasiPokok += $realPokok;
            $totalRealisasiJasa += $realJasa;
            $totalRealisasiAngsuranKotor += $realTotal;

            $potensiSisaPokokBelumMasuk += $sisaPotensiPokok;
            $potensiSisaJasaBelumMasuk += $sisaPotensiJasa;
            $potensiSisaKotorBelumMasuk += $sisaPotensiTotal;

            $formattedHistory = $last3Payments->map(function ($h) {
                return [
                    'tanggal' => Carbon::parse($h->waktu_bayar)->translatedFormat('d M Y'),
                    'jumlah_bayar' => $h->jumlah_bayar,
                    'pokok' => $h->pokok_angsuran,
                    'jasa' => $h->bunga_jasa,
                ];
            })->toArray();

            $memberRow = [
                'anggota_id' => $guru->id,
                'nama_anggota' => $guru->nama_anggota,
                'kode_anggota' => $guru->kode_anggota,
                'pinjaman_id' => $activePinjaman->id,
                'jumlah_pinjam' => $activePinjaman->jumlah_pinjam,
                'dana_cair' => $activePinjaman->dana_cair,
                'lama_angsuran' => $activePinjaman->lama_angsuran,
                'tanggal_pinjam' => Carbon::parse($activePinjaman->tanggal_pinjam)->translatedFormat('d M Y'),
                'is_topup' => $activePinjaman->isTopup(),
                'sisa_pokok_awal' => $sisaPokokAwalPeriode,
                'sisa_pokok_saat_ini' => $sisaPokokSaatIni,
                'history_count' => $histCount,
                'history_source' => $historySource,
                'history_list' => $formattedHistory,
                'avg_pokok_3' => $avgPokok3,
                'avg_jasa_3' => $avgJasa3,
                'avg_total_3' => $avgTotal3,
                'kontrak_pokok' => $kontrakPokokBulanan,
                'kontrak_jasa' => $kontrakJasaBulanan,
                'typical_day' => $avgDayOfMonth,
                'typical_week' => $typicalWeek,
                'pola_label' => $polaLabel,
                'pola_badge' => $polaBadge,
                'pred_pokok' => $predPokok,
                'pred_jasa' => $predJasa,
                'pred_total' => $predTotal,
                'pred_bulanan_total' => $predBulananPokok + $predBulananJasa,
                'real_pokok' => $realPokok,
                'real_jasa' => $realJasa,
                'real_total' => $realTotal,
                'real_count' => $realCount,
                'sudah_bayar' => $sudahBayar,
                'selisih_total' => $realTotal - $predTotal,
                'capaian_persen' => $predTotal > 0 ? round(($realTotal / $predTotal) * 100, 1) : 0,
                'sisa_potensi_total' => $sisaPotensiTotal,
                'sisa_potensi_jasa' => $sisaPotensiJasa,
                // Include member's Tabungan Sukarela data in the same row as well
                'saldo_sukarela' => $saldoSukarelaGuru,
                'pred_sukarela' => $predSukarelaPeriodeGuru,
                'real_sukarela' => $realSukarelaMasukGuru,
                'pred_gabungan_kotor' => $predTotal + $predSukarelaPeriodeGuru,
                'real_gabungan_kotor' => $realTotal + $realSukarelaMasukGuru,
            ];

            $matchSearch = $search === '' || stripos($guru->nama_anggota, $search) !== false || stripos($guru->kode_anggota ?? '', $search) !== false;
            $matchStatus = $statusFilter === 'semua'
                || ($statusFilter === 'sudah_bayar' && $sudahBayar)
                || ($statusFilter === 'belum_bayar' && !$sudahBayar);

            if ($matchSearch && $matchStatus) {
                $memberAnalysis[] = $memberRow;
            }
        }

        // 4. Actual Realisasi Simpanan Guru in Period [$startDate, $endDate]
        $simpananPeriodMasukQuery = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_transaksi', 'masuk')
          ->whereBetween('waktu_transaksi', [$startDate, $endDate]);

        $simpananPeriodKeluarQuery = Simpanan::whereHas('anggota', function ($q) {
            $q->where('jenis_anggota', 'guru');
        })->where('jenis_transaksi', 'keluar')
          ->whereBetween('waktu_transaksi', [$startDate, $endDate]);

        $realSimpananWajib = round((clone $simpananPeriodMasukQuery)->where('jenis_simpanan', 'wajib')->sum('jumlah'));
        $realSimpananSukarela = round((clone $simpananPeriodMasukQuery)->where('jenis_simpanan', 'sukarela')->sum('jumlah'));
        $realSimpananSukarelaKeluar = round((clone $simpananPeriodKeluarQuery)->where('jenis_simpanan', 'sukarela')->sum('jumlah'));
        $realSimpananPokok = round((clone $simpananPeriodMasukQuery)->where('jenis_simpanan', 'pokok')->sum('jumlah'));

        $totalPrediksiSimpanan = $totalPrediksiSimpananWajib + $totalPrediksiSimpananSukarela + $totalPrediksiSimpananPokok;
        $totalRealisasiSimpanan = $realSimpananWajib + $realSimpananSukarela + $realSimpananPokok;

        // Grand Total Uang Kotor Masuk ke KSP (Angsuran Pinjaman + Tabungan Sukarela + Simpanan Wajib/Pokok)
        $grandPrediksiUangKotorKsp = $totalPrediksiAngsuranKotor + $totalPrediksiSimpanan;
        $grandRealisasiUangKotorKsp = $totalRealisasiAngsuranKotor + $totalRealisasiSimpanan;
        $potensiSisaGrandKspBelumMasuk = $potensiSisaKotorBelumMasuk + $potensiSisaSukarelaBelumMasuk + max(0, $totalPrediksiSimpananWajib - $realSimpananWajib);

        // Percentages
        $persenCapaianAngsuranKotor = $totalPrediksiAngsuranKotor > 0
            ? round(($totalRealisasiAngsuranKotor / $totalPrediksiAngsuranKotor) * 100, 1) : 0;
        $persenCapaianPokok = $totalPrediksiPokok > 0
            ? round(($totalRealisasiPokok / $totalPrediksiPokok) * 100, 1) : 0;
        $persenCapaianJasa = $totalPrediksiJasa > 0
            ? round(($totalRealisasiJasa / $totalPrediksiJasa) * 100, 1) : 0;
        $persenCapaianSukarela = $totalPrediksiSimpananSukarela > 0
            ? round(($realSimpananSukarela / $totalPrediksiSimpananSukarela) * 100, 1) : 0;
        $persenCapaianSimpanan = $totalPrediksiSimpanan > 0
            ? round(($totalRealisasiSimpanan / $totalPrediksiSimpanan) * 100, 1) : 0;
        $persenCapaianGrandKsp = $grandPrediksiUangKotorKsp > 0
            ? round(($grandRealisasiUangKotorKsp / $grandPrediksiUangKotorKsp) * 100, 1) : 0;

        // 5. Build Time-Series Chart & Period Breakdown Table
        $monthlySeries = $this->buildYearlyMonthlySeries(
            $selectedYear,
            $totalPrediksiBulananPenuhPokok,
            $totalPrediksiBulananPenuhJasa,
            $totalPrediksiBulananPenuhSukarela,
            $totalPrediksiBulananPenuhWajib
        );

        $subPeriodBreakdown = $this->buildSubPeriodBreakdown(
            $filterType,
            $selectedYear,
            $selectedMonth,
            $startDate,
            $endDate,
            $totalPrediksiBulananPenuhPokok,
            $totalPrediksiBulananPenuhJasa,
            $totalPrediksiBulananPenuhSukarela,
            $totalPrediksiBulananPenuhWajib,
            $monthlySeries
        );

        // 6. Build 6-Month Forward Projection (Simulasi Amortisasi + Tabungan Sukarela)
        $forecast6Months = $this->buildForward6MonthsProjection(
            $gurus,
            $selectedYear,
            $selectedMonth,
            $predictionMode,
            $totalPrediksiBulananPenuhSukarela,
            $totalPrediksiBulananPenuhWajib
        );

        return [
            'availableYears' => $availableYears,
            'monthNames' => $monthNames,
            'filterType' => $filterType,
            'predictionMode' => $predictionMode,
            'predictionModeLabel' => $predictionModeLabel,
            'predictionModeLabels' => $predictionModeLabels,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'selectedWeek' => $selectedWeek,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
            'periodLabel' => $periodLabel,
            'periodShortLabel' => $periodShortLabel,
            'effectiveMonths' => $effectiveMonths,
            'statusFilter' => $statusFilter,
            'search' => $search,

            // KPI Metrics - Loans
            'totalPrediksiPokok' => $totalPrediksiPokok,
            'totalPrediksiJasa' => $totalPrediksiJasa,
            'totalPrediksiAngsuranKotor' => $totalPrediksiAngsuranKotor,
            'totalRealisasiPokok' => $totalRealisasiPokok,
            'totalRealisasiJasa' => $totalRealisasiJasa,
            'totalRealisasiAngsuranKotor' => $totalRealisasiAngsuranKotor,

            'totalPrediksiBulananPenuhPokok' => $totalPrediksiBulananPenuhPokok,
            'totalPrediksiBulananPenuhJasa' => $totalPrediksiBulananPenuhJasa,
            'totalPrediksiBulananPenuhKotor' => $totalPrediksiBulananPenuhPokok + $totalPrediksiBulananPenuhJasa,
            'totalPrediksiBulananPenuhSukarela' => $totalPrediksiBulananPenuhSukarela,

            // KPI Metrics - Tabungan Sukarela & Simpanan
            'totalPrediksiSimpananWajib' => $totalPrediksiSimpananWajib,
            'totalPrediksiSimpananSukarela' => $totalPrediksiSimpananSukarela,
            'totalPrediksiSimpanan' => $totalPrediksiSimpanan,
            'realSimpananWajib' => $realSimpananWajib,
            'realSimpananSukarela' => $realSimpananSukarela,
            'realSimpananSukarelaKeluar' => $realSimpananSukarelaKeluar,
            'realSimpananPokok' => $realSimpananPokok,
            'totalRealisasiSimpanan' => $totalRealisasiSimpanan,

            'countPenabungSukarela' => $countPenabungSukarela,
            'countSudahSetorSukarela' => $countSudahSetorSukarela,
            'countBelumSetorSukarela' => $countBelumSetorSukarela,
            'potensiSisaSukarelaBelumMasuk' => $potensiSisaSukarelaBelumMasuk,
            'totalSaldoSukarelaKeseluruhan' => $totalSaldoSukarelaKeseluruhan,

            'grandPrediksiUangKotorKsp' => $grandPrediksiUangKotorKsp,
            'grandRealisasiUangKotorKsp' => $grandRealisasiUangKotorKsp,
            'potensiSisaGrandKspBelumMasuk' => $potensiSisaGrandKspBelumMasuk,

            'persenCapaianAngsuranKotor' => $persenCapaianAngsuranKotor,
            'persenCapaianPokok' => $persenCapaianPokok,
            'persenCapaianJasa' => $persenCapaianJasa,
            'persenCapaianSukarela' => $persenCapaianSukarela,
            'persenCapaianSimpanan' => $persenCapaianSimpanan,
            'persenCapaianGrandKsp' => $persenCapaianGrandKsp,

            'countPeminjamAktif' => $countPeminjamAktif,
            'countSudahBayar' => $countSudahBayar,
            'countBelumBayar' => $countBelumBayar,
            'potensiSisaPokokBelumMasuk' => $potensiSisaPokokBelumMasuk,
            'potensiSisaJasaBelumMasuk' => $potensiSisaJasaBelumMasuk,
            'potensiSisaKotorBelumMasuk' => $potensiSisaKotorBelumMasuk,

            // Tables & Charts
            'memberAnalysis' => $memberAnalysis,
            'sukarelaMemberAnalysis' => $sukarelaMemberAnalysis,
            'monthlySeries' => $monthlySeries,
            'subPeriodBreakdown' => $subPeriodBreakdown,
            'forecast6Months' => $forecast6Months,
        ];
    }

    /**
     * Build 12-month Prediksi vs Realisasi series for the selected year
     */
    private function buildYearlyMonthlySeries(
        int $year,
        float $monthlyPredPokok,
        float $monthlyPredJasa,
        float $monthlyPredSukarela,
        float $monthlyPredWajib
    ): array {
        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];
        $fullMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $angsuransYear = Angsuran::whereYear('waktu_bayar', $year)->get();
        $simpanansYear = Simpanan::whereHas('anggota', fn($q) => $q->where('jenis_anggota', 'guru'))
            ->where('jenis_transaksi', 'masuk')
            ->whereYear('waktu_transaksi', $year)
            ->get();

        $rows = [];
        $labels = [];
        $predKotorArr = [];
        $realKotorArr = [];
        $predJasaArr = [];
        $realJasaArr = [];
        $predSukarelaArr = [];
        $realSukarelaArr = [];
        $predPokokArr = [];
        $realPokokArr = [];

        for ($m = 1; $m <= 12; $m++) {
            $angMonth = $angsuransYear->filter(fn($a) => (int) Carbon::parse($a->waktu_bayar)->month === $m);
            $simpMonth = $simpanansYear->filter(fn($s) => (int) Carbon::parse($s->waktu_transaksi)->month === $m);

            $rPokok = round($angMonth->sum('pokok_angsuran'));
            $rJasa = round($angMonth->sum('bunga_jasa'));
            $rAngKotor = round($angMonth->sum('jumlah_bayar'));
            $rSukarela = round($simpMonth->where('jenis_simpanan', 'sukarela')->sum('jumlah'));
            $rWajibPokok = round($simpMonth->whereIn('jenis_simpanan', ['wajib', 'pokok'])->sum('jumlah'));
            $rSimpTotal = $rSukarela + $rWajibPokok;

            $pPokok = round($monthlyPredPokok);
            $pJasa = round($monthlyPredJasa);
            $pAngKotor = $pPokok + $pJasa;
            $pSukarela = round($monthlyPredSukarela);
            $pWajib = round($monthlyPredWajib);
            $pSimpTotal = $pSukarela + $pWajib;

            $labels[] = $shortMonths[$m];
            $predKotorArr[] = $pAngKotor;
            $realKotorArr[] = $rAngKotor;
            $predJasaArr[] = $pJasa;
            $realJasaArr[] = $rJasa;
            $predSukarelaArr[] = $pSukarela;
            $realSukarelaArr[] = $rSukarela;
            $predPokokArr[] = $pPokok;
            $realPokokArr[] = $rPokok;

            $rows[] = [
                'month_num' => $m,
                'label' => $fullMonths[$m] . ' ' . $year,
                'short_label' => $shortMonths[$m],
                'pred_pokok' => $pPokok,
                'pred_jasa' => $pJasa,
                'pred_angsuran_kotor' => $pAngKotor,
                'pred_sukarela' => $pSukarela,
                'pred_wajib' => $pWajib,
                'pred_simpanan' => $pSimpTotal,
                'pred_grand_kotor' => $pAngKotor + $pSimpTotal,
                'real_pokok' => $rPokok,
                'real_jasa' => $rJasa,
                'real_angsuran_kotor' => $rAngKotor,
                'real_sukarela' => $rSukarela,
                'real_wajib' => $rWajibPokok,
                'real_simpanan' => $rSimpTotal,
                'real_grand_kotor' => $rAngKotor + $rSimpTotal,
                'trx_count' => $angMonth->count(),
                'capaian_persen' => ($pAngKotor + $pSukarela) > 0 ? round((($rAngKotor + $rSukarela) / ($pAngKotor + $pSukarela)) * 100, 1) : 0,
            ];
        }

        return [
            'labels' => $labels,
            'pred_kotor' => $predKotorArr,
            'real_kotor' => $realKotorArr,
            'pred_jasa' => $predJasaArr,
            'real_jasa' => $realJasaArr,
            'pred_sukarela' => $predSukarelaArr,
            'real_sukarela' => $realSukarelaArr,
            'pred_pokok' => $predPokokArr,
            'real_pokok' => $realPokokArr,
            'rows' => $rows,
        ];
    }

    /**
     * Build granular breakdown for the active filter (4 weeks for monthly, 7 days for weekly, 12 months for yearly, etc.)
     */
    private function buildSubPeriodBreakdown(
        string $filterType,
        int $year,
        int $month,
        Carbon $startDate,
        Carbon $endDate,
        float $monthlyPredPokok,
        float $monthlyPredJasa,
        float $monthlyPredSukarela,
        float $monthlyPredWajib,
        array $monthlySeries
    ): array {
        if ($filterType === 'tahunan') {
            return [
                'title' => "Rincian Bulanan Tahun {$year} (Januari - Desember)",
                'labels' => $monthlySeries['labels'],
                'pred_kotor' => $monthlySeries['pred_kotor'],
                'real_kotor' => $monthlySeries['real_kotor'],
                'pred_jasa' => $monthlySeries['pred_jasa'],
                'real_jasa' => $monthlySeries['real_jasa'],
                'pred_sukarela' => $monthlySeries['pred_sukarela'],
                'real_sukarela' => $monthlySeries['real_sukarela'],
                'rows' => $monthlySeries['rows'],
            ];
        }

        $angsurans = Angsuran::whereBetween('waktu_bayar', [$startDate, $endDate])->get();
        $simpanans = Simpanan::whereHas('anggota', fn($q) => $q->where('jenis_anggota', 'guru'))
            ->where('jenis_transaksi', 'masuk')
            ->whereBetween('waktu_transaksi', [$startDate, $endDate])
            ->get();

        $labels = [];
        $predKotorArr = [];
        $realKotorArr = [];
        $predJasaArr = [];
        $realJasaArr = [];
        $predSukarelaArr = [];
        $realSukarelaArr = [];
        $rows = [];

        if ($filterType === 'bulanan') {
            $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
            $weeks = [
                1 => ['label' => 'Minggu 1 (Tgl 1-7)', 'start' => 1, 'end' => 7],
                2 => ['label' => 'Minggu 2 (Tgl 8-14)', 'start' => 8, 'end' => 14],
                3 => ['label' => 'Minggu 3 (Tgl 15-21)', 'start' => 15, 'end' => 21],
                4 => ['label' => "Minggu 4 (Tgl 22-{$daysInMonth})", 'start' => 22, 'end' => $daysInMonth],
            ];

            foreach ($weeks as $wNum => $wInfo) {
                $wStart = Carbon::createFromDate($year, $month, $wInfo['start'])->startOfDay();
                $wEnd = Carbon::createFromDate($year, $month, $wInfo['end'])->endOfDay();

                $angW = $angsurans->filter(fn($a) => Carbon::parse($a->waktu_bayar)->between($wStart, $wEnd));
                $simpW = $simpanans->filter(fn($s) => Carbon::parse($s->waktu_transaksi)->between($wStart, $wEnd));

                $pPokok = round($monthlyPredPokok * 0.25);
                $pJasa = round($monthlyPredJasa * 0.25);
                $pAngKotor = $pPokok + $pJasa;
                $pSukarela = round($monthlyPredSukarela * 0.25);
                $pWajib = round($monthlyPredWajib * 0.25);
                $pSimpTotal = $pSukarela + $pWajib;

                $rPokok = round($angW->sum('pokok_angsuran'));
                $rJasa = round($angW->sum('bunga_jasa'));
                $rAngKotor = round($angW->sum('jumlah_bayar'));
                $rSukarela = round($simpW->where('jenis_simpanan', 'sukarela')->sum('jumlah'));
                $rWajib = round($simpW->whereIn('jenis_simpanan', ['wajib', 'pokok'])->sum('jumlah'));
                $rSimpTotal = $rSukarela + $rWajib;

                $labels[] = "Minggu {$wNum}";
                $predKotorArr[] = $pAngKotor;
                $realKotorArr[] = $rAngKotor;
                $predJasaArr[] = $pJasa;
                $realJasaArr[] = $rJasa;
                $predSukarelaArr[] = $pSukarela;
                $realSukarelaArr[] = $rSukarela;

                $rows[] = [
                    'label' => $wInfo['label'],
                    'short_label' => "Minggu {$wNum}",
                    'pred_pokok' => $pPokok,
                    'pred_jasa' => $pJasa,
                    'pred_angsuran_kotor' => $pAngKotor,
                    'pred_sukarela' => $pSukarela,
                    'pred_wajib' => $pWajib,
                    'pred_simpanan' => $pSimpTotal,
                    'pred_grand_kotor' => $pAngKotor + $pSimpTotal,
                    'real_pokok' => $rPokok,
                    'real_jasa' => $rJasa,
                    'real_angsuran_kotor' => $rAngKotor,
                    'real_sukarela' => $rSukarela,
                    'real_wajib' => $rWajib,
                    'real_simpanan' => $rSimpTotal,
                    'real_grand_kotor' => $rAngKotor + $rSimpTotal,
                    'trx_count' => $angW->count() + $simpW->where('jenis_simpanan', 'sukarela')->count(),
                    'capaian_persen' => ($pAngKotor + $pSukarela) > 0 ? round((($rAngKotor + $rSukarela) / ($pAngKotor + $pSukarela)) * 100, 1) : 0,
                ];
            }

            return [
                'title' => 'Breakdown Mingguan pada Bulan Terpilih (Minggu 1 s/d Minggu 4)',
                'labels' => $labels,
                'pred_kotor' => $predKotorArr,
                'real_kotor' => $realKotorArr,
                'pred_jasa' => $predJasaArr,
                'real_jasa' => $realJasaArr,
                'pred_sukarela' => $predSukarelaArr,
                'real_sukarela' => $realSukarelaArr,
                'rows' => $rows,
            ];
        }

        // Mingguan or Custom Range
        $totalDays = max(1, (int) round($startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay())) + 1);
        if ($totalDays <= 14) {
            $cursor = $startDate->copy();
            $dailyFactor = (0.25 / max(1, $totalDays));
            while ($cursor->lte($endDate)) {
                $dStart = $cursor->copy()->startOfDay();
                $dEnd = $cursor->copy()->endOfDay();

                $angD = $angsurans->filter(fn($a) => Carbon::parse($a->waktu_bayar)->between($dStart, $dEnd));
                $simpD = $simpanans->filter(fn($s) => Carbon::parse($s->waktu_transaksi)->between($dStart, $dEnd));

                $pPokok = round($monthlyPredPokok * $dailyFactor);
                $pJasa = round($monthlyPredJasa * $dailyFactor);
                $pAngKotor = $pPokok + $pJasa;
                $pSukarela = round($monthlyPredSukarela * $dailyFactor);
                $pWajib = round($monthlyPredWajib * $dailyFactor);
                $pSimpTotal = $pSukarela + $pWajib;

                $rPokok = round($angD->sum('pokok_angsuran'));
                $rJasa = round($angD->sum('bunga_jasa'));
                $rAngKotor = round($angD->sum('jumlah_bayar'));
                $rSukarela = round($simpD->where('jenis_simpanan', 'sukarela')->sum('jumlah'));
                $rWajib = round($simpD->whereIn('jenis_simpanan', ['wajib', 'pokok'])->sum('jumlah'));
                $rSimpTotal = $rSukarela + $rWajib;

                $lbl = $cursor->translatedFormat('d M');
                $labels[] = $lbl;
                $predKotorArr[] = $pAngKotor;
                $realKotorArr[] = $rAngKotor;
                $predJasaArr[] = $pJasa;
                $realJasaArr[] = $rJasa;
                $predSukarelaArr[] = $pSukarela;
                $realSukarelaArr[] = $rSukarela;

                $rows[] = [
                    'label' => $cursor->translatedFormat('l, d F Y'),
                    'short_label' => $lbl,
                    'pred_pokok' => $pPokok,
                    'pred_jasa' => $pJasa,
                    'pred_angsuran_kotor' => $pAngKotor,
                    'pred_sukarela' => $pSukarela,
                    'pred_wajib' => $pWajib,
                    'pred_simpanan' => $pSimpTotal,
                    'pred_grand_kotor' => $pAngKotor + $pSimpTotal,
                    'real_pokok' => $rPokok,
                    'real_jasa' => $rJasa,
                    'real_angsuran_kotor' => $rAngKotor,
                    'real_sukarela' => $rSukarela,
                    'real_wajib' => $rWajib,
                    'real_simpanan' => $rSimpTotal,
                    'real_grand_kotor' => $rAngKotor + $rSimpTotal,
                    'trx_count' => $angD->count() + $simpD->where('jenis_simpanan', 'sukarela')->count(),
                    'capaian_persen' => ($pAngKotor + $pSukarela) > 0 ? round((($rAngKotor + $rSukarela) / ($pAngKotor + $pSukarela)) * 100, 1) : 0,
                ];

                $cursor->addDay();
            }

            return [
                'title' => 'Rincian Harian pada Periode Terpilih',
                'labels' => $labels,
                'pred_kotor' => $predKotorArr,
                'real_kotor' => $realKotorArr,
                'pred_jasa' => $predJasaArr,
                'real_jasa' => $realJasaArr,
                'pred_sukarela' => $predSukarelaArr,
                'real_sukarela' => $realSukarelaArr,
                'rows' => $rows,
            ];
        }

        // Custom range > 14 days: group by month
        $cursor = $startDate->copy()->startOfMonth();
        while ($cursor->lte($endDate)) {
            $mStart = $cursor->copy()->startOfMonth()->max($startDate)->startOfDay();
            $mEnd = $cursor->copy()->endOfMonth()->min($endDate)->endOfDay();
            $daysInChunk = max(1, (int) round($mStart->copy()->startOfDay()->diffInDays($mEnd->copy()->startOfDay())) + 1);
            $chunkFactor = min(1.0, $daysInChunk / $cursor->daysInMonth);

            $angM = $angsurans->filter(fn($a) => Carbon::parse($a->waktu_bayar)->between($mStart, $mEnd));
            $simpM = $simpanans->filter(fn($s) => Carbon::parse($s->waktu_transaksi)->between($mStart, $mEnd));

            $pPokok = round($monthlyPredPokok * $chunkFactor);
            $pJasa = round($monthlyPredJasa * $chunkFactor);
            $pAngKotor = $pPokok + $pJasa;
            $pSukarela = round($monthlyPredSukarela * $chunkFactor);
            $pWajib = round($monthlyPredWajib * $chunkFactor);
            $pSimpTotal = $pSukarela + $pWajib;

            $rPokok = round($angM->sum('pokok_angsuran'));
            $rJasa = round($angM->sum('bunga_jasa'));
            $rAngKotor = round($angM->sum('jumlah_bayar'));
            $rSukarela = round($simpM->where('jenis_simpanan', 'sukarela')->sum('jumlah'));
            $rWajib = round($simpM->whereIn('jenis_simpanan', ['wajib', 'pokok'])->sum('jumlah'));
            $rSimpTotal = $rSukarela + $rWajib;

            $lbl = $cursor->translatedFormat('M Y');
            $labels[] = $lbl;
            $predKotorArr[] = $pAngKotor;
            $realKotorArr[] = $rAngKotor;
            $predJasaArr[] = $pJasa;
            $realJasaArr[] = $rJasa;
            $predSukarelaArr[] = $pSukarela;
            $realSukarelaArr[] = $rSukarela;

            $rows[] = [
                'label' => $mStart->translatedFormat('d M Y') . ' - ' . $mEnd->translatedFormat('d M Y'),
                'short_label' => $lbl,
                'pred_pokok' => $pPokok,
                'pred_jasa' => $pJasa,
                'pred_angsuran_kotor' => $pAngKotor,
                'pred_sukarela' => $pSukarela,
                'pred_wajib' => $pWajib,
                'pred_simpanan' => $pSimpTotal,
                'pred_grand_kotor' => $pAngKotor + $pSimpTotal,
                'real_pokok' => $rPokok,
                'real_jasa' => $rJasa,
                'real_angsuran_kotor' => $rAngKotor,
                'real_sukarela' => $rSukarela,
                'real_wajib' => $rWajib,
                'real_simpanan' => $rSimpTotal,
                'real_grand_kotor' => $rAngKotor + $rSimpTotal,
                'trx_count' => $angM->count() + $simpM->where('jenis_simpanan', 'sukarela')->count(),
                'capaian_persen' => ($pAngKotor + $pSukarela) > 0 ? round((($rAngKotor + $rSukarela) / ($pAngKotor + $pSukarela)) * 100, 1) : 0,
            ];

            $cursor->addMonth();
        }

        return [
            'title' => 'Rincian Bulanan pada Rentang Tanggal Custom',
            'labels' => $labels,
            'pred_kotor' => $predKotorArr,
            'real_kotor' => $realKotorArr,
            'pred_jasa' => $predJasaArr,
            'real_jasa' => $realJasaArr,
            'pred_sukarela' => $predSukarelaArr,
            'real_sukarela' => $realSukarelaArr,
            'rows' => $rows,
        ];
    }

    /**
     * Simulate 6 months forward cashflow & loan payoff schedule + Tabungan Sukarela
     */
    private function buildForward6MonthsProjection(
        $gurus,
        int $baseYear,
        int $baseMonth,
        string $predictionMode,
        float $monthlySukarelaEst,
        float $monthlyWajibEst
    ): array {
        $activeLoansSim = [];
        foreach ($gurus as $guru) {
            $pinjaman = $guru->pinjamans
                ->where('status', 'berjalan')
                ->filter(fn($p) => $p->topupPinjaman === null)
                ->last();

            if (!$pinjaman) {
                continue;
            }

            $sisaPokok = max(0, $pinjaman->jumlah_pinjam - $pinjaman->angsurans->sum('pokok_angsuran'));
            if ($sisaPokok <= 0) {
                continue;
            }

            $last3 = $guru->pinjamans->flatMap->angsurans->sortByDesc('waktu_bayar')->take(3)->values();
            $kontrakPokok = round($pinjaman->jumlah_pinjam / max(1, $pinjaman->lama_angsuran));
            $kontrakJasa = round($pinjaman->hitungTotalJasaPerBulan());

            if ($predictionMode === 'kontrak_ideal' || $last3->isEmpty()) {
                $predPokok = $kontrakPokok;
                $predJasa = $kontrakJasa;
            } else {
                $avgP = round($last3->avg('pokok_angsuran'));
                $avgJ = round($last3->avg('bunga_jasa'));
                $predPokok = $avgP > 0 ? $avgP : $kontrakPokok;
                $predJasa = $avgJ > 0 ? $avgJ : $kontrakJasa;
            }

            $activeLoansSim[] = [
                'nama' => $guru->nama_anggota,
                'sisa_pokok' => $sisaPokok,
                'monthly_pokok' => max(100000, $predPokok),
                'monthly_jasa' => $predJasa,
            ];
        }

        $cursorDate = Carbon::createFromDate($baseYear, $baseMonth, 1);
        $projections = [];

        for ($i = 1; $i <= 6; $i++) {
            $monthPokok = 0;
            $monthJasa = 0;
            $activeCount = 0;
            $lunasNames = [];

            foreach ($activeLoansSim as &$sim) {
                if ($sim['sisa_pokok'] <= 0) {
                    continue;
                }

                $activeCount++;
                $payPokok = min($sim['sisa_pokok'], $sim['monthly_pokok']);
                $payJasa = $sim['monthly_jasa'];

                $monthPokok += $payPokok;
                $monthJasa += $payJasa;

                $sim['sisa_pokok'] -= $payPokok;
                if ($sim['sisa_pokok'] <= 0) {
                    $lunasNames[] = $sim['nama'];
                }
            }
            unset($sim);

            $projections[] = [
                'step' => $i,
                'bulan_label' => $cursorDate->translatedFormat('F Y'),
                'short_label' => $cursorDate->translatedFormat('M Y'),
                'peminjam_aktif' => $activeCount,
                'pred_pokok' => round($monthPokok),
                'pred_jasa' => round($monthJasa),
                'pred_angsuran_kotor' => round($monthPokok + $monthJasa),
                'pred_sukarela' => round($monthlySukarelaEst),
                'pred_wajib' => round($monthlyWajibEst),
                'pred_simpanan' => round($monthlySukarelaEst + $monthlyWajibEst),
                'pred_grand_total' => round($monthPokok + $monthJasa + $monthlySukarelaEst + $monthlyWajibEst),
                'akan_lunas_count' => count($lunasNames),
                'akan_lunas_names' => $lunasNames,
            ];

            $cursorDate->addMonth();
        }

        return $projections;
    }
}
