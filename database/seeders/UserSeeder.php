<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Anggota;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Default Admin
        User::updateOrCreate(
            ['email' => 'admin@budiutama86.com'],
            [
                'name' => 'Admin Utama',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        // 2. Generate users for existing Anggota
        $anggotas = Anggota::all();
        foreach ($anggotas as $anggota) {
            if ($anggota->email) {
                User::updateOrCreate(
                    ['email' => $anggota->email],
                    [
                        'name' => $anggota->nama_anggota,
                        'password' => Hash::make('budiutama123'),
                        'role' => $anggota->jenis_anggota,
                        'anggota_id' => $anggota->id,
                    ]
                );
            }
        }
    }
}
