<?php

namespace Tests\Feature;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PDF/Excel laporan mencantumkan periodenya, dan halaman pertama tidak kosong. */
class KopDanHalamanLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_neraca_lajur_mulai_di_halaman_pertama(): void
    {
        $kolom = ['ns_d', 'ns_k', 'ajp_d', 'ajp_k', 'nsd_d', 'nsd_k', 'lr_d', 'lr_k', 'nrc_d', 'nrc_k'];
        $baris = ['code' => '1.1.1', 'name' => 'Kas Utama'] + array_fill_keys($kolom, 234358025);

        // 17 akun dulu terdorong ke halaman 2; 23 akun adalah jumlah akun yang dipakai sekarang.
        foreach ([17, 23] as $jumlahAkun) {
            $pdf = Pdf::loadView('pdf.neraca-lajur', [
                'worksheet' => array_fill(0, $jumlahAkun, $baris),
                'totals' => array_fill_keys($kolom, 1),
                'shu' => 1, 'shu_d' => 1, 'shu_k' => 0,
                'selectedYear' => 2026, 'selectedMonth' => 3,
            ])->setPaper('a4', 'landscape');
            $pdf->output();

            $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count(), "$jumlahAkun akun");
        }
    }

    public function test_kop_laporan_menyebut_periodenya(): void
    {
        $kosong = ['totals' => array_fill_keys(['ns_d', 'ns_k', 'ajp_d', 'ajp_k', 'nsd_d', 'nsd_k', 'lr_d', 'lr_k', 'nrc_d', 'nrc_k'], 0)];

        $lajur = view('pdf.neraca-lajur', $kosong + [
            'worksheet' => [], 'shu' => 0, 'shu_d' => 0, 'shu_k' => 0, 'selectedYear' => 2026, 'selectedMonth' => 2,
        ])->render();
        $this->assertStringContainsString('Per 28 Februari 2026 (kumulatif s/d bulan Februari)', $lajur);

        $shu = view('pdf.shu', [
            'pendapatanBalances' => [], 'bebanBalances' => [], 'totalPendapatan' => 0, 'totalBeban' => 0, 'shu' => 0,
            'selectedYear' => 2026, 'selectedMonth' => null,
        ])->render();
        $this->assertStringContainsString('Periode: 1 Januari s/d 31 Desember 2026', $shu);

        $jurnal = view('pdf.jurnal', [
            'journals' => [], 'totalDebit' => 0, 'totalCredit' => 0, 'startDate' => '2026-03-01', 'endDate' => '2026-03-31',
        ])->render();
        $this->assertStringContainsString('Periode: 1 Maret 2026 s/d 31 Maret 2026', $jurnal);
    }

    public function test_semua_ekspor_akuntansi_bisa_diunduh(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->seed(AccountingAccountSeeder::class);

        $laporan = ['shu', 'ekuitas', 'neraca', 'neraca_saldo', 'neraca_lajur', 'neraca_komparatif', 'laporan_keseluruhan', 'jurnal', 'buku_besar'];

        foreach ($laporan as $nama) {
            foreach (['pdf', 'excel'] as $format) {
                $this->get(route("accounting.$nama.export", ['format' => $format, 'year' => 2026, 'month' => 3]))
                    ->assertOk()
                    ->assertDownload();
            }
        }
    }
}
