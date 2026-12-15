@extends('layouts.portal')

@section('title', 'Data Mata Kuliah')

@section('content')
    <p class="eyebrow">DATA REFERENSI</p>

    <h1 class="title">Data Mata Kuliah</h1>

    <section class="panel">
        @include('portal.partials.table-search', [
            'placeholder' => 'Cari kode, nama mata kuliah, atau program studi...',
        ])

        <form method="get" action="{{ route('portal.courses.index') }}" style="margin:12px 0">
            <label style="display:inline-flex;align-items:center;gap:8px">
                <span>Program studi</span>
                <select class="input" name="prodi" onchange="this.form.submit()" style="width:auto">
                    <option value="">Semua program studi</option>
                    @foreach($studyPrograms as $sp)
                        <option value="{{ $sp }}" @selected($prodiFilter === $sp)>{{ $sp }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        <div style="overflow:auto">
            <table data-col-filter>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Mata kuliah</th>
                        <th>Program studi</th>
                        <th>SKS</th>
                        <th>Dosen pengampu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $c)
                        <tr data-search-row>
                            <td>{{ $c->course_code }}</td>
                            <td><strong>{{ $c->course_name }}</strong></td>
                            <td>{{ $c->study_program }}</td>
                            <td>{{ $c->credits }}</td>
                            <td>{{ $lecturerCount[$c->id] ?? 0 }}</td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a class="btn secondary" href="{{ route('portal.courses.edit', $c->id) }}">Edit</a>

                                    <form method="post" action="{{ route('portal.courses.destroy', $c->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            class="btn"
                                            type="submit"
                                            style="background:#fdecea;color:#b42318"
                                            onclick="return confirm({{ Js::from('Hapus mata kuliah ' . $c->course_name . ' (' . $c->course_code . ')? Tindakan ini tidak dapat dibatalkan.') }})"
                                        >Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted">Belum ada mata kuliah{{ $prodiFilter ? ' untuk program studi ini' : '' }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <form class="panel form-grid" method="post" action="{{ route('portal.courses.store') }}">
        @csrf

        <h2 class="wide">Tambah mata kuliah</h2>

        <label>
            <span>Program studi</span>
            <select class="input" name="study_program" required>
                <option value="">-- Pilih Program Studi --</option>
                @foreach($studyPrograms as $sp)
                    <option value="{{ $sp }}" @selected(old('study_program', $prodiFilter) === $sp)>{{ $sp }}</option>
                @endforeach
            </select>
        </label>

        <label>
            <span>Kode mata kuliah</span>
            <input class="input" name="course_code" value="{{ old('course_code') }}" maxlength="50" required>
        </label>

        <label>
            <span>Nama mata kuliah</span>
            <input class="input" name="course_name" value="{{ old('course_name') }}" maxlength="255" required>
        </label>

        <label>
            <span>SKS</span>
            <input class="input" type="number" name="credits" value="{{ old('credits') }}" min="1" max="10" required>
        </label>

        <div class="wide">
            <button class="btn primary" type="submit">Simpan</button>
        </div>
    </form>
@endsection
