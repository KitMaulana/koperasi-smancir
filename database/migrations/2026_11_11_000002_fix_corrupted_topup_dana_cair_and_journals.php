<?php

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;
use App\Models\AccountingPeriod;
use App\Models\DanaTransit;
use App\Models\Pinjaman;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbaiki nominal dana_cair pada pinjaman Top-Up yang terlanjur tersimpan sebesar jumlah_pinjam (belum dikurangi sisa_pokok_lama),
     * beserta baris DanaTransit dan jurnal akuntansinya (jika periode masih terbuka).
     */
    public function up(): void
    {
        $kasId = AccountingAccount::where('code', '1.1.1')->value('id');
        $piutangId = AccountingAccount::where('code', '1.1.2')->value('id');

        DB::transaction(function () use ($kasId, $piutangId) {
            $topups = Pinjaman::withoutGlobalScopes()
                ->whereNotNull('parent_pinjaman_id')
                ->whereNotNull('sisa_pokok_lama')
                ->where('sisa_pokok_lama', '>', 0)
                ->get();

            foreach ($topups as $pinjaman) {
                $oldDanaCair = (float) $pinjaman->dana_cair;
                $expectedDanaCair = (float) $pinjaman->jumlah_pinjam - (float) $pinjaman->sisa_pokok_lama;

                // Hanya perbaiki data korup yang persis menyimpan jumlah_pinjam sebagai dana_cair
                if ($expectedDanaCair <= 0) {
                    continue;
                }
                if (abs($oldDanaCair - (float) $pinjaman->jumlah_pinjam) >= 0.01) {
                    continue;
                }
                if (abs($oldDanaCair - $expectedDanaCair) < 0.01) {
                    continue;
                }
                if (AccountingPeriod::isClosed($pinjaman->tanggal_pinjam)) {
                    continue;
                }

                $pinjaman->dana_cair = $expectedDanaCair;
                $pinjaman->save();

                $transit = DanaTransit::where('sumber', 'pinjaman')
                    ->where('referensi_id', $pinjaman->id)
                    ->first();
                if ($transit && abs((float) $transit->jumlah - $oldDanaCair) < 0.01) {
                    $transit->jumlah = $expectedDanaCair;
                    $transit->save();
                }

                if (!$kasId || !$piutangId) {
                    continue;
                }

                $journals = AccountingJournal::withoutGlobalScopes()
                    ->where('source_model', 'Pinjaman')
                    ->where('source_id', $pinjaman->id)
                    ->get();

                foreach ($journals as $journal) {
                    $piutangDetail = AccountingJournalDetail::withoutGlobalScopes()
                        ->where('accounting_journal_id', $journal->id)
                        ->where('accounting_account_id', $piutangId)
                        ->first();
                    $kasDetail = AccountingJournalDetail::withoutGlobalScopes()
                        ->where('accounting_journal_id', $journal->id)
                        ->where('accounting_account_id', $kasId)
                        ->first();

                    if (
                        $piutangDetail && $kasDetail
                        && abs((float) $piutangDetail->debit - $oldDanaCair) < 0.01
                        && abs((float) $kasDetail->credit - $oldDanaCair) < 0.01
                    ) {
                        $piutangDetail->debit = $expectedDanaCair;
                        $piutangDetail->save();

                        $kasDetail->credit = $expectedDanaCair;
                        $kasDetail->save();
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Perbaikan integritas dana_cair Top-Up satu arah; tidak mengembalikan nilai korup.
    }
};
