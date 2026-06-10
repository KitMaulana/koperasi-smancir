<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pemesanan Seragam Online - Koperasi Budi Utama</title>
    <meta name="description" content="Pesan dan bayar seragam sekolah secara online melalui Koperasi Budi Utama">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <style>
        :root {
            --primary: #0A3D73;
            --primary-light: #1a5dad;
            --primary-ultra-light: #e8f0fe;
            --accent: #F59E0B;
            --success: #10B981;
            --danger: #EF4444;
            --dark: #1E293B;
            --gray: #64748B;
            --light-gray: #F1F5F9;
            --white: #FFFFFF;
            --radius: 16px;
            --shadow: 0 4px 24px rgba(10, 61, 115, 0.08);
            --shadow-lg: 0 12px 48px rgba(10, 61, 115, 0.12);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F0F4FA;
            min-height: 100vh;
            color: var(--dark);
        }

        /* === HERO SECTION === */
        .hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 60%, #2980b9 100%);
            padding: 0;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }
        .hero::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255,255,255,0.03);
            border-radius: 50%;
        }
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 600px;
            margin: 0 auto;
            padding: 40px 20px 32px;
            text-align: center;
            color: white;
        }
        .hero-logo {
            width: 72px;
            height: 72px;
            border-radius: 18px;
            object-fit: contain;
            background: white;
            padding: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            margin-bottom: 16px;
        }
        .hero h1 {
            font-size: 22px;
            font-weight: 800;
            margin: 0;
            letter-spacing: -0.3px;
        }
        .hero .subtitle {
            font-size: 13px;
            opacity: 0.8;
            margin-top: 6px;
            font-weight: 500;
        }
        .hero .year-badge {
            display: inline-block;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            padding: 6px 16px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            margin-top: 12px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        /* === MAIN CONTAINER === */
        .main-container {
            max-width: 540px;
            margin: -20px auto 40px;
            padding: 0 16px;
            position: relative;
            z-index: 10;
        }

        /* === ACTION MENU === */
        .action-menu {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .action-card {
            background: var(--white);
            border-radius: 14px;
            padding: 16px 8px;
            text-align: center;
            text-decoration: none;
            color: var(--dark);
            box-shadow: 0 4px 12px rgba(10, 61, 115, 0.05);
            border: 1px solid rgba(0,0,0,0.04);
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }
        .action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(10, 61, 115, 0.1);
            border-color: var(--primary-light);
        }
        .action-card .icon-wrapper {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            background: var(--primary-ultra-light);
            color: var(--primary);
        }
        .action-card.whatsapp .icon-wrapper {
            background: #dcfce7;
            color: #16a34a;
        }
        .action-card span {
            font-size: 11px;
            font-weight: 800;
            line-height: 1.3;
        }

        /* === CARDS === */
        .card-glass {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 16px;
            border: 1px solid rgba(0,0,0,0.04);
        }
        .card-glass .card-head {
            padding: 18px 22px 14px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .card-glass .card-head .icon-circle {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .card-glass .card-head h2 {
            font-size: 16px;
            font-weight: 800;
            margin: 0;
            color: var(--dark);
        }
        .card-glass .card-head p {
            font-size: 12px;
            color: var(--gray);
            margin: 2px 0 0;
        }
        .card-glass .card-inner {
            padding: 20px 22px 24px;
        }

        /* === NISN INPUT === */
        .nisn-input-group {
            position: relative;
        }
        .nisn-input-group input {
            width: 100%;
            padding: 16px 130px 16px 50px;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 2px;
            border: 2px solid #E2E8F0;
            border-radius: 14px;
            background: var(--light-gray);
            transition: all 0.3s;
            color: var(--dark);
        }
        .nisn-input-group input::placeholder {
            color: #94A3B8;
            letter-spacing: 0;
            font-weight: 500;
            font-size: 14px;
        }
        .nisn-input-group input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(10,61,115,0.08);
        }
        .nisn-input-group .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: var(--gray);
        }
        .nisn-input-group .btn-cari {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 800;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            cursor: pointer;
            transition: all 0.2s;
        }
        .nisn-input-group .btn-cari:hover:not(:disabled) {
            transform: translateY(-50%) scale(1.02);
            box-shadow: 0 4px 12px rgba(10,61,115,0.3);
        }
        .nisn-input-group .btn-cari:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* === LOADING === */
        .loading-state {
            text-align: center;
            padding: 32px 20px;
        }
        .loading-spinner {
            width: 48px;
            height: 48px;
            border: 4px solid var(--light-gray);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 12px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* === NOT FOUND === */
        .not-found {
            text-align: center;
            padding: 28px 20px;
        }
        .not-found .icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #FEE2E2;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 24px;
            color: var(--danger);
        }

        /* === STUDENT RESULT === */
        .student-card {
            background: var(--primary-ultra-light);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 16px;
            border: 1px solid rgba(10,61,115,0.08);
        }
        .student-name {
            font-size: 20px;
            font-weight: 800;
            color: var(--primary);
            margin: 0 0 2px;
        }
        .student-meta {
            font-size: 12px;
            color: var(--gray);
            font-weight: 600;
        }

        /* === FINANCE GRID === */
        .finance-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
            margin: 16px 0;
        }
        .finance-box {
            padding: 14px 10px;
            border-radius: 12px;
            text-align: center;
        }
        .finance-box .f-label {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 4px;
        }
        .finance-box .f-value {
            font-size: 15px;
            font-weight: 800;
        }
        .fb-target { background: var(--light-gray); }
        .fb-target .f-label { color: var(--gray); }
        .fb-target .f-value { color: var(--dark); }
        .fb-paid { background: #ECFDF5; }
        .fb-paid .f-label { color: #059669; }
        .fb-paid .f-value { color: var(--success); }
        .fb-sisa { background: #FEF2F2; }
        .fb-sisa .f-label { color: #DC2626; }
        .fb-sisa .f-value { color: var(--danger); }
        .fb-lunas { background: #ECFDF5; }
        .fb-lunas .f-label { color: #059669; }
        .fb-lunas .f-value { color: var(--success); font-size: 13px; }

        /* Alert Pending for Cek Status */
        .alert-pending-cek {
            background: #FFF7ED;
            border: 1px solid #FFEDD5;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .alert-pending-cek .ap-text {
            font-size: 11px;
            color: #9A3412;
            font-weight: 600;
        }
        .alert-pending-cek .ap-amount {
            font-size: 14px;
            font-weight: 800;
            color: #C2410C;
            margin-top: 2px;
        }
        .btn-bayar-pending {
            background: #F59E0B;
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 800;
            transition: all 0.2s;
        }
        .btn-bayar-pending:hover {
            background: #D97706;
            transform: scale(1.05);
        }

        /* === DECLARATION === */
        .declaration-box {
            background: #FFFBEB;
            border: 2px solid #FCD34D;
            border-radius: 14px;
            padding: 16px 18px;
            margin: 16px 0;
        }
        .declaration-box label {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            color: #92400E;
            line-height: 1.5;
        }
        .declaration-box input[type="checkbox"] {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            margin-top: 2px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        /* === PACKAGE INFO === */
        .package-info-card {
            background: #F0F9FF;
            border: 1px solid #BAE6FD;
            border-radius: 14px;
            padding: 16px;
            margin: 16px 0;
        }
        .package-info-card h4 {
            font-size: 14px;
            font-weight: 800;
            color: #0369A1;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .package-info-card h4 i { font-size: 16px; }
        .package-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .package-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            font-weight: 600;
            color: #075985;
            margin-bottom: 7px;
        }
        .package-item:last-child { margin-bottom: 0; }
        .package-item i {
            color: #0EA5E9;
            font-size: 14px;
            width: 18px;
            text-align: center;
        }
        .package-price-badge {
            display: inline-block;
            background: #0EA5E9;
            color: white;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 800;
            margin-left: auto;
        }

        /* === NOMINAL INPUT === */
        .nominal-section { margin-top: 16px; }
        .nominal-section label {
            font-size: 12px;
            font-weight: 700;
            color: var(--gray);
            margin-bottom: 8px;
            display: block;
        }
        .nominal-input-wrap {
            position: relative;
        }
        .nominal-input-wrap .prefix {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-weight: 800;
            color: var(--gray);
            font-size: 16px;
        }
        .nominal-input-wrap input {
            width: 100%;
            padding: 14px 14px 14px 42px;
            font-size: 22px;
            font-weight: 800;
            border: 2px solid #E2E8F0;
            border-radius: 12px;
            text-align: right;
            transition: all 0.2s;
        }
        .nominal-input-wrap input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(10,61,115,0.08);
        }

        /* Quick Amounts */
        .quick-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 10px;
        }
        .quick-chip {
            padding: 10px 4px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            background: white;
            font-size: 12px;
            font-weight: 700;
            color: var(--gray);
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        .quick-chip:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: var(--primary-ultra-light);
        }
        .quick-chip.full-amount {
            grid-column: span 3;
            background: var(--primary-ultra-light);
            color: var(--primary);
            border-color: var(--primary);
            font-size: 13px;
        }
        .quick-chip.full-amount.active-chip {
            background: var(--primary) !important;
            color: white !important;
            border-color: var(--primary) !important;
            box-shadow: 0 4px 12px rgba(10, 61, 115, 0.2);
        }

        /* === PAY BUTTON === */
        .btn-bayar-utama {
            width: 100%;
            padding: 18px;
            font-size: 16px;
            font-weight: 800;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            letter-spacing: 0.3px;
        }
        .btn-bayar-utama:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(10,61,115,0.3);
        }
        .btn-bayar-utama:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none;
        }

        /* === HISTORY === */
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--light-gray);
        }
        .history-item:last-child { border-bottom: none; }
        .hist-date {
            font-size: 13px;
            font-weight: 700;
            color: var(--dark);
        }
        .hist-note {
            font-size: 11px;
            color: var(--gray);
        }
        .hist-amount {
            font-size: 14px;
            font-weight: 800;
            color: var(--success);
        }

        /* === LUNAS STATE === */
        .lunas-celebration {
            text-align: center;
            padding: 28px;
            background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
            border-radius: 14px;
        }
        .lunas-celebration .icon {
            font-size: 48px;
            color: var(--success);
            margin-bottom: 12px;
        }
        .lunas-celebration h3 {
            font-size: 20px;
            font-weight: 800;
            color: var(--success);
            margin: 0;
        }
        .lunas-celebration p {
            font-size: 13px;
            color: var(--gray);
            margin: 6px 0 0;
        }

        /* === SECURITY BADGE === */
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 11px;
            color: var(--gray);
            margin-top: 14px;
            font-weight: 600;
        }

        /* === FOOTER === */
        .public-footer {
            text-align: center;
            padding: 28px 20px;
            color: var(--gray);
            font-size: 12px;
            font-weight: 600;
        }
        .public-footer .school-name {
            font-weight: 800;
            color: var(--dark);
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.4s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsive */
        @media (max-width: 420px) {
            .finance-grid { grid-template-columns: 1fr; gap: 8px; }
            .finance-box { padding: 10px; }
            .quick-grid { grid-template-columns: repeat(2, 1fr); }
            .quick-chip.full-amount { grid-column: span 2; }
        }
    </style>
</head>
<body>

@if(isset($isPortalAktif) && !$isPortalAktif)
{{-- Portal Ditutup --}}
<div class="hero">
    <div class="hero-content">
        <img src="{{ asset('images/logo.png') }}" alt="Logo Koperasi" class="hero-logo">
        <h1>Pemesanan Seragam Online</h1>
        <div class="subtitle">Koperasi Konsumen Budi Utama</div>
    </div>
</div>
<div class="main-container">
    <div class="card-glass fade-in" style="border: 2px solid #FCD34D; background: #FFFBEB;">
        <div class="card-inner" style="text-align: center; padding: 60px 20px;">
            <i class="fa-solid fa-tools" style="font-size: 56px; color: #D97706; margin-bottom: 20px;"></i>
            <h3 style="font-size: 20px; font-weight: 800; color: #92400E; margin-bottom: 12px;">MOHON MAAF</h3>
            <h4 style="font-size: 16px; font-weight: 700; color: #B45309; margin-bottom: 16px;">WEBSITE SEDANG DALAM PERBAIKAN</h4>
            <p style="color: #92400E; font-size: 13px; margin-top: 8px; line-height: 1.6;">
                Silakan coba kembali beberapa saat lagi atau hubungi petugas untuk informasi lebih lanjut.
            </p>
            @if($setting && $setting->no_wa_admin)
            <a href="https://wa.me/{{ $setting->no_wa_admin }}?text={{ urlencode($setting->pesan_wa_default ?? 'Halo, saya butuh bantuan terkait seragam') }}" 
               target="_blank" class="btn fw-bold mt-3" 
               style="background: #25D366; color: white; border: none; border-radius: 12px; padding: 12px 28px; font-size: 14px;">
                <i class="fa-brands fa-whatsapp me-2"></i>Hubungi Petugas
            </a>
            @endif
        </div>
    </div>
</div>
@else

{{-- Hero Section --}}
<div class="hero">
    <div class="hero-content">
        <img src="{{ asset('images/logo.png') }}" alt="Logo Koperasi" class="hero-logo">
        <h1>Pemesanan Seragam Online</h1>
        <div class="subtitle">Koperasi Konsumen Budi Utama</div>
        @if($setting)
        <div class="year-badge">
            <i class="fa-solid fa-calendar-alt me-1"></i>
            Tahun Pelajaran {{ $setting->tahun_pelajaran }}
        </div>
        @endif
    </div>
</div>

<div class="main-container">

    {{-- Action Menu --}}
    <div class="action-menu fade-in">
        <a href="#cardNisn" class="action-card" onclick="switchMode('beli')">
            <div class="icon-wrapper"><i class="fa-solid fa-shirt"></i></div>
            <span style="line-height: 1.2;">PESAN SERAGAM<br><small style="font-size: 9px; font-weight: 700; color: #64748b;">(Pertama beli)</small></span>
        </a>
        <a href="#cardNisn" class="action-card" onclick="switchMode('cek')">
            <div class="icon-wrapper" style="background: #fef3c7; color: #d97706;"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            <span style="line-height: 1.2;">BAYAR SERAGAM /<br>CEK STATUS PEMBAYARAN</span>
        </a>
        @php
            $waNumber = $setting->no_wa_admin ?? '6289502025086';
            $waMessage = $setting->pesan_wa_default ?? 'Halo koperasi budi utama, saya butuh bantuan terkait seragam';
        @endphp
        <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode($waMessage) }}" target="_blank" class="action-card whatsapp">
            <div class="icon-wrapper"><i class="fa-brands fa-whatsapp"></i></div>
            <span>HUBUNGI<br>PETUGAS</span>
        </a>
    </div>

    @if(!$setting)
    {{-- No Active Setting --}}
    <div class="card-glass fade-in">
        <div class="card-inner" style="text-align: center; padding: 40px 20px;">
            <i class="fa-solid fa-exclamation-triangle" style="font-size: 48px; color: var(--accent); margin-bottom: 16px;"></i>
            <h3 style="font-size: 18px; font-weight: 800;">Pemesanan Belum Dibuka</h3>
            <p style="color: var(--gray); font-size: 13px; margin-top: 8px;">
                Belum ada tahun pelajaran aktif untuk pemesanan seragam. Silakan hubungi pihak sekolah.
            </p>
        </div>
    </div>
    @else

    {{-- Step 1: Input NISN --}}
    <div class="card-glass fade-in d-none" id="cardNisn">
        <div class="card-head">
            <div class="icon-circle" id="modeIcon" style="background: var(--primary-ultra-light); color: var(--primary);">
                <i class="fa-solid fa-id-card"></i>
            </div>
            <div>
                <h2 id="modeTitle">Cari Data Siswa</h2>
                <p id="modeSubtitle">Masukkan NISN untuk memproses</p>
            </div>
        </div>
        <div class="card-inner">
            <div class="nisn-input-group">
                <i class="fa-solid fa-search input-icon"></i>
                <input type="text" id="nisnInput" placeholder="Contoh: 0012345678" inputmode="numeric" maxlength="20" autocomplete="off">
                <button type="button" class="btn-cari" id="btnCari" onclick="cariSiswa()">
                    <i class="fa-solid fa-search me-1"></i>Cari
                </button>
            </div>
        </div>
    </div>

    {{-- Result Area --}}
    <div id="resultArea"></div>

    @endif

    {{-- Infografis Section --}}
    <div style="margin-top: 30px; margin-bottom: 20px; display: flex; gap: 12px;">
        <img src="{{ asset('images/infografis_bantuan.jpeg') }}" alt="Bantuan dan Informasi" style="width: calc(50% - 6px); height: auto; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); object-fit: contain;">
        <img src="{{ asset('images/infografis_alur.jpeg') }}" alt="Layanan Pembelian Seragam" style="width: calc(50% - 6px); height: auto; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); object-fit: contain;">
    </div>

    {{-- Footer --}}
    <div class="public-footer" style="padding: 20px 0; margin-top: 40px; border-top: 1px solid #E2E8F0;">
        <div style="font-size: 11px; color: #64748B; max-width: 600px; margin: 0 auto; line-height: 1.8; text-align: center;">
            <p style="margin-bottom: 12px; font-weight: 600;">
                SEGALA BENTUK TRANSAKSI DENGAN KOPERASI BUDI UTAMA MERUPAKAN SISTEM PENAWARAN DAN PEMESANAN DAN TANPA PAKSAAN ATAU INTIMIDASI APAPUN.
            </p>
            <p style="color: #EF4444; font-weight: 700; margin-bottom: 12px;">
                SEGALA BENTUK JENIS PENIPUAN (TRANSFER BOHONG, KWITANSI TRANSFER PALSU, DLL) AKAN KAMI SERAHKAN KEPADA PIHAK PENEGAK HUKUM.
            </p>
            <p style="color: #0A3D73; font-weight: 800; font-size: 12px; margin-bottom: 15px; background: #E8F0FE; display: inline-block; padding: 6px 16px; border-radius: 20px;">
                <i class="fa-solid fa-circle-info me-1"></i> PEMBAYARAN SECARA TRANSFER DAPAT DILAKUKAN DI LOKET BRILink TERDEKAT
            </p>
            <div style="margin-top: 5px; opacity: 0.6;">
                <i class="fa-solid fa-building-columns me-1"></i> Pembayaran via Transfer Bank ke BSI
            </div>
        </div>
    </div>
