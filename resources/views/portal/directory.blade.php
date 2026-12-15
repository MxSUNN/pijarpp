@extends('layouts.portal')

@php
    $judul = [
        'lecturers'      => 'Dosen',
        'practitioners'  => 'Praktisi',
        'partners'       => 'Mitra',
        'study_programs' => 'Program Studi',
    ][$type];
@endphp

@section('title', 'Data ' . $judul)

@section('content')
    <p class="eyebrow">DATA REFERENSI</p>

    <h1 class="title">Data {{ $judul }}</h1>

    <section class="panel">
        @include('portal.partials.table-search', [
            'placeholder' => [
                'lecturers'     => 'Cari nama, kontak, institusi, atau mata kuliah...',
                'practitioners' => 'Cari nama, kontak, institusi, atau kompetensi...',
                'partners'      => 'Cari nama, kontak, institusi, atau industri...',
                'study_programs' => 'Cari program studi, kode, fakultas, atau kaprodi...',
            ][$type],
        ])

        <div style="overflow:auto">
            <table data-col-filter>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>{{ $type === 'study_programs' ? 'Kode / Fakultas' : ($type === 'practitioners' ? 'Mitra' : 'Institusi / Prodi') }}</th>
                        <th>{{ ['lecturers' => 'Mata kuliah', 'study_programs' => 'Kaprodi'][$type] ?? 'Kompetensi / Industri' }}</th>
                        <th>Status</th>
                        <th>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
                                <span>Aksi</span>

                                @if($type === 'lecturers')
                                    @php
                                        $activeCourse = $courses->first(fn ($c) => (string) $c->id === $courseFilter);
                                    @endphp

                                    <button
                                        type="button"
                                        class="input course-filter-btn"
                                        popovertarget="course-filter"
                                        aria-label="Filter mata kuliah"
                                    >
                                        <span>{{ $activeCourse->course_name ?? ($courseFilter === 'none' ? 'Belum ada mata kuliah' : 'Semua mata kuliah') }}</span>
                                        <span aria-hidden="true">▾</span>
                                    </button>

                                    {{-- Menu bertingkat: program studi dulu, lalu mata kuliahnya --}}
                                    <div id="course-filter" class="course-filter-menu" popover>
                                        <a
                                            href="{{ route('portal.directory', 'lecturers') }}"
                                            @class(['is-active' => $courseFilter === null])
                                        >Semua mata kuliah</a>
                                        <a
                                            href="{{ route('portal.directory', ['type' => 'lecturers', 'course' => 'none']) }}"
                                            @class(['is-active' => $courseFilter === 'none'])
                                        >Belum ada mata kuliah</a>

                                        @foreach($courses->groupBy('study_program') as $prodi => $list)
                                            <details name="course-filter-prodi" @if($activeCourse && $activeCourse->study_program === $prodi) open @endif>
                                                <summary>{{ $prodi }}</summary>
                                                @foreach($list as $c)
                                                    <a
                                                        href="{{ route('portal.directory', ['type' => 'lecturers', 'course' => $c->id]) }}"
                                                        @class(['is-active' => $courseFilter === (string) $c->id])
                                                    >{{ $c->course_name }}</a>
                                                @endforeach
                                            </details>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $x)
                        <tr data-search-row @if(!$x->is_active) style="opacity:.6" @endif>
                            <td>
                                <strong>{{ $x->name }}</strong>
                                <br>
                                <small>{{ $x->contact ?? '-' }}</small>
                                @if($type === 'practitioners' && !empty($x->whatsapp))
                                    <br>
                                    <a class="link-wa" href="https://wa.me/{{ $x->whatsapp }}" target="_blank" rel="noopener noreferrer" title="Buka percakapan WhatsApp">
                                        <x-icon name="whatsapp" :size="15" /> +{{ $x->whatsapp }}
                                    </a>
                                @endif
                            </td>
                            <td>
                                @if($type === 'study_programs')
                                    {{ collect([$x->code, $x->faculty])->filter()->implode(' · ') ?: '-' }}
                                @elseif($type === 'practitioners')
                                    {{ ($x->partner_id ? ($partnerNames[$x->partner_id] ?? null) : null) ?? $x->institution ?? 'Belum terhubung ke mitra' }}
                                @else
                                    {{ $x->institution ?? $x->study_program ?? '-' }}
                                @endif
                            </td>                            <td>
                                @if($type === 'lecturers')
                                    @forelse(($courseMap[$x->id] ?? []) as $c)
                                        <div>{{ $c->course_name }} <small class="muted">({{ $c->credits }} SKS)</small></div>
                                    @empty
                                        <small class="muted">Belum ada</small>
                                    @endforelse
                                @elseif($type === 'study_programs')
                                    {{ $x->head_name ?? '-' }}
                                @else
                                    {{ $x->competencies ?? $x->industry ?? '-' }}
                                @endif
                            </td>
                            <td>
                                <span class="badge">{{ $x->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a
                                        class="btn secondary"
                                        href="{{ route('portal.directory.edit', [$type, $x->id]) }}"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="post"
                                        action="{{ route('portal.directory.toggle', [$type, $x->id]) }}"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            class="btn secondary"
                                            type="submit"
                                            onclick="return confirm('Yakin ubah status data ini?')"
                                        >
                                            {{ $x->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    @if($type === 'lecturers' && auth()->user()->role === 'super_admin')
                                        <form
                                            method="post"
                                            action="{{ route('portal.directory.destroy', [$type, $x->id]) }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                class="btn"
                                                type="submit"
                                                style="background:#fdecea;color:#b42318"
                                                aria-label="Delete dosen {{ $x->name }}"
                                                onclick="return confirm({{ Js::from('Hapus permanen dosen ' . $x->name . ' (' . ($x->contact ?? '-') . ')? Tindakan ini tidak dapat dibatalkan.') }})"
                                            >
                                                DELETE
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if($type === 'lecturers' && $items->isEmpty())
                        <tr>
                            <td colspan="5" class="muted">Tidak ada dosen untuk filter ini.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    @if($type === 'lecturers')
        <style>
            .course-filter-btn {
                display: flex; align-items: center; justify-content: space-between; gap: 8px;
                width: 210px; padding: 8px 10px; font-size: 13px; text-align: left; cursor: pointer;
                letter-spacing: normal; text-transform: none;
            }
            .course-filter-btn span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .course-filter-menu {
                position: fixed; inset: auto; margin: 0; padding: 6px; width: 300px; max-width: calc(100vw - 16px);
                overflow-y: auto; background: white; border: 1px solid #ccd8d1; border-radius: 12px;
                box-shadow: 0 12px 30px rgba(20, 60, 43, .18);
                font-size: 14px; font-weight: 400; letter-spacing: normal; text-transform: none; text-align: left; color: #1c3329;
            }
            .course-filter-menu a,
            .course-filter-menu summary {
                display: flex; align-items: center; justify-content: space-between;
                padding: 9px 10px; border-radius: 8px; color: inherit; text-decoration: none; cursor: pointer;
            }
            .course-filter-menu summary { font-weight: 700; list-style: none; }
            .course-filter-menu summary::-webkit-details-marker { display: none; }
            .course-filter-menu summary::after { content: "▾"; transition: transform .2s; }
            .course-filter-menu details[open] summary::after { transform: rotate(180deg); }
            .course-filter-menu details a { padding-left: 24px; }
            .course-filter-menu a:hover,
            .course-filter-menu summary:hover { background: #eef5f1; }
            .course-filter-menu a.is-active { background: #e98a35; font-weight: 700; }
        </style>

        <script>
            // Menu ditempel tepat di bawah tombol filter
            (function () {
                const menu = document.getElementById('course-filter');
                const button = document.querySelector('[popovertarget="course-filter"]');

                function place() {
                    if (!menu.matches(':popover-open')) return;

                    const b = button.getBoundingClientRect();
                    const left = Math.min(b.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8);

                    menu.style.left = Math.max(8, left) + 'px';
                    menu.style.top = (b.bottom + 6) + 'px';
                    menu.style.maxHeight = Math.max(160, window.innerHeight - b.bottom - 16) + 'px';
                }

                // Kata kunci pencarian tetap terbawa saat memilih mata kuliah
                menu.addEventListener('click', function (e) {
                    const link = e.target.closest('a');
                    const q = document.getElementById('table-search').value.trim();
                    if (!link) return;

                    const url = new URL(link.href);
                    if (q) url.searchParams.set('q', q); else url.searchParams.delete('q');
                    link.href = url;
                });

                menu.addEventListener('toggle', place);
                window.addEventListener('resize', place);
                window.addEventListener('scroll', function (e) {
                    if (e.target !== menu) place();
                }, true);
            })();
        </script>
    @endif

    <form class="panel form-grid" method="post" action="{{ route('portal.directory.save', $type) }}">
        @csrf

        <h2 class="wide">Tambah data</h2>

        @php
            // Kolom teks panjang tampil sebagai textarea (sama seperti halaman edit)
            $panjang = ['competencies', 'qualification', 'expertise'];
        @endphp

        @foreach($fields as $k => $l)
            {{-- Institusi praktisi mengikuti mitra yang dipilih --}}
            @continue($type === 'practitioners' && $k === 'institution')

            <label class="{{ in_array($k, $panjang, true) ? 'wide' : '' }}">
                <span>{{ $l }}</span>

                @if($k === 'partner_id' && $type === 'practitioners')
                    <select class="input" name="partner_id" required>
                        <option value="">-- Pilih Mitra --</option>
                        @foreach($partnerOptions as $po)
                            <option value="{{ $po->id }}" @selected((string) old('partner_id') === (string) $po->id)>{{ $po->name }}</option>
                        @endforeach
                    </select>
                @elseif($k === 'study_program' && $type === 'lecturers')
                    <select class="input" name="study_program" required>
                        <option value="">-- Pilih Program Studi --</option>
                        @foreach($studyPrograms as $sp)
                            <option value="{{ $sp }}" @selected(old('study_program') === $sp)>{{ $sp }}</option>
                        @endforeach
                    </select>
                @elseif(in_array($k, $panjang, true))
                    <textarea name="{{ $k }}">{{ old($k) }}</textarea>
                @else
                    <input
                        class="input"
                        name="{{ $k }}"
                        value="{{ old($k) }}"
                        @if($k === 'name' || ($k === 'whatsapp' && $type === 'practitioners'))
                            required
                        @endif
                        @if($k === 'whatsapp')
                            placeholder="Contoh: 081234567890"
                        @endif
                    >
                @endif
            </label>
        @endforeach

        @if($type === 'lecturers')
            @include('portal._lecturer-courses', ['courses' => $courses, 'selected' => []])
        @endif

        <label>
            <span>
                <input type="checkbox" name="is_active" value="1" checked style="width:auto">
                Aktif
            </span>
        </label>

        <div class="wide">
            <button class="btn primary">Simpan</button>
        </div>
    </form>
@endsection
