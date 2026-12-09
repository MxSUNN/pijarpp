@extends('layouts.portal')

@section('title', 'Data ' . ucfirst($type))

@section('content')
    <p class="eyebrow">DATA REFERENSI</p>

    <h1 class="title">Data {{ ucfirst($type) }}</h1>

    <section class="panel">
        <div style="overflow:auto">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Institusi / Prodi</th>
                        <th>{{ $type === 'lecturers' ? 'Mata kuliah' : 'Kompetensi / Industri' }}</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $x)
                        <tr @if(!$x->is_active) style="opacity:.6" @endif>
                            <td>
                                <strong>{{ $x->name }}</strong>
                                <br>
                                <small>{{ $x->contact ?? '-' }}</small>
                            </td>
                            <td>{{ $x->institution ?? $x->study_program ?? '-' }}</td>
                            <td>
                                @if($type === 'lecturers')
                                    @forelse(($courseMap[$x->id] ?? []) as $c)
                                        <div>{{ $c->course_name }} <small class="muted">({{ $c->credits }} SKS)</small></div>
                                    @empty
                                        <small class="muted">Belum ada</small>
                                    @endforelse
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
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <form class="panel form-grid" method="post" action="{{ route('portal.directory.save', $type) }}">
        @csrf

        <h2 class="wide">Tambah data</h2>

        @php
            // Kolom teks panjang tampil sebagai textarea (sama seperti halaman edit)
            $panjang = ['competencies', 'qualification', 'expertise'];
        @endphp

        @foreach($fields as $k => $l)
            <label class="{{ in_array($k, $panjang, true) ? 'wide' : '' }}">
                <span>{{ $l }}</span>

                @if($k === 'study_program' && $type === 'lecturers')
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
                        @if($k === 'name')
                            required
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
