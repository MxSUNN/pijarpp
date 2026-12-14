{{-- Rencana pertemuan praktisi: RPS mini + jadwal dalam satu form dan satu tabel --}}
@php
    $canEdit = $isLecturer || $isScheduleAdmin;
    $maxMeeting = $item->program_type === 'PIJAR' ? 7 : 16;
    $usedNos = $rps->pluck('meeting_no')->all();
    $nextNo = min(($rps->max('meeting_no') ?? 0) + 1, $maxMeeting);
    $noDateCount = $rps->whereNull('schedule_id')->count();
    // Jadwal lama yang tidak tertaut ke baris RPS mana pun
    $unlinked = $schedules->whereNotIn('id', $rps->pluck('schedule_id')->filter()->all());
    $startOld = old('start_time', '09:00');
    $endOld = old('end_time', '11:00');
@endphp

<section class="panel" id="rencana-pertemuan">
    <h3>Rencana Pertemuan Praktisi (RPS Mini &amp; Jadwal)</h3>
    <p class="muted">
        Satu baris = satu pertemuan. Diisi dosen bersama praktisi sebelum pengajuan disetujui,
        lalu tampil di Jadwal Perkuliahan setelah Approved.
        @if($item->program_type === 'PIJAR') Program PIJAR maksimal 7 pertemuan. @endif
    </p>

    @if(!$isClosed)
        <p style="margin:6px 0;">
            @if($isFinalized)
                <strong>✔ Dosen sudah menyelesaikan penentuan pertemuan.</strong>
            @else
                <strong>Dosen belum menyelesaikan penentuan pertemuan.</strong>
                @if($noDateCount > 0)
                    <span class="muted">{{ $noDateCount }} pertemuan masih draf (tanggal belum diisi).</span>
                @endif
            @endif
        </p>
    @endif

    <div style="overflow:auto">
        <table>
            <thead>
                <tr>
                    <th style="width:80px">Pertemuan<br><small class="muted">Contoh: Ke-1</small></th>
                    <th style="min-width:150px">Tanggal &amp; jam<br><small class="muted">Contoh: 15/01/2027, 09:00–11:00</small></th>
                    <th>Lokasi<br><small class="muted">Contoh: Smart Class</small></th>
                    <th style="min-width:180px">Topik / Materi<br><small class="muted">Contoh: Penerapan algoritma sorting di industri</small></th>
                    <th style="min-width:180px">Sub-CPMK<br><small class="muted">Contoh: Mahasiswa mampu menjelaskan penggunaan sorting pada sistem nyata</small></th>
                    <th>Metode<br><small class="muted">Contoh: Studi kasus, diskusi</small></th>
                    <th style="min-width:160px">Peran praktisi<br><small class="muted">Contoh: Menceritakan studi kasus perusahaan dan menjawab pertanyaan mahasiswa</small></th>
                    @if($canEdit)<th style="width:150px">Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @if($canEdit)
                    <tr style="background:#fafaf5;color:#8a978f;font-style:italic">
                        <td><strong>Ke-1</strong><br><small>(contoh)</small></td>
                        <td>15/01/2027<br>09:00–11:00</td>
                        <td>Smart Class</td>
                        <td>Penerapan algoritma sorting di industri software</td>
                        <td>Mahasiswa mampu menjelaskan penggunaan algoritma sorting pada sistem nyata</td>
                        <td>Studi kasus, diskusi</td>
                        <td>Menceritakan studi kasus dari perusahaan dan menjawab pertanyaan mahasiswa</td>
                        <td>Baris contoh, tidak tersimpan</td>
                    </tr>
                @endif

                @forelse($rps as $r)
                    <tr>
                        <td><strong>Ke-{{ $r->meeting_no }}</strong></td>
                        <td>
                            @if($r->date)
                                {{ \Carbon\Carbon::parse($r->date)->format('d/m/Y') }}<br>{{ $r->time }}
                            @else
                                <span style="color:#b45309;font-weight:600">Tanggal belum diisi</span>
                            @endif
                        </td>
                        <td>{{ $r->location ?? '—' }}</td>
                        <td>{{ $r->topic }}</td>
                        <td>{{ $r->sub_cpmk ?? '—' }}</td>
                        <td>{{ $r->method ?? '—' }}</td>
                        <td>{{ $r->practitioner_role ?? '—' }}</td>
                        @if($canEdit)
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <button type="button" class="btn secondary" style="padding:6px 12px"
                                            data-plan-edit="{{ json_encode($r) }}">Ubah</button>
                                    <form method="post"
                                          action="{{ route('portal.submissions.plan.destroy', [$item->id, $r->id]) }}"
                                          onsubmit="return confirm('Hapus pertemuan ke-{{ $r->meeting_no }} beserta jadwalnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn" style="padding:6px 12px;background:#fdecea;color:#b42318">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canEdit ? 8 : 7 }}" class="muted">Belum ada pertemuan.</td></tr>
                @endforelse

                {{-- Jadwal lama yang belum punya RPS --}}
                @foreach($unlinked as $s)
                    <tr>
                        <td class="muted">—</td>
                        <td>{{ \Carbon\Carbon::parse($s->date)->format('d/m/Y') }}<br>{{ $s->time }}</td>
                        <td>{{ $s->location }}</td>
                        <td colspan="4" class="muted">{{ $s->title ?? 'Jadwal tanpa RPS mini (data lama)' }}</td>
                        @if($canEdit)
                            <td>
                                @if($isScheduleAdmin)
                                    <form method="post"
                                          action="{{ route('portal.submissions.schedules.destroy', [$item->id, $s->id]) }}"
                                          onsubmit="return confirm('Hapus jadwal lama ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn" style="padding:6px 12px">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($canEdit)
        <form class="form-grid" id="plan-form" method="post"
              action="{{ route('portal.submissions.plan.save', $item->id) }}" style="margin-top:20px">
            @csrf

            <h4 class="wide" id="plan-form-title" style="margin:0">Tambah / ubah pertemuan</h4>
            <p class="muted wide" style="margin:0">
                Memilih nomor pertemuan yang sudah ada akan memperbarui pertemuan itu.
                @if($isScheduleAdmin && $isApproved)
                    Sebagai super admin Anda bisa mengubah kapan saja, dosen dan kaprodi akan diberi notifikasi.
                @endif
            </p>

            <label>
                <span>Pertemuan ke-</span>
                <select name="meeting_no" class="input" required>
                    @for($n = 1; $n <= $maxMeeting; $n++)
                        <option value="{{ $n }}" @selected((int) old('meeting_no', $nextNo) === $n)>
                            Pertemuan {{ $n }}{{ in_array($n, $usedNos, true) ? ' (sudah terisi, akan diperbarui)' : '' }}
                        </option>
                    @endfor
                </select>
                <small class="muted">Contoh: Pertemuan 1</small>
                @error('meeting_no') <small class="meeting-error">{{ $message }}</small> @enderror
            </label>

            <label>
                <span>Metode pembelajaran</span>
                <input class="input" name="method" maxlength="150" value="{{ old('method') }}" placeholder="Studi kasus, diskusi">
                <small class="muted">Contoh: Studi kasus, diskusi, praktik langsung</small>
            </label>

            <label class="wide">
                <span>Topik / Materi <b style="color:#b42318">*</b></span>
                <input class="input" name="topic" maxlength="200" value="{{ old('topic') }}" placeholder="Penerapan algoritma sorting di industri software" required>
                <small class="muted">Contoh: Penerapan algoritma sorting di industri software. Topik ini juga menjadi judul di Jadwal Perkuliahan.</small>
                @error('topic') <small class="meeting-error">{{ $message }}</small> @enderror
            </label>

            <label class="wide">
                <span>Sub-CPMK</span>
                <textarea name="sub_cpmk" rows="2" placeholder="Mahasiswa mampu menjelaskan penggunaan algoritma sorting pada sistem nyata">{{ old('sub_cpmk') }}</textarea>
                <small class="muted">Contoh: Mahasiswa mampu menjelaskan penggunaan algoritma sorting pada sistem nyata (kemampuan yang diharapkan setelah pertemuan).</small>
            </label>

            <label class="wide">
                <span>Peran praktisi</span>
                <textarea name="practitioner_role" rows="2" placeholder="Menceritakan studi kasus dari perusahaan dan menjawab pertanyaan mahasiswa">{{ old('practitioner_role') }}</textarea>
                <small class="muted">Contoh: Menceritakan studi kasus dari perusahaan dan menjawab pertanyaan mahasiswa.</small>
            </label>

            <label>
                <span>Tanggal</span>
                <input class="input" type="date" name="date" value="{{ old('date') }}">
                <small class="muted">Contoh: 15/01/2027. Boleh dikosongkan dulu sebagai draf, tapi semua tanggal harus terisi sebelum menekan "Selesai menentukan pertemuan".</small>
                @error('date') <small class="meeting-error">{{ $message }}</small> @enderror
            </label>

            <label>
                <span>Lokasi</span>
                <select class="input" name="location">
                    @foreach($meetingRules['locations'] as $loc)
                        <option value="{{ $loc }}" @selected(old('location') === $loc)>{{ $loc }}</option>
                    @endforeach
                </select>
                <small class="muted">Contoh: Smart Class. Aktif setelah tanggal diisi.</small>
                @error('location') <small class="meeting-error">{{ $message }}</small> @enderror
            </label>

            <label>
                <span>Jam mulai</span>
                <select class="input" name="start_time" id="plan-start">
                    @foreach($meetingRules['starts'] as $t)
                        <option value="{{ $t }}" @selected($startOld === $t)>{{ $t }}</option>
                    @endforeach
                </select>
                <small class="muted">Contoh: 09:00</small>
                @error('start_time') <small class="meeting-error">{{ $message }}</small> @enderror
            </label>

            <label>
                <span>Jam selesai</span>
                <select class="input" name="end_time" id="plan-end" data-old="{{ $endOld }}"></select>
                <small class="muted">Contoh: 11:00. Durasi 1 sampai 3 jam.</small>
                @error('end_time') <small class="meeting-error">{{ $message }}</small> @enderror
            </label>

            <div class="wide">
                <button class="btn primary" style="width:100%;padding:14px">Simpan pertemuan</button>
            </div>
        </form>

        <script>
            (function () {
                const form = document.getElementById('plan-form');
                if (!form) return;

                const rules = @json($meetingRules);
                const date = form.elements.date;
                const start = document.getElementById('plan-start');
                const end = document.getElementById('plan-end');
                const loc = form.elements.location;

                const toMin = v => { const p = v.split(':'); return (+p[0]) * 60 + (+p[1]); };
                const fmt = m => String(Math.floor(m / 60) % 24).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');

                function fillEnds(keep) {
                    end.innerHTML = '';
                    for (let d = rules.min; d <= rules.max; d += rules.step) {
                        const v = fmt(toMin(start.value) + d);
                        const o = document.createElement('option');
                        o.value = v; o.textContent = v;
                        end.appendChild(o);
                    }
                    if (keep && Array.from(end.options).some(o => o.value === keep)) end.value = keep;
                }

                // Jam & lokasi baru aktif setelah tanggal diisi
                function toggle() {
                    const on = !!date.value;
                    [start, end, loc].forEach(el => { el.disabled = !on; });
                }

                start.addEventListener('change', () => fillEnds(end.value));
                date.addEventListener('input', toggle);

                document.querySelectorAll('[data-plan-edit]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const r = JSON.parse(btn.dataset.planEdit);
                        form.elements.meeting_no.value = r.meeting_no;
                        form.elements.topic.value = r.topic || '';
                        form.elements.method.value = r.method || '';
                        form.elements.sub_cpmk.value = r.sub_cpmk || '';
                        form.elements.practitioner_role.value = r.practitioner_role || '';
                        date.value = r.date ? String(r.date).slice(0, 10) : '';

                        const m = String(r.time || '').match(/(\d{1,2})[:.](\d{2})\s*[-–]\s*(\d{1,2})[:.](\d{2})/);
                        if (m) {
                            const pad = x => String(x).padStart(2, '0');
                            const s = pad(m[1]) + ':' + m[2];
                            if (Array.from(start.options).some(o => o.value === s)) start.value = s;
                            fillEnds(pad(m[3]) + ':' + m[4]);
                        } else {
                            fillEnds();
                        }

                        if (r.location) loc.value = r.location;
                        toggle();
                        document.getElementById('plan-form-title').textContent = 'Ubah pertemuan ke-' + r.meeting_no;
                        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    });
                });

                fillEnds(end.dataset.old);
                toggle();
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
                      onsubmit="return confirm('Yakin semua pertemuan sudah final? Setelah ini pertemuan terkunci sampai Anda membukanya kembali.')">
                    @csrf
                    <button class="btn primary" style="width:100%;padding:14px">
                        Selesai menentukan pertemuan praktisi
                    </button>
                </form>
                <small class="muted">Tekan setelah semua pertemuan disepakati bersama praktisi. Semua tanggal pertemuan harus sudah terisi.</small>
            @endif
        </div>
    @endif
</section>
