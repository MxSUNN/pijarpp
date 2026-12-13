<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kata Sandi Baru · PIJAR–HUB</title>

    @vite(['resources/css/app.css'])
</head>

<body>

    <main class="login-wrap">

        <form class="login-card" method="post" action="{{ route('password.update') }}">

            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <p class="eyebrow">PEMULIHAN AKUN</p>

            <h1 class="title">Buat kata sandi baru</h1>

            <p class="muted">
                Kata sandi minimal 8 karakter.
            </p>

            <label>
                <span>Email Pengguna</span>

                <input
                    class="input"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                >
            </label>

            <label style="display:block;margin-top:14px">
                <span>Kata sandi baru</span>

                <input
                    class="input"
                    type="password"
                    name="password"
                    required
                    autofocus
                >
            </label>

            <label style="display:block;margin-top:14px">
                <span>Ulangi kata sandi baru</span>

                <input
                    class="input"
                    type="password"
                    name="password_confirmation"
                    required
                >
            </label>

            @error('email')
                <p style="color:#b42318">
                    {{ $message }}
                </p>
            @enderror

            @error('password')
                <p style="color:#b42318">
                    {{ $message }}
                </p>
            @enderror

            <button class="btn primary" style="width:100%;margin-top:18px">
                Simpan kata sandi baru
            </button>

            <p class="muted" style="font-size:13px;margin-top:18px">
                <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
            </p>

        </form>

    </main>

</body>
</html>
