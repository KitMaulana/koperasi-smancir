<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\DanaTransit;
use App\Models\KasOpname;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\Carbon;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fitur Buku Kas: saldo berjalan, tab Alokasi Pos Dana, pembatasan "Tanpa Jurnal", Kas Opname, dan nama menu.
 */
class BukuKasFiturTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected int $kasId;
    protected int $modalAwalId;
    protected int $sukarelaId;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-09 10:00:00');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
        $this->seed(AccountingAccountSeeder::class);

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

    protected function saldoAwal(int $year, float $kas): void
    {
        $j = AccountingJournal::create([
            'transaction_date' => $year . '-01-01', 'reference_code' => 'SA-' . $year,
            'description' => 'Saldo Awal ' . $year, 'is_opening' => true, 'source_model' => 'Manual',
        ]);
        $j->details()->create(['accounting_account_id' => $this->kasId, 'debit' => $kas, 'credit' => 0]);
        $j->details()->create(['accounting_account_id' => $this->modalAwalId, 'debit' => 0, 'credit' => $kas]);
        $j->details()->create(['accounting_account_id' => $this->sukarelaId, 'debit' => 0, 'credit' => 0]);
    }

    protected function trx(string $jenis, float $jumlah, string $waktu, array $extra = []): DanaTransit
    {
        $row = DanaTransit::create(array_merge([
            'jenis' => $jenis, 'jumlah' => $jumlah, 'keterangan' => 'Trx ' . $jenis . ' ' . $waktu,
            'sumber' => 'manual', 'accounting_account_id' => $this->sukarelaId, 'waktu_transaksi' => $waktu,
            'exclude_calculation' => false, 'exclude_mode' => 'none',
        ], $extra));
        app(AccountingService::class)->recordDanaTransitManual($row);

        return $row;
    }

    protected function seedBuku(): array
    {
        $this->trx('keluar', 7000000, '2025-06-01 09:00:00');
        $this->saldoAwal(2026, 1000000);
        $a = $this->trx('masuk', 300000, '2026-03-10 09:00:00');
        $b = $this->trx('keluar', 100000, '2026-03-10 09:00:00'); // jam sama: urut id
        $c = $this->trx('masuk', 50000, '2026-12-05 09:00:00');
        $danaPendidikan = AccountingAccount::where('name', 'Dana Pendidikan')->value('id');
        $alok = $this->trx('masuk', 999000, '2026-04-01 09:00:00', [
            'sumber' => 'alokasi_shu', 'exclude_mode' => 'alokasi_dana', 'accounting_account_id' => $danaPendidikan,
        ]);

        return compact('a', 'b', 'c', 'alok');
    }

    // 1. Saldo berjalan ------------------------------------------------------------

    public function test_kolom_saldo_berjalan_seperti_buku_kas_dan_tidak_ikut_filter(): void
    {
        ['a' => $a, 'b' => $b, 'c' => $c] = $this->seedBuku();

        $res = $this->get(route('dana-transit.index', ['per_page' => 100]))->assertOk();
        $saldo = $res->viewData('saldoBerjalan');
        $this->assertEquals(1300000.0, $saldo[$a->id]['saldo']);
        $this->assertEquals(1200000.0, $saldo[$b->id]['saldo']);
        $this->assertEquals(1250000.0, $saldo[$c->id]['saldo']);
        $this->assertTrue($saldo[$c->id]['kas']);
        // Saldo baris terakhir = kartu saldo buku kas
        $this->assertEquals((float) $res->viewData('saldoTransit'), $saldo[$c->id]['saldo']);
        $res->assertSee('SALDO');

        // Dengan filter jenis "keluar", saldo baris tetap global (bukan dijumlah dari baris yang tampil)
        $filtered = $this->get(route('dana-transit.index', ['filter' => 'keluar', 'per_page' => 100]))->assertOk();
        $this->assertEquals(1200000.0, $filtered->viewData('saldoBerjalan')[$b->id]['saldo']);
    }

    public function test_baris_yang_tidak_mengubah_kas_ditandai(): void
    {
        $this->seedBuku();
        $ignored = $this->trx('masuk', 123000, '2026-05-01 09:00:00', ['exclude_mode' => 'all', 'exclude_calculation' => true]);

        $saldo = $this->get(route('dana-transit.index', ['per_page' => 100]))->viewData('saldoBerjalan');
        $this->assertFalse($saldo[$ignored->id]['kas']);
        $this->assertEquals(1200000.0, $saldo[$ignored->id]['saldo'], 'saldo tetap sama dengan transaksi kas sebelumnya');
    }

    // 2. Tab Alokasi Pos Dana --------------------------------------------------------

    public function test_alokasi_pos_dana_dipisah_ke_tab_sendiri(): void
    {
        ['a' => $a, 'alok' => $alok] = $this->seedBuku();

        $kas = $this->get(route('dana-transit.index', ['per_page' => 100]))->assertOk();
        $kasIds = collect($kas->viewData('transaksis')->items())->pluck('id');
        $this->assertTrue($kasIds->contains($a->id));
        $this->assertFalse($kasIds->contains($alok->id));
        $this->assertSame('kas', $kas->viewData('tab'));

        $alokasi = $this->get(route('dana-transit.index', ['tab' => 'alokasi', 'per_page' => 100]))->assertOk();
        $alokIds = collect($alokasi->viewData('transaksis')->items())->pluck('id');
        $this->assertTrue($alokIds->contains($alok->id));
        $this->assertFalse($alokIds->contains($a->id));
        $alokasi->assertSee('tidak mengubah saldo Buku Kas');
        $this->assertSame(
            $alokasi->viewData('tabCounts')['alokasi'],
            DanaTransit::alokasiNonKas()->count()
        );

        // Filter status "Alokasi Dana" otomatis membuka tab alokasi
        $this->assertSame('alokasi', $this->get(route('dana-transit.index', ['status_hitung' => 'alokasi_dana']))->viewData('tab'));
    }

    // 3. Tanpa Jurnal khusus Super Admin -----------------------------------------------

    public function test_status_tanpa_jurnal_hanya_untuk_super_admin(): void
    {
        $row = $this->trx('masuk', 10000, '2026-06-01 09:00:00');
        $ksp = User::factory()->create(['role' => 'admin_ksp']);
        $this->actingAs($ksp);

        $payload = [
            'kategori_pencatatan' => 'sirkulasi_kas', 'jenis' => 'masuk', 'waktu_transaksi' => '2026-06-02 09:00:00',
            'jumlah' => 5000, 'accounting_account_id' => $this->sukarelaId, 'exclude_mode' => 'journal', 'keterangan' => 'Tes',
        ];
        $before = DanaTransit::count();
        $this->post(route('dana-transit.store'), $payload)->assertSessionHas('error');
        $this->assertSame($before, DanaTransit::count());

        $this->patch(route('dana-transit.toggle-calculation', $row->id), ['exclude_mode' => 'journal'])->assertSessionHas('error');
        $this->post(route('dana-transit.bulk-action'), ['ids' => [$row->id], 'bulk_action' => 'journal'])->assertSessionHas('error');
        $this->assertSame('none', $row->fresh()->exclude_mode);

        $page = $this->get(route('dana-transit.index'))->assertOk();
        $this->assertFalse($page->viewData('isSuperAdmin'));

        // Super Admin boleh
        $this->actingAs($this->admin);
        $this->patch(route('dana-transit.toggle-calculation', $row->id), ['exclude_mode' => 'journal'])->assertSessionHas('success');
        $this->assertSame('journal', $row->fresh()->exclude_mode);

        // Baris yang sudah Tanpa Jurnal tetap boleh diedit admin lain tanpa mengubah statusnya
        $this->actingAs($ksp);
        $this->put(route('dana-transit.update', $row->id), array_merge($payload, [
            'waktu_transaksi' => '2026-06-01 09:00:00', 'jumlah' => 12000, 'keterangan' => 'Revisi',
        ]))->assertSessionHas('success');
        $this->assertEquals(12000.0, (float) $row->fresh()->jumlah);
    }

    public function test_peringatan_transaksi_tanpa_jurnal_tampil(): void
    {
        $this->seedBuku();
        $this->trx('masuk', 75000, '2026-06-01 09:00:00', ['exclude_mode' => 'journal']);

        $res = $this->get(route('dana-transit.index'))->assertOk();
        $this->assertSame(1, $res->viewData('tanpaJurnal')['count']);
        $res->assertSee('1 transaksi "Dashboard Saja (Tanpa Jurnal)"', false);
    }

    // 4. Kas Opname ----------------------------------------------------------------

    public function test_kas_opname_menghitung_fisik_dan_selisih_terhadap_buku_kas(): void
    {
        $this->seedBuku(); // saldo buku 9 Des 2026 = 1.250.000

        $this->get(route('kas-opname.index'))->assertOk()->assertSee('Kas Opname');
        $this->getJson(route('kas-opname.saldo', ['tanggal' => '2026-12-09']))
            ->assertOk()
            ->assertJson(['saldo_buku' => 1250000, 'saldo_neraca' => 1250000]);

        // Tunai 10 x 100rb + 4 x 50rb = 1.200.000, bank 30.000 -> fisik 1.230.000 (kurang 20.000)
        $this->post(route('kas-opname.store'), [
            'tanggal' => '2026-12-09',
            'pecahan' => [100000 => 10, 50000 => 4],
            'saldo_bank' => 30000,
            'catatan' => 'Dihitung bersama pengawas',
        ])->assertRedirect(route('kas-opname.index'))->assertSessionHas('warning');

        $op = KasOpname::firstOrFail();
        $this->assertEquals(1200000.0, $op->total_tunai);
        $this->assertEquals(1230000.0, $op->saldo_fisik);
        $this->assertEquals(1250000.0, $op->saldo_buku);
        $this->assertEquals(-20000.0, $op->selisih);
        $this->assertSame('kurang', $op->status);
        $this->assertSame(['100000' => 10, '50000' => 4], $op->rincian_pecahan);

        $this->get(route('kas-opname.print', $op))->assertOk()->assertSee('BERITA ACARA KAS OPNAME')->assertSee('KURANG');

        // Halaman Buku Kas menampilkan opname terakhir
        $this->get(route('dana-transit.index'))->assertSee('Fisik kurang Rp 20.000');
    }

    public function test_kas_opname_cocok_dan_tanggal_lalu_memakai_saldo_tanggal_itu(): void
    {
        $this->seedBuku();

        $this->post(route('kas-opname.store'), ['tanggal' => '2026-03-31', 'saldo_bank' => 1200000])
            ->assertSessionHas('success');
        $op = KasOpname::firstOrFail();
        $this->assertEquals(1200000.0, $op->saldo_buku);
        $this->assertSame('cocok', $op->status);
    }

    public function test_kas_opname_validasi_dan_hak_akses(): void
    {
        $this->post(route('kas-opname.store'), ['tanggal' => '2026-12-09'])->assertSessionHas('error');
        $this->post(route('kas-opname.store'), ['tanggal' => '2026-12-31', 'saldo_bank' => 1000])->assertSessionHasErrors('tanggal');
        $this->assertSame(0, KasOpname::count());

        $this->post(route('kas-opname.store'), ['tanggal' => '2026-12-09', 'saldo_bank' => 1000]);
        $op = KasOpname::firstOrFail();

        $this->actingAs(User::factory()->create(['role' => 'admin_ksp']));
        $this->delete(route('kas-opname.destroy', $op))->assertSessionHas('error');
        $this->assertSame(1, KasOpname::count());

        $this->actingAs(User::factory()->create(['role' => 'guru']));
        $this->get(route('kas-opname.index'))->assertForbidden();
        $this->post(route('kas-opname.store'), ['tanggal' => '2026-12-09', 'saldo_bank' => 1000])->assertForbidden();

        $this->actingAs($this->admin);
        $this->delete(route('kas-opname.destroy', $op))->assertSessionHas('success');
        $this->assertSame(0, KasOpname::count());
    }

    public function test_kas_opname_tidak_membuat_jurnal(): void
    {
        $this->seedBuku();
        $journals = AccountingJournal::withoutGlobalScopes()->count();

        $this->post(route('kas-opname.store'), ['tanggal' => '2026-12-09', 'saldo_bank' => 999]);

        $this->assertSame($journals, AccountingJournal::withoutGlobalScopes()->count());
    }

    // 5. Nama menu ----------------------------------------------------------------

    public function test_nama_menu_dan_judul_buku_kas(): void
    {
        $this->get(route('dana-transit.index'))
            ->assertOk()
            ->assertSee('Buku Kas (Dana Transit)')
            ->assertSee('Kas Opname');
    }
}
