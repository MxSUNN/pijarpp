
@extends('layouts.portal')

@section('title', 'Buat Pengajuan')

@section('content')
    <p class="eyebrow">PENGAJUAN BARU</p>

    <h1 class="title">Buat Pengajuan PIJAR–SUAR</h1>

    @php
        $user = auth()->user();
        $isKaprodi = ($user?->role ?? null) === 'kaprodi';
        $kaprodiProdi = $user?->study_program ?? '';
    @endphp

    <form class="panel form-grid"
          method="post"
          action="{{ route('portal.submissions.store') }}">

        @csrf

        <label>
            <span>Jenis program</span>
            <select name="program_type" required>
                <option value="PIJAR" {{ old('program_type') === 'PIJAR' ? 'selected' : '' }}>
                    PIJAR
                </option>
                <option value="SUAR" {{ old('program_type') === 'SUAR' ? 'selected' : '' }}>
                    SUAR
                </option>
            </select>
            @error('program_type')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- PROGRAM STUDI --}}
        <label>
            <span>Program studi</span>
            <input
                class="input"
                value="{{ $kaprodiProdi }}"
                readonly
            >
        </label>

        {{-- PERIODE AKADEMIK --}}
        <label>
            <span>Periode akademik</span>
            <select class="input" name="academic_period_id" required>
                <option value="">-- Pilih Periode --</option>

                @foreach($periods as $p)
                    <option
                        value="{{ $p->id }}"
                        @selected((string) old('academic_period_id', $activePeriodId) === (string) $p->id)
                    >
                        {{ $p->label }}{{ $p->is_active ? ' (aktif)' : '' }}
                    </option>
                @endforeach
            </select>

            @if($periods->isEmpty())
                <small class="error">Belum ada periode akademik. Hubungi super admin untuk menambahkannya.</small>
            @endif

            @error('academic_period_id')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- SEMESTER MAHASISWA --}}
        <label>
            <span>Semester mahasiswa</span>
            <select class="input" name="class_semester" required>
                <option value="">-- Pilih Semester --</option>

                @for($i = 1; $i <= 8; $i++)
                    <option value="{{ $i }}" @selected((string) old('class_semester') === (string) $i)>
                        Semester {{ $i }}
                    </option>
                @endfor
            </select>

            @error('class_semester')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- COURSE DROPDOWN --}}
        <label class="wide">
            <span>Mata kuliah</span>

            <select
                class="input"
                name="course_id"
                id="course_id"
                required
            >
                <option value="">-- Pilih Mata Kuliah --</option>

                @foreach($courses as $course)
                    <option
                        value="{{ $course->id }}"
                        data-name="{{ $course->course_name }}"
                        data-code="{{ $course->course_code }}"
                        data-credits="{{ $course->credits }}"
                        {{ old('course_id') == $course->id ? 'selected' : '' }}
                    >
                        {{ $course->course_name }}
                    </option>
                @endforeach
            </select>

            @error('course_id')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- AUTOMATIC COURSE DETAILS --}}
        <label>
            <span>Kode mata kuliah</span>
            <input
                class="input"
                type="text"
                id="course_code"
                value=""
                placeholder="Otomatis terisi"
                readonly
            >
        </label>

        <label>
            <span>SKS</span>
            <input
                class="input"
                type="text"
                id="credits"
                value=""
                placeholder="Otomatis terisi"
                readonly
            >
        </label>

        {{-- ESTIMATED SCHEDULE (RENTANG TANGGAL) --}}
        <label>
            <span>Perkiraan jadwal: tanggal mulai</span>
            <input
                class="input"
                type="date"
                name="estimated_schedule"
                id="estimated_schedule"
                value="{{ old('estimated_schedule') }}"
            >
            <div class="day-preview" id="preview_start" aria-live="polite"></div>
            @error('estimated_schedule')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <label>
            <span>Perkiraan jadwal: tanggal selesai</span>
            <input
                class="input"
                type="date"
                name="estimated_schedule_end"
                id="estimated_schedule_end"
                value="{{ old('estimated_schedule_end') }}"
            >
            <div class="day-preview" id="preview_end" aria-live="polite"></div>
            <small class="muted">
                Opsional. Isi tanggal mulai dan tanggal selesai untuk rentang tanggal.
                Kosongkan tanggal selesai apabila kelas hanya berlangsung 1 hari.
                Rentang tanggal tidak boleh sama dengan pengajuan lain untuk mata kuliah dan semester yang sama.
            </small>
            @error('estimated_schedule_end')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        <script>
            // Tanggal selesai tidak boleh sebelum tanggal mulai
            (function () {
                const start = document.getElementById('estimated_schedule');
                const end = document.getElementById('estimated_schedule_end');
                if (!start || !end) return;
                const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

                // Tampilkan hari agar tanggal mudah dikenali, contoh: Selasa, 15 Desember 2026
                function label(v) {
                    if (!v) return '';
                    const p = v.split('-').map(Number);
                    const d = new Date(p[0], p[1] - 1, p[2]);
                    return hari[d.getDay()] + ', ' + d.getDate() + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear();
                }

                function sync() {
                    end.min = start.value || '';
                    document.getElementById('preview_start').textContent = label(start.value);
                    document.getElementById('preview_end').textContent = label(end.value);
                }

                start.addEventListener('change', sync);
                end.addEventListener('change', sync);
                start.addEventListener('input', sync);
                end.addEventListener('input', sync);
                sync();
            })();
        </script>

        {{-- LECTURER --}}
        <label>
            <span>Dosen</span>
            <select class="input" name="lecturer_id" id="lecturer_id" required>
                <option value="">-- Pilih Dosen --</option>

                @foreach($lecturers as $x)
                    <option
                        value="{{ $x->id }}"
                        {{ old('lecturer_id') == $x->id ? 'selected' : '' }}
                    >
                        {{ $x->name }}
                    </option>
                @endforeach
            </select>

            @error('lecturer_id')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- GOOGLE DRIVE LINK --}}
        <label class="wide">
            <span>Link Google Drive</span>

            <input
                class="input"
                type="url"
                name="drive_link"
                value="{{ old('drive_link') }}"
                placeholder="https://drive.google.com/drive/folders/..."
            >

            <small>
                Contoh link:
                https://drive.google.com/drive/folders/1AbCdEfGhIjKlMn
            </small>

            <small>
                Masukkan link Google Drive yang berisi dokumen RPS & SILABUS. Pastikan akses link sudah diatur agar dapat
                dibuka oleh pihak terkait.
            </small>

            @error('drive_link')
                <small class="error">{{ $message }}</small>
            @enderror
        </label>

        {{-- OTHER SUBMISSION DETAILS --}}
        @foreach([
            ['topic', 'Topik'],
            ['practitioner_competency', 'Kompetensi praktisi'],
            ['practitioner_qualification', 'Kualifikasi praktisi'],
            ['partner_needs', 'Kebutuhan mitra'],
            ['notes', 'Catatan'],
        ] as [$field, $label])
            <label class="wide">
                <span>{{ $label }}</span>
                <textarea
                    name="{{ $field }}"
                    placeholder="Masukkan {{ strtolower($label) }}..."
                >{{ old($field) }}</textarea>

                @error($field)
                    <small class="error">{{ $message }}</small>
                @enderror
            </label>
        @endforeach

        <div class="wide">
            <button class="btn primary" type="submit">
                Kirim Pengajuan
            </button>
        </div>
    </form>

    {{-- AUTOMATIC COURSE INFORMATION --}}
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const courseSelect = document.getElementById('course_id');
            const lecturerSelect = document.getElementById('lecturer_id');
            const courseCode = document.getElementById('course_code');
            const credits = document.getElementById('credits');

            // Pasangan matkul-dosen dari tabel course_lecturer
            const courseLecturers = @json($courseLecturers);
            const lecturerCourses = @json($lecturerCourses);

            function updateCourseDetails() {
                const selectedOption =
                    courseSelect.options[courseSelect.selectedIndex];

                if (!selectedOption || !selectedOption.value) {
                    courseCode.value = '';
                    credits.value = '';
                    return;
                }

                courseCode.value = selectedOption.dataset.code || '';
                credits.value = selectedOption.dataset.credits || '';
            }

            function setVisible(option, visible) {
                option.hidden = !visible;
                option.disabled = !visible;
            }

            // Persempit pilihan dosen sesuai matkul, dan matkul sesuai dosen
            function filterOptions() {
                const c = courseSelect.value;
                const l = lecturerSelect.value;

                Array.from(lecturerSelect.options).forEach(function (opt) {
                    if (!opt.value) return;
                    const allowed = courseLecturers[c] || [];
                    setVisible(opt, !c || allowed.map(Number).includes(Number(opt.value)));
                });

                Array.from(courseSelect.options).forEach(function (opt) {
                    if (!opt.value) return;
                    const allowed = lecturerCourses[l] || [];
                    setVisible(opt, !l || allowed.map(Number).includes(Number(opt.value)));
                });
            }

            courseSelect.addEventListener('change', function () {
                const c = courseSelect.value;

                // Reset dosen kalau dosen yang terpilih tidak mengampu matkul ini
                if (c && lecturerSelect.value) {
                    const allowed = (courseLecturers[c] || []).map(Number);
                    if (!allowed.includes(Number(lecturerSelect.value))) {
                        lecturerSelect.value = '';
                    }
                }

                updateCourseDetails();
                filterOptions();
            });

            lecturerSelect.addEventListener('change', function () {
                const l = lecturerSelect.value;

                if (l) {
                    const allowed = (lecturerCourses[l] || []).map(Number);

                    // Reset matkul kalau matkul yang terpilih bukan milik dosen ini
                    if (courseSelect.value && !allowed.includes(Number(courseSelect.value))) {
                        courseSelect.value = '';
                    }

                    // Dosen hanya punya 1 matkul: langsung terisi otomatis
                    if (!courseSelect.value && allowed.length === 1) {
                        courseSelect.value = String(allowed[0]);
                    }
                }

                updateCourseDetails();
                filterOptions();
            });

            // Jalankan saat halaman dibuka (termasuk setelah error validasi)
            updateCourseDetails();
            filterOptions();
        });
    </script>
@endsection
