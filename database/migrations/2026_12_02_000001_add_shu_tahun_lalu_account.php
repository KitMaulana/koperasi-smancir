<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akun 3.1.6 "SHU Tahun Lalu (Belum Dibagi)" — penampung SHU/defisit dari Jurnal Penutup tahunan.
 * Sebelumnya jurnal penutup memakai 3.1.2 (Simpanan Wajib Guru) sehingga SHU tercampur simpanan anggota.
 *
 * Idempoten: tidak membuat ulang bila kode 3.1.6 atau nama yang sama sudah ada. Tidak menyentuh data transaksi.
 */
return new class extends Migration
{
    private const CODE = '3.1.6';
    private const NAME = 'SHU Tahun Lalu (Belum Dibagi)';

    public function up(): void
    {
        if (! Schema::hasTable('accounting_accounts')) {
            return;
        }
        $exists = DB::table('accounting_accounts')
            ->where('code', self::CODE)
            ->orWhere('name', self::NAME)
            ->exists();
        if ($exists) {
            return;
        }

        DB::table('accounting_accounts')->insert([
            'code' => self::CODE,
            'name' => self::NAME,
            'type' => 'Ekuitas',
            'normal_balance' => 'kredit',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('accounting_accounts')) {
            return;
        }
        // Hanya hapus bila belum dipakai jurnal mana pun (jangan pernah menghapus akun bertransaksi).
        $acc = DB::table('accounting_accounts')->where('code', self::CODE)->where('name', self::NAME)->first();
        if ($acc && ! DB::table('accounting_journal_details')->where('accounting_account_id', $acc->id)->exists()) {
            DB::table('accounting_accounts')->where('id', $acc->id)->delete();
        }
    }
};
