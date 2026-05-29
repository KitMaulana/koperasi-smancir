<?php

namespace App\Exports;

use App\Models\Anggota;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AnggotaExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    protected $statusFilter;
    protected $search;
    protected $rowNumber = 0;

    public function __construct($statusFilter = null, $search = null)
    {
        $this->statusFilter = $statusFilter;
        $this->search = $search;
    }

    public function collection()
    {
        $query = Anggota::query();

        if ($this->statusFilter == 'aktif') {
            $query->whereRaw("LOWER(status) = 'aktif'");
        } elseif ($this->statusFilter == 'nonaktif') {
            $query->whereRaw("LOWER(status) != 'aktif'");
        }

        if ($this->search) {
            $query->where('nama_anggota', 'like', '%' . $this->search . '%');
        }

        return $query->orderBy('nama_anggota', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'NO',
            'KODE ANGGOTA',
            'NAMA ANGGOTA',
            'JENIS KELAMIN',
            'JENIS ANGGOTA',
            'KELAS',
            'ALAMAT',
            'NO HP',
            'EMAIL',
            'STATUS'
        ];
    }

    public function map($row): array
    {
        $this->rowNumber++;
        return [
            $this->rowNumber,
            $row->kode_anggota,
            $row->nama_anggota,
            $row->jenis_kelamin,
            ucfirst($row->jenis_anggota),
            $row->kelas ?? '-',
            $row->alamat ?? '-',
            $row->no_hp ?? '-',
            $row->email ?? '-',
            ucfirst($row->status)
        ];
    }

    public function title(): string
    {
        if ($this->statusFilter == 'nonaktif') {
            return 'Mantan Anggota';
        }
        return 'Anggota Aktif';
    }
}
