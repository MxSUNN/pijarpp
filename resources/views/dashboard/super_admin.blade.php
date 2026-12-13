
@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')

    {{-- ===== HEADER SELAMAT DATANG ===== --}}
    @include('dashboard.partials.welcome-hero', [
        'eyebrow'     => 'SUPER ADMIN · PENGELOLA SISTEM',
        'text'        => 'Berikut gambaran menyeluruh aktivitas PIJAR-HUB di semua program studi. Kelola akun pengguna dan pantau jejak aktivitas sistem.',
        'ctaLabel'    => 'Kelola Pengguna',
        'ctaUrl'      => route('portal.administration', 'users'),
        'metricLabel' => 'Pengguna aktif',
        'metricValue' => $activeUsers,
        'metricNote'  => 'akun aktif dari ' . $totalUsers . ' terdaftar',
    ])

    @include('dashboard.partials.period-filter')

    <div class="grid stats">
        @foreach ($stats as $label => $value)
            <article class="card">
                <span class="muted">{{ $label }}</span>
                <strong>{{ $value }}</strong>
            </article>
        @endforeach
    </div>

    @include('dashboard.partials.charts')

    <section class="panel">
        <h2>Pengajuan terbaru</h2>

        @include('portal.partials.submission-table', [
            'items' => $submissions
        ])
    </section>

@endsection
