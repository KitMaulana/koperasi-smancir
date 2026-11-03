<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DanaTransit;

class DanaTransitController extends Controller
{
    public function index(Request $request)
    {
        DanaTransit::ensureSpecialFundAccounts();

        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'semua');
        $statusHitung = $request->input('status_hitung', 'semua');
        $accountFilter = $request->input('account_id', 'semua');
        $fundYear = $request->filled('fund_year') && $request->input('fund_year') !== 'semua'
            ? (int) $request->input('fund_year')
            : null;
        $search = $request->input('search');
        $periode = $request->input('periode', 'semua');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Resolve dates based on selected quick period
        if ($periode === 'hari_ini') {
            $startDate = now()->startOfDay()->toDateTimeString();
            $endDate = now()->endOfDay()->toDateTimeString();
        } elseif ($periode === 'minggu_ini') {
            $startDate = now()->startOfWeek()->toDateTimeString();
            $endDate = now()->endOfWeek()->toDateTimeString();
        } elseif ($periode === 'bulan_ini') {
            $startDate = now()->startOfMonth()->toDateTimeString();
            $endDate = now()->endOfMonth()->toDateTimeString();
        } elseif ($periode === 'tahun_ini') {
            $startDate = now()->startOfYear()->toDateTimeString();
            $endDate = now()->endOfYear()->toDateTimeString();
        } elseif ($periode === 'custom') {
            if ($startDate) {
                $startDate = \Carbon\Carbon::parse($startDate)->startOfDay()->toDateTimeString();
            }
            if ($endDate) {
                $endDate = \Carbon\Carbon::parse($endDate)->endOfDay()->toDateTimeString();
            }
        } else {
            $startDate = null;
            $endDate = null;
        }

        $specialFundCodes = array_keys(DanaTransit::SPECIAL_FUND_ACCOUNTS);
        $specialFundNames = array_column(DanaTransit::SPECIAL_FUND_ACCOUNTS, 'name');
        $specialFundAccountIds = \App\Models\AccountingAccount::whereIn('name', $specialFundNames)
            ->orWhereIn('code', $specialFundCodes)
            ->pluck('id')
            ->toArray();

        $applyCommonFilters = function ($q) use ($statusHitung, $accountFilter, $specialFundAccountIds, $search, $startDate, $endDate) {
            if ($statusHitung === 'dihitung' || $statusHitung === 'none') {
                $q->where('exclude_mode', 'none');
            } elseif ($statusHitung === 'alokasi_dana') {
                $q->where(function ($sq) {
                    $sq->where('exclude_mode', 'alokasi_dana')
                       ->orWhereIn('sumber', ['alokasi_awal', 'alokasi_shu']);
                });
            } elseif ($statusHitung === 'diabaikan' || $statusHitung === 'all') {
                $q->where('exclude_mode', 'all');
            } elseif ($statusHitung === 'dashboard') {
                $q->where('exclude_mode', 'dashboard');
            } elseif ($statusHitung === 'journal') {
                $q->where('exclude_mode', 'journal');
            }

            if ($accountFilter === 'pos_dana_khusus') {
                $q->whereIn('accounting_account_id', $specialFundAccountIds);
            } elseif (is_numeric($accountFilter)) {
                $q->where('accounting_account_id', (int) $accountFilter);
            }

            if ($search) {
                $q->where('keterangan', 'like', '%' . $search . '%');
            }

            if ($startDate) {
                $q->where('waktu_transaksi', '>=', $startDate);
            }
            if ($endDate) {
                $q->where('waktu_transaksi', '<=', $endDate);
            }
        };

        $query = DanaTransit::with('account');
        if ($filter && $filter !== 'semua') {
            $query->where('jenis', $filter);
        }
        $applyCommonFilters($query);

