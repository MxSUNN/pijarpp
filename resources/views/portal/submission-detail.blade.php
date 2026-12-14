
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
                            @php
                                $tglMulai = \Carbon\Carbon::parse($item->estimated_schedule)->format('d/m/Y');
                                $tglSelesai = \Carbon\Carbon::parse($item->estimated_schedule_end ?? $item->estimated_schedule)->format('d/m/Y');
                            @endphp
                            {{ $tglMulai === $tglSelesai ? $tglMulai : $tglMulai . ' s.d. ' . $tglSelesai }}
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

                    @forelse($assignedPractitioners as $p)
                        <div style="margin:10px 0;">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <strong>{{ $p->name }}</strong>

                                @if(in_array($p->link_id, $evaluatedLinks))
                                    <small class="muted">✔ sudah mengisi evaluasi</small>
                                @else
                                    <small class="muted">belum mengisi evaluasi</small>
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
                                    <a href="https://wa.me/{{ $p->whatsapp }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       style="font-size:.9rem;">
                                        WhatsApp: +{{ $p->whatsapp }}
                                    </a>
                                @else
                                    <small class="muted">WhatsApp: belum diisi</small>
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

                    <select name="assignee_id" required>
                        @foreach($practitioners as $o)
                            <option value="{{ $o->id }}">{{ $o->name }}</option>
                        @endforeach
                    </select>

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

    @php
        $canDecide = in_array($role, ['super_admin', 'admin_pijar_suar']);
        // Pertemuan & RPS mini diisi dosen pengampu SEBELUM disetujui,
        // sampai dosen menekan "Selesai menentukan pertemuan praktisi"
        $isFinalized = !empty($item->meetings_finalized_at);
        $isClosed = $isApproved || $status === 'rejected';
        $isLecturer = $role === 'dosen' && !$isClosed && !$isFinalized;
        // Super admin boleh menambah/mengubah pertemuan kapan saja (termasuk setelah Approved)
        $isScheduleAdmin = $role === 'super_admin';
        $canEditMeeting = $isLecturer || $isScheduleAdmin;
        $meetingFormId = $isScheduleAdmin ? 'admin-meeting-form' : 'lecturer-meeting-form';
    @endphp

    {{-- RPS MINI --}}
    @if($isApproved || $role === 'dosen' || $rps->isNotEmpty())
        <section class="panel">
            <h3>RPS Mini</h3>
            <p class="muted">Rencana pembelajaran untuk pertemuan yang melibatkan praktisi, diisi dosen pengampu.</p>

            <div style="overflow:auto">
                <table>
                    <thead>
                        <tr>
                            <th style="width:90px">Pertemuan</th>
                            <th>Topik / Materi</th>
                            <th>Sub-CPMK</th>
                            <th>Metode</th>
                            <th>Peran praktisi</th>
                            @if($isLecturer)<th style="width:150px">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rps as $r)
                            <tr>
                                <td><strong>Ke-{{ $r->meeting_no }}</strong></td>
                                <td>{{ $r->topic }}</td>
                                <td>{{ $r->sub_cpmk ?? '—' }}</td>
                                <td>{{ $r->method ?? '—' }}</td>
                                <td>{{ $r->practitioner_role ?? '—' }}</td>
                                @if($isLecturer)
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                                            <button type="button" class="btn secondary" style="padding:6px 12px"
                                                    data-rps-edit='@json($r)'>Edit</button>
                                            <form method="post"
                                                  action="{{ route('portal.submissions.rps.destroy', [$item->id, $r->id]) }}"
                                                  onsubmit="return confirm('Hapus RPS mini pertemuan ke-{{ $r->meeting_no }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn" style="padding:6px 12px;background:#fdecea;color:#b42318">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isLecturer ? 6 : 5 }}" class="muted">Belum ada RPS mini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($isLecturer)
                <form class="form-grid" id="rps-form" method="post" action="{{ route('portal.submissions.rps.store', $item->id) }}" style="margin-top:18px">
                    @csrf
                    <label>
                        <span>Pertemuan ke-</span>
                        <select name="meeting_no" class="input" required>
                            @for($n = 1; $n <= 16; $n++)
                                <option value="{{ $n }}" @selected((int) old('meeting_no', ($rps->max('meeting_no') ?? 0) + 1) === $n)>Pertemuan {{ $n }}</option>
                            @endfor
                        </select>
                        @error('meeting_no', 'rps') <small class="meeting-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span>Metode pembelajaran</span>
                        <input class="input" name="method" maxlength="150" value="{{ old('method') }}" placeholder="Contoh: Studi kasus, diskusi">
                    </label>
                    <label class="wide">
                        <span>Topik / Materi</span>
                        <input class="input" name="topic" maxlength="200" value="{{ old('topic') }}" placeholder="Contoh: Penerapan algoritma di industri" required>
                        @error('topic', 'rps') <small class="meeting-error">{{ $message }}</small> @enderror
                    </label>
                    <label class="wide">
                        <span>Sub-CPMK</span>
                        <textarea name="sub_cpmk" rows="2" placeholder="Kemampuan yang diharapkan setelah pertemuan">{{ old('sub_cpmk') }}</textarea>
                    </label>
                    <label class="wide">
                        <span>Peran praktisi</span>
                        <textarea name="practitioner_role" rows="2" placeholder="Contoh: Membawakan studi kasus dari perusahaan">{{ old('practitioner_role') }}</textarea>
                    </label>
                    <div class="wide">
                        <button class="btn primary">Simpan RPS Mini</button>
                        <small class="muted" style="margin-left:10px">Memilih pertemuan yang sudah ada akan memperbarui barisnya.</small>
                    </div>
                </form>

                <script>
                    // Tombol Edit: isi form dengan baris yang dipilih
                    document.querySelectorAll('[data-rps-edit]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            const r = JSON.parse(btn.dataset.rpsEdit);
                            const f = document.getElementById('rps-form');
                            ['meeting_no', 'topic', 'sub_cpmk', 'method', 'practitioner_role'].forEach(function (k) {
                                const el = f.elements[k];
                                el.value = r[k] ?? '';
                                el.dispatchEvent(new Event('change', { bubbles: true }));
                            });
                            f.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            f.elements.topic.focus({ preventScroll: true });
                        });
                    });
                </script>
            @endif
        </section>
    @endif

        {{-- JADWAL PERTEMUAN PRAKTISI --}}
    @if(true)
        <section class="panel">
            <h3>Jadwal Pertemuan Praktisi</h3>
            <p class="muted">Pertemuan ditentukan dosen bersama praktisi (hasil musyawarah RPS mini) sebelum pengajuan disetujui, lalu tampil di Jadwal Perkuliahan setelah Approved.</p>

            @if(!$isClosed)
                <p style="margin:6px 0;">
                    @if($isFinalized)
                        <strong>✔ Dosen sudah menyelesaikan penentuan pertemuan.</strong>
                    @else
                        <strong>Dosen belum menyelesaikan penentuan pertemuan.</strong>
                    @endif
                </p>
            @endif

            @forelse($schedules as $s)
                <div style="display:flex; align-items:center; gap:8px; margin:4px 0;">
                    <span>
                        @if($s->title)<strong>{{ $s->title }}</strong> · @endif
                        {{ \Carbon\Carbon::parse($s->date)->format('d/m/Y') }}
                        · {{ $s->time }} · {{ $s->location }}
                    </span>

                    @if(in_array($role, ['super_admin', 'kaprodi']) || $isLecturer)
                        <form method="post"
                              action="{{ route('portal.submissions.schedules.destroy', [$item->id, $s->id]) }}"
                              onsubmit="return confirm('Hapus pertemuan ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn" style="padding:2px 8px">Hapus</button>
                        </form>
                    @endif
                </div>

                {{-- Super admin: ubah pertemuan (mis. libur, dipindah ke hari lain) --}}
                @if($isScheduleAdmin)
                    @php
                        $editBag = $errors->getBag('edit_' . $s->id);
                        preg_match('/(\d{1,2}[:.]\d{2})\s*[-–]\s*(\d{1,2}[:.]\d{2})/u', (string) $s->time, $tm);
                        $fixTime = fn ($t) => str_pad(str_replace('.', ':', $t), 5, '0', STR_PAD_LEFT);
                        $sStart = isset($tm[1]) ? $fixTime($tm[1]) : '09:00';
                        $sEnd = isset($tm[2]) ? $fixTime($tm[2]) : '11:00';
                        $editEnds = [];
                        for ($m = 8 * 60; $m <= 17 * 60; $m += 30) {
                            $editEnds[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
                        }
                    @endphp

                    <details style="margin:0 0 10px 0" @if($editBag->any()) open @endif>
                        <summary class="muted" style="cursor:pointer">Ubah pertemuan ini</summary>

                        <form method="post"
                              class="form-grid"
                              style="margin-top:10px"
                              action="{{ route('portal.submissions.schedules.update', [$item->id, $s->id]) }}">
                            @csrf
                            @method('PUT')

                            @if($editBag->any())
                                <div class="wide" style="color:#b42318">
                                    @foreach($editBag->all() as $msg)
                                        <div>{{ $msg }}</div>
                                    @endforeach
                                </div>
                            @endif

                            <label class="wide">
                                <span>Judul pertemuan</span>
                                <input class="input" type="text" name="title" maxlength="150" value="{{ $s->title }}">
                            </label>

                            <label>
                                <span>Tanggal</span>
                                <input class="input" type="date" name="date" value="{{ substr((string) $s->date, 0, 10) }}">
                            </label>

                            <label>
                                <span>Lokasi</span>
                                <select class="input" name="location">
                                    @foreach($meetingRules['locations'] as $loc)
                                        <option value="{{ $loc }}" @selected($s->location === $loc)>{{ $loc }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <label>
                                <span>Jam mulai</span>
                                <select class="input" name="start_time">
                                    @foreach($meetingRules['starts'] as $t)
                                        <option value="{{ $t }}" @selected($t === $sStart)>{{ $t }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <label>
                                <span>Jam selesai</span>
                                <select class="input" name="end_time">
                                    @foreach($editEnds as $t)
                                        <option value="{{ $t }}" @selected($t === $sEnd)>{{ $t }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <div class="wide">
                                <small class="muted">Durasi 1 sampai 3 jam. Pertemuan yang sudah punya presensi: tanggal dan jam tidak bisa diubah.</small>
                                <br>
                                <button class="btn primary" style="margin-top:8px">Simpan perubahan</button>
                            </div>
                        </form>
                    </details>
                @endif
            @empty
                <p class="muted">Belum ada jadwal pertemuan.</p>
            @endforelse

            @if($canEditMeeting)
                @php
                    $startNow = old('start_time', '09:00');
                    $endNow = old('end_time');
                    $toMin = fn ($t) => intdiv((int) str_replace(':', '', $t), 100) * 60 + ((int) substr($t, -2));
                    $fmt = fn ($m) => sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60);
                    $ampm = fn ($t) => \Carbon\Carbon::createFromFormat('H:i', $t)->format('h:i A');
                    $endChoices = [];
                    for ($d = $meetingRules['min']; $d <= $meetingRules['max']; $d += $meetingRules['step']) {
                        $endChoices[$fmt($toMin($startNow) + $d)] = $d;
                    }
                    $endNow = isset($endChoices[$endNow]) ? $endNow : array_key_first($endChoices);
                @endphp

                {{-- Super admin: kolom ikut terkirim lewat "Simpan keputusan" (form="decision-form").
                     Dosen: dikirim lewat form sendiri dengan tombol "Tambah Pertemuan". --}}
                @if($isLecturer)
                    <form id="lecturer-meeting-form" method="post" action="{{ route('portal.submissions.schedules.store', $item->id) }}">@csrf</form>
                @endif

                @if($isScheduleAdmin)
                    <form id="admin-meeting-form" method="post" action="{{ route('portal.submissions.schedules.admin-store', $item->id) }}">@csrf</form>
                @endif

                <div class="meeting-form" id="meeting-fields">
                    <p class="muted meeting-wide" style="margin:0">
                        @if($isScheduleAdmin)
                            Tambah pertemuan baru. Super admin bisa menambah dan mengubah pertemuan kapan saja,
                            termasuk setelah Approved. Dosen dan kaprodi mendapat notifikasi saat jadwal berubah.
                        @else
                            Tambahkan pertemuan bersama praktisi. Pertemuan tampil di Jadwal Perkuliahan setelah pengajuan disetujui.
                        @endif
                    </p>

                    <label class="meeting-wide">
                        <span>Judul pertemuan</span>
                        <span class="meeting-field">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                            <input class="input" form="{{ $meetingFormId }}" type="text" name="title" maxlength="150" value="{{ old('title') }}" placeholder="Contoh: Diskusi proyek baru">
                        </span>
                        @error('title') <small class="meeting-error">{{ $message }}</small> @enderror
                    </label>

                    <label>
                        <span>Tanggal</span>
                        <span class="meeting-field">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                            <input class="input" form="{{ $meetingFormId }}" type="date" name="date" value="{{ old('date') }}" min="{{ now()->toDateString() }}">
                        </span>
                        @error('date') <small class="meeting-error">{{ $message }}</small> @enderror
                    </label>

                    <label>
                        <span>Lokasi</span>
                        <span class="meeting-field">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>
                            <select data-native class="input js-dropdown" form="{{ $meetingFormId }}" name="location" aria-label="Lokasi">
                                <option value="" @selected(!old('location'))>Pilih lokasi</option>
                                @foreach($meetingRules['locations'] as $loc)
                                    <option value="{{ $loc }}" @selected(old('location') === $loc)>{{ $loc }}</option>
                                @endforeach
                            </select>
                        </span>
                        @error('location') <small class="meeting-error">{{ $message }}</small> @enderror
                    </label>

                    <div class="meeting-wide">
                        <span class="meeting-label">Waktu</span>
                        <div class="meeting-times">
                            <label>
                                <small>Mulai</small>
                                <span class="meeting-field">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    <select data-native class="input js-dropdown" form="{{ $meetingFormId }}" name="start_time" id="meeting-start" aria-label="Jam mulai">
                                        @foreach($meetingRules['starts'] as $t)
                                            <option value="{{ $t }}" @selected($t === $startNow)>{{ $ampm($t) }}</option>
                                        @endforeach
                                    </select>
                                </span>
                            </label>

                            <label>
                                <small>Sampai</small>
                                <span class="meeting-field">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    <select data-native class="input js-dropdown" form="{{ $meetingFormId }}" name="end_time" id="meeting-end" aria-label="Jam selesai">
                                        @foreach($endChoices as $end => $d)
                                            <option value="{{ $end }}" @selected($end === $endNow)>{{ $ampm($end) }}</option>
                                        @endforeach
                                    </select>
                                </span>
                            </label>
                        </div>
                        @error('start_time') <small class="meeting-error">{{ $message }}</small> @enderror
                        @error('end_time') <small class="meeting-error">{{ $message }}</small> @enderror
                        <small class="muted">Durasi 1 sampai 3 jam, tiap 30 menit.</small>
                    </div>

                    @if($canEditMeeting)
                        <div class="meeting-wide">
                            <button class="btn primary" form="{{ $meetingFormId }}" style="width:100%;padding:14px">Tambah Pertemuan</button>
                        </div>
                    @endif
                </div>

                <style>
                    .meeting-form { display: grid; grid-template-columns: 1fr 1fr; gap: 18px 20px; margin-top: 18px; }
                    .meeting-form .meeting-wide { grid-column: 1 / -1; }
                    .meeting-form label > span:first-child,
                    .meeting-form .meeting-label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 8px; }
                    .meeting-form .meeting-times { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
                    .meeting-form .meeting-times small { display: block; margin-bottom: 6px; color: #5b6b63; }
                    .meeting-form .meeting-field { position: relative; display: block; }
                    .meeting-form .meeting-field > svg {
                        position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
                        width: 20px; height: 20px; fill: none; stroke: #6b7f75; stroke-width: 1.8;
                        stroke-linecap: round; stroke-linejoin: round; pointer-events: none;
                    }
                    .meeting-form .meeting-field .input { padding: 14px 16px 14px 48px; border-radius: 14px; font-size: 15px; }
                    /* Kalender dari ui-modern: samakan dengan kolom lain, ikon kalender cukup di kiri */
                    .meeting-form .meeting-field .md-wrap { display: block; width: 100%; min-width: 0; }
                    .meeting-form .meeting-field > svg { z-index: 1; }
                    .meeting-form .meeting-field .md-trigger { min-height: 52px; padding: 14px 16px 14px 48px; border-radius: 14px; font-size: 15px; }
                    .meeting-form .meeting-field .md-trigger svg { display: none; }
                    .meeting-form .meeting-error { display: block; margin-top: 6px; color: #b42318; }
                    .meeting-form[hidden] { display: none; }
                    @media (max-width: 700px) {
                        .meeting-form, .meeting-form .meeting-times { grid-template-columns: 1fr; }
                    }

                    /* Dropdown buatan sendiri: daftar pendek yang bisa di-scroll */
                    .dd-native { position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px; }
                    .dd-button {
                        display: flex; align-items: center; justify-content: space-between; width: 100%;
                        text-align: left; cursor: pointer; font-weight: 700; color: inherit;
                    }
                    .dd-button::after { content: ""; width: 8px; height: 8px; margin-left: 12px; border: solid #4b5d55; border-width: 0 2px 2px 0; transform: rotate(45deg) translateY(-3px); transition: transform .15s; }
                    .dd-open .dd-button { border-color: #1f4d3a; box-shadow: 0 0 0 3px rgba(31, 77, 58, .12); }
                    .dd-open .dd-button::after { transform: rotate(-135deg) translateY(-3px); }
                    .dd-list {
                        position: absolute; z-index: 30; left: 0; right: 0; top: calc(100% + 6px);
                        max-height: 200px; overflow-y: auto; overscroll-behavior: contain;
                        margin: 0; padding: 6px; list-style: none; background: white;
                        border: 1px solid #ccd8d1; border-radius: 14px; box-shadow: 0 14px 30px rgba(20, 60, 43, .16);
                    }
                    .dd-list[hidden] { display: none; }
                    .dd-button.dd-placeholder { color: #8a9a92; font-weight: 400; }
                    .dd-invalid .dd-button { border-color: #b42318; box-shadow: 0 0 0 3px rgba(180, 35, 24, .12); }                    .dd-list li { padding: 9px 12px; border-radius: 9px; cursor: pointer; font-size: 14px; }
                    .dd-list li:hover, .dd-list li.dd-active { background: #eef5f1; }
                    .dd-list li[aria-selected="true"] { background: #1f4d3a; color: white; font-weight: 700; }
                    .dd-list::-webkit-scrollbar { width: 8px; }
                    .dd-list::-webkit-scrollbar-thumb { background: #c5d3cb; border-radius: 8px; }
                </style>

                <script>
                    // Jam selesai hanya 1-3 jam setelah jam mulai, tiap 30 menit; durasi yang dipilih diingat saat jam mulai diganti
                    (function () {
                        const rules = @json($meetingRules);
                        const start = document.getElementById('meeting-start');
                        const end = document.getElementById('meeting-end');
                        let duration = toMinDiff();

                        const toMin = t => +t.slice(0, 2) * 60 + +t.slice(3, 5);
                        const fmt = m => String(Math.floor(m / 60) % 24).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
                        const ampm = t => {
                            const h = +t.slice(0, 2);
                            return String(h % 12 || 12).padStart(2, '0') + ':' + t.slice(3, 5) + (h < 12 ? ' AM' : ' PM');
                        };

                        function fillEnd(keepDuration) {
                            const s = toMin(start.value);
                            end.innerHTML = '';
                            for (let d = rules.min; d <= rules.max; d += rules.step) {
                                end.add(new Option(ampm(fmt(s + d)), fmt(s + d), false, d === keepDuration));
                            }
                        }

                        // Ganti dropdown bawaan browser dengan daftar pendek yang bisa di-scroll.
                        // <select> aslinya tetap ada (tersembunyi), jadi nilai form dan aturan di atas tidak berubah.
                        document.querySelectorAll('.meeting-form select.js-dropdown').forEach(function (select) {
                            const field = select.parentNode;
                            const button = document.createElement('button');
                            const list = document.createElement('ul');
                            let active = -1;

                            button.type = 'button';
                            button.className = 'input dd-button';
                            button.setAttribute('aria-haspopup', 'listbox');
                            button.setAttribute('aria-label', select.getAttribute('aria-label') || '');
                            list.className = 'dd-list';
                            list.setAttribute('role', 'listbox');
                            list.hidden = true;
                            select.classList.add('dd-native');
                            select.tabIndex = -1;
                            field.append(button, list);

                            function build() {
                                list.innerHTML = '';
                                Array.from(select.options).forEach(function (opt, i) {
                                    const li = document.createElement('li');
                                    li.dataset.index = i;
                                    li.setAttribute('role', 'option');
                                    li.textContent = opt.text;
                                    li.setAttribute('aria-selected', opt.selected ? 'true' : 'false');
                                    li.addEventListener('mousedown', e => e.preventDefault());
                                    li.addEventListener('click', () => choose(i));
                                    list.appendChild(li);
                                });
                                button.textContent = select.selectedOptions[0]?.text || '';
                                button.classList.toggle('dd-placeholder', !select.value);
                                if (select.value) field.classList.remove('dd-invalid');                            }

                            function setActive(i) {
                                const items = list.children;
                                if (!items.length) return;
                                active = Math.max(0, Math.min(items.length - 1, i));
                                Array.from(items).forEach((li, n) => li.classList.toggle('dd-active', n === active));
                                items[active].scrollIntoView({ block: 'nearest' });
                            }

                            function open() {
                                document.querySelectorAll('.dd-open').forEach(el => el !== field && el.ddClose());
                                list.hidden = false;
                                field.classList.add('dd-open');
                                button.setAttribute('aria-expanded', 'true');
                                const items = Array.from(list.children);
                                const i = Math.max(0, items.findIndex(li => +li.dataset.index === select.selectedIndex));
                                setActive(i);
                                list.scrollTop = Math.max(0, items[i].offsetTop - list.clientHeight / 2 + 18);
                            }

                            function close() {
                                list.hidden = true;
                                field.classList.remove('dd-open');
                                button.setAttribute('aria-expanded', 'false');
                            }

                            function choose(i) {
                                select.selectedIndex = i;
                                select.dispatchEvent(new Event('change', { bubbles: true }));
                                build();
                                close();
                                button.focus();
                            }

                            field.ddClose = close;

                            // Kalau browser menolak isian: tandai merah dan buka daftarnya
                            select.addEventListener('invalid', function (e) {
                                e.preventDefault();
                                field.classList.add('dd-invalid');
                                button.focus();
                                open();
                            });                            button.addEventListener('click', () => list.hidden ? open() : close());
                            button.addEventListener('keydown', function (e) {
                                if (['ArrowDown', 'ArrowUp'].includes(e.key)) {
                                    e.preventDefault();
                                    if (list.hidden) return open();
                                    setActive(active + (e.key === 'ArrowDown' ? 1 : -1));
                                } else if ((e.key === 'Enter' || e.key === ' ') && !list.hidden) {
                                    e.preventDefault();
                                    choose(+list.children[active].dataset.index);
                                } else if (e.key === 'Escape' || e.key === 'Tab') {
                                    close();
                                }
                            });
                            button.addEventListener('blur', close);

                            // Pilihan "Sampai" dibuat ulang saat jam mulai/durasi berganti
                            select.addEventListener('change', build);
                            new MutationObserver(build).observe(select, { childList: true });
                            build();
                        });

                        start.addEventListener('change', () => fillEnd(duration));
                        end.addEventListener('change', () => { duration = toMinDiff(); });

                        function toMinDiff() {
                            const t = s => +s.slice(0, 2) * 60 + +s.slice(3, 5);
                            return t(document.getElementById('meeting-end').value) - t(document.getElementById('meeting-start').value);
                        }
                    })();
                </script>
            @endif

            {{-- Tombol selesai / buka kembali (dosen pengampu, sebelum disetujui) --}}
            @if($role === 'dosen' && !$isClosed)
                <div style="margin-top:18px;">
                    @if($isFinalized)
                        <form method="post" action="{{ route('portal.submissions.meetings.reopen', $item->id) }}">
                            @csrf
                            <button class="btn">Buka kembali</button>
                        </form>
                    @else
                        <form method="post"
                              action="{{ route('portal.submissions.meetings.finalize', $item->id) }}"
                              onsubmit="return confirm('Yakin pertemuan praktisi sudah final? Setelah ini pertemuan dan RPS mini terkunci sampai Anda membukanya kembali.')">
                            @csrf
                            <button class="btn primary" style="width:100%;padding:14px">
                                Selesai menentukan pertemuan praktisi
                            </button>
                        </form>
                        <small class="muted">Tekan setelah semua pertemuan dan RPS mini selesai disepakati bersama praktisi.</small>
                    @endif
                </div>
            @endif
        </section>
    @endif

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
                    <small class="muted">Syarat sebelum bisa Approved</small>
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
