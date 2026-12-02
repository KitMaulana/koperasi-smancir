<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;
use App\Models\AccountingPeriod;
use App\Models\User;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bug 1: Jurnal Penutup memasukkan SHU ke 3.1.2 Simpanan Wajib Guru → kini ke 3.1.6 SHU Tahun Lalu.
 * Bug 2: Saldo Awal sebagian membuat Neraca makin tidak seimbang → opsi "Override penuh".
 * Pendukung: Neraca Saldo konsisten dengan Neraca setelah tutup buku, peringatan penyebab selisih,
 * pratinjau jurnal penutup, cegah tutup buku ganda.
 */
class ClosingAndSaldoAwalTest extends TestCase
{
    use RefreshDatabase;

    private const FUNDS = [
        '2.2.1' => 'Dana Jasa Simpanan', '2.2.2' => 'Dana Jasa Pinjaman', '2.2.3' => 'Dana Jasa Pengurus',
        '2.2.4' => 'Dana Pendidikan', '2.2.5' => 'Dana Kesejahteraan', '2.2.6' => 'Dana Sosial', '2.2.7' => 'Dana Pembangunan',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->seed(AccountingAccountSeeder::class);
        AccountingAccount::updateOrCreate(['code' => '3.1.4'], ['name' => 'Dana Cadangan', 'type' => 'Ekuitas', 'normal_balance' => 'kredit']);
        AccountingAccount::updateOrCreate(['code' => '3.1.5'], ['name' => 'Alokasi Pembagian SHU (Cadangan Dana)', 'type' => 'Ekuitas', 'normal_balance' => 'debit']);
        foreach (self::FUNDS as $code => $name) {
            AccountingAccount::updateOrCreate(['code' => $code], ['name' => $name, 'type' => 'Kewajiban', 'normal_balance' => 'kredit']);
        }
    }

    private function acc(string $code): AccountingAccount
    {
        return AccountingAccount::where('code', $code)->firstOrFail();
    }

    private function journal(string $date, string $ref, array $lines, array $extra = []): AccountingJournal
    {
        $j = AccountingJournal::create(array_merge(['transaction_date' => $date, 'reference_code' => $ref, 'description' => $ref], $extra));
        foreach ($lines as [$code, $d, $c]) {
            $j->details()->create(['accounting_account_id' => $this->acc($code)->id, 'debit' => $d, 'credit' => $c]);
        }

        return $j;
    }

    /** Data migrasi 2025 meniru kasus nyata: Pendapatan 73.553.000, Beban 76.945.000 (defisit 3.392.000). */
    private function seed2025(int $pendapatan = 73553000, int $beban = 76945000): void
    {
        $this->journal('2025-01-10', 'JU-MOD', [['1.1.1', 500000000, 0], ['3.1.2', 0, 300000000], ['3.1.1', 0, 200000000]]);
        $this->journal('2025-06-30', 'JU-PDP', [['1.1.1', $pendapatan, 0], ['4.1.1', 0, $pendapatan]]);
        $this->journal('2025-12-30', 'JU-BBN', [['5.1.2', $beban, 0], ['1.1.1', 0, $beban]]);
    }

    private function neraca(int $year): \Illuminate\Testing\TestResponse
    {
        return $this->get(route('accounting.neraca', ['year' => $year, 'month' => 0]))->assertOk();
    }

    private function gap(\Illuminate\Testing\TestResponse $r): float
    {
        return round((float) $r->viewData('totalAset') - ((float) $r->viewData('totalKewajiban') + (float) $r->viewData('totalEkuitas')), 2);
    }

    private function closingJournal(int $year): AccountingJournal
    {
        return AccountingJournal::with('details.account')->where('source_model', 'Closing')->whereYear('transaction_date', $year)->latest('id')->firstOrFail();
    }

    /* ======================== Bug 1 ======================== */

    public function test_migrasi_membuat_akun_3_1_6_sekali_saja_dan_idempoten(): void
    {
        $acc = $this->acc('3.1.6');
        $this->assertSame('SHU Tahun Lalu (Belum Dibagi)', $acc->name);
        $this->assertSame('Ekuitas', $acc->type);
        $this->assertSame('kredit', $acc->normal_balance);

        // Jalankan ulang migrasi & seeder: tetap satu akun.
        (require database_path('migrations/2026_12_02_000001_add_shu_tahun_lalu_account.php'))->up();
        $this->seed(AccountingAccountSeeder::class);
        $this->assertSame(1, AccountingAccount::where('code', '3.1.6')->count());
    }

