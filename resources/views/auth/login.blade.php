
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Masuk · PIJAR–HUB</title>

    @vite(['resources/css/app.css'])
</head>

<body>

    <main class="login-wrap">

        <form class="login-card" method="post" action="{{ route('login.store') }}">

            @csrf

            <p class="eyebrow">LOGIN AKADEMIK</p>

            <h1 class="title">Masuk ke PIJAR–HUB</h1>

            <p class="muted">
                Gunakan akun internal sesuai peran Anda.
            </p>

            <label>
                <span>Email Pengguna</span>

                <input
                    class="input"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                >
            </label>

            <label style="display:block;margin-top:14px">
                <span>Kata sandi</span>

                <input
                    class="input"
                    type="password"
                    name="password"
                    required
                >
            </label>

            @error('email')
                @if (session('status'))
                    <p style="color:#067647">{{ session('status') }}</p>
                @endif
                <p style="color:#b42318">
                    {{ $message }}
                </p>
            @enderror

            <label style="display:flex;gap:8px;margin:15px 0 8px">
                <input
                    type="checkbox"
                    name="remember"
                    style="width:auto"
                    >
                    Ingat saya
            </label>

<style>
    .forgot-link { color: #1a73e8; text-decoration: none; }
    .forgot-link:hover { text-decoration: underline; }
</style>
<p style="font-size:13px;margin:0 0 15px">
    <a href="{{ route('password.request') }}" class="forgot-link">Lupa kata sandi?</a>
</p>

            <button class="btn primary" style="width:100%">
                Masuk
            </button>


        </form>

    </main>

</body>
</html>
