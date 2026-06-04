<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ComprehensiveFinancialExport implements WithMultipleSheets
{
    protected $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function sheets(): array
    {
        return [
            new ReportExport('pdf.neraca', $this->data['neraca'], 'Neraca'),
            new ReportExport('pdf.shu', $this->data['shu'], 'SHU'),
            new ReportExport('pdf.ekuitas', $this->data['ekuitas'], 'Ekuitas'),
            new ReportExport('pdf.neraca-saldo', $this->data['neraca_saldo'], 'Neraca Saldo'),
        ];
    }
}
