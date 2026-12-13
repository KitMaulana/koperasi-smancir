<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan Keseluruhan</title>
    <style>
        body { font-family: 'Arial', sans-serif; font-size: 11px; color: #333; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 8px; }
        .header h2 { margin: 0; font-size: 15px; text-transform: uppercase; }
        .header p { margin: 2px 0; font-size: 10px; }
        .report-section { margin-bottom: 20px; }
        .report-title { text-align: center; margin-bottom: 15px; }
        .report-title h3 { margin: 0; font-size: 13px; text-decoration: underline; text-transform: uppercase; }
        .report-title p { margin: 4px 0 0; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th { background-color: #f2f2f2; border: 1px solid #ddd; padding: 6px; text-align: center; font-weight: bold; font-size: 10px; }
        td { border: 1px solid #ddd; padding: 5px; font-size: 10px; }
        tr { page-break-inside: avoid; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .bg-light { background-color: #f9f9f9; }
        .page-break { page-break-after: always; }
        .footer { margin-top: 15px; font-size: 9px; }
        .signature-table { width: 100%; border: none; margin-top: 20px; page-break-inside: avoid; }
        .signature-table td { border: none; text-align: center; width: 33%; padding-top: 10px; font-size: 10px; }
        .text-success { color: #2e7d32; }
        .text-danger { color: #c62828; }
        .text-primary { color: #1565c0; }
    </style>
</head>
<body>

    <!-- 1. NERACA -->
    <div class="report-section page-break">
        <div class="header">
            <h2>KOPERASI KONSUMEN BUDI UTAMA</h2>
            <p>SMA NEGERI 1 CIRUAS</p>
            <p>AHU-0000241.AH.01.38 (2023) | Jl. Raya Jakarta KM 9,5 Ranjeng</p>
        </div>
        <div class="report-title">
            <h3>NERACA (BALANCE SHEET)</h3>
            <p>Per {{ $neraca['selectedMonth'] ? [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$neraca['selectedMonth']] : '31 Desember' }} {{ $neraca['selectedYear'] }}</p>
        </div>

        <table style="width: 100%;">
            <tr>
                <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                    <table style="margin: 0; width: 100%;">
                        <thead>
                            <tr><th colspan="2">ASET (AKTIVA)</th></tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">AKTIVA LANCAR</td></tr>
                            @foreach($neraca['asetLancarBalances'] as $aset)
                            <tr>
                                <td style="padding-left: 15px;">{{ $aset['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                            <tr class="bg-light">
                                <td class="fw-bold" style="font-size: 10px; padding-left: 10px;">Subtotal Aktiva Lancar</td>
                                <td class="text-end fw-bold">{{ number_format($neraca['totalAsetLancar'], 0, ',', '.') }}</td>
                            </tr>
                            <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">AKTIVA TETAP</td></tr>
                            @foreach($neraca['asetTetapBalances'] as $aset)
                            <tr>
                                <td style="padding-left: 15px;">{{ $aset['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($aset['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                            <tr class="bg-light">
                                <td class="fw-bold" style="font-size: 10px; padding-left: 10px;">Subtotal Aktiva Tetap</td>
                                <td class="text-end fw-bold">{{ number_format($neraca['totalAsetTetap'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-light" style="border-top: 2px solid #000;">
                                <td class="fw-bold">TOTAL ASET</td>
                                <td class="text-end fw-bold">{{ number_format($neraca['totalAset'], 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </td>
                <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                    <table style="margin: 0; width: 100%;">
                        <thead>
                            <tr><th colspan="2">KEWAJIBAN & EKUITAS (PASIVA)</th></tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">KEWAJIBAN</td></tr>
                            @foreach($neraca['kewajibanBalances'] as $kew)
                            <tr>
                                <td style="padding-left: 15px;">{{ $kew['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($kew['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                            <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">EKUITAS</td></tr>
                            @foreach($neraca['ekuitasBalances'] as $eku)
                            <tr>
                                <td style="padding-left: 15px;">{{ $eku['name'] }}</td>
                                <td class="text-end fw-bold">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                            <tr>
                                <td style="padding-left: 15px;">SHU Berjalan</td>
                                <td class="text-end fw-bold">{{ number_format($neraca['shu'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-light" style="border-top: 2px solid #000;">
                                <td class="fw-bold">TOTAL KEWAJIBAN & EKUITAS</td>
                                <td class="text-end fw-bold">{{ number_format($neraca['totalKewajiban'] + $neraca['totalEkuitas'], 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </td>
            </tr>
        </table>
        @if($neraca['totalAset'] != ($neraca['totalKewajiban'] + $neraca['totalEkuitas']))
            <div style="color: red; font-weight: bold; border: 1px solid red; padding: 10px; text-align: center; margin-top: 15px;">
                PERINGATAN: NERACA TIDAK SEIMBANG! (Selisih: {{ number_format(abs($neraca['totalAset'] - ($neraca['totalKewajiban'] + $neraca['totalEkuitas'])), 0, ',', '.') }})
            </div>
        @endif
    </div>

    <!-- 2. SISA HASIL USAHA (SHU) -->
    <div class="report-section page-break">
        <div class="header">
            <h2>KOPERASI KONSUMEN BUDI UTAMA</h2>
            <p>SMA NEGERI 1 CIRUAS</p>
            <p>AHU-0000241.AH.01.38 (2023) | Jl. Raya Jakarta KM 9,5 Ranjeng</p>
        </div>
        <div class="report-title">
            <h3>SISA HASIL USAHA (SHU)</h3>
            <p>Periode Tahun {{ $shu['selectedYear'] }} {{ $shu['selectedMonth'] ? '(s.d ' . [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$shu['selectedMonth']] . ')' : '' }}</p>
        </div>

        <table style="width: 100%;">
            <thead>
                <tr>
                    <th>KETERANGAN</th>
                    <th width="30%">NOMINAL (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">PENDAPATAN</td></tr>
                @foreach($shu['pendapatanBalances'] as $pen)
                <tr>
                    <td>{{ $pen['name'] }}</td>
                    <td class="text-end">{{ number_format($pen['saldo'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr class="bg-light fw-bold">
                    <td>TOTAL PENDAPATAN</td>
                    <td class="text-end">{{ number_format($shu['totalPendapatan'], 0, ',', '.') }}</td>
                </tr>
                
                <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">BEBAN / BIAYA</td></tr>
                @foreach($shu['bebanBalances'] as $beb)
                <tr>
                    <td>{{ $beb['name'] }}</td>
                    <td class="text-end">{{ number_format($beb['saldo'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr class="bg-light fw-bold">
                    <td>TOTAL BEBAN</td>
                    <td class="text-end">{{ number_format($shu['totalBeban'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr style="background-color: #eee; font-size: 13px;">
                    <td class="fw-bold">SISA HASIL USAHA (SHU)</td>
                    <td class="text-end fw-bold {{ $shu['shu'] >= 0 ? '' : 'text-danger' }}">
                        {{ number_format($shu['shu'], 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- 3. LAPORAN PERUBAHAN EKUITAS -->
    <div class="report-section page-break">
        <div class="header">
            <h2>KOPERASI KONSUMEN BUDI UTAMA</h2>
            <p>SMA NEGERI 1 CIRUAS</p>
            <p>AHU-0000241.AH.01.38 (2023) | Jl. Raya Jakarta KM 9,5 Ranjeng</p>
        </div>
        <div class="report-title">
            <h3>LAPORAN PERUBAHAN EKUITAS</h3>
            <p>Periode Tahun {{ $ekuitas['selectedYear'] }} {{ $ekuitas['selectedMonth'] ? '(s.d ' . [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$ekuitas['selectedMonth']] . ')' : '' }}</p>
        </div>

        <table style="width: 100%;">
            <thead>
                <tr>
                    <th>KETERANGAN</th>
                    <th width="30%">NOMINAL (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr class="bg-light fw-bold">
                    <td>MODAL AWAL (Ketua & Anggota)</td>
                    <td class="text-end">{{ number_format($ekuitas['modalAwal'], 0, ',', '.') }}</td>
                </tr>
                
                <tr><td colspan="2" style="height: 10px;"></td></tr>
                
                <tr><td colspan="2" class="bg-light fw-bold" style="font-size: 10px;">PENAMBAHAN / PENGURANGAN MODAL</td></tr>
                @foreach($ekuitas['ekuitasBalances'] as $eku)
                <tr>
                    <td class="ps-4">{{ $eku['name'] }}</td>
                    <td class="text-end">{{ number_format($eku['saldo'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr>
                    <td class="ps-4">Sisa Hasil Usaha (SHU) Berjalan</td>
                    <td class="text-end {{ $ekuitas['shu'] >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($ekuitas['shu'], 0, ',', '.') }}
                    </td>
                </tr>
                
                <tr class="fw-bold bg-light">
                    <td>TOTAL PERUBAHAN MODAL</td>
                    <td class="text-end">{{ number_format($ekuitas['penambahanModal'] + $ekuitas['shu'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr style="background-color: #eee; font-size: 13px;">
                    <td class="fw-bold">MODAL AKHIR PER {{ $ekuitas['selectedMonth'] ? 'AKHIR ' . strtoupper([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$ekuitas['selectedMonth']]) : '31 DESEMBER' }} {{ $ekuitas['selectedYear'] }}</td>
                    <td class="text-end fw-bold text-primary">
                        {{ number_format($ekuitas['modalAkhir'], 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- 4. NERACA SALDO -->
    <div class="report-section">
        <div class="header">
            <h2>KOPERASI KONSUMEN BUDI UTAMA</h2>
            <p>SMA NEGERI 1 CIRUAS</p>
            <p>AHU-0000241.AH.01.38 (2023) | Jl. Raya Jakarta KM 9,5 Ranjeng</p>
        </div>
        <div class="report-title">
            <h3>NERACA SALDO (TRIAL BALANCE)</h3>
            <p>Periode Tahun {{ $neraca_saldo['selectedYear'] }} {{ $neraca_saldo['selectedMonth'] ? '(s.d ' . [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'][$neraca_saldo['selectedMonth']] . ')' : '' }}</p>
        </div>

        <table style="width: 100%;">
            <thead>
                <tr>
                    <th width="15%">KODE AKUN</th>
                    <th>NAMA AKUN</th>
                    <th width="20%">DEBIT (Rp)</th>
                    <th width="20%">KREDIT (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($neraca_saldo['accountBalances'] as $acc)
                <tr>
                    <td class="text-center">{{ $acc['code'] }}</td>
                    <td>{{ $acc['name'] }}</td>
                    <td class="text-end text-success">{{ $acc['saldo_debit'] > 0 ? number_format($acc['saldo_debit'], 0, ',', '.') : '-' }}</td>
                    <td class="text-end text-danger">{{ $acc['saldo_kredit'] > 0 ? number_format($acc['saldo_kredit'], 0, ',', '.') : '-' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light fw-bold" style="font-size: 11px;">
                    <td colspan="2" class="text-center">TOTAL</td>
                    <td class="text-end">{{ number_format($neraca_saldo['totalDebit'], 0, ',', '.') }}</td>
                    <td class="text-end">{{ number_format($neraca_saldo['totalKredit'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
        @if($neraca_saldo['totalDebit'] != $neraca_saldo['totalKredit'])
            <div style="color: red; font-weight: bold; border: 1px solid red; padding: 10px; text-align: center; margin-bottom: 15px;">
                PERINGATAN: NERACA SALDO TIDAK SEIMBANG!
            </div>
        @endif

        <div class="footer">
            <p style="font-size: 9px; font-style: italic; margin: 15px 0 5px 0; text-align: left;">Dicetak pada: {{ date('d/m/Y H:i') }}</p>
            <table class="signature-table">
                <tr>
                    <td>
                        Mengetahui,<br>Ketua Koperasi
                        <div style="height: 40px;"></div>
                        ( ____________________ )
                    </td>
                    <td></td>
                    <td>
                        Ciruas, {{ \App\Support\PeriodeLaporan::tanggal(now()) }}<br>Bendahara
                        <div style="height: 40px;"></div>
                        ( ____________________ )
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>
