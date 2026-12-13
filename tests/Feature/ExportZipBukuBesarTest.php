<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\User;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Export ZIP Buku Besar semua akun dikerjakan bertahap agar tidak kena 504. */
class ExportZipBukuBesarTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_bertahap_menghasilkan_satu_pdf_per_akun(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->seed(AccountingAccountSeeder::class);

        // Lebih dari 100 baris supaya tabel PDF terpecah.
        $kasId = AccountingAccount::where('code', '1.1.1')->value('id');
        $journal = AccountingJournal::create([
            'transaction_date' => '2026-03-01',
            'reference_code' => 'TES-1',
            'description' => 'Transaksi uji',
            'source_model' => 'Manual',
        ]);
        for ($i = 0; $i < 230; $i++) {
            $journal->details()->create(['accounting_account_id' => $kasId, 'debit' => 1000, 'credit' => 0]);
        }

        $params = ['start_date' => '2026-01-01', 'end_date' => '2026-11-30'];
        $job = null;
        $offset = 0;

        do {
            $res = $this->getJson(route('accounting.buku_besar.export_all', $params + array_filter([
                'job' => $job,
                'offset' => $offset,
            ])))->assertOk();
            $job = $res->json('job');
            $this->assertGreaterThan($offset, $res->json('next'));
            $offset = $res->json('next');
        } while ($offset < $res->json('total'));

        $res = $this->get(route('accounting.buku_besar.export_all', $params + ['job' => $job, 'download' => 1]))
            ->assertOk()
            ->assertDownload('Buku_Besar_Utama_Semua_Akun_01-01-2026_sd_30-11-2026.zip');

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        $this->assertSame(AccountingAccount::count(), $zip->numFiles);
        $zip->close();

        File::deleteDirectory(storage_path('app/temp/buku-besar-utama-' . $job));
    }

    public function test_job_tidak_boleh_berisi_path(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson(route('accounting.buku_besar.export_all', ['job' => '../../logs', 'download' => 1]))
            ->assertStatus(422);
    }
}
