<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\User;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** Selisih Neraca Lajur vs rekap anggota diberi keterangan di layar, PDF, dan Excel. */
class KeteranganSelisihTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->seed(AccountingAccountSeeder::class);

        // Jurnal langsung ke Simpanan Pokok tanpa data simpanan anggota = selisih Rp 25.000.
        $journal = AccountingJournal::create([
            'transaction_date' => '2026-03-10',
            'reference_code' => 'JM-UJI',
            'description' => 'Koreksi manual simpanan pokok',
            'source_model' => 'Manual',
        ]);
        $journal->details()->create(['accounting_account_id' => AccountingAccount::where('code', '1.1.1')->value('id'), 'debit' => 25000, 'credit' => 0]);
        $journal->details()->create(['accounting_account_id' => AccountingAccount::where('code', '3.1.1')->value('id'), 'debit' => 0, 'credit' => 25000]);
    }

    public function test_keterangan_tampil_di_halaman_rekap(): void
    {
        $this->get(route('accounting.rekapitulasi_anggota', ['year' => 2026]))
            ->assertOk()
            ->assertSee('Keterangan selisih 3.1.1')
            ->assertSee('Jurnal langsung ke Buku Besar tanpa data simpanan/pinjaman anggota')
            ->assertSee('id="temuan-3-1-1"', false);
    }

    public function test_keterangan_dan_rincian_ikut_di_pdf(): void
    {
        $data = $this->get(route('accounting.rekapitulasi_anggota', ['year' => 2026]))->original->getData();
        $html = view('pdf.rekapitulasi-anggota', $data)->render();

        $this->assertStringContainsString('Keterangan 3.1.1: Jurnal langsung ke Buku Besar', $html);
        $this->assertStringContainsString('Rincian Keterangan Selisih', $html);
        $this->assertStringContainsString('JM-UJI', $html);
        $this->get(route('accounting.rekapitulasi_anggota.export', ['format' => 'pdf', 'year' => 2026]))->assertDownload();
    }

    public function test_excel_punya_sheet_keterangan_selisih(): void
    {
        $res = $this->get(route('accounting.rekapitulasi_anggota.export', ['format' => 'excel', 'year' => 2026]))
            ->assertDownload();

        $book = IOFactory::load($res->baseResponse->getFile()->getPathname());
        $this->assertSame(['REKAP ANGGOTA VS NERACA LAJUR', 'Keterangan Selisih'], $book->getSheetNames());

        $isi = json_encode($book->getSheetByName('Keterangan Selisih')->toArray());
        $this->assertStringContainsString('JM-UJI', $isi);
    }
}
