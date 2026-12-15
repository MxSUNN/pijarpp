@extends('layouts.portal')

@section('title', 'Evaluasi Pembelajaran')

@section('content')

    <p class="eyebrow">{{ $item->code }}</p>
    <h1 class="title">Evaluasi Pembelajaran: {{ $item->course_name }}</h1>

    <p>
        <a href="{{ route('portal.submissions.show', $item->id) }}">← Kembali ke detail pengajuan</a>
    </p>

    <section class="panel">
        @if($isDone)
            <p><strong>Evaluasi Anda untuk kelas ini sudah terkirim. Terima kasih.</strong></p>

        @elseif(! $isOpen)
            <p class="muted">
                Evaluasi belum dibuka. Formulir ini dapat diisi mulai hari pertemuan terakhir kelas.
            </p>

            

        @else
            <p class="muted">Skala: 1 = Sangat kurang, 5 = Sangat baik.</p>

        

            <form method="post" action="{{ route('portal.submissions.evaluation.store', $item->id) }}">
                @csrf

                @foreach($questions as $q)
                    <div style="border-top:1px solid #e5e7eb; padding:14px 0;">
                        <div>{{ $loop->iteration }}. {{ $q->question }}</div>

                        @if($q->type === 'scale')
                            <div style="display:flex; gap:16px; margin-top:8px;">
                                @foreach(range(1, 5) as $n)
                                    <label style="display:flex; align-items:center; gap:4px;">
                                        <input type="radio"
                                               name="answers[{{ $q->id }}]"
                                               value="{{ $n }}"
                                               @checked((string) old('answers.' . $q->id) === (string) $n)>
                                        {{ $n }}
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <textarea name="answers[{{ $q->id }}]"
                                      style="width:100%; min-height:90px; margin-top:8px;">{{ old('answers.' . $q->id) }}</textarea>
                        @endif
                    </div>
                @endforeach

                <button class="btn primary">Kirim Evaluasi</button>
            </form>
        @endif
    </section>

@endsection