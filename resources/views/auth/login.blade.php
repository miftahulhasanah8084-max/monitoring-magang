<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Monitoring Magang</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; padding: 24px;
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            display: flex; align-items: center; justify-content: center;
            background:
                radial-gradient(circle at 15% 20%, #2456b8 0, transparent 40%),
                radial-gradient(circle at 90% 90%, #1d4ed8 0, transparent 35%),
                #0b2a6b;
        }
        .wrap { display: flex; align-items: stretch; justify-content: center; gap: 32px; width: 100%; max-width: 1200px; flex-wrap: wrap; }

        /* Panel kiri: gambar jadi latar penuh */
        .hero {
            flex: 1.4; min-width: 300px; min-height: 600px;
            border-radius: 32px; overflow: hidden;
            padding: 48px 40px; text-align: center; color: #fff;
            background:
                linear-gradient(to bottom, rgba(11,42,107,.92) 0%, rgba(11,42,107,.55) 35%, rgba(11,42,107,0) 60%),
                url('{{ asset("images/login-hero.png") }}') 20% bottom / cover no-repeat;
            box-shadow: 0 20px 50px rgba(0,0,0,.35);
        }
        .hero .logo { font-size: 64px; }
        .hero h1 { font-size: 42px; margin: 6px 0 8px; font-weight: 800; }
        .hero p { margin: 0; font-size: 16px; opacity: .9; }

        .card-side { flex: 1; min-width: 300px; display: flex; align-items: center; justify-content: center; }
        .card { width: 100%; max-width: 420px; background: #fff; border-radius: 26px; padding: 40px 36px; box-shadow: 0 20px 50px rgba(0,0,0,.35); }
        .card h2 { margin: 0; text-align: center; font-size: 38px; font-weight: 800; color: #0b2a6b; }
        .card .sub { text-align: center; color: #0b2a6b; margin: 4px 0 6px; font-size: 16px; }
        .bar { width: 64px; height: 4px; background: #0b2a6b; border-radius: 4px; margin: 0 auto 26px; }
        .field { position: relative; margin-bottom: 16px; }
        .field .ic { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); font-size: 22px; color: #0b2a6b; }
        .field input { width: 100%; padding: 15px 46px 15px 50px; border: 1.5px solid #c7d2fe; border-radius: 14px; font-size: 15px; font-family: inherit; color: #0b2a6b; }
        .field input:focus { outline: 0; border-color: #1d4ed8; box-shadow: 0 0 0 4px rgba(29,78,216,.15); }
        .field .eye { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); font-size: 22px; color: #0b2a6b; cursor: pointer; }
        .btn { width: 100%; padding: 15px; border: 0; border-radius: 14px; background: #0b2a6b; color: #fff; font-size: 18px; font-weight: 700; font-family: inherit; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn:hover { background: #12378a; }
        .or { display: flex; align-items: center; gap: 14px; color: #0b2a6b; margin: 22px 0 16px; }
        .or::before, .or::after { content: ''; flex: 1; height: 1px; background: #c7d2fe; }
        .help { text-align: center; font-size: 14px; font-weight: 600; color: #0b2a6b; margin: 0; }
        .error { background: #fee2e2; color: #b91c1c; padding: 11px 14px; border-radius: 10px; font-size: 14px; margin-bottom: 16px; }

        @media (max-width: 800px) {
            .hero { min-height: 340px; padding: 32px 24px; }
            .hero h1 { font-size: 32px; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="hero">
            <i class="ti ti-school logo"></i>
            <h1>Monitoring Magang</h1>
            <p>Sistem Monitoring Anak Magang Berbasis Web</p>
        </div>

        <div class="card-side">
            <div class="card">
                <h2>Login</h2>
                <p class="sub">Masuk ke akun Anda</p>
                <div class="bar"></div>

                <form method="POST" action="{{ url('/login') }}">
                    @csrf
                    @error('email')
                        <div class="error">{{ $message }}</div>
                    @enderror

                    <div class="field">
                        <i class="ti ti-user ic"></i>
                        <input type="email" name="email" placeholder="Email" value="{{ old('email') }}" required>
                    </div>
                    <div class="field">
                        <i class="ti ti-lock ic"></i>
                        <input type="password" name="password" id="pw" placeholder="Password" required>
                        <i class="ti ti-eye-off eye" id="eye"></i>
                    </div>

                    <button type="submit" class="btn">Masuk <i class="ti ti-arrow-right"></i></button>
                </form>

                <div class="or">atau</div>
                <p class="help">Belum punya akun? Silakan hubungi admin</p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('eye').addEventListener('click', function () {
            var pw = document.getElementById('pw');
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            this.className = 'ti ' + (show ? 'ti-eye' : 'ti-eye-off') + ' eye';
        });
    </script>
</body>
</html>