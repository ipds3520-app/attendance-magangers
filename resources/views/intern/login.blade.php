<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Attendance Magangers</title>

    <!-- PWA CONFIGURATION -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#F97316">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Attendance">

    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('attendance-magangers-theme');
                document.documentElement.dataset.theme = savedTheme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>

    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            background: #FFF7ED;
            color: #1E293B;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
        }

        .login-card {
            background: #FFFFFF;
            padding: 36px;
            border-radius: 24px;
            border: 1px solid #FED7AA;
            box-shadow: 0 15px 40px rgba(124, 45, 18, 0.08);
        }

        .brand {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand-icon {
            width: 82px;
            height: 82px;
            object-fit: contain;
            margin-bottom: 16px;
        }

        .brand h1 {
            font-size: 24px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 8px;
        }

        .brand p {
            color: #64748B;
            font-size: 14px;
            line-height: 1.6;
        }

        .orange-text {
            color: #F97316;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #334155;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #CBD5E1;
            border-radius: 12px;
            outline: none;
            font-size: 15px;
            background: #FFFFFF;
            transition: 0.2s ease;
        }

        .form-group input:focus {
            border-color: #F97316;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.12);
        }

        .login-button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 12px;
            background: #F97316;
            color: #FFFFFF;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .login-button:hover {
            background: #EA580C;
            transform: translateY(-1px);
        }

        .login-button:active {
            transform: scale(0.98);
        }

        .error-message {
            padding: 12px 14px;
            border-radius: 10px;
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
            margin-bottom: 20px;
            font-size: 14px;
        }

        /* PWA INSTALL BUTTON */
        #installAppBtn {
            width: 100%;
            margin-top: 14px;
            padding: 14px 18px;
            border: 1px solid #FED7AA;
            border-radius: 12px;
            background: #FFF7ED;
            color: #C2410C;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s ease;
        }

        #installAppBtn:hover {
            background: #FFEDD5;
        }

        #installAppBtn[hidden] {
            display: none !important;
        }

        .footer {
            text-align: center;
            margin-top: 24px;
            color: #94A3B8;
            font-size: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 480px) {
            body {
                padding: 16px;
            }

            .login-card {
                padding: 28px 22px;
                border-radius: 20px;
            }

            .brand h1 {
                font-size: 22px;
            }
        }

        @keyframes loginEnter { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes showcaseFloat { 0%,100% { transform: translate(0,0) rotate(0); } 50% { transform: translate(-12px,10px) rotate(3deg); } }
        body{padding:24px;background:radial-gradient(ellipse at 12% 10%,rgba(249,115,22,.12),transparent 28%),#FFF7ED}
        .login-container{max-width:1040px;animation:loginEnter .65s cubic-bezier(.2,.75,.25,1) both}
        .login-card{display:grid;grid-template-columns:1.02fr .98fr;min-height:610px;padding:0;overflow:hidden;border:1px solid rgba(255,255,255,.8);border-radius:30px;box-shadow:0 28px 80px rgba(124,45,18,.15)}
        .login-showcase{position:relative;isolation:isolate;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:24px;min-width:0;padding:38px 40px;color:#fff;text-align:center;background:linear-gradient(145deg,#9A3412 0%,#C2410C 28%,#F97316 72%,#FB923C 100%)}
        .login-showcase:before,.login-showcase:after{position:absolute;z-index:-1;content:"";border:1px solid rgba(255,255,255,.2);border-radius:50%;pointer-events:none}
        .login-showcase:before{width:350px;height:350px;right:-150px;top:80px;box-shadow:0 0 0 25px rgba(255,255,255,.045),0 0 0 55px rgba(255,255,255,.035);animation:showcaseFloat 9s ease-in-out infinite}
        .login-showcase:after{width:120px;height:120px;right:55px;bottom:-70px;background:rgba(255,255,255,.07)}
        .showcase-brand{display:flex;flex-direction:column;align-items:center;gap:15px;font-size:13px;letter-spacing:.14em;font-weight:850}
        .showcase-brand img{width:82px;height:82px;object-fit:contain;border-radius:24px;background:rgba(255,255,255,.96);padding:7px;box-shadow:0 14px 32px rgba(76,29,10,.22)}
        .showcase-brand span{display:grid;gap:5px}.showcase-brand b{color:#FED7AA}
        .showcase-foot{padding:9px 12px;border:1px solid rgba(255,255,255,.22);border-radius:24px;background:rgba(255,255,255,.1);color:rgba(255,255,255,.78);font-size:9px;font-weight:750;letter-spacing:.1em}
        .login-panel{display:flex;flex-direction:column;justify-content:center;padding:48px 52px;background:#fff}
        .login-panel .brand{text-align:left;margin:0 0 28px}
        .login-eyebrow{display:block;margin-bottom:10px;color:#C2410C;font-size:9px;font-weight:850;letter-spacing:.14em;text-transform:uppercase}
        .login-panel .brand h1{margin:0 0 8px;font-size:27px;letter-spacing:-.6px}
        .login-panel .brand p{color:#64748B;font-size:12px;line-height:1.7}
        .login-panel .form-group{margin-bottom:17px}
        .login-panel .form-group label{margin-bottom:7px;font-size:11px;font-weight:750;color:#334155}
        .login-panel .form-group input{min-height:50px;padding:0 14px;border-color:#E2E8F0;border-radius:12px;background:#FAFBFC;font-size:13px}
        .login-panel .form-group input:focus{background:#fff;border-color:#F97316;box-shadow:0 0 0 4px rgba(249,115,22,.12)}
        .login-panel .login-button{display:flex;align-items:center;justify-content:center;gap:10px;min-height:51px;margin-top:7px;border-radius:12px;background:linear-gradient(110deg,#F97316,#EA580C);box-shadow:0 9px 20px rgba(234,88,12,.19);font-size:13px}
        .login-panel .login-button:hover{box-shadow:0 12px 25px rgba(234,88,12,.25)}
        .login-arrow{font-size:17px;line-height:1;transition:transform .2s ease}.login-button:hover .login-arrow{transform:translateX(3px)}
        .login-panel #installAppBtn{padding:12px;border-color:#FED7AA;border-radius:11px;font-size:11px}
        .login-container,.login-showcase:before{animation:none!important}
        .login-panel .login-button,.login-arrow{transition-duration:.01s!important}
        .login-panel .footer{margin-top:25px;color:#94A3B8;font-size:10px}
        @media(max-width:760px){body{padding:20px}.login-container{max-width:520px}.login-card{grid-template-columns:1fr;min-height:0;border-radius:25px}.login-showcase{min-height:220px;padding:23px 25px}.showcase-brand img{width:64px;height:64px}.login-panel{padding:32px 34px}}
        @media(max-width:480px){body{padding:66px 14px 18px}.login-showcase{min-height:160px;padding:18px 19px;gap:12px}.showcase-brand{gap:8px;font-size:10px}.showcase-brand img{width:48px;height:48px;border-radius:15px}.showcase-foot{padding:7px 9px;font-size:8px}.login-panel{padding:25px 20px}.login-panel .brand{margin-bottom:21px}.login-panel .brand h1{font-size:23px}.login-panel .form-group input{min-height:47px}.login-panel .footer{margin-top:19px}}
        @media(prefers-reduced-motion:reduce){.login-container,.login-showcase:before{animation:none!important}.login-panel .login-button,.login-arrow{transition:none!important}}
    </style>
    <link rel="stylesheet" href="/css/theme.css">
    <script src="/js/theme.js" defer></script>
</head>

<body>
    <div class="theme-control">
        <button class="theme-toggle" type="button" data-theme-toggle aria-label="Aktifkan tema gelap" title="Aktifkan tema gelap"><span class="theme-toggle-icon" aria-hidden="true">&#9790;</span><span class="theme-toggle-label">Gelap</span></button>
    </div>

    <div class="login-container">
        <main class="login-card">
            <section class="login-showcase" aria-label="Tentang Attendance Magangers">
                <div class="showcase-brand">
                    <img src="/icons/icon-192.png" alt="">
                    <span><strong>ATTENDANCE</strong><b>MAGANGERS</b></span>
                </div>

                <div class="showcase-foot">PORTAL ADMIN &amp; PESERTA MAGANG</div>
            </section>

            <section class="login-panel" aria-label="Form login">
                <div class="brand">
                    <span class="login-eyebrow">Selamat datang kembali</span>
                    <h1>Masuk ke akunmu</h1>
                    <p>Gunakan email dan password. Kami akan membuka halaman sesuai jenis akunmu.</p>
                </div>

                @if ($errors->any())
                    <div class="error-message">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('intern.login.process') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="email">Alamat email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="username" required autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                    </div>

                    <button type="submit" class="login-button" data-loading-label="Memeriksa akun...">Masuk sekarang <span class="login-arrow" aria-hidden="true">&#8594;</span></button>
                </form>

                <button id="installAppBtn" type="button" hidden>Install Attendance Magangers</button>
                <div class="footer">Attendance Magangers &copy; {{ date('Y') }}</div>
            </section>
        </main>
    </div>
    <!-- SERVICE WORKER -->
    <script>
        document.querySelector('.login-panel form')?.addEventListener('submit', (event) => {
            const button = event.submitter;
            if (!button) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = button.dataset.loadingLabel || 'Memeriksa akun...';
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js')
                    .then(function (registration) {
                        console.log(
                            'PWA Login Service Worker aktif:',
                            registration.scope
                        );
                    })
                    .catch(function (error) {
                        console.error('PWA gagal dijalankan:', error);
                    });
            });
        }
    </script>

    <!-- PWA INSTALL PROMPT -->
    <script>
        let deferredInstallPrompt = null;

        const installButton = document.getElementById('installAppBtn');

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();

            deferredInstallPrompt = event;

            if (installButton) {
                installButton.hidden = false;
            }
        });

        if (installButton) {
            installButton.addEventListener('click', async () => {
                if (!deferredInstallPrompt) return;

                deferredInstallPrompt.prompt();

                const result = await deferredInstallPrompt.userChoice;

                console.log('Install result:', result.outcome);

                deferredInstallPrompt = null;
                installButton.hidden = true;
            });
        }

        window.addEventListener('appinstalled', () => {
            console.log('Attendance Magangers berhasil di-install!');

            if (installButton) {
                installButton.hidden = true;
            }
        });
    </script>

</body>
</html>

