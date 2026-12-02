<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AccountingAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            ['code' => '1.1.1', 'name' => 'Kas Utama', 'type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['code' => '1.1.2', 'name' => 'Piutang Pinjaman Guru', 'type' => 'Aset Lancar', 'normal_balance' => 'debit'],
            ['code' => '1.2.1', 'name' => 'Tanah', 'type' => 'Aset Tetap', 'normal_balance' => 'debit'],
            ['code' => '1.2.2', 'name' => 'Bangunan', 'type' => 'Aset Tetap', 'normal_balance' => 'debit'],
            ['code' => '1.2.3', 'name' => 'Peralatan Kantor', 'type' => 'Aset Tetap', 'normal_balance' => 'debit'],
            ['code' => '2.1.1', 'name' => 'Simpanan Sukarela Guru', 'type' => 'Kewajiban', 'normal_balance' => 'kredit'],
            ['code' => '3.1.1', 'name' => 'Simpanan Pokok', 'type' => 'Ekuitas', 'normal_balance' => 'kredit'],
            ['code' => '3.1.2', 'name' => 'Simpanan Wajib Guru', 'type' => 'Ekuitas', 'normal_balance' => 'kredit'],
            ['code' => '3.1.3', 'name' => 'Modal Awal Tahun', 'type' => 'Ekuitas', 'normal_balance' => 'kredit'],
            ['code' => '3.1.6', 'name' => 'SHU Tahun Lalu (Belum Dibagi)', 'type' => 'Ekuitas', 'normal_balance' => 'kredit'],
            ['code' => '4.1.1', 'name' => 'Pendapatan Jasa Pinjaman', 'type' => 'Pendapatan', 'normal_balance' => 'kredit'],
            ['code' => '5.1.1', 'name' => 'Beban ATK / Kantor', 'type' => 'Beban', 'normal_balance' => 'debit'],
            ['code' => '5.1.2', 'name' => 'Beban Lain-lain', 'type' => 'Beban', 'normal_balance' => 'debit'],
            ['code' => '4.1.2', 'name' => 'Pendapatan Lain-lain', 'type' => 'Pendapatan', 'normal_balance' => 'kredit'],
        ];

        foreach ($accounts as $account) {
            \App\Models\AccountingAccount::updateOrCreate(
                ['code' => $account['code']],
                $account
            );
        }
    }
}
