<?php

namespace App\Imports;

use App\Models\SeragamWaSiswa;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SeragamWaSiswaImport implements ToModel, WithHeadingRow
{
    private $settingId;

    public function __construct($settingId = null)
    {
        $this->settingId = $settingId;
    }

    public function model(array $row)
    {
        $nama = $row['nama_lengkap'] ?? $row['nama'] ?? null;
        if (!$nama) {
            return null;
        }

        $jalur = $row['jalur_pendaftaran'] ?? $row['jalur'] ?? '-';
        $waAnak = $row['no_whatsapp_anak'] ?? $row['no_wa_anak'] ?? $row['wa_anak'] ?? null;
        $waOrtu = $row['no_whatsapp_orang_tua'] ?? $row['no_wa_ortu'] ?? $row['wa_ortu'] ?? null;

        return new SeragamWaSiswa([
            'setting_id'         => $this->settingId,
            'nama_lengkap'       => $nama,
            'jalur_pendaftaran'  => $jalur,
            'no_wa_anak'         => $waAnak,
            'no_wa_ortu'         => $waOrtu,
        ]);
    }
}
