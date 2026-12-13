<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Rekapitulasi anggota + sheet terpisah berisi rincian penyebab selisih untuk admin/auditor. */
class RekapAnggotaExport implements WithMultipleSheets
{
    public function __construct(private array $data)
    {
    }

    public function sheets(): array
    {
        return [
            // Rincian punya sheet sendiri agar kolom teks panjang tidak merusak lebar kolom rekap.
            new ReportExport('pdf.rekapitulasi-anggota', $this->data + ['tanpaRincian' => true], 'Rekapitulasi Anggota'),
            new class($this->data) implements FromView, WithTitle, WithColumnWidths, WithStyles {
                public function __construct(private array $data)
                {
                }

                public function view(): View
                {
                    return view('exports.rekap-keterangan-selisih', $this->data);
                }

                public function title(): string
                {
                    return 'Keterangan Selisih';
                }

                public function columnWidths(): array
                {
                    return ['A' => 6, 'B' => 90, 'C' => 18, 'D' => 18, 'E' => 18];
                }

                public function styles(Worksheet $sheet)
                {
                    $sheet->getStyle('B1:B' . $sheet->getHighestRow())->getAlignment()->setWrapText(true);
                }
            },
        ];
    }
}