        $transaksis = $query->orderBy('waktu_transaksi', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->appends($request->query());

        // Totals query for physical cash circulation
        $totalsQuery = DanaTransit::query();
        $applyCommonFilters($totalsQuery);

        // Total Kas Masuk Fisik (tidak menghitung alokasi_dana non-kas agar kas fisik tidak ganda)
        $totalMasuk = (clone $totalsQuery)
            ->where('jenis', 'masuk')
            ->whereNotIn('exclude_mode', ['all', 'alokasi_dana'])
            ->whereNotIn('sumber', ['alokasi_awal', 'alokasi_shu', 'penyesuaian_akhir'])
            ->where('exclude_calculation', false)
            ->sum('jumlah');

        // Total Alokasi Pencatatan Non-Kas (di dalam kas)
        $totalAlokasiNonKas = (clone $totalsQuery)
            ->where('jenis', 'masuk')
            ->where('exclude_mode', '!=', 'all')
            ->where('exclude_calculation', false)
            ->where(function ($sq) {
                $sq->where('exclude_mode', 'alokasi_dana')
                   ->orWhereIn('sumber', ['alokasi_awal', 'alokasi_shu', 'penyesuaian_akhir']);
            })
            ->sum('jumlah');

        // Total Kas Keluar Fisik (tidak menghitung penggunaan historis yang berstatus alokasi_dana)
        $totalKeluar = (clone $totalsQuery)
            ->where('jenis', 'keluar')
            ->whereNotIn('exclude_mode', ['all', 'alokasi_dana'])
            ->where('exclude_calculation', false)
            ->sum('jumlah');

        // Jika user sedang memfilter khusus 1 Pos Dana (misal Dana Pendidikan) atau Semua Pos Dana Khusus,
        // tampilkan juga saldo bersih akun dana tersebut (Termasuk Alokasi Awal + Alokasi SHU - Penggunaan)
        $selectedAccountObj = is_numeric($accountFilter) ? \App\Models\AccountingAccount::find((int) $accountFilter) : null;
        $selectedAccountStats = null;
        if ($selectedAccountObj || $accountFilter === 'pos_dana_khusus') {
            $awalSelected = (clone $totalsQuery)
                ->where('jenis', 'masuk')
                ->where('exclude_mode', '!=', 'all')
                ->where('sumber', 'alokasi_awal')
                ->sum('jumlah');
            $penambahanSelected = (clone $totalsQuery)
                ->where('jenis', 'masuk')
                ->where('exclude_mode', '!=', 'all')
                ->whereNotIn('sumber', ['alokasi_awal', 'penyesuaian_akhir'])
                ->sum('jumlah');
            $penyesuaianSelected = (clone $totalsQuery)
                ->where('jenis', 'masuk')
                ->where('exclude_mode', '!=', 'all')
                ->where('sumber', 'penyesuaian_akhir')
                ->sum('jumlah');
            $penggunaanSelected = (clone $totalsQuery)
                ->where('jenis', 'keluar')
                ->where('exclude_mode', '!=', 'all')
                ->where('exclude_calculation', false)
                ->sum('jumlah');
            $selectedAccountStats = [
                'name' => $selectedAccountObj ? ($selectedAccountObj->code . ' - ' . $selectedAccountObj->name) : 'Seluruh Pos Dana Khusus (8 Dana SHU & Cadangan)',
                'saldo_awal' => round($awalSelected),
                'alokasi_shu' => round($penambahanSelected),
                'penggunaan' => round($penggunaanSelected),
                'saldo_akhir' => round($awalSelected + $penambahanSelected + $penyesuaianSelected - $penggunaanSelected),
            ];
        }

        // Saldo Kas Transit Sirkulasi Keseluruhan (Global Cash Pool)
        $globalCashMasuk = DanaTransit::where('jenis', 'masuk')
            ->whereNotIn('exclude_mode', ['all', 'alokasi_dana'])
            ->whereNotIn('sumber', ['alokasi_awal', 'alokasi_shu', 'penyesuaian_akhir'])
            ->where('exclude_calculation', false)
            ->sum('jumlah');
        $globalCashKeluar = DanaTransit::where('jenis', 'keluar')
            ->whereNotIn('exclude_mode', ['all', 'alokasi_dana'])
            ->where('exclude_calculation', false)
            ->sum('jumlah');
        $saldoTransit = ($accountFilter === 'semua') ? ($totalMasuk - $totalKeluar) : ($globalCashMasuk - $globalCashKeluar);

        // Ringkasan 8 Pos Dana Khusus (Laporan Penjelasan Neraca di Dalam Kas)
        $specialFundSummary = DanaTransit::getSpecialFundSummary($fundYear);
        $totalDanaKhususDiKas = $specialFundSummary['totals']['saldo_akhir'];
        $kasOperasionalBebas = $saldoTransit - $totalDanaKhususDiKas;

        $accounts = \App\Models\AccountingAccount::where('code', '!=', DanaTransit::CONTRA_ALLOCATION_ACCOUNT['code'])
            ->orderBy('code', 'asc')
            ->get();

        $specialFundAccounts = \App\Models\AccountingAccount::whereIn('id', $specialFundAccountIds)
            ->orderBy('code', 'asc')
            ->get();

        return view('dana-transit.index', compact(
            'transaksis',
            'perPage',
            'filter',
            'statusHitung',
            'accountFilter',
            'fundYear',
            'search',
            'totalMasuk',
            'totalAlokasiNonKas',
            'totalKeluar',
            'saldoTransit',
            'totalDanaKhususDiKas',
            'kasOperasionalBebas',
            'specialFundSummary',
            'selectedAccountObj',
            'selectedAccountStats',
            'accounts',
            'specialFundAccounts'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:500',
            'waktu_transaksi' => 'required|date',
            'accounting_account_id' => 'required|exists:accounting_accounts,id',
            'kategori_pencatatan' => 'nullable|in:sirkulasi_kas,alokasi_awal,alokasi_shu,penggunaan_dana',
            'exclude_mode' => 'nullable|in:none,dashboard,all,journal,alokasi_dana',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $kategori = $request->input('kategori_pencatatan', 'sirkulasi_kas');
        $jenis = $request->jenis;
        $sumber = 'manual';
        $excludeMode = $request->input('exclude_mode', 'none');

        if ($kategori === 'alokasi_awal') {
            $jenis = 'masuk';
            $sumber = 'alokasi_awal';
            if ($excludeMode === 'none') {
                $excludeMode = 'alokasi_dana';
            }
        } elseif ($kategori === 'alokasi_shu') {
            $jenis = 'masuk';
            $sumber = 'alokasi_shu';
            if ($excludeMode === 'none') {
                $excludeMode = 'alokasi_dana';
            }
        } elseif ($kategori === 'penggunaan_dana') {
            $jenis = 'keluar';
            $sumber = 'penggunaan_dana';
        } elseif ($excludeMode === 'alokasi_dana') {
            $sumber = 'alokasi_shu';
        }

        $excludeCalculation = ($excludeMode === 'all') ? true : false;

        $danaTransit = DanaTransit::create([
            'jenis' => $jenis,
            'jumlah' => $request->jumlah,
            'keterangan' => $request->keterangan,
            'sumber' => $sumber,
            'accounting_account_id' => $request->accounting_account_id,
            'waktu_transaksi' => $request->waktu_transaksi,
            'exclude_calculation' => $excludeCalculation,
            'exclude_mode' => $excludeMode,
        ]);

        $this->syncJournal($danaTransit);

        $msg = 'Transaksi dana transit berhasil disimpan dan dicatat di jurnal umum!';
        if (in_array($sumber, ['alokasi_awal', 'alokasi_shu'], true)) {
            $msg = 'Alokasi Pos Dana Khusus berhasil dicatat di dalam Kas (tanpa menggandakan saldo Kas Masuk fisik)!';
        } elseif ($sumber === 'penggunaan_dana') {
            $msg = 'Penggunaan Pos Dana Khusus berhasil dicatat (mengurangi saldo Pos Dana & Kas)!';
        }

        return back()->with('success', $msg);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:0.01',
            'keterangan' => 'required|string|max:500',
            'waktu_transaksi' => 'required|date',
            'accounting_account_id' => 'required|exists:accounting_accounts,id',
            'kategori_pencatatan' => 'nullable|in:sirkulasi_kas,alokasi_awal,alokasi_shu,penggunaan_dana',
            'exclude_mode' => 'nullable|in:none,dashboard,all,journal,alokasi_dana',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $transaksi = DanaTransit::findOrFail($id);

        \DB::transaction(function () use ($transaksi, $request) {
            $excludeMode = $request->input('exclude_mode', 'none');
            $excludeCalculation = ($excludeMode === 'all') ? true : false;
            $jenis = $request->jenis;
            $sumber = $transaksi->sumber;

            if ($request->filled('kategori_pencatatan') && in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana'], true)) {
                $kat = $request->input('kategori_pencatatan');
                if ($kat === 'alokasi_awal') {
                    $jenis = 'masuk';
                    $sumber = 'alokasi_awal';
                    if ($excludeMode === 'none') $excludeMode = 'alokasi_dana';
                } elseif ($kat === 'alokasi_shu') {
                    $jenis = 'masuk';
                    $sumber = 'alokasi_shu';
                    if ($excludeMode === 'none') $excludeMode = 'alokasi_dana';
                } elseif ($kat === 'penggunaan_dana') {
                    $jenis = 'keluar';
                    $sumber = 'penggunaan_dana';
                    if ($excludeMode === 'alokasi_dana') $excludeMode = 'none';
                } else {
                    $sumber = 'manual';
                    if ($excludeMode === 'alokasi_dana') $excludeMode = 'none';
                }
            }

            $transaksi->update([
                'jenis' => $jenis,
                'jumlah' => $request->jumlah,
                'sumber' => $sumber,
                'keterangan' => $request->keterangan,
                'accounting_account_id' => $request->accounting_account_id,
                'waktu_transaksi' => $request->waktu_transaksi,
                'exclude_calculation' => $excludeCalculation,
                'exclude_mode' => $excludeMode,
            ]);

            $this->syncJournal($transaksi);
        });

        return back()->with('success', 'Transaksi dana transit berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $transaksi = DanaTransit::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
            return back()->with('error', 'Hapus gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($transaksi) {
            $accountingService = app(\App\Services\AccountingService::class);
            if (in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana'], true)) {
                $accountingService->deleteJournal('DanaTransit', $transaksi->id);
            } elseif ($transaksi->sumber === 'pinjaman') {
                $accountingService->deleteJournal('Pinjaman', $transaksi->referensi_id);
            } elseif ($transaksi->sumber === 'angsuran') {
                $accountingService->deleteJournal('Angsuran', $transaksi->referensi_id);
            } elseif ($transaksi->sumber === 'simpanan') {
                $accountingService->deleteJournal('Simpanan', $transaksi->referensi_id);
            }
            $transaksi->delete();
        });

        return back()->with('success', 'Transaksi dana transit berhasil dihapus!');
    }

    public function toggleCalculation(Request $request, $id)
    {
        $transaksi = DanaTransit::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
            return back()->with('error', 'Gagal mengubah status: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($transaksi, $request) {
            if ($request->has('exclude_mode')) {
                $newExcludeMode = $request->input('exclude_mode');
                if (!in_array($newExcludeMode, ['none', 'dashboard', 'all', 'journal', 'alokasi_dana'])) {
                    $newExcludeMode = 'none';
                }
            } else {
                $isCurrentlyExcluded = ($transaksi->exclude_mode !== 'none');
                $newExcludeMode = $isCurrentlyExcluded ? 'none' : 'all';
            }
            
            $excludeCalculation = ($newExcludeMode === 'all') ? true : false;

            $transaksi->update([
                'exclude_calculation' => $excludeCalculation,
                'exclude_mode' => $newExcludeMode,
            ]);

            $this->syncJournal($transaksi);
        });

        return back()->with('success', "Status perhitungan transaksi berhasil diperbarui!");
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:dana_transits,id',
            'bulk_action' => 'required|in:delete,exclude,include,none,dashboard,all,journal',
        ]);

