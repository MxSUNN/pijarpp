
@extends('layouts.portal')

@section('title', 'Monitoring Pengajuan')

@section('content')
    <p class="eyebrow">PUSAT DATA PENGAJUAN</p>

    <h1 class="title">Monitoring Pengajuan</h1>

    <form class="toolbar">
        <input
            class="input"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari mata kuliah atau nomor"
        >

        <select name="status">
            <option value="">Semua status</option>
            @foreach(['submitted', 'under_review', 'revision_required', 'approved'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>
                    {{ $s }}
                </option>
            @endforeach
        </select>

        <select name="per_page">
            <option value="5" @selected(request('per_page', 10) == 5)>
                5 per halaman
            </option>
            <option value="10" @selected(request('per_page', 10) == 10)>
                10 per halaman
            </option>
        </select>

        <button class="btn primary" type="submit">Filter</button>
    </form>

    <section class="panel">
        @include('portal.partials.submission-table', ['items' => $items])
    </section>

    {{ $items->links() }}
@endsection
