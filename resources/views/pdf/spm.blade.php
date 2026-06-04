<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Perintah Membayar (SPM) - SPM/2026/{{ $spm->id }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.5;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 25px;
        }
        .header h3 {
            margin: 0;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header h4 {
            margin: 2px 0 0 0;
            font-size: 14px;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0 0 0;
            font-size: 10px;
            color: #666;
        }
        .title {
            text-align: center;
            margin-bottom: 30px;
        }
        .title h2 {
            margin: 0;
            font-size: 15px;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .title p {
            margin: 3px 0 0 0;
            font-size: 11px;
            color: #555;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 35px;
        }
        .content-table th, .content-table td {
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }
        .content-table th {
            width: 25%;
            font-weight: bold;
            color: #555;
            border-bottom: 1px solid #ddd;
        }
        .content-table td {
            border-bottom: 1px solid #ddd;
        }
        .amount-highlight {
            font-size: 14px;
            font-weight: bold;
            color: #111;
        }
        .terbilang-box {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            padding: 10px;
            border-radius: 4px;
            font-style: italic;
            margin-bottom: 40px;
        }
        .footer-table {
            width: 100%;
            margin-top: 40px;
        }
        .footer-table td {
            width: 50%;
            vertical-align: top;
        }
        .signature-block {
            text-align: center;
        }
        .signature-title {
            margin-bottom: 60px;
        }
        .signature-title-tte {
            margin-bottom: 10px;
        }
        .qr-code-img {
            display: block;
            margin: 5px auto;
            width: 90px;
            height: 90px;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .signature-role {
            font-size: 10px;
            color: #666;
            margin-top: 2px;
        }
        .tte-text {
            font-size: 8px;
            color: #777;
            line-height: 1.2;
            margin-top: 3px;
        }
    </style>
</head>
<body>

    <!-- Kop Surat -->
    <div class="header">
        <h3>Koperasi Konsumen Budi Utama</h3>
        <h4>SMA Negeri 1 Ciruas</h4>
        <p>AHU-0000241.AH.01.38 (2023) | Jl. Raya Jakarta KM 9.5 Ranjeng, Ciruas, Serang, Banten</p>
    </div>

    <!-- Judul Dokumen -->
    <div class="title">
        <h2>Surat Perintah Membayar (SPM)</h2>
        <p>Nomor: SPM/2026/{{ str_pad($spm->id, 5, '0', STR_PAD_LEFT) }}</p>
    </div>

    <p>Kepada Yth. Bendahara Koperasi Konsumen Budi Utama, agar melakukan pembayaran/pencairan dana berdasarkan perintah berikut:</p>

    <!-- Detail SPM -->
    <table class="content-table">
        <tr>
            <th>Diajukan Oleh</th>
            <td>: {{ $spm->user->name }}</td>
        </tr>
        <tr>
            <th>Posisi / Peran</th>
            <td style="text-transform: uppercase;">: {{ str_replace('_', ' ', $spm->user->role) }}</td>
        </tr>
        <tr>
            <th>Tanggal Pengajuan</th>
            <td>: {{ $spm->created_at->translatedFormat('d F Y') }} (Pukul {{ $spm->created_at->format('H:i') }} WIB)</td>
        </tr>
        <tr>
            <th>Jumlah Dana</th>
            <td class="amount-highlight">: Rp {{ number_format($spm->amount, 2, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Tujuan / Keperluan</th>
            <td>: {{ $spm->purpose }}</td>
        </tr>
    </table>

    <!-- Rincian Terbilang -->
    <div class="terbilang-box">
        <strong>Terbilang:</strong> "{{ $terbilang }}"
    </div>

    <p style="margin-bottom: 40px;">Demikian surat perintah membayar ini diterbitkan untuk dipergunakan sebagaimana mestinya dan dicatat dalam pembukuan keuangan koperasi.</p>

    <!-- Tanda Tangan Mandat -->
    <table class="footer-table">
        <tr>
            <td>
                <!-- Pemohon -->
                <div class="signature-block">
                    <div class="signature-title">
                        Yang Mengajukan,<br>
                        <span style="text-transform: capitalize;">{{ str_replace('_', ' ', $spm->user->role) }}</span>
                    </div>
                    <div class="signature-name">{{ $spm->user->name }}</div>
                </div>
            </td>
            <td>
                <!-- Penyetuju (Ketua dengan TTE) -->
                <div class="signature-block">
                    <div class="signature-title-tte">
                        Mengetahui & Menyetujui,<br>
                        <span>Ketua Koperasi</span>
                    </div>
                    
                    @if($qrCodeDataUri)
                        <img class="qr-code-img" src="{{ $qrCodeDataUri }}" alt="TTE Ketua Koperasi">
                    @else
                        <div style="height: 90px; vertical-align: middle; padding-top: 35px; box-sizing: border-box; font-size: 10px; color: #888;">
                            [TTE DISAHKAN DIGITAL]
                        </div>
                    @endif

                    <div class="signature-name">{{ $spm->approver ? $spm->approver->name : 'Ketua Koperasi' }}</div>
                    <div class="tte-text">
                        Telah ditandatangani secara elektronik<br>
                        pada tanggal {{ $spm->approved_at ? $spm->approved_at->translatedFormat('d/m/Y') : '' }} pukul {{ $spm->approved_at ? $spm->approved_at->format('H:i') : '' }} WIB
                    </div>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
