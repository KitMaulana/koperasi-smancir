<?php

namespace App\Imports;

use App\Models\PenjualanSeragam;
use App\Models\SettingPenjualanSeragam;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SeragamImport implements ToModel, WithHeadingRow
{
    protected $settingId;
    protected $jenisList;

    public function __construct($settingId)
    {
        $this->settingId = $settingId;
        $setting = SettingPenjualanSeragam::findOrFail($settingId);
        $this->jenisList = $setting->getJenisSeragamList();
    }

    public function model(array $row)
    {
        $nama = $row['nama_siswa'] ?? $row['nama'] ?? null;
        if (!$nama) {
            return null;
        }

        // Build empty detail_seragam
        $details = [];
        foreach ($this->jenisList as $jenis) {
            $details[$jenis] = ['ukuran' => '', 'status' => false];
        }

        return new PenjualanSeragam([
            'setting_id'     => $this->settingId,
            'nisn'           => $row['nisn'] ?? null,
            'nama_siswa'     => $nama,
            'asal_smp'       => $row['asal_smp'] ?? null,
            'jalur_masuk'    => $row['jalur_masuk'] ?? null,
            'detail_seragam' => $details,
        ]);
    }
}
