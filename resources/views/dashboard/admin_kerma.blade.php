
@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')

    {{-- ===== HEADER SELAMAT DATANG ===== --}}
    @include('dashboard.partials.welcome-hero', [
        'eyebrow'     => 'ADMIN KERJA SAMA · PENGELOLA MITRA',
        'text'        => 'Berikut ringkasan pengajuan yang telah disetujui dan kebutuhan mitranya. Pastikan setiap pengajuan mendapatkan mitra industri yang sesuai.',
        'ctaLabel'    => 'Kelola Data Mitra',
        'ctaUrl'      => route('portal.directory', 'partners'),
        'metricLabel' => 'Belum ada mitra',
        'metricValue' => $withoutPartner,
        'metricNote'  => 'pengajuan disetujui menunggu mitra',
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
