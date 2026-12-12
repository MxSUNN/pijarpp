<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Presensi Praktisi</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f3f4f6; margin: 0; padding: 16px; color: #111827; }
        .card { max-width: 560px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        h1 { font-size: 1.25rem; margin: 0 0 4px; }
        .muted { color: #6b7280; font-size: .9rem; }
        .row { border-top: 1px solid #e5e7eb; padding: 12px 0; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .btn { background: #14532D; color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-weight: 600; cursor: pointer; }
        .btn[disabled] { background: #d1d5db; color: #6b7280; cursor: not-allowed; }
        .ok { color: #14532D; font-weight: 600; }
        .alert { padding: 10px 12px; border-radius: 8px; margin: 12px 0; }
        .alert-ok { background: #dcfce7; color: #14532D; }
        .alert-err { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
<div class="card">
    <h1>Presensi Praktisi</h1>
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

    @forelse($schedules as $s)
        @php
            $date = \Carbon\Carbon::parse($s->date)->toDateString();
            $done = isset($attended[$s->id]);
        @endphp

        <div class="row">
            <div>
                <strong>{{ \Carbon\Carbon::parse($s->date)->format('d/m/Y') }}</strong><br>
                <span class="muted">{{ $s->time }} · {{ $s->location }}</span>
            </div>

            @if($done)
                <span class="ok">✔ Hadir</span>
            @elseif($date === $today)
                <form method="post" action="{{ route('attendance.store', [$token, $s->id]) }}">
                    @csrf
                    <button class="btn">Hadir</button>
                </form>
            @elseif($date < $today)
                <span class="muted">Tidak tercatat</span>
            @else
                <button class="btn" disabled>Belum dimulai</button>
            @endif
        </div>
    @empty
        <p class="muted">Belum ada jadwal pertemuan untuk kelas ini.</p>
    @endforelse
</div>
</body>
</html>