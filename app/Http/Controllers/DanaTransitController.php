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

        // Tab daftar: "kas" = transaksi kas (buku kas), "alokasi" = pencatatan Alokasi Pos Dana (non-kas).
        $tab = $request->input('tab') === 'alokasi' || $statusHitung === 'alokasi_dana' ? 'alokasi' : 'kas';

        $query = DanaTransit::with('account');
        if ($filter && $filter !== 'semua') {
            $query->where('jenis', $filter);
        }
        $applyCommonFilters($query);

        $tabCounts = [
            'kas' => (clone $query)->transaksiKas()->count(),
            'alokasi' => (clone $query)->alokasiNonKas()->count(),
        ];
        $tab === 'alokasi' ? $query->alokasiNonKas() : $query->transaksiKas();

        $transaksis = $query->orderBy('waktu_transaksi', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->appends($request->query());

        // Kolom "Saldo" seperti buku kas manual (global, tidak ikut filter).
        $saldoBerjalan = $tab === 'kas' ? DanaTransit::runningBalances($transaksis->getCollection()) : [];

        // Transaksi "Dashboard Saja (Tanpa Jurnal)" membuat Buku Kas berbeda dengan Kas di Neraca.
        $tanpaJurnal = [
            'count' => DanaTransit::where('exclude_mode', 'journal')->count(),
            'masuk' => (float) DanaTransit::kasFisikMasuk()->where('exclude_mode', 'journal')->sum('jumlah'),
            'keluar' => (float) DanaTransit::kasFisikKeluar()->where('exclude_mode', 'journal')->sum('jumlah'),
        ];
        $isSuperAdmin = (bool) $request->user()?->isSuperAdmin();
        $lastOpname = \App\Models\KasOpname::orderByDesc('tanggal')->orderByDesc('id')->first();

        // Totals query for physical cash circulation
        $totalsQuery = DanaTransit::query();
        $applyCommonFilters($totalsQuery);

        // Total Kas Masuk Fisik (tidak menghitung alokasi_dana non-kas agar kas fisik tidak ganda)
        $totalMasuk = (clone $totalsQuery)->kasFisikMasuk()->sum('jumlah');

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
        $totalKeluar = (clone $totalsQuery)->kasFisikKeluar()->sum('jumlah');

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

        // Buku Kas: saldo adalah posisi pada satu tanggal (global, tidak ikut filter pencarian/jenis/akun/status),
        // dihitung sama seperti Kas Utama 1.1.1 di Neraca (Saldo Awal terakhir + mutasi sejak itu).
        //   - Semua periode : saldo setelah seluruh transaksi (s/d hari ini atau transaksi terakhir bila lebih akhir).
        //   - Periode [A, B]: saldo awal periode (sebelum A) dan saldo akhir periode (s/d B).
        $isPeriodFiltered = (bool) ($startDate || $endDate);
        $kasTerkini = DanaTransit::kasBalanceLatest();
        $latestPoint = $kasTerkini['tanggal'];
        $kasAkhir = $endDate ? DanaTransit::kasBalanceAt(\Carbon\Carbon::parse($endDate)) : $kasTerkini;
        $kasAwalPeriode = $startDate ? DanaTransit::kasBalanceBefore(\Carbon\Carbon::parse($startDate)) : null;
        $saldoTransit = $kasAkhir['saldo'];

        // Ringkasan 8 Pos Dana Khusus (Laporan Penjelasan Neraca di Dalam Kas)
        $specialFundSummary = DanaTransit::getSpecialFundSummary($fundYear);
        $totalDanaKhususDiKas = $specialFundSummary['totals']['saldo_akhir'];

        // Kas Bebas memakai saldo kas pada titik waktu yang sama dengan Pos Dana: akhir tahun dana bila dipilih.
        $kasBebasBasis = $fundYear
            ? DanaTransit::kasBalanceAt(\Carbon\Carbon::create($fundYear, 12, 31))
            : $kasAkhir;
        $kasOperasionalBebas = $kasBebasBasis['saldo'] - $totalDanaKhususDiKas;

        // Pintasan Tahun Buku (1 Jan – 31 Des) untuk filter periode.
        $firstTrx = DanaTransit::min('waktu_transaksi');
        $tahunBukuList = $firstTrx
            ? range((int) \Carbon\Carbon::parse($firstTrx)->year, max((int) now()->year, (int) $latestPoint->year))
            : [(int) now()->year];
        $tahunBukuList = array_values(array_filter($tahunBukuList, fn ($y) => $y <= (int) now()->year + 1));

        $accounts = \App\Models\AccountingAccount::where('code', '!=', DanaTransit::CONTRA_ALLOCATION_ACCOUNT['code'])
            ->orderBy('code', 'asc')
            ->get();

        $kasAccountId = $accounts->firstWhere('code', '1.1.1')?->id;
        $opposingAccounts = $accounts->filter(fn ($acc) => $acc->code !== '1.1.1')->values();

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
            'kasAkhir',
            'kasAwalPeriode',
            'isPeriodFiltered',
            'kasBebasBasis',
            'tahunBukuList',
            'tab',
            'tabCounts',
            'saldoBerjalan',
            'tanpaJurnal',
            'isSuperAdmin',
            'lastOpname',
            'totalDanaKhususDiKas',
            'kasOperasionalBebas',
            'specialFundSummary',
            'selectedAccountObj',
            'selectedAccountStats',
            'accounts',
            'opposingAccounts',
            'kasAccountId',
            'specialFundAccounts'
        ) + ['barisTerkunci' => $this->barisTerkunci($transaksis->getCollection())]);
    }

    public function store(Request $request)
    {
        if ($errorResponse = $this->validateTransitInput($request, 1, 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).')) {
            return $errorResponse;
        }
        if ($deny = $this->denyTanpaJurnal($request, $request->input('exclude_mode'), null)) {
            return $deny;
        }

        [$jenis, $sumber, $excludeMode, $excludeCalculation] = $this->resolveKategoriMapping(
            $request->input('kategori_pencatatan', 'sirkulasi_kas'),
            $request->jenis,
            $request->input('exclude_mode', 'none')
        );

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
        if ($errorResponse = $this->validateTransitInput($request, 0.01, 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).')) {
            return $errorResponse;
        }

        $transaksi = DanaTransit::findOrFail($id);
        if ($deny = $this->denyTanpaJurnal($request, $request->input('exclude_mode'), $transaksi->exclude_mode)) {
            return $deny;
        }
        $terkunci = $this->hasExistingSourceRecord($transaksi);
        if ($terkunci && ($deny = $this->denyUbahBarisSumber($request, $transaksi))) {
            return $deny;
        }

        \DB::transaction(function () use ($transaksi, $request, $terkunci) {
            $excludeMode = $request->input('exclude_mode', 'none');
            $excludeCalculation = ($excludeMode === 'all') ? true : false;
            $jenis = $request->jenis;
            $sumber = $transaksi->sumber;

            if ($request->filled('kategori_pencatatan') && in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana'], true)) {
                [$jenis, $sumber, $excludeMode, $excludeCalculation] = $this->resolveKategoriMapping(
                    $request->input('kategori_pencatatan'),
                    $jenis,
                    $excludeMode
                );
            }

            $data = [
                'jenis' => $jenis,
                'jumlah' => $request->jumlah,
                'sumber' => $sumber,
                'keterangan' => $request->keterangan,
                'accounting_account_id' => $request->accounting_account_id,
                'waktu_transaksi' => $request->waktu_transaksi,
                'exclude_calculation' => $excludeCalculation,
                'exclude_mode' => $excludeMode,
            ];
            if ($terkunci) {
                // Jangan tulis ulang: input datetime-local membuang detik dari waktu aslinya.
                unset($data['jenis'], $data['jumlah'], $data['waktu_transaksi']);
            }
            $transaksi->update($data);

            $this->syncJournal($transaksi);
        });

        return back()->with('success', 'Transaksi dana transit berhasil diperbarui!');
    }

    private function validateTransitInput(Request $request, float $minAmount, string $closedMessage): ?\Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:' . $minAmount,
            'keterangan' => 'required|string|max:500',
            'waktu_transaksi' => 'required|date',
            'accounting_account_id' => 'required|exists:accounting_accounts,id',
            'kategori_pencatatan' => 'nullable|in:sirkulasi_kas,alokasi_awal,alokasi_shu,penggunaan_dana',
            'exclude_mode' => 'nullable|in:none,dashboard,all,journal,alokasi_dana',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->withInput()->with('error', $closedMessage);
        }

        $selectedAccount = \App\Models\AccountingAccount::find($request->accounting_account_id);
        if ($selectedAccount && $selectedAccount->code === '1.1.1') {
            return back()->withInput()->with(
                'error',
                'Gagal: Akun 1.1.1 (Kas Utama) tidak dapat dipilih sebagai Lawan Akun karena sisi Kas Utama sudah dicatat otomatis oleh sistem. Untuk input Saldo Awal Kas Fisik, pilih 3.1.3 - Modal Awal Tahun sebagai Lawan Akun.'
            );
        }

        if ($selectedAccount && $selectedAccount->code === DanaTransit::CONTRA_ALLOCATION_ACCOUNT['code']) {
            return back()->withInput()->with(
                'error',
                'Gagal: Akun 3.1.5 (Alokasi Pembagian SHU) dikelola otomatis untuk alokasi Pos Dana Khusus dan tidak dapat dipilih manual.'
            );
        }

        return null;
    }

    /**
     * "Dashboard Saja (Tanpa Jurnal)" membuat Buku Kas berbeda dengan Kas di Neraca, jadi hanya Super Admin yang boleh
     * MENETAPKANNYA. Baris yang sudah berstatus Tanpa Jurnal tetap boleh diedit pengguna lain tanpa mengubah statusnya.
     */
    private function denyTanpaJurnal(Request $request, ?string $newMode, ?string $currentMode): ?\Illuminate\Http\RedirectResponse
    {
        if ($newMode !== 'journal' || $currentMode === 'journal' || $request->user()?->isSuperAdmin()) {
            return null;
        }

        return back()->withInput()->with(
            'error',
            'Status "Dashboard Saja (Tanpa Jurnal)" hanya dapat dipilih oleh Super Admin. Transaksi tanpa jurnal tidak tercatat di Buku Besar sehingga saldo Buku Kas akan berbeda dengan Kas Utama di Neraca.'
        );
    }

    /**
     * Baris yang berasal dari Angsuran / Pinjaman / Simpanan: jurnalnya dibuat dari data asal, bukan dari baris kas.
     * Mengubah tanggal, nominal, atau jenisnya di Buku Kas membuat Buku Kas berbeda dengan jurnal & Neraca.
     */
    private function denyUbahBarisSumber(Request $request, DanaTransit $transaksi): ?\Illuminate\Http\RedirectResponse
    {
        $menit = fn ($waktu) => \Carbon\Carbon::parse($waktu)->format('Y-m-d H:i');

        $berubah = array_keys(array_filter([
            'tanggal' => $menit($request->waktu_transaksi) !== $menit($transaksi->waktu_transaksi),
            'nominal' => abs((float) $request->jumlah - (float) $transaksi->jumlah) >= 0.01,
            'jenis' => $request->jenis !== $transaksi->jenis,
        ]));

        if (!$berubah) {
            return null;
        }

        return back()->withInput()->with(
            'error',
            'Perubahan ditolak: ' . implode(', ', $berubah) . ' transaksi ini berasal dari data ' . ucfirst($transaksi->sumber)
            . '. Ubah lewat menu ' . self::MENU_SUMBER[$transaksi->sumber] . ' agar Buku Kas, jurnal, dan Neraca tetap sama.'
        );
    }

    private function resolveKategoriMapping(string $kategori, string $jenis, string $excludeMode): array
    {
        $sumber = 'manual';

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
            if ($excludeMode === 'alokasi_dana') {
                $excludeMode = 'none';
            }
        } elseif ($excludeMode === 'alokasi_dana') {
            // Backward compatibility when exclude_mode=alokasi_dana is picked directly
            $sumber = 'alokasi_shu';
        }

        $excludeCalculation = ($excludeMode === 'all');

        return [$jenis, $sumber, $excludeMode, $excludeCalculation];
    }

    public function destroy($id)
    {
        $transaksi = DanaTransit::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
            return back()->with('error', 'Hapus gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        if ($this->hasExistingSourceRecord($transaksi)) {
            return back()->with('error', 'Penghapusan ditolak: Transaksi ini terhubung langsung ke data ' . ucfirst($transaksi->sumber) . ' (ID #' . $transaksi->referensi_id . '). Hapus melalui menu Simpanan/Pinjaman agar Neraca Lajur dan Buku Besar Pembantu tetap sinkron.');
        }

        \DB::transaction(function () use ($transaksi) {
            $this->deleteTransitAndJournal($transaksi);
        });

        return back()->with('success', 'Transaksi dana transit berhasil dihapus!');
    }

    public function toggleCalculation(Request $request, $id)
    {
        $transaksi = DanaTransit::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
            return back()->with('error', 'Gagal mengubah status: Periode akuntansi tersebut sudah ditutup (Closed).');
        }
        if ($deny = $this->denyTanpaJurnal($request, $request->input('exclude_mode'), $transaksi->exclude_mode)) {
            return $deny;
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
        if ($deny = $this->denyTanpaJurnal($request, $action === 'journal' ? 'journal' : null, null)) {
            return $deny;
        }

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

        $successCount = 0;
        $protectedSourceCount = 0;

        \DB::transaction(function () use ($validTransactions, $action, &$successCount, &$protectedSourceCount) {
            foreach ($validTransactions as $transaksi) {
                if ($action === 'delete') {
                    if ($this->hasExistingSourceRecord($transaksi)) {
                        $protectedSourceCount++;
                        continue;
                    }
                    $this->deleteTransitAndJournal($transaksi);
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

        if ($action === 'delete' && $successCount === 0 && $protectedSourceCount > 0) {
            return back()->with('error', "Penghapusan ditolak: $protectedSourceCount transaksi terhubung ke data asal Simpanan/Pinjaman/Angsuran. Hapus dari menu Simpanan/Pinjaman agar Neraca Lajur dan Buku Besar Pembantu tetap sinkron.");
        }

        $message = "Berhasil memproses $successCount transaksi (aksi: $actionText).";
        if ($protectedSourceCount > 0) {
            $message .= " ($protectedSourceCount transaksi sistem dilewati karena data asalnya di Simpanan/Pinjaman masih aktif.)";
        }
        if ($closedPeriodsCount > 0) {
            $message .= " ($closedPeriodsCount transaksi dilewati karena periode akuntansi ditutup.)";
        }

        return back()->with('success', $message);
    }

    /**
     * Cek apakah baris DanaTransit berasal dari Simpanan/Pinjaman/Angsuran yang datanya masih ada.
     */
    /** Menu tempat mengoreksi data asal, per sumber baris. */
    private const MENU_SUMBER = [
        'angsuran' => 'Pinjaman (tombol edit pada riwayat angsuran)',
        'pinjaman' => 'Pinjaman',
        'simpanan' => 'Simpanan Guru',
    ];

    /**
     * Versi sekali-query dari hasExistingSourceRecord() untuk daftar di halaman.
     *
     * @return array<int, string> id baris => menu asal
     */
    private function barisTerkunci(\Illuminate\Support\Collection $rows): array
    {
        $models = [
            'angsuran' => \App\Models\Angsuran::class,
            'pinjaman' => \App\Models\Pinjaman::class,
            'simpanan' => \App\Models\Simpanan::class,
        ];

        $terkunci = [];
        foreach ($models as $sumber => $model) {
            $milikSumber = $rows->where('sumber', $sumber)->whereNotNull('referensi_id');
            if ($milikSumber->isEmpty()) {
                continue;
            }
            $ada = $model::withoutGlobalScopes()->whereIn('id', $milikSumber->pluck('referensi_id'))->pluck('id')->flip();
            foreach ($milikSumber as $row) {
                if ($ada->has($row->referensi_id)) {
                    $terkunci[$row->id] = self::MENU_SUMBER[$sumber];
                }
            }
        }

        return $terkunci;
    }

    private function hasExistingSourceRecord(DanaTransit $transaksi): bool
    {
        if (empty($transaksi->referensi_id)) {
            return false;
        }

        return match ($transaksi->sumber) {
            'pinjaman' => \App\Models\Pinjaman::withoutGlobalScopes()->where('id', $transaksi->referensi_id)->exists(),
            'angsuran' => \App\Models\Angsuran::withoutGlobalScopes()->where('id', $transaksi->referensi_id)->exists(),
            'simpanan' => \App\Models\Simpanan::withoutGlobalScopes()->where('id', $transaksi->referensi_id)->exists(),
            default => false,
        };
    }

    private function deleteTransitAndJournal(DanaTransit $transaksi): void
    {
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
    }

    private function syncJournal(DanaTransit $transaksi)
    {
        app(\App\Services\AccountingService::class)->syncFromTransit($transaksi);
    }
}
