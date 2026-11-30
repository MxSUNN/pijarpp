
@extends('layouts.portal')

@section('title', 'Laporan Bahan Mengajar')

@section('content')
    <p class="eyebrow">BAHAN MENGAJAR</p>

    <h1 class="title">{{ $submission->course_name }}</h1>

    @if($material?->status === 'revision_required')
        <div class="flash" style="background:#fff0e2">
            Laporan perlu direvisi.

            @if($material->review_note)
                Catatan peninjau: {{ $material->review_note }}
            @endif
        </div>
    @endif

    <form class="panel form-grid" method="post" action="{{ route('portal.materials.save', $submission->id) }}">
        @csrf
        @method('PUT')

        @foreach([
            'lesson_plan_url' => 'RPS / lesson plan',
            'presentation_url' => 'Materi presentasi',
            'assignment_url' => 'Tugas / asesmen',
            'reference_url' => 'Referensi pendukung',
        ] as $k => $l)
            <label class="wide">
                <span>{{ $l }} — URL Google Drive</span>
                <input
                    class="input"
                    type="url"
                    name="{{ $k }}"
                    value="{{ old($k, $material?->$k) }}"
                    required
                >
            </label>
        @endforeach

        <label class="wide">
            <span>Catatan</span>
            <textarea name="notes">{{ old('notes', $material?->notes) }}</textarea>
        </label>

        <div class="wide" style="display:flex;gap:10px">
            <button class="btn secondary" name="draft">Simpan Draft</button>
            <button class="btn primary" name="submit">Kirim Laporan</button>
        </div>
    </form>
@endsection
