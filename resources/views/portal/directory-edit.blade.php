@extends('layouts.portal')

@section('title', 'Edit Data')

@section('content')

@php
    $judul = [
        'lecturers' => 'Dosen',
        'practitioners' => 'Praktisi',
        'partners' => 'Mitra',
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
                    @else
                        <input
                            class="input"
                            name="{{ $field }}"
                            value="{{ old($field, $item->{$field} ?? '') }}"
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

        </div>

        <div style="margin-top:20px;display:flex;gap:10px">
            <button class="btn primary" type="submit">Simpan perubahan</button>
            <a class="btn secondary" href="{{ route('portal.directory', $type) }}">Batal</a>
        </div>
    </form>

</section>

@endsection
