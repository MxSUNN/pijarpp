@extends('layouts.portal')

@section('title', 'Edit Pengguna')

@section('content')

@php
    $akunSendiri = (int) $user->id === (int) auth()->id();
@endphp

<p class="eyebrow">EDIT PENGGUNA</p>

<h1 class="title">{{ $user->name }}</h1>

<p class="muted">Ubah informasi akun. Password hanya berubah kalau kolomnya diisi.</p>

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
                <span>Password baru (kosongkan jika tidak diganti)</span>
                <input class="input" type="password" name="password" autocomplete="new-password">
            </label>

            <label>
                <span>Role</span>
                <select name="role" @disabled($akunSendiri)>
                    @foreach($roles as $r)
                        <option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ $r }}</option>
                    @endforeach
                </select>
                @if($akunSendiri)
                    <small class="muted">Role akun sendiri tidak bisa diubah.</small>
                @endif
            </label>

            <label>
                <span>Program studi</span>
                <input class="input" name="study_program" value="{{ old('study_program', $user->study_program) }}">
            </label>

            <label>
                <span>ID dosen</span>
                <input class="input" name="lecturer_id" value="{{ old('lecturer_id', $user->lecturer_id) }}">
            </label>

        </div>

        @if($user->role === 'dosen')
            <div style="margin-top:20px">
                <strong>Mata kuliah yang diampu (maksimal 4)</strong>

                @if($user->lecturer_id)
                    <input type="hidden" name="has_courses" value="1">

                    <div id="course-list" style="margin-top:10px;display:grid;gap:8px">
                        @forelse($courses as $c)
                            <label style="display:flex;gap:8px;align-items:center">
                                <input type="checkbox"
                                       name="course_ids[]"
                                       value="{{ $c->id }}"
                                       @checked(in_array($c->id, old('course_ids', $selectedCourseIds)))>
                                <span>{{ $c->course_code }} - {{ $c->course_name }} ({{ $c->credits }} SKS)</span>
                            </label>
                        @empty
                            <small class="muted">Belum ada mata kuliah untuk program studi ini.</small>
                        @endforelse
                    </div>

                    @error('course_ids')
                        <small class="error">{{ $message }}</small>
                    @enderror
                @else
                    <p class="muted">Isi kolom ID dosen lebih dulu, simpan, lalu buka halaman ini lagi untuk memilih mata kuliah.</p>
                @endif
            </div>
        @endif

        <div style="margin-top:20px;display:flex;gap:10px">
            <button class="btn primary" type="submit">Simpan perubahan</button>
            <a class="btn secondary" href="{{ route('portal.administration', 'users') }}">Batal</a>
        </div>
    </form>

</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const boxes = document.querySelectorAll('#course-list input[type="checkbox"]');
        boxes.forEach(function (box) {
            box.addEventListener('change', function () {
                const checked = document.querySelectorAll('#course-list input:checked').length;
                if (checked > 4) {
                    box.checked = false;
                    alert('Satu dosen maksimal mengampu 4 mata kuliah.');
                }
            });
        });
    });
</script>

@endsection
