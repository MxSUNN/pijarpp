@extends('layouts.portal')

@section('title', 'Detail Pengajuan')

@section('content')
    <p class="eyebrow">{{ $item->code }}</p>

    <h1 class="title">{{ $item->course_name }}</h1>

    <section class="panel">
        <div class="form-grid">
            @foreach([
                'program_type' => 'Program',
                'study_program' => 'Program studi',
                'course_code' => 'Kode',
                'credits' => 'SKS',
                'topic' => 'Topik',
                'practitioner_competency' => 'Kompetensi',
                'practitioner_qualification' => 'Kualifikasi',
                'decision_note' => 'Catatan keputusan',
            ] as $k => $l)
                <div>
                    <small class="muted">{{ $l }}</small>
                    <p><strong>{{ $item->$k ?: '—' }}</strong></p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- GOOGLE DRIVE LINK --}}
    <section class="panel">
        <div>
            <small class="muted">Dokumen RPS & SILABUS (Google Drive)</small>
            <p>
                @if(!empty($item->drive_link))
                    <a href="{{ $item->drive_link }}"
                target="_blank"
                rel="noopener noreferrer"
                style="
                    display: inline-block;
                    padding: 10px 18px;
                    background-color: #14532D;
                    color: #FFFFFF;
                    text-decoration: none;
                    border-radius: 8px;
                    font-weight: 600;
                    transition: background-color 0.2s ease;
                ">
    Buka Google Drive
</a>
                @else
                    <strong>Belum ada link Google Drive</strong>
                @endif
            </p>
        </div>
    </section>

    <section class="panel">
        <div class="form-grid">
            <div>
                <small class="muted">Praktisi</small>
                <p>
                    <strong>{{ $assignedPractitioner->name ?? 'Belum ditugaskan' }}</strong>
                </p>
            </div>

            <div>
                <small class="muted">Mitra</small>
                <p>
                    <strong>{{ $assignedPartner->name ?? 'Belum ditugaskan' }}</strong>
                </p>
            </div>
        </div>
    </section>

    {{-- KEPUTUSAN --}}
    @if(in_array(auth()->user()->role, ['super_admin', 'admin_pijar_suar']))
        <form class="panel form-grid" method="post" action="{{ route('portal.submissions.decide', $item->id) }}">
            @csrf
            @method('PATCH')

            <label>
                <span>Keputusan</span>
                <select name="approval_status" id="approval_status">
                    <option value="approved" @selected($item->approval_status === 'approved')>
                        Approved
                    </option>
                    <option value="revision_required" @selected($item->approval_status === 'revision_required')>
                        Revision Required
                    </option>
                </select>
            </label>

            <label class="wide">
                <span>Catatan (opsional)</span>
                <textarea name="decision_note"></textarea>
            </label>

            <button class="btn primary">Simpan keputusan</button>
        </form>
    @endif

    {{-- PENUGASAN PRAKTISI & MITRA --}}
    @if($item->approval_status === 'approved' && in_array(auth()->user()->role, ['super_admin', 'admin_pijar_suar', 'admin_kerma']))
        <section class="form-grid">
            @foreach(['practitioner' => $practitioners, 'partner' => $partners] as $kind => $options)
                @php
                    $labelKind = ['practitioner' => 'praktisi', 'partner' => 'mitra'][$kind];
                    $dipilih = $kind === 'practitioner' ? $item->practitioner_id : $item->partner_id;
                @endphp

                <form class="panel" method="post" action="{{ route('portal.submissions.assign', $item->id) }}">
                    @csrf
                    @method('PATCH')

                    <h3>Penugasan {{ $labelKind }}</h3>

                    <input type="hidden" name="kind" value="{{ $kind }}">

                    <select name="assignee_id">
                        @foreach($options as $o)
                            <option value="{{ $o->id }}" @selected((int) $dipilih === (int) $o->id)>
                                {{ $o->name }}
                            </option>
                        @endforeach
                    </select>

                    <button class="btn orange" style="margin-top:12px">Tetapkan</button>
                </form>
            @endforeach
        </section>
    @endif
@endsection
