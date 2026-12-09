{{--
    Header "Selamat datang" untuk semua role.
    Parameter (lewat @include):
      $eyebrow      teks kecil oranye di atas judul (mis. "KETUA PROGRAM STUDI")
      $text         kalimat pembuka sesudah salam (pagi/siang/sore/malam)
      $ctaLabel     teks tombol putih (opsional)
      $ctaUrl       tujuan tombol (opsional)
      $metricLabel  judul angka di kotak kanan (mis. "Perlu revisi")
      $metricValue  angkanya
      $metricNote   keterangan di bawah angka
--}}
@php
    $user = auth()->user();
    $jam = now()->hour;
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
@endphp

<header class="welcome-hero">
    <div class="welcome-hero__body">
        <p class="welcome-hero__eyebrow">{{ $eyebrow }}</p>

        <h1 class="welcome-hero__title">Selamat datang,<br>{{ $user->name }}</h1>

        <p class="welcome-hero__text">{{ $salam }}. {{ $text }}</p>

        @if (! empty($ctaUrl))
            <a class="welcome-hero__cta" href="{{ $ctaUrl }}">
                {{ $ctaLabel }}
                <span aria-hidden="true">→</span>
            </a>
        @endif
    </div>

    {{-- Maskot punya kolom sendiri (teks | maskot | kotak kanan), jadi tidak pernah menabrak teks saat di-zoom --}}
    <img class="welcome-hero__mascot" src="{{ asset('images/adita-wave.png') }}?v=2" alt="" aria-hidden="true">

    <aside class="welcome-hero__side">
        <span class="welcome-hero__label">Hari ini</span>
        <strong class="welcome-hero__date">{{ now()->locale('id')->translatedFormat('l') }}</strong>
        <span class="welcome-hero__fulldate">{{ now()->locale('id')->translatedFormat('d F Y') }}</span>

        <span class="welcome-hero__divider" aria-hidden="true"></span>

        <span class="welcome-hero__label">{{ $metricLabel }}</span>
        <strong class="welcome-hero__count">{{ $metricValue }}</strong>
        <span class="welcome-hero__fulldate">{{ $metricNote }}</span>
    </aside>
</header>

@once
<style>
    .welcome-hero {
        position: relative;
        display: grid;
        /* teks | maskot | kotak kanan */
        grid-template-columns: minmax(0, 1fr) auto 240px;
        gap: 24px;
        align-items: center;
        margin-bottom: 24px;
        padding: 36px 40px;
        border-radius: 20px;
        overflow: hidden;
        color: #fff;
        /* Gradien hijau: hijau segar di kiri → hijau tua di kanan, dengan cahaya hijau lembut */
        background:
            radial-gradient(circle at 70% 0%, rgba(120, 220, 160, 0.22), transparent 45%),
            linear-gradient(120deg, #2f8a5c 0%, #22704a 30%, var(--color-pijar) 62%, #0f3424 100%);
        box-shadow: 0 18px 40px rgba(25, 77, 53, 0.22);
        animation: welcome-masuk 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    /* Garis aksen oranye di sisi kiri */
    .welcome-hero::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 6px;
        background: linear-gradient(180deg, var(--color-suar), var(--color-suar-dark));
    }

    /* Pola garis halus di latar */
    .welcome-hero::after {
        content: '';
        position: absolute;
        inset: 0;
        background-image: repeating-linear-gradient(
            -45deg,
            rgba(255, 255, 255, 0.035) 0 1px,
            transparent 1px 22px
        );
        pointer-events: none;
    }

    .welcome-hero__body,
    .welcome-hero__side { position: relative; z-index: 2; }

    /* Bayangan halus supaya teks lebih tegas di atas gradien */
    .welcome-hero__title,
    .welcome-hero__text { text-shadow: 0 2px 10px rgba(10, 35, 24, 0.85), 0 1px 2px rgba(10, 35, 24, 0.9); }

    /* Maskot: kolom tengah, menempel di tepi bawah header.
       Ukurannya tetap (px), jadi posisinya relatif terhadap teks selalu sama berapa pun zoom-nya. */
    .welcome-hero__mascot {
        position: relative;
        z-index: 1;
        align-self: end;
        margin-bottom: -36px; /* = padding bawah header, supaya menempel di tepi */
        height: 210px;
        width: auto;
        pointer-events: none;
        user-select: none;
        filter: drop-shadow(0 10px 24px rgba(0, 0, 0, 0.25));
        animation: welcome-maskot 0.8s 0.15s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    @keyframes welcome-maskot {
        from { opacity: 0; transform: translateY(24px); }
        to   { opacity: 1; transform: none; }
    }

    .welcome-hero__eyebrow {
        margin: 0 0 12px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.18em;
        color: #FFC48A; /* oranye muda */
    }

    .welcome-hero__title {
        margin: 0 0 14px;
        font-size: clamp(30px, 3vw, 40px);
        line-height: 1.15;
        font-weight: 800;
        letter-spacing: -0.01em;
        color: #fff;
    }

    .welcome-hero__text {
        max-width: 560px;
        margin: 0 0 22px;
        font-size: 15px;
        line-height: 1.6;
        color: rgba(255, 255, 255, 0.78);
    }

    .welcome-hero__cta {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 11px 20px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        color: var(--color-pijar-dark);
        background: #fff;
        transition: transform 0.2s, box-shadow 0.2s, background-color 0.2s;
    }

    .welcome-hero__cta:hover {
        background: #fdf3ea;
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.18);
    }

    .welcome-hero__cta:focus-visible {
        outline: 3px solid var(--color-suar);
        outline-offset: 3px;
    }

    .welcome-hero__side {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 22px 24px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.07);
        border: 1px solid rgba(255, 255, 255, 0.14);
        backdrop-filter: blur(4px);
    }

    .welcome-hero__label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, 0.6);
    }

    .welcome-hero__date {
        font-size: 22px;
        font-weight: 800;
        color: #fff;
    }

    .welcome-hero__count {
        font-size: 34px;
        line-height: 1.1;
        font-weight: 800;
        color: var(--color-suar);
    }

    .welcome-hero__fulldate {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.72);
    }

    .welcome-hero__divider {
        height: 1px;
        margin: 14px 0;
        background: rgba(255, 255, 255, 0.16);
    }

    @keyframes welcome-masuk {
        from { opacity: 0; transform: translateY(12px); }
        to   { opacity: 1; transform: none; }
    }

    @media (prefers-reduced-motion: reduce) {
        .welcome-hero,
        .welcome-hero__mascot { animation: none; }
        .welcome-hero__cta { transition: none; }
    }

    /* Zoom besar / layar sempit: maskot mengecil dulu, lalu disembunyikan supaya teks tetap lega */
    @media (max-width: 1400px) {
        .welcome-hero__mascot { height: 170px; }
    }

    @media (max-width: 1150px) {
        .welcome-hero { grid-template-columns: minmax(0, 1fr) 240px; }
        .welcome-hero__mascot { display: none; }
    }

    @media (max-width: 820px) {
        .welcome-hero {
            grid-template-columns: 1fr;
            padding: 28px 24px 28px 28px;
        }

        /* Layar kecil: maskot tidak muat di tengah, jadi disembunyikan */
        .welcome-hero__mascot { display: none; }
    }
</style>
@endonce
