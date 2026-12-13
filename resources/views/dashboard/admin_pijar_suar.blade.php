
@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')

    {{-- ===== HEADER SELAMAT DATANG ===== --}}
    @include('dashboard.partials.welcome-hero', [
        'eyebrow'     => 'ADMIN PIJAR-SUAR · PENGELOLA PROGRAM',
        'text'        => 'Berikut ringkasan pengajuan praktisi mengajar dari seluruh program studi. Tinjau pengajuan yang masuk dan berikan keputusan persetujuan tepat waktu.',
        'ctaLabel'    => 'Tinjau Pengajuan',
        'ctaUrl'      => route('portal.submissions'),
        'metricLabel' => 'Menunggu keputusan',
        'metricValue' => $awaitingDecision,
        'metricNote'  => 'pengajuan belum diputuskan',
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
