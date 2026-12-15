<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Evaluasi Praktisi</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f3f4f6; margin: 0; padding: 16px; color: #111827; }
        .card { max-width: 560px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        h1 { font-size: 1.25rem; margin: 0 0 4px; }
        .muted { color: #6b7280; font-size: .9rem; }
        .q { border-top: 1px solid #e5e7eb; padding: 14px 0; }
        .scale { display: flex; gap: 8px; margin-top: 8px; }
        .scale label { flex: 1; text-align: center; border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 0; cursor: pointer; }
        .scale input { display: block; margin: 0 auto 4px; }
        textarea { width: 100%; box-sizing: border-box; min-height: 90px; margin-top: 8px; border: 1px solid #d1d5db; border-radius: 8px; padding: 8px; font: inherit; }
        .btn { background: #14532D; color: #fff; border: 0; border-radius: 8px; padding: 12px 18px; font-weight: 600; cursor: pointer; width: 100%; margin-top: 8px; }
        .alert { padding: 10px 12px; border-radius: 8px; margin: 12px 0; }
        .alert-ok { background: #dcfce7; color: #14532D; }
        .alert-err { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
<div class="card">
    <h1>Evaluasi Praktisi</h1>
    <p class="muted">
        {{ $link->course_name }} ({{ $link->code }})<br>
        Praktisi: <strong>{{ $link->practitioner_name }}</strong>
    </p>

    @if(session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-err">{{ $errors->first() }}</div>
    @endif

    @if($isDone)
        <p>Evaluasi untuk kelas ini sudah Anda kirim. Terima kasih.</p>

    @elseif(! $isOpen)
        <p class="muted">
            Evaluasi belum dibuka. Formulir ini dapat diisi mulai hari pertemuan terakhir kelas.
        </p>

    @else
        <p class="muted">Skala: 1 = Sangat kurang, 5 = Sangat baik.</p>

        <form method="post" action="{{ route('evaluation.store', $token) }}">
            @csrf

            @foreach($questions as $q)
                <div class="q">
                    <div>{{ $loop->iteration }}. {{ $q->question }}</div>

                    @if($q->type === 'scale')
                        <div class="scale">
                            @foreach(range(1, 5) as $n)
                                <label>
                                    <input type="radio"
                                           name="answers[{{ $q->id }}]"
                                           value="{{ $n }}"
                                           @checked((string) old('answers.' . $q->id) === (string) $n)>
                                    {{ $n }}
                                </label>
                            @endforeach
                        </div>
                    @else
                        <textarea name="answers[{{ $q->id }}]">{{ old('answers.' . $q->id) }}</textarea>
                    @endif
                </div>
            @endforeach

            <button class="btn">Kirim Evaluasi</button>
        </form>
    @endif
</div>
</body>
</html>