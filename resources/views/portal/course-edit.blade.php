@extends('layouts.portal')

@section('title', 'Edit Mata Kuliah')

@section('content')
    <p class="eyebrow">EDIT DATA MATA KULIAH</p>

    <h1 class="title">{{ $course->course_name }}</h1>

    <p class="muted">
        Ubah informasi lalu simpan.
        @if($lecturerCount > 0)
            Mata kuliah ini diampu {{ $lecturerCount }} dosen, jadi program studinya tidak dapat dipindah.
        @endif
    </p>

    <section class="panel">
        <form method="post" action="{{ route('portal.courses.update', $course->id) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <label>
                    <span>Program studi</span>
                    <select class="input" name="study_program" required>
                        @foreach($studyPrograms as $sp)
                            <option value="{{ $sp }}" @selected(old('study_program', $course->study_program) === $sp)>{{ $sp }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span>Kode mata kuliah</span>
                    <input class="input" name="course_code" value="{{ old('course_code', $course->course_code) }}" maxlength="50" required>
                </label>

                <label>
                    <span>Nama mata kuliah</span>
                    <input class="input" name="course_name" value="{{ old('course_name', $course->course_name) }}" maxlength="255" required>
                </label>

                <label>
                    <span>SKS</span>
                    <input class="input" type="number" name="credits" value="{{ old('credits', $course->credits) }}" min="1" max="10" required>
                </label>
            </div>

            <div style="margin-top:20px;display:flex;gap:10px">
                <button class="btn primary" type="submit">Simpan perubahan</button>
                <a class="btn secondary" href="{{ route('portal.courses.index', ['prodi' => $course->study_program]) }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
