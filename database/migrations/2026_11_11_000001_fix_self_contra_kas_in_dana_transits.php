<?php

use App\Models\AccountingAccount;
use App\Models\DanaTransit;
use App\Services\AccountingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbaiki transaksi Dana Transit manual masuk yang terlanjur memilih 1.1.1 (Kas Utama) sebagai Lawan Akun.
     */
    public function up(): void
    {
        $kasId = AccountingAccount::where('code', '1.1.1')->value('id');
        $modalAwalId = AccountingAccount::where('code', '3.1.3')->value('id');

        if (!$kasId || !$modalAwalId) {
            return;
        }

        $accountingService = app(AccountingService::class);

        DB::transaction(function () use ($kasId, $modalAwalId, $accountingService) {
            $brokenRows = DanaTransit::where('accounting_account_id', $kasId)->get();

            foreach ($brokenRows as $row) {
                // Hapus jurnal lama yang Debit 1.1.1 & Kredit 1.1.1 (net 0)
                $accountingService->deleteJournal('DanaTransit', $row->id);

                if ($row->sumber === 'manual' && $row->jenis === 'masuk') {
                    $row->accounting_account_id = $modalAwalId;
                    $row->save();
                    $accountingService->recordDanaTransitManual($row);
                }
            }
        });
    }

    public function down(): void
    {
        // Perbaikan data satu arah; tidak perlu mengembalikan jurnal kontra-diri yang keliru.
    }
};
