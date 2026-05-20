<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selamat Datang - Koperasi Budi Utama SMAN 1 Ciruas</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts: Nunito & Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Outfit:wght@500;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #0d6efd;
            --secondary-blue: #0a58ca;
            --accent-orange: #fd7e14;
        }

        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #f4f7fc 0%, #e0e8f5 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            overflow-x: hidden;
        }

        /* Background Animated Shapes */
        .bg-shape {
            position: absolute;
            filter: blur(80px);
            z-index: -1;
            opacity: 0.5;
            animation: float 10s infinite ease-in-out alternate;
        }
        .shape-1 {
            width: 400px;
            height: 400px;
            background: rgba(13, 110, 253, 0.4);
            top: -100px;
            left: -100px;
            border-radius: 50%;
        }
        .shape-2 {
            width: 500px;
            height: 500px;
            background: rgba(253, 126, 20, 0.2);
            bottom: -150px;
            right: -100px;
            border-radius: 50%;
            animation-delay: 2s;
        }

        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(50px, 50px) rotate(20deg); }
        }

        /* Glassmorphism Card */
        .landing-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            padding: 50px 40px;
            text-align: center;
            max-width: 800px;
            width: 90%;
            transform: translateY(20px);
            opacity: 0;
            animation: fadeInUp 0.8s forwards ease-out;
        }

        @keyframes fadeInUp {
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .main-logo {
            width: 160px;
            margin-bottom: 25px;
            filter: drop-shadow(0 10px 15px rgba(0,0,0,0.1));
            transition: transform 0.3s ease;
        }
        
        .main-logo:hover {
            transform: scale(1.05);
        }

        .welcome-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.95rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 30px;
            line-height: 1.3;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Button Styling */
        .btn-login {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: white;
            font-family: 'Outfit', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            padding: 15px 40px;
            border-radius: 50px;
            border: none;
            box-shadow: 0 10px 20px rgba(13, 110, 253, 0.3);
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(13, 110, 253, 0.4);
            color: white;
        }

        .btn-login i {
            transition: transform 0.3s ease;
        }
        
        .btn-login:hover i {
            transform: translateX(5px);
        }

        /* Uniform Button Styling */
        .btn-seragam {
            background: linear-gradient(135deg, var(--accent-orange), #e06000);
            color: white;
            font-family: 'Outfit', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            padding: 15px 40px;
            border-radius: 50px;
            border: none;
            box-shadow: 0 10px 20px rgba(253, 126, 20, 0.3);
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-seragam:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(253, 126, 20, 0.4);
            color: white;
        }

        .btn-seragam svg {
            transition: transform 0.3s ease;
        }
        
        .btn-seragam:hover svg {
            transform: scale(1.15);
        }

        /* Partners Section */
        .partners-section {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid rgba(0,0,0,0.05);
        }

        .partners-title {
            font-size: 12px;
            font-weight: 800;
            color: #888;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .partner-logos {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 40px;
            flex-wrap: wrap;
        }

        .partner-logo {
            height: 110px;
            object-fit: contain;
            filter: grayscale(20%);
            transition: all 0.3s ease;
        }

        .partner-logo:hover {
            filter: grayscale(0%);
            transform: scale(1.1);
        }

        .divider {
            width: 2px;
            height: 60px;
            background-color: #dee2e6;
        }

        @media (max-width: 768px) {
            .welcome-title {
                font-size: 1.35rem;
            }
            .partner-logos {
                gap: 20px;
            }
            .partner-logo {
                height: 75px;
            }
            .divider {
                height: 40px;
            }
            .landing-card {
                padding: 40px 20px;
            }
        }
    </style>
</head>
<body>

    <!-- Animated Background -->
    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>

    <div class="landing-card">
        <!-- Main Logo -->
        <img src="{{ asset('images/logo.png') }}" alt="Logo Koperasi Budi Utama" class="main-logo">
        
        <!-- Welcome Text -->
        <h1 class="welcome-title">
            Selamat Datang Di<br>
            Koperasi Budi Utama<br>
            SMAN 1 Ciruas
        </h1>
        
        <div class="d-flex flex-column align-items-center gap-3 justify-content-center mt-2">
            <!-- Action Button -->
            <a href="{{ route('login') }}" class="btn-login">
                LOGIN ANGGOTA KOPERASI
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-arrow-right-circle-fill" viewBox="0 0 16 16" style="transition: transform 0.3s ease;">
                    <path d="M8 0a8 8 0 1 1 0 16A8 8 0 0 1 8 0zM4.5 7.5a.5.5 0 0 0 0 1h5.793l-2.147 2.146a.5.5 0 0 0 .708.708l3-3a.5.5 0 0 0 0-.708l-3-3a.5.5 0 1 0-.708.708L10.293 7.5H4.5z"/>
                </svg>
            </a>

            <!-- Uniform Button -->
            <a href="https://budiutama86.com/pesan-seragam" target="_blank" class="btn-seragam">
                KLIK DISINI UNTUK PESAN SERAGAM SEKOLAH
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-bag-check-fill" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M10.5 3.5a2.5 2.5 0 0 0-5 0V4h5v-.5zm1 0V4H15v10a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V4h3.5v-.5a3.5 3.5 0 1 1 7 0zm-.646 5.354a.5.5 0 0 0-.708-.708L7.5 10.793 6.354 9.646a.5.5 0 1 0-.708.708l1.5 1.5a.5.5 0 0 0 .708 0l3-3z"/>
                </svg>
            </a>
        </div>

        <!-- Partners -->
        <div class="partners-section">
            <div class="partners-title">Supported By</div>
            <div class="partner-logos">
                <img src="{{ asset('images/bsi-logo.png') }}" alt="Bank BSI" class="partner-logo">
                <div class="divider"></div>
                <img src="{{ asset('images/ciptakita-logo.png') }}" alt="CiptaKita.id" class="partner-logo">
            </div>
        </div>
    </div>

</body>
</html>