        $ids = $request->ids;
        $action = $request->bulk_action;

        $closedPeriodsCount = 0;
        $validTransactions = [];

        foreach ($ids as $id) {
            $transaksi = DanaTransit::findOrFail($id);
            if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
                $closedPeriodsCount++;
            } else {
                $validTransactions[] = $transaksi;
            }
        }

        if (count($validTransactions) === 0) {
            return back()->with('error', "Gagal melakukan aksi massal: Semua transaksi yang dipilih berada pada periode akuntansi yang sudah ditutup.");
        }

        $accountingService = app(\App\Services\AccountingService::class);
        $successCount = 0;

        \DB::transaction(function () use ($validTransactions, $action, $accountingService, &$successCount) {
            foreach ($validTransactions as $transaksi) {
                if ($action === 'delete') {
                    if (in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana'], true)) {
                        $accountingService->deleteJournal('DanaTransit', $transaksi->id);
                    } elseif ($transaksi->sumber === 'pinjaman') {
                        $accountingService->deleteJournal('Pinjaman', $transaksi->referensi_id);
                    } elseif ($transaksi->sumber === 'angsuran') {
                        $accountingService->deleteJournal('Angsuran', $transaksi->referensi_id);
                    } elseif ($transaksi->sumber === 'simpanan') {
                        $accountingService->deleteJournal('Simpanan', $transaksi->referensi_id);
                    }
                    $transaksi->delete();
                    $successCount++;
                } else {
                    $targetMode = null;
                    if ($action === 'none' || $action === 'include') {
                        $targetMode = 'none';
                    } elseif ($action === 'dashboard') {
                        $targetMode = 'dashboard';
                    } elseif ($action === 'journal') {
                        $targetMode = 'journal';
                    } elseif ($action === 'all' || $action === 'exclude') {
                        $targetMode = 'all';
                    }

                    if ($targetMode && $transaksi->exclude_mode !== $targetMode) {
                        $excludeCalculation = ($targetMode === 'all') ? true : false;
                        $transaksi->update([
                            'exclude_calculation' => $excludeCalculation,
                            'exclude_mode' => $targetMode
                        ]);
                        $this->syncJournal($transaksi);
                        $successCount++;
                    }
                }
            }
        });

        $actionText = '';
        if ($action === 'delete') {
            $actionText = 'dihapus';
        } elseif ($action === 'exclude' || $action === 'all') {
            $actionText = 'diabaikan dari dashboard & semua laporan keuangan';
        } elseif ($action === 'dashboard') {
            $actionText = 'diabaikan dari dashboard saja';
        } elseif ($action === 'journal') {
            $actionText = 'muncul di dashboard saja (tanpa jurnal)';
        } elseif ($action === 'include' || $action === 'none') {
            $actionText = 'dimasukkan kembali ke perhitungan saldo';
        }

        $message = "Berhasil memproses $successCount transaksi (aksi: $actionText).";
        if ($closedPeriodsCount > 0) {
            $message .= " ($closedPeriodsCount transaksi dilewati karena periode akuntansi ditutup.)";
        }

        return back()->with('success', $message);
    }

    private function syncJournal(DanaTransit $transaksi)
    {
        $accountingService = app(\App\Services\AccountingService::class);

        // 1. Delete existing journal entries based on transit source
        if (in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana'], true)) {
            $accountingService->deleteJournal('DanaTransit', $transaksi->id);
        } elseif ($transaksi->sumber === 'pinjaman') {
            $accountingService->deleteJournal('Pinjaman', $transaksi->referensi_id);
        } elseif ($transaksi->sumber === 'angsuran') {
            $accountingService->deleteJournal('Angsuran', $transaksi->referensi_id);
        } elseif ($transaksi->sumber === 'simpanan') {
            $accountingService->deleteJournal('Simpanan', $transaksi->referensi_id);
        }

        // 2. Re-record journal if exclude_mode is not 'all' or 'journal'
        if ($transaksi->exclude_mode !== 'all' && $transaksi->exclude_mode !== 'journal' && !$transaksi->exclude_calculation) {
            if (in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana'], true)) {
                $accountingService->recordDanaTransitManual($transaksi);
            } elseif ($transaksi->sumber === 'pinjaman') {
                $pinjaman = \App\Models\Pinjaman::find($transaksi->referensi_id);
                if ($pinjaman) {
                    if ($pinjaman->isTopup()) {
                        $accountingService->recordPinjamanTopup($pinjaman, $pinjaman->dana_cair, $pinjaman->sisa_pokok_lama);
                    } else {
                        $accountingService->recordPinjaman($pinjaman);
                    }
                }
            } elseif ($transaksi->sumber === 'angsuran') {
                $angsuran = \App\Models\Angsuran::find($transaksi->referensi_id);
                if ($angsuran) {
                    $accountingService->recordAngsuran($angsuran);
                }
            } elseif ($transaksi->sumber === 'simpanan') {
                $simpanan = \App\Models\Simpanan::find($transaksi->referensi_id);
                if ($simpanan) {
                    $accountingService->recordSimpanan($simpanan);
                }
            }
        }
    }
}