</div>

    {{-- Modal Konfirmasi Pembayaran --}}
    <div class="modal fade" id="modalKonfirmasiBayar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <div class="modal-header" style="border-bottom: 1px solid #f1f5f9; padding: 20px 24px;">
                    <h5 class="modal-title fw-bold" style="color: var(--primary);"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Konfirmasi Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="padding: 24px;">
                    <form id="formKonfirmasiBayar" onsubmit="submitKonfirmasi(event)">
                        <input type="hidden" id="konfirmasiNisn" name="nisn">
                        <div class="mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 700; color: var(--gray);">Nominal yang Ditransfer (Sesuai Bukti)</label>
                            <input type="number" class="form-control" id="konfirmasiNominal" name="nominal_transfer" required style="border-radius: 8px; border: 1px solid #e2e8f0; padding: 10px 16px; font-weight: 700; color: var(--primary);">
                            <div class="form-text" style="font-size: 11px;">Pastikan nominal sesuai dengan yang Anda transfer (termasuk 3 digit terakhir).</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="font-size: 13px; font-weight: 700; color: var(--gray);">Tanggal Transfer</label>
                            <input type="date" class="form-control" id="konfirmasiTanggal" name="tanggal_transfer" required style="border-radius: 8px; border: 1px solid #e2e8f0; padding: 10px 16px;">
                        </div>
                        <div class="mb-4">
                            <label class="form-label" style="font-size: 13px; font-weight: 700; color: var(--gray);">Upload Foto Bukti Transfer</label>
                            <input type="file" class="form-control" id="konfirmasiFile" name="bukti_transfer" accept="image/*" required style="border-radius: 8px; border: 1px solid #e2e8f0;">
                            <div class="form-text" style="font-size: 11px;">Format JPG/PNG maksimal 5MB.</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-3" id="btnSubmitKonfirmasi" style="border-radius: 12px; font-size: 15px;">
                            <i class="fa-solid fa-paper-plane me-1"></i> Kirim Konfirmasi
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* v2.2 - auto refresh CSRF token on expiry */
const resultArea = document.getElementById('resultArea');
let currentData = null;
let portalMode = 'beli';
const BANK_NAME = 'Bank Syariah Indonesia (BSI)';
const BANK_REKENING = '1986202567';
const BANK_ATAS_NAMA = 'Koperasi Budi Utama Seragam';

