<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Laporan' }}</title>
    <style>
        body { font-family: 'Arial', sans-serif; font-size: 12px; color: #333; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .header h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 2px 0; font-size: 11px; }
        .report-title { text-align: center; margin-bottom: 20px; }
        .report-title h3 { margin: 0; font-size: 14px; text-decoration: underline; }
        .report-title p { margin: 5px 0 0; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; page-break-after: avoid; }
        th { background-color: #f2f2f2; border: 1px solid #ddd; padding: 8px; text-align: center; font-weight: bold; }
        td { border: 1px solid #ddd; padding: 6px; }
        tr { page-break-inside: avoid; }
        tfoot { page-break-inside: avoid; page-break-after: avoid; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .bg-light { background-color: #f9f9f9; }
        .footer { margin-top: 15px; page-break-inside: avoid; page-break-before: avoid; }
        .signature-table { width: 100%; border: none; page-break-inside: avoid; }
        .signature-table td { border: none; text-align: center; width: 33%; padding-top: 15px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>KOPERASI KONSUMEN BUDI UTAMA</h2>
        <p>SMA NEGERI 1 CIRUAS</p>
        <p>AHU-0000241.AH.01.38 (2023) | Jl. Raya Jakarta KM 9,5 Ranjeng</p>
    </div>

    <div class="report-title">
        <h3>{{ $title ?? 'LAPORAN' }}</h3>
        <p>{{ $subtitle ?? '' }}</p>
    </div>

    @yield('content')

    <div class="footer">
        <p style="font-size: 10px; font-style: italic; margin: 0 0 5px 0;">Dicetak pada: {{ date('d/m/Y H:i') }}</p>
        <table class="signature-table">
            <tr>
                <td>
                    Mengetahui,<br>Ketua Koperasi
                    <div style="height: 40px;"></div>
                    ( ____________________ )
                </td>
                <td></td>
                <td>
                    Ciruas, {{ date('d M Y') }}<br>Bendahara
                    <div style="height: 40px;"></div>
                    ( ____________________ )
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
