<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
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

/**
 * Baris Buku Kas yang berasal dari Angsuran / Pinjaman / Simpanan tidak boleh diubah tanggal, nominal, atau
 * jenisnya dari Buku Kas, karena jurnalnya dibuat dari data asal (kasus JU-1498).
 */
class KunciBarisSumberBukuKasTest extends TestCase
{
    use RefreshDatabase;

    protected Angsuran $angsuran;
    protected DanaTransit $baris;
    protected int $akunId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->seed(AccountingAccountSeeder::class);
        $this->akunId = AccountingAccount::where('code', '1.1.2')->value('id');

        $guru = Anggota::create(['kode_anggota' => 'G001', 'nama_anggota' => 'Guru Uji', 'jenis_anggota' => 'guru', 'status' => 'aktif']);
        $pinjaman = Pinjaman::create([
            'anggota_id' => $guru->id, 'jumlah_pinjam' => 10000000, 'lama_angsuran' => 10, 'bunga' => 0,
            'status' => 'berjalan', 'tanggal_pinjam' => '2026-01-10', 'dana_cair' => 10000000,
        ]);
        $this->angsuran = Angsuran::create([
            'pinjaman_id' => $pinjaman->id, 'jumlah_bayar' => 1530000, 'bunga_jasa' => 160000,
            'pokok_angsuran' => 1370000, 'waktu_bayar' => '2026-05-25 12:09:55',
        ]);
        app(AccountingService::class)->recordAngsuran($this->angsuran);
        $this->baris = $this->barisSumber('angsuran', $this->angsuran->id, 1530000, '2026-05-25 12:09:55');
    }

    protected function barisSumber(string $sumber, int $referensiId, float $jumlah, string $waktu, string $jenis = 'masuk'): DanaTransit
    {
        return DanaTransit::create([
            'jenis' => $jenis, 'jumlah' => $jumlah, 'keterangan' => 'Baris ' . $sumber, 'sumber' => $sumber,
            'referensi_id' => $referensiId, 'waktu_transaksi' => $waktu,
            'exclude_calculation' => false, 'exclude_mode' => 'none',
        ]);
    }

    /** Isian form edit apa adanya (datetime-local tanpa detik), dengan sebagian nilai diganti. */
    protected function ubah(DanaTransit $baris, array $ganti = [])
    {
        return $this->put(route('dana-transit.update', $baris->id), $ganti + [
            'jenis' => $baris->jenis,
            'jumlah' => $baris->jumlah,
            'waktu_transaksi' => date('Y-m-d\TH:i', strtotime($baris->waktu_transaksi)),
            'accounting_account_id' => $this->akunId,
            'exclude_mode' => 'none',
            'keterangan' => $baris->keterangan,
        ]);
    }

    protected function tanggalJurnalAngsuran(): string
    {
        return substr((string) AccountingJournal::where('source_model', 'Angsuran')
            ->where('source_id', $this->angsuran->id)->firstOrFail()->transaction_date, 0, 10);
    }

    public function test_tanggal_nominal_dan_jenis_baris_angsuran_tidak_bisa_diubah_dari_buku_kas(): void
    {
        foreach ([
            'tanggal' => ['waktu_transaksi' => '2025-05-25T12:09'],
            'nominal' => ['jumlah' => 1000000],
            'jenis' => ['jenis' => 'keluar'],
        ] as $apa => $ganti) {
            $this->ubah($this->baris, $ganti)->assertSessionHas('error', fn ($p) => str_contains($p, "ditolak: $apa"));

            $baris = $this->baris->fresh();
            $this->assertSame('2026-05-25 12:09:55', (string) $baris->waktu_transaksi);
            $this->assertEquals(1530000.0, (float) $baris->jumlah);
            $this->assertSame('masuk', $baris->jenis);
            $this->assertSame('2026-05-25', $this->tanggalJurnalAngsuran());
        }
    }

    public function test_keterangan_baris_angsuran_tetap_bisa_diubah_tanpa_menggeser_waktu(): void
    {
        $this->ubah($this->baris, ['keterangan' => 'Angsuran Mei'])->assertSessionHas('success');

        $baris = $this->baris->fresh();
        $this->assertSame('Angsuran Mei', $baris->keterangan);
        $this->assertSame('2026-05-25 12:09:55', (string) $baris->waktu_transaksi);
        $this->assertSame('2026-05-25', $this->tanggalJurnalAngsuran());
    }

    public function test_edit_angsuran_tetap_mengubah_buku_kas_dan_jurnal_bersamaan(): void
    {
        $this->put(route('pinjaman.angsuran.update', $this->angsuran->id), [
            'jumlah_bayar' => 1530000, 'bunga_jasa' => 160000, 'pokok_angsuran' => 1370000,
            'waktu_bayar' => '2025-12-30T12:09',
        ])->assertSessionHas('success');

        $this->assertSame('2025-12-30', substr((string) $this->baris->fresh()->waktu_transaksi, 0, 10));
        $this->assertSame('2025-12-30', $this->tanggalJurnalAngsuran());
    }

    public function test_baris_pinjaman_dan_simpanan_juga_dikunci(): void
    {
        $pinjaman = $this->angsuran->pinjaman;
        $simpanan = Simpanan::create([
            'anggota_id' => $pinjaman->anggota_id, 'jenis_transaksi' => 'masuk', 'jenis_simpanan' => 'wajib',
            'jumlah' => 100000, 'waktu_transaksi' => '2026-03-05 08:00:00',
        ]);

        foreach ([
            $this->barisSumber('pinjaman', $pinjaman->id, 10000000, '2026-01-10 00:00:00', 'keluar'),
            $this->barisSumber('simpanan', $simpanan->id, 100000, '2026-03-05 08:00:00'),
        ] as $baris) {
            $this->ubah($baris, ['jumlah' => 5])->assertSessionHas('error');
            $this->assertEquals((float) $baris->jumlah, (float) $baris->fresh()->jumlah);
        }
    }

    public function test_baris_manual_dan_baris_yang_data_asalnya_sudah_hilang_tetap_bisa_diubah(): void
    {
        $manual = $this->barisSumber('manual', 0, 50000, '2026-02-01 08:00:00');
        $yatim = $this->barisSumber('angsuran', 999999, 70000, '2026-02-02 08:00:00');

        foreach ([$manual, $yatim] as $baris) {
            $this->ubah($baris, ['jumlah' => 80000])->assertSessionHas('success');
            $this->assertEquals(80000.0, (float) $baris->fresh()->jumlah);
        }
    }

    public function test_halaman_buku_kas_menandai_hanya_baris_yang_punya_data_asal(): void
    {
        $yatim = $this->barisSumber('angsuran', 999999, 70000, '2026-02-02 08:00:00');

        $res = $this->get(route('dana-transit.index'))->assertOk();

        $this->assertArrayHasKey($this->baris->id, $res->viewData('barisTerkunci'));
        $this->assertArrayNotHasKey($yatim->id, $res->viewData('barisTerkunci'));
        $res->assertSee('Jenis, tanggal, dan nominal dikunci');
    }
}
