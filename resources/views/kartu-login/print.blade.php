<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Login - Koperasi Budi Utama</title>
    <style>
        /* ======= F4 Paper Setup (210mm x 330mm) ======= */
        @page {
            size: 210mm 330mm;
            margin: 10mm;
        }

        * { 
            margin: 0; padding: 0; box-sizing: border-box; 
        }

        body {
            font-family: 'Segoe UI', 'Arial', sans-serif;
            background: #f0f0f0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ======= Print Controls (hidden when printing) ======= */
        .print-controls {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 2px 12px rgba(0,0,0,0.3);
        }
        .print-controls h5 { 
            margin: 0; font-weight: 700; 
        }
        .print-controls .info { 
            font-size: 13px; opacity: 0.7; 
        }
        .print-controls button {
            background: #0d6efd;
            color: white;
            border: none;
            padding: 10px 28px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .print-controls button:hover {
            background: #0b5ed7;
            transform: translateY(-1px);
        }

        @media print {
            .print-controls { display: none !important; }
            body { background: white; }
            .cards-container { padding: 0 !important; }
        }

        /* ======= Cards grid: F4 usable area ~190mm x 310mm ======= */
        /* KTP standard size: 85.6mm x 53.98mm */  
        /* Grid: 2 columns x 5 rows = 10 cards per page */
        .cards-container {
            padding: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 0;
            justify-content: center;
        }

        .card-wrapper {
            width: 88mm;
            height: 56mm;
            padding: 1mm;
            page-break-inside: avoid;
        }

        .id-card {
            width: 100%;
            height: 100%;
            border-radius: 4mm;
            overflow: hidden;
            position: relative;
            color: white;
            box-shadow: 0 1px 4px rgba(0,0,0,0.15);
        }

        /* ======= Card Design: Front Face ======= */
        .id-card.guru-card {
            background: linear-gradient(135deg, #0d6efd 0%, #0043a8 60%, #001d52 100%);
        }
        .id-card.siswa-card {
            background: linear-gradient(135deg, #198754 0%, #0e6a3e 60%, #043d22 100%);
        }

        /* Decorative circles */
        .id-card::before {
            content: '';
            position: absolute;
            width: 80mm;
            height: 80mm;
            border-radius: 50%;
            top: -50mm;
            right: -30mm;
            opacity: 0.06;
            background: white;
        }
        .id-card::after {
            content: '';
            position: absolute;
            width: 40mm;
            height: 40mm;
            border-radius: 50%;
            bottom: -20mm;
            left: -15mm;
            opacity: 0.06;
            background: white;
        }

        .card-inner {
            position: relative;
            z-index: 2;
            padding: 3.5mm 4mm;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .card-header-row {
            display: flex;
            align-items: center;
            gap: 2mm;
            margin-bottom: 1mm;
        }
        .card-logo {
            width: 12mm;
            height: 12mm;
            object-fit: contain;
            border-radius: 2mm;
            background: rgba(255,255,255,1);
            padding: 1mm;
        }
        .card-title-block {
            flex: 1;
            text-align: center;
            line-height: 1.1;
        }
        .card-org-name {
            font-size: 8.5pt;
            font-weight: 800;
            letter-spacing: 0.3px;
        }
        .card-org-sub {
            font-size: 7.5pt;
            font-weight: 800;
            margin-top: 0.5px;
        }
        .card-subtitle {
            font-size: 4.5pt;
            opacity: 0.85;
            font-weight: 600;
            line-height: 1.2;
            margin-top: 1.5px;
        }

        .card-divider {
            border: none;
            border-top: 0.5mm solid rgba(255,255,255,0.4);
            margin: 1.5mm 0;
            box-shadow: 0 1px 0 rgba(0,0,0,0.1);
        }

        /* Body */
        .card-body-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .card-field {
            margin-bottom: 1mm;
        }
        .card-label {
            font-size: 5pt;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.7;
            font-weight: 600;
        }
        .card-value {
            font-size: 8.5pt;
            font-weight: 700;
            line-height: 1.1;
        }
        .card-value.name-value {
            font-size: 9.5pt;
            text-transform: uppercase;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        .card-value.email-value {
            font-size: 7.5pt;
            font-weight: 700;
            background: rgba(255,255,255,0.2);
            padding: 1mm 2mm;
            border-radius: 1.5mm;
            display: inline-block;
            margin-top: 0.5mm;
            letter-spacing: 0.3px;
        }

        /* Footer */
        .card-footer-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: auto;
        }
        .card-member-type {
            font-size: 7.5pt;
            font-weight: 800;
            background: rgba(255,255,255,0.25);
            padding: 1.2mm 3.5mm;
            border-radius: 4mm;
            letter-spacing: 1px;
            text-transform: uppercase;
            box-shadow: 0 1px 3px rgba(0,0,0,0.15);
        }
        .card-default-pw {
            text-align: right;
            line-height: 1.2;
        }
        .card-default-pw span {
            font-size: 6pt;
            opacity: 0.8;
            display: block;
            margin-bottom: 1px;
            font-weight: 600;
        }
        .card-default-pw strong {
            font-size: 9pt;
            color: #fff;
            background: rgba(0,0,0,0.25);
            padding: 0.8mm 2.5mm;
            border-radius: 2mm;
            display: inline-block;
            letter-spacing: 0.5px;
            border: 1px solid rgba(255,255,255,0.2);
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        /* ======= Page Break ======= */
        .page-break {
            page-break-after: always;
            break-after: page;
            height: 0;
        }
    </style>
</head>
<body>

<div class="print-controls">
    <div>
        <h5><i class="fa-solid fa-id-card"></i> &nbsp; Preview Kartu Login</h5>
        <div class="info">Total: {{ $anggotas->count() }} kartu &mdash; Jenis: {{ ucfirst($jenis) }} &mdash; Kertas F4 (210×330mm)</div>
    </div>
    <button onclick="window.print()">🖨️ Cetak Sekarang</button>
</div>

<div class="cards-container">
@foreach ($anggotas as $index => $anggota)
    <div class="card-wrapper">
        <div class="id-card {{ $jenis == 'guru' ? 'guru-card' : 'siswa-card' }}">
            <div class="card-inner">

                {{-- Header --}}
                <div class="card-header-row">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="card-logo">
                    <div class="card-title-block">
                        <div class="card-org-name">KOPERASI KONSUMEN BUDI UTAMA</div>
                        <div class="card-org-sub">SMA NEGERI 1 CIRUAS</div>
                        <div class="card-subtitle">AHU-0000241.AH.01.38 (2023)<br>Jl. Raya Jakarta KM 9,5 Ranjeng</div>
                    </div>
                </div>

                <hr class="card-divider">

                {{-- Body --}}
                <div class="card-body-content">
                    <div class="card-field">
                        <div class="card-label">Nama</div>
                        <div class="card-value name-value">{{ $anggota->nama_anggota }}</div>
                    </div>
                    <div class="card-field">
                        <div class="card-label">No. Anggota{{ $jenis == 'siswa' && $anggota->kelas ? ' / Kelas' : '' }}</div>
                        <div class="card-value">{{ $anggota->kode_anggota }}{{ $jenis == 'siswa' && $anggota->kelas ? ' — ' . $anggota->kelas : '' }}</div>
                    </div>
                    <div class="card-field">
                        <div class="card-label">Email Login</div>
                        <div class="card-value email-value">{{ $anggota->user->email ?? '-' }}</div>
                    </div>
                </div>

                {{-- Footer --}}
                @php
                    $isDefaultPw = false;
                    if ($anggota->user && $anggota->user->password) {
                        $isDefaultPw = \Illuminate\Support\Facades\Hash::check('budiutama123', $anggota->user->password);
                    }
                @endphp
                <div class="card-footer-row">
                    <span class="card-member-type">{{ strtoupper($jenis) }}</span>
                    <div class="card-default-pw">
                        @if ($isDefaultPw)
                            <span>Password Awal:</span>
                            <strong>budiutama123</strong>
                        @else
                            <span>Password:</span>
                            <strong style="background: rgba(255,255,255,0.15); border: 1px dashed rgba(255,255,255,0.5); font-size: 7.5pt; font-style: italic; text-transform: none; padding: 0.8mm 2mm;">Sesuai Pilihan</strong>
                        @endif
                    </div>
                </div>

                {{-- Footnote inside card --}}
                <div style="font-size: 4.2pt; text-align: center; opacity: 0.75; margin-top: 1mm; font-style: italic; width: 100%; letter-spacing: 0.1px;">
                    *Jika password awal sudah diubah, silakan masuk dengan password baru Anda.
                </div>

            </div>
        </div>
    </div>

    {{-- Page break every 10 cards (2 col x 5 row per F4 page) --}}
    @if(($index + 1) % 10 == 0 && ($index + 1) < $anggotas->count())
        <div class="page-break"></div>
    @endif
@endforeach
</div>

</body>
</html>
