
@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')

    {{-- ===== HEADER SELAMAT DATANG ===== --}}
    @include('dashboard.partials.welcome-hero', [
        'eyebrow'     => 'DOSEN' . (auth()->user()->study_program ? ' · ' . strtoupper(auth()->user()->study_program) : ''),
        'text'        => 'Berikut ringkasan pengajuan dan jadwal mengajar Anda bersama praktisi. Lengkapi bahan mengajar sebelum jadwal perkuliahan dimulai.',
        'ctaLabel'    => 'Lengkapi Bahan Mengajar',
        'ctaUrl'      => route('portal.materials'),
        'metricLabel' => 'Jadwal mendatang',
        'metricValue' => $mySchedules,
        'metricNote'  => 'sesi mengajar mulai hari ini',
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
