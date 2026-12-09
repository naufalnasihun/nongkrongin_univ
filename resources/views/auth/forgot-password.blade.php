<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Nongkrongin Univ</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream flex items-center justify-center p-6">

    <div class="w-full max-w-md">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-emerald-600 mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke login
        </a>

        <div class="card p-6 sm:p-8">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 flex items-center justify-center text-xl shadow-sm shadow-emerald-600/20">
                    🔑
                </div>
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Lupa Password</h1>
                    <p class="text-sm text-gray-500">Kami kirim link reset ke email akun Anda.</p>
                </div>
            </div>

            @if (session('status'))
                <div class="alert-success mb-5">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert-error mb-5">
                    <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>
                        <p class="font-medium">Gagal mengirim link</p>
                        <p class="text-sm">{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder="email@contoh.com" class="input-field" required autofocus>
                </div>

                <button type="submit" class="btn-primary w-full py-3">
                    Kirim Link Reset
                </button>
            </form>

            <p class="text-xs text-gray-400 mt-5 leading-relaxed">
                Mode lokal: email tidak benar-benar dikirim. Buka <span class="font-mono">storage/logs/laravel.log</span>
                untuk melihat link reset.
            </p>
        </div>
    </div>

</body>
</html>
