@extends('layouts.portal')

@section('title', 'Jadwal Perkuliahan')

@section('content')
    @php
        $rangeText = [
            'semua'       => 'akan datang',
            'minggu-ini'  => 'minggu ini',
            'minggu-depan' => 'minggu depan',
            'bulan-depan' => 'bulan depan',
        ][$range];
        $day = fn ($d) => \Carbon\Carbon::parse($d)->locale('id');
    @endphp

    <p class="eyebrow">JADWAL</p>

    <h1 class="title">Jadwal Perkuliahan</h1>

    <p class="muted" style="margin-top:-8px">
        Jadwal pertemuan praktisi dari pengajuan yang sudah disetujui super admin.
    </p>

    <form method="get" class="toolbar" style="margin:0 0 12px">
        @if($range !== 'semua')
            <input type="hidden" name="rentang" value="{{ $range }}">
        @endif

        <select name="period" onchange="this.form.submit()" aria-label="Filter periode">
            <option value="all" @selected(!$periodId)>Semua periode</option>

            @foreach($periodOptions as $p)
                <option value="{{ $p->id }}" @selected($periodId === $p->id)>
                    {{ $p->label }}{{ $p->is_active ? ' (aktif)' : '' }}
                </option>
            @endforeach
        </select>
    </form>

    <div class="agenda-head">
        <div>
            <h2>Agenda mendatang</h2>
            <p class="muted">
                {{ $upcoming->count() }} kelas terjadwal {{ $rangeText }}
                @if($period && $period[0] !== $period[1])
                    · {{ $day($period[0])->translatedFormat('d M') }} – {{ $day($period[1])->translatedFormat('d M Y') }}
                @elseif($period)
                    · {{ $day($period[0])->translatedFormat('l, d M Y') }}
                @endif
            </p>
        </div>

        <nav class="agenda-tabs" aria-label="Pilih rentang tanggal">
            @foreach($ranges as $key => $label)
                <a href="{{ route('portal.schedules', array_filter(['rentang' => $key === 'semua' ? null : $key, 'period' => $periodId])) }}"
                   @class(['active' => $range === $key])
                   @if($range === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    @foreach(['upcoming' => $upcoming, 'past' => $past] as $group => $list)
        @continue($group === 'past' && $list->isEmpty())

        @if($group === 'past')
            <h2 class="agenda-past-title">Sudah lewat</h2>
        @endif

        <div @class(['agenda-list', 'agenda-past' => $group === 'past'])>
            @forelse($list as $x)
                @php $d = $day($x->date); @endphp

                <article class="agenda-card">
                    <div class="agenda-date">
                        <span class="agenda-day">{{ $d->format('d') }}</span>
                        <span class="agenda-month">{{ mb_strtoupper($d->translatedFormat('M')) }} · {{ $d->format('Y') }}</span>
                        <strong class="agenda-weekday">{{ $d->translatedFormat('l') }}</strong>
                        <span class="agenda-pill"><i></i>{{ $x->program_type }}</span>
                    </div>

                    <div class="agenda-body">
                        <h3>
                            {{ $x->course_name }}
                            @if($x->days_left >= 0 && $x->days_left <= 3)
                                <span class="agenda-tag" title="{{ $x->days_left === 0 ? 'Hari ini' : $x->days_left . ' hari lagi' }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 1 1 12 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/></svg>
                                    {{ $x->days_left === 0 ? 'HARI INI' : 'TERDEKAT' }}
                                </span>
                            @endif
                        </h3>

                        @if($x->title)
                            <p class="agenda-subtitle">{{ $x->title }}</p>
                        @endif

                        <dl>
                            <div>
                                <dt>
                                    <span class="agenda-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/></svg></span>
                                    PROGRAM &amp; RUANG
                                </dt>
                                <dd>{{ $x->study_program }} · {{ $x->location }}</dd>
                            </div>
                            <div>
                                <dt>
                                    <span class="agenda-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></span>
                                    PENGAJAR
                                </dt>
                                <dd>
                                    {{ $x->lecturer_name ?? '-' }}
                                    · Praktisi: {{ $x->practitioner_names ? implode(', ', $x->practitioner_names) : 'belum ditugaskan' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="agenda-time">
                        <small>WAKTU KELAS</small>
                        <span class="agenda-clock">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            {{ $x->time }}
                        </span>
                        @if($x->duration)
                            <span class="muted">Durasi {{ $x->duration }} menit</span>
                        @endif

                        @if($x->can_open)
                            <a class="agenda-go"
                               href="{{ route('portal.submissions.show', $x->submission_id) }}"
                               title="Buka pengajuan {{ $x->submission_code }}"
                               aria-label="Buka pengajuan {{ $x->submission_code }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 7l5 5-5 5"/></svg>
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="panel agenda-empty">
                    @if($range === 'semua')
                        Belum ada jadwal yang akan datang. Jadwal muncul setelah pengajuan disetujui
                        dan pertemuannya disimpan di halaman detail pengajuan.
                    @else
                        Tidak ada kelas {{ $rangeText }}.
                        <a href="{{ route('portal.schedules') }}">Lihat semua jadwal</a>
                    @endif
                </div>
            @endforelse
        </div>
    @endforeach

    <style>
        .agenda-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; margin: 30px 0 18px; flex-wrap: wrap; }
        .agenda-head h2 { margin: 0 0 4px; font-size: 26px; color: #183f2e; }
        .agenda-head p { margin: 0; }
        .agenda-tabs { display: flex; gap: 4px; padding: 6px; background: #fff; border: 1px solid #dfe7e2; border-radius: 16px; box-shadow: 0 6px 18px rgba(20, 60, 43, .06); }
        .agenda-tabs a { padding: 10px 18px; border-radius: 11px; color: #4b5d55; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .agenda-tabs a:hover { color: #183f2e; background: #f3f7f5; }
        .agenda-tabs a.active { background: #e3eee8; color: #183f2e; }

        .agenda-list { display: grid; gap: 18px; }
        .agenda-card {
            display: grid; grid-template-columns: 220px 1fr 250px; overflow: hidden;
            background: #fafcfb; border: 1px solid #dfe7e2; border-top: 5px solid #1f4d3a; border-radius: 26px;
            box-shadow: 0 14px 34px rgba(20, 60, 43, .08);
        }

        .agenda-date {
            position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 8px; padding: 34px 16px; background: #1b4433; color: #fff; text-align: center;
        }
        .agenda-date::before, .agenda-date::after { content: ""; position: absolute; border-radius: 50%; border: 22px solid rgba(255, 255, 255, .05); }
        .agenda-date::before { width: 170px; height: 170px; top: -90px; right: -70px; }
        .agenda-date::after { width: 150px; height: 150px; bottom: -90px; left: -70px; border-width: 1px; border-color: rgba(255, 255, 255, .12); }
        .agenda-day { display: grid; place-items: center; width: 86px; height: 86px; border-radius: 18px; background: #f2d99b; color: #183f2e; font-size: 34px; font-weight: 700; }
        .agenda-month { margin-top: 10px; font-size: 13px; font-weight: 600; letter-spacing: .14em; color: #d7e4dc; }
        .agenda-weekday { font-size: 19px; }
        .agenda-pill { display: inline-flex; align-items: center; gap: 8px; margin-top: 18px; padding: 7px 14px; border-radius: 999px; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .15); font-size: 12px; font-weight: 600; letter-spacing: .1em; }
        .agenda-pill i { width: 7px; height: 7px; border-radius: 50%; background: #f2d99b; }

        .agenda-body { padding: 36px 40px; background: #fff; }
        .agenda-body h3 { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; margin: 0; font-size: 24px; color: #183f2e; }
        .agenda-tag svg { width: 14px; height: 14px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .agenda-tag { display: inline-flex; align-items: center; gap: 6px; padding: 5px 13px; border-radius: 999px; background: #fdf3d8; border: 1px solid #f0dca6; color: #8a6514; font-size: 12px; font-weight: 600; letter-spacing: .08em; }
        .agenda-subtitle { margin: 12px 0 0; font-size: 17px; font-weight: 600; color: #2e4a3d; }
        .agenda-body dl { display: grid; gap: 16px; margin: 26px 0 0; }
        .agenda-body dl > div { display: grid; grid-template-columns: 210px 1fr; align-items: center; gap: 12px; }
        .agenda-body dt { display: flex; align-items: center; gap: 16px; font-size: 12px; font-weight: 600; letter-spacing: .08em; color: #8a9a92; }
        .agenda-body dd { margin: 0; color: #4b5d55; font-size: 16px; }
        .agenda-icon { display: grid; place-items: center; flex: none; width: 42px; height: 42px; border-radius: 12px; background: #eef4f0; }
        .agenda-icon svg, .agenda-clock svg { width: 21px; height: 21px; fill: none; stroke: #1f4d3a; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

        .agenda-time { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; padding: 30px 20px 90px; border-left: 1px solid #e6ece8; text-align: center; }
        .agenda-time small { font-size: 12px; font-weight: 600; letter-spacing: .1em; color: #8a9a92; }
        .agenda-clock { display: inline-flex; align-items: center; gap: 12px; padding: 15px 22px; border-radius: 16px; background: #e3eee8; color: #183f2e; font-size: 18px; font-weight: 700; }
        .agenda-go { position: absolute; bottom: 26px; display: grid; place-items: center; width: 58px; height: 58px; border-radius: 50%; background: #1f5a42; box-shadow: 0 10px 20px rgba(20, 60, 43, .25); transition: transform .15s; }
        .agenda-go:hover { transform: translateX(3px); }
        .agenda-go svg { width: 22px; height: 22px; fill: none; stroke: #fff; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }

        .agenda-past-title { margin: 36px 0 14px; color: #183f2e; }
        .agenda-past .agenda-card { opacity: .65; }
        .agenda-empty { color: #6b7d75; }

        @media (max-width: 1100px) {
            .agenda-card { grid-template-columns: 170px 1fr; }
            .agenda-time { grid-column: 1 / -1; flex-direction: row; flex-wrap: wrap; padding: 18px; border-left: 0; border-top: 1px solid #e6ece8; }
            .agenda-go { position: static; }
            .agenda-body dl > div { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .agenda-card { grid-template-columns: 1fr; }
            .agenda-body { padding: 24px; }
            .agenda-tabs { width: 100%; overflow-x: auto; }
        }
    </style>
@endsection