// Always get fresh CSRF token from meta tag
function getCSRF() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

// Refresh CSRF token by fetching the page again
async function refreshCSRFToken() {
    try {
        const response = await fetch(window.location.href, { credentials: 'same-origin' });
        const html = await response.text();
        const match = html.match(/meta name="csrf-token" content="([^"]+)"/);
        if (match && match[1]) {
            document.querySelector('meta[name="csrf-token"]').setAttribute('content', match[1]);
            return match[1];
        }
    } catch(e) {}
    return null;
}

// Helper: POST with auto CSRF retry on 419
async function postWithCSRF(url, body, isFormData = false) {
    let headers = { 'X-CSRF-TOKEN': getCSRF() };
    let fetchBody;

    if (isFormData) {
        fetchBody = body;
    } else {
        headers['Content-Type'] = 'application/json';
        fetchBody = JSON.stringify(body);
    }

    let response = await fetch(url, { method: 'POST', headers, body: fetchBody });

    // If 419 (CSRF expired), refresh token and retry once
    if (response.status === 419) {
        const newToken = await refreshCSRFToken();
        if (newToken) {
            headers['X-CSRF-TOKEN'] = newToken;
            response = await fetch(url, { method: 'POST', headers, body: fetchBody });
        }
    }

    return response;
}

