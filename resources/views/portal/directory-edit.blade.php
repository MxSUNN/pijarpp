@extends('layouts.portal')

@section('title', 'Edit Data')

@section('content')

@php
    $judul = [
        'lecturers' => 'Dosen',
        'practitioners' => 'Praktisi',
        'partners' => 'Mitra',
        'study_programs' => 'Program Studi',
    ][$type];

    // Field yang tampil sebagai textarea (teks panjang)
    $panjang = ['competencies', 'qualification', 'expertise'];
@endphp

<p class="eyebrow">EDIT DATA {{ strtoupper($judul) }}</p>

<h1 class="title">{{ $item->name }}</h1>

<p class="muted">Ubah informasi lalu simpan. Kosongkan kolom untuk menghapus isinya.</p>

<section class="panel">

    <form method="post" action="{{ route('portal.directory.save', [$type, $item->id]) }}">
        @csrf

        <div class="form-grid">

            @foreach($fields as $field => $label)
                <label class="{{ in_array($field, $panjang, true) ? 'wide' : '' }}">
                    <span>{{ $label }}</span>

                    @if(in_array($field, $panjang, true))
                        <textarea name="{{ $field }}">{{ old($field, $item->{$field} ?? '') }}</textarea>
                    @elseif($field === 'study_program' && $type === 'lecturers')
                        <select class="input" name="study_program" required>
                            @foreach($studyPrograms as $sp)
                                <option value="{{ $sp }}" @selected(old('study_program', $item->study_program) === $sp)>{{ $sp }}</option>
                            @endforeach
                        </select>
                    @elseif($field === 'head_name' && $type === 'study_programs')
                        @php $cur = old('head_name', $item->head_name); @endphp
                        <select class="input" name="head_name">
                            <option value="">-- Belum ada --</option>
                            @if($cur && !$kaprodiOptions->contains('name', $cur))
                                <option value="{{ $cur }}" selected>{{ $cur }} (belum punya akun)</option>
                            @endif
                            @foreach($kaprodiOptions as $k)
                                <option value="{{ $k->name }}" @selected($cur === $k->name)>{{ $k->name }} ({{ $k->study_program }})</option>
                            @endforeach
                        </select>
                    @else
                        <input
                            class="input"
                            name="{{ $field }}"
                            value="{{ old($field, $item->{$field} ?? '') }}"
                            @if($field === 'whatsapp' && $type === 'practitioners')
                                required
                                placeholder="Contoh: 081234567890"
                            @endif
                        >
                    @endif
                </label>
            @endforeach

            <label class="wide" style="display:flex;align-items:center;gap:8px">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', $item->is_active))
                >
                <strong>Aktif</strong>
                <span class="muted" style="margin:0;font-weight:400">
                    (hilangkan centang untuk menonaktifkan)
                </span>
            </label>

            @if($type === 'lecturers')
                @include('portal._lecturer-courses', ['courses' => $courses, 'selected' => $selectedCourseIds])
            @endif

            {{-- Akun login dosen (password disimpan di tabel users) --}}
            @if($type === 'lecturers')
                <div class="wide" style="border-top:1px solid var(--color-line);padding-top:18px;margin-top:6px">
                    <h3 style="margin:0 0 6px">Akun login dosen</h3>

                    @if($account)
                        <p class="muted" style="margin:0 0 14px">
                            Terhubung dengan akun <strong>{{ $account->name }}</strong>
                            ({{ $account->email }}) &middot;
                            {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                        </p>

                        <label>
                            <span>Password baru (kosongkan jika tidak diganti)</span>
                            <input
                                class="input"
                                type="password"
                                name="account_password"
                                autocomplete="new-password"
                            >
                        </label>
                    @else
                        <p class="muted" style="margin:0">
                            Belum ada akun login yang terhubung dengan dosen ini.
                            Buat atau hubungkan akunnya di <strong>Pengguna &amp; Role</strong>,
                            lalu isi kolom <strong>ID dosen</strong> dengan
                            <strong>{{ $item->id }}</strong>.
                        </p>
                    @endif
                </div>
            @endif

        </div>

        <div style="margin-top:20px;display:flex;gap:10px">
            <button class="btn primary" type="submit">Simpan perubahan</button>
            <a class="btn secondary" href="{{ route('portal.directory', $type) }}">Batal</a>
        </div>
    </form>

</section>

@endsection
