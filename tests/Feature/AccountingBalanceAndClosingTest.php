<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;
use App\Models\AccountingPeriod;
use App\Models\BukuKasModul;
use App\Models\BukuKasSeragam;
use App\Models\TahunAnggaran;
use App\Models\User;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingBalanceAndClosingTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdminUser(): User
    {
        return User::factory()->create([
            'role' => 'admin',
        ]);
    }

    protected function seedStandardAccounts(): void
    {
        $this->seed(AccountingAccountSeeder::class);

        AccountingAccount::updateOrCreate(
            ['code' => '3.1.4'],
            [
                'name' => 'Dana Cadangan',
                'type' => 'Ekuitas',
                'normal_balance' => 'kredit',
            ]
        );

        AccountingAccount::updateOrCreate(
            ['code' => '3.1.5'],
            [
                'name' => 'Alokasi Pembagian SHU (Cadangan Dana)',
                'type' => 'Ekuitas',
                'normal_balance' => 'debit',
            ]
        );
    }

    protected function postJournal(string $date, string $ref, string $desc, array $lines, array $extra = []): AccountingJournal
    {
        $journal = AccountingJournal::create(array_merge([
            'transaction_date' => $date,
            'reference_code' => $ref,
            'description' => $desc,
        ], $extra));

        foreach ($lines as [$code, $debit, $credit]) {
            $account = AccountingAccount::where('code', $code)->firstOrFail();
            AccountingJournalDetail::create([
                'accounting_journal_id' => $journal->id,
                'accounting_account_id' => $account->id,
                'debit' => $debit,
                'credit' => $credit,
            ]);
        }

        return $journal;
    }

    public function test_contra_equity_appears_on_debit_in_trial_balance_and_reduces_equity_in_financial_statements(): void
    {
        $this->actingAs($this->createAdminUser());
        $this->seedStandardAccounts();

        $this->postJournal('2025-01-15', 'JU-001', 'Setoran awal dan cadangan', [
            ['1.1.1', 100000000, 0],
            ['2.1.1', 0, 40000000],
            ['3.1.4', 0, 60000000],
        ]);

        $this->postJournal('2025-03-10', 'JU-002', 'Realisasi alokasi cadangan dana', [
            ['3.1.5', 25000000, 0],
            ['1.1.1', 0, 25000000],
        ]);

        // 1. Neraca harus balance: Aset (75jt) == Kewajiban (40jt) + Ekuitas (60jt - 25jt = 35jt)
        $neracaResponse = $this->get(route('accounting.neraca', ['year' => 2025, 'month' => 0]));
        $neracaResponse->assertOk();
        $this->assertEquals(75000000.0, (float) $neracaResponse->viewData('totalAset'));
        $this->assertEquals(40000000.0, (float) $neracaResponse->viewData('totalKewajiban'));
        $this->assertEquals(35000000.0, (float) $neracaResponse->viewData('totalEkuitas'));
        $this->assertEquals(
            (float) $neracaResponse->viewData('totalAset'),
            (float) $neracaResponse->viewData('totalKewajiban') + (float) $neracaResponse->viewData('totalEkuitas')
        );
        $neracaResponse->assertSee('-25.000.000');
        $neracaResponse->assertSee('text-danger');

        // 2. Perubahan Ekuitas: Modal Akhir = 35jt & tampilkan kontra akun negatif
        $ekuitasResponse = $this->get(route('accounting.ekuitas', ['year' => 2025, 'month' => 0]));
        $ekuitasResponse->assertOk();
        $this->assertEquals(35000000.0, (float) $ekuitasResponse->viewData('modalAkhir'));
        $ekuitasResponse->assertSee('-25.000.000');
        $ekuitasResponse->assertSee('text-danger');

        // 3. Neraca Komparatif: harus menampilkan total Aset 75jt dan kontra ekuitas -25jt
        $komparatifResponse = $this->get(route('accounting.neraca_komparatif', ['year' => 2025, 'month' => 0]));
        $komparatifResponse->assertOk();
        $komparatifResponse->assertSee('75.000.000');
        $komparatifResponse->assertSee('-25.000.000');

        // 4. Laporan Keseluruhan: Neraca & Ekuitas konsisten
        $keseluruhanResponse = $this->get(route('accounting.laporan_keseluruhan', ['year' => 2025, 'month' => 0]));
        $keseluruhanResponse->assertOk();
        $compiled = $keseluruhanResponse->viewData('compiled');
        $this->assertEquals(75000000.0, (float) $compiled['neraca']['totalAset']);
        $this->assertEquals(
            75000000.0,
            (float) $compiled['neraca']['totalKewajiban'] + (float) $compiled['neraca']['totalEkuitas']
        );
        $this->assertEquals(35000000.0, (float) $compiled['ekuitas']['modalAkhir']);
        $keseluruhanResponse->assertSee('text-danger');

        // 5. Neraca Saldo & Neraca Lajur: 3.1.5 tetap di kolom Debit positif (bukan minus), D == K = 100jt
        $neracaSaldoResponse = $this->get(route('accounting.neraca_saldo', ['year' => 2025, 'month' => 0]));
        $neracaSaldoResponse->assertOk();
        $neracaSaldoResponse->assertSee('100.000.000');
        $neracaSaldoResponse->assertSee('25.000.000');

        $neracaLajurResponse = $this->get(route('accounting.neraca_lajur', ['year' => 2025, 'month' => 0]));
        $neracaLajurResponse->assertOk();
        $neracaLajurResponse->assertSee('25.000.000');
    }

    public function test_close_period_annual_profit_and_reverse_balance_avoid_negative_amounts_and_double_counting(): void
    {
        $this->actingAs($this->createAdminUser());
        $this->seedStandardAccounts();

        // Pendapatan utama +12jt
        $this->postJournal('2025-05-01', 'JU-101', 'Pendapatan jasa pinjaman', [
            ['1.1.1', 12000000, 0],
            ['4.1.1', 0, 12000000],
        ]);

        // Pendapatan lain-lain bersaldo terbalik (Debit 1jt)
        $this->postJournal('2025-06-01', 'JU-102', 'Koreksi/retur pendapatan lain', [
            ['4.1.2', 1000000, 0],
            ['1.1.1', 0, 1000000],
        ]);

        // Beban 4jt -> SHU = (12jt - 1jt) - 4jt = 7jt (Laba)
        $this->postJournal('2025-07-01', 'JU-103', 'Beban operasional ATK', [
            ['5.1.1', 4000000, 0],
            ['1.1.1', 0, 4000000],
        ]);

        // Pre-existing Closing journal (seharusnya diabaikan oleh closePeriod agar tidak double-counting)
        $this->postJournal('2025-12-31', 'CLS-2025-OLD', 'Jurnal penutup lama', [
            ['4.1.1', 999000, 0],
            ['3.1.3', 0, 999000],
        ], ['source_model' => 'Closing']);

        $response = $this->post(route('accounting.closing.store'), [
            'year' => 2025,
            'month' => 0,
        ]);
        $response->assertRedirect();

        $this->assertTrue(
            AccountingPeriod::where('year', 2025)->where('month', 0)->where('is_closed', true)->exists()
        );

        $closingJournal = AccountingJournal::with('details.account')
            ->where('source_model', 'Closing')
            ->whereYear('transaction_date', 2025)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertNotSame('CLS-2025-OLD', $closingJournal->reference_code);

        // Semua baris debit/kredit wajib non-negatif dan total D == total K
        foreach ($closingJournal->details as $detail) {
            $this->assertGreaterThanOrEqual(0, (float) $detail->debit);
            $this->assertGreaterThanOrEqual(0, (float) $detail->credit);
        }

        $totalDebit = $closingJournal->details->sum('debit');
        $totalCredit = $closingJournal->details->sum('credit');
        $this->assertEquals((float) $totalDebit, (float) $totalCredit);

        $byCode = $closingJournal->details->keyBy(fn ($d) => $d->account->code);
        // 4.1.1 ditutup di Debit 12jt (bukan 12jt - 999rb)
        $this->assertEquals(12000000.0, (float) $byCode['4.1.1']->debit);
        $this->assertEquals(0.0, (float) $byCode['4.1.1']->credit);

        // 4.1.2 (bersaldo debit 1jt) ditutup di Kredit 1jt positif (bukan Debit -1jt)
        $this->assertEquals(0.0, (float) $byCode['4.1.2']->debit);
        $this->assertEquals(1000000.0, (float) $byCode['4.1.2']->credit);

        // 5.1.1 ditutup di Kredit 4jt
        $this->assertEquals(0.0, (float) $byCode['5.1.1']->debit);
        $this->assertEquals(4000000.0, (float) $byCode['5.1.1']->credit);

        // Akun Ekuitas penampung SHU menerima Kredit 7jt (Laba)
        $equityDetail = $closingJournal->details->first(fn ($d) => $d->account->type === 'Ekuitas');
        $this->assertNotNull($equityDetail);
        $this->assertEquals(0.0, (float) $equityDetail->debit);
        $this->assertEquals(7000000.0, (float) $equityDetail->credit);
    }

    public function test_close_period_annual_loss_debits_equity_with_positive_amount(): void
    {
        $this->actingAs($this->createAdminUser());
        $this->seedStandardAccounts();

        $this->postJournal('2025-04-01', 'JU-201', 'Pendapatan kecil', [
            ['1.1.1', 3000000, 0],
            ['4.1.1', 0, 3000000],
        ]);

        $this->postJournal('2025-08-01', 'JU-202', 'Beban besar', [
            ['5.1.1', 10000000, 0],
            ['1.1.1', 0, 10000000],
        ]);

        $response = $this->post(route('accounting.closing.store'), [
            'year' => 2025,
            'month' => 0,
        ]);
        $response->assertRedirect();

        $closingJournal = AccountingJournal::with('details.account')
            ->where('source_model', 'Closing')
            ->whereYear('transaction_date', 2025)
            ->orderByDesc('id')
            ->firstOrFail();

        foreach ($closingJournal->details as $detail) {
            $this->assertGreaterThanOrEqual(0, (float) $detail->debit);
            $this->assertGreaterThanOrEqual(0, (float) $detail->credit);
        }

        $this->assertEquals(
            (float) $closingJournal->details->sum('debit'),
            (float) $closingJournal->details->sum('credit')
        );

        // Rugi 7jt -> Ekuitas harus di-Debit 7jt positif, Kredit 0
        $equityDetail = $closingJournal->details->first(fn ($d) => $d->account->type === 'Ekuitas');
        $this->assertNotNull($equityDetail);
        $this->assertEquals(7000000.0, (float) $equityDetail->debit);
        $this->assertEquals(0.0, (float) $equityDetail->credit);
    }

    public function test_buku_kas_seragam_and_modul_monthly_saldo_akhir_includes_saldo_awal(): void
    {
        $this->actingAs($this->createAdminUser());

        TahunAnggaran::create(['tahun' => '2025', 'jenis' => 'seragam', 'is_closed' => false]);
        TahunAnggaran::create(['tahun' => '2025', 'jenis' => 'modul', 'is_closed' => false]);

        // Januari: +500rb -100rb => Saldo Awal Februari = 400rb
        BukuKasSeragam::create([
            'tanggal' => '2025-01-10',
            'keterangan' => 'Saldo masuk Januari Seragam',
            'debit' => 500000,
            'kredit' => 100000,
            'tahun_anggaran' => '2025',
        ]);
        // Februari: +300rb -50rb => Mutasi Feb = +250rb, Saldo Akhir = 650rb
        $febSeragam = BukuKasSeragam::create([
            'tanggal' => '2025-02-05',
            'keterangan' => 'Transaksi Februari Seragam',
            'debit' => 300000,
            'kredit' => 50000,
            'tahun_anggaran' => '2025',
        ]);
        $febSeragam->saldo_berjalan = 650000;

        BukuKasModul::create([
            'tanggal' => '2025-01-10',
            'keterangan' => 'Saldo masuk Januari Modul',
            'debit' => 500000,
            'kredit' => 100000,
            'tahun_anggaran' => '2025',
        ]);
        $febModul = BukuKasModul::create([
            'tanggal' => '2025-02-05',
            'keterangan' => 'Transaksi Februari Modul',
            'debit' => 300000,
            'kredit' => 50000,
            'tahun_anggaran' => '2025',
        ]);
        $febModul->saldo_berjalan = 650000;

        $seragamRes = $this->get(route('seragam.kas.index', ['tahun_anggaran' => '2025', 'month' => 2]));
        $seragamRes->assertOk();
        $this->assertEquals(400000.0, (float) $seragamRes->viewData('saldoAwal'));
        $seragamRes->assertSee('400.000');
        $seragamRes->assertSee('650.000');

        $modulRes = $this->get(route('modul.kas.index', ['tahun_anggaran' => '2025', 'month' => 2]));
        $modulRes->assertOk();
        $this->assertEquals(400000.0, (float) $modulRes->viewData('saldoAwal'));
        $modulRes->assertSee('400.000');
        $modulRes->assertSee('650.000');

        $seragamPdfHtml = view('pdf.seragam-kas', [
            'kasData' => collect([$febSeragam]),
            'saldoAwal' => 400000,
            'title' => 'Buku Kas Penjualan Seragam',
            'subtitle' => 'Periode: Februari 2025',
            'month' => 2,
        ])->render();
        $this->assertStringContainsString('650.000', $seragamPdfHtml);

        $modulPdfHtml = view('pdf.modul-kas', [
            'kasData' => collect([$febModul]),
            'saldoAwal' => 400000,
            'title' => 'Buku Kas Penjualan Modul',
            'subtitle' => 'Periode: Februari 2025',
            'month' => 2,
        ])->render();
        $this->assertStringContainsString('650.000', $modulPdfHtml);
    }
}
