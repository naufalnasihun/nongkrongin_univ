<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Nongkrongin Univ</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body.login-body {
            min-height: 100vh;
            background:
                radial-gradient(ellipse 900px 500px at -5% -10%, rgba(16, 185, 129, 0.38), transparent 60%),
                radial-gradient(ellipse 700px 500px at 105% 100%, rgba(245, 158, 11, 0.2), transparent 55%),
                linear-gradient(160deg, #022c22 0%, #064e3b 42%, #065f46 100%);
            overflow-x: hidden;
        }

        .orb {
            position: absolute;
            border-radius: 9999px;
            filter: blur(2px);
            pointer-events: none;
        }
        .orb-a {
            width: 340px; height: 340px;
            top: -90px; left: -70px;
            background: radial-gradient(circle at 30% 30%, rgba(110, 231, 183, 0.5), rgba(16, 185, 129, 0.04));
            animation: drift 14s ease-in-out infinite;
        }
        .orb-b {
            width: 260px; height: 260px;
            right: 6%; top: 10%;
            background: radial-gradient(circle at 30% 30%, rgba(253, 230, 138, 0.4), rgba(245, 158, 11, 0.03));
            animation: drift 11s ease-in-out infinite reverse;
        }
        .orb-c {
            width: 440px; height: 440px;
            bottom: -160px; left: 25%;
            background: radial-gradient(circle at 30% 30%, rgba(52, 211, 153, 0.25), rgba(4, 47, 46, 0));
            animation: drift 16s ease-in-out infinite 2s;
        }

        .grid-noise {
            position: absolute; inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 40px 40px;
            mask-image: radial-gradient(ellipse 80% 80% at 50% 45%, black 35%, transparent 100%);
            pointer-events: none;
        }

        @keyframes drift {
            0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
            33% { transform: translate3d(20px, -24px, 0) scale(1.05); }
            66% { transform: translate3d(-16px, 18px, 0) scale(0.96); }
        }

        @keyframes rise {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes shine {
            0% { transform: translateX(-120%) skewX(-18deg); }
            100% { transform: translateX(220%) skewX(-18deg); }
        }
        @keyframes float-y {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .reveal { opacity: 0; animation: rise .8s cubic-bezier(.22,1,.36,1) forwards; }
        .reveal-d1 { animation-delay: .1s; }
        .reveal-d2 { animation-delay: .22s; }
        .reveal-d3 { animation-delay: .34s; }
        .reveal-d4 { animation-delay: .46s; }
        .reveal-d5 { animation-delay: .58s; }

        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 10px 18px 10px 10px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(12px);
            box-shadow: 0 12px 32px rgba(0,0,0,0.18);
        }
        .logo-ring {
            width: 52px; height: 52px;
            border-radius: 16px;
            background: linear-gradient(145deg, rgba(255,255,255,0.98), rgba(236,253,245,0.9));
            padding: 5px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 8px 22px rgba(0,0,0,0.2), inset 0 1px 0 rgba(255,255,255,0.95);
            transform: rotate(-3deg);
            transition: transform .35s ease;
        }
        .brand-pill:hover .logo-ring { transform: rotate(0deg) scale(1.04); }
        .logo-ring img { width: 100%; height: 100%; object-fit: contain; display: block; }

        .hero-logo-wrap {
            position: relative;
            width: 110px; height: 110px;
            margin: 0 auto 1.25rem;
        }
        .hero-logo-glow {
            position: absolute; inset: -14px;
            border-radius: 36px;
            background: conic-gradient(from 180deg, rgba(110,231,183,.6), rgba(253,230,138,.4), rgba(52,211,153,.6), rgba(110,231,183,.6));
            filter: blur(20px);
            opacity: .9;
            animation: drift 7s ease-in-out infinite;
        }
        .hero-logo-card {
            position: relative;
            width: 100%; height: 100%;
            border-radius: 30px;
            background: linear-gradient(160deg, rgba(255,255,255,.98), rgba(240,253,244,.92));
            border: 1px solid rgba(255,255,255,.8);
            padding: 14px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 18px 45px rgba(0,0,0,.25), inset 0 1px 0 rgba(255,255,255,1);
            animation: float-y 5.5s ease-in-out infinite;
            overflow: hidden;
        }
        .hero-logo-card::after {
            content: '';
            position: absolute;
            top: -20%; left: -30%;
            width: 45%; height: 160%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.8), transparent);
            animation: shine 4.5s ease-in-out infinite;
        }
        .hero-logo-card img { width: 100%; height: 100%; object-fit: contain; position: relative; z-index: 1; }

        /* Glassmorphism panel kanan (menghilangkan kotak putih polos) */
        .glass-panel {
            background: rgba(4, 47, 46, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow:
                0 30px 80px rgba(0, 0, 0, 0.45),
                0 0 0 1px rgba(16, 185, 129, 0.12),
                inset 0 1px 0 rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
        }

        .feature-chip {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 18px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            backdrop-filter: blur(8px);
            transition: transform .25s ease, background .25s ease, border-color .25s ease;
        }
        .feature-chip:hover {
            transform: translateY(-3px);
            background: rgba(255,255,255,0.11);
            border-color: rgba(167, 243, 208, 0.35);
        }
        .feature-icon {
            width: 38px; height: 38px;
            border-radius: 12px;
            background: linear-gradient(135deg, rgba(167,243,208,.3), rgba(16,185,129,.12));
            border: 1px solid rgba(167,243,208,.25);
            display: flex; align-items: center; justify-content: center;
            color: #d1fae5;
            flex-shrink: 0;
        }

        .input-wrap { position: relative; }
        .input-wrap .input-icon {
            position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
            color: #94a3b8; transition: color .2s ease; pointer-events: none;
        }
        .input-wrap:focus-within .input-icon { color: #34d399; }
        .input-login {
            width: 100%;
            padding: 14px 16px 14px 46px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(2, 44, 34, 0.55);
            color: #f8fafc;
            font-size: 0.95rem;
            transition: all .22s ease;
            outline: none;
            backdrop-filter: blur(6px);
        }
        .input-login::placeholder { color: #94a3b8; }
        .input-login:hover { border-color: rgba(52, 211, 153, 0.4); }
        .input-login:focus {
            border-color: #34d399;
            background: rgba(2, 44, 34, 0.85);
            box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.18);
        }
        .input-login.has-toggle { padding-right: 48px; }

        .btn-login {
            position: relative;
            width: 100%;
            padding: 15px 20px;
            border-radius: 16px;
            border: 0;
            background: linear-gradient(135deg, #10b981 0%, #059669 45%, #047857 100%);
            color: white;
            font-weight: 700;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 14px 32px rgba(16, 185, 129, 0.38), inset 0 1px 0 rgba(255,255,255,0.25);
            transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
            overflow: hidden;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.48);
            filter: saturate(1.08);
        }
        .btn-login:active { transform: translateY(0); }
        .btn-login:disabled { opacity: .75; cursor: not-allowed; transform: none; }
        .btn-login::before {
            content: '';
            position: absolute; top: 0; left: -40%;
            width: 35%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.32), transparent);
            transform: skewX(-18deg);
        }
        .btn-login:hover::before { animation: shine .9s ease; }

        .divider {
            display: flex; align-items: center; gap: 14px;
            color: #94a3b8; font-size: 12px;
        }
        .divider::before, .divider::after {
            content: ''; height: 1px; flex: 1;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.18), transparent);
        }

        .mini-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 11px; font-weight: 700; letter-spacing: .03em;
            color: #d1fae5;
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(52, 211, 153, 0.3);
            backdrop-filter: blur(6px);
        }

        @media (max-width: 1023px) {
            body.login-body {
                background: linear-gradient(160deg, #022c22 0%, #064e3b 50%, #065f46 100%);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .orb-a, .orb-b, .orb-c, .hero-logo-glow, .hero-logo-card, .hero-logo-card::after, .reveal { animation: none !important; opacity: 1 !important; transform: none !important; }
            .feature-chip, .btn-login, .logo-ring, .input-login { transition: none !important; }
        }
    </style>
</head>
<body class="login-body">

    <div class="min-h-screen flex relative">
        <div class="orb orb-a hidden lg:block"></div>
        <div class="orb orb-b hidden lg:block"></div>
        <div class="orb orb-c hidden lg:block"></div>
        <div class="grid-noise hidden lg:block"></div>

        {{-- Panel kiri: brand / hero --}}
        <div class="hidden lg:flex lg:w-[52%] relative items-center justify-center p-12 xl:p-16">
            <div class="relative z-10 w-full max-w-xl text-white">
                <div class="reveal reveal-d1 mb-10">
                    <div class="brand-pill">
                        <div class="logo-ring">
                            <img src="{{ asset('images/logo_unhasy.png') }}" alt="Logo Unhasy">
                        </div>
                        <div>
                            <p class="text-sm font-bold tracking-wide text-white">Universitas Hasyim Asy'ari</p>
                            <p class="text-[11px] text-emerald-200/90">Kantin digital kampus</p>
                        </div>
                    </div>
                </div>

                <div class="reveal reveal-d2">
                    <p class="inline-flex items-center gap-2 text-emerald-200/90 text-sm font-semibold tracking-wide uppercase mb-4">
                        <span class="w-8 h-px bg-emerald-300/70"></span>
                        Nongkrongin Univ
                    </p>
                    <h1 class="text-4xl xl:text-5xl font-extrabold leading-tight tracking-tight mb-5">
                        Pesan kantin kampus
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-200 via-teal-100 to-amber-200">lebih cepat.</span>
                    </h1>
                    <p class="text-emerald-50/85 text-lg leading-relaxed max-w-lg mb-10">
                        Pilih menu, checkout, lalu ambil pesanan tanpa antre panjang. Semua dalam satu aplikasi kampus.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4 reveal reveal-d3">
                    <div class="feature-chip">
                        <div class="feature-icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h10"/></svg>
                        </div>
                        <div>
                            <p class="font-semibold text-white text-sm">Pilih menu</p>
                            <p class="text-xs text-emerald-100/75 mt-0.5 leading-relaxed">Jelajahi menu per warung dengan harga jelas.</p>
                        </div>
                    </div>
                    <div class="feature-chip" style="animation-delay:.1s">
                        <div class="feature-icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <div>
                            <p class="font-semibold text-white text-sm">Checkout cepat</p>
                            <p class="text-xs text-emerald-100/75 mt-0.5 leading-relaxed">Tunai, QRIS, atau saldo deposit.</p>
                        </div>
                    </div>
                    <div class="feature-chip">
                        <div class="feature-icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <div>
                            <p class="font-semibold text-white text-sm">Lacak status</p>
                            <p class="text-xs text-emerald-100/75 mt-0.5 leading-relaxed">Pantau pesanan sampai siap diambil.</p>
                        </div>
                    </div>
                    <div class="feature-chip">
                        <div class="feature-icon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <p class="font-semibold text-white text-sm">Ambil mudah</p>
                            <p class="text-xs text-emerald-100/75 mt-0.5 leading-relaxed">Nomor antrian jelas, ambil tanpa ribet.</p>
                        </div>
                    </div>
                </div>

                <p class="reveal reveal-d4 mt-10 text-xs text-emerald-100/55 tracking-wide">
                    &copy; {{ date('Y') }} Nongkrongin Univ &middot; Universitas Hasyim Asy'ari
                </p>
            </div>
        </div>

        {{-- Panel kanan: form login dengan glassmorphism (tanpa kotak putih polos) --}}
        <div class="w-full lg:w-[48%] flex items-center justify-center p-5 sm:p-8 lg:p-12 relative z-10">
            <div class="w-full max-w-[460px] reveal reveal-d2">
                <div class="glass-panel rounded-[32px] p-7 sm:p-9 text-white">

                    {{-- Mobile brand --}}
                    <div class="lg:hidden flex items-center justify-center gap-3 mb-6">
                        <img src="{{ asset('images/logo_unhasy.png') }}" alt="Logo Unhasy" class="w-11 h-11 object-contain">
                        <div class="h-8 w-px bg-white/20"></div>
                        <img src="{{ asset('images/app_icon_foreground.png') }}" alt="Logo Nongkrongin Univ" class="w-11 h-11 object-contain">
                    </div>

                    <div class="text-center mb-7">
                        <div class="hero-logo-wrap reveal reveal-d1">
                            <div class="hero-logo-glow"></div>
                            <div class="hero-logo-card">
                                <img src="{{ asset('images/app_icon_foreground.png') }}" alt="Logo Nongkrongin Univ">
                            </div>
                        </div>
                        <div class="flex justify-center mb-3 reveal reveal-d2">
                            <span class="mini-badge">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Kantin Kampus Pintar
                            </span>
                        </div>
                        <h2 class="text-2xl sm:text-[1.75rem] font-extrabold text-white tracking-tight reveal reveal-d2">Selamat datang</h2>
                        <p class="text-emerald-100/80 mt-2 text-sm sm:text-[15px] leading-relaxed reveal reveal-d3">Masuk ke akunmu untuk mulai pesan di <span class="font-semibold text-emerald-300">Nongkrongin Univ</span>.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mb-5 flex gap-3 rounded-2xl border border-red-400/30 bg-red-950/60 px-4 py-3 text-red-200 backdrop-blur-md reveal reveal-d1">
                            <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <p class="font-semibold text-sm">Login gagal</p>
                                <p class="text-sm text-red-200/90">{{ $errors->first() }}</p>
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('login.process') }}" method="POST" id="loginForm" class="space-y-5">
                        @csrf

                        <div class="reveal reveal-d3">
                            <label for="email" class="block text-sm font-semibold text-emerald-100 mb-1.5">Email</label>
                            <div class="input-wrap">
                                <span class="input-icon">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                                    </svg>
                                </span>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="nama@email.com"
                                    class="input-login"
                                    required
                                    autofocus
                                    autocomplete="username"
                                >
                            </div>
                            @error('email')
                                <p class="mt-1.5 text-sm text-red-300">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="reveal reveal-d4">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-sm font-semibold text-emerald-100">Password</label>
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-emerald-300 hover:text-emerald-200 hover:underline underline-offset-2 transition-colors">
                                    Lupa password?
                                </a>
                            </div>
                            <div class="input-wrap">
                                <span class="input-icon">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                </span>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Masukkan password"
                                    class="input-login has-toggle"
                                    required
                                    autocomplete="current-password"
                                >
                                <button
                                    type="button"
                                    id="togglePassword"
                                    class="absolute inset-y-0 right-0 flex items-center pr-4 text-emerald-200/70 hover:text-white transition-colors"
                                    aria-label="Tampilkan password"
                                >
                                    <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-sm text-red-300">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="reveal reveal-d5 pt-2">
                            <button type="submit" id="loginBtn" class="btn-login">
                                <span id="btnText">Masuk</span>
                                <svg id="btnSpinner" class="hidden animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </button>
                        </div>
                    </form>

                    <div class="mt-7 reveal reveal-d5">
                        <div class="divider mb-5">Akun baru</div>
                        <p class="text-center text-sm text-emerald-100/80">
                            Belum punya akun?
                            <a href="{{ route('register') }}" class="font-semibold text-emerald-300 hover:text-white hover:underline underline-offset-2 transition-colors">Daftar customer</a>
                        </p>
                        <p class="text-center text-xs text-emerald-200/50 mt-3">
                            Akun admin & kasir dibuat oleh admin.
                        </p>
                    </div>
                </div>

                <p class="lg:hidden text-center text-[11px] text-emerald-200/60 mt-5">
                    &copy; {{ date('Y') }} Nongkrongin Univ &middot; Universitas Hasyim Asy'ari
                </p>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            if (type === 'text') {
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
            } else {
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
            }
        });

        const loginForm = document.getElementById('loginForm');
        let loginBtn = document.getElementById('loginBtn');
        let btnText = document.getElementById('btnText');
        let btnSpinner = document.getElementById('btnSpinner');

        loginForm.addEventListener('submit', function () {
            loginBtn.disabled = true;
            btnText.textContent = 'Memproses...';
            btnSpinner.classList.remove('hidden');
        });
    </script>

</body>
</html>
