<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>PIJAR-HUB</title>

    @vite(['resources/css/app.css'])

    <style>
        /* Tombol "Lihat Jadwal" menggulir halus ke bagian jadwal, bukan melompat */
        html { scroll-behavior: smooth; }

        /* Tetap melompat untuk pengguna yang mematikan animasi */
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
        }
    </style>
</head>

<body>

    <header class="hub-hero" id="beranda">

        {{-- NAVBAR --}}
        <nav class="hub-nav" aria-label="Navigasi utama">
            <a class="hub-brand" href="{{ route('home') }}">PIJAR<span>-HUB</span></a>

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

    {{-- FOOTER KAMPUS --}}
    <footer class="campus-footer">
        <div class="campus-footer__inner">
            <div>
                <h2 class="campus-footer__name">PRADITA UNIVERSITY CAMPUS</h2>
            </div>

            <div>
                <h3 class="campus-footer__heading">LOCATION</h3>
                <p class="campus-footer__item">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
                    <span>Scientia Business Park Tower I Lt. 1<br>Jl. Boulevard Gading Serpong Blok O/1, Summarecon Serpong</span>
                </p>
            </div>

            <div>
                <h3 class="campus-footer__heading">GET CONTACT</h3>
                <p class="campus-footer__item">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/></svg>
                    <span>
                        <a href="tel:+622155689999">021 5568 9999</a><br>
                        <a href="tel:+6281513009999">0815 1300 9999</a>
                    </span>
                </p>
                <p class="campus-footer__item">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm1 2.4V17h16V7.4l-8 5.3zM5.2 7 12 11.5 18.8 7z"/></svg>
                    <a href="mailto:info@pradita.ac.id">info@pradita.ac.id</a>
                </p>
            </div>

            <div>
                <h3 class="campus-footer__heading campus-footer__heading--social">SOCIAL MEDIA</h3>
                {{-- Isi 'url' dengan alamat akun resmi; selama kosong, ikon tampil tanpa tautan --}}
                @php
                    $socials = [
                        ['name' => 'YouTube', 'url' => null, 'path' => 'M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12 31 31 0 0 0 1 16.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8zM9.8 15.1V8.9l5.6 3.1z'],
                        ['name' => 'TikTok', 'url' => null, 'path' => 'M16.6 2h-3.3v13.3a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.3 6.2V8.6a8 8 0 0 0 4.7 1.5V6.8a4.7 4.7 0 0 1-4.7-4.8z'],
                        ['name' => 'Facebook', 'url' => null, 'path' => 'M14 8V6c0-.9.6-1.1 1-1.1h2.6V1h-3.6C10.1 1 9.3 3.9 9.3 5.8V8H7v4h2.3v11H14V12h3.2l.4-4z'],
                        ['name' => 'Instagram', 'url' => null, 'path' => 'M12 2.2c3.2 0 3.6 0 4.8.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.3-.1-4.8-1.7-4.9-4.9C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8C2.4 3.9 3.9 2.4 7.2 2.3 8.4 2.2 8.8 2.2 12 2.2zm0 4.7a5.1 5.1 0 1 0 0 10.2 5.1 5.1 0 0 0 0-10.2zm0 8.4a3.3 3.3 0 1 1 0-6.6 3.3 3.3 0 0 1 0 6.6zm5.3-9.8a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 0 0 0-2.4z'],
                    ];
                @endphp
                <div class="campus-footer__social">
                    @foreach($socials as $s)
                        @if($s['url'])
                            <a href="{{ $s['url'] }}" target="_blank" rel="noopener" aria-label="{{ $s['name'] }}" title="{{ $s['name'] }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $s['path'] }}"/></svg>
                            </a>
                        @else
                            <span role="img" aria-label="{{ $s['name'] }}" title="{{ $s['name'] }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $s['path'] }}"/></svg>
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </footer>

    <style>
        /* Hijau yang sama dengan bagian atas (hub-hero), sudut membulat di atas */
        .campus-footer {
            margin-top: 64px; color: #fff; border-radius: 36px 36px 0 0;
            background:
                radial-gradient(55% 70% at 8% 0%, rgba(249, 115, 22, 0.38), transparent 62%),
                radial-gradient(60% 80% at 100% 100%, rgba(34, 197, 94, 0.28), transparent 60%),
                linear-gradient(135deg, #0d3322 0%, #133f2c 50%, #1b5c3e 100%);
        }
        .campus-footer__inner {
            display: grid; grid-template-columns: 1.1fr 1.3fr 1fr 1fr; gap: 40px;
            max-width: 1100px; margin: 0 auto; padding: 64px 24px 96px; box-sizing: border-box;
        }
        .campus-footer__name { margin: 0; font-size: clamp(26px, 2.6vw, 36px); font-weight: 700; line-height: 1.2; letter-spacing: .01em; }
        .campus-footer__heading { margin: 0 0 14px; font-size: 20px; font-weight: 700; letter-spacing: .01em; }
        .campus-footer__item { display: flex; gap: 14px; margin: 0; font-size: 19px; line-height: 1.55; }
        .campus-footer__item svg { flex: none; width: 20px; height: 20px; margin-top: 4px; fill: #fff; }
        .campus-footer__item + .campus-footer__item { margin-top: 12px; }
        .campus-footer__item a { color: #fff; text-decoration: none; }
        .campus-footer__item a:hover { text-decoration: underline; }
        .campus-footer__heading--social { font-size: clamp(24px, 2.2vw, 30px); line-height: 1; }
        .campus-footer__social { display: flex; gap: 14px; }
        .campus-footer__social > * {
            display: grid; place-items: center; width: 46px; height: 46px; border-radius: 12px;
            background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .18); transition: background .2s, transform .2s;
        }
        .campus-footer__social a:hover { background: rgba(255, 255, 255, .2); transform: translateY(-2px); }
        .campus-footer__social svg { width: 24px; height: 24px; fill: #fff; }
        @media (max-width: 900px) {
            .campus-footer__inner { grid-template-columns: 1fr 1fr; gap: 28px; padding-bottom: 56px; }
        }
        @media (max-width: 600px) {
            .campus-footer__inner { grid-template-columns: 1fr; }
        }
    </style>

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