// Enter key on NISN input
const nisnInput = document.getElementById('nisnInput');
if (nisnInput) {
    nisnInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') cariSiswa();
    });
}

function switchMode(mode) {
    portalMode = mode;
    const card = document.getElementById('cardNisn');
    const title = document.getElementById('modeTitle');
    const subtitle = document.getElementById('modeSubtitle');
    const icon = document.getElementById('modeIcon');

    card.classList.remove('d-none');
    resultArea.innerHTML = '';
    nisnInput.value = '';

    if (mode === 'beli') {
        title.innerText = 'Pesan Seragam Baru';
        subtitle.innerHTML = 'Khusus siswa yang pertama kali memesan<br><span style="font-weight: 800; color: #dc2626; display: block; margin-top: 6px; font-size: 13px; letter-spacing: 0.5px;"><i class="fa-solid fa-circle-exclamation me-1"></i>MASUKAN NISN</span>';
        icon.innerHTML = '<i class="fa-solid fa-shirt"></i>';
        icon.style.background = 'var(--primary-ultra-light)';
        icon.style.color = 'var(--primary)';
    } else {
        title.innerText = 'Bayar Seragam & Cek Status';
        subtitle.innerHTML = 'Lakukan pembayaran angsuran/pelunasan<br><span style="font-weight: 800; color: #d97706; display: block; margin-top: 6px; font-size: 13px; letter-spacing: 0.5px;"><i class="fa-solid fa-circle-exclamation me-1"></i>MASUKAN NISN</span>';
        icon.innerHTML = '<i class="fa-solid fa-file-invoice-dollar"></i>';
        icon.style.background = '#fef3c7';
        icon.style.color = '#d97706';
    }

    setTimeout(() => {
        card.scrollIntoView({ behavior: 'smooth' });
        nisnInput.focus();
    }, 100);
}

function cariSiswa() {
    const nisn = document.getElementById('nisnInput').value.trim();
    if (!nisn || nisn.length < 3) {
        alert('Masukkan NISN minimal 3 karakter');
        return;
    }

    document.getElementById('btnCari').disabled = true;
    resultArea.innerHTML = `
        <div class="card-glass fade-in">
            <div class="loading-state">
                <div class="loading-spinner"></div>
                <div style="font-weight: 700; color: var(--gray);">Mencari data siswa...</div>
            </div>
        </div>
    `;

    postWithCSRF('/pesan-seragam/cari', { nisn: nisn })
    .then(r => r.json())
    .then(data => {
        document.getElementById('btnCari').disabled = false;
        if (data.found) {
            currentData = data;
            renderSiswaFound(data);
        } else {
            renderNotFound(data.message);
        }
    })
    .catch(err => {
        document.getElementById('btnCari').disabled = false;
        renderNotFound('Terjadi kesalahan koneksi. Coba lagi.');
    });
}

function renderNotFound(message) {
    resultArea.innerHTML = `
        <div class="card-glass fade-in">
            <div class="not-found">
                <div class="icon"><i class="fa-solid fa-user-xmark"></i></div>
                <h3 style="font-size: 16px; font-weight: 800; margin: 0 0 6px;">Data Tidak Ditemukan</h3>
                <p style="font-size: 13px; color: var(--gray);">${message}</p>
            </div>
        </div>
    `;
}

