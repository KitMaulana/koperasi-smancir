<?php

namespace App\Imports;

use App\Models\Anggota;
use App\Models\User;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AnggotaImport implements ToModel, WithHeadingRow
{
    public $skipped = [];

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // Mengecek ketersediaan kode anggota (mandatory). Kalau kosong, tidak di-insert.
        $kode = $row['kode_anggota'] ?? $row['no_anggota'] ?? null;
        if (!$kode) {
            return null;
        }

        // Skip jika kode_anggota sudah ada di database
        if (Anggota::where('kode_anggota', $kode)->exists()) {
            $this->skipped[] = "Kode '{$kode}' sudah ada, data dilewati.";
            return null;
        }

        // Skip jika email sudah ada di tabel anggotas atau users
        $email = $row['email'] ?? null;
        if (!empty($email)) {
            if (Anggota::where('email', $email)->exists() || User::where('email', $email)->exists()) {
                $nama = $row['nama_anggota'] ?? $row['nama'] ?? $kode;
                $this->skipped[] = "Email '{$email}' ({$nama}) sudah terdaftar, data dilewati.";
                return null;
            }
        }

        // Konversi jenis_kelamin agar sesuai constraint DB (L/P)
        $jk = $row['jenis_kelamin'] ?? null;
        if ($jk) {
            $jk = strtolower(trim($jk));
            if (in_array($jk, ['laki-laki', 'laki', 'l', 'male'])) {
                $jk = 'L';
            } elseif (in_array($jk, ['perempuan', 'wanita', 'p', 'female'])) {
                $jk = 'P';
            } else {
                $jk = null;
            }
        }

        // Password dari CSV, fallback ke default
        $password = $row['password'] ?? null;

        $anggota = new Anggota([
            'kode_anggota'  => $kode,
            'nama_anggota'  => $row['nama_anggota'] ?? $row['nama'] ?? null,
            'jenis_anggota' => $row['jenis_anggota'] ?? 'siswa',
            'jenis_kelamin' => $jk,
            'kelas'         => $row['kelas'] ?? null,
            'alamat'        => $row['alamat'] ?? null,
            'no_hp'         => $row['no_hp'] ?? null,
            'email'         => $email,
            'status'        => $row['status'] ?? 'aktif',
        ]);

        // Set custom password if provided (will be used in Anggota::created event)
        if (!empty($password)) {
            $anggota->customPassword = $password;
        }

        return $anggota;
    }
}
