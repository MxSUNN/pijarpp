
@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')

    {{-- ===== HEADER SELAMAT DATANG ===== --}}
    @include('dashboard.partials.welcome-hero', [
        'eyebrow'     => 'KETUA PROGRAM STUDI' . (auth()->user()->study_program ? ' · ' . strtoupper(auth()->user()->study_program) : ''),
        'text'        => 'Berikut ringkasan pengajuan praktisi mengajar di program studi Anda. Pantau status persetujuan dan tindak lanjuti pengajuan yang memerlukan revisi.',
        'ctaLabel'    => 'Buat Pengajuan Baru',
        'ctaUrl'      => route('portal.submissions.create'),
        'metricLabel' => 'Perlu revisi',
        'metricValue' => $stats['Perlu revisi'] ?? 0,
        'metricNote'  => 'pengajuan menunggu tindak lanjut',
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