function renderSiswaFound(data) {
    const s = data.siswa;
    const t = data.tagihan;
    const payments = data.pembayarans || [];
    const tr = data.transfer || {};

    let html = `<div class="fade-in">`;

    // Student Info Card
    html += `
        <div class="card-glass">
            <div class="card-inner">
                <div class="student-card">
                    <h3 class="student-name">${s.nama_siswa}</h3>
                    <div class="student-meta">
                        <i class="fa-solid fa-id-badge me-1"></i>NISN: ${s.nisn}
                        ${s.kelas ? ' • Kelas ' + s.kelas : ''}
                        ${s.asal_smp ? ' • ' + s.asal_smp : ''}
                    </div>
                </div>

                ${s.is_pesan_online ? `
                <div class="finance-grid" style="${portalMode === 'beli' ? 'grid-template-columns: 1fr;' : ''}">
                    <div class="finance-box fb-target">
                        <div class="f-label">Total Harga</div>
                        <div class="f-value">${t.target_format}</div>
                    </div>
                    ${portalMode !== 'beli' ? `
                    <div class="finance-box fb-paid">
                        <div class="f-label">Sudah Bayar</div>
                        <div class="f-value">${t.terbayar_format}</div>
                    </div>
                    ${t.is_lunas
                         ? `<div class="finance-box fb-lunas"><div class="f-label">Status</div><div class="f-value"><i class="fa-solid fa-check-circle"></i> LUNAS</div></div>`
                         : `<div class="finance-box fb-sisa"><div class="f-label">Sisa</div><div class="f-value">${t.sisa_format}</div></div>`
                    }
                    ` : ''}
                </div>
                ` : ''}

                ${payments.some(p => p.status === 'verified') ? `
                <div class="card-glass" style="border: none; background: linear-gradient(135deg, #059669 0%, #10B981 100%); color: white; margin-top: 12px;">
                    <div class="card-inner text-center py-3">
                        <div style="font-size: 11px; font-weight: 700; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">Status Pembayaran</div>
                        <div style="font-size: 16px; font-weight: 800; margin-top: 4px;">
                            <i class="fa-solid fa-certificate me-1"></i> PEMBAYARAN SUDAH DIKONFIRMASI ADMIN
                        </div>
                    </div>
                </div>
                ` : ''}
    `;

    if (s.jadwal_pengukuran && !s.rejected_reason) {
        html += `
        <div class="card-glass" style="border: 2px solid #3b82f6; background: #eff6ff;">
            <div class="card-head" style="border-bottom: 1px solid #bfdbfe;">
                <div class="icon-circle" style="background: #bfdbfe; color: #1d4ed8;">
                    <i class="fa-solid fa-circle-info"></i>
                </div>
                <div>
                    <h2 style="color: #1e3a8a;">KETERANGAN</h2>
                </div>
            </div>
            <div class="card-inner">
                <p style="font-size: 14px; font-weight: 600; color: #1e40af; margin: 0;">${s.jadwal_pengukuran}</p>
            </div>
        </div>
        `;
    }

    if (portalMode === 'beli' && !s.is_pesan_online) {
        // Mode Beli & belum konfirmasi
        // Add Package Details Info Card
        let packageItemsHtml = '';
        if (data.setting && data.setting.deskripsi_publik) {
            let descList = data.setting.deskripsi_publik.split('\n');
            descList.forEach(item => {
                if(item.trim()) packageItemsHtml += `<li class="package-item"><i class="fa-solid fa-check-circle"></i> ${item.trim()}</li>`;
            });
        } else if (data.setting && data.setting.jenis_seragam && Array.isArray(data.setting.jenis_seragam)) {
            data.setting.jenis_seragam.forEach(item => {
                packageItemsHtml += `<li class="package-item"><i class="fa-solid fa-check-circle"></i> ${item}</li>`;
            });
        }

        let hargaPaketStr = new Intl.NumberFormat('id-ID').format(data.setting.harga_paket || 0);
        html += `
            <div class="package-info-card">
                <h4><i class="fa-solid fa-box-open"></i> Paket Seragam Seharga Rp ${hargaPaketStr} Akan Mendapatkan:</h4>
                <ul class="package-list">
                    ${packageItemsHtml}
                </ul>
            </div>
        `;

        // Declaration + Submit Form
        html += `
            </div>
        </div>

        <div class="card-glass">
            <div class="card-head">
                <div class="icon-circle" style="background: #FFFBEB; color: #D97706;">
                    <i class="fa-solid fa-file-signature"></i>
                </div>
                <div>
                    <h2>Pernyataan & Pembayaran</h2>
                    <p>Konfirmasi pesanan dan rencana bayar</p>
                </div>
            </div>
            <div class="card-inner">
                <div class="declaration-box">
                    <label>
                        <input type="checkbox" id="chkPernyataan" onchange="updateSubmitButton()">
                        <span>DENGAN INI SAYA MELAKUKAN PEMESANAN SERAGAM KEPADA KOPERASI BUDI UTAMA TANPA PAKSAAN SIAPAPUN.</span>
                    </label>
                </div>
                
                <div class="nominal-section mt-4">
                    <div class="quick-grid" style="grid-template-columns: 1fr;">
                        <button type="button" class="quick-chip full-amount" onclick="setRencanaLunas(${t.sisa})">
                            <i class="fa-solid fa-bolt me-1"></i> KLIK DISINI UNTUK BAYAR LUNAS (Rp ${new Intl.NumberFormat('id-ID').format(t.sisa)})
                        </button>
                    </div>
                </div>

                <button type="button" class="btn-bayar-utama" id="btnSubmitPesanan" disabled onclick="submitPesanan()">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span id="btnSubmitText">Konfirmasi Pesanan</span>
                </button>
                <div style="font-size: 12px; color: #dc2626; font-style: italic; margin-top: 12px; font-weight: 600; text-align: center; line-height: 1.4;">
                    *Jika ada yang ingin ditanyakan terkait pemesanan seragam khas, silahkan klik menu HUBUNGI PETUGAS pada menu di atas.
                </div>
            </div>
        </div>`;

    } else if (portalMode === 'beli' && s.is_pesan_online) {
        // Jika di menu PESAN tapi sudah pernah pesan
        html += `
            <div class="card-glass" style="border: 2px solid var(--primary-ultra-light); background: #f8fafc;">
                <div class="card-inner text-center py-5">
                    <div class="icon-circle mx-auto mb-4" style="width: 64px; height: 64px; background: #dcfce7; color: #16a34a; font-size: 28px;">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <h3 style="font-weight: 800; font-size: 18px; color: var(--dark); margin-bottom: 12px;">Pemesanan Sudah Tercatat!</h3>
                    <p style="font-size: 14px; color: var(--gray); line-height: 1.6; margin-bottom: 24px;">
                        ANDA SUDAH MELAKUKAN PEMESANAN SERAGAM. <br>
                        JIKA INGIN MELAKUKAN PEMBAYARAN, KONFIRMASI PEMBAYARAN, ATAU CEK STATUS PEMBAYARAN, SILAHKAN KLIK TOMBOL DI BAWAH INI:
                    </p>
                    <button onclick="switchMode('bayar')" class="btn btn-primary fw-bold" style="border-radius: 12px; padding: 12px 32px; background: var(--primary); border: none; box-shadow: 0 4px 12px rgba(10, 61, 115, 0.2);">
                        <i class="fa-solid fa-wallet me-2"></i>MENU BAYAR / CEK STATUS
                    </button>
                </div>
            </div>`;
    } else if (!s.is_pesan_online) {
        // Cek Status mode but student hasn't ordered yet
        html += `
            </div></div>
            <div class="card-glass" style="border: 2px solid #FCD34D; background: #FFFBEB;">
                <div class="card-inner text-center py-5">
                    <div class="icon-circle mx-auto mb-4" style="width: 64px; height: 64px; background: #FEF3C7; color: #D97706; font-size: 28px;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <h3 style="font-weight: 800; font-size: 18px; color: #92400E; margin-bottom: 12px;">Belum Ada Pemesanan</h3>
                    <p style="font-size: 14px; color: #B45309; line-height: 1.6; margin-bottom: 24px; font-weight: 600;">
                        SILAHKAN LAKUKAN PEMESANAN SERAGAM TERLEBIH DAHULU DI MENU <b>PESAN SERAGAM</b>
                    </p>
                    <button onclick="switchMode('beli')" class="btn fw-bold" style="border-radius: 12px; padding: 12px 32px; background: var(--primary); color: white; border: none; box-shadow: 0 4px 12px rgba(10, 61, 115, 0.2);">
                        <i class="fa-solid fa-shirt me-2"></i>KLIK DISINI UNTUK PESAN SERAGAM
                    </button>
                </div>
            </div>`;
    } else {
        html += `
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px dashed #E2E8F0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <span style="font-size: 12px; font-weight: 700; color: var(--gray);">STATUS PEMBAYARAN</span>
                    ${t.is_lunas 
                        ? '<span class="badge bg-success" style="font-size: 10px;">LUNAS</span>' 
                        : '<span class="badge bg-warning text-dark" style="font-size: 10px;">BELUM LUNAS</span>'}
                </div>
            </div>
        </div></div>`;

        let isCicilan = (t.terbayar > 0) || (s.rencana_bayar > 0 && s.rencana_bayar < t.target);
        let btnText = isCicilan ? 'KLIK DISINI UNTUK BAYAR SERAGAM' : 'BAYAR SERAGAM';
        let descText = isCicilan ? 'Klik untuk membayar cicilan berikutnya' : 'Klik untuk melakukan pembayaran';

        if (t.is_lunas) {
            html += `
            <div class="card-glass shadow-sm" style="margin-top: 16px;">
                <div class="card-inner text-center py-4">
                    <i class="fa-solid fa-circle-check text-success" style="font-size: 48px; margin-bottom: 12px;"></i>
                    <h3 style="font-weight: 800; font-size: 16px; color: var(--success); margin: 0;">Tagihan Sudah Lunas</h3>
                    <p class="text-muted small mt-2">Terima kasih, administrasi seragam Anda telah selesai.</p>
                </div>
            </div>`;
        } else {
            html += `
            <div class="card-glass shadow-sm" style="margin-top: 16px; border: none; background: var(--primary); color: white;">
                <div class="card-inner text-center py-4">
                    <div style="font-size: 11px; font-weight: 700; opacity: 0.8; text-transform: uppercase; margin-bottom: 8px;">Kelanjutan Pembayaran</div>
                    <button onclick="tampilInstruksiCicilan()" class="btn btn-light fw-bold" style="border-radius: 30px; padding: 10px 24px; color: var(--primary);">
                        <i class="fa-solid fa-money-bill-wave me-2"></i>${btnText}
                    </button>
                    <p style="font-size: 11px; margin-top: 12px; opacity: 0.8;">${descText}</p>
                </div>
            </div>

            <div class="card-glass shadow-sm d-none" id="cardInstruksiTransfer" style="margin-top: 16px; border: 2px solid var(--primary-light);">
                <div class="card-head" style="background: #f8fafc;">
                    <div class="icon-circle" style="background: var(--primary); color: white;">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <div>
                        <h2 style="font-size: 15px;">Instruksi Transfer</h2>
                        <p style="font-size: 11px;">Lakukan pembayaran ke rekening berikut</p>
                    </div>
                </div>
                <div class="card-inner">
                    <div id="sectionNominalTransfer" style="text-align: center; margin-bottom: 20px;">
                        ${s.has_pending ? `
                            <div class="alert alert-warning mb-4" style="font-size: 14px; text-align: center; border-radius: 12px; border: 1px solid #FDE68A; background: #FFFBEB; color: #92400E; padding: 20px;">
                                <i class="fa-solid fa-clock-rotate-left" style="font-size: 24px; display: block; margin-bottom: 12px; color: #D97706;"></i> 
                                <span style="font-weight: 600;">Pembayaran sedang menunggu verifikasi admin.</span>
                            </div>
                        ` : `
                            ${s.rejected_reason ? `
                                <div class="alert alert-danger mb-4" style="font-size: 13px; text-align: left; border-radius: 12px; border: 1px solid #FECACA; background: #FEF2F2; color: #991B1B; padding: 16px;">
                                    <div style="display: flex; gap: 10px; align-items: start;">
                                        <i class="fa-solid fa-circle-xmark" style="font-size: 20px; color: #DC2626; margin-top: 2px;"></i>
                                        <div>
                                            <span style="font-weight: 800; font-size: 14px; display: block; margin-bottom: 4px; color: #DC2626;">PEMBAYARAN SEBELUMNYA DITOLAK</span>
                                            <span style="font-weight: 600;">Alasan:</span>
                                            <p style="margin: 4px 0 0; font-weight: 700; color: #B91C1C;">"${s.rejected_reason}"</p>
                                            <span style="display: block; margin-top: 8px; font-size: 11px; opacity: 0.9;">Silakan upload ulang bukti transfer yang benar di bawah ini.</span>
                                        </div>
                                    </div>
                                </div>
                            ` : ''}
                            <div style="font-size: 13px; color: var(--gray); font-weight: 700;">TOTAL YANG HARUS DITRANSFER:</div>
                            <div style="font-size: 28px; font-weight: 900; color: var(--primary); margin: 4px 0;" id="displayNominalTransfer">${tr.nominal_transfer_format}</div>
                            <div style="font-size: 11px; background: #FFFBEB; border: 1px dashed #F59E0B; padding: 8px; border-radius: 8px; color: #D97706; display: inline-block; width: 100%; margin-bottom: 12px; text-align: center;">
                                <i class="fa-solid fa-circle-info me-1"></i> Nominal sudah termasuk kode unik dari 3 digit akhir NISN Anda
                            </div>

                            <button onclick="tampilInputUbahNominal()" class="btn btn-sm btn-outline-secondary mb-3" style="border-radius: 8px; font-size: 11px; font-weight: 700;">
                                <i class="fa-solid fa-pen me-1"></i> Ubah Nominal Cicilan
                            </button>

                            <div id="wrapperUbahNominal" class="d-none" style="background: white; border: 1px solid #E2E8F0; border-radius: 12px; padding: 15px; margin-bottom: 15px; text-align: left;">
                                 <label style="font-size: 11px; font-weight: 700; color: var(--gray); margin-bottom: 5px; display: block;">Masukkan Nominal Cicilan Baru</label>
                                 <div class="input-group">
                                     <span class="input-group-text" style="background: #F8FAF9; border-right: none; font-weight: 700;">Rp</span>
                                     <input type="text" id="inputUbahNominal" class="form-control" style="border-left: none; font-weight: 700;" placeholder="Contoh: 100.000">
                                     <button onclick="simpanNominalBaru()" class="btn btn-primary fw-bold">Simpan</button>
                                 </div>
                            </div>

                            <div style="background: #F1F5F9; border-radius: 12px; padding: 16px; text-align: left;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                    <div>
                                        <div style="font-size: 11px; color: var(--gray); font-weight: 600;">Bank Tujuan</div>
                                        <div style="font-size: 14px; font-weight: 800;">${tr.bank}</div>
                                    </div>
                                    <img src="/img/logo-bsi.png" style="height: 60px; width: auto; object-fit: contain;" alt="BSI">
                                </div>
                                <div style="margin-bottom: 12px;">
                                    <div style="font-size: 11px; color: var(--gray); font-weight: 600;">Nomor Rekening</div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 8px 12px; border-radius: 8px; border: 1px solid #E2E8F0; margin-top: 4px;">
                                        <span style="font-size: 18px; font-weight: 900; letter-spacing: 1px;">${tr.no_rekening}</span>
                                        <button onclick="copyToClipboard('${tr.no_rekening}')" style="background: none; border: none; color: var(--primary); cursor: pointer; font-size: 14px;">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <div style="font-size: 11px; color: var(--gray); font-weight: 600;">Atas Nama</div>
                                    <div style="font-size: 14px; font-weight: 800;">${tr.atas_nama}</div>
                                </div>
                            </div>
                            
                            <div style="margin-top: 16px; font-size: 12px; color: var(--gray); line-height: 1.5; text-align: center;">
                                Mohon transfer <b>Tepat Sesuai Nominal</b> di atas <b>UNTUK MEMUDAHKAN ADMIN MELAKUKAN PENGECEKAN</b>. <br>
                                Kelebihan bayar karena kode unik akan diganti berupa souvenir.
                            </div>

                            <div style="margin-top: 12px; background: #E8F0FE; border: 1px solid #BEE3F8; padding: 10px 12px; border-radius: 10px; color: #0A3D73; font-size: 11px; font-weight: 800; text-align: center; line-height: 1.4;">
                                <i class="fa-solid fa-circle-info me-1"></i> PEMBAYARAN SECARA TRANSFER DAPAT DILAKUKAN DI LOKET BRILink TERDEKAT
                            </div>

                            <button onclick="bukaModalKonfirmasi()" class="btn w-100 mt-3" style="background: var(--primary); color: white; border-radius: 12px; padding: 12px; font-weight: 700; border: none;">
                                <i class="fa-solid fa-cloud-arrow-up me-2"></i>Konfirmasi Saya Sudah Transfer
                            </button>
                        `}
                    </div>
                </div>
            </div>`;
        }
    }

    if (s.is_pesan_online) {
        html += `
        <div style="margin-top: 16px;">
            <button onclick="toggleRiwayat()" class="btn btn-outline-primary w-100 fw-bold" style="border-radius: 12px; padding: 12px; border: 2px solid var(--primary-ultra-light); color: var(--primary); background: white;">
                <i class="fa-solid fa-clock-rotate-left me-2"></i>RIWAYAT PEMBAYARAN
            </button>
        </div>

        <div id="sectionRiwayat" class="d-none" style="margin-top: 12px;">
            <div class="card-glass">
                <div class="card-head">
                    <div class="icon-circle" style="background: #F0FDF4; color: var(--success);">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <div>
                        <h2 style="font-size: 15px;">Daftar Riwayat Pembayaran</h2>
                        <p style="font-size: 11px;">${payments.length} transaksi tercatat</p>
                    </div>
                </div>
                <div class="card-inner" style="padding-top: 6px;">`;
        
        if (payments.length === 0) {
            html += `<div class="text-center py-4 text-muted small">Belum ada riwayat pembayaran.</div>`;
        } else {
            payments.forEach(p => {
                html += `
                <div class="history-item">
                    <div>
                        <div class="hist-date">${p.tanggal}</div>
                        <div class="hist-note">${p.keterangan}</div>
                        ${p.status === 'verified' 
                            ? `<span class="badge bg-success mt-1" style="font-size: 10px;">SUDAH DIKONFIRMASI ADMIN</span>` 
                            : (p.status === 'rejected' 
                                ? `<span class="badge bg-danger mt-1" style="font-size: 10px;">DITOLAK OLEH ADMIN</span><div style="font-size: 11px; color: #dc2626; font-weight: 700; margin-top: 4px;"><i class="fa-solid fa-circle-exclamation me-1"></i>Alasan: "${p.keterangan}"</div>`
                                : `<span class="badge bg-warning text-dark mt-1" style="font-size: 10px;">MENUNGGU KONFIRMASI ADMIN</span>`)}
                    </div>
                    <div style="text-align: right;">
                        <div class="hist-amount">+ Rp ${p.jumlah}</div>
                    </div>
                </div>`;
            });
        }
        html += `</div></div></div>`;
    }

    html += `</div>`;
    resultArea.innerHTML = html;
}

