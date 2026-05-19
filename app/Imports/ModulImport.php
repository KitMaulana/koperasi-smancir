<?php

namespace App\Imports;

use App\Models\PenjualanModul;
use App\Models\SettingModulPelajaran;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ModulImport implements ToModel, WithHeadingRow
{
    protected $settingId;
    protected $jenisList;

    public function __construct($settingId)
    {
        $this->settingId = $settingId;
        $setting = SettingModulPelajaran::findOrFail($settingId);
        $this->jenisList = $setting->getJenisModulList();
    }

    public function model(array $row)
    {
        $nama = $row['nama_siswa'] ?? $row['nama'] ?? null;
        if (!$nama) {
            return null;
        }

        $details = [];
        foreach ($this->jenisList as $jenis) {
            $details[$jenis] = ['beli' => false];
        }

        return new PenjualanModul([
            'setting_id'     => $this->settingId,
            'nisn'           => $row['nisn'] ?? null,
            'nama_siswa'     => $nama,
            'asal_smp'       => $row['asal_smp'] ?? null,
            'jalur_masuk'    => $row['jalur_masuk'] ?? null,
            'detail_modul'   => $details,
        ]);
    }
}
