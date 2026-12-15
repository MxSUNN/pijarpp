@extends('layouts.portal')

@section('title', 'Laporan Kelas')

@section('content')

        <style>
        @media print {
            .no-print,
            .sidebar,
            .topbar,
            .flash { display: none !important; }

            .shell { display: block !important; }
            .main { overflow: visible !important; }
        }
    </style>

    <p class="no-print">
        <a class="link-action" href="{{ route('portal.reports.index') }}">← Kembali ke daftar laporan</a>
    </p>

    <p class="eyebrow">{{ $item->code }}</p>
    <h1 class="title">Laporan Pelaksanaan Kelas: {{ $item->course_name }}</h1>

    <button type="button" class="btn primary no-print" onclick="window.print()">
        <x-icon name="file" /> Cetak / Simpan PDF
    </button>

    <a class="btn secondary no-print" href="{{ route('portal.reports.export.show', $item->id) }}">
        <x-icon name="download" /> Unduh Excel
    </a>

    {{-- RINGKASAN --}}
    <section class="panel">
        <div class="form-grid">
            <div>
                <small class="muted">Program studi</small>
                <p><strong>{{ $item->study_program }}</strong></p>
            </div>
            <div>
                <small class="muted">Dosen pengampu</small>
                <p><strong>{{ $item->lecturer_name }}</strong></p>
            </div>
            <div>
                <small class="muted">Periode akademik</small>
                <p><strong>{{ \App\Models\AcademicPeriod::labels()[$item->academic_period_id] ?? '—' }}</strong></p>
            </div>
            <div>
                <small class="muted">Semester mahasiswa</small>
                <p><strong>{{ $item->class_semester ? 'Semester ' . $item->class_semester : '—' }}</strong></p>
            </div>
            <div>
                <small class="muted">Praktisi</small>
                <p>
                    <strong>
                        {{ $practitioners->pluck('name')->join(', ') ?: '—' }}
                    </strong>
                </p>
            </div>
            <div>
                <small class="muted">Pertemuan terlaksana</small>
                <p><strong>{{ $held }} dari {{ $schedules->count() }}</strong></p>
            </div>
        </div>
    </section>

    {{-- PRESENSI --}}
    <section class="panel">
        <h3>Presensi Praktisi</h3>

        @forelse($schedules as $s)
            <div style="border-top:1px solid #e5e7eb; padding:8px 0;">
                <strong>{{ \App\Support\DateId::full($s->date) }}</strong>
                · {{ $s->time }} · {{ $s->location }}<br>

                @if($attendanceBySchedule->has($s->id))
                    @foreach($attendanceBySchedule[$s->id] as $a)
                        <small>
                            ✔ {{ $a->name }}
                            ({{ \Carbon\Carbon::parse($a->checked_in_at)->format('H:i') }})
                        </small><br>
                    @endforeach
                @else
                    <small class="muted">Tidak ada presensi tercatat</small>
                @endif
            </div>
        @empty
            <p class="muted">Belum ada jadwal pertemuan.</p>
        @endforelse
    </section>

    {{-- EVALUASI --}}
    @foreach(['praktisi' => 'Evaluasi Praktisi', 'dosen' => 'Evaluasi Dosen Pengampu'] as $key => $label)
        <section class="panel">
            <h3>{{ $label }}</h3>

            <p class="muted">
                Jumlah pengisi: {{ $recap[$key]['count'] }}
                @if($key === 'praktisi')
                    dari {{ $practitioners->count() }} praktisi
                @endif
            </p>

            @if($recap[$key]['count'] === 0)
                <p class="muted">Belum ada evaluasi masuk.</p>
            @else
                <p class="muted">Rata-rata skor (skala 1-5):</p>

                @foreach($recap[$key]['rows']->where('type', 'scale') as $row)
                    <div style="display:flex; justify-content:space-between; gap:12px; border-top:1px solid #f3f4f6; padding:6px 0;">
                        <span>{{ $row['question'] }}</span>
                        <strong>{{ $row['average'] ?? '—' }}</strong>
                    </div>
                @endforeach

                @foreach($recap[$key]['rows']->where('type', 'text') as $row)
                    <p style="margin-top:12px;"><strong>{{ $row['question'] }}</strong></p>

                    @forelse($row['comments'] as $c)
                        <p style="margin:4px 0;">• {{ $c }}</p>
                    @empty
                        <p class="muted">Tidak ada komentar.</p>
                    @endforelse
                @endforeach
            @endif
        </section>
    @endforeach

@endsection