<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\DanaTransit;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Saldo kas di Dashboard memakai hitungan yang sama dengan Buku Kas: Saldo Awal Kas terakhir + mutasi sejak
 * tahun itu. Transaksi sebelum tahun jangkar (termasuk transaksi penyeimbang "Tanpa Jurnal") tidak ikut.
 */
class DashboardSaldoKasTest extends TestCase
{
    use RefreshDatabase;

    protected AccountingJournal $saldoAwal;
    protected DanaTransit $penyeimbang;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-09 10:00:00');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->seed(AccountingAccountSeeder::class);

        // Flag statis di-reset agar Pos Dana Khusus selalu ter-bootstrap, tak tergantung urutan test.
        $flag = new \ReflectionProperty(DanaTransit::class, 'specialFundsBootstrapped');
        $flag->setAccessible(true);
        $flag->setValue(null, false);
        DanaTransit::ensureSpecialFundAccounts();

        $this->saldoAwal = AccountingJournal::create([
            'transaction_date' => '2026-01-01',
            'reference_code' => 'SA-2026',
            'description' => 'Saldo Awal Tahun 2026',
            'is_opening' => true,
            'source_model' => 'Manual',
        ]);
        $this->isiSaldoAwal(5000000);

        // Tahun sebelumnya: tidak boleh memengaruhi saldo sekarang.
        $this->kas('masuk', 700000, '2025-06-01 09:00:00');
        $this->kas('keluar', 200000, '2025-07-01 09:00:00');
        $this->penyeimbang = $this->kas('masuk', 400000000, '2025-12-31 12:00:00', 'journal');

        // Tahun berjalan: +1.500.000 - 400.000 = +1.100.000.
        $this->kas('masuk', 1500000, '2026-02-10 09:00:00');
        $this->kas('keluar', 400000, '2026-11-20 09:00:00');
        $this->kas('masuk', 999999, '2026-03-01 09:00:00', 'all');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function isiSaldoAwal(float $kas): void
    {
        $kasId = AccountingAccount::where('code', '1.1.1')->value('id');
        $modalId = AccountingAccount::where('code', '3.1.3')->value('id');

        $this->saldoAwal->details()->delete();
        $this->saldoAwal->details()->create(['accounting_account_id' => $kasId, 'debit' => $kas, 'credit' => 0]);
        $this->saldoAwal->details()->create(['accounting_account_id' => $modalId, 'debit' => 0, 'credit' => $kas]);
    }

    protected function kas(string $jenis, float $jumlah, string $waktu, string $mode = 'none'): DanaTransit
    {
        return DanaTransit::create([
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'keterangan' => 'Kas ' . $jenis . ' ' . $waktu,
            'sumber' => 'manual',
            'accounting_account_id' => AccountingAccount::where('code', '2.1.1')->value('id'),
            'waktu_transaksi' => $waktu,
            'exclude_calculation' => false,
            'exclude_mode' => $mode,
        ]);
    }

    protected function dashboard(): \Illuminate\Testing\TestResponse
    {
        return $this->get(route('dashboard'))->assertOk();
    }

    protected function saldoDashboard(): float
    {
        return (float) $this->dashboard()->viewData('saldoTransit');
    }

    public function test_saldo_dashboard_adalah_saldo_awal_ditambah_mutasi_tahun_berjalan(): void
    {
        $res = $this->dashboard();

        $this->assertEquals(6100000.0, (float) $res->viewData('saldoTransit'));
        $res->assertSee('Saldo awal 2026 (Rp 5.000.000) + mutasi');
    }

    public function test_mengubah_transaksi_penyeimbang_tahun_lalu_tidak_mengubah_saldo_dashboard(): void
    {
        $sebelum = $this->saldoDashboard();

        $this->penyeimbang->update(['jumlah' => 123456789]);

        $this->assertEquals($sebelum, $this->saldoDashboard());
    }

    public function test_mengubah_saldo_awal_kas_mengubah_saldo_dashboard_sebesar_selisihnya(): void
    {
        $sebelum = $this->saldoDashboard();

        $this->isiSaldoAwal(3250000);

        $this->assertEquals($sebelum - 1750000, $this->saldoDashboard());
    }

    public function test_kas_bebas_adalah_saldo_dikurangi_dana_khusus(): void
    {
        $res = $this->dashboard();
        $danaKhusus = (float) $res->viewData('totalDanaKhususDashboard');

        $this->assertGreaterThan(0, $danaKhusus);
        $this->assertEquals(
            (float) $res->viewData('saldoTransit') - $danaKhusus,
            (float) $res->viewData('kasBebasDashboard')
        );
    }

    public function test_saldo_dashboard_sama_dengan_buku_kas_tanpa_filter(): void
    {
        // Transaksi bertanggal setelah hari ini ikut dihitung di keduanya.
        $this->kas('masuk', 250000, '2026-12-30 09:00:00');

        $bukuKas = $this->get(route('dana-transit.index'))->assertOk();

        $this->assertEquals(6350000.0, $this->saldoDashboard());
        $this->assertEquals((float) $bukuKas->viewData('saldoTransit'), $this->saldoDashboard());
    }
}