    public function test_tutup_buku_laba_ke_3_1_6_seimbang_dan_tidak_menyentuh_simpanan_wajib(): void
    {
        $this->seed2025(20000000, 5000000);   // SHU +15jt
        $wajibBefore = AccountingJournalDetail::where('accounting_account_id', $this->acc('3.1.2')->id)->count();

        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0])->assertRedirect()->assertSessionHas('success');

        $cj = $this->closingJournal(2025);
        $this->assertEquals((float) $cj->details->sum('debit'), (float) $cj->details->sum('credit'));
        $byCode = $cj->details->keyBy(fn ($d) => $d->account->code);
        $this->assertArrayHasKey('3.1.6', $byCode->all());
        $this->assertArrayNotHasKey('3.1.2', $byCode->all());
        $this->assertEquals(15000000.0, (float) $byCode['3.1.6']->credit);
        $this->assertEquals(0.0, (float) $byCode['3.1.6']->debit);
        $this->assertSame($wajibBefore, AccountingJournalDetail::where('accounting_account_id', $this->acc('3.1.2')->id)->count());

        $this->assertEquals(0.0, $this->gap($this->neraca(2025)));
        $n2026 = $this->neraca(2026);
        $this->assertEquals(0.0, $this->gap($n2026));
        $shuRow = collect($n2026->viewData('ekuitasBalances'))->firstWhere('code', '3.1.6');
        $this->assertEquals(15000000.0, (float) $shuRow['saldo']);
        $wajib = collect($n2026->viewData('ekuitasBalances'))->firstWhere('code', '3.1.2');
        $this->assertEquals(300000000.0, (float) $wajib['saldo']);
    }

    public function test_tutup_buku_defisit_mendebit_3_1_6_dan_neraca_tahun_berikutnya_seimbang(): void
    {
        $this->seed2025();   // defisit 3.392.000

        // Sebelum tutup buku: Neraca 2026 selisih persis defisit 2025 (kasus nyata).
        $this->assertEquals(-3392000.0, $this->gap($this->neraca(2026)));

        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0])->assertSessionHas('success');

        $cj = $this->closingJournal(2025);
        $this->assertEquals((float) $cj->details->sum('debit'), (float) $cj->details->sum('credit'));
        $shu = $cj->details->first(fn ($d) => $d->account->code === '3.1.6');
        $this->assertEquals(3392000.0, (float) $shu->debit);
        $this->assertEquals(0.0, (float) $shu->credit);
        $this->assertNull($cj->details->first(fn ($d) => $d->account->code === '3.1.2'));

        $this->assertEquals(0.0, $this->gap($this->neraca(2026)));
    }

    public function test_neraca_saldo_tahun_berikutnya_tidak_membawa_pendapatan_beban_yang_sudah_ditutup(): void
    {
        $this->seed2025();
        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0]);
        $this->journal('2026-03-01', 'JU-2026', [['1.1.1', 1000000, 0], ['4.1.1', 0, 1000000]]);

        $ns = $this->get(route('accounting.neraca_lajur', ['year' => 2026, 'month' => 0]))->assertOk();
        $rows = collect($ns->viewData('worksheet'))->keyBy('code');
        $this->assertEquals(1000000.0, (float) $rows['4.1.1']['ns_k']);   // hanya 2026
        $this->assertFalse($rows->has('5.1.2'));                          // beban 2025 sudah nol
        $this->assertEquals(3392000.0, (float) $rows['3.1.6']['ns_d']);   // defisit 2025 di 3.1.6
        $this->assertEquals(1000000.0, (float) $ns->viewData('shu'));
        $totals = $ns->viewData('totals');
        $this->assertEquals($totals['ns_d'], $totals['ns_k']);
        $this->assertEquals($totals['nrc_d'], $totals['nrc_k']);
    }

    public function test_cadangan_3_1_3_bila_3_1_6_tidak_ada_dan_tidak_pernah_3_1_2(): void
    {
        $this->seed2025(10000000, 4000000);
        $this->acc('3.1.6')->delete();

        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0])->assertSessionHas('success');
        $codes = $this->closingJournal(2025)->details->map(fn ($d) => $d->account->code)->all();
        $this->assertContains('3.1.3', $codes);
        $this->assertNotContains('3.1.2', $codes);
    }

    public function test_tanpa_3_1_6_dan_3_1_3_tutup_buku_ditolak_bukan_masuk_ke_ekuitas_lain(): void
    {
        $this->seed2025(10000000, 4000000);
        $this->acc('3.1.6')->delete();
        $this->acc('3.1.3')->delete();

        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0])->assertSessionHas('error');
        $this->assertSame(0, AccountingJournal::where('source_model', 'Closing')->count());
        $this->assertFalse(AccountingPeriod::where('year', 2025)->where('month', 0)->exists());
    }

    public function test_tutup_buku_ganda_ditolak(): void
    {
        $this->seed2025();
        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0])->assertSessionHas('success');
        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0])->assertSessionHas('error');
        $this->assertSame(1, AccountingJournal::where('source_model', 'Closing')->count());
    }

    public function test_buka_kembali_menghapus_jurnal_penutup_dan_neraca_kembali_seperti_semula(): void
    {
        $this->seed2025();
        $before = $this->gap($this->neraca(2026));

        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0]);
        $this->assertEquals(0.0, $this->gap($this->neraca(2026)));

        $period = AccountingPeriod::where('year', 2025)->where('month', 0)->firstOrFail();
        $this->delete(route('accounting.closing.reopen', $period->id))->assertSessionHas('success');

        $this->assertSame(0, AccountingJournal::where('source_model', 'Closing')->count());
        $this->assertSame(0, AccountingJournalDetail::where('accounting_account_id', $this->acc('3.1.6')->id)->count());
        $this->assertEquals($before, $this->gap($this->neraca(2026)));
    }

    public function test_pratinjau_jurnal_penutup_tampil_tanpa_membuat_jurnal(): void
    {
        $this->seed2025();
        $r = $this->get(route('accounting.closing', ['preview_year' => 2025]))->assertOk();
        $r->assertSee('Pratinjau Jurnal Penutup Tahun 2025')->assertSee('SHU Tahun Lalu (Belum Dibagi)')->assertSee('3.392.000');
        $this->assertEquals(-3392000.0, (float) $r->viewData('preview')['shu']);
        $this->assertSame(0, AccountingJournal::where('source_model', 'Closing')->count());
    }

    public function test_laporan_keseluruhan_menyebut_shu_tahun_lalu_yang_belum_ditutup(): void
    {
        $this->seed2025();
        $r = $this->get(route('accounting.laporan_keseluruhan', ['year' => 2026, 'month' => 0]))->assertOk();
        $r->assertSee('Terdapat SHU tahun sebelumnya yang belum ditutup')->assertSee('3.392.000')->assertSee('tahun 2025');
        $this->assertSame([['year' => 2025, 'shu' => -3392000.0]], $r->viewData('unclosedShu'));

        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0]);
        $after = $this->get(route('accounting.laporan_keseluruhan', ['year' => 2026, 'month' => 0]));
        $this->assertSame([], $after->viewData('unclosedShu'));
        $after->assertDontSee('Peringatan Neraca Tidak Seimbang');
    }

    /* ======================== Bug 2 ======================== */

    public function test_saldo_awal_sebagian_tanpa_override_penuh_berperilaku_seperti_lama(): void
    {
        $this->seed2025();
        $this->post(route('accounting.saldo_awal.store'), [
            'year' => 2026,
            'balances' => [
                $this->acc('1.1.1')->id => ['debit' => '289.965.525', 'credit' => '0'],
                $this->acc('3.1.3')->id => ['debit' => '0', 'credit' => '289.965.525'],
            ],
        ])->assertSessionHas('success')->assertSessionHas('warning');

        $opening = AccountingJournal::where('is_opening', true)->with('details')->firstOrFail();
        $this->assertCount(2, $opening->details);   // akun lain tidak ikut di-override

        $n = $this->neraca(2026);
        $kas = collect($n->viewData('asetLancarBalances'))->firstWhere('code', '1.1.1');
        $this->assertEquals(289965525.0, (float) $kas['saldo']);
        $wajib = collect($n->viewData('ekuitasBalances'))->firstWhere('code', '3.1.2');
        $this->assertEquals(300000000.0, (float) $wajib['saldo']);   // riwayat 2025 tetap terbawa
        $this->assertNotEquals(0.0, $this->gap($n));

        $page = $this->get(route('accounting.saldo_awal', ['year' => 2026]))->assertOk();
        $page->assertSee('hanya diisi untuk 2 dari', false)->assertSee('Override penuh');
        $this->assertTrue($page->viewData('openingStatus')['partial']);
    }

    public function test_override_penuh_dengan_saldo_awal_2026_buku_rat_neraca_seimbang(): void
    {
        $this->seed2025();
        $table = [
            '1.1.1' => [289965525, 0], '1.1.2' => [930520000, 0], '3.1.5' => [170218400, 0],
            '2.1.1' => [0, 270165000], '2.2.1' => [0, 13725000], '2.2.2' => [0, 13725000], '2.2.3' => [0, 13725000],
            '2.2.4' => [0, 19983400], '2.2.5' => [0, 2980900], '2.2.6' => [0, 5730450], '2.2.7' => [0, 6406450],
            '3.1.1' => [0, 5710000], '3.1.2' => [0, 724310000], '3.1.4' => [0, 93942200], '3.1.3' => [0, 220300525],
        ];
        $this->assertSame(1390703925, array_sum(array_column($table, 0)));
        $this->assertSame(1390703925, array_sum(array_column($table, 1)));

        // Form mengirim SEMUA akun (yang tidak diisi bernilai 0), seperti halaman Saldo Awal.
        $balances = [];
        foreach (AccountingAccount::all() as $a) {
            [$d, $c] = $table[$a->code] ?? [0, 0];
            $balances[$a->id] = ['debit' => number_format($d, 0, ',', '.'), 'credit' => number_format($c, 0, ',', '.')];
        }
        $this->post(route('accounting.saldo_awal.store'), ['year' => 2026, 'balances' => $balances, 'full_override' => '1'])
            ->assertSessionHas('success')->assertSessionMissing('warning');

        // Semua akun punya baris Saldo Awal (termasuk Pendapatan & Beban bernilai 0).
        $opening = AccountingJournal::where('is_opening', true)->with('details.account')->firstOrFail();
        $this->assertSame(AccountingAccount::count(), $opening->details->count());
        $this->assertEquals(0.0, (float) $opening->details->first(fn ($d) => $d->account->code === '4.1.1')->credit);

        $n = $this->neraca(2026);
        $this->assertEquals(0.0, $this->gap($n));
        $this->assertEquals(289965525.0 + 930520000.0, (float) $n->viewData('totalAset'));

        // Pendapatan/Beban kumulatif sebelum 2026 tidak terbawa ke Neraca Saldo 2026.
        $ns = $this->get(route('accounting.neraca_lajur', ['year' => 2026, 'month' => 0]))->assertOk();
        $rows = collect($ns->viewData('worksheet'))->keyBy('code');
        $this->assertFalse($rows->has('4.1.1'));
        $this->assertFalse($rows->has('5.1.2'));
        $this->assertEquals(0.0, (float) $ns->viewData('shu'));
        $this->assertEquals(1390703925.0, (float) $ns->viewData('totals')['ns_d']);
        $this->assertEquals($ns->viewData('totals')['ns_d'], $ns->viewData('totals')['ns_k']);

        $page = $this->get(route('accounting.saldo_awal', ['year' => 2026]))->assertOk();
        $this->assertTrue($page->viewData('openingStatus')['full_override']);
        $page->assertSee('Override penuh aktif dan Neraca 2026 seimbang');
    }

    public function test_override_penuh_bisa_menolkan_akun_dan_mengikutkan_akun_yang_tidak_terkirim(): void
    {
        $this->seed2025();
        // Hanya dua akun dikirim; override penuh harus menolkan akun lain termasuk yang tidak ada di request.
        $this->post(route('accounting.saldo_awal.store'), [
            'year' => 2026,
            'full_override' => '1',
            'balances' => [
                $this->acc('1.1.1')->id => ['debit' => '1.000.000', 'credit' => '0'],
                $this->acc('3.1.3')->id => ['debit' => '0', 'credit' => '1.000.000'],
            ],
        ])->assertSessionHas('success');

        $n = $this->neraca(2026);
        $this->assertEquals(0.0, $this->gap($n));
        $this->assertNull(collect($n->viewData('ekuitasBalances'))->firstWhere('code', '3.1.2'));   // dinolkan
        $this->assertEquals(1000000.0, (float) $n->viewData('totalAset'));
    }

    public function test_saldo_awal_tidak_seimbang_ditolak_dan_akun_tidak_dikenal_diabaikan(): void
    {
        $this->post(route('accounting.saldo_awal.store'), [
            'year' => 2026,
            'balances' => [$this->acc('1.1.1')->id => ['debit' => '100', 'credit' => '0'], $this->acc('3.1.3')->id => ['debit' => '0', 'credit' => '90']],
        ])->assertSessionHas('error');
        $this->assertSame(0, AccountingJournal::where('is_opening', true)->count());

        $this->post(route('accounting.saldo_awal.store'), [
            'year' => 2026,
            'balances' => [
                $this->acc('1.1.1')->id => ['debit' => '100', 'credit' => '0'],
                $this->acc('3.1.3')->id => ['debit' => '0', 'credit' => '100'],
                999999 => ['debit' => '5', 'credit' => '0'],
            ],
        ])->assertSessionHas('success');
        $this->assertSame(2, AccountingJournalDetail::count());
    }
}