let rencanaBayarNominal = 0;

function formatRencanaBayar(input) {
    let val = input.value.replace(/[^0-9]/g, '');
    if (val) {
        rencanaBayarNominal = parseInt(val, 10);
        if (currentData && currentData.tagihan && rencanaBayarNominal > currentData.tagihan.sisa) {
            rencanaBayarNominal = currentData.tagihan.sisa;
            alert('Nominal rencana bayar tidak boleh melebihi sisa yang harus dibayar (' + currentData.tagihan.sisa_format + ')');
        }
        input.value = rencanaBayarNominal.toLocaleString('id-ID');
    } else {
        rencanaBayarNominal = 0;
        input.value = '';
    }
    updateSubmitButton();
}

function setRencanaLunas(amount) {
    rencanaBayarNominal = amount;
    const input = document.getElementById('inputRencanaBayar');
    if (input) {
        input.value = amount.toLocaleString('id-ID');
    }
    
    const btn = document.querySelector('.quick-chip.full-amount');
    if (btn) {
        btn.classList.add('active-chip');
    }
    
    updateSubmitButton();
}

function updateSubmitButton() {
    const btn = document.getElementById('btnSubmitPesanan');
    if (!btn) return;
    const chk = document.getElementById('chkPernyataan');
    
    // minimal 10.000 for standard transfer
    const isNominalValid = rencanaBayarNominal >= 10000;
    
    btn.disabled = !(chk && chk.checked && isNominalValid);
}

