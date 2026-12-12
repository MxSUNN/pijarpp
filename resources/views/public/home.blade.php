<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>PIJAR-HUB</title>

    @vite(['resources/css/app.css'])
</head>

<body>

    <header class="hub-hero" id="beranda">

        {{-- NAVBAR --}}
        <nav class="hub-nav" aria-label="Navigasi utama">
            <a class="hub-brand" href="{{ route('home') }}">PIJAR<span>-HUB</span></a>

            <div class="hub-nav__links">
                <a href="#jadwal">Jadwal</a>

                @auth
                    <a class="hub-nav__cta" href="{{ route('portal.dashboard') }}">Buka Portal</a>
                @else
                    <a class="hub-nav__cta" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </nav>

        <div class="hub-hero__body">

            {{-- TEKS --}}
            <div class="hub-hero__text">
                <p class="hub-eyebrow">PRAKTISI MENGAJAR</p>

                <h1 class="hub-title">
                    Kolaborasi kampus dan industri yang lebih <em>terarah.</em>
                </h1>

                <p class="hub-lead">
                    Kelola pengajuan, praktisi, mitra, jadwal, dan bahan mengajar dengan Sistem.
                </p>

                <div class="hub-actions">
                    @auth
                        <a class="hub-btn" href="{{ route('portal.dashboard') }}">Buka Portal</a>
                    @else
                        <a class="hub-btn" href="{{ route('login') }}">Masuk</a>
                    @endauth

                    <a class="hub-btn hub-btn--ghost" href="#jadwal">Lihat Jadwal</a>
                </div>
            </div>

            {{-- ORBIT --}}
            <div class="hub-orbit" role="img"
                 aria-label="Alur PIJAR-HUB: pengajuan, praktisi, mitra, jadwal, dan evaluasi">

                <div class="hub-ring hub-ring--faint"></div>
                <div class="hub-ring hub-ring--outer"></div>
                <div class="hub-ring hub-ring--inner"></div>

                                {{-- Pusat: Adita keluar dari lingkaran & menyapa saat kursor mendekat --}}
                <div class="hub-core" data-hub-core>

                    <p class="hub-bubble" role="status">
                        Hallo, Selamat Datang di <span>Pijar-HUB</span>
                    </p>

                    <div class="hub-core__pop">
                        <img class="hub-core__face hub-core__face--normal"
                             src="{{ asset('images/maskot-normal.webp') }}" alt="" decoding="async">
                        <img class="hub-core__face hub-core__face--smile"
                             src="{{ asset('images/maskot-senyum.webp') }}" alt="" decoding="async">
                    </div>

                    <span class="hub-count">
                        @if($schedules->count())
                            {{ $schedules->count() }} kelas terdekat
                        @else
                            Praktisi Mengajar
                        @endif
                    </span>

                </div>

                {{-- Orbit luar --}}
                <div class="hub-track hub-track--outer">

                    <div class="hub-sat" style="--a:-90deg">
                        <div class="hub-sat__inner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/></svg>
                            <span>Pengajuan</span>
                        </div>
                    </div>

                    <div class="hub-sat hub-sat--accent" style="--a:30deg">
                        <div class="hub-sat__inner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                            <span>Praktisi</span>
                        </div>
                    </div>

                    <div class="hub-sat" style="--a:150deg">
                        <div class="hub-sat__inner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16"/><path d="M15 9h4a1 1 0 0 1 1 1v11"/><path d="M8 8h3M8 12h3M8 16h3M3 21h18"/></svg>
                            <span>Mitra</span>
                        </div>
                    </div>

                </div>

                {{-- Orbit dalam --}}
                <div class="hub-track hub-track--inner">

                    <div class="hub-sat hub-sat--accent" style="--a:20deg">
                        <div class="hub-sat__inner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                            <span>Jadwal</span>
                        </div>
                    </div>

                    <div class="hub-sat" style="--a:200deg">
                        <div class="hub-sat__inner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>
                            <span>Evaluasi</span>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </header>

    <main class="public-main" id="jadwal">

        <p class="eyebrow">JADWAL PUBLIK</p>

        <h2 class="title">Kelas praktisi terdekat</h2>

        <div class="grid">

            @forelse ($schedules as $x)

                <article class="panel" style="display:grid;grid-template-columns:140px 1fr auto;align-items:center;gap:20px">

                    <strong>
                        {{ \Carbon\Carbon::parse($x->date)->translatedFormat('d M Y') }}
                    </strong>

                    <div>

                        <span class="badge">PIJAR–HUB</span>

                        <h3>{{ $x->course_name }}</h3>

                        <p class="muted">
                            {{ $x->study_program }} · {{ $x->location }}
                        </p>

                    </div>

                    <strong>{{ $x->time }}</strong>

                </article>

            @empty

                <p class="muted">
                    Belum ada jadwal publik.
                </p>

            @endforelse

        </div>

    </main>
    <script>
        // Adita naik & menyapa saat kursor mendekat
        (function () {
            const core = document.querySelector('[data-hub-core]');
            if (!core) return;

            const NEAR = 150; // jarak (px) dari lingkaran yang dianggap "dekat"
            let frame = null;
            let pointer = null;

            function check() {
                frame = null;
                if (!pointer) return core.classList.remove('is-near');
                const r = core.getBoundingClientRect();
                const dx = Math.max(r.left - pointer.x, 0, pointer.x - r.right);
                const dy = Math.max(r.top - pointer.y, 0, pointer.y - r.bottom);
                core.classList.toggle('is-near', Math.hypot(dx, dy) < NEAR);
            }

            function track(x, y) {
                pointer = { x: x, y: y };
                if (!frame) frame = requestAnimationFrame(check);
            }

            window.addEventListener('pointermove', function (e) {
                if (e.pointerType === 'mouse' || e.pointerType === 'pen') track(e.clientX, e.clientY);
            }, { passive: true });

            window.addEventListener('scroll', function () {
                if (!frame) frame = requestAnimationFrame(check);
            }, { passive: true });

            document.documentElement.addEventListener('mouseleave', function () {
                pointer = null;
                check();
            });

            // Layar sentuh: ketuk lingkaran untuk memunculkan / menyembunyikan sapaan
            core.addEventListener('pointerup', function (e) {
                if (e.pointerType === 'touch') core.classList.toggle('is-near');
            });
        })();
    </script>
</body>
</html>