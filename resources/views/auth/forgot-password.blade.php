<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Lupa Kata Sandi · PIJAR–HUB</title>

    @vite(['resources/css/app.css'])
</head>

<body>

    <main class="login-wrap">

        <form class="login-card" method="post" action="{{ route('password.email') }}">

            @csrf

            <p class="eyebrow">PEMULIHAN AKUN</p>

            <h1 class="title">Lupa kata sandi?</h1>

            <p class="muted">
                Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.
            </p>

            @if (session('status'))
                <p style="color:#067647">
                    {{ session('status') }}
                </p>
            @endif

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

            @error('email')
                <p style="color:#b42318">
                    {{ $message }}
                </p>
            @enderror

            <button class="btn primary" style="width:100%;margin-top:14px">
                Kirim tautan reset
            </button>

            <p class="muted" style="font-size:13px;margin-top:18px">
                <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
            </p>

        </form>

    </main>

</body>
</html>