function submitPesanan() {
    if (!currentData) return;
    const chk = document.getElementById('chkPernyataan');
    if (!chk.checked) {
        alert('Anda harus menyetujui pernyataan terlebih dahulu.');
        return;
    }
    
    if (rencanaBayarNominal < 10000) {
        alert('Rencana nominal pembayaran minimal Rp 10.000');
        return;
    }

    const btn = document.getElementById('btnSubmitPesanan');
    btn.disabled = true;
    document.getElementById('btnSubmitText').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';

    postWithCSRF('/pesan-seragam/submit', {
        nisn: currentData.siswa.nisn,
        pernyataan: true,
        rencana_bayar: rencanaBayarNominal
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Modify currentData to simulate "Cek Status" mode but with the custom nominal
            currentData.siswa.is_pesan_online = true;
            
            // Calculate custom transfer amount
            const kodeUnik = currentData.transfer.kode_unik;
            const base = Math.floor(rencanaBayarNominal / 1000) * 1000;
            const transferAmount = base + kodeUnik;
            
            currentData.transfer.nominal_transfer = transferAmount;
            currentData.transfer.nominal_transfer_format = 'Rp ' + transferAmount.toLocaleString('id-ID');
            
            // switch mode to show transfer instructions
            portalMode = 'cek';
            renderSiswaFound(currentData);
        } else {
            alert(data.error || 'Terjadi kesalahan');
            btn.disabled = false;
            document.getElementById('btnSubmitText').innerHTML = 'Konfirmasi Pesanan';
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi');
        btn.disabled = false;
        document.getElementById('btnSubmitText').innerHTML = 'Konfirmasi Pesanan';
    });
}

