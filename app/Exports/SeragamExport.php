<?php

namespace App\Exports;

use App\Models\PenjualanSeragam;
use App\Models\SettingPenjualanSeragam;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class SeragamExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    protected $settingId;
    protected $setting;
    protected $jenisList;
    protected $rowNumber = 0;

    public function __construct($settingId)
    {
        $this->settingId = $settingId;
        $this->setting = SettingPenjualanSeragam::findOrFail($settingId);
        $this->jenisList = $this->setting->getJenisSeragamList();
    }

    public function collection()
    {
        return PenjualanSeragam::where('setting_id', $this->settingId)
            ->with(['pembayarans', 'setting'])
            ->orderBy('nama_siswa', 'asc')
            ->get();
    }

    public function headings(): array
    {
        $heads = ['NO', 'NAMA SISWA', 'ASAL SMP', 'JALUR MASUK', 'KELAS', 'L/P'];
        
        foreach ($this->jenisList as $jenis) {
            $heads[] = strtoupper($jenis) . ' (UKURAN)';
            $heads[] = strtoupper($jenis) . ' (DIBAGIKAN)';
        }

        $heads[] = 'BELI PAKET';
        $heads[] = 'HARGA TARGET';
        $heads[] = 'TOTAL BAYAR';
        $heads[] = 'SISA HUTANG';
        $heads[] = 'STATUS';

        return $heads;
    }

    public function map($row): array
    {
        $this->rowNumber++;
        $data = [
            $this->rowNumber,
            $row->nama_siswa,
            $row->asal_smp,
            $row->jalur_masuk,
            $row->kelas,
            $row->jenis_kelamin,
        ];

        foreach ($this->jenisList as $jenis) {
            $detail = $row->getSeragamDetail($jenis);
            $data[] = $detail['ukuran'] ?? '';
            $data[] = ($detail['status'] ?? false) ? 'Ya' : 'Belum';
        }

        $target = $row->getTargetTagihan();
        $totalBayar = $row->totalTerbayar();
        $sisaHutang = $row->getSisaHutang();

        $data[] = $row->beli_paket ? 'PAKET' : 'SATUAN';
        $data[] = $target;
        $data[] = $totalBayar;
        $data[] = $sisaHutang;
        $data[] = ($target > 0 && $totalBayar >= $target) ? 'LUNAS' : ($target > 0 ? 'BELUM LUNAS' : '-');

        return $data;
    }

    public function title(): string
    {
        return 'Seragam ' . $this->setting->tahun_pelajaran;
    }
}
