
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>PIJAR-HUB</title>

    @vite(['resources/css/app.css'])
</head>

<body>

    <section class="public-hero public-hero--gradient public-hero--peek"
        style="--hero-photo: url('{{ asset('images/hero-perpustakaan.jpg') }}')">

        <p class="eyebrow">PRAKTISI MENGAJAR</p>

        <h1 class="public-hero__title" style="font-size:clamp(42px,7vw,82px);max-width:900px;line-height:.95;margin:20px 0">
            Kolaborasi kampus dan industri yang lebih terarah.
        </h1>

        <p style="max-width:650px;color:#fff">
            Kelola pengajuan, praktisi, mitra, jadwal, dan bahan mengajar dengan Sistem.
        </p>

        @auth
            <a class="btn hero-cta" href="{{ route('portal.dashboard') }}" style="margin-top:24px">
                Buka Portal
            </a>
        @else
            <a class="btn hero-cta" href="{{ route('login') }}" style="margin-top:24px">
                Masuk 
            </a>
        @endauth

        {{-- Maskot mengintip: muncul, tersenyum & menyapa saat kursor mendekat --}}
        <div class="hero-peek" data-hero-peek>
            <p class="hero-peek__bubble" role="status">Hallo, Selamat Datang di <span class="hero-peek__brand">Pijar-HUB</span></p>
            <div class="hero-peek__body">
                <div class="hero-peek__wobble">
                    <img class="hero-peek__face hero-peek__face--normal" src="{{ asset('images/maskot-normal.webp') }}" alt="">
                    <img class="hero-peek__face hero-peek__face--smile" src="{{ asset('images/maskot-senyum.webp') }}" alt="">
                </div>
            </div>
        </div>

    </section>

    <main class="public-main">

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
        // Maskot muncul & tersenyum saat kursor mendekat
        (function () {
            const peek = document.querySelector('[data-hero-peek]');
            if (!peek) return;

            const NEAR = 220; // jarak (px) dari maskot yang dianggap "dekat"
            let frame = null;
            let pointer = null;

            function check() {
                frame = null;
                if (!pointer) return peek.classList.remove('is-near');
                const r = peek.getBoundingClientRect();
                const dx = Math.max(r.left - pointer.x, 0, pointer.x - r.right);
                const dy = Math.max(r.top - pointer.y, 0, pointer.y - r.bottom);
                peek.classList.toggle('is-near', Math.hypot(dx, dy) < NEAR);
            }

            function track(x, y) {
                pointer = { x: x, y: y };
                if (!frame) frame = requestAnimationFrame(check);
            }

            window.addEventListener('pointermove', function (e) {
                if (e.pointerType === 'mouse' || e.pointerType === 'pen') track(e.clientX, e.clientY);
            }, { passive: true });
            window.addEventListener('scroll', function () { if (!frame) frame = requestAnimationFrame(check); }, { passive: true });
            document.documentElement.addEventListener('mouseleave', function () {
                pointer = null;
                check();
            });

            // Layar sentuh: ketuk maskot untuk memunculkan / menyembunyikan
            peek.addEventListener('pointerup', function (e) {
                if (e.pointerType === 'touch') peek.classList.toggle('is-near');
            });
        })();
    </script>

</body>
</html>
