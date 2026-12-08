<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\DanaTransit;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\Carbon;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dana Transit = buku kas: saldonya pada tanggal berapa pun harus sama dengan Kas Utama 1.1.1 di Neraca.
 * Neraca mendukung per tanggal & rentang, dan saldo otomatis dibawa ke tahun berikutnya (roll-forward) tanpa
 * harus mengisi Saldo Awal setiap tahun.
 */
class BukuKasDanNeracaPerTanggalTest extends TestCase
{
    use RefreshDatabase;

    protected int $kasId;
    protected int $modalAwalId;
    protected int $sukarelaId;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-09 10:00:00');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->seed(AccountingAccountSeeder::class);

        // Bootstrap Pos Dana Khusus di sini (flag statis) agar tiap test tidak bergantung urutan.
        $flag = new \ReflectionProperty(DanaTransit::class, 'specialFundsBootstrapped');
        $flag->setAccessible(true);
        $flag->setValue(null, false);
        DanaTransit::ensureSpecialFundAccounts();

        $this->kasId = AccountingAccount::where('code', '1.1.1')->value('id');
        $this->modalAwalId = AccountingAccount::where('code', '3.1.3')->value('id');
        $this->sukarelaId = AccountingAccount::where('code', '2.1.1')->value('id');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Saldo Awal "override penuh" sederhana: Kas vs Modal Awal Tahun, Simpanan Sukarela dinolkan. */
    protected function saldoAwal(int $year, float $kas): void
    {
        $j = AccountingJournal::create([
            'transaction_date' => $year . '-01-01',
            'reference_code' => 'SA-' . $year,
            'description' => 'Saldo Awal Tahun ' . $year,
            'is_opening' => true,
            'source_model' => 'Manual',
        ]);
        $j->details()->create(['accounting_account_id' => $this->kasId, 'debit' => $kas, 'credit' => 0]);
        $j->details()->create(['accounting_account_id' => $this->modalAwalId, 'debit' => 0, 'credit' => $kas]);
        $j->details()->create(['accounting_account_id' => $this->sukarelaId, 'debit' => 0, 'credit' => 0]);
    }

    /** Transaksi kas Dana Transit lawan Simpanan Sukarela, dijurnal seperti di aplikasi. */
    protected function kas(string $jenis, float $jumlah, string $waktu, string $mode = 'none'): DanaTransit
    {
        $row = DanaTransit::create([
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'keterangan' => 'Kas ' . $jenis . ' ' . $waktu,
            'sumber' => 'manual',
            'accounting_account_id' => $this->sukarelaId,
            'waktu_transaksi' => $waktu,
            'exclude_calculation' => false,
            'exclude_mode' => $mode,
        ]);
        app(AccountingService::class)->recordDanaTransitManual($row);

        return $row;
    }

    /** Data seperti kasus nyata: riwayat migrasi 2025 tidak cocok dengan kas riil, Saldo Awal 2026 dari buku RAT. */
    protected function seedData(): void
    {
        $this->kas('keluar', 7000000, '2025-06-01 09:00:00'); // riwayat migrasi (kas sistem minus)
        $this->saldoAwal(2026, 1000000);
        $this->kas('masuk', 300000, '2026-03-10 09:00:00');
        $this->kas('keluar', 100000, '2026-11-20 09:00:00');
        $this->kas('masuk', 50000, '2026-12-05 09:00:00');
    }

    protected function neracaKas($res): float
    {
        return (float) (collect($res->viewData('asetLancarBalances'))->firstWhere('code', '1.1.1')['saldo'] ?? 0);
    }

    protected function assertSeimbang($res): void
    {
        $this->assertEqualsWithDelta(
            (float) $res->viewData('totalAset'),
            (float) $res->viewData('totalKewajiban') + (float) $res->viewData('totalEkuitas'),
            0.01
        );
    }

    // ---------------------------------------------------------------- Neraca

    public function test_neraca_per_tanggal_dan_bulanan_memakai_saldo_awal(): void
    {
        $this->seedData();

        $nov = $this->get(route('accounting.neraca', ['year' => 2026, 'month' => 11]))->assertOk();
        $this->assertEquals(1200000.0, $this->neracaKas($nov));
        $this->assertSeimbang($nov);

        $tgl = $this->get(route('accounting.neraca', ['mode' => 'tanggal', 'per_tanggal' => '2026-11-30']))->assertOk();
        $this->assertEquals(1200000.0, $this->neracaKas($tgl));
        $tgl->assertSee('Per 30 November 2026');

        $mid = $this->get(route('accounting.neraca', ['mode' => 'tanggal', 'per_tanggal' => '2026-11-19']))->assertOk();
        $this->assertEquals(1300000.0, $this->neracaKas($mid));
        $this->assertSeimbang($mid);
    }

