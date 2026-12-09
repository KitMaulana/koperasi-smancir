<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class DanaTransit extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'dana_transits';

    protected $fillable = [
        'jenis',
        'jumlah',
        'keterangan',
        'sumber',
        'referensi_id',
        'accounting_account_id',
        'waktu_transaksi',
        'exclude_calculation',
        'exclude_mode',
    ];

    protected $casts = [
        'exclude_calculation' => 'boolean',
    ];

    /**
     * Daftar Akun Pos Dana Khusus Koperasi (Sesuai Laporan Penjelasan Neraca & SAK Koperasi).
     * Dana secara fisik tetap berada di dalam Kas Utama / Sirkulasi, namun dicatat peruntukannya.
     */
    public const SPECIAL_FUND_ACCOUNTS = [
        '2.2.1' => [
            'name' => 'Dana Jasa Simpanan',
            'type' => 'Kewajiban',
            'normal_balance' => 'kredit',
            'urutan' => 1,
        ],
        '2.2.2' => [
            'name' => 'Dana Jasa Pinjaman',
            'type' => 'Kewajiban',
            'normal_balance' => 'kredit',
            'urutan' => 2,
        ],
        '2.2.3' => [
            'name' => 'Dana Jasa Pengurus',
            'type' => 'Kewajiban',
            'normal_balance' => 'kredit',
            'urutan' => 3,
        ],
        '2.2.4' => [
            'name' => 'Dana Pendidikan',
            'type' => 'Kewajiban',
            'normal_balance' => 'kredit',
            'urutan' => 4,
        ],
        '2.2.5' => [
            'name' => 'Dana Kesejahteraan',
            'type' => 'Kewajiban',
            'normal_balance' => 'kredit',
            'urutan' => 5,
        ],
        '2.2.6' => [
            'name' => 'Dana Sosial',
            'type' => 'Kewajiban',
            'normal_balance' => 'kredit',
            'urutan' => 6,
        ],
        '2.2.7' => [
            'name' => 'Dana Pembangunan',
            'type' => 'Kewajiban',
            'normal_balance' => 'kredit',
            'urutan' => 7,
        ],
        '3.1.4' => [
            'name' => 'Dana Cadangan',
            'type' => 'Ekuitas',
            'normal_balance' => 'kredit',
            'urutan' => 8,
        ],
    ];

    /**
     * Akun penyeimbang Ekuitas untuk pencatatan alokasi dana khusus di dalam kas (non-cash earmarking).
     */
    public const CONTRA_ALLOCATION_ACCOUNT = [
        'code' => '3.1.5',
        'name' => 'Alokasi Pembagian SHU (Cadangan Dana)',
        'type' => 'Ekuitas',
        'normal_balance' => 'debit',
    ];

    /**
     * Data Laporan Penjelasan Neraca Per 31 Desember 2025 (Otomatis masuk saat pertama kali dijalankan
     * dengan mode alokasi_dana sehingga TIDAK mengubah / menambah Saldo Kas Fisik yang sudah berjalan).
     */
    public const DEFAULT_2025_SPECIAL_FUND_DATA = [
        '2.2.1' => ['awal' => 13225000, 'penggunaan' => 13225000, 'shu_desember' => 13725000], // Jasa Simpanan -> Akhir: 13.725.000
        '2.2.2' => ['awal' => 13225000, 'penggunaan' => 13225000, 'shu_desember' => 13725000], // Jasa Pinjaman -> Akhir: 13.725.000
        '2.2.3' => ['awal' => 13225000, 'penggunaan' => 13225000, 'shu_desember' => 13725000], // Jasa Pengurus -> Akhir: 13.725.000
        '2.2.4' => ['awal' => 17738400, 'penggunaan' => 500000,   'shu_desember' => 2745000],  // Dana Pendidikan -> Akhir: 19.983.400
        '2.2.5' => ['awal' => 2235900,  'penggunaan' => 2000000,  'shu_desember' => 2745000],  // Dana Kesejahteraan -> Akhir: 2.980.900
        '2.2.6' => ['awal' => 5357950,  'penggunaan' => 1000000,  'shu_desember' => 1372500],  // Dana Sosial -> Akhir: 5.730.450
        '2.2.7' => ['awal' => 5033950,  'penggunaan' => 0,        'shu_desember' => 1372500],  // Dana Pembangunan -> Akhir: 6.406.450
        '3.1.4' => ['awal' => 86902200, 'penggunaan' => 0,        'shu_desember' => 5490000, 'penyesuaian_akhir' => 1550000],  // Dana Cadangan -> Akhir: 93.942.200
    ];

    protected static bool $specialFundsBootstrapped = false;

    /**
     * Pastikan seluruh akun Pos Dana Khusus Koperasi sudah tersedia di tabel accounting_accounts,
     * serta otomatis mengisi data Laporan Penjelasan Neraca 2025 per masing-masing pos dana jika belum terisi.
     */
    public static function ensureSpecialFundAccounts(): void
    {
        if (self::$specialFundsBootstrapped) {
            return;
        }
        self::$specialFundsBootstrapped = true;

        try {
            $accountMap = [];
            foreach (self::SPECIAL_FUND_ACCOUNTS as $code => $meta) {
                // Cari berdasarkan nama terlebih dahulu agar tidak bentrok dengan kode akun lama (misal 2.1.2 HUTANG)
                $acc = AccountingAccount::where('name', $meta['name'])->first();
                if ($acc) {
                    if ($acc->code !== $code && !AccountingAccount::where('code', $code)->where('id', '!=', $acc->id)->exists()) {
                        $acc->code = $code;
                        $acc->save();
                    }
                } else {
                    $existingByCode = AccountingAccount::where('code', $code)->first();
                    if ($existingByCode && strtolower(trim($existingByCode->name)) === strtolower(trim($meta['name']))) {
                        $acc = $existingByCode;
                    } elseif (!$existingByCode) {
                        $acc = AccountingAccount::create([
                            'code' => $code,
                            'name' => $meta['name'],
                            'type' => $meta['type'],
                            'normal_balance' => $meta['normal_balance'],
                        ]);
                    } else {
                        // Jika kode sudah dipakai akun lain (misal akun kustom), gunakan kode alternatif
                        $altCode = $code . '.1';
                        $acc = AccountingAccount::firstOrCreate(
                            ['code' => $altCode],
                            [
                                'name' => $meta['name'],
                                'type' => $meta['type'],
                                'normal_balance' => $meta['normal_balance'],
                            ]
                        );
                    }
                }
                $accountMap[$code] = $acc;
            }

            AccountingAccount::firstOrCreate(
                ['code' => self::CONTRA_ALLOCATION_ACCOUNT['code']],
                [
                    'name' => self::CONTRA_ALLOCATION_ACCOUNT['name'],
                    'type' => self::CONTRA_ALLOCATION_ACCOUNT['type'],
                    'normal_balance' => self::CONTRA_ALLOCATION_ACCOUNT['normal_balance'],
                ]
            );

            // Cek per masing-masing akun Pos Dana Khusus:
            // Jika akun pos dana tersebut belum memiliki transaksi Saldo Awal 2025 (alokasi_awal),
            // otomatis masukkan data Laporan Penjelasan Neraca Per 31 Desember 2025 (tanpa mengubah Kas Fisik).
            $accService = app(\App\Services\AccountingService::class);
            foreach (self::DEFAULT_2025_SPECIAL_FUND_DATA as $code => $vals) {
                $acc = $accountMap[$code] ?? null;
                if (!$acc) {
                    continue;
                }

                $has2025InitialForThisAccount = self::withoutGlobalScopes()
                    ->where('accounting_account_id', $acc->id)
                    ->whereIn('sumber', ['alokasi_awal', 'alokasi_shu'])
                    ->exists();

                if (!$has2025InitialForThisAccount) {
                    if (!empty($vals['awal']) && $vals['awal'] > 0) {
                        $dtAwal = self::create([
                            'jenis' => 'masuk',
                            'jumlah' => $vals['awal'],
                            'sumber' => 'alokasi_awal',
                            'accounting_account_id' => $acc->id,
                            'exclude_calculation' => false,
                            'exclude_mode' => 'alokasi_dana',
                            'keterangan' => 'Saldo Awal Tahun 2025 - ' . $acc->name . ' (Laporan Penjelasan Neraca)',
                            'waktu_transaksi' => '2025-01-01 08:00:00',
                        ]);
                        $accService->recordDanaTransitManual($dtAwal);
                    }

                    if (!empty($vals['penggunaan']) && $vals['penggunaan'] > 0) {
                        $dtPakai = self::create([
                            'jenis' => 'keluar',
                            'jumlah' => $vals['penggunaan'],
                            'sumber' => 'penggunaan_dana',
                            'accounting_account_id' => $acc->id,
                            'exclude_calculation' => false,
                            'exclude_mode' => 'alokasi_dana',
                            'keterangan' => 'Penggunaan Tahun 2025 - ' . $acc->name . ' (Historis Laporan Penjelasan Neraca 2025)',
                            'waktu_transaksi' => '2025-12-15 12:00:00',
                        ]);
                        $accService->recordDanaTransitManual($dtPakai);
                    }

                    if (!empty($vals['shu_desember']) && $vals['shu_desember'] > 0) {
                        $dtShu = self::create([
                            'jenis' => 'masuk',
                            'jumlah' => $vals['shu_desember'],
                            'sumber' => 'alokasi_shu',
                            'accounting_account_id' => $acc->id,
                            'exclude_calculation' => false,
                            'exclude_mode' => 'alokasi_dana',
                            'keterangan' => 'Alokasi SHU Desember 2025 - ' . $acc->name . ' (Laporan Penjelasan Neraca)',
                            'waktu_transaksi' => '2025-12-31 18:00:00',
                        ]);
                        $accService->recordDanaTransitManual($dtShu);
                    }

                    if (!empty($vals['penyesuaian_akhir']) && $vals['penyesuaian_akhir'] > 0) {
                        $dtAdj = self::create([
                            'jenis' => 'masuk',
                            'jumlah' => $vals['penyesuaian_akhir'],
                            'sumber' => 'penyesuaian_akhir',
                            'accounting_account_id' => $acc->id,
                            'exclude_calculation' => false,
                            'exclude_mode' => 'alokasi_dana',
                            'keterangan' => 'Penyesuaian Saldo Akhir Tahun 2025 - ' . $acc->name . ' (Sesuai Laporan Penjelasan Neraca)',
                            'waktu_transaksi' => '2025-12-31 19:00:00',
                        ]);
                        $accService->recordDanaTransitManual($dtAdj);
                    }
                } elseif (!empty($vals['penyesuaian_akhir']) && $vals['penyesuaian_akhir'] > 0) {
                    $hasAdj = self::withoutGlobalScopes()
                        ->where('accounting_account_id', $acc->id)
                        ->where('sumber', 'penyesuaian_akhir')
                        ->exists();
                    if (!$hasAdj) {
                        $dtAdj = self::create([
                            'jenis' => 'masuk',
                            'jumlah' => $vals['penyesuaian_akhir'],
                            'sumber' => 'penyesuaian_akhir',
                            'accounting_account_id' => $acc->id,
                            'exclude_calculation' => false,
                            'exclude_mode' => 'alokasi_dana',
                            'keterangan' => 'Penyesuaian Saldo Akhir Tahun 2025 - ' . $acc->name . ' (Sesuai Laporan Penjelasan Neraca)',
                            'waktu_transaksi' => '2025-12-31 19:00:00',
                        ]);
                        $accService->recordDanaTransitManual($dtAdj);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore if table not ready during initial migration
        }
    }

    /**
     * Hitung ringkasan Pos Dana Khusus di dalam Kas (Awal Tahun, Penggunaan, Alokasi SHU, Saldo Akhir).
     */
    public static function getSpecialFundSummary(?int $year = null): array
    {
        self::ensureSpecialFundAccounts();

        $codes = array_keys(self::SPECIAL_FUND_ACCOUNTS);
        $names = array_column(self::SPECIAL_FUND_ACCOUNTS, 'name');
        $allMatching = AccountingAccount::whereIn('code', $codes)
            ->orWhereIn('name', $names)
            ->get();
        $accountsByCode = $allMatching->keyBy('code');
        $accountsByName = $allMatching->keyBy('name');

        $rows = [];
        $totalAwal = 0;
        $totalPenggunaan = 0;
        $totalAlokasiShu = 0;
        $totalAkhir = 0;

        foreach (self::SPECIAL_FUND_ACCOUNTS as $code => $meta) {
            $acc = $accountsByName->get($meta['name']) ?? $accountsByCode->get($code);
            if (!$acc) {
                continue;
            }

            $baseQuery = self::where('accounting_account_id', $acc->id)
                ->where('exclude_mode', '!=', 'all');

            if ($year) {
                // Hitung akumulasi tahun-tahun sebelumnya sebagai tambahan Saldo Awal
                $prevMasuk = (clone $baseQuery)
                    ->where('jenis', 'masuk')
                    ->whereYear('waktu_transaksi', '<', $year)
                    ->sum('jumlah');
                $prevKeluar = (clone $baseQuery)
                    ->where('jenis', 'keluar')
                    ->whereYear('waktu_transaksi', '<', $year)
                    ->sum('jumlah');
                $carryOverPrevYear = $prevMasuk - $prevKeluar;

                $awalTahunIni = (clone $baseQuery)
                    ->where('jenis', 'masuk')
                    ->where('sumber', 'alokasi_awal')
                    ->whereYear('waktu_transaksi', $year)
                    ->sum('jumlah');

                $saldoAwal = $carryOverPrevYear + $awalTahunIni;

                $penggunaan = (clone $baseQuery)
                    ->where('jenis', 'keluar')
                    ->whereYear('waktu_transaksi', $year)
                    ->sum('jumlah');

                $alokasiShu = (clone $baseQuery)
                    ->where('jenis', 'masuk')
                    ->whereNotIn('sumber', ['alokasi_awal', 'penyesuaian_akhir'])
                    ->whereYear('waktu_transaksi', $year)
                    ->sum('jumlah');

                $penyesuaianAkhir = (clone $baseQuery)
                    ->where('jenis', 'masuk')
                    ->where('sumber', 'penyesuaian_akhir')
                    ->whereYear('waktu_transaksi', $year)
                    ->sum('jumlah');
            } else {
                $saldoAwal = (clone $baseQuery)
                    ->where('jenis', 'masuk')
                    ->where('sumber', 'alokasi_awal')
                    ->sum('jumlah');

                $penggunaan = (clone $baseQuery)
                    ->where('jenis', 'keluar')
                    ->sum('jumlah');

                $alokasiShu = (clone $baseQuery)
                    ->where('jenis', 'masuk')
                    ->whereNotIn('sumber', ['alokasi_awal', 'penyesuaian_akhir'])
                    ->sum('jumlah');

                $penyesuaianAkhir = (clone $baseQuery)
                    ->where('jenis', 'masuk')
                    ->where('sumber', 'penyesuaian_akhir')
                    ->sum('jumlah');
            }

            $saldoAkhir = $saldoAwal - $penggunaan + $alokasiShu + $penyesuaianAkhir;
            $trxCount = (clone $baseQuery)->when($year, fn($q) => $q->whereYear('waktu_transaksi', $year))->count();

            $rows[] = [
                'no' => $meta['urutan'],
                'account_id' => $acc->id,
                'code' => $code,
                'name' => $acc->name,
                'type' => $acc->type,
                'category' => $acc->type === 'Ekuitas' ? 'equity' : 'liability',
                'saldo_awal' => round($saldoAwal),
                'penggunaan' => round($penggunaan),
                'alokasi_shu' => round($alokasiShu),
                'saldo_akhir' => round($saldoAkhir),
                'trx_count' => $trxCount,
            ];

            $totalAwal += round($saldoAwal);
            $totalPenggunaan += round($penggunaan);
            $totalAlokasiShu += round($alokasiShu);
            $totalAkhir += round($saldoAkhir);
        }

        return [
            'year' => $year,
            'rows' => $rows,
            'items' => $rows,
            'totals' => [
                'saldo_awal' => $totalAwal,
                'penggunaan' => $totalPenggunaan,
                'alokasi_shu' => $totalAlokasiShu,
                'saldo_akhir' => $totalAkhir,
            ],
        ];
    }

    /**
     * Apakah transaksi ini merupakan pencatatan alokasi dana di dalam kas (tidak menambah kas fisik baru)?
     */
    public function isNonCashAllocation(): bool
    {
        return $this->exclude_mode === 'alokasi_dana'
            || in_array($this->sumber, ['alokasi_awal', 'alokasi_shu', 'penyesuaian_akhir'], true);
    }

    /**
     * Aturan tunggal "kas masuk fisik": abaikan baris diabaikan (all), alokasi non-kas, dan exclude_calculation.
     * Baris exclude_mode 'journal' / 'dashboard' tetap dihitung (semantik lama).
     */
    public function scopeKasFisikMasuk(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('jenis', 'masuk')
            ->whereNotIn('exclude_mode', ['all', 'alokasi_dana'])
            ->whereNotIn('sumber', ['alokasi_awal', 'alokasi_shu', 'penyesuaian_akhir'])
            ->where('exclude_calculation', false);
    }

    /**
     * Aturan tunggal "kas keluar fisik".
     */
    public function scopeKasFisikKeluar(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('jenis', 'keluar')
            ->whereNotIn('exclude_mode', ['all', 'alokasi_dana'])
            ->where('exclude_calculation', false);
    }

    /**
     * Baris pencatatan Alokasi Pos Dana (non-kas): uangnya sudah ada di Kas, baris ini hanya mencatat peruntukan.
     * Kebalikan dari scopeTransaksiKas; definisinya sama dengan isNonCashAllocation().
     */
    public function scopeAlokasiNonKas(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where(function ($w) {
            $w->where('exclude_mode', 'alokasi_dana')
                ->orWhereIn('sumber', ['alokasi_awal', 'alokasi_shu', 'penyesuaian_akhir']);
        });
    }

    /**
     * Baris transaksi kas (semua selain pencatatan Alokasi Pos Dana non-kas).
     */
    public function scopeTransaksiKas(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('exclude_mode', '!=', 'alokasi_dana')
            ->whereNotIn('sumber', ['alokasi_awal', 'alokasi_shu', 'penyesuaian_akhir']);
    }

    /**
     * Saldo berjalan buku kas SETELAH masing-masing baris, seperti kolom "Saldo" pada buku kas manual.
     *
     * Urutan buku kas: waktu_transaksi lalu id (naik). Saldo bersifat global (tidak ikut filter halaman) dan memakai
     * jangkar Saldo Awal yang sama dengan kasBalanceAt(), sehingga saldo baris terakhir suatu hari = saldo hari itu.
     * 'kas' = false untuk baris yang tidak mengubah kas (alokasi non-kas, diabaikan).
     *
     * @param  iterable<DanaTransit>  $rows
     * @return array<int, array{saldo: float, kas: bool}>
     */
    public static function runningBalances(iterable $rows): array
    {
        $rows = collect($rows);
        if ($rows->isEmpty()) {
            return [];
        }

        $ledger = app(\App\Services\LedgerBalanceService::class);
        $kasId = AccountingAccount::where('code', '1.1.1')->value('id');
        $key = fn ($waktu, $id) => \Carbon\Carbon::parse($waktu)->format('Y-m-d H:i:s') . '#' . str_pad((string) $id, 12, '0', STR_PAD_LEFT);

        $anchorByYear = [];
        $groups = [];
        foreach ($rows as $r) {
            $y = (int) \Carbon\Carbon::parse($r->waktu_transaksi)->year;
            if (!array_key_exists($y, $anchorByYear)) {
                $anchorByYear[$y] = $kasId ? $ledger->anchorYear($kasId, $y) : null;
            }
            $groups[$anchorByYear[$y] ?? 'none'][] = $r;
        }

        $out = [];
        foreach ($groups as $anchor => $groupRows) {
            $hasAnchor = $anchor !== 'none';
            $opening = $hasAnchor ? (float) $ledger->openingDebitBalance($kasId, (int) $anchor) : 0.0;
            $maxWaktu = collect($groupRows)->map(fn ($r) => \Carbon\Carbon::parse($r->waktu_transaksi)->format('Y-m-d H:i:s'))->max();

            $fetch = function (string $scope, int $sign) use ($hasAnchor, $anchor, $maxWaktu, $key) {
                $q = self::query()->{$scope}()->where('waktu_transaksi', '<=', $maxWaktu);
                if ($hasAnchor) {
                    $q->where('waktu_transaksi', '>=', $anchor . '-01-01 00:00:00');
                }

                return $q->get(['id', 'waktu_transaksi', 'jumlah'])
                    ->map(fn ($m) => ['key' => $key($m->waktu_transaksi, $m->id), 'id' => (int) $m->id, 'amt' => $sign * (float) $m->jumlah]);
            };

            $moves = $fetch('kasFisikMasuk', 1)->concat($fetch('kasFisikKeluar', -1))->sortBy('key')->values();
            $cashIds = $moves->pluck('id')->flip();

            $sortedRows = collect($groupRows)->sortBy(fn ($r) => $key($r->waktu_transaksi, $r->id))->values();
            $acc = 0.0;
            $i = 0;
            $n = $moves->count();
            foreach ($sortedRows as $r) {
                $rk = $key($r->waktu_transaksi, $r->id);
                while ($i < $n && $moves[$i]['key'] <= $rk) {
                    $acc += $moves[$i]['amt'];
                    $i++;
                }
                $out[$r->id] = ['saldo' => $opening + $acc, 'kas' => $cashIds->has((int) $r->id)];
            }
        }

        return $out;
    }

    /**
     * Saldo buku kas (Dana Transit) pada akhir hari $date (inklusif).
     *
     * Sama dengan cara Neraca menghitung Kas 1.1.1 (roll-forward): Saldo Awal Kas pada tahun jangkar terakhir
     * (<= tahun $date) + mutasi kas fisik Dana Transit sejak 1 Januari tahun jangkar s/d $date.
     * Belum pernah ada Saldo Awal Kas: akumulasi seluruh baris s/d $date (perilaku lama).
     * Saldo bersifat global: tidak mengikuti filter pencarian/jenis/akun/status di halaman.
     */
    public static function kasBalanceAt(\Carbon\Carbon $date): array
    {
        return self::computeKasBalance($date->copy()->endOfDay(), false);
    }

    /**
     * Saldo kas terkini: s/d akhir hari ini, atau akhir hari transaksi terakhir bila tanggalnya lebih baru.
     * Satu-satunya sumber "saldo kas sekarang" untuk Dashboard dan Buku Kas.
     */
    public static function kasBalanceLatest(): array
    {
        $point = now()->endOfDay();
        $lastTrx = self::query()->max('waktu_transaksi');
        if ($lastTrx && \Carbon\Carbon::parse($lastTrx)->gt($point)) {
            $point = \Carbon\Carbon::parse($lastTrx)->endOfDay();
        }

        return self::kasBalanceAt($point);
    }

    /**
     * Saldo buku kas sesaat SEBELUM $date (awal hari), dengan jangkar <= tahun $date.
     * Untuk 1 Januari tahun T hasilnya tepat Saldo Awal Kas T. Dipakai sebagai "Saldo awal periode".
     */
    public static function kasBalanceBefore(\Carbon\Carbon $date): array
    {
        return self::computeKasBalance($date->copy()->startOfDay(), true);
    }

    /**
     * @return array{saldo: float, sumber: string, jangkar: int|null, saldo_awal: float|null, mutasi: float,
     *               masuk: float, keluar: float, kas_neraca: float, selisih: float, tanpa_jurnal: float, tanggal: \Carbon\Carbon}
     */
    protected static function computeKasBalance(\Carbon\Carbon $point, bool $before): array
    {
        $ledger = app(\App\Services\LedgerBalanceService::class);
        $kasId = AccountingAccount::where('code', '1.1.1')->value('id');
        $year = (int) $point->year;

        $anchor = $kasId ? $ledger->anchorYear($kasId, $year) : null;
        $opening = $anchor !== null ? $ledger->openingDebitBalance($kasId, $anchor) : null;

        $op = $before ? '<' : '<=';
        $base = function () use ($op, $point, $anchor) {
            $q = self::query()->where('waktu_transaksi', $op, $point->toDateTimeString());
            if ($anchor !== null) {
                $q->where('waktu_transaksi', '>=', $anchor . '-01-01 00:00:00');
            }

            return $q;
        };

        $masuk = (float) $base()->kasFisikMasuk()->sum('jumlah');
        $keluar = (float) $base()->kasFisikKeluar()->sum('jumlah');
        $saldo = ($opening ?? 0.0) + $masuk - $keluar;

        // Rekonsiliasi dengan Kas Utama 1.1.1 di Buku Besar/Neraca pada titik waktu yang sama.
        $kasNeraca = 0.0;
        if ($kasId) {
            $kasNeraca = $before
                ? $ledger->debitBalanceBefore($kasId, $point)['saldo']
                : $ledger->debitBalance($kasId, $point)['saldo'];
        }
        // Penjelas selisih paling umum: baris "Dashboard Saja (Tanpa Jurnal)" dihitung di buku kas tetapi tidak dijurnal.
        $tanpaJurnal = (float) $base()->kasFisikMasuk()->where('exclude_mode', 'journal')->sum('jumlah')
            - (float) $base()->kasFisikKeluar()->where('exclude_mode', 'journal')->sum('jumlah');

        return [
            'saldo' => $saldo,
            'sumber' => $opening !== null ? 'saldo_awal' : 'akumulasi_lama',
            'jangkar' => $anchor,
            'saldo_awal' => $opening,
            'mutasi' => $masuk - $keluar,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'kas_neraca' => $kasNeraca,
            'selisih' => round($saldo - $kasNeraca, 2),
            'tanpa_jurnal' => $tanpaJurnal,
            'tanggal' => $before ? $point->copy()->subDay() : $point->copy(),
        ];
    }

    protected static function booted()
    {
        // Kecualikan dana transit yang berasal dari transaksi akun Admin / Operator
        static::addGlobalScope('exclude_admin_operator', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $excludedDtIds = \App\Models\Anggota::getAdminOperatorDanaTransitIds();
            if (!empty($excludedDtIds)) {
                $builder->whereNotIn($builder->getModel()->getTable() . '.id', $excludedDtIds);
            }
        });
    }

    public function account()
    {
        return $this->belongsTo(AccountingAccount::class, 'accounting_account_id');
    }
}
