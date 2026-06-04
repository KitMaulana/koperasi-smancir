<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class SpmUserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ketua Koperasi
        User::updateOrCreate(
            ['email' => 'ketua@budiutama86.com'],
            [
                'name' => 'Ketua Koperasi (Budi Utama)',
                'password' => Hash::make('ketua123'),
                'password_plain' => 'ketua123',
                'role' => 'admin',
            ]
        );

        // 2. Sekretaris Koperasi
        User::updateOrCreate(
            ['email' => 'sekretaris@budiutama86.com'],
            [
                'name' => 'Sekretaris Koperasi',
                'password' => Hash::make('sekretaris123'),
                'password_plain' => 'sekretaris123',
                'role' => 'admin',
            ]
        );

        // 3. Bendahara Koperasi
        User::updateOrCreate(
            ['email' => 'bendahara@budiutama86.com'],
            [
                'name' => 'Bendahara Koperasi',
                'password' => Hash::make('bendahara123'),
                'password_plain' => 'bendahara123',
                'role' => 'admin_ksp',
            ]
        );
    }
}
