
@extends('layouts.portal')

@section('title', 'Detail Pengajuan')

@section('content')

    @php
        $status = strtolower(trim((string) $item->approval_status));
        $isApproved = $status === 'approved';
        $isRevision = $status === 'revision_required';
        $role = auth()->user()->role;
    @endphp

    <p class="eyebrow">{{ $item->code }}</p>

    <h1 class="title">{{ $item->course_name }}</h1>

    {{-- DETAIL PENGAJUAN --}}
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

    {{-- INFORMASI PRAKTISI DAN MITRA --}}
    <div id="practitioner-partner-info" @if($isRevision) hidden @endif>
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
    </div>

    {{-- KEPUTUSAN --}}
    @if(in_array($role, ['super_admin', 'admin_pijar_suar']))
        <form class="panel form-grid"
              method="post"
              action="{{ route('portal.submissions.decide', $item->id) }}">
            @csrf
            @method('PATCH')

            <label>
                <span>Keputusan</span>

                <select name="approval_status" id="approval_status">
                    <option value="approved"
                        @selected(old('approval_status', $status) === 'approved')>
                        Approved
                    </option>

                    <option value="revision_required"
                        @selected(old('approval_status', $status) === 'revision_required')>
                        Revision Required
                    </option>
                </select>

                @error('approval_status')
                    <small class="muted">{{ $message }}</small>
                @enderror
            </label>

            <label class="wide">
                <span>Catatan (wajib jika Revision Required)</span>

                <textarea name="decision_note">{{ old('decision_note', $item->decision_note) }}</textarea>

                @error('decision_note')
                    <small class="muted">{{ $message }}</small>
                @enderror
            </label>

            <button class="btn primary">Simpan keputusan</button>
        </form>
    @endif

    {{-- PENUGASAN PRAKTISI DAN MITRA --}}
    @if(in_array($role, ['super_admin', 'admin_pijar_suar', 'admin_kerma']))

        <section class="form-grid"
                 id="practitioner-partner-assignment"
                 @if($isRevision) hidden @endif>

            {{-- PENUGASAN PRAKTISI --}}
            @if(
                !$isRevision
                && (
                    $isApproved
                    || $role === 'super_admin'
                )
            )
                <form class="panel"
                      method="post"
                      action="{{ route('portal.submissions.assign', $item->id) }}">
                    @csrf
                    @method('PATCH')

                    <h3>Penugasan Praktisi</h3>

                    <input type="hidden" name="kind" value="practitioner">

                    <select name="assignee_id" required>
                        @foreach($practitioners as $o)
                            <option value="{{ $o->id }}"
                                @selected((int) $item->practitioner_id === (int) $o->id)>
                                {{ $o->name }}
                            </option>
                        @endforeach
                    </select>

                    <button class="btn orange" style="margin-top:12px">
                        Tetapkan Praktisi
                    </button>
                </form>
            @endif

            {{-- PENUGASAN MITRA --}}
            @if($isApproved)
                <form class="panel"
                      method="post"
                      action="{{ route('portal.submissions.assign', $item->id) }}">
                    @csrf
                    @method('PATCH')

                    <h3>Penugasan Mitra</h3>

                    <input type="hidden" name="kind" value="partner">

                    <select name="assignee_id" required>
                        @foreach($partners as $o)
                            <option value="{{ $o->id }}"
                                @selected((int) $item->partner_id === (int) $o->id)>
                                {{ $o->name }}
                            </option>
                        @endforeach
                    </select>

                    <button class="btn orange" style="margin-top:12px">
                        Tetapkan Mitra
                    </button>
                </form>
            @endif

        </section>
    @endif

    {{-- SEMBUNYIKAN LANGSUNG SAAT REVISION REQUIRED DIPILIH --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const decisionSelect = document.getElementById('approval_status');
            const practitionerInfo = document.getElementById('practitioner-partner-info');
            const assignmentSection = document.getElementById('practitioner-partner-assignment');

            function updateVisibility() {
                if (!decisionSelect) return;

                const isRevision = decisionSelect.value === 'revision_required';

                if (practitionerInfo) {
                    practitionerInfo.hidden = isRevision;
                }

                if (assignmentSection) {
                    assignmentSection.hidden = isRevision;
                }
            }

            if (decisionSelect) {
                decisionSelect.addEventListener('change', updateVisibility);
                updateVisibility();
            }
        });
    </script>

@endsection
