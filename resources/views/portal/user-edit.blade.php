@extends('layouts.portal')

@section('title', 'Edit Pengguna')

@section('content')

@php
    $akunSendiri = (int) $user->id === (int) auth()->id();
@endphp

<p class="eyebrow">EDIT PENGGUNA</p>

<h1 class="title">{{ $user->name }}</h1>

<p class="muted">Ubah informasi akun. Kata sandi hanya berubah apabila kolomnya diisi.</p>

<section class="panel">

    <form method="post" action="{{ route('portal.administration.update', ['users', $user->id]) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">

            <label>
                <span>Nama</span>
                <input class="input" name="name" value="{{ old('name', $user->name) }}">
            </label>

            <label>
                <span>Email</span>
                <input class="input" name="email" value="{{ old('email', $user->email) }}">
            </label>

            <label>
                <span>Kata sandi baru (kosongkan apabila tidak diganti)</span>
                <input class="input" type="password" name="password" autocomplete="new-password">
            </label>

            <label>
                <span>Role</span>
                <select name="role" id="edit-role" @disabled($akunSendiri)>
                    @foreach($roles as $r)
                        <option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ $r }}</option>
                    @endforeach
                </select>
                @if($akunSendiri)
                    <small class="muted">Role akun sendiri tidak dapat diubah.</small>
                @endif
            </label>

            <label id="field-prodi">
                <span>Program studi</span>
                <select class="input" name="study_program">
                    <option value="">-- Pilih Program Studi --</option>
                    @foreach($studyPrograms as $sp)
                        <option value="{{ $sp }}" @selected(old('study_program', $user->study_program) === $sp)>{{ $sp }}</option>
                    @endforeach
                </select>
                <small class="muted">Wajib untuk Kaprodi dan Dosen.</small>
            </label>

            <label id="field-lecturer">
                <span>ID dosen</span>
                <input class="input" name="lecturer_id" value="{{ old('lecturer_id', $user->lecturer_id) }}">
                <small class="muted">Terisi otomatis untuk akun dosen baru.</small>
            </label>

        </div>

        @if($user->role === 'dosen')
            @if($user->lecturer_id)
                <div style="margin-top:20px">
                    @include('portal._lecturer-courses', [
                        'courses'  => $courses,
                        'selected' => $selectedCourseIds,
                    ])
                </div>
            @else
                <p class="muted" style="margin-top:20px">
                    Isi kolom ID dosen terlebih dahulu, simpan, kemudian buka halaman ini kembali untuk memilih mata kuliah.
                </p>
            @endif
        @endif

        <div style="margin-top:20px;display:flex;gap:10px">
            <button class="btn primary" type="submit">Simpan perubahan</button>
            <a class="btn secondary" href="{{ route('portal.administration', 'users') }}">Batal</a>
        </div>
    </form>

</section>

<script>
    // Program studi dan ID dosen hanya relevan untuk role tertentu
    (function () {
        const role = document.getElementById('edit-role');
        const prodi = document.getElementById('field-prodi');
        const lecturer = document.getElementById('field-lecturer');

        function toggle(el, show) {
            el.style.display = show ? '' : 'none';
            el.querySelectorAll('input, select').forEach(function (i) { i.disabled = !show; });
        }

        function sync() {
            const r = role.value;
            toggle(prodi, r === 'kaprodi' || r === 'dosen');
            toggle(lecturer, r === 'dosen');
        }

        role.addEventListener('change', sync);
        sync();
    })();
</script>

@endsection
