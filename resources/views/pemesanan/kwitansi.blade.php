<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Pembayaran Seragam</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 10px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            color: #1e3a8a;
            font-size: 22px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header p {
            margin: 5px 0 0;
            font-size: 12px;
            color: #64748b;
        }
        .kwitansi-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
            text-decoration: underline;
        }
        .info-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .info-table td {
            padding: 6px;
            vertical-align: top;
            font-size: 14px;
        }
        .info-table .label {
            width: 150px;
            font-weight: bold;
            color: #475569;
        }
        .amount-box {
            background-color: #f8fafc;
            border: 2px dashed #cbd5e1;
            padding: 15px;
            text-align: center;
            margin: 20px 0;
            border-radius: 8px;
        }
        .amount-text {
            font-size: 24px;
            font-weight: bold;
            color: #1e3a8a;
        }
        .footer {
            margin-top: 40px;
            width: 100%;
        }
        .signature-box {
            float: right;
            text-align: center;
            width: 200px;
        }
        .signature-line {
            margin-top: 60px;
            border-bottom: 1px solid #333;
            width: 100%;
        }
        .clear {
            clear: both;
        }
        .watermark {
            position: absolute;
            top: 30%;
            left: 25%;
            font-size: 100px;
            color: rgba(226, 232, 240, 0.4);
            transform: rotate(-30deg);
            z-index: -1;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="watermark">LUNAS / SAH</div>
    
    <div class="header">
        <h1>KOPERASI BUDI UTAMA</h1>
        <p style="font-size: 10px;">Bukti Pembayaran Resmi Seragam Siswa Baru</p>
    </div>

    <div class="kwitansi-title">KWITANSI PEMBAYARAN</div>

    <table class="info-table">
        <tr>
            <td class="label">Telah terima dari</td>
            <td>: {{ $pembayaran->penjualan->nama_siswa ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">NISN</td>
            <td>: {{ $pembayaran->penjualan->nisn ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Asal SMP</td>
            <td>: {{ $pembayaran->penjualan->asal_smp ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tahun Pelajaran</td>
            <td>: {{ $pembayaran->penjualan->setting->tahun_pelajaran ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Guna Membayar</td>
            <td>: Pembayaran / Cicilan Seragam Sekolah (Via Transfer)</td>
        </tr>
        <tr>
            <td class="label">Tanggal Transfer</td>
            <td>: {{ $pembayaran->tanggal_bayar ? $pembayaran->tanggal_bayar->format('d/m/Y') : '-' }}</td>
        </tr>
    </table>

    <div class="amount-box">
        <span style="font-size: 14px; color: #64748b; display: block; margin-bottom: 5px;">Sejumlah:</span>
        <div class="amount-text">Rp {{ number_format($pembayaran->jumlah_bayar, 0, ',', '.') }}</div>
    </div>

    <div class="footer">
        <div class="signature-box">
            <p style="margin: 0 0 10px 0; font-size: 14px;">Dikonfirmasi Oleh,</p>
            <p style="margin: 0; font-size: 12px; color: #64748b;">(Sistem Koperasi)</p>
            <div class="signature-line"></div>
            <p style="margin-top: 5px; font-size: 12px;">Admin Koperasi</p>
        </div>
        <div class="clear"></div>
    </div>

    <div style="margin-top: 30px; font-size: 10px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 10px;">
        Dokumen ini dibuat otomatis oleh sistem dan sah sebagai bukti pembayaran yang telah diverifikasi.<br>
        Dicetak pada: {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
