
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

    {{-- PROGRESS PENGAJUAN (semua role) --}}
    @include('portal.partials.progress-stepper', ['progress' => $progress])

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

            <div>
                <small class="muted">Periode akademik</small>
                <p><strong>{{ \App\Models\AcademicPeriod::labels()[$item->academic_period_id] ?? '—' }}</strong></p>
            </div>

            <div>
                <small class="muted">Semester mahasiswa</small>
                <p><strong>{{ $item->class_semester ? 'Semester ' . $item->class_semester : '—' }}</strong></p>
            </div>

            <div>
                <small class="muted">Perkiraan jadwal</small>
                <p>
                    <strong>
                        @if($item->estimated_schedule)
                            {{ \App\Support\DateId::range($item->estimated_schedule, $item->estimated_schedule_end) }}
                        @else
                            —
                        @endif
                    </strong>
                </p>
            </div>
        </div>
    </section>

    {{-- GOOGLE DRIVE LINK --}}
    <section class="panel">
        <div>
            <small class="muted">Dokumen RPS & SILABUS (Google Drive)</small>
            <p>
                @if(!empty($item->drive_link))
                    <a class="btn primary"
                       href="{{ $item->drive_link }}"
                       target="_blank"
                       rel="noopener noreferrer">
                        <x-icon name="external" /> Buka Google Drive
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

                    @forelse($assignedPractitioners as $p)
                        <div style="margin:10px 0;">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <strong>{{ $p->name }}</strong>
                                @if(!empty($p->institution))
                                    <small class="muted">({{ $p->institution }})</small>
                                @endif

                                @if(in_array($p->link_id, $evaluatedLinks))
                                    <span class="chip chip--done"><x-icon name="check" :size="13" /> Evaluasi sudah diisi</span>
                                @else
                                    <span class="chip chip--wait"><x-icon name="clock" :size="13" /> Evaluasi belum diisi</span>
                                @endif

                                @if(in_array($role, ['super_admin', 'admin_pijar_suar', 'admin_kerma']))
                                    <form method="post"
                                          action="{{ route('portal.submissions.practitioners.destroy', [$item->id, $p->link_id]) }}"
                                          onsubmit="return confirm('Hapus praktisi ini dari pengajuan?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn" style="padding:2px 8px">Hapus</button>
                                    </form>
                                @endif
                            </div>

                            <div style="margin-top:2px;">
                                @if(!empty($p->whatsapp))
                                    <a class="link-wa"
                                       href="https://wa.me/{{ $p->whatsapp }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       title="Buka percakapan WhatsApp dengan {{ $p->name }}">
                                        <x-icon name="whatsapp" :size="15" /> Hubungi +{{ $p->whatsapp }}
                                    </a>
                                @else
                                    <small class="muted">Nomor WhatsApp belum diisi</small>
                                @endif
                            </div>

                            @if(in_array($role, ['super_admin', 'admin_pijar_suar', 'admin_kerma', 'dosen']))
                                <div style="margin-top:4px;">
                                    <small class="muted">Link presensi</small>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <input type="text" readonly
                                               id="link-{{ $p->link_id }}"
                                               value="{{ route('attendance.show', $p->token) }}"
                                               style="flex:1; min-width:0; font-size:.85rem;">
                                        <button type="button" class="btn" style="padding:2px 8px"
                                                onclick="copyLink('link-{{ $p->link_id }}', this)">Salin</button>
                                    </div>
                                </div>

                                <div style="margin-top:4px;">
                                    <small class="muted">Link evaluasi</small>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <input type="text" readonly
                                               id="elink-{{ $p->link_id }}"
                                               value="{{ route('evaluation.show', $p->token) }}"
                                               style="flex:1; min-width:0; font-size:.85rem;">
                                        <button type="button" class="btn" style="padding:2px 8px"
                                                onclick="copyLink('elink-{{ $p->link_id }}', this)">Salin</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p><strong>Belum ditugaskan</strong></p>
                    @endforelse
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


    {{-- PRESENSI PRAKTISI PER PERTEMUAN (tanpa perlu membuka link presensi) --}}
    @if($assignedPractitioners->isNotEmpty())
        <section class="panel">
            <h3 style="margin-top:0">Presensi Praktisi</h3>

            @if($meetingSchedules->isEmpty())
                <p class="muted">Jadwal pertemuan belum disusun, sehingga presensi belum dapat ditampilkan.</p>
            @else
                @php
                    $hariIni = now()->toDateString();
                    $hadirTotal = 0;
                    $totalSlot = $meetingSchedules->count() * $assignedPractitioners->count();

                    foreach ($meetingSchedules as $ms) {
                        foreach ($assignedPractitioners as $ap) {
                            if (isset($attendanceMap[$ms->id . '-' . $ap->link_id])) { $hadirTotal++; }
                        }
                    }
                @endphp

                <p class="muted" style="margin-top:0">
                    {{ $hadirTotal }} dari {{ $totalSlot }} presensi sudah tercatat.
                </p>

                <div style="overflow:auto">
                    <table class="att-matrix">
                        <thead>
                            <tr>
                                <th>Praktisi</th>
                                @foreach($meetingSchedules as $i => $ms)
                                    <th>
                                        Pertemuan {{ $i + 1 }}
                                        <br><small class="muted" style="font-weight:400">{{ \App\Support\DateId::full($ms->date) }}</small>
                                        <br><small class="muted" style="font-weight:400">{{ $ms->time }}</small>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assignedPractitioners as $ap)
                                <tr>
                                    <td><strong>{{ $ap->name }}</strong></td>
                                    @foreach($meetingSchedules as $ms)
                                        @php $checked = $attendanceMap[$ms->id . '-' . $ap->link_id] ?? null; @endphp
                                        <td>
                                            @if($checked)
                                                <span class="att-cell att-cell-wrap att-yes">
                                                    <span><x-icon name="check" :size="14" /> Hadir</span>
                                                    <small>{{ \App\Support\DateId::dateTime($checked, false) }}</small>
                                                </span>
                                            @elseif($ms->date < $hariIni)
                                                <span class="att-cell att-cell-wrap att-no">
                                                    <span>Belum presensi</span>
                                                    <small>Pertemuan sudah lewat</small>
                                                </span>
                                            @else
                                                <span class="att-cell att-cell-wrap att-wait">
                                                    <span>Belum waktunya</span>
                                                </span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    {{-- PENUGASAN PRAKTISI DAN MITRA --}}
    @if(in_array($role, ['super_admin', 'admin_pijar_suar', 'admin_kerma']))

        <section class="form-grid"
                 id="practitioner-partner-assignment"
                 @if($isRevision) hidden @endif>

            {{-- PENUGASAN PRAKTISI --}}
            @if(!$isRevision && $status !== 'rejected')
                <form class="panel"
                      method="post"
                      action="{{ route('portal.submissions.assign', $item->id) }}">
                    @csrf
                    @method('PATCH')

                    <h3>Penugasan Praktisi</h3>

                    <input type="hidden" name="kind" value="practitioner">

                    <select name="assignee_id" id="select-practitioner" data-native required>
                        @foreach($practitioners as $o)
                            <option value="{{ $o->id }}" data-partner="{{ $o->partner_id }}">
                                {{ $o->name }} — {{ $o->partner_name ?? 'Belum terhubung ke mitra' }}
                            </option>
                        @endforeach
                    </select>

                    <small class="muted" id="practitioner-hint" style="display:block;margin-top:6px">
                        Daftar praktisi mengikuti mitra yang dipilih pada pengajuan ini.
                    </small>

                    <button class="btn orange" style="margin-top:12px">
                        Tetapkan Praktisi
                    </button>
                </form>
            @endif

            {{-- PENUGASAN MITRA --}}
            @if(!$isRevision && $status !== 'rejected')
                <form class="panel"
                      method="post"
                      action="{{ route('portal.submissions.assign', $item->id) }}">
                    @csrf
                    @method('PATCH')

                    <h3>Penugasan Mitra</h3>

                    <input type="hidden" name="kind" value="partner">

                    <select name="assignee_id" id="select-partner" data-native required>
                        <option value="">-- Pilih Mitra --</option>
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

    @php
        $canDecide = in_array($role, ['super_admin', 'admin_pijar_suar']);
        // Pertemuan & RPS mini diisi dosen pengampu SEBELUM disetujui,
        // sampai dosen menekan "Selesai menentukan pertemuan praktisi"
        $isFinalized = !empty($item->meetings_finalized_at);
        $isClosed = $isApproved || $status === 'rejected';
        $isLecturer = $role === 'dosen' && !$isClosed && !$isFinalized;
        // Super admin boleh menambah/mengubah pertemuan kapan saja (termasuk setelah Approved)
        $isScheduleAdmin = $role === 'super_admin';
    @endphp

    {{-- RENCANA PERTEMUAN: RPS MINI + JADWAL (satu form) --}}
    @include('portal.partials.meeting-plan')

    {{-- KEPUTUSAN --}}
    @if(in_array($role, ['super_admin', 'admin_pijar_suar']))
        <form class="panel form-grid"
              id="decision-form"
              method="post"
              action="{{ route('portal.submissions.decide', $item->id) }}">
            @csrf
            @method('PATCH')

            @if($role === 'super_admin' && !$isApproved)
                <div class="wide">
                    <small class="muted">Persyaratan sebelum dapat disetujui (Approved)</small>
                    <ul style="margin:6px 0 0; padding-left:18px;">
                        @foreach($approvalChecklist as $c)
                            <li>{{ $c['ok'] ? '✔' : '✘' }} {{ $c['label'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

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

    {{-- EVALUASI PEMBELAJARAN (DOSEN) --}}
    @if($isApproved && $role === 'dosen')
        <section class="panel">
            <h3>Evaluasi Pembelajaran</h3>
            <p class="muted">
                Isi evaluasi bersama praktisi setelah pertemuan terakhir kelas berlangsung.
            </p>
            <a class="btn primary"
               href="{{ route('portal.submissions.evaluation.show', $item->id) }}">
                Isi Evaluasi
            </a>
        </section>
    @endif


    @if(in_array($role, ['super_admin', 'admin_pijar_suar', 'admin_kerma']))
        <script>
            // Praktisi hanya dapat dipilih dari mitra yang sama (dan sebaliknya) untuk menghindari kesalahan
            (function () {
                const prac = document.getElementById('select-practitioner');
                const part = document.getElementById('select-partner');
                const hint = document.getElementById('practitioner-hint');
                if (!prac) return;

                const all = Array.from(prac.options).map(function (o) {
                    return { value: o.value, text: o.textContent.trim(), partner: o.dataset.partner || '' };
                });

                const partnerName = function (id) {
                    const o = part && Array.from(part.options).find(function (x) { return x.value === id; });
                    return o ? o.textContent.trim() : '';
                };

                function render() {
                    const wanted = part ? part.value : '';
                    const keep = prac.value;

                    prac.innerHTML = '';

                    const list = wanted ? all.filter(function (x) { return x.partner === wanted; }) : all;

                    list.forEach(function (x) {
                        const o = document.createElement('option');
                        o.value = x.value;
                        o.textContent = x.text;
                        o.dataset.partner = x.partner;
                        if (x.value === keep) o.selected = true;
                        prac.appendChild(o);
                    });

                    if (!list.length) {
                        const o = document.createElement('option');
                        o.value = '';
                        o.textContent = wanted ? 'Tidak ada praktisi untuk mitra ini' : 'Tidak ada praktisi tersedia';
                        prac.appendChild(o);
                    }

                    if (hint) {
                        hint.textContent = wanted
                            ? 'Menampilkan praktisi dari mitra ' + partnerName(wanted) + '.'
                            : 'Pilih mitra terlebih dahulu agar daftar praktisi hanya berisi praktisi dari mitra tersebut.';
                    }
                }

                if (part) part.addEventListener('change', render);
                render();
            })();
        </script>
    @endif

        <script>
        function copyLink(id, btn) {
            const input = document.getElementById(id);
            input.select();

            const done = () => {
                const old = btn.textContent;
                btn.textContent = 'Tersalin';
                setTimeout(() => btn.textContent = old, 1500);
            };

            if (navigator.clipboard) {
                navigator.clipboard.writeText(input.value).then(done).catch(() => {});
            } else {
                document.execCommand('copy');
                done();
            }
        }
    </script>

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
