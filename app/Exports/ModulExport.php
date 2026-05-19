<?php

namespace App\Exports;

use App\Models\PenjualanModul;
use App\Models\SettingModulPelajaran;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ModulExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    protected $settingId;
    protected $setting;
    protected $jenisList;
    protected $rowNumber = 0;

    public function __construct($settingId)
    {
        $this->settingId = $settingId;
        $this->setting = SettingModulPelajaran::findOrFail($settingId);
        $this->jenisList = $this->setting->getJenisModulList();
    }

    public function collection()
    {
        return PenjualanModul::where('setting_id', $this->settingId)
            ->with(['pembayarans', 'setting'])
            ->orderBy('nama_siswa', 'asc')
            ->get();
    }

    public function headings(): array
    {
        $heads = ['NO', 'NAMA SISWA', 'ASAL SMP', 'JALUR MASUK', 'KELAS', 'L/P'];

        foreach ($this->jenisList as $jenis) {
            $heads[] = strtoupper($jenis) . ' (BELI)';
        }

        $heads[] = 'BELI PAKET';
        $heads[] = 'JML MODUL SATUAN';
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
            $detail = $row->getModulDetail($jenis);
            $data[] = ($detail['beli'] ?? false) ? 'Ya' : 'Tidak';
        }

        $target = $row->getTargetTagihan();
        $totalBayar = $row->totalTerbayar();
        $sisaHutang = $row->getSisaHutang();

        $data[] = $row->beli_paket ? 'PAKET' : 'SATUAN';
        $data[] = $row->beli_paket ? '-' : $row->jumlah_modul_satuan;
        $data[] = $target;
        $data[] = $totalBayar;
        $data[] = $sisaHutang;
        $data[] = ($target > 0 && $totalBayar >= $target) ? 'LUNAS' : ($target > 0 ? 'BELUM LUNAS' : '-');

        return $data;
    }

    public function title(): string
    {
        return 'Modul ' . $this->setting->tahun_pelajaran;
    }
}
