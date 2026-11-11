<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;
use App\Models\AccountingPeriod;
use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\DanaTransit;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Models\User;
use App\Services\AccountingService;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeracaLajurReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function actingAsAdmin(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);

        return $user;
    }

    protected function createGuru(string $kode, string $nama, string $status = 'aktif'): Anggota
    {
        return Anggota::create([
            'kode_anggota' => $kode,
            'nama_anggota' => $nama,
            'jenis_anggota' => 'guru',
            'status' => $status,
        ]);
    }

    public function test_topup_repair_migration_and_update_guard_protect_dana_cair_integrity(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $guru = $this->createGuru('2601099', 'Nofia Test');

        $parent = Pinjaman::create([
            'anggota_id' => $guru->id,
            'jumlah_pinjam' => 20000000,
            'lama_angsuran' => 20,
            'bunga' => 0,
            'status' => 'lunas',
            'tanggal_pinjam' => '2026-01-10',
            'dana_cair' => 20000000,
        ]);

        // Simulasikan kasus korup seperti Pinjaman #70:
        // jumlah_pinjam = 50.960.000, sisa_pokok_lama = 960.000 -> dana_cair seharusnya 50.000.000, tetapi tersimpan 50.960.000
        $topup = Pinjaman::create([
            'anggota_id' => $guru->id,
            'parent_pinjaman_id' => $parent->id,
            'jumlah_pinjam' => 50960000,
            'lama_angsuran' => 20,
            'bunga' => 0,
            'status' => 'berjalan',
            'tanggal_pinjam' => '2026-04-16',
            'sisa_pokok_lama' => 960000,
            'jasa_lama' => 100000,
            'terbayar_pokok_lama' => 0,
            'dana_cair' => 50960000,
        ]);

        $transit = DanaTransit::create([
            'jenis' => 'keluar',
            'jumlah' => 50960000,
            'keterangan' => 'Top-Up Pinjaman korup test',
            'sumber' => 'pinjaman',
            'referensi_id' => $topup->id,
            'waktu_transaksi' => '2026-04-16 05:06:07',
            'exclude_calculation' => false,
            'exclude_mode' => 'none',
        ]);

        app(AccountingService::class)->recordPinjamanTopup($topup, 50960000, 960000);

        $migration = require database_path('migrations/2026_11_11_000002_fix_corrupted_topup_dana_cair_and_journals.php');
        $migration->up();

        $topup->refresh();
        $transit->refresh();

        $this->assertEquals(50000000.0, (float) $topup->dana_cair);
        $this->assertEquals(50000000.0, (float) $transit->jumlah);

        $piutangId = AccountingAccount::where('code', '1.1.2')->value('id');
        $kasId = AccountingAccount::where('code', '1.1.1')->value('id');

        $journal = AccountingJournal::where('source_model', 'Pinjaman')
            ->where('source_id', $topup->id)
            ->firstOrFail();

        $this->assertEquals(50000000.0, (float) $journal->details()->where('accounting_account_id', $piutangId)->value('debit'));
        $this->assertEquals(50000000.0, (float) $journal->details()->where('accounting_account_id', $kasId)->value('credit'));

        // Guard update(): menolak nominal total top-up <= sisa_pokok_lama (960.000)
        $badUpdate = $this->put(route('pinjaman.update', $topup->id), [
            'jumlah_pinjam' => 960000,
            'lama_angsuran' => 20,
            'tanggal_pinjam' => '2026-04-16',
        ]);
        $badUpdate->assertSessionHas('error');
        $this->assertEquals(50960000.0, (float) $topup->fresh()->jumlah_pinjam);
        $this->assertEquals(50000000.0, (float) $topup->fresh()->dana_cair);
    }

    public function test_pinjaman_store_checks_tanggal_pinjam_for_closed_period_and_blocks_deleting_parent_with_topup(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $guru = $this->createGuru('2601098', 'Guru Period');

        AccountingPeriod::create([
            'year' => 2025,
            'month' => 0,
            'is_closed' => true,
            'closed_at' => now(),
        ]);

        // Tahun berjalan terbuka, tetapi tanggal_pinjam berada di tahun 2025 yang Closed -> harus ditolak
        $closedRes = $this->post(route('pinjaman.store'), [
            'anggota_id' => $guru->id,
            'jumlah_pinjam' => 5000000,
            'lama_angsuran' => 10,
            'tanggal_pinjam' => '2025-11-15',
        ]);
        $closedRes->assertSessionHas('error');
        $this->assertEquals(0, Pinjaman::count());

        // Buat parent loan + top-up di periode terbuka (2026), lalu cegah hapus parent selama top-up masih ada
        $parent = Pinjaman::create([
            'anggota_id' => $guru->id,
            'jumlah_pinjam' => 10000000,
            'lama_angsuran' => 10,
            'bunga' => 0,
            'status' => 'lunas',
            'tanggal_pinjam' => '2026-02-01',
            'dana_cair' => 10000000,
        ]);
        Pinjaman::create([
            'anggota_id' => $guru->id,
            'parent_pinjaman_id' => $parent->id,
            'jumlah_pinjam' => 15000000,
            'lama_angsuran' => 10,
            'bunga' => 0,
            'status' => 'berjalan',
            'tanggal_pinjam' => '2026-03-01',
            'sisa_pokok_lama' => 10000000,
            'jasa_lama' => 50000,
            'dana_cair' => 5000000,
        ]);

        $delParent = $this->delete(route('pinjaman.destroy', $parent->id));
        $delParent->assertSessionHas('error');
        $this->assertDatabaseHas('pinjamans', ['id' => $parent->id]);
    }

    public function test_deleting_anggota_cleans_linked_journals_and_dana_transits(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $guru = $this->createGuru('2601097', 'Guru Hapus');
        $svc = app(AccountingService::class);

        $simpanan = Simpanan::create([
            'anggota_id' => $guru->id,
            'jenis_transaksi' => 'masuk',
            'jenis_simpanan' => 'wajib',
            'jumlah' => 1000000,
            'waktu_transaksi' => '2026-01-05 10:00:00',
        ]);
        DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => 1000000,
            'keterangan' => 'Simpanan wajib',
            'sumber' => 'simpanan',
            'referensi_id' => $simpanan->id,
            'waktu_transaksi' => '2026-01-05 10:00:00',
        ]);
        $svc->recordSimpanan($simpanan);

        $pinjaman = Pinjaman::create([
            'anggota_id' => $guru->id,
            'jumlah_pinjam' => 5000000,
            'lama_angsuran' => 10,
            'bunga' => 0,
            'status' => 'berjalan',
            'tanggal_pinjam' => '2026-01-10',
            'dana_cair' => 5000000,
        ]);
        DanaTransit::create([
            'jenis' => 'keluar',
            'jumlah' => 5000000,
            'keterangan' => 'Pencairan pinjaman',
            'sumber' => 'pinjaman',
            'referensi_id' => $pinjaman->id,
            'waktu_transaksi' => '2026-01-10 10:00:00',
        ]);
        $svc->recordPinjaman($pinjaman);

        $angsuran = Angsuran::create([
            'pinjaman_id' => $pinjaman->id,
            'jumlah_bayar' => 550000,
            'bunga_jasa' => 50000,
            'pokok_angsuran' => 500000,
            'waktu_bayar' => '2026-02-10 10:00:00',
        ]);
        DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => 550000,
            'keterangan' => 'Angsuran',
            'sumber' => 'angsuran',
            'referensi_id' => $angsuran->id,
            'waktu_transaksi' => '2026-02-10 10:00:00',
        ]);
        $svc->recordAngsuran($angsuran);

        $this->assertEquals(3, AccountingJournal::count());
        $this->assertEquals(3, DanaTransit::count());

        $guru->delete();

        $this->assertEquals(0, AccountingJournal::withoutGlobalScopes()->count());
        $this->assertEquals(0, AccountingJournalDetail::withoutGlobalScopes()->count());
        $this->assertEquals(0, DanaTransit::count());
        $this->assertEquals(0, Simpanan::count());
        $this->assertEquals(0, Pinjaman::count());
        $this->assertEquals(0, Angsuran::count());
    }

    public function test_dana_transit_destroy_and_bulk_delete_protect_existing_member_sources(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $guru = $this->createGuru('2601096', 'Guru Protected Transit');
        $simpanan = Simpanan::create([
            'anggota_id' => $guru->id,
            'jenis_transaksi' => 'masuk',
            'jenis_simpanan' => 'sukarela',
            'jumlah' => 750000,
            'waktu_transaksi' => '2026-03-01 09:00:00',
        ]);
        $dt = DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => 750000,
            'keterangan' => 'Setor sukarela',
            'sumber' => 'simpanan',
            'referensi_id' => $simpanan->id,
            'waktu_transaksi' => '2026-03-01 09:00:00',
        ]);
        app(AccountingService::class)->recordSimpanan($simpanan);

        // Single delete ditolak saat Simpanan asal masih ada
        $resSingle = $this->delete(route('dana-transit.destroy', $dt->id));
        $resSingle->assertSessionHas('error');
        $this->assertDatabaseHas('dana_transits', ['id' => $dt->id]);
        $this->assertEquals(1, AccountingJournal::count());

        // Bulk delete juga melindungi row terhubung Simpanan/Pinjaman/Angsuran
        $resBulk = $this->post(route('dana-transit.bulk-action'), [
            'ids' => [$dt->id],
            'bulk_action' => 'delete',
        ]);
        $resBulk->assertSessionHas('error');
        $this->assertDatabaseHas('dana_transits', ['id' => $dt->id]);

        // Setelah Simpanan asal dihapus manual (orphan transit), barulah delete diizinkan
        $simpanan->delete();
        $resOrphanDel = $this->delete(route('dana-transit.destroy', $dt->id));
        $resOrphanDel->assertSessionHas('success');
        $this->assertDatabaseMissing('dana_transits', ['id' => $dt->id]);
        $this->assertEquals(0, AccountingJournal::count());
    }

    public function test_neraca_and_neraca_lajur_stay_consistent_with_closing_and_is_opening_override(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $kas = AccountingAccount::where('code', '1.1.1')->firstOrFail();
        $modalAwal = AccountingAccount::where('code', '3.1.3')->firstOrFail();
        $pendapatan = AccountingAccount::where('code', '4.1.1')->firstOrFail();
        $beban = AccountingAccount::where('code', '5.1.1')->firstOrFail();

        // Tahun 2025: modal 10jt, pendapatan 6jt, beban 1jt -> SHU = 5jt, Kas = 15jt
        $j1 = AccountingJournal::create(['transaction_date' => '2025-02-01', 'reference_code' => 'JU-2501', 'description' => 'Modal 2025']);
        $j1->details()->create(['accounting_account_id' => $kas->id, 'debit' => 10000000, 'credit' => 0]);
        $j1->details()->create(['accounting_account_id' => $modalAwal->id, 'debit' => 0, 'credit' => 10000000]);

        $j2 = AccountingJournal::create(['transaction_date' => '2025-05-01', 'reference_code' => 'JU-2502', 'description' => 'Pendapatan 2025']);
        $j2->details()->create(['accounting_account_id' => $kas->id, 'debit' => 6000000, 'credit' => 0]);
        $j2->details()->create(['accounting_account_id' => $pendapatan->id, 'debit' => 0, 'credit' => 6000000]);

        $j3 = AccountingJournal::create(['transaction_date' => '2025-06-01', 'reference_code' => 'JU-2503', 'description' => 'Beban 2025']);
        $j3->details()->create(['accounting_account_id' => $beban->id, 'debit' => 1000000, 'credit' => 0]);
        $j3->details()->create(['accounting_account_id' => $kas->id, 'debit' => 0, 'credit' => 1000000]);

        // Tutup buku 2025
        $this->post(route('accounting.closing.store'), ['year' => 2025, 'month' => 0]);

        // Neraca 2025 harus tetap seimbang (tidak mendobel SHU 2025 dari jurnal Closing 2025)
        $neraca2025 = $this->get(route('accounting.neraca', ['year' => 2025, 'month' => 0]));
        $neraca2025->assertOk();
        $this->assertEquals(15000000.0, (float) $neraca2025->viewData('totalAset'));
        $this->assertEquals(
            (float) $neraca2025->viewData('totalAset'),
            (float) $neraca2025->viewData('totalKewajiban') + (float) $neraca2025->viewData('totalEkuitas')
        );

        // Input Saldo Awal 2026 dua kali (menguji saldoAwalStore membersihkan detail lama sebelum membuat baru)
        $this->post(route('accounting.saldo_awal.store'), [
            'year' => 2026,
            'balances' => [
                $kas->id => ['debit' => 99000000, 'credit' => 0],
                $modalAwal->id => ['debit' => 0, 'credit' => 99000000],
            ],
        ])->assertSessionHas('success');

        $this->post(route('accounting.saldo_awal.store'), [
            'year' => 2026,
            'balances' => [
                $kas->id => ['debit' => 20000000, 'credit' => 0],
                $modalAwal->id => ['debit' => 0, 'credit' => 20000000],
            ],
        ])->assertSessionHas('success');

        $neraca2026 = $this->get(route('accounting.neraca', ['year' => 2026, 'month' => 0]));
        $neracaLajur2026 = $this->get(route('accounting.neraca_lajur', ['year' => 2026, 'month' => 0]));
        $neraca2026->assertOk();
        $neracaLajur2026->assertOk();

        // Baik Neraca 2026 maupun Neraca Lajur 2026 sama-sama membaca Kas = 20jt (tidak tersisa detail 99jt, tidak dobel dengan 2025)
        $kasNeraca = collect($neraca2026->viewData('asetLancarBalances'))->firstWhere('name', $kas->name)['saldo'] ?? 0;
        $kasWorksheet = collect($neracaLajur2026->viewData('worksheet'))->firstWhere('code', '1.1.1')['ns_d'] ?? 0;
        $this->assertEquals(20000000.0, (float) $kasNeraca);
        $this->assertEquals(20000000.0, (float) $kasWorksheet);
    }

    public function test_nonaktif_inclusion_audit_detection_and_one_click_reconciliation(): void
    {
        $this->actingAsAdmin();
        $this->seed(AccountingAccountSeeder::class);

        $svc = app(AccountingService::class);
        $kas = AccountingAccount::where('code', '1.1.1')->firstOrFail();
        $wajibAcc = AccountingAccount::where('code', '3.1.2')->firstOrFail();
        $sukarelaAcc = AccountingAccount::where('code', '2.1.1')->firstOrFail();

        $guruAktif = $this->createGuru('2601001', 'Guru Aktif Satu', 'aktif');
        $guruNonaktif = $this->createGuru('2601002', 'Guru Pensiun', 'nonaktif');

        // 1. Guru Nonaktif: Pokok 100rb, Wajib 500rb, Sukarela 300rb (lengkap dengan jurnal)
        foreach (['pokok' => 100000, 'wajib' => 500000, 'sukarela' => 300000] as $jenis => $nom) {
            $s = Simpanan::create([
                'anggota_id' => $guruNonaktif->id,
                'jenis_transaksi' => 'masuk',
                'jenis_simpanan' => $jenis,
                'jumlah' => $nom,
                'waktu_transaksi' => '2026-01-15 08:00:00',
            ]);
            DanaTransit::create([
                'jenis' => 'masuk',
                'jumlah' => $nom,
                'keterangan' => "Simp $jenis pensiun",
                'sumber' => 'simpanan',
                'referensi_id' => $s->id,
                'waktu_transaksi' => '2026-01-15 08:00:00',
            ]);
            $svc->recordSimpanan($s);
        }

        // Buku Besar Pembantu sekarang harus menampilkan guru nonaktif bertransaksi
        $bbpRes = $this->get(route('accounting.buku_besar_pembantu'));
        $bbpRes->assertOk();
        $this->assertTrue($bbpRes->viewData('guruList')->contains('id', $guruNonaktif->id));
        $bbpRes->assertSee('[Nonaktif]');

        // 2. Guru Aktif:
        // (a) Top-Up korup (+960.000 di 1.1.2)
        $pParent = Pinjaman::create([
            'anggota_id' => $guruAktif->id,
            'jumlah_pinjam' => 2000000,
            'lama_angsuran' => 10,
            'bunga' => 0,
            'status' => 'lunas',
            'tanggal_pinjam' => '2026-01-10',
            'dana_cair' => 2000000,
        ]);
        $svc->recordPinjaman($pParent);

        $pTopup = Pinjaman::create([
            'anggota_id' => $guruAktif->id,
            'parent_pinjaman_id' => $pParent->id,
            'jumlah_pinjam' => 10960000,
            'lama_angsuran' => 10,
            'bunga' => 0,
            'status' => 'berjalan',
            'tanggal_pinjam' => '2026-02-10',
            'sisa_pokok_lama' => 960000,
            'jasa_lama' => 10000,
            'dana_cair' => 10960000,
        ]);
        DanaTransit::create([
            'jenis' => 'keluar',
            'jumlah' => 10960000,
            'keterangan' => 'Top-up korup',
            'sumber' => 'pinjaman',
            'referensi_id' => $pTopup->id,
            'waktu_transaksi' => '2026-02-10 08:00:00',
        ]);
        $svc->recordPinjamanTopup($pTopup, 10960000, 960000);

        // (b) Pinjaman di-set exclude_mode = 'journal' (-5.000.000 di 1.1.2 GL)
        $pExcl = Pinjaman::create([
            'anggota_id' => $guruAktif->id,
            'jumlah_pinjam' => 5000000,
            'lama_angsuran' => 10,
            'bunga' => 0,
            'status' => 'berjalan',
            'tanggal_pinjam' => '2026-03-01',
            'dana_cair' => 5000000,
        ]);
        $dtExcl = DanaTransit::create([
            'jenis' => 'keluar',
            'jumlah' => 5000000,
            'keterangan' => 'Pinjaman dashboard saja',
            'sumber' => 'pinjaman',
            'referensi_id' => $pExcl->id,
            'waktu_transaksi' => '2026-03-01 08:00:00',
            'exclude_calculation' => false,
            'exclude_mode' => 'journal',
        ]);

        // (c) Simpanan Sukarela 200rb dengan exclude_mode = 'all' namun masih memiliki jurnal lama (stale journal)
        $sStale = Simpanan::create([
            'anggota_id' => $guruAktif->id,
            'jenis_transaksi' => 'masuk',
            'jenis_simpanan' => 'sukarela',
            'jumlah' => 200000,
            'waktu_transaksi' => '2026-03-05 08:00:00',
        ]);
        $dtStale = DanaTransit::create([
            'jenis' => 'masuk',
            'jumlah' => 200000,
            'keterangan' => 'Sukarela stale',
            'sumber' => 'simpanan',
            'referensi_id' => $sStale->id,
            'waktu_transaksi' => '2026-03-05 08:00:00',
            'exclude_calculation' => true,
            'exclude_mode' => 'all',
        ]);
        $svc->recordSimpanan($sStale);

        // (d) Jurnal yatim (orphan) di 2.1.1 sebesar 400.000 (misal simpanan lama terhapus)
        $orphanJournal = AccountingJournal::create([
            'transaction_date' => '2026-03-10',
            'reference_code' => 'JU-ORPHAN',
            'description' => 'Jurnal yatim simpanan',
            'source_model' => 'Simpanan',
            'source_id' => 999999,
        ]);
        $orphanJournal->details()->create(['accounting_account_id' => $kas->id, 'debit' => 400000, 'credit' => 0]);
        $orphanJournal->details()->create(['accounting_account_id' => $sukarelaAcc->id, 'debit' => 0, 'credit' => 400000]);

        // (e) Jurnal manual langsung ke 3.1.2 sebesar 150.000
        $manualJournal = AccountingJournal::create([
            'transaction_date' => '2026-03-15',
            'reference_code' => 'JU-MANUAL-312',
            'description' => 'Penyesuaian manual Simpanan Wajib',
            'source_model' => 'Manual',
        ]);
        $manualJournal->details()->create(['accounting_account_id' => $kas->id, 'debit' => 150000, 'credit' => 0]);
        $manualJournal->details()->create(['accounting_account_id' => $wajibAcc->id, 'debit' => 0, 'credit' => 150000]);

        // Cek halaman Rekapitulasi & Rekonsiliasi
        $res = $this->get(route('accounting.rekapitulasi_anggota', ['year' => 2026]));
        $res->assertOk();

        $summary = $res->viewData('reconciliationSummary');
        $nonaktifTotals = $res->viewData('nonaktifTotals');

        $this->assertEquals(1, $nonaktifTotals['count']);
        $this->assertEquals(100000.0, (float) $nonaktifTotals['simp_pokok']);
        $this->assertEquals(500000.0, (float) $nonaktifTotals['simp_wajib']);
        $this->assertEquals(300000.0, (float) $nonaktifTotals['simp_sukarela']);

        // 1.1.2: Member = (2.000.000 + 10.000.000 + 5.000.000) = 17.000.000; GL = (2.000.000 + 10.960.000) = 12.960.000 -> diff = -4.040.000
        $this->assertEquals(-4040000.0, (float) $summary['1.1.2']['diff_vs_all']);
        $this->assertEquals(0.0, (float) $summary['1.1.2']['residual_diff']);

        // 2.1.1: Member = 500.000, GL = 900.000 (+400.000 orphan)
        $this->assertEquals(400000.0, (float) $summary['2.1.1']['diff_vs_all']);
        $this->assertEquals(0.0, (float) $summary['2.1.1']['residual_diff']);

        // 3.1.2: Member = 500.000, GL = 650.000 (+150.000 manual JU)
        $this->assertEquals(150000.0, (float) $summary['3.1.2']['diff_vs_all']);
        $this->assertEquals(0.0, (float) $summary['3.1.2']['residual_diff']);

        // Export PDF & Excel harus berjalan tanpa error
        $this->get(route('accounting.rekapitulasi_anggota.export', ['format' => 'pdf', 'year' => 2026]))->assertOk();
        $this->get(route('accounting.rekapitulasi_anggota.export', ['format' => 'excel', 'year' => 2026]))->assertOk();

        // Eksekusi aksi perbaikan 1-klik:
        $this->post(route('accounting.rekapitulasi_anggota.reconcile'), [
            'action' => 'fix_topup_dana_cair',
            'model_id' => $pTopup->id,
        ])->assertSessionHas('success');

        $this->post(route('accounting.rekapitulasi_anggota.reconcile'), [
            'action' => 'restore_transit_journal',
            'transit_id' => $dtExcl->id,
        ])->assertSessionHas('success');

        $this->post(route('accounting.rekapitulasi_anggota.reconcile'), [
            'action' => 'restore_transit_journal',
            'transit_id' => $dtStale->id,
        ])->assertSessionHas('success');

        $this->post(route('accounting.rekapitulasi_anggota.reconcile'), [
            'action' => 'delete_orphan_journal',
            'journal_id' => $orphanJournal->id,
        ])->assertSessionHas('success');

        // Setelah sinkronisasi, 1.1.2, 2.1.1, 3.1.1, 4.1.1 harus benar-benar Rp 0!
        $afterRes = $this->get(route('accounting.rekapitulasi_anggota', ['year' => 2026]));
        $afterSummary = $afterRes->viewData('reconciliationSummary');

        $this->assertEquals(0.0, (float) $afterSummary['1.1.2']['diff_vs_all']);
        $this->assertEquals(0.0, (float) $afterSummary['2.1.1']['diff_vs_all']);
        $this->assertEquals(0.0, (float) $afterSummary['3.1.1']['diff_vs_all']);
        $this->assertEquals(0.0, (float) $afterSummary['4.1.1']['diff_vs_all']);

        // Pastikan PDF & screen Buku Besar Pembantu tidak menghilangkan tanda minus saat saldo negatif
        $negHtml = view('pdf.buku-besar-pembantu', [
            'title' => 'BUKU BESAR PEMBANTU',
            'subtitle' => 'Seluruh Periode',
            'selectedGuru' => $guruNonaktif,
            'entriesSimpananPokok' => collect(),
            'entriesSimpananWajib' => collect(),
            'entriesSimpananSukarela' => collect(),
            'entriesJasa' => collect(),
            'entriesAngsuranPokok' => collect(),
            'saldoPokok' => -25000,
            'saldoWajib' => 0,
            'saldoSukarela' => 0,
            'saldoJasa' => 0,
            'saldoAngsuran' => -50000,
        ])->render();
        $this->assertStringContainsString('-Rp 25.000', $negHtml);
        $this->assertStringContainsString('-Rp 50.000', $negHtml);
    }
}