function tampilInstruksiCicilan() {
    const card = document.getElementById('cardInstruksiTransfer');
    if (card) {
        card.classList.remove('d-none');
        // Scroll ke card
        card.scrollIntoView({ behavior: 'smooth' });
    }
}

function toggleRiwayat() {
    const section = document.getElementById('sectionRiwayat');
    if (section) {
        section.classList.toggle('d-none');
        if (!section.classList.contains('d-none')) {
            section.scrollIntoView({ behavior: 'smooth' });
        }
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Nomor rekening berhasil disalin!');
    }, function(err) {
        alert('Gagal menyalin nomor rekening.');
    });
}
function bukaModalKonfirmasi() {
    if (!currentData) return;
    document.getElementById('konfirmasiNisn').value = currentData.siswa.nisn;
    document.getElementById('konfirmasiNominal').value = currentData.transfer.nominal_transfer;
    
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('konfirmasiTanggal').value = today;
    document.getElementById('konfirmasiFile').value = '';
    
    new bootstrap.Modal(document.getElementById('modalKonfirmasiBayar')).show();
}

function submitKonfirmasi(e) {
    e.preventDefault();
    
    const form = document.getElementById('formKonfirmasiBayar');
    const formData = new FormData(form);
    
    const btn = document.getElementById('btnSubmitKonfirmasi');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengunggah...';
    
    postWithCSRF('/pesan-seragam/konfirmasi-bayar', formData, true)
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalKonfirmasiBayar')).hide();
            
            // Show Success UI
            resultArea.innerHTML = `
                <div class="card-glass shadow-sm fade-in" style="margin-top: 16px;">
                    <div class="card-inner text-center py-5">
                        <i class="fa-solid fa-check-circle" style="font-size: 56px; color: var(--success); margin-bottom: 16px;"></i>
                        <h3 style="font-weight: 800; font-size: 18px; margin: 0 0 8px;">Berhasil Terkirim!</h3>
                        <p class="text-muted" style="font-size: 13px; margin-bottom: 24px;">
                            Terima kasih. Bukti pembayaran Anda telah kami terima dan sedang <b>menunggu verifikasi</b> admin.
                        </p>
                        <button onclick="cariSiswa()" class="btn btn-outline-primary fw-bold" style="border-radius: 8px;">
                            <i class="fa-solid fa-arrow-rotate-right me-1"></i> Refresh Status
                        </button>
                    </div>
                </div>
            `;
            
        } else {
            alert(data.error || 'Gagal mengirim konfirmasi.');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi.');
        btn.disabled = false;
        btn.innerHTML = originalText;
    });
}
function tampilInputUbahNominal() {
    const wrapper = document.getElementById('wrapperUbahNominal');
    wrapper.classList.toggle('d-none');
    const input = document.getElementById('inputUbahNominal');
    
    // Auto format input
    input.addEventListener('input', function() {
        let val = this.value.replace(/[^0-9]/g, '');
        if(val) this.value = parseInt(val, 10).toLocaleString('id-ID');
        else this.value = '';
    });
    
    if(!wrapper.classList.contains('d-none')) input.focus();
}

function simpanNominalBaru() {
    const input = document.getElementById('inputUbahNominal');
    const val = input.value.replace(/[^0-9]/g, '');
    if(!val || parseInt(val) < 10000) {
        alert('Nominal minimal Rp 10.000');
        return;
    }

    if (currentData && currentData.tagihan && parseInt(val) > currentData.tagihan.sisa) {
        alert('Nominal cicilan tidak boleh melebihi sisa yang harus dibayar (' + currentData.tagihan.sisa_format + ')');
        return;
    }

    const btn = event.target;
    btn.disabled = true;
    btn.innerText = '...';

    postWithCSRF('/pesan-seragam/update-rencana', {
        nisn: currentData.siswa.nisn,
        rencana_bayar: parseInt(val)
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            document.getElementById('displayNominalTransfer').innerText = data.nominal_transfer_format;
            document.getElementById('wrapperUbahNominal').classList.add('d-none');
            
            // Show hidden sections for installments
            const secNominal = document.getElementById('sectionNominalTransfer');
            const secBank = document.getElementById('sectionInfoBank');
            if(secNominal) secNominal.classList.remove('d-none');
            if(secBank) secBank.classList.remove('d-none');

            // update local currentData
            currentData.transfer.nominal_transfer = data.nominal_transfer;
            currentData.transfer.nominal_transfer_format = data.nominal_transfer_format;
        } else {
            alert(data.error || 'Gagal mengubah nominal');
        }
        btn.disabled = false;
        btn.innerText = 'Simpan';
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi');
        btn.disabled = false;
        btn.innerText = 'Simpan';
    });
}

function batalBayar() {
    if (!confirm('Apakah Anda yakin ingin membatalkan permintaan pembayaran yang sedang menunggu verifikasi?')) return;

    postWithCSRF('/pesan-seragam/batal-bayar', {
        nisn: currentData.siswa.nisn
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            alert('Permintaan pembayaran berhasil dibatalkan.');
            cariSiswa(); // refresh
        } else {
            alert(data.error || 'Gagal membatalkan pembayaran.');
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi.');
    });
}
</script>
@endif
</body>
</html>
