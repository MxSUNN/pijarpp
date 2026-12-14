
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

        <select name="status" onchange="this.form.submit()">
            <option value="" @selected(request('status') === '')>
                Semua Status ({{ $counts['total'] }})
            </option>

            <option value="submitted" @selected(request('status') === 'submitted')>
                Pending ({{ $counts['pending'] }})
            </option>

            <option value="under_review" @selected(request('status') === 'under_review')>
                Under Review ({{ $counts['under_review'] }})
            </option>

            <option value="revision_required" @selected(request('status') === 'revision_required')>
                Need Revision ({{ $counts['revision'] }})
            </option>

            <option value="approved" @selected(request('status') === 'approved')>
                Approved ({{ $counts['approved'] }})
            </option>

            <option value="completed" @selected(request('status') === 'completed')>
                Selesai ({{ $counts['completed'] }})
            </option>
        </select>

        <select name="period" onchange="this.form.submit()" aria-label="Filter periode">
            <option value="all" @selected(!$periodId)>Semua periode</option>

            @foreach($periods as $p)
                <option value="{{ $p->id }}" @selected($periodId === $p->id)>
                    {{ $p->label }}{{ $p->is_active ? ' (aktif)' : '' }}
                </option>
            @endforeach
        </select>

        <select name="per_page" onchange="this.form.submit()">
            <option value="5" @selected(request('per_page', 10) == 5)>
                5 per halaman
            </option>
            <option value="10" @selected(request('per_page', 10) == 10)>
                10 per halaman
            </option>
        </select>

    </form>

    <section class="panel">
        @include('portal.partials.submission-table', ['items' => $items])
    </section>

   @if ($items->hasPages())
    <div class="flex justify-end items-center gap-2 mt-5">

        @if ($items->onFirstPage())
            <span class="px-4 py-2 rounded-lg bg-gray-200 text-gray-400">
                Previous
            </span>
        @else
            <a href="{{ $items->previousPageUrl() }}"
                class="px-4 py-2 rounded-lg bg-[#194D35] text-white hover:bg-[#133f2c]">
                Previous
            </a>
        @endif

        @if ($items->hasMorePages())
            <a href="{{ $items->nextPageUrl() }}"
                class="px-4 py-2 rounded-lg bg-[#194D35] text-white hover:bg-[#133f2c]">
                Next
            </a>
        @else
            <span class="px-4 py-2 rounded-lg bg-gray-200 text-gray-400">
                Next
            </span>
        @endif

    </div>
@endif
@endsection
