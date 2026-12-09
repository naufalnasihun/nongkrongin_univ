<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Nongkrongin Univ</title>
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
                    🔒
                </div>
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Reset Password</h1>
                    <p class="text-sm text-gray-500">Buat password baru untuk akun Anda.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert-error mb-5">
                    <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>
                        <p class="font-medium">Reset gagal</p>
                        <p class="text-sm">{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form action="{{ route('password.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                           class="input-field" required autocomplete="username">
                </div>

                <div>
                    <label for="password" class="label">Password Baru</label>
                    <input type="password" id="password" name="password" minlength="6"
                           class="input-field" required autocomplete="new-password" autofocus>
                </div>

                <div>
                    <label for="password_confirmation" class="label">Ulangi Password Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" minlength="6"
                           class="input-field" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn-primary w-full py-3">
                    Simpan Password Baru
                </button>
            </form>
        </div>
    </div>

</body>
</html>