    public function test_neraca_rentang_menampilkan_posisi_awal_perubahan_dan_akhir(): void
    {
        $this->seedData();

        $res = $this->get(route('accounting.neraca', [
            'mode' => 'rentang', 'start_date' => '2026-01-01', 'end_date' => '2026-11-30',
        ]))->assertOk();

        $kasRow = collect($res->viewData('rangeRows')['asetLancarBalances'])->firstWhere('name', 'Kas Utama');
        $this->assertEquals(1000000.0, (float) $kasRow['pembanding'], 'posisi awal 1 Jan = Saldo Awal 2026, bukan riwayat 2025');
        $this->assertEquals(1200000.0, (float) $kasRow['berjalan']);
        $this->assertEquals(200000.0, (float) $kasRow['selisih']);
        $res->assertSee('Periode 1 Januari 2026 s/d 30 November 2026');
        $res->assertSee('Posisi Awal');
        $this->assertSeimbang($res);

        $awal = $res->viewData('awal');
        $this->assertEqualsWithDelta($awal['totalAset'], $awal['totalKewajiban'] + $awal['totalEkuitas'], 0.01);
    }

    public function test_neraca_tahun_berikutnya_otomatis_menyambung_tanpa_saldo_awal_baru(): void
    {
        $this->seedData();
        $this->kas('keluar', 20000, '2027-01-15 09:00:00');
        Carbon::setTestNow('2027-02-01 10:00:00');

        // Tanpa Saldo Awal 2027: Kas 2027 = Saldo Awal 2026 + mutasi 2026 + mutasi 2027 (riwayat 2025 tetap diabaikan).
        $res = $this->get(route('accounting.neraca', ['year' => 2027]))->assertOk();
        $this->assertEquals(1230000.0, $this->neracaKas($res));
        $this->assertSeimbang($res);

        $ns = $this->get(route('accounting.neraca_saldo', ['year' => 2027]))->assertOk();
        $kasNs = collect($ns->viewData('accountBalances'))->firstWhere('code', '1.1.1');
        $this->assertEquals(1230000.0, (float) $kasNs['saldo_debit'], 'Neraca Saldo konsisten dengan Neraca');
    }

    public function test_tahun_tanpa_saldo_awal_dan_tanpa_jangkar_tetap_perilaku_lama(): void
    {
        $this->seedData();

        // 2025 belum punya Saldo Awal dan tidak ada jangkar sebelumnya: akumulasi riwayat (perilaku lama).
        $res = $this->get(route('accounting.neraca', ['year' => 2025]))->assertOk();
        $this->assertEquals(-7000000.0, $this->neracaKas($res));
    }

    public function test_ekspor_neraca_per_tanggal(): void
    {
        $this->seedData();

        $this->get(route('accounting.neraca.export', ['format' => 'pdf', 'mode' => 'tanggal', 'per_tanggal' => '2026-11-30']))
            ->assertOk()
            ->assertDownload('neraca-2026-11-30.pdf');
    }

    // ---------------------------------------------------------------- Dana Transit = Buku Kas

    public function test_buku_kas_rentang_sama_dengan_kas_neraca_pada_tanggal_yang_sama(): void
    {
        $this->seedData();

        $res = $this->get(route('dana-transit.index', [
            'periode' => 'custom', 'start_date' => '2026-01-01', 'end_date' => '2026-11-30',
        ]))->assertOk();

        $awal = $res->viewData('kasAwalPeriode');
        $akhir = $res->viewData('kasAkhir');
        $this->assertEquals(1000000.0, $awal['saldo']);
        $this->assertEquals(1200000.0, $akhir['saldo']);
        $this->assertEquals(1200000.0, (float) $res->viewData('saldoTransit'));
        $this->assertEquals(0.0, $akhir['selisih']);
        $this->assertEquals(0.0, $awal['selisih']);
        // Kartu masuk/keluar tetap mutasi periode, dan awal + masuk − keluar = akhir
        $this->assertEquals(
            $akhir['saldo'],
            $awal['saldo'] + (float) $res->viewData('totalMasuk') - (float) $res->viewData('totalKeluar')
        );
        $res->assertSee('Cocok dengan Kas Utama di Neraca');

        $neraca = $this->get(route('accounting.neraca', ['year' => 2026, 'month' => 11]));
        $this->assertEquals($this->neracaKas($neraca), $akhir['saldo']);
    }

