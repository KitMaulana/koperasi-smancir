<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Koperasi Budi Utama</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts: Nunito -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background-color: #f4f7fc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 900px;
            display: flex;
        }
        .login-left {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            flex: 1;
        }
        .login-right {
            padding: 50px 40px;
            background: white;
            flex: 1;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            font-size: 14px;
        }
        .btn-primary {
            border-radius: 8px;
            padding: 12px;
            font-weight: bold;
            background-color: #0d6efd;
            border: none;
        }
        .btn-primary:hover {
            background-color: #0b5ed7;
        }
        .input-group:focus-within .form-control,
        .input-group:focus-within .input-group-text {
            border-color: #86b7fe;
            box-shadow: none;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="login-card row g-0">
                    <div class="col-md-6 login-left d-none d-md-flex">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo Koperasi" style="width: 150px; margin-bottom: 20px;">
                        <h4 class="fw-bold mb-3">KOPERASI KONSUMEN BUDI UTAMA SMAN 1 CIRUAS</h4>
                        
                        <div class="mt-5 text-center">
                            <p style="font-size: 14px; margin-bottom: 12px; color: rgba(255,255,255,0.9); font-weight: 700; letter-spacing: 1.5px;">SUPPORTED BY:</p>
                            <div class="d-flex justify-content-center align-items-center gap-4 bg-white px-4 py-3" style="border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%;">
                                <img src="{{ asset('images/bsi-logo.png') }}" alt="Bank BSI" style="height: 90px; object-fit: contain; max-width: 45%;">
                                <div style="width: 2px; height: 70px; background-color: #eee;"></div>
                                <img src="{{ asset('images/ciptakita-logo.png') }}" alt="CIPTAKITA.Id" style="height: 90px; object-fit: contain; max-width: 45%;">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 login-right text-center text-md-start">
                        <!-- Logo for Mobile View -->
                        <div class="d-block d-md-none mb-4">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Koperasi" style="width: 80px;">
                            <h5 class="fw-bold mt-3" style="color: #0d6efd; font-size: 16px;">KOPERASI KONSUMEN BUDI UTAMA</h5>
                            <div class="mt-3 text-center d-flex flex-column align-items-center">
                                <span style="font-size: 10px; color: #888; font-weight: 600; letter-spacing: 1px; margin-bottom: 5px;">SUPPORTED BY</span>
                                <div class="d-flex justify-content-center align-items-center gap-3 bg-light px-3 py-3 rounded-4 w-100 shadow-sm border">
                                    <img src="{{ asset('images/bsi-logo.png') }}" alt="Bank BSI" style="height: 65px; object-fit: contain; max-width: 45%;">
                                    <div style="width: 2px; height: 55px; background-color: #dee2e6;"></div>
                                    <img src="{{ asset('images/ciptakita-logo.png') }}" alt="CIPTAKITA.Id" style="height: 65px; object-fit: contain; max-width: 45%;">
                                </div>
                            </div>
                        </div>

                        <h4 class="fw-bold mb-1" style="color: #0d6efd;">Selamat Datang Kembali</h4>
                        <p class="text-muted mb-4" style="font-size: 14px;">Silakan login dengan akun Anda</p>

                        @if ($errors->any())
                            <div class="alert alert-danger" style="font-size: 14px;">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" style="font-size: 14px; font-weight: 600;">Alamat Email</label>
                                <input type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="Contoh: admin@smancir.sch.id" required autofocus>
                            </div>
                            <div class="mb-4">
                                <label class="form-label" style="font-size: 14px; font-weight: 600;">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control border-end-0" id="password" name="password" placeholder="Masukkan password Anda" required style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                    <span class="input-group-text bg-white border-start-0" id="togglePassword" style="cursor: pointer; border-top-right-radius: 8px; border-bottom-right-radius: 8px; border-color: #dee2e6;">
                                        <i class="fa-solid fa-eye-slash text-secondary" id="toggleIcon"></i>
                                    </span>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login ke Dashboard</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');

            if (togglePassword && passwordInput && toggleIcon) {
                togglePassword.addEventListener('click', function () {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    if (type === 'password') {
                        toggleIcon.classList.remove('fa-eye');
                        toggleIcon.classList.add('fa-eye-slash');
                    } else {
                        toggleIcon.classList.remove('fa-eye-slash');
                        toggleIcon.classList.add('fa-eye');
                    }
                });
            }
        });
    </script>
</body>
</html>
