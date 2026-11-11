<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\DanaTransit;
use App\Models\User;
use App\Services\AccountingService;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DanaTransitKasBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected function actingAsAdmin(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);

        return $user;
    }

    public function test_dana_transit_index_excludes_kas_utama_from_modal_opposing_accounts_and_flags_legacy_row(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $kasAcc = AccountingAccount::where('code', '1.1.1')->firstOrFail();

        DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => 289965525,
            'keterangan' => 'SALDO AWAL LAMA',
            'sumber' => 'manual',
            'accounting_account_id' => $kasAcc->id,
            'waktu_transaksi' => '2026-01-01 10:26:00',
            'exclude_calculation' => false,
            'exclude_mode' => 'none',
        ]);

        $response = $this->get(route('dana-transit.index'));
        $response->assertOk();

        $opposingAccounts = $response->viewData('opposingAccounts');
        $this->assertFalse($opposingAccounts->contains('code', '1.1.1'));
        $this->assertFalse($opposingAccounts->contains('code', DanaTransit::CONTRA_ALLOCATION_ACCOUNT['code']));

        $response->assertSee('Lawan akun 1.1.1 = efek Rp 0 di Neraca');
        $response->assertSee('Wajib Ubah: 1.1.1 Kas Utama tidak boleh menjadi Lawan Akun');
    }

    public function test_store_and_update_reject_kas_utama_and_contra_shu_as_opposing_account(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $kasAcc = AccountingAccount::where('code', '1.1.1')->firstOrFail();
        $contraAcc = AccountingAccount::firstOrCreate(
            ['code' => DanaTransit::CONTRA_ALLOCATION_ACCOUNT['code']],
            [
                'name' => DanaTransit::CONTRA_ALLOCATION_ACCOUNT['name'],
                'type' => DanaTransit::CONTRA_ALLOCATION_ACCOUNT['type'],
                'normal_balance' => DanaTransit::CONTRA_ALLOCATION_ACCOUNT['normal_balance'],
            ]
        );
        $modalAwalAcc = AccountingAccount::where('code', '3.1.3')->firstOrFail();

        $resKas = $this->post(route('dana-transit.store'), [
            'kategori_pencatatan' => 'sirkulasi_kas',
            'jenis' => 'masuk',
            'waktu_transaksi' => '2026-01-01 10:26:00',
            'jumlah' => 289965525,
            'accounting_account_id' => $kasAcc->id,
            'exclude_mode' => 'none',
            'keterangan' => 'SALDO AWAL',
        ]);
        $resKas->assertRedirect();
        $resKas->assertSessionHas('error');
        $this->assertDatabaseCount('dana_transits', 0);
        $this->assertDatabaseCount('accounting_journals', 0);

        $resContra = $this->post(route('dana-transit.store'), [
            'kategori_pencatatan' => 'sirkulasi_kas',
            'jenis' => 'masuk',
            'waktu_transaksi' => '2026-01-01 10:26:00',
            'jumlah' => 5000000,
            'accounting_account_id' => $contraAcc->id,
            'exclude_mode' => 'none',
            'keterangan' => 'Tes akun kontra',
        ]);
        $resContra->assertRedirect();
        $resContra->assertSessionHas('error');
        $this->assertDatabaseCount('dana_transits', 0);

        // Create valid row first, then attempt invalid update to 1.1.1
        $this->post(route('dana-transit.store'), [
            'kategori_pencatatan' => 'sirkulasi_kas',
            'jenis' => 'masuk',
            'waktu_transaksi' => '2026-01-01 10:26:00',
            'jumlah' => 289965525,
            'accounting_account_id' => $modalAwalAcc->id,
            'exclude_mode' => 'none',
            'keterangan' => 'SALDO AWAL KAS 2026',
        ])->assertSessionHas('success');

        $row = DanaTransit::firstOrFail();
        $resUpdate = $this->put(route('dana-transit.update', $row->id), [
            'kategori_pencatatan' => 'sirkulasi_kas',
            'jenis' => 'masuk',
            'waktu_transaksi' => '2026-01-01 10:26:00',
            'jumlah' => 289965525,
            'accounting_account_id' => $kasAcc->id,
            'exclude_mode' => 'none',
            'keterangan' => 'SALDO AWAL KAS 2026',
        ]);
        $resUpdate->assertRedirect();
        $resUpdate->assertSessionHas('error');
        $this->assertEquals($modalAwalAcc->id, $row->fresh()->accounting_account_id);
    }

    public function test_saldo_awal_kas_with_modal_awal_increases_kas_utama_on_neraca_and_service_blocks_self_contra(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $kasAcc = AccountingAccount::where('code', '1.1.1')->firstOrFail();
        $modalAwalAcc = AccountingAccount::where('code', '3.1.3')->firstOrFail();

        // Guard pada AccountingService langsung jika dipaksa dengan 1.1.1
        $selfRow = DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => 1000000,
            'keterangan' => 'Paksa 1.1.1',
            'sumber' => 'manual',
            'accounting_account_id' => $kasAcc->id,
            'waktu_transaksi' => '2026-01-01 09:00:00',
            'exclude_calculation' => false,
            'exclude_mode' => 'none',
        ]);
        app(AccountingService::class)->recordDanaTransitManual($selfRow);
        $this->assertDatabaseCount('accounting_journals', 0);

        // Input Saldo Awal Kas yang benar memakai Lawan Akun 3.1.3 Modal Awal Tahun
        $res = $this->post(route('dana-transit.store'), [
            'kategori_pencatatan' => 'sirkulasi_kas',
            'jenis' => 'masuk',
            'waktu_transaksi' => '2026-01-01 10:26:00',
            'jumlah' => 289965525,
            'accounting_account_id' => $modalAwalAcc->id,
            'exclude_mode' => 'none',
            'keterangan' => 'SALDO AWAL KAS 2026',
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $neraca = $this->get(route('accounting.neraca', ['year' => 2026, 'month' => 0]));
        $neraca->assertOk();

        $asetLancar = collect($neraca->viewData('asetLancarBalances'))->keyBy('code');
        $ekuitas = collect($neraca->viewData('ekuitasBalances'))->keyBy('code');

        $this->assertEquals(289965525.0, (float) $asetLancar['1.1.1']['saldo']);
        $this->assertEquals(289965525.0, (float) $ekuitas['3.1.3']['saldo']);
        $this->assertEquals(
            (float) $neraca->viewData('totalAset'),
            (float) $neraca->viewData('totalKewajiban') + (float) $neraca->viewData('totalEkuitas')
        );
    }

    public function test_migration_repairs_legacy_manual_masuk_1_1_1_dana_transit_row_and_updates_neraca(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $kasAcc = AccountingAccount::where('code', '1.1.1')->firstOrFail();
        $modalAwalAcc = AccountingAccount::where('code', '3.1.3')->firstOrFail();

        // Simulasikan kondisi existing user: DanaTransit masuk memakai 1.1.1 + jurnal self-contra 1.1.1 vs 1.1.1
        $legacyRow = DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => 289965525,
            'keterangan' => 'SALDO AWAL',
            'sumber' => 'manual',
            'accounting_account_id' => $kasAcc->id,
            'waktu_transaksi' => '2026-01-01 10:26:00',
            'exclude_calculation' => false,
            'exclude_mode' => 'none',
        ]);

        $brokenJournal = AccountingJournal::create([
            'transaction_date' => '2026-01-01 10:26:00',
            'reference_code' => 'JU-0001',
            'description' => 'Dana Transit (Masuk) - SALDO AWAL',
            'source_model' => 'DanaTransit',
            'source_id' => $legacyRow->id,
        ]);
        $brokenJournal->details()->create([
            'accounting_account_id' => $kasAcc->id,
            'debit' => 289965525,
            'credit' => 0,
        ]);
        $brokenJournal->details()->create([
            'accounting_account_id' => $kasAcc->id,
            'debit' => 0,
            'credit' => 289965525,
        ]);

        // Sebelum migrasi: Kas Utama di Neraca bernilai 0 (saling meniadakan)
        $beforeNeraca = $this->get(route('accounting.neraca', ['year' => 2026, 'month' => 0]));
        $beforeAset = collect($beforeNeraca->viewData('asetLancarBalances'))->keyBy('code');
        $this->assertFalse($beforeAset->has('1.1.1'));

        // Jalankan migrasi perbaikan
        $migration = require database_path('migrations/2026_11_11_000001_fix_self_contra_kas_in_dana_transits.php');
        $migration->up();

        $this->assertEquals($modalAwalAcc->id, $legacyRow->fresh()->accounting_account_id);

        $repairedJournal = AccountingJournal::with('details.account')
            ->where('source_model', 'DanaTransit')
            ->where('source_id', $legacyRow->id)
            ->firstOrFail();

        $byCode = $repairedJournal->details->keyBy(fn ($d) => $d->account->code);
        $this->assertEquals(289965525.0, (float) $byCode['1.1.1']->debit);
        $this->assertEquals(0.0, (float) $byCode['1.1.1']->credit);
        $this->assertEquals(0.0, (float) $byCode['3.1.3']->debit);
        $this->assertEquals(289965525.0, (float) $byCode['3.1.3']->credit);

        // Sesudah migrasi: Kas Utama bertambah 289.965.525 di Neraca
        $afterNeraca = $this->get(route('accounting.neraca', ['year' => 2026, 'month' => 0]));
        $afterAset = collect($afterNeraca->viewData('asetLancarBalances'))->keyBy('code');
        $this->assertEquals(289965525.0, (float) $afterAset['1.1.1']['saldo']);
        $this->assertEquals(289965525.0, (float) $afterNeraca->viewData('totalEkuitas'));
    }
}
