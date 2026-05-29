<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presentasi Aplikasi Koperasi Budi Utama</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #0A3D73;
            --primary-light: #1a5fa0;
            --secondary: #00AEEF;
            --secondary-light: #66d4ff;
            --dark: #0d1117;
            --light: #f0f4f8;
            --accent: #FFD700;
            --accent-warm: #FF6B35;
            --glass-bg: rgba(255, 255, 255, 0.12);
            --glass-border: rgba(255, 255, 255, 0.18);
            --gradient-primary: linear-gradient(135deg, #0A3D73 0%, #00AEEF 100%);
            --gradient-dark: linear-gradient(135deg, #0d1117 0%, #1a2332 50%, #0A3D73 100%);
            --gradient-warm: linear-gradient(135deg, #FF6B35 0%, #FFD700 100%);
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ===== SLIDE BASE ===== */
        .slide {
            width: 297mm;
            height: 210mm;
            padding: 0;
            margin: 20px auto;
            background: white;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.35);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            page-break-after: always;
            border-radius: 4px;
        }

        @media print {
            body { background: none !important; }
            .slide {
                margin: 0;
                box-shadow: none;
                border: none;
                border-radius: 0;
            }
            .no-print { display: none !important; }
        }

        .content-wrap {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            flex-direction: column;
            padding: 22mm 25mm;
        }

        /* ===== GEOMETRIC DECORATIONS ===== */
        .geo-circles::before,
        .geo-circles::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            z-index: 0;
        }
        .geo-circles::before {
            width: 400px;
            height: 400px;
            top: -150px;
            right: -100px;
            background: radial-gradient(circle, rgba(0, 174, 239, 0.08) 0%, transparent 70%);
        }
        .geo-circles::after {
            width: 300px;
            height: 300px;
            bottom: -100px;
            left: -80px;
            background: radial-gradient(circle, rgba(10, 61, 115, 0.06) 0%, transparent 70%);
        }

        /* Corner accent line */
        .slide-accent-top {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: var(--gradient-primary);
            z-index: 5;
        }

        /* Dot pattern decoration */
        .dot-pattern {
            position: absolute;
            width: 200px;
            height: 200px;
            opacity: 0.04;
            z-index: 0;
            background-image: radial-gradient(circle, var(--primary) 1.5px, transparent 1.5px);
            background-size: 20px 20px;
        }

        /* ===== TYPOGRAPHY ===== */
        .slide-title {
            font-weight: 800;
            font-size: 36pt;
            color: var(--primary);
            margin-bottom: 8pt;
            letter-spacing: -0.5px;
            line-height: 1.15;
        }

        .slide-subtitle {
            font-size: 15pt;
            color: #64748b;
            font-weight: 400;
            margin-bottom: 20pt;
            padding-left: 2px;
        }

        .section-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: var(--gradient-primary);
            color: white;
            padding: 8px 22px;
            border-radius: 50px;
            font-size: 11pt;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 15pt;
        }

        .section-badge i {
            font-size: 13pt;
        }

        h3.card-title {
            font-weight: 700;
            color: var(--primary);
            font-size: 17pt;
            margin-bottom: 8pt;
        }

        p.card-desc {
            font-size: 12pt;
            line-height: 1.55;
            color: #555;
            margin: 0;
        }

        ul.feature-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        ul.feature-list li {
            font-size: 13pt;
            color: #444;
            padding: 6px 0;
            padding-left: 28px;
            position: relative;
            line-height: 1.45;
        }

        ul.feature-list li::before {
            content: '';
            position: absolute;
            left: 0;
            top: 12px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--gradient-primary);
        }

        ul.feature-list li b {
            color: var(--primary);
        }

        /* ===== FEATURE CARDS ===== */
        .feature-card-v2 {
            background: white;
            border-radius: 18px;
            padding: 28px 22px;
            height: 100%;
            position: relative;
            border: 1px solid #e8edf2;
            transition: transform 0.3s;
            overflow: hidden;
        }

        .feature-card-v2::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            border-radius: 18px 18px 0 0;
        }

        .feature-card-v2.card-blue::before { background: var(--gradient-primary); }
        .feature-card-v2.card-gold::before { background: var(--gradient-warm); }
        .feature-card-v2.card-teal::before { background: linear-gradient(135deg, #0d9488 0%, #2dd4bf 100%); }

        .card-icon-wrap {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24pt;
            color: white;
            margin-bottom: 15px;
        }

        .card-icon-wrap.bg-blue { background: var(--gradient-primary); }
        .card-icon-wrap.bg-gold { background: var(--gradient-warm); }
        .card-icon-wrap.bg-teal { background: linear-gradient(135deg, #0d9488 0%, #2dd4bf 100%); }
        .card-icon-wrap.bg-purple { background: linear-gradient(135deg, #7c3aed 0%, #a78bfa 100%); }
        .card-icon-wrap.bg-rose { background: linear-gradient(135deg, #e11d48 0%, #fb7185 100%); }

        /* ===== MOCKUP FRAME ===== */
        .mockup-frame {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 40px rgba(10, 61, 115, 0.15), 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }

        .mockup-frame img {
            width: 100%;
            display: block;
        }

        .mockup-browser-bar {
            background: #f1f5f9;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 7px;
            border-bottom: 1px solid #e2e8f0;
        }

        .dot-r { width: 10px; height: 10px; border-radius: 50%; background: #ef4444; }
        .dot-y { width: 10px; height: 10px; border-radius: 50%; background: #f59e0b; }
        .dot-g { width: 10px; height: 10px; border-radius: 50%; background: #22c55e; }

        .mockup-url {
            background: white;
            border-radius: 6px;
            padding: 4px 14px;
            font-size: 9pt;
            color: #94a3b8;
            margin-left: 12px;
            flex: 1;
            border: 1px solid #e2e8f0;
        }

        /* ===== STAT CHIPS ===== */
        .stat-chip {
            background: linear-gradient(135deg, rgba(10, 61, 115, 0.04) 0%, rgba(0, 174, 239, 0.06) 100%);
            border: 1px solid rgba(0, 174, 239, 0.15);
            border-radius: 14px;
            padding: 18px 20px;
            text-align: center;
        }

        .stat-chip .stat-number {
            font-size: 28pt;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1.1;
        }

        .stat-chip .stat-label {
            font-size: 10pt;
            color: #64748b;
            font-weight: 500;
            margin-top: 4px;
        }

        /* ===== TITLE SLIDE (Opening/Closing) ===== */
        .slide-hero {
            background: var(--gradient-dark);
            color: white;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .slide-hero .content-wrap {
            justify-content: center;
            align-items: center;
        }

        /* Animated geometric shapes for hero */
        .hero-shape {
            position: absolute;
            border-radius: 50%;
            z-index: 0;
        }

        .hero-shape-1 {
            width: 500px;
            height: 500px;
            top: -200px;
            right: -100px;
            background: radial-gradient(circle, rgba(0, 174, 239, 0.12) 0%, transparent 60%);
        }

        .hero-shape-2 {
            width: 400px;
            height: 400px;
            bottom: -180px;
            left: -120px;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.08) 0%, transparent 60%);
        }

        .hero-shape-3 {
            width: 250px;
            height: 250px;
            top: 50%;
            left: 15%;
            transform: translateY(-50%);
            background: radial-gradient(circle, rgba(0, 174, 239, 0.06) 0%, transparent 60%);
        }

        /* Grid lines background */
        .grid-bg {
            position: absolute;
            inset: 0;
            z-index: 0;
            opacity: 0.03;
            background-image:
                linear-gradient(rgba(255,255,255,0.5) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.5) 1px, transparent 1px);
            background-size: 50px 50px;
        }

        /* Glowing line accents */
        .glow-line {
            position: absolute;
            height: 2px;
            z-index: 1;
            border-radius: 2px;
        }

        .glow-line-1 {
            width: 200px;
            top: 25%;
            right: 80px;
            background: linear-gradient(90deg, transparent, rgba(0, 174, 239, 0.4), transparent);
        }

        .glow-line-2 {
            width: 150px;
            bottom: 30%;
            left: 60px;
            background: linear-gradient(90deg, transparent, rgba(255, 215, 0, 0.3), transparent);
        }

        .hero-logo {
            height: 100px;
            margin-bottom: 30px;
            filter: drop-shadow(0 4px 20px rgba(0, 174, 239, 0.3));
        }

        .hero-title {
            font-weight: 900;
            font-size: 50pt;
            color: white;
            text-shadow: 0 4px 30px rgba(0, 0, 0, 0.3);
            letter-spacing: -1px;
            line-height: 1.1;
            margin-bottom: 12pt;
        }

        .hero-title .highlight {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-tagline {
            font-size: 17pt;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.65);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 30px;
        }

        .hero-divider {
            width: 80px;
            height: 4px;
            background: var(--gradient-warm);
            border-radius: 4px;
            margin: 0 auto 25px;
        }

        .hero-meta {
            font-size: 11pt;
            color: rgba(255, 255, 255, 0.4);
            letter-spacing: 1px;
        }

        .developer-badge {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
            padding: 12px 28px;
            border-radius: 60px;
            margin-top: 35px;
        }

        .developer-badge img {
            height: 36px;
        }

        .developer-badge span {
            color: rgba(255, 255, 255, 0.7);
            font-size: 10pt;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        /* ===== SLIDE FOOTER ===== */
        .slide-footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid #e8edf2;
            font-size: 9pt;
            color: #a0aec0;
            position: relative;
            z-index: 2;
        }

        .slide-footer .page-num {
            background: var(--gradient-primary);
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 10pt;
        }

        .footer-logo {
            height: 22px;
            opacity: 0.4;
        }

        /* ===== WAVY DIVIDER ===== */
        .wave-divider {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 120px;
            z-index: 1;
        }

        .wave-divider svg {
            width: 100%;
            height: 100%;
        }

        /* ===== NUMBERED POINTS ===== */
        .numbered-point {
            display: flex;
            gap: 16px;
            margin-bottom: 18px;
            align-items: flex-start;
        }

        .numbered-point .num {
            width: 38px;
            height: 38px;
            min-width: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15pt;
            font-weight: 800;
            color: white;
            background: var(--gradient-primary);
        }

        .numbered-point .num-text h4 {
            font-size: 14pt;
            font-weight: 700;
            color: var(--primary);
            margin: 0 0 2px;
        }

        .numbered-point .num-text p {
            font-size: 11pt;
            color: #64748b;
            margin: 0;
            line-height: 1.4;
        }

        /* ===== MINI ICON BOX ===== */
        .mini-icon-box {
            background: linear-gradient(135deg, rgba(10, 61, 115, 0.03) 0%, rgba(0, 174, 239, 0.05) 100%);
            border: 1px solid rgba(0, 174, 239, 0.1);
            border-radius: 16px;
            padding: 22px 20px;
            text-align: center;
            height: 100%;
        }

        .mini-icon-box i {
            font-size: 26pt;
            margin-bottom: 12px;
            display: block;
        }

        .mini-icon-box i.clr-blue { color: var(--secondary); }
        .mini-icon-box i.clr-gold { color: var(--accent-warm); }
        .mini-icon-box i.clr-teal { color: #0d9488; }
        .mini-icon-box i.clr-purple { color: #7c3aed; }

        .mini-icon-box h4 {
            font-size: 13pt;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .mini-icon-box p {
            font-size: 10pt;
            color: #64748b;
            margin: 0;
            line-height: 1.35;
        }

        /* ===== QUOTE / HIGHLIGHT BOX ===== */
        .highlight-box {
            background: linear-gradient(135deg, var(--primary) 0%, #00AEEF 100%);
            color: white;
            border-radius: 18px;
            padding: 25px 30px;
            position: relative;
            overflow: hidden;
        }

        .highlight-box::before {
            content: '\f10d';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: -5px;
            right: 20px;
            font-size: 60pt;
            opacity: 0.08;
        }

        .highlight-box h4 {
            font-size: 16pt;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .highlight-box p {
            font-size: 12pt;
            color: rgba(255, 255, 255, 0.85);
            margin: 0;
            line-height: 1.5;
        }

        /* ===== FLOATING ACTION MENU ===== */
        .fab-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 12px;
        }

        .fab-menu {
            display: flex;
            flex-direction: column;
            gap: 10px;
            opacity: 0;
            transform: translateY(20px) scale(0.9);
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .fab-container.open .fab-menu {
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: all;
        }

        .fab-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 24px;
            border-radius: 60px;
            font-weight: 700;
            font-size: 11pt;
            color: white;
            border: none;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            letter-spacing: 0.3px;
            white-space: nowrap;
            text-decoration: none;
        }

        .fab-btn:hover {
            transform: translateY(-2px);
            color: white;
        }

        .fab-download {
            background: linear-gradient(135deg, #e11d48 0%, #f43f5e 100%);
            box-shadow: 0 8px 25px rgba(225, 29, 72, 0.4);
        }
        .fab-download:hover { box-shadow: 0 12px 35px rgba(225, 29, 72, 0.55); }

        .fab-print {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
        }
        .fab-print:hover { box-shadow: 0 12px 35px rgba(99, 102, 241, 0.55); }

        .fab-toggle {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: var(--gradient-primary);
            color: white;
            border: none;
            font-size: 22pt;
            cursor: pointer;
            box-shadow: 0 8px 30px rgba(10, 61, 115, 0.4);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .fab-toggle:hover {
            transform: scale(1.08);
            box-shadow: 0 12px 40px rgba(10, 61, 115, 0.55);
        }

        .fab-container.open .fab-toggle {
            transform: rotate(45deg);
            background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
        }

        /* ===== PROGRESS OVERLAY ===== */
        .pdf-overlay {
            position: fixed;
            inset: 0;
            background: rgba(13, 17, 23, 0.85);
            backdrop-filter: blur(8px);
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .pdf-overlay.active {
            display: flex;
        }

        .pdf-progress-box {
            background: white;
            border-radius: 24px;
            padding: 50px 60px;
            text-align: center;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
            max-width: 420px;
            width: 90%;
        }

        .pdf-progress-box h3 {
            font-weight: 800;
            font-size: 18pt;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .pdf-progress-box p {
            font-size: 11pt;
            color: #64748b;
            margin-bottom: 25px;
        }

        .progress-bar-wrap {
            background: #e2e8f0;
            border-radius: 12px;
            height: 14px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .progress-bar-fill {
            height: 100%;
            border-radius: 12px;
            background: var(--gradient-primary);
            width: 0%;
            transition: width 0.4s ease;
        }

        .progress-text {
            font-size: 10pt;
            color: #94a3b8;
            font-weight: 600;
        }

        /* ===== CLOSING SLIDE EXTRAS ===== */
        .closing-cards {
            display: flex;
            gap: 20px;
            margin-top: 30px;
        }

        .closing-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(8px);
            border-radius: 16px;
            padding: 18px 24px;
            text-align: center;
            flex: 1;
        }

        .closing-card i {
            font-size: 22pt;
            color: var(--accent);
            margin-bottom: 8px;
            display: block;
        }

        .closing-card h5 {
            font-size: 12pt;
            font-weight: 600;
            color: white;
            margin-bottom: 4px;
        }

        .closing-card p {
            font-size: 9pt;
            color: rgba(255,255,255,0.5);
            margin: 0;
        }

        /* Floating particles for hero slides */
        .particle {
            position: absolute;
            border-radius: 50%;
            z-index: 0;
        }
        .p1 { width: 6px; height: 6px; background: rgba(0,174,239,0.3); top: 20%; right: 25%; }
        .p2 { width: 4px; height: 4px; background: rgba(255,215,0,0.4); top: 40%; right: 10%; }
        .p3 { width: 8px; height: 8px; background: rgba(0,174,239,0.15); bottom: 25%; left: 20%; }
        .p4 { width: 5px; height: 5px; background: rgba(255,255,255,0.15); top: 15%; left: 30%; }
        .p5 { width: 3px; height: 3px; background: rgba(255,215,0,0.25); bottom: 35%; right: 30%; }
        .p6 { width: 7px; height: 7px; background: rgba(0,174,239,0.1); top: 60%; left: 10%; }
    </style>
</head>
<body>

    <!-- Floating Action Menu -->
    <div class="fab-container no-print" id="fabContainer">
        <div class="fab-menu">
            <button class="fab-btn fab-download" onclick="downloadPDF()" id="btnDownload">
                <i class="fa-solid fa-download"></i> Download PDF
            </button>
            <button class="fab-btn fab-print" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Cetak Langsung
            </button>
        </div>
        <button class="fab-toggle" onclick="toggleFab()" title="Menu">
            <i class="fa-solid fa-plus"></i>
        </button>
    </div>

    <!-- Progress Overlay -->
    <div class="pdf-overlay" id="pdfOverlay">
        <div class="pdf-progress-box">
            <h3><i class="fa-solid fa-file-pdf" style="color: #e11d48;"></i></h3>
            <h3>Membuat PDF...</h3>
            <p id="pdfStatus">Mempersiapkan slide...</p>
            <div class="progress-bar-wrap">
                <div class="progress-bar-fill" id="pdfProgress"></div>
            </div>
            <div class="progress-text" id="pdfPercent">0%</div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 1: OPENING / JUDUL --}}
    {{-- ============================================================ --}}
    <div class="slide slide-hero">
        <div class="grid-bg"></div>
        <div class="hero-shape hero-shape-1"></div>
        <div class="hero-shape hero-shape-2"></div>
        <div class="hero-shape hero-shape-3"></div>
        <div class="glow-line glow-line-1"></div>
        <div class="glow-line glow-line-2"></div>
        <div class="particle p1"></div>
        <div class="particle p2"></div>
        <div class="particle p3"></div>
        <div class="particle p4"></div>
        <div class="particle p5"></div>
        <div class="particle p6"></div>

        <div class="content-wrap">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Koperasi" class="hero-logo">
            <div class="hero-divider"></div>
            <h1 class="hero-title">SISTEM INFORMASI<br><span class="highlight">KOPERASI BUDI UTAMA</span></h1>
            <p class="hero-tagline">Transformasi Digital Koperasi Modern</p>

            <div style="margin-top: 15px;">
                <p style="color: rgba(255,255,255,0.5); font-size: 13pt; margin: 0;">SMA Negeri 1 Ciruas &bull; Tahun 2026</p>
            </div>

            <div class="developer-badge">
                <img src="{{ asset('images/ciptakita-logo.png') }}" alt="CIPTAKita.id" style="filter: brightness(0) invert(1); height: 32px;">
                <span>Powered by <b style="color: white;">CIPTAKita.id</b></span>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 2: OVERVIEW / IKHTISAR --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="top: 30px; right: 30px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-solid fa-bullseye"></i> Ikhtisar Sistem</div>
            <div class="slide-title">Satu Platform,<br>Seluruh Operasional</div>
            <p class="slide-subtitle">Ekosistem digital lengkap untuk mengelola koperasi sekolah secara profesional &amp; transparan.</p>

            <div class="row g-3 flex-grow-1 align-items-center mt-2">
                <div class="col-3">
                    <div class="mini-icon-box">
                        <i class="fa-solid fa-gauge-high clr-blue"></i>
                        <h4>Dashboard</h4>
                        <p>Monitoring real-time semua data vital koperasi.</p>
                    </div>
                </div>
                <div class="col-3">
                    <div class="mini-icon-box">
                        <i class="fa-solid fa-piggy-bank clr-gold"></i>
                        <h4>Simpan Pinjam</h4>
                        <p>Kelola simpanan & pinjaman Guru serta tabungan Siswa.</p>
                    </div>
                </div>
                <div class="col-3">
                    <div class="mini-icon-box">
                        <i class="fa-solid fa-store clr-teal"></i>
                        <h4>Unit Bisnis</h4>
                        <p>Penjualan seragam, modul, Kopmart & dana transit.</p>
                    </div>
                </div>
                <div class="col-3">
                    <div class="mini-icon-box">
                        <i class="fa-solid fa-calculator clr-purple"></i>
                        <h4>Akuntansi</h4>
                        <p>Jurnal otomatis & laporan keuangan standar SAK.</p>
                    </div>
                </div>
            </div>

            <div class="highlight-box mt-4">
                <h4><i class="fa-solid fa-shield-halved me-2"></i> Keamanan & Akses</h4>
                <p>Sistem Role-Based Access Control: Admin, Manajer, Teller, Guru, dan Siswa — setiap peran hanya melihat data yang relevan dengan hak aksesnya.</p>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">02</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 3: DASHBOARD & ANALYTICS --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="bottom: 40px; left: 20px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-solid fa-chart-line"></i> Dashboard</div>
            <div class="slide-title">Dashboard & Kendali Data</div>

            <div class="row g-4 flex-grow-1 align-items-center">
                <div class="col-7">
                    <div class="mockup-frame">
                        <div class="mockup-browser-bar">
                            <div class="dot-r"></div>
                            <div class="dot-y"></div>
                            <div class="dot-g"></div>
                            <div class="mockup-url"><i class="fa-solid fa-lock" style="font-size: 8pt; margin-right: 5px;"></i> koperasi-budiutama.test/dashboard</div>
                        </div>
                        <img src="{{ asset('images/presentation/dashboard.png') }}" alt="Dashboard Preview">
                    </div>
                </div>
                <div class="col-5">
                    <div class="ps-3">
                        <h3 class="card-title" style="font-size: 20pt;">Monitoring Real-Time</h3>
                        <p class="card-desc mb-4">Akses cepat ke seluruh statistik vital koperasi dalam satu layar monitor.</p>
                        <ul class="feature-list">
                            <li><b>Infografis Dinamis</b> — Pantau total simpanan, pinjaman, dan omzet secara instan.</li>
                            <li><b>Data Anggota</b> — Statistik distribusi Guru & Siswa aktif.</li>
                            <li><b>Tracking Transaksi</b> — Riwayat keuangan yang diperbarui otomatis.</li>
                            <li><b>Multi Tahun Ajaran</b> — Filter data per periode akademik.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">03</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 4: KEUANGAN SIMPAN PINJAM --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="top: 50px; right: 20px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-solid fa-coins"></i> Keuangan</div>
            <div class="slide-title">Keuangan Simpan Pinjam</div>
            <p class="slide-subtitle">Sistem KSP yang andal dan transparan untuk meningkatkan kesejahteraan anggota.</p>

            <div class="row g-4 flex-grow-1">
                <div class="col-4">
                    <div class="feature-card-v2 card-blue">
                        <div class="card-icon-wrap bg-blue">
                            <i class="fa-solid fa-piggy-bank"></i>
                        </div>
                        <h3 class="card-title">Simpanan Terstruktur</h3>
                        <ul class="feature-list">
                            <li>Simpanan Wajib & Sukarela Guru.</li>
                            <li>Tabungan Siswa terpadu.</li>
                            <li>Kalkulasi saldo otomatis.</li>
                            <li>Export laporan PDF & Excel.</li>
                        </ul>
                    </div>
                </div>
                <div class="col-4">
                    <div class="feature-card-v2 card-gold">
                        <div class="card-icon-wrap bg-gold">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </div>
                        <h3 class="card-title">Pinjaman Cerdas</h3>
                        <ul class="feature-list">
                            <li><b>Top-Up</b>: Pinjam tanpa lunas dulu.</li>
                            <li>Jasa pinjaman berlapis.</li>
                            <li>Angsuran otomatis.</li>
                            <li>Tracking sisa pokok & jasa.</li>
                        </ul>
                    </div>
                </div>
                <div class="col-4">
                    <div class="feature-card-v2 card-teal">
                        <div class="card-icon-wrap bg-teal">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </div>
                        <h3 class="card-title">Laporan Mandiri</h3>
                        <ul class="feature-list">
                            <li>Guru & Siswa cek saldo sendiri.</li>
                            <li>Download histori PDF.</li>
                            <li>Transparansi data 24/7.</li>
                            <li>Notifikasi pembayaran.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">04</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 5: UNIT BISNIS --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="bottom: 30px; right: 40px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-solid fa-shop"></i> Unit Bisnis</div>
            <div class="slide-title">Modernisasi Unit Bisnis</div>
            <p class="slide-subtitle">Seluruh lini usaha koperasi terkelola dalam satu platform terintegrasi.</p>

            <div class="row g-4 flex-grow-1">
                <div class="col-6">
                    <div class="feature-card-v2 card-blue" style="display: flex; flex-direction: column; gap: 20px;">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="card-icon-wrap bg-blue" style="width: 48px; height: 48px; min-width: 48px; font-size: 18pt;">
                                    <i class="fa-solid fa-shirt"></i>
                                </div>
                                <h3 class="card-title mb-0" style="font-size: 16pt;">Penjualan Seragam</h3>
                            </div>
                            <p class="card-desc">Manajemen stok, pesanan massal, dan sistem cicilan tagihan per tahun ajaran yang terintegrasi langsung dengan akuntansi koperasi.</p>
                        </div>
                        <hr style="border-color: #e8edf2; margin: 0;">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="card-icon-wrap bg-purple" style="width: 48px; height: 48px; min-width: 48px; font-size: 18pt;">
                                    <i class="fa-solid fa-book"></i>
                                </div>
                                <h3 class="card-title mb-0" style="font-size: 16pt;">Penjualan Modul</h3>
                            </div>
                            <p class="card-desc">Pencatatan distribusi buku modul pelajaran siswa dengan pelaporan kas yang presisi per kategori dan per kelas.</p>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="row g-4 h-100">
                        <div class="col-12">
                            <div class="feature-card-v2 card-gold">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="card-icon-wrap bg-gold" style="width: 48px; height: 48px; min-width: 48px; font-size: 18pt;">
                                        <i class="fa-solid fa-cart-shopping"></i>
                                    </div>
                                    <div>
                                        <h3 class="card-title mb-0" style="font-size: 16pt;">Kopmart</h3>
                                        <p class="card-desc" style="font-size: 10pt;">Pencatatan harian operasional Kopmart sekolah</p>
                                    </div>
                                </div>
                                <p class="card-desc">Buku kas harian dengan fitur filter tahun ajaran, perhitungan saldo otomatis, dan laporan laba/rugi bulanan.</p>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="feature-card-v2 card-teal">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="card-icon-wrap bg-teal" style="width: 48px; height: 48px; min-width: 48px; font-size: 18pt;">
                                        <i class="fa-solid fa-money-bill-transfer"></i>
                                    </div>
                                    <div>
                                        <h3 class="card-title mb-0" style="font-size: 16pt;">Dana Transit</h3>
                                        <p class="card-desc" style="font-size: 10pt;">Keluar/masuk kas umum koperasi</p>
                                    </div>
                                </div>
                                <p class="card-desc">Tidak ada rupiah yang tidak tercatat. Setiap dana yang keluar/masuk dari kas umum terdokumentasi rapi.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">05</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 6: AKUNTANSI OTOMATIS --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="top: 60px; left: 20px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-solid fa-calculator"></i> Akuntansi</div>
            <div class="slide-title">Akuntansi Otomatis</div>

            <div class="row g-4 flex-grow-1 align-items-center">
                <div class="col-7">
                    <div class="mockup-frame">
                        <div class="mockup-browser-bar">
                            <div class="dot-r"></div>
                            <div class="dot-y"></div>
                            <div class="dot-g"></div>
                            <div class="mockup-url"><i class="fa-solid fa-lock" style="font-size: 8pt; margin-right: 5px;"></i> koperasi-budiutama.test/accounting</div>
                        </div>
                        <img src="{{ asset('images/presentation/accounting.png') }}" alt="Accounting Preview">
                    </div>
                </div>
                <div class="col-5">
                    <div class="ps-3">
                        <div class="numbered-point">
                            <div class="num">1</div>
                            <div class="num-text">
                                <h4>Triple-Entry Accounting</h4>
                                <p>Setiap transaksi otomatis mencatat jurnal debit & kredit secara real-time.</p>
                            </div>
                        </div>
                        <div class="numbered-point">
                            <div class="num">2</div>
                            <div class="num-text">
                                <h4>Buku Besar 4-Lajur</h4>
                                <p>Jurnal umum & buku besar tersusun rapi dengan format standar.</p>
                            </div>
                        </div>
                        <div class="numbered-point">
                            <div class="num">3</div>
                            <div class="num-text">
                                <h4>Laporan Keuangan</h4>
                                <p>Neraca Saldo, SHU, Perubahan Ekuitas & Neraca Akhir otomatis.</p>
                            </div>
                        </div>
                        <div class="numbered-point">
                            <div class="num">4</div>
                            <div class="num-text">
                                <h4>Tutup Buku</h4>
                                <p>Proses penutupan bulanan & tahunan dengan satu klik.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">06</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 7: FITUR PREMIUM --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="top: 40px; right: 30px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-solid fa-gem"></i> Premium</div>
            <div class="slide-title">Fitur Unggulan & Eksklusif</div>

            <div class="row g-4 flex-grow-1 align-items-center">
                <div class="col-6">
                    <div class="mockup-frame">
                        <div class="mockup-browser-bar">
                            <div class="dot-r"></div>
                            <div class="dot-y"></div>
                            <div class="dot-g"></div>
                            <div class="mockup-url"><i class="fa-solid fa-lock" style="font-size: 8pt; margin-right: 5px;"></i> koperasi-budiutama.test/member</div>
                        </div>
                        <img src="{{ asset('images/presentation/member.png') }}" alt="Member Features Preview">
                    </div>
                </div>
                <div class="col-6">
                    <div class="ps-3">
                        <div class="feature-card-v2 card-blue mb-4">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="card-icon-wrap bg-rose" style="width: 48px; height: 48px; min-width: 48px; font-size: 18pt;">
                                    <i class="fa-solid fa-id-card"></i>
                                </div>
                                <h3 class="card-title mb-0" style="font-size: 15pt;">Cetak Kartu Login</h3>
                            </div>
                            <p class="card-desc">Cetak kartu anggota ukuran KTP secara massal di kertas F4. Desain mewah, profesional, dan memudahkan akses anggota ke sistem.</p>
                        </div>

                        <div class="feature-card-v2 card-blue">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="card-icon-wrap bg-purple" style="width: 48px; height: 48px; min-width: 48px; font-size: 18pt;">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </div>
                                <h3 class="card-title mb-0" style="font-size: 15pt;">Data Penting Cloud</h3>
                            </div>
                            <p class="card-desc">Integrasi Google Drive untuk berbagi dokumen penting (SK, Peraturan, Laporan) dengan fitur Direct Preview tanpa perlu download.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">07</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 8: OTOMASI WHATSAPP --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="bottom: 40px; right: 20px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-brands fa-whatsapp"></i> Otomasi WA</div>
            <div class="slide-title">Otomasi Notifikasi WhatsApp (Fonnte)</div>

            <div class="row g-4 flex-grow-1 align-items-center">
                <div class="col-6">
                    <div class="ps-3">
                        <div class="numbered-point">
                            <div class="num"><i class="fa-solid fa-paper-plane" style="font-size: 11pt;"></i></div>
                            <div class="num-text">
                                <h4>Promosi & Penawaran Instan</h4>
                                <p>Kirim undangan pemesanan seragam massal ke anak, orang tua, atau keduanya secara terjadwal.</p>
                            </div>
                        </div>
                        <div class="numbered-point">
                            <div class="num"><i class="fa-solid fa-bell" style="font-size: 11pt;"></i></div>
                            <div class="num-text">
                                <h4>Pengingat Tagihan Otomatis</h4>
                                <p>Sistem memilah siswa belum lunas dan mengirimkan pesan tagihan dengan detail sisa hutang dan link bayar.</p>
                            </div>
                        </div>
                        <div class="numbered-point">
                            <div class="num"><i class="fa-solid fa-circle-check" style="font-size: 11pt;"></i></div>
                            <div class="num-text">
                                <h4>Konfirmasi Terima Pesanan</h4>
                                <p>Seketika setelah pembayaran diverifikasi teller, siswa otomatis menerima notifikasi struk digital dan jadwal pengukuran.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="highlight-box" style="background: linear-gradient(135deg, #16a34a 0%, #22c55e 100%);">
                        <h4><i class="fa-solid fa-bolt me-2"></i> Efektivitas Promosi Digital</h4>
                        <p class="mb-0">Mengurangi beban cetak fisik, meningkatkan kecepatan respons wali murid, dan mendokumentasikan log pengiriman WA (Terkirim, Gagal, Belum Dikirim) secara langsung di dashboard admin.</p>
                    </div>
                </div>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">08</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 9: INFOGRAFIS EKSEKUTIF --}}
    {{-- ============================================================ --}}
    <div class="slide geo-circles">
        <div class="slide-accent-top"></div>
        <div class="dot-pattern" style="top: 50px; left: 30px;"></div>
        <div class="content-wrap">
            <div class="section-badge"><i class="fa-solid fa-chart-pie"></i> Infografis</div>
            <div class="slide-title">Executive Dashboard & Infografis</div>

            <div class="row g-4 flex-grow-1 align-items-center">
                <div class="col-6">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="stat-chip">
                                <div class="stat-number"><i class="fa-solid fa-chart-bar" style="font-size: 22pt;"></i></div>
                                <div class="stat-label">Demografis & Jalur Masuk</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-chip">
                                <div class="stat-number"><i class="fa-solid fa-ruler-combined" style="font-size: 22pt;"></i></div>
                                <div class="stat-label">Ukuran Seragam per Gender</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-chip">
                                <div class="stat-number"><i class="fa-solid fa-truck-ramp-box" style="font-size: 22pt;"></i></div>
                                <div class="stat-label">Logistik & Ambil Seragam</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-chip">
                                <div class="stat-number"><i class="fa-solid fa-user-tie" style="font-size: 22pt;"></i></div>
                                <div class="stat-label">Strategic Advisor Ketua</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="ps-3">
                        <h3 class="card-title" style="font-size: 18pt;">Kendali Logistik & Produksi</h3>
                        <p class="card-desc mb-3">Membantu Ketua Koperasi menganalisis kebutuhan seragam secara real-time berdasarkan data riil di lapangan.</p>
                        <ul class="feature-list" style="font-size: 11.5pt;">
                            <li><b>Tingkat Pelunasan Finansial</b> — Pantau sisa piutang, realisasi penerimaan, dan cashflow kas.</li>
                            <li><b>Ukuran Paling Populer</b> — Deteksi demand ukuran seragam (S, M, L, XL, dst) terpopuler per gender untuk pemesanan konveksi yang presisi.</li>
                            <li><b>Lacak Pengambilan Logistik</b> — Lacak seragam sudah dibagikan vs menumpuk di gudang.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="slide-footer">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="footer-logo">
                <span>Presentasi Sistem Koperasi Budi Utama &copy; 2026</span>
                <div class="page-num">09</div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SLIDE 10: PENUTUP --}}
    {{-- ============================================================ --}}
    <div class="slide slide-hero">
        <div class="grid-bg"></div>
        <div class="hero-shape hero-shape-1"></div>
        <div class="hero-shape hero-shape-2"></div>
        <div class="hero-shape hero-shape-3"></div>
        <div class="glow-line glow-line-1"></div>
        <div class="glow-line glow-line-2"></div>
        <div class="particle p1"></div>
        <div class="particle p2"></div>
        <div class="particle p3"></div>
        <div class="particle p4"></div>
        <div class="particle p5"></div>
        <div class="particle p6"></div>

        <div class="content-wrap">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Koperasi" class="hero-logo" style="height: 85px;">
            <div class="hero-divider"></div>
            <h1 class="hero-title" style="font-size: 52pt;">TERIMA KASIH</h1>
            <p class="hero-tagline" style="letter-spacing: 4px; font-size: 14pt;">Kepercayaan Anda adalah amanah kami</p>

            <div class="closing-cards">
                <div class="closing-card">
                    <i class="fa-solid fa-rocket"></i>
                    <h5>Modern & Cepat</h5>
                    <p>Teknologi terkini</p>
                </div>
                <div class="closing-card">
                    <i class="fa-solid fa-shield-halved"></i>
                    <h5>Aman & Andal</h5>
                    <p>Data terproteksi</p>
                </div>
                <div class="closing-card">
                    <i class="fa-solid fa-handshake"></i>
                    <h5>Transparan</h5>
                    <p>Akuntabel 100%</p>
                </div>
            </div>

            <p style="color: rgba(255,255,255,0.5); font-size: 11pt; margin-top: 30px;">
                Mari Bangun Masa Depan Koperasi Budi Utama Yang Lebih Cerdas!
            </p>

            <div class="developer-badge">
                <img src="{{ asset('images/ciptakita-logo.png') }}" alt="CIPTAKita.id" style="filter: brightness(0) invert(1); height: 32px;">
                <span>Dikembangkan oleh <b style="color: white;">CIPTAKita.id</b></span>
            </div>

            <p class="hero-meta" style="margin-top: 18px;">
                &copy; 2026 Koperasi Budi Utama &mdash; SMA Negeri 1 Ciruas
            </p>
        </div>
    </div>

    <!-- Libraries for PDF Download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

    <script>
        // FAB Menu Toggle
        function toggleFab() {
            document.getElementById('fabContainer').classList.toggle('open');
        }

        // Close FAB when clicking outside
        document.addEventListener('click', function(e) {
            const fab = document.getElementById('fabContainer');
            if (!fab.contains(e.target)) {
                fab.classList.remove('open');
            }
        });

        // Download PDF using html2canvas + jsPDF
        async function downloadPDF() {
            const { jsPDF } = window.jspdf;
            const slides = document.querySelectorAll('.slide');
            const overlay = document.getElementById('pdfOverlay');
            const progressBar = document.getElementById('pdfProgress');
            const progressText = document.getElementById('pdfPercent');
            const statusText = document.getElementById('pdfStatus');

            // Close FAB menu
            document.getElementById('fabContainer').classList.remove('open');

            // Show overlay
            overlay.classList.add('active');
            statusText.textContent = 'Mempersiapkan slide...';
            progressBar.style.width = '0%';
            progressText.textContent = '0%';

            // A4 Landscape dimensions in mm
            const pdfWidth = 297;
            const pdfHeight = 210;

            // Create PDF
            const pdf = new jsPDF({
                orientation: 'landscape',
                unit: 'mm',
                format: 'a4'
            });

            try {
                for (let i = 0; i < slides.length; i++) {
                    const slide = slides[i];
                    const slideNum = i + 1;
                    const percent = Math.round(((i + 1) / slides.length) * 100);

                    statusText.textContent = `Merender slide ${slideNum} dari ${slides.length}...`;

                    // Capture slide as canvas
                    const canvas = await html2canvas(slide, {
                        scale: 2,
                        useCORS: true,
                        allowTaint: true,
                        backgroundColor: null,
                        logging: false,
                        width: slide.scrollWidth,
                        height: slide.scrollHeight,
                    });

                    // Convert canvas to image
                    const imgData = canvas.toDataURL('image/jpeg', 0.92);

                    // Add new page for slides after the first
                    if (i > 0) {
                        pdf.addPage();
                    }

                    // Add image to PDF - fill entire page
                    pdf.addImage(imgData, 'JPEG', 0, 0, pdfWidth, pdfHeight);

                    // Update progress
                    progressBar.style.width = percent + '%';
                    progressText.textContent = percent + '%';

                    // Small delay to let UI update
                    await new Promise(r => setTimeout(r, 100));
                }

                statusText.textContent = 'Menyimpan file PDF...';
                progressBar.style.width = '100%';
                progressText.textContent = '100%';

                // Save PDF
                await new Promise(r => setTimeout(r, 500));
                pdf.save('Presentasi-Koperasi-Budi-Utama.pdf');

                statusText.textContent = 'Selesai! File berhasil didownload.';

                // Hide overlay after delay
                setTimeout(() => {
                    overlay.classList.remove('active');
                }, 1500);

            } catch (err) {
                console.error('PDF generation error:', err);
                statusText.textContent = 'Gagal membuat PDF. Silakan coba lagi.';
                setTimeout(() => {
                    overlay.classList.remove('active');
                }, 3000);
            }
        }
    </script>

</body>
</html>

