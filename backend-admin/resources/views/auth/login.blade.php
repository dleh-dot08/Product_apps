<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AQPA Indonesia</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background-color: #f1f5f9;
            background-image: url('{{ asset('images/login-bg.jpg') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow-x: hidden;
        }
        @media (min-width: 768px) {
            body {
                justify-content: flex-end;
                padding-right: 7%;
            }
        }
        .bg-overlay {
            position: fixed;
            inset: 0;
            background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.12) 55%, rgba(255,255,255,0.45) 100%);
            pointer-events: none;
            z-index: 1;
        }
        .login-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 500px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .login-card {
            width: 100%;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-radius: 32px;
            box-shadow: 0 20px 60px rgba(15, 23, 42, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.85);
            padding: 52px 44px;
        }
        .brand-header {
            text-align: center;
            margin-bottom: 34px;
        }
        .brand-logo {
            height: 56px;
            width: auto;
            object-fit: contain;
            display: block;
            margin: 0 auto 14px auto;
        }
        .brand-subtitle {
            font-size: 15px;
            color: #475569;
            font-weight: 500;
            letter-spacing: -0.01em;
        }
        .brand-divider {
            width: 48px;
            height: 2px;
            background: #0891b2;
            margin: 14px auto 0 auto;
            border-radius: 999px;
        }
        .error-box {
            margin-bottom: 20px;
            padding: 12px 14px;
            border-radius: 14px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            font-size: 12px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .form-group {
            position: relative;
            display: flex;
            align-items: center;
            margin-bottom: 16px;
        }
        .input-icon {
            position: absolute;
            left: 16px;
            color: #94a3b8;
            font-size: 14px;
            pointer-events: none;
        }
        .form-input {
            width: 100%;
            padding: 16px 48px 16px 48px;
            background: rgba(248, 250, 252, 0.95);
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            font-size: 15px;
            color: #1e293b;
            outline: none;
            transition: all 0.2s ease;
        }
        .form-input::placeholder {
            color: #94a3b8;
        }
        .form-input:focus {
            background: #ffffff;
            border-color: #0891b2;
            box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.15);
        }
        .toggle-pw {
            position: absolute;
            right: 16px;
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 14px;
            cursor: pointer;
            padding: 4px;
        }
        .toggle-pw:hover {
            color: #475569;
        }
        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 4px 4px 22px 4px;
        }
        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #475569;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
        }
        .remember-label input {
            width: 16px;
            height: 16px;
            accent-color: #0891b2;
            cursor: pointer;
        }
        .forgot-link {
            font-size: 12px;
            font-weight: 500;
            color: #0891b2;
            text-decoration: none;
        }
        .forgot-link:hover {
            color: #0e7490;
            text-decoration: underline;
        }
        .btn-submit {
            width: 100%;
            padding: 16px 28px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(90deg, #06b6d4 0%, #0891b2 100%);
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 0 10px 25px rgba(8, 145, 178, 0.3);
            transition: transform 0.15s ease, filter 0.2s ease;
        }
        .btn-submit:hover {
            filter: brightness(0.95);
        }
        .btn-submit:active {
            transform: scale(0.98);
        }
        .btn-submit i {
            position: absolute;
            right: 24px;
            font-size: 13px;
        }
        .copyright {
            margin-top: 20px;
            font-size: 12px;
            color: #334155;
            font-weight: 500;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
        }
    </style>
</head>
<body>
    <div class="bg-overlay"></div>

    <div class="login-wrapper">
        <div class="login-card">
            <div class="brand-header">
                <img src="{{ asset('logo/aqpa-indonesia-logo.png') }}" alt="AQPA Logo" class="brand-logo">
                <p class="brand-subtitle">Sistem Operasional Perjalanan &amp; Distribusi</p>
                <div class="brand-divider"></div>
            </div>

            @if ($errors->any())
                <div class="error-box">
                    <i class="fa-solid fa-circle-exclamation" style="margin-top: 2px;"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="form-group">
                    <span class="input-icon"><i class="fa-regular fa-user"></i></span>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email / Username" required autofocus class="form-input">
                </div>

                <div class="form-group">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="password" name="password" placeholder="Password" required class="form-input">
                    <button type="button" onclick="togglePassword()" aria-label="Tampilkan password" class="toggle-pw">
                        <i class="fa-regular fa-eye-slash" id="eye-icon"></i>
                    </button>
                </div>

                <div class="form-options">
                    <label for="remember_me" class="remember-label">
                        <input id="remember_me" type="checkbox" name="remember">
                        <span>Ingat saya</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="forgot-link">Lupa password?</a>
                    @endif
                </div>

                <button type="submit" class="btn-submit">
                    <span>Masuk</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>
        </div>

        <p class="copyright">&copy; 2026 AQPA. All rights reserved.</p>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
        }
    </script>
</body>
</html>