    public function test_buku_kas_semua_periode_sama_dengan_neraca_akhir_tahun(): void
    {
        $this->seedData();

        $res = $this->get(route('dana-transit.index'))->assertOk();
        $this->assertEquals(1250000.0, (float) $res->viewData('saldoTransit'));

        $neraca = $this->get(route('accounting.neraca', ['year' => 2026]));
        $this->assertEquals($this->neracaKas($neraca), (float) $res->viewData('saldoTransit'));
        $res->assertSee('Saldo awal 2026');
    }

    public function test_filter_pencarian_jenis_akun_status_tidak_mengubah_saldo(): void
    {
        $this->seedData();

        foreach ([['search' => 'xyz'], ['filter' => 'keluar'], ['status_hitung' => 'diabaikan'], ['account_id' => 'pos_dana_khusus']] as $p) {
            $res = $this->get(route('dana-transit.index', $p))->assertOk();
            $this->assertEquals(1250000.0, (float) $res->viewData('saldoTransit'), json_encode($p));
        }
    }

    public function test_tahun_buku_berikutnya_otomatis_dari_saldo_akhir_tahun_lalu(): void
    {
        $this->seedData();
        $this->kas('keluar', 20000, '2027-01-15 09:00:00');
        Carbon::setTestNow('2027-02-01 10:00:00');

        $res = $this->get(route('dana-transit.index', [
            'periode' => 'custom', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31',
        ]))->assertOk();

        $this->assertEquals(1250000.0, $res->viewData('kasAwalPeriode')['saldo'], 'saldo awal 2027 = saldo akhir 2026');
        $this->assertEquals(1230000.0, $res->viewData('kasAkhir')['saldo']);
        $this->assertEquals(0.0, $res->viewData('kasAkhir')['selisih']);
        $res->assertSee('2027');
    }

    public function test_transaksi_tanpa_jurnal_dilaporkan_sebagai_selisih(): void
    {
        $this->seedData();
        $this->kas('masuk', 75000, '2026-06-01 09:00:00', 'journal');

        $res = $this->get(route('dana-transit.index'))->assertOk();
        $kas = $res->viewData('kasAkhir');
        $this->assertEquals(75000.0, $kas['selisih']);
        $this->assertEquals(75000.0, $kas['tanpa_jurnal']);
        $res->assertSee('Beda dengan Kas Neraca');
        $res->assertSee('Dashboard Saja (Tanpa Jurnal)');
    }

    public function test_tanpa_saldo_awal_sama_sekali_memakai_akumulasi(): void
    {
        $this->kas('masuk', 5000000, '2025-06-01 09:00:00');
        $this->kas('keluar', 100000, '2026-03-01 09:00:00');

        $res = $this->get(route('dana-transit.index'))->assertOk();
        $this->assertEquals(4900000.0, (float) $res->viewData('saldoTransit'));
        $this->assertSame('akumulasi_lama', $res->viewData('kasAkhir')['sumber']);
        $this->assertEquals(0.0, $res->viewData('kasAkhir')['selisih']);
    }

    public function test_kas_bebas_dan_tidak_ada_efek_samping(): void
    {
        $this->seedData();
        $journals = AccountingJournal::withoutGlobalScopes()->count();
        $rows = DanaTransit::withoutGlobalScopes()->count();

        $res = $this->get(route('dana-transit.index'))->assertOk();
        $this->assertEquals(
            (float) $res->viewData('saldoTransit') - (float) $res->viewData('totalDanaKhususDiKas'),
            (float) $res->viewData('kasOperasionalBebas')
        );
        $this->get(route('dana-transit.index', ['fund_year' => 2026]))->assertOk();
        $this->get(route('accounting.neraca', ['mode' => 'rentang', 'start_date' => '2026-01-01', 'end_date' => '2026-06-30']))->assertOk();

        $this->assertSame($journals, AccountingJournal::withoutGlobalScopes()->count());
        $this->assertSame($rows, DanaTransit::withoutGlobalScopes()->count());
    }
}
