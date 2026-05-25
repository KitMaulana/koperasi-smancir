<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update waktu_bayar for existing records using created_at's time component if time is 00:00:00
        $angsurans = \App\Models\Angsuran::all();
        foreach ($angsurans as $angsuran) {
            $waktuBayar = $angsuran->waktu_bayar;
            if ($waktuBayar) {
                // Parse date-time
                $formatted = \Carbon\Carbon::parse($waktuBayar);
                if ($formatted->hour === 0 && $formatted->minute === 0 && $formatted->second === 0) {
                    // Use the time component from created_at
                    $createdAt = \Carbon\Carbon::parse($angsuran->created_at);
                    $formatted->hour($createdAt->hour)->minute($createdAt->minute)->second($createdAt->second);
                    $newWaktu = $formatted->format('Y-m-d H:i:s');

                    $angsuran->update([
                        'waktu_bayar' => $newWaktu
                    ]);

                    // Sync corresponding DanaTransit as well!
                    \App\Models\DanaTransit::where('sumber', 'angsuran')
                        ->where('referensi_id', $angsuran->id)
                        ->update([
                            'waktu_transaksi' => $newWaktu
                        ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data corrections are typically not reversible.
    }
};
