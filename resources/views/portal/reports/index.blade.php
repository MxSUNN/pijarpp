@extends('layouts.portal')

@section('title', 'Laporan Pelaksanaan Kelas')

@section('content')

    <p class="eyebrow">Laporan</p>
    <h1 class="title">Laporan Pelaksanaan Kelas</h1>

    <p class="muted">
        Laporan dapat diunduh dalam format <strong>Excel</strong> agar prodi dapat melengkapi presensi atau evaluasi
        yang belum terisi sebagai rekapan, atau dicetak dalam format <strong>PDF</strong> dari halaman tiap kelas.
    </p>

    <form class="toolbar" method="get" action="{{ route('portal.reports.index') }}">
        <select name="period" onchange="this.form.submit()" aria-label="Filter periode">
            <option value="all" @selected(!$periodId)>Semua periode</option>

            @foreach($periods as $p)
                <option value="{{ $p->id }}" @selected($periodId === $p->id)>
                    {{ $p->label }}{{ $p->is_active ? ' (aktif)' : '' }}
                </option>
            @endforeach
        </select>

        <a class="btn primary" href="{{ route('portal.reports.export', ['period' => $periodId ?: 'all']) }}">
            <x-icon name="download" /> Ekspor semua ke Excel
        </a>
    </form>

    <section class="panel" style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;" data-col-filter>
            <thead>
                <tr style="text-align:left; border-bottom:1px solid #e5e7eb;">
                    <th style="padding:8px;">Kode</th>
                    <th style="padding:8px;">Mata kuliah</th>
                    <th style="padding:8px;">Periode</th>
                    <th style="padding:8px;">Dosen</th>
                    <th style="padding:8px;">Pertemuan terlaksana</th>
                    <th style="padding:8px;">Evaluasi praktisi</th>
                    <th style="padding:8px;">Evaluasi dosen</th>
                    <th style="padding:8px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $i)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:8px;">{{ $i->code }}</td>
                        <td style="padding:8px;">
                            {{ $i->course_name }}<br>
                            <small class="muted">{{ $i->study_program }}</small>
                        </td>
                        <td style="padding:8px;">
                            {{ \App\Models\AcademicPeriod::labels()[$i->academic_period_id ?? 0] ?? '—' }}
                            @if(!empty($i->class_semester))
                                <br><small class="muted">Semester {{ $i->class_semester }}</small>
                            @endif
                        </td>
                        <td style="padding:8px;">{{ $i->lecturer_name }}</td>
                        <td style="padding:8px;">
                            {{ $held[$i->id] ?? 0 }} dari {{ $meetings[$i->id] ?? 0 }}
                        </td>
                        <td style="padding:8px;">
                            {{ $practitionerEvals[$i->id] ?? 0 }} dari {{ $practitioners[$i->id] ?? 0 }}
                        </td>
                        <td style="padding:8px;">
                            {{ in_array($i->id, $dosenEvals) ? 'Sudah' : 'Belum' }}
                        </td>
                        <td style="padding:8px;">
                            <a class="link-action" href="{{ route('portal.reports.show', $i->id) }}">Lihat laporan <x-icon name="eye" :size="14" /></a>
                            <br>
                            <a class="link-action" href="{{ route('portal.reports.export.show', $i->id) }}">Unduh Excel <x-icon name="download" :size="14" /></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding:16px;" class="muted">
                            Belum ada kelas yang disetujui{{ $periodId ? ' pada periode ini' : '' }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

@endsection