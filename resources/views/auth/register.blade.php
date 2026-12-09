<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Nongkrongin Univ</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream">
<div class="min-h-screen flex items-center justify-center p-6 sm:p-12">
    <div class="w-full max-w-md">
        <div class="flex items-center gap-3 mb-8">
            <div class="w-11 h-11 rounded-2xl bg-emerald-600 flex items-center justify-center text-white font-bold">NU</div>
            <div>
                <h1 class="text-xl font-bold text-gray-900">Nongkrongin Univ</h1>
                <p class="text-gray-500 text-xs">Kantin Kampus Pintar</p>
            </div>
        </div>

        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Daftar Akun Customer</h2>
            <p class="text-gray-500">Buat akun untuk pesan menu kantin.</p>
        </div>

        @if ($errors->any())
            <div class="alert-error mb-6">
                <div>
                    <p class="font-medium">Registrasi gagal</p>
                    <p class="text-sm">{{ $errors->first() }}</p>
                </div>
            </div>
        @endif

        <form action="{{ route('register.process') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="nama" class="label">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" class="input-field" required autofocus>
            </div>
            <div>
                <label for="nim" class="label">NIM</label>
                <input type="text" id="nim" name="nim" value="{{ old('nim') }}" class="input-field" required>
            </div>
            <div>
                <label for="kelas" class="label">Kelas (opsional)</label>
                <input type="text" id="kelas" name="kelas" value="{{ old('kelas') }}" class="input-field" placeholder="Contoh: TI-A">
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="input-field" required>
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input type="password" id="password" name="password" class="input-field" required>
            </div>
            <div>
                <label for="password_confirmation" class="label">Konfirmasi Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="input-field" required>
            </div>

            <button type="submit" class="btn-primary w-full py-3 text-base">Daftar</button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-emerald-700 font-semibold hover:underline">Masuk</a>
        </p>
    </div>
</div>
</body>
</html>
