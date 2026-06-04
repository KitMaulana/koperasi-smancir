@extends('pdf.layout', ['title' => 'SIMULASI PERHITUNGAN PAJAK KOPERASI', 'subtitle' => 'Tahun Pajak / Buku ' . $selectedYear])

@section('content')
<h4 style="margin: 0 0 10px 0; border-bottom: 1px solid #ddd; padding-bottom: 5px; color: #111;">I. PARAMETER KEUANGAN & REKONSILIASI FISKAL</h4>
<table style="width: 100%; margin-bottom: 25px;">
    <thead>
        <tr>
            <th width="50%" style="text-align: left;">DESKRIPSI PARAMETER</th>
            <th width="50%" style="text-align: right;">NOMINAL (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Peredaran Bruto / Omzet Komersial</td>
            <td class="text-end fw-bold">{{ number_format($revenue, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>SHU Komersial Sebelum Pajak</td>
            <td class="text-end fw-bold">{{ number_format($shu, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="padding-left: 15px; color: #555;">Koreksi Fiskal Positif (+)</td>
            <td class="text-end" style="color: #555;">{{ number_format($koreksiPositif, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="padding-left: 15px; color: #555;">Koreksi Fiskal Negatif (-)</td>
            <td class="text-end" style="color: #555;">{{ number_format($koreksiNegatif, 0, ',', '.') }}</td>
        </tr>
        <tr class="bg-light fw-bold" style="font-size: 11px;">
            <td>Penghasilan Kena Pajak (PKP)</td>
            <td class="text-end text-primary" style="font-size: 11px;">{{ number_format($pkp, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<h4 style="margin: 0 0 10px 0; border-bottom: 1px solid #ddd; padding-bottom: 5px; color: #111;">II. DETAIL ESTIMASI PAJAK DAN SANKSI ADMINISTRASI</h4>

<table style="width: 100%; margin-bottom: 25px;">
    <thead>
        <tr>
            <th width="50%" style="text-align: left;">SKEMA 1: PPh Final (PP 55/2022)</th>
            <th width="50%" style="text-align: right;">SKEMA 2: Tarif Umum PPh Badan (Pasal 31E)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td style="vertical-align: top; padding: 8px;">
                <table style="width: 100%; border: none; margin: 0;">
                    <tr style="border: none;">
                        <td style="border: none; padding: 3px;">PPh Final Terutang (0.5%):</td>
                        <td class="text-end fw-bold" style="border: none; padding: 3px;">Rp {{ number_format($pphFinal, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border: none;">
                        <td style="border: none; padding: 3px; color: #555;">Denda Lapor SPT:</td>
                        <td class="text-end" style="border: none; padding: 3px; color: #555;">Rp {{ number_format($totalDendaLapor, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border: none;">
                        <td style="border: none; padding: 3px; color: #555;">Sanksi Bunga ({{ $bulanTerlambatBayar }} Bln &times; {{ $bungaRate * 100 }}%):</td>
                        <td class="text-end" style="border: none; padding: 3px; color: #555;">Rp {{ number_format($sanksiBungaFinal, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border: none; border-top: 1px solid #ddd;">
                        <td style="border: none; padding: 5px 3px; font-weight: bold;">Grand Total Pembayaran:</td>
                        <td class="text-end text-success" style="border: none; padding: 5px 3px; font-weight: bold; font-size: 12px;">Rp {{ number_format($totalBayarFinal, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
            <td style="vertical-align: top; padding: 8px;">
                <table style="width: 100%; border: none; margin: 0;">
                    <tr style="border: none;">
                        <td style="border: none; padding: 3px;">PPh 31E Terutang:</td>
                        <td class="text-end fw-bold" style="border: none; padding: 3px;">Rp {{ number_format($pph31e, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border: none;">
                        <td style="border: none; padding: 3px; color: #555;">Denda Lapor SPT:</td>
                        <td class="text-end" style="border: none; padding: 3px; color: #555;">Rp {{ number_format($totalDendaLapor, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border: none;">
                        <td style="border: none; padding: 3px; color: #555;">Sanksi Bunga ({{ $bulanTerlambatBayar }} Bln &times; {{ $bungaRate * 100 }}%):</td>
                        <td class="text-end" style="border: none; padding: 3px; color: #555;">Rp {{ number_format($sanksiBunga31e, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border: none; border-top: 1px solid #ddd;">
                        <td style="border: none; padding: 5px 3px; font-weight: bold;">Grand Total Pembayaran:</td>
                        <td class="text-end text-primary" style="border: none; padding: 5px 3px; font-weight: bold; font-size: 12px;">Rp {{ number_format($totalBayar31e, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </tbody>
</table>

@if($totalDendaLapor > 0 || $bulanTerlambatBayar > 0)
<h4 style="margin: 0 0 10px 0; border-bottom: 1px solid #ddd; padding-bottom: 5px; color: #111;">Rincian Sanksi & Keterlambatan:</h4>
<ul style="margin: 0 0 20px 0; padding-left: 20px; font-size: 9.5px; color: #555; line-height: 1.5;">
    @if($dendaLaporBadan > 0) <li>Denda Pasal 7 KUP: Keterlambatan SPT Tahunan PPh Badan sebesar Rp 1.000.000.</li> @endif
    @if($dendaLaporPpn > 0) <li>Denda Pasal 7 KUP: Keterlambatan SPT Masa PPN sebesar Rp {{ number_format($dendaLaporPpn, 0, ',', '.') }}.</li> @endif
    @if($dendaLaporLain > 0) <li>Denda Pasal 7 KUP: Keterlambatan SPT Masa Lainnya (PPh 21/23) sebesar Rp {{ number_format($dendaLaporLain, 0, ',', '.') }}.</li> @endif
    @if($bulanTerlambatBayar > 0) <li>Sanksi Bunga Keterlambatan Pembayaran: Dikenakan suku bunga acuan {{ $bungaRate * 100 }}% per bulan selama {{ $bulanTerlambatBayar }} bulan pajak.</li> @endif
</ul>
@endif

<h4 style="margin: 0 0 10px 0; border-bottom: 1px solid #ddd; padding-bottom: 5px; color: #111;">III. REKOMENDASI PERENCANAAN PAJAK</h4>
<div style="background-color: #f8f9fa; border-left: 4px solid #198754; padding: 12px; margin-bottom: 10px; font-size: 10.5px;">
    @if($revenue <= 4800000000)
        @if($totalBayarFinal < $totalBayar31e)
            <p style="margin: 0 0 5px 0; font-weight: bold; color: #157347; font-size: 11.5px;">Rekomendasi: Menggunakan Skema PPh Final 0,5% (PP 55/2022)</p>
            <p style="margin: 0; color: #555;">Dengan memilih skema PPh Final, koperasi berpotensi menghemat total pengeluaran pajak (termasuk denda/sanksi) sebesar <strong>Rp {{ number_format($totalBayar31e - $totalBayarFinal, 0, ',', '.') }}</strong> untuk tahun buku {{ $selectedYear }}.</p>
        @else
            <p style="margin: 0 0 5px 0; font-weight: bold; color: #0d6efd; font-size: 11.5px;">Rekomendasi: Menggunakan Skema Tarif Umum Pasal 31E</p>
            <p style="margin: 0; color: #555;">Dengan memilih skema Tarif Umum, koperasi berpotensi menghemat total pengeluaran pajak (termasuk denda/sanksi) sebesar <strong>Rp {{ number_format($totalBayarFinal - $totalBayar31e, 0, ',', '.') }}</strong> untuk tahun buku {{ $selectedYear }}.</p>
        @endif
    @else
        <p style="margin: 0 0 5px 0; font-weight: bold; color: #bb2d3b; font-size: 11.5px;">Wajib Menggunakan Skema Tarif Umum Pasal 31E</p>
        <p style="margin: 0; color: #555;">Karena peredaran bruto telah melebihi batas omzet PP 55/2022 yaitu Rp4,8 Miliar, koperasi wajib membayar PPh menggunakan skema tarif umum Badan Pasal 17 jo. Pasal 31E.</p>
    @endif
</div>

<div style="background-color: #fff3cd; border: 1px solid #ffe69c; padding: 8px; color: #664d03; font-size: 9px; border-radius: 4px; margin-bottom: 20px;">
    <strong>Catatan Penting:</strong> Bagian Sisa Hasil Usaha (SHU) yang dibagikan kepada anggota koperasi orang pribadi dalam negeri dikecualikan dari objek Pajak Penghasilan (Bebas PPh) berdasarkan UU Cipta Kerja.
</div>
@endsection
