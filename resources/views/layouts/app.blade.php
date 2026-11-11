<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koperasi Budi Utama</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts: Nunito -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --smancir-blue: #0A3D73;     /* Warna Utama */
            --smancir-blue-hover: #072a51;
            --sidebar-width: 270px;
            --bg-body: #f4f6f9;
        }
        body {
            font-family: 'Nunito', sans-serif;
            font-size: 14px;
            background-color: var(--bg-body);
            overflow-x: hidden;
        }
        
        /* Flex Wrapper */
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
            min-height: 100vh;
        }
        
        /* --- SIDEBAR --- */
        #sidebar {
            min-width: var(--sidebar-width);
            max-width: var(--sidebar-width);
            background: #ffffff;
            color: #333;
            transition: all 0.3s;
            box-shadow: 2px 0 10px rgba(0,0,0,0.03);
            z-index: 999;
        }
        
        /* Sidebar Logo Area */
        .sidebar-header {
            padding: 20px 15px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
        }
        /* Sesuai instruksi: Logo tanpa bingkai */
        .sidebar-header img {
            height: 48px;
            object-fit: contain;
            margin-right: 12px;
        }
        .sidebar-header-text {
            line-height: 1.25;
        }

        /* Sidebar Navigasi */
        .components {
            padding: 20px 15px;
        }
        .menu-heading {
            font-size: 11px;
            font-weight: 800;
            color: #adb5bd;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 15px 0 10px 10px;
        }
        #sidebar ul li a {
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 700;
            display: block;
            color: #5c6269;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 6px;
            transition: all 0.2s ease-in-out;
            display: flex;
            align-items: center;
        }
        #sidebar ul li a i {
            margin-right: 12px;
            font-size: 16px;
            width: 22px;
            text-align: center;
            color: #aeb5bc;
            transition: color 0.1s;
        }
        #sidebar ul li a:hover {
            color: var(--smancir-blue);
            background: #f0f4fb;
        }
        #sidebar ul li a:hover i {
            color: var(--smancir-blue);
        }
        
        /* Active State meniru gaya biru rounded PUSMANCIR */
        #sidebar ul li.active > a {
            color: #ffffff;
            background: var(--smancir-blue);
            box-shadow: 0 4px 6px rgba(10, 61, 115, 0.2);
        }
        #sidebar ul li.active > a i {
            color: #ffffff;
        }

        /* --- CONTENT AREA --- */
        #content {
            width: 100%;
            min-width: 0;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }
        
        /* Sleek scrollbar for responsive tables */
        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }
        .table-responsive::-webkit-scrollbar-track {
            background: #f8f9fa;
            border-radius: 10px;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Topbar (Nav atas) */
        .topbar {
            min-height: 90px;
            background-color: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            display: flex;
            align-items: center;
            padding: 10px 25px;
            justify-content: space-between;
        }
        .sidebar-toggler {
            background: none;
            border: none;
            color: #555;
            font-size: 20px;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 6px;
            transition: 0.2s;
        }
        .sidebar-toggler:hover {
            background: #f0f0f0;
        }

        /* Profil di Topbar Kanan */
        .topbar-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }
        .profile-text {
            text-align: right;
            line-height: 1.2;
        }
        .profile-name {
            font-weight: 800;
            font-size: 14px;
            color: #333;
        }
        .profile-role {
            font-size: 12px;
            color: #888;
        }
        .profile-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background-color: var(--smancir-blue);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        /* Global Reusable Class */
        .btn-primary-custom {
            background-color: var(--smancir-blue);
            border-color: var(--smancir-blue);
            color: white;
        }
        .btn-primary-custom:hover {
            background-color: var(--smancir-blue-hover);
            border-color: var(--smancir-blue-hover);
            color: white;
        }

        /* --- RESPONSIVE MOBILE --- */
        #sidebar.active {
            margin-left: calc(-1 * var(--sidebar-width));
        }

        @media (max-width: 768px) {
            #sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
                position: fixed;
                height: 100vh;
                overflow-y: auto;
            }
            #sidebar.active {
                margin-left: 0;
            }
            .topbar {
                padding: 0 15px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <div class="wrapper">
        <!-- Panel Kiri: SIDEBAR -->
        <nav id="sidebar">
            <div class="sidebar-header position-relative">
                <!-- Logo tanpa bingkai/background sesuai persetujuan -->
                <img src="{{ asset('images/logo.png') }}" alt="Logo Budi Utama">
                
                <!-- Teks Ringkas agar muat rapi di sudut atas -->
                <div class="sidebar-header-text">
                    <div class="fw-bold" style="font-size: 11px; color: #222; letter-spacing: 0.3px;">KOPERASI KONSUMEN BUDI UTAMA</div>
                    <div class="fw-bold" style="font-size: 10px; color: #222;">SMA NEGERI 1 CIRUAS</div>
                    <div style="font-size: 8px; color: #777; margin-top: 3px; font-weight: 600;">AHU-0000241.AH.01.38 (2023)</div>
                    <div style="font-size: 7px; color: #999; margin-top: 1px; font-style: italic;">Jl. Raya Jakarta KM 9,5 Ranjeng</div>
                </div>

                <!-- Tombol Close khusus HP -->
                <button type="button" id="sidebarClose" class="btn-close d-md-none position-absolute" style="top: 15px; right: 15px; font-size: 12px;" aria-label="Close"></button>
            </div>

            <!-- Daftar Menu Mirip PUSMANCIR -->
            <ul class="list-unstyled components">
                <li class="menu-heading">Menu Utama</li>
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="fa-solid fa-table-cells-large"></i> Dashboard
                    </a>
                </li>
                @if(auth()->check() && auth()->user()->role == 'guru')
                <li class="{{ request()->is('profil*') ? 'active' : '' }}">
                    <a href="{{ route('profil.index') }}">
                        <i class="fa-solid fa-user-gear"></i> Profil Saya
                    </a>
                </li>
                @endif
                @if(auth()->check() && auth()->user()->role == 'admin')
                <li class="{{ request()->is('anggota*') ? 'active' : '' }}">
                    <a href="{{ route('anggota.index') }}">
                        <i class="fa-solid fa-user-group"></i> Daftar Anggota
                    </a>
                </li>
                <li class="{{ request()->is('users*') ? 'active' : '' }}">
                    <a href="{{ url('users') }}">
                        <i class="fa-solid fa-users-gear"></i> Akun Pengguna
                    </a>
                </li>
@endif
                
                @if(auth()->check() && in_array(auth()->user()->role, ['guru', 'siswa']))
                <li class="menu-heading mt-3">Keuangan Saya</li>
                <li class="{{ request()->is('simpanan-saya*') ? 'active' : '' }}">
                    <a href="{{ route('simpanan-saya.index') }}">
                        <i class="fa-solid fa-wallet"></i> Simpanan Saya
                    </a>
                </li>
                @if(auth()->user()->role == 'guru')
                <li class="{{ request()->is('pinjaman-saya*') ? 'active' : '' }}">
                    <a href="{{ route('pinjaman-saya.index') }}">
                        <i class="fa-solid fa-hand-holding-dollar"></i> Pinjaman Saya
                    </a>
                </li>
                <li class="{{ request()->is('dokumen-penting*') ? 'active' : '' }}">
                    <a href="{{ route('data-penting.member') }}">
                        <i class="fa-solid fa-file-lines"></i> Dokumen Penting
                    </a>
                </li>
                @endif
                @endif

                @if(auth()->check() && in_array(auth()->user()->role, ['admin', 'admin_ksp']))
                <li class="menu-heading mt-3">SIMPAN PINJAM</li>
                
                <!-- Simpanan Guru dengan Collapse -->
                <li>
                    <a href="#simpananGuruSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle {{ request()->is('simpanan-guru*') ? '' : 'collapsed' }}">
                        <i class="fa-solid fa-chalkboard-user"></i> Simpanan Guru
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('simpanan-guru*') ? 'show' : '' }}" id="simpananGuruSubmenu" style="padding-left: 20px;">
                        <li class="{{ request()->is('simpanan-guru/pokok') ? 'active' : '' }}">
                            <a href="{{ route('simpanan-guru.pokok') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Pokok</a>
                        </li>
                        <li class="{{ request()->is('simpanan-guru/wajib') ? 'active' : '' }}">
                            <a href="{{ route('simpanan-guru.wajib') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Wajib</a>
                        </li>
                        <li class="{{ request()->is('simpanan-guru/sukarela') ? 'active' : '' }}">
                            <a href="{{ route('simpanan-guru.sukarela') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Sukarela</a>
                        </li>
                    </ul>
                </li>

                <!-- Pinjaman dengan Collapse -->
                <li>
                    <a href="#pinjamanSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle {{ request()->is('pinjaman*') || request()->is('antrian-pinjaman*') ? '' : 'collapsed' }}">
                        <i class="fa-solid fa-hand-holding-dollar"></i> Pinjaman
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('pinjaman*') || request()->is('antrian-pinjaman*') ? 'show' : '' }}" id="pinjamanSubmenu" style="padding-left: 20px;">
                        <li class="{{ request()->is('pinjaman*') && !request()->is('antrian-pinjaman*') ? 'active' : '' }}">
                            <a href="{{ route('pinjaman.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Pinjaman Anggota</a>
                        </li>
                        <li class="{{ request()->is('antrian-pinjaman*') ? 'active' : '' }}">
                            <a href="{{ route('antrian-pinjaman.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Antrian Pinjaman</a>
                        </li>
                    </ul>
                </li>

                <!-- Analisis Simpan Pinjam dengan Collapse -->
                <li>
                    <a href="#analisisKspSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle {{ request()->is('analisis-ksp*') ? '' : 'collapsed' }}">
                        <i class="fa-solid fa-magnifying-glass-chart"></i> Analisis
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('analisis-ksp*') ? 'show' : '' }}" id="analisisKspSubmenu" style="padding-left: 20px;">
                        <li class="{{ request()->is('analisis-ksp*') ? 'active' : '' }}">
                            <a href="{{ route('analisis-ksp.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Analisis Otomatis</a>
                        </li>
                    </ul>
                </li>
                @endif
                
                @php $menuLanjutanHeaderPrinted = false; @endphp
                @if(auth()->check() && in_array(auth()->user()->role, ['admin', 'admin_tabsis']))
                <li class="menu-heading mt-3">Tabungan Siswa</li>
                <li class="{{ request()->is('simpanan-siswa*') ? 'active' : '' }}">
                    <a href="{{ route('simpanan-siswa.index') }}">
                        <i class="fa-solid fa-user-graduate"></i> Simpanan Siswa
                    </a>
                </li>
                @endif

                @if(auth()->check() && in_array(auth()->user()->role, ['admin', 'admin_ksp']))
                <li class="menu-heading mt-3">Akuntansi & Laporan</li>
                <li class="{{ request()->is('accounting/jurnal*') ? 'active' : '' }}">
                    <a href="{{ url('accounting/jurnal') }}">
                        <i class="fa-solid fa-book-journal-whills"></i> Jurnal Umum
                    </a>
                </li>
                <li class="{{ request()->is('accounting/accounts*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.accounts.index') }}">
                        <i class="fa-solid fa-list-check"></i> Daftar Akun (COA)
                    </a>
                </li>
                <li class="{{ request()->is('accounting/saldo-awal*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.saldo_awal') }}">
                        <i class="fa-solid fa-file-invoice-dollar"></i> Saldo Awal
                    </a>
                </li>
                <li class="{{ request()->is('accounting/buku-besar*') && !request()->is('accounting/buku-besar-pembantu*') ? 'active' : '' }}">
                    <a href="{{ url('accounting/buku-besar') }}">
                        <i class="fa-solid fa-book-open"></i> Buku Besar
                    </a>
                </li>
                <li class="">
                    <a href="#laporanSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle collapsed">
                        <i class="fa-solid fa-chart-pie"></i> Laporan Keuangan
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('accounting/tax-calculator*') || request()->is('accounting/laporan-keseluruhan*') || request()->is('accounting/neraca-lajur') || request()->is('accounting/neraca-saldo') || request()->is('accounting/shu') || request()->is('accounting/ekuitas') || request()->is('accounting/neraca') || request()->is('accounting/neraca-komparatif') || request()->is('accounting/buku-besar-pembantu*') || request()->is('accounting/rekapitulasi-anggota*') ? 'show' : '' }}" id="laporanSubmenu" style="padding-left: 20px;">
                        <li class="{{ request()->is('accounting/laporan-keseluruhan*') ? 'active' : '' }}"><a href="{{ route('accounting.laporan_keseluruhan') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Laporan Keseluruhan</a></li>
                        <li class="{{ request()->is('accounting/tax-calculator*') ? 'active' : '' }}"><a href="{{ route('accounting.tax_calculator') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Kalkulator Pajak</a></li>
                        <li class="{{ request()->is('accounting/neraca-lajur') ? 'active' : '' }}"><a href="{{ url('accounting/neraca-lajur') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Neraca Lajur</a></li>
                        <li class="{{ request()->is('accounting/neraca-saldo') ? 'active' : '' }}"><a href="{{ url('accounting/neraca-saldo') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Neraca Saldo</a></li>
                        <li class="{{ request()->is('accounting/shu') ? 'active' : '' }}"><a href="{{ url('accounting/shu') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Laporan SHU</a></li>
                        <li class="{{ request()->is('accounting/ekuitas') ? 'active' : '' }}"><a href="{{ url('accounting/ekuitas') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Perubahan Ekuitas</a></li>
                        <li class="{{ request()->is('accounting/neraca') ? 'active' : '' }}"><a href="{{ url('accounting/neraca') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Neraca Akhir</a></li>
                        <li class="{{ request()->is('accounting/neraca-komparatif') ? 'active' : '' }}"><a href="{{ url('accounting/neraca-komparatif') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Neraca Komparatif</a></li>
                        <li class="{{ request()->is('accounting/buku-besar-pembantu*') ? 'active' : '' }}"><a href="{{ url('accounting/buku-besar-pembantu') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Buku Besar Pembantu</a></li>
                        <li class="{{ request()->is('accounting/rekapitulasi-anggota*') ? 'active' : '' }}"><a href="{{ route('accounting.rekapitulasi_anggota') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Rekap &amp; Rekonsiliasi Anggota</a></li>
                    </ul>
                </li>
                
                <li class="{{ request()->is('accounting/closing*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.closing') }}">
                        <i class="fa-solid fa-lock"></i> Tutup Buku
                    </a>
                </li>

                @if(!$menuLanjutanHeaderPrinted)
                <li class="menu-heading mt-3">Menu Lanjutan</li>
                @php $menuLanjutanHeaderPrinted = true; @endphp
                @endif
                <li class="{{ request()->is('dana-transit*') ? 'active' : '' }}">
                    <a href="{{ route('dana-transit.index') }}">
                        <i class="fa-solid fa-money-bill-transfer"></i> Dana Transit
                    </a>
                </li>
                @endif

                @if(auth()->check() && in_array(auth()->user()->role, ['admin', 'admin_kopmart']))
                @if(!in_array(auth()->user()->role, ['admin', 'admin_ksp']))
                @if(!$menuLanjutanHeaderPrinted)
                <li class="menu-heading mt-3">Menu Lanjutan</li>
                @php $menuLanjutanHeaderPrinted = true; @endphp
                @endif
                @endif
                <li>
                    <a href="#kopmartSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle {{ request()->is('kopmart*') ? '' : 'collapsed' }}">
                        <i class="fa-solid fa-store"></i> Pembukuan Kopmart
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('kopmart*') ? 'show' : '' }}" id="kopmartSubmenu" style="padding-left: 20px;">
                        <li class="{{ request()->routeIs('kopmart.index') ? 'active' : '' }}">
                            <a href="{{ route('kopmart.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Pembukuan Kopmart</a>
                        </li>
                        <li class="{{ request()->routeIs('kopmart.infografis') ? 'active' : '' }}">
                            <a href="{{ route('kopmart.infografis') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Infografis Kopmart</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if(auth()->check() && in_array(auth()->user()->role, ['admin', 'admin_psas']))
                @if(!in_array(auth()->user()->role, ['admin', 'admin_ksp', 'admin_kopmart']))
                @if(!$menuLanjutanHeaderPrinted)
                <li class="menu-heading mt-3">Menu Lanjutan</li>
                @php $menuLanjutanHeaderPrinted = true; @endphp
                @endif
                @endif
                <!-- UNIT PSAS -->
                <li>
                    <a href="#seragamSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle {{ request()->is('seragam*') || request()->is('seragam-wa*') || request()->is('admin/import-kelas*') ? '' : 'collapsed' }}">
                        <i class="fa-solid fa-shirt"></i> UNIT PSAS
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('seragam*') || request()->is('seragam-wa*') || request()->is('admin/import-kelas*') ? 'show' : '' }}" id="seragamSubmenu" style="padding-left: 20px;">
                        <li class="{{ (request()->is('seragam') || request()->is('seragam/*/detail')) && !request()->is('seragam/konfirmasi') ? 'active' : '' }}">
                            <a href="{{ route('seragam.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Data Penjualan</a>
                        </li>
                        <li class="{{ request()->is('seragam-kas*') ? 'active' : '' }}">
                            <a href="{{ route('seragam.kas.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Buku Kas Seragam</a>
                        </li>
                        <li class="{{ request()->is('seragam-wa*') ? 'active' : '' }}">
                            <a href="{{ route('seragam.wa.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Manajemen WA Seragam</a>
                        </li>
                        <li class="{{ request()->is('seragam-infografis*') ? 'active' : '' }}">
                            <a href="{{ route('seragam.infografis.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Infografis Penjualan</a>
                        </li>
                        <li class="{{ request()->is('admin/import-kelas*') ? 'active' : '' }}">
                            <a href="{{ route('import-kelas.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Import Kelas</a>
                        </li>
                    </ul>
                </li>

                <!-- Penjualan Modul -->
                <li>
                    <a href="#modulSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle {{ request()->is('modul*') ? '' : 'collapsed' }}">
                        <i class="fa-solid fa-book"></i> Penjualan Modul
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('modul*') ? 'show' : '' }}" id="modulSubmenu" style="padding-left: 20px;">
                        <li class="{{ request()->is('modul') || request()->is('modul/*/detail') ? 'active' : '' }}">
                            <a href="{{ route('modul.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Data Penjualan</a>
                        </li>
                        <li class="{{ request()->is('modul-kas*') ? 'active' : '' }}">
                            <a href="{{ route('modul.kas.index') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Buku Kas Modul</a>
                        </li>
                    </ul>
                </li>

                <!-- Pengaturan Web Seragam -->
                <li class="{{ request()->is('pengaturan-web-seragam*') ? 'active' : '' }}">
                    <a href="{{ route('setting-web-seragam.index') }}" style="font-size: 13px; font-weight: 600;">
                        <i class="fa-solid fa-gear"></i> Pengaturan Web Seragam
                    </a>
                </li>
                @endif

                @if(auth()->check() && str_starts_with(auth()->user()->role, 'admin'))
                @if(!$menuLanjutanHeaderPrinted)
                <li class="menu-heading mt-3">Menu Lanjutan</li>
                @php $menuLanjutanHeaderPrinted = true; @endphp
                @endif
                <li class="{{ request()->is('spm*') ? 'active' : '' }}">
                    <a href="{{ route('spm.index') }}">
                        <i class="fa-solid fa-file-invoice-dollar"></i> Surat Perintah Membayar
                        @if(auth()->user()->role === 'admin')
                            @php
                                $pendingSpmCount = \App\Models\Spm::where('status', 'pending')
                                    ->where('user_id', '!=', auth()->id())
                                    ->count();
                            @endphp
                            @if($pendingSpmCount > 0)
                                <span class="badge bg-danger ms-auto rounded-pill">{{ $pendingSpmCount }}</span>
                            @endif
                        @endif
                    </a>
                </li>
                @endif

                @if(auth()->check() && auth()->user()->role == 'admin')
                <li class="menu-heading mt-3">Sistem & Pengaturan</li>
                <li>
                    <a href="#kartuLoginSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle {{ request()->is('kartu-login*') ? '' : 'collapsed' }}">
                        <i class="fa-solid fa-id-card"></i> Cetak Kartu Login
                    </a>
                    <ul class="collapse list-unstyled {{ request()->is('kartu-login*') ? 'show' : '' }}" id="kartuLoginSubmenu" style="padding-left: 20px;">
                        <li class="{{ request()->is('kartu-login/guru*') ? 'active' : '' }}">
                            <a href="{{ route('kartu-login.guru') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Kartu Guru</a>
                        </li>
                        <li class="{{ request()->is('kartu-login/siswa*') ? 'active' : '' }}">
                            <a href="{{ route('kartu-login.siswa') }}" style="font-size: 13px; font-weight: 600;"><i class="fa-solid fa-circle text-muted" style="font-size: 8px;"></i> Kartu Siswa</a>
                        </li>
                    </ul>
                </li>
                <li class="{{ request()->is('admin/wa-notifikasi*') ? 'active' : '' }}">
                    <a href="{{ route('wa-notifikasi.index') }}">
                        <i class="fa-brands fa-whatsapp"></i> Notifikasi WA
                        @php
                            $pendingWACount = \App\Models\WhatsappNotification::where('status', 'pending')->count();
                        @endphp
                        @if($pendingWACount > 0)
                            <span class="badge bg-danger ms-auto rounded-pill">{{ $pendingWACount }}</span>
                        @endif
                    </a>
                </li>
                <li class="{{ request()->is('data-penting*') ? 'active' : '' }}">
                    <a href="{{ route('data-penting.index') }}">
                        <i class="fa-solid fa-file-shield"></i> Data Penting
                    </a>
                </li>
                <li class="{{ request()->is('backup*') ? 'active' : '' }}">
                    <a href="{{ route('backup.index') }}">
                        <i class="fa-solid fa-database"></i> Backup Database
                    </a>
                </li>
                <li class="{{ request()->is('history-akun*') ? 'active' : '' }}">
                    <a href="{{ route('history-akun.index') }}">
                        <i class="fa-solid fa-clock-rotate-left"></i> History Akun
                    </a>
                </li>
                <li class="{{ request()->is('statistik-pengunjung*') ? 'active' : '' }}">
                    <a href="{{ route('statistik-pengunjung.index') }}">
                        <i class="fa-solid fa-chart-line"></i> Statistik Pengunjung
                    </a>
                </li>
                @endif
            </ul>
        </nav>

        <!-- Panel Kanan: KONTEN UTAMA -->
        <div id="content">
            <!-- Topbar Atas -->
            <div class="topbar mb-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <!-- Tombol Garis 3 (Hamburger) -->
                    <button type="button" id="sidebarCollapse" class="sidebar-toggler" title="Tutup/Buka Menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <!-- Teks Darurat untuk tampilan HP -->
                    <span class="ms-2 d-none d-sm-inline-block d-md-none fw-bold" style="font-size: 14px; color: var(--smancir-blue);">Budi Utama</span>
                </div>
                
                <!-- NEW SPONSOR AREA -->
                <div class="ms-auto me-1 me-md-4 d-flex align-items-center gap-1 gap-md-4 px-3 px-md-4 py-2 bg-white rounded-3 shadow-sm border" style="width: fit-content; min-height: 80px;">
                    <span class="d-none d-lg-inline" style="font-size: 13px; font-weight: 800; color: #adb5bd; letter-spacing: 1px;">SUPPORTED BY</span>
                    <span class="d-inline d-lg-none d-md-inline" style="font-size: 9px; font-weight: 800; color: #adb5bd;">SUPPORTED BY</span>
                    
                    <img src="{{ asset('images/bsi-logo.png') }}" alt="BSI" class="d-none d-sm-block" style="height: 75px; object-fit: contain; margin-left: 10px;">
                    <img src="{{ asset('images/bsi-logo.png') }}" alt="BSI" class="d-sm-none" style="height: 48px; object-fit: contain; margin-left: 2px;">
                    
                    <div style="width: 2px; height: 60px; background-color: #eee;" class="mx-2 mx-md-3"></div>
                    
                    <img src="{{ asset('images/ciptakita-logo.png') }}" alt="CiptaKita" class="d-none d-sm-block" style="height: 75px; object-fit: contain;">
                    <img src="{{ asset('images/ciptakita-logo.png') }}" alt="CiptaKita" class="d-sm-none" style="height: 38px; object-fit: contain;">
                </div>

                <!-- Profil Sebelah Kanan seperti PUSMANCIR -->
                <div class="topbar-profile dropdown">
                    <div class="d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" style="cursor:pointer">
                        <div class="profile-text d-none d-sm-block">
                            <div class="profile-name">{{ auth()->check() ? auth()->user()->name : 'Guest' }}</div>
                            <div class="profile-role fw-bold text-uppercase" style="font-size: 10px;">{{ auth()->check() ? str_replace('_', ' ', auth()->user()->role) : 'Guest' }}</div>
                        </div>
                        <div class="profile-avatar">
                            <i class="fa-solid fa-user"></i>
                        </div>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size: 14px;">
                        <li>
                            <a href="{{ route('profil.index') }}" class="dropdown-item fw-bold text-secondary">
                                <i class="fa-solid fa-user-gear me-2"></i> Profil Saya
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger fw-bold">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Area Render Halaman -->
            <div class="container-fluid px-4 pb-5">
                @yield('content')
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script untuk animasi Toggle Sidebar Mode HP -->
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        // Menutup sidebar saat tombol X diklik di mode HP
        document.getElementById('sidebarClose').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('active'); // Pada mobile, menghapus .active akan menyembunyikan sidebar
        });
    </script>
    <script>
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form.method.toLowerCase() === 'get' || form.target === '_blank' || form.classList.contains('no-disable')) {
                return;
            }
            
            // Mencegah pengiriman ganda pada form yang sama jika sedang dalam proses submit
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';

            const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitButtons.forEach(button => {
                button.disabled = true;
                if (button.tagName === 'BUTTON') {
                    const originalHtml = button.innerHTML;
                    button.dataset.originalHtml = originalHtml;
                    button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Mohon tunggu...';
                }
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
