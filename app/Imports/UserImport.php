<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UserImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        if (!isset($row['email'])) {
            return null;
        }

        $passwordPlain = $row['password'] ?? 'budiutama123';
        $passwordHash = Hash::make($passwordPlain);

        return new User([
            'name'     => $row['name'] ?? $row['nama'] ?? 'User',
            'email'    => $row['email'],
            'role'     => $row['role'] ?? 'siswa',
            'password' => $passwordHash,
            'password_plain' => $passwordPlain,
        ]);
    }
}
