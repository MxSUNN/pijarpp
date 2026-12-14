<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesByRole;
use App\Support\SubmissionCompletion;
use App\Models\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    use ScopesByRole;

    private const DIRECTORY_TYPES = ['lecturers', 'practitioners', 'partners', 'study_programs'];
    private const ADMIN_TYPES = ['users', 'master', 'audit', 'recap'];

    // Aturan jam pertemuan: pilihan tiap 30 menit, durasi 1 sampai 3 jam
    private const MEETING_STEP = 30;          // menit
    private const MEETING_MIN = 60;           // menit
    private const MEETING_MAX = 180;          // menit
    private const MEETING_FIRST_START = '07:00';
    private const MEETING_LAST_START = '14:00';
    private const MEETING_LOCATIONS = ['Smart Class', 'A221', 'Multihall'];
    private const ROLES = ['super_admin', 'admin_pijar_suar', 'admin_kerma', 'kaprodi', 'dosen'];

    private const DIRECTORY_ROLES = [
        'lecturers'     => ['super_admin', 'admin_pijar_suar'],
        'practitioners' => ['super_admin', 'admin_pijar_suar'],
        'partners'      => ['super_admin', 'admin_kerma'],
        'study_programs' => ['super_admin', 'admin_pijar_suar'],
    ];

    private const DIRECTORY_FIELDS = [
        'lecturers' => [
            'name' => 'Nama',
            'institution' => 'Institusi',
            'study_program' => 'Program studi',
            'contact' => 'Kontak',
        ],
        'practitioners' => [
            'name' => 'Nama',
            'institution' => 'Institusi',
            'position' => 'Jabatan',
            'competencies' => 'Kompetensi',
            'qualification' => 'Kualifikasi',
            'expertise' => 'Keahlian',
            'contact' => 'Kontak',
        ],
        'partners' => [
            'name' => 'Nama Mitra',
            'institution' => 'Institusi',
            'competencies' => 'Kompetensi Industri',
            'contact' => 'Kontak',
        ],
        'study_programs' => [
            'name' => 'Nama program studi',
            'code' => 'Kode',
            'faculty' => 'Fakultas',
            'head_name' => 'Kaprodi',
            'contact' => 'Kontak',
        ],
    ];

    /* ------------------------------------------------------------------
     | Pengajuan
     * ------------------------------------------------------------------ */

    public function dashboard(Request $r)
    {
        $q = $this->scopedByRole(DB::table('submissions'), $r);
        $subs = (clone $q)->latest()->limit(5)->get();

        return view('portal.dashboard', [
            'submissions' => $subs,
            'stats' => [
                'Pengajuan' => (clone $q)->count(),
                'Disetujui' => (clone $q)->where('approval_status', 'approved')->count(),
                'Perlu revisi' => (clone $q)->where('approval_status', 'revision_required')->count(),
                'Jadwal' => $this->approvedSchedules()->count(),
            ],
        ]);
    }

    public function submissions(Request $request)
    {
        $baseQuery = $this->scopedByRole(
            DB::table('submissions'),
            $request
        );

        // Admin Kerma hanya dapat melihat pengajuan yang disetujui
        if ($request->user()->role === 'admin_kerma') {
            $baseQuery->where('approval_status', 'approved');
        }

        // Filter periode akademik (bawaan: semua periode)
        $periodId = AcademicPeriod::resolveFilter($request->query('period'), false);

        if ($periodId) {
            $baseQuery->where('academic_period_id', $periodId);
        }

        // Menghitung total pengajuan dan jumlah setiap status
        $counts = [
            'total' => (clone $baseQuery)->count(),

            'pending' => (clone $baseQuery)
                ->where('approval_status', 'submitted')
                ->count(),

            'under_review' => (clone $baseQuery)
                ->where('approval_status', 'under_review')
                ->count(),

            'approved' => (clone $baseQuery)
                ->where('approval_status', 'approved')
                ->count(),

            'revision' => (clone $baseQuery)
                ->where('approval_status', 'revision_required')
                ->count(),
        ];

        // Selesai = Approved + jadwal lewat 2 hari + evaluasi praktisi & dosen lengkap.
        // Pengajuan yang Selesai tidak dihitung lagi sebagai Approved.
        $completedIds = SubmissionCompletion::completedIds(
            (clone $baseQuery)->where('approval_status', 'approved')->pluck('id')
        );
        $counts['completed'] = count($completedIds);
        $counts['approved'] -= $counts['completed'];

        // Query untuk tabel pengajuan
        $query = clone $baseQuery;

        if ($request->status === 'completed') {
            $query->whereIn('id', $completedIds ?: [0]);
        } elseif ($request->filled('status')) {
            $query->where('approval_status', $request->status);

            if ($request->status === 'approved') {
                $query->whereNotIn('id', $completedIds);
            }
        }

        if ($request->filled('q')) {
            $keyword = '%' . $request->q . '%';

            $query->where(fn ($x) => $x
                ->where('course_name', 'like', $keyword)
                ->orWhere('code', 'like', $keyword));
        }

        // Pilihan jumlah pengajuan per halaman
        $perPage = (int) $request->input('per_page', 10);

        if (!in_array($perPage, [5, 10], true)) {
            $perPage = 10;
        }

        return view('portal.submissions', [
            'items' => $query->latest()
                ->paginate($perPage)
                ->withQueryString(),

            'counts' => $counts,
            'periods' => AcademicPeriod::options(),
            'periodId' => $periodId,
        ]);
    }

    public function createSubmission(Request $r)
    {
        $user = $r->user();

        $pairs = DB::table('course_lecturer')->get();

        $courseLecturers = $pairs->groupBy('course_id')
            ->map(fn ($g) => $g->pluck('lecturer_id')->values());

        $lecturerCourses = $pairs->groupBy('lecturer_id')
            ->map(fn ($g) => $g->pluck('course_id')->values());

        return view('portal.submission-form', [
            'lecturers' => DB::table('lecturers')
                ->where('is_active', true)
                ->where('study_program', $user->study_program)
                ->orderBy('name')
                ->get(),

            'courses' => DB::table('courses')
                ->where('study_program', $user->study_program)
                ->orderBy('course_name')
                ->get(),

            'courseLecturers' => $courseLecturers,
            'lecturerCourses' => $lecturerCourses,

            // Periode akademik; bawaannya periode yang sedang aktif
            'periods' => AcademicPeriod::options(),
            'activePeriodId' => AcademicPeriod::active()?->id,
        ]);
    }

    public function storeSubmission(Request $r)
    {
        $user = $r->user();

        $d = $r->validate([
            'program_type' => [
                'required',
                Rule::in(['PIJAR', 'SUAR']),
            ],

            'academic_period_id' => [
                'required',
                'integer',
                Rule::exists('academic_periods', 'id'),
            ],

            'class_semester' => ['required', 'integer', 'between:1,8'],

            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'id')
                    ->where('study_program', $user->study_program),
            ],

            'lecturer_id' => [
                'required',
                'integer',
                Rule::exists('lecturers', 'id')
                    ->where('is_active', 1)
                    ->where('study_program', $user->study_program),
            ],

            'topic' => 'nullable',
            'practitioner_competency' => 'nullable',
            'practitioner_qualification' => 'nullable',
            'partner_needs' => 'nullable',
            'estimated_schedule' => 'nullable|date',
            'notes' => 'nullable',
            'drive_link' => 'nullable|url|max:2048',
        ]);

        // Mengambil data mata kuliah yang dipilih
        $course = DB::table('courses')
            ->where('id', $d['course_id'])
            ->where('study_program', $user->study_program)
            ->first();

        abort_unless($course, 403);

        unset($d['course_id']);

        // Informasi mata kuliah diambil otomatis dari database
        $d['course_name'] = $course->course_name;
        $d['course_code'] = $course->course_code;
        $d['credits'] = $course->credits;
        $d['study_program'] = $user->study_program;

        $d += [
            'code' => 'SUB-' . now()->format('YmdHis'),
            'approval_status' => 'submitted',
            'practitioner_status' => 'not_assigned',
            'partner_status' => 'not_assigned',
            'submitted_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('submissions')->insert($d);

        return redirect()->route('portal.submissions')
            ->with('success', 'Pengajuan berhasil dikirim.');
    }

            public function showSubmission(Request $request, int $id)
    {
        $item = $this->scopedByRole(DB::table('submissions'), $request)
            ->where('id', $id)
            ->first();

        abort_unless($item, 404);

        // Semua praktisi yang sudah ditugaskan di pengajuan ini
        $assignedPractitioners = DB::table('submission_practitioner')
            ->join('practitioners', 'practitioners.id', '=', 'submission_practitioner.practitioner_id')
            ->where('submission_practitioner.submission_id', $id)
            ->orderBy('practitioners.name')
            ->get([
                'practitioners.id',
                'practitioners.name',
                'submission_practitioner.id as link_id',
                'submission_practitioner.token',
            ]);

        // Mitra yang sudah ditugaskan (masih satu mitra)
        $assignedPartner = $item->partner_id
            ? DB::table('partners')->find($item->partner_id)
            : null;

        // Praktisi yang sudah mengisi evaluasi
        $evaluatedLinks = DB::table('evaluations')
            ->where('submission_id', $id)
            ->whereNotNull('submission_practitioner_id')
            ->pluck('submission_practitioner_id')
            ->all();

        return view('portal.submission-detail', [
            'item' => $item,
            'assignedPractitioners' => $assignedPractitioners,
            'assignedPartner' => $assignedPartner,
            'evaluatedLinks' => $evaluatedLinks,

            // Aturan jam untuk dropdown pertemuan
            'meetingRules' => [
                'starts' => $this->meetingStartSlots(),
                'step'   => self::MEETING_STEP,
                'min'    => self::MEETING_MIN,
                'max'    => self::MEETING_MAX,
                'locations' => self::MEETING_LOCATIONS,
            ],

            // RPS mini (diisi dosen pengampu)
            'rps' => DB::table('submission_rps')
                ->where('submission_id', $id)
                ->orderBy('meeting_no')
                ->get(),

            // Jadwal pertemuan milik pengajuan ini
            'schedules' => DB::table('schedules')
                ->where('submission_id', $id)
                ->orderBy('date')
                ->orderBy('time')
                ->get(),

            // Dropdown hanya menampilkan praktisi aktif yang belum ditugaskan
            'practitioners' => DB::table('practitioners')
                ->where('is_active', true)
                ->whereNotIn('id', $assignedPractitioners->pluck('id'))
                ->orderBy('name')
                ->get(),

            'partners' => DB::table('partners')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function decide(Request $request, int $id)
    {
        $data = $request->validate([
            'approval_status' => [
                'required',
                Rule::in(['approved', 'revision_required']),
            ],

            // Catatan wajib jika revisi, opsional jika disetujui
            'decision_note' => [
                'required_if:approval_status,revision_required',
                'nullable',
                'string',
            ],
        ]);

        $submission = DB::table('submissions')->find($id);
        abort_unless($submission, 404);

        // Pertemuan (opsional) ikut disimpan lewat tombol yang sama, hanya kalau keputusannya Approved
        $meeting = $data['approval_status'] === 'approved'
            ? $this->meetingFromRequest($request, $submission)
            : null;

        DB::transaction(function () use ($id, $data, $request, $meeting) {
            DB::table('submissions')
                ->where('id', $id)
                ->update($data + [
                    'decided_by' => $request->user()->id,
                    'decided_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($meeting) {
                DB::table('schedules')->insert($meeting);
            }
        });

        return back()->with(
            'success',
            $meeting ? 'Keputusan dan pertemuan tersimpan.' : 'Keputusan tersimpan.'
        );
    }

        public function assign(Request $request, int $id)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['practitioner', 'partner'])],
            'assignee_id' => ['required', 'integer'],
        ]);

        $submission = DB::table('submissions')->find($id);

        // Superadmin boleh menugaskan praktisi sebelum pengajuan Approved
        $canAssignBeforeApproval =
            $request->user()->role === 'super_admin'
            && $data['kind'] === 'practitioner';

        abort_unless(
            $submission && (
                $submission->approval_status === 'approved'
                || $canAssignBeforeApproval
            ),
            422
        );

        $table = $data['kind'] === 'practitioner'
            ? 'practitioners'
            : 'partners';

        $assigneeExists = DB::table($table)
            ->where('id', $data['assignee_id'])
            ->where('is_active', true)
            ->exists();

        abort_unless($assigneeExists, 422, 'Praktisi atau mitra tidak ditemukan atau tidak aktif.');

        // Praktisi: ditambahkan, bukan menimpa
        if ($data['kind'] === 'practitioner') {
            $already = DB::table('submission_practitioner')
                ->where('submission_id', $id)
                ->where('practitioner_id', $data['assignee_id'])
                ->exists();

            abort_if($already, 422, 'Praktisi ini sudah ditugaskan di pengajuan ini.');

            DB::table('submission_practitioner')->insert([
                'submission_id' => $id,
                'practitioner_id' => $data['assignee_id'],
                'token' => Str::random(40),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('submissions')->where('id', $id)->update([
                'practitioner_status' => 'assigned',
                'updated_at' => now(),
            ]);

            return back()->with('success', 'Praktisi ditambahkan.');
        }

        // Mitra: masih satu mitra per pengajuan
        DB::table('submissions')->where('id', $id)->update([
            'partner_id' => $data['assignee_id'],
            'partner_status' => 'assigned',
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Penugasan tersimpan.');
    }

    public function unassignPractitioner(Request $request, int $id, int $link)
    {
        $deleted = DB::table('submission_practitioner')
            ->where('id', $link)
            ->where('submission_id', $id)
            ->delete();

        abort_unless($deleted, 404);

        // Kalau sudah tidak ada praktisi tersisa, kembalikan statusnya
        $stillHas = DB::table('submission_practitioner')
            ->where('submission_id', $id)
            ->exists();

        if (! $stillHas) {
            DB::table('submissions')->where('id', $id)->update([
                'practitioner_status' => 'not_assigned',
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', 'Praktisi dihapus dari pengajuan.');
    }

    /**
     * Data pertemuan dari form keputusan, sudah divalidasi dan siap disimpan.
     * Null kalau kolom pertemuan tidak diisi. Gagal validasi melempar ValidationException
     * (otomatis kembali ke halaman dengan pesan error).
     */
    private function meetingFromRequest(Request $request, object $submission): ?array
    {
        if (!$request->filled('date') && !$request->filled('location') && !$request->filled('title')) {
            return null;
        }

        $data = $request->validate([
            'title'      => ['nullable', 'string', 'max:150'],
            'date'       => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', Rule::in($this->meetingStartSlots())],
            'end_time'   => ['required', 'date_format:H:i'],
            'location'   => ['required', Rule::in(self::MEETING_LOCATIONS)],
        ], [
            'date.required'       => 'Isi tanggal pertemuan, atau kosongkan semua kolom pertemuan.',
            'date.after_or_equal' => 'Tanggal pertemuan tidak boleh sebelum hari ini.',
            'start_time.in'       => 'Pilih jam mulai dari daftar.',
            'location.required'   => 'Pilih lokasi pertemuan.',
            'location.in'         => 'Pilih lokasi dari daftar.',
        ]);

        // Durasi harus 1 sampai 3 jam, kelipatan 30 menit
        $durasi = $this->minutes($data['end_time']) - $this->minutes($data['start_time']);

        if ($durasi < self::MEETING_MIN || $durasi > self::MEETING_MAX || $durasi % self::MEETING_STEP !== 0) {
            throw ValidationException::withMessages([
                'end_time' => 'Jam selesai harus 1 sampai 3 jam setelah jam mulai, tiap 30 menit.',
            ]);
        }

        // Tidak boleh bentrok: pertemuan lain di pengajuan ini pada jam yang beririsan,
        // atau pengajuan lain yang disetujui di ruangan yang sama pada jam yang beririsan
        $bentrok = DB::table('schedules')
            ->join('submissions', 'submissions.id', '=', 'schedules.submission_id')
            ->whereDate('schedules.date', $data['date'])
            ->where(function ($q) use ($submission, $data) {
                $q->where('schedules.submission_id', $submission->id)
                    ->orWhere(function ($q) use ($data) {
                        $q->where('submissions.approval_status', 'approved')
                            ->where('schedules.location', $data['location']);
                    });
            })
            ->get(['schedules.time', 'schedules.location', 'submissions.course_name'])
            ->first(function ($s) use ($data) {
                $range = $this->timeRange($s->time);

                return $range && $data['start_time'] < $range[1] && $range[0] < $data['end_time'];
            });

        if ($bentrok) {
            throw ValidationException::withMessages([
                'date' => "Bentrok dengan {$bentrok->course_name} ({$bentrok->time}, {$bentrok->location}).",
            ]);
        }

        // Aturan SOP PIJAR: satu MK maksimal 7 pertemuan praktisi
        if ($submission->program_type === 'PIJAR'
            && DB::table('schedules')->where('submission_id', $submission->id)->count() >= 7) {
            throw ValidationException::withMessages([
                'date' => 'Satu MK PIJAR maksimal 7 pertemuan praktisi.',
            ]);
        }

        $title = trim(preg_replace('/\s+/', ' ', (string) ($data['title'] ?? '')));

        return [
            'submission_id' => $submission->id,
            'title'         => $title !== '' ? $title : null,
            'course_name'   => $submission->course_name,
            'study_program' => $submission->study_program,
            'date'          => $data['date'],
            'time'          => $data['start_time'] . '–' . $data['end_time'],
            'location'      => $data['location'],
            'is_published'  => true,
            'created_at'    => now(),
            'updated_at'    => now(),
        ];
    }

    /** Pengajuan milik dosen yang login dan sudah disetujui (untuk jadwal & RPS mini). */
    private function ownApprovedSubmission(Request $request, int $id): object
    {
        $submission = $this->scopedByRole(DB::table('submissions'), $request)
            ->where('id', $id)
            ->first();

        abort_unless($submission, 404);
        abort_unless(
            $submission->approval_status === 'approved',
            422,
            'Jadwal dan RPS mini hanya bisa diisi setelah pengajuan disetujui.'
        );

        return $submission;
    }

    /** Dosen menambah pertemuan sendiri; aturan sama dengan form super admin. */
    public function storeLecturerSchedule(Request $request, int $id)
    {
        $submission = $this->ownApprovedSubmission($request, $id);

        $meeting = $this->meetingFromRequest($request, $submission);

        if (!$meeting) {
            return back()->withInput()->withErrors([
                'date' => 'Isi tanggal dan lokasi pertemuan.',
            ]);
        }

        DB::table('schedules')->insert($meeting);
        $this->audit($request, 'create', 'schedules', "Pertemuan ditambahkan dosen untuk pengajuan #{$id}");

        return back()->with('success', 'Pertemuan ditambahkan.');
    }

    /** Simpan satu baris RPS mini (baris pertemuan yang sama akan diperbarui). */
    public function storeRps(Request $request, int $id)
    {
        $this->ownApprovedSubmission($request, $id);

        $data = $request->validateWithBag('rps', [
            'meeting_no'        => ['required', 'integer', 'between:1,16'],
            'topic'             => ['required', 'string', 'max:200'],
            'sub_cpmk'          => ['nullable', 'string', 'max:2000'],
            'method'            => ['nullable', 'string', 'max:150'],
            'practitioner_role' => ['nullable', 'string', 'max:2000'],
        ], [
            'meeting_no.between' => 'Pertemuan ke- harus antara 1 sampai 16.',
            'topic.required'     => 'Isi topik / materi pertemuan.',
        ]);

        $data = array_map(fn ($v) => is_string($v) ? (trim($v) !== '' ? trim($v) : null) : $v, $data);

        DB::table('submission_rps')->updateOrInsert(
            ['submission_id' => $id, 'meeting_no' => $data['meeting_no']],
            $data + ['updated_at' => now(), 'created_at' => now()]
        );

        $this->audit($request, 'update', 'submission_rps', "RPS mini pengajuan #{$id}, pertemuan {$data['meeting_no']} disimpan");

        return back()->with('success', "RPS mini pertemuan {$data['meeting_no']} disimpan.");
    }

    public function destroyRps(Request $request, int $id, int $row)
    {
        $this->ownApprovedSubmission($request, $id);

        $deleted = DB::table('submission_rps')
            ->where('id', $row)
            ->where('submission_id', $id)
            ->delete();

        abort_unless($deleted, 404);

        return back()->with('success', 'Baris RPS mini dihapus.');
    }

    public function destroySchedule(Request $request, int $id, int $schedule)
    {
        $submission = $this->scopedByRole(DB::table('submissions'), $request)
            ->where('id', $id)
            ->first();

        abort_unless($submission, 404);

            if (DB::table('attendances')->where('schedule_id', $schedule)->exists()) {
            return back()->withErrors([
                'date' => 'Pertemuan ini sudah punya data presensi, tidak bisa dihapus.',
            ]);
        }

        $deleted = DB::table('schedules')
            ->where('id', $schedule)
            ->where('submission_id', $id)
            ->delete();

        abort_unless($deleted, 404);

        return back()->with('success', 'Pertemuan dihapus.');
    }

    /* ------------------------------------------------------------------
     | Data master (dosen, praktisi, mitra)
     * ------------------------------------------------------------------ */

    public function directory(Request $request, string $type)
    {
        $this->authorizeDirectory($request, $type);

        $viewData = [
            'type' => $type,
            'fields' => self::DIRECTORY_FIELDS[$type],
            'items' => DB::table($type)->orderBy('name')->get(),
        ];

        if ($type === 'lecturers') {
            // Mata kuliah per dosen (untuk kolom di tabel)
            $viewData['courseMap'] = DB::table('course_lecturer')
                ->join('courses', 'courses.id', '=', 'course_lecturer.course_id')
                ->select('course_lecturer.lecturer_id', 'courses.course_name', 'courses.credits')
                ->orderBy('courses.course_name')
                ->get()
                ->groupBy('lecturer_id');

            // Semua mata kuliah (untuk pilihan di form tambah dosen)
            $viewData['courses'] = DB::table('courses')
                ->orderBy('study_program')
                ->orderBy('course_name')
                ->get();

            // Pilihan program studi (dropdown)
            $viewData['studyPrograms'] = $this->studyPrograms();

            // Filter mata kuliah
            $courseFilter = $request->query('course');

            $courseFilter = is_string($courseFilter)
                && (
                    $courseFilter === 'none'
                    || $viewData['courses']->contains(
                        fn ($c) => (string) $c->id === $courseFilter
                    )
                )
                    ? $courseFilter
                    : null;

            if ($courseFilter !== null) {
                $lecturerIds = DB::table('course_lecturer')
                    ->when(
                        $courseFilter !== 'none',
                        fn ($q) => $q->where('course_id', $courseFilter)
                    )
                    ->pluck('lecturer_id');

                $viewData['items'] = $courseFilter === 'none'
                    ? $viewData['items']->whereNotIn('id', $lecturerIds)
                    : $viewData['items']->whereIn('id', $lecturerIds);
            }

            $viewData['courseFilter'] = $courseFilter;
        }

        return view('portal.directory', $viewData);
    }

    public function saveDirectory(Request $request, string $type, ?int $id = null)
    {
        $this->authorizeDirectory($request, $type);

        $rules = [
            'name' => $type === 'study_programs'
                ? ['required', 'max:100', Rule::unique('study_programs', 'name')->ignore($id)]
                : 'required|max:150',
            'code' => 'nullable|max:20',
            'faculty' => 'nullable|max:150',
            'head_name' => 'nullable|max:150',
            'institution' => 'nullable|max:150',

            'study_program' => $type === 'lecturers'
                ? ['required', 'max:100', Rule::in($this->studyPrograms())]
                : 'nullable|max:100',

            'position' => 'nullable|max:100',
            'competencies' => 'nullable',
            'qualification' => 'nullable',
            'expertise' => 'nullable',
            'contact' => 'nullable|max:150',
            'industry' => 'nullable|max:150',
            'contact_name' => 'nullable|max:150',
            'account_password' => 'nullable|min:8',
            'course_ids' => 'nullable|array|max:4',
            'course_ids.*' => 'integer|exists:courses,id',
        ];

        $allowedFields = array_keys(self::DIRECTORY_FIELDS[$type]);

        $validated = $request->validate($rules, [
            'course_ids.max' => 'Satu dosen maksimal mengampu 4 mata kuliah.',
            'name.unique' => 'Program studi dengan nama ini sudah ada.',
        ]);

        // Mata kuliah yang dipilih harus milik program studi dosen ini
        $courseIds = array_values(array_unique($validated['course_ids'] ?? []));

        if ($type === 'lecturers' && $courseIds) {
            $cocok = DB::table('courses')
                ->whereIn('id', $courseIds)
                ->where('study_program', $validated['study_program'])
                ->count();

            if ($cocok !== count($courseIds)) {
                return back()
                    ->withErrors([
                        'course_ids' => 'Mata kuliah harus sesuai dengan program studi dosen.',
                    ])
                    ->withInput();
            }
        }

        $data = collect($validated)->only($allowedFields);

        // Tambah baru: buang field kosong.
        // Edit: field kosong tetap disimpan.
        if (!$id) {
            $data = $data->filter(
                fn ($value) => $value !== null && $value !== ''
            );
        }

        $data = $data->all();
        $data['is_active'] = $request->boolean('is_active');
        $data['updated_at'] = now();

        if ($id) {
            abort_unless(DB::table($type)->where('id', $id)->exists(), 404);

            // Ganti password akun dosen yang terhubung (kalau diisi)
            $newPassword = $validated['account_password'] ?? null;

            if ($type === 'lecturers' && !empty($newPassword)) {
                $account = DB::table('users')
                    ->where('lecturer_id', $id)
                    ->where('role', 'dosen')
                    ->first();

                if (!$account) {
                    return back()
                        ->withErrors([
                            'account_password' => 'Dosen ini belum punya akun login yang terhubung.',
                        ])
                        ->withInput();
                }

                DB::table('users')->where('id', $account->id)->update([
                    'password' => Hash::make($newPassword),
                    'updated_at' => now(),
                ]);

                $this->audit(
                    $request,
                    'update',
                    'users',
                    "Password akun dosen #{$account->id} diganti"
                );
            }

            DB::table($type)->where('id', $id)->update($data);

            if ($type === 'lecturers' && $request->boolean('has_courses')) {
                $this->syncLecturerCourses($id, $courseIds);
            }

            $this->audit($request, 'update', $type, "Data #{$id} diperbarui");
        } else {
            $newId = DB::table($type)->insertGetId(
                $data + ['created_at' => now()]
            );

            if ($type === 'lecturers' && $courseIds) {
                $this->syncLecturerCourses($newId, $courseIds);
            }

            $this->audit($request, 'create', $type, 'Data ditambahkan');
        }

        return redirect()->route('portal.directory', $type)
            ->with('success', 'Data berhasil disimpan.');
    }

    public function editDirectory(Request $request, string $type, int $id)
    {
        $this->authorizeDirectory($request, $type);

        $item = DB::table($type)->where('id', $id)->first();
        abort_unless($item, 404);

        // Akun login yang terhubung (khusus dosen)
        $account = $type === 'lecturers'
            ? DB::table('users')
                ->where('lecturer_id', $id)
                ->where('role', 'dosen')
                ->first()
            : null;

        $viewData = [
            'type' => $type,
            'item' => $item,
            'fields' => self::DIRECTORY_FIELDS[$type],
            'account' => $account,
        ];

        if ($type === 'lecturers') {
            $viewData['courses'] = DB::table('courses')
                ->orderBy('study_program')
                ->orderBy('course_name')
                ->get();

            $viewData['selectedCourseIds'] = DB::table('course_lecturer')
                ->where('lecturer_id', $id)
                ->pluck('course_id')
                ->all();

            $viewData['studyPrograms'] = $this->studyPrograms();
        }

        return view('portal.directory-edit', $viewData);
    }

    public function toggleDirectory(Request $request, string $type, int $id)
    {
        $this->authorizeDirectory($request, $type);

        $item = DB::table($type)->where('id', $id)->first();
        abort_unless($item, 404);

        DB::table($type)->where('id', $id)->update([
            'is_active' => !$item->is_active,
            'updated_at' => now(),
        ]);

        $this->audit(
            $request,
            'update',
            $type,
            "Data #{$id} " . ($item->is_active ? 'dinonaktifkan' : 'diaktifkan')
        );

        return back()->with(
            'success',
            $item->is_active ? 'Data dinonaktifkan.' : 'Data diaktifkan.'
        );
    }

    public function destroyDirectory(Request $request, string $type, int $id)
    {
        // Baru tersedia untuk Data Dosen
        abort_unless($type === 'lecturers', 404);

        $lecturer = DB::table('lecturers')->where('id', $id)->first();
        abort_unless($lecturer, 404);

        // Dosen yang sudah dipakai pengajuan tidak bisa dihapus
        if (DB::table('submissions')->where('lecturer_id', $id)->exists()) {
            return back()->withErrors([
                'delete' => "Dosen {$lecturer->name} tidak bisa dihapus karena memiliki data pengajuan. Gunakan Nonaktifkan.",
            ]);
        }

        $unlinked = DB::transaction(function () use ($request, $lecturer, $id) {
            DB::table('course_lecturer')->where('lecturer_id', $id)->delete();

            $unlinked = DB::table('users')
                ->where('lecturer_id', $id)
                ->update([
                    'lecturer_id' => null,
                    'updated_at' => now(),
                ]);

            DB::table('lecturers')->where('id', $id)->delete();

            $this->audit(
                $request,
                'delete',
                'lecturers',
                "Dosen #{$id} dihapus: {$lecturer->name} (" .
                ($lecturer->contact ?? '-') . ", {$lecturer->study_program})"
            );

            return $unlinked;
        });

        return back()->with(
            'success',
            "Dosen {$lecturer->name} dihapus." .
            ($unlinked ? ' Akun loginnya masih ada di Pengguna & Role.' : '')
        );
    }

    /* ------------------------------------------------------------------
     | Jadwal
     * ------------------------------------------------------------------ */

    public function schedules(Request $request)
    {
        $user = $request->user();

        // Filter periode akademik (bawaan: semua periode)
        $periodId = AcademicPeriod::resolveFilter($request->query('period'), false);

        $items = $this->approvedSchedules()
            ->when($periodId, fn ($q) => $q->where('submissions.academic_period_id', $periodId))
            ->leftJoin('lecturers', 'lecturers.id', '=', 'submissions.lecturer_id')
            ->select(
                'schedules.id',
                'schedules.submission_id',
                'schedules.title',
                'schedules.date',
                'schedules.time',
                'schedules.location',
                'submissions.code as submission_code',
                'submissions.program_type',
                'submissions.course_name',
                'submissions.study_program',
                'submissions.lecturer_id',
                'lecturers.name as lecturer_name'
            )
            ->orderBy('schedules.date')
            ->orderBy('schedules.time')
            ->get();

        $practitioners = DB::table('submission_practitioner')
            ->join('practitioners', 'practitioners.id', '=', 'submission_practitioner.practitioner_id')
            ->whereIn('submission_practitioner.submission_id', $items->pluck('submission_id')->unique())
            ->orderBy('practitioners.name')
            ->get(['submission_practitioner.submission_id', 'practitioners.name'])
            ->groupBy('submission_id');

        // Tautan ke pengajuan hanya untuk yang boleh membukanya (sama dengan aturan scopedByRole)
        $items->each(function ($s) use ($user, $practitioners) {
            $s->practitioner_names = ($practitioners[$s->submission_id] ?? collect())->pluck('name')->unique()->values()->all();
            $range = $this->timeRange($s->time);
            $s->duration = $range ? $this->minutes($range[1]) - $this->minutes($range[0]) : null;
            // Tanda TERDEKAT: hari ini sampai 3 hari ke depan
            $s->days_left = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($s->date)->startOfDay(), false);
            $s->can_open = match ($user->role) {
                'kaprodi' => $s->study_program === $user->study_program,
                'dosen'   => (int) $s->lecturer_id === (int) $user->lecturer_id,
                default   => true,
            };
        });

        $today = now()->toDateString();

        // Pilihan rentang di kanan atas (minggu dihitung Senin sampai Minggu)
        $ranges = [
            'semua'       => ['Semua', null, null],
            'minggu-ini'  => ['Minggu ini', now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
            'minggu-depan' => ['Minggu depan', now()->addWeek()->startOfWeek()->toDateString(), now()->addWeek()->endOfWeek()->toDateString()],
            'bulan-depan' => ['Bulan depan', now()->startOfMonth()->addMonthNoOverflow()->toDateString(), now()->startOfMonth()->addMonthNoOverflow()->endOfMonth()->toDateString()],
        ];
        $range = array_key_exists($request->query('rentang'), $ranges) ? $request->query('rentang') : 'semua';
        [, $from, $to] = $ranges[$range];

        if ($from) {
            $items = $items->filter(fn ($s) => $s->date >= $from && $s->date <= $to)->values();
        }

        return view('portal.schedules', [
            'upcoming' => $items->filter(fn ($s) => $s->date >= $today)->values(),
            'past'     => $items->filter(fn ($s) => $s->date < $today)->sortByDesc('date')->values(),
            'ranges'   => array_map(fn ($r) => $r[0], $ranges),
            'range'    => $range,
            'period'   => $from ? [$from, $to] : null,
            'periodOptions' => AcademicPeriod::options(),
            'periodId' => $periodId,
        ]);
    }

    /**
     * Jadwal yang resmi: hanya milik pengajuan yang sudah disetujui super admin.
     * Kalau pengajuan diubah ke revisi, jadwalnya otomatis tidak tampil.
     */
    private function approvedSchedules()
    {
        return DB::table('schedules')
            ->join('submissions', 'submissions.id', '=', 'schedules.submission_id')
            ->where('submissions.approval_status', 'approved');
    }

    /** Pilihan jam mulai pertemuan: 07:00, 07:30, ... 14:00 */
    private function meetingStartSlots(): array
    {
        $slots = [];

        for ($m = $this->minutes(self::MEETING_FIRST_START); $m <= $this->minutes(self::MEETING_LAST_START); $m += self::MEETING_STEP) {
            $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        }

        return $slots;
    }

    private function minutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm) + [1 => 0]);

        return $h * 60 + $m;
    }

    /** "09:00–11:30" / "09.00 - 11.30" menjadi ['09:00', '11:30'], atau null kalau tidak terbaca. */
    private function timeRange(?string $time): ?array
    {
        if (!preg_match('/(\d{1,2})[.:](\d{2})\s*[-–]\s*(\d{1,2})[.:](\d{2})/u', (string) $time, $m)) {
            return null;
        }

        return [sprintf('%02d:%s', $m[1], $m[2]), sprintf('%02d:%s', $m[3], $m[4])];
    }

    /* ------------------------------------------------------------------
     | Bahan mengajar
     * ------------------------------------------------------------------ */

    public function materials(Request $request)
    {
        $query = DB::table('submissions')
            ->where('approval_status', 'approved');

        $this->scopedByRole($query, $request);

        $items = $query
            ->leftJoin(
                'teaching_materials',
                'submissions.id',
                '=',
                'teaching_materials.submission_id'
            )
            ->select(
                'submissions.*',
                'teaching_materials.status as material_status',
                'teaching_materials.id as material_id'
            )
            ->get();

        return view('portal.materials', ['items' => $items]);
    }

    public function editMaterial(Request $request, int $submission)
    {
        $item = $this->scopedByRole(DB::table('submissions'), $request)
            ->where('id', $submission)
            ->where('approval_status', 'approved')
            ->first();

        abort_unless($item, 404);

        return view('portal.material-form', [
            'submission' => $item,
            'material' => DB::table('teaching_materials')
                ->where('submission_id', $submission)
                ->first(),
        ]);
    }

    public function saveMaterial(Request $request, int $submission)
    {
        $exists = $this->scopedByRole(DB::table('submissions'), $request)
            ->where('id', $submission)
            ->where('approval_status', 'approved')
            ->exists();

        abort_unless($exists, 404);

        $data = $request->validate([
            'lesson_plan_url' => 'required|url',
            'presentation_url' => 'required|url',
            'assignment_url' => 'required|url',
            'reference_url' => 'required|url',
            'notes' => 'nullable',
        ]);

        $data += [
            'submission_id' => $submission,
            'status' => $request->has('submit') ? 'submitted' : 'draft',
            'updated_by' => $request->user()->name,
            'updated_at' => now(),
        ];

        DB::table('teaching_materials')->updateOrInsert(
            ['submission_id' => $submission],
            $data + ['created_at' => now()]
        );

        return redirect()
            ->route('portal.materials')
            ->with('success', 'Bahan mengajar tersimpan.');
    }

    /* ------------------------------------------------------------------
     | Panduan
     * ------------------------------------------------------------------ */

    public function documents()
    {
        return view('portal.documents', [
            'items' => DB::table('documents')->latest()->get(),
        ]);
    }

    public function storeDocument(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|max:150',
            'category' => 'required|max:80',
            'drive_url' => 'required|url',
            'description' => 'nullable',
        ]);

        DB::table('documents')->insert($data + [
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Dokumen ditambahkan.');
    }

    /* ------------------------------------------------------------------
     | Administrasi (super admin)
     * ------------------------------------------------------------------ */

    public function administration(Request $request, string $type)
    {
        abort_unless(in_array($type, self::ADMIN_TYPES, true), 404);

        // Filter role di tabel pengguna
        $roleFilter = $request->query('role');
        $roleFilter = in_array($roleFilter, self::ROLES, true)
            ? $roleFilter
            : null;

        $items = match ($type) {
            'users' => DB::table('users')
                ->when(
                    $roleFilter,
                    fn ($q) => $q->where('role', $roleFilter)
                )
                ->orderByRaw(
                    "CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END"
                )
                ->orderBy('name')
                ->get(),

            'master' => DB::table('master_data')
                ->orderBy('category')
                ->get(),

            'audit' => DB::table('audit_logs')
                ->latest()
                ->limit(100)
                ->get(),

            default => DB::table('submissions')
                ->selectRaw(
                    "study_program, count(*) total, sum(approval_status = 'approved') approved"
                )
                ->groupBy('study_program')
                ->get(),
        };

        return view('portal.administration', [
            'type' => $type,
            'items' => $items,
            'studyPrograms' => $type === 'users'
                ? $this->studyPrograms()
                : [],
            'roleFilter' => $roleFilter,
        ]);
    }

    public function saveAdministration(Request $request, string $type)
    {
        $note = null;

        if ($type === 'users') {
            $data = $request->validate([
                'name' => 'required|max:150',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|min:8',
                'role' => ['required', Rule::in(self::ROLES)],
                'study_program' => ['nullable', Rule::in($this->studyPrograms())],
                'lecturer_id' => 'nullable|integer',
            ]);

            // Program studi dan ID dosen hanya berlaku untuk kaprodi dan dosen
            if (!in_array($data['role'], ['kaprodi', 'dosen'], true)) {
                $data['study_program'] = null;
                $data['lecturer_id'] = null;
            } elseif ($data['role'] === 'kaprodi') {
                $data['lecturer_id'] = null;

                if (empty($data['study_program'])) {
                    return back()
                        ->withErrors([
                            'study_program' => 'Program studi wajib diisi untuk akun Kaprodi.',
                        ])
                        ->withInput();
                }
            }

            // Akun dosen harus terhubung ke tabel dosen
            $newLecturer = null;

            if ($data['role'] === 'dosen') {
                if (empty($data['study_program'])) {
                    return back()
                        ->withErrors([
                            'study_program' => 'Program studi wajib diisi untuk akun dosen.',
                        ])
                        ->withInput();
                }

                if (!empty($data['lecturer_id'])) {
                    if (!DB::table('lecturers')
                        ->where('id', $data['lecturer_id'])
                        ->exists()) {
                        return back()
                            ->withErrors([
                                'lecturer_id' => 'ID dosen tidak ditemukan di Data Dosen.',
                            ])
                            ->withInput();
                    }

                    if (DB::table('users')
                        ->where('lecturer_id', $data['lecturer_id'])
                        ->exists()) {
                        return back()
                            ->withErrors([
                                'lecturer_id' => 'ID dosen ini sudah dipakai akun lain.',
                            ])
                            ->withInput();
                    }
                } else {
                    // Cari dosen dengan email yang sama
                    $email = mb_strtolower(trim($data['email']));

                    $lecturerId = DB::table('lecturers')
                        ->where(function ($q) use ($email) {
                            $q->whereRaw('LOWER(email) = ?', [$email])
                                ->orWhereRaw('LOWER(contact) = ?', [$email]);
                        })
                        ->orderByDesc('is_active')
                        ->orderBy('id')
                        ->value('id');

                    if ($lecturerId) {
                        if (DB::table('users')
                            ->where('lecturer_id', $lecturerId)
                            ->exists()) {
                            return back()
                                ->withErrors([
                                    'email' => 'Dosen dengan email ini sudah punya akun.',
                                ])
                                ->withInput();
                        }

                        $data['lecturer_id'] = $lecturerId;
                        $note = 'Akun dihubungkan ke data dosen yang sudah ada.';
                    } else {
                        $newLecturer = [
                            'name' => $data['name'],
                            'email' => $email,
                            'contact' => $email,
                            'study_program' => $data['study_program'],
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        $note = 'Data dosen juga dibuat otomatis di Data Dosen.';
                    }
                }
            }

            $data['password'] = Hash::make($data['password']);
            $data['is_active'] = true;

            DB::transaction(function () use (&$data, $newLecturer) {
                if ($newLecturer) {
                    $data['lecturer_id'] = DB::table('lecturers')
                        ->insertGetId($newLecturer);
                }

                DB::table('users')->insert($data + [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } elseif ($type === 'master') {
            $data = $request->validate([
                'category' => 'required',
                'name' => 'required',
                'description' => 'nullable',
            ]);

            DB::table('master_data')->insert($data + [
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            abort(404);
        }

        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id,
            'action' => 'create',
            'subject' => $type,
            'details' => 'Data ditambahkan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with(
            'success',
            trim('Data administrasi disimpan. ' . $note)
        );
    }

    public function editAdministration(string $type, int $id)
    {
        abort_unless($type === 'users', 404);

        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);

        $courses = collect();
        $selectedCourseIds = [];

        if ($user->role === 'dosen' && $user->lecturer_id) {
            $courses = DB::table('courses')
                ->orderBy('study_program')
                ->orderBy('course_name')
                ->get();

            $selectedCourseIds = DB::table('course_lecturer')
                ->where('lecturer_id', $user->lecturer_id)
                ->pluck('course_id')
                ->all();
        }

        return view('portal.user-edit', [
            'user' => $user,
            'roles' => self::ROLES,
            'courses' => $courses,
            'selectedCourseIds' => $selectedCourseIds,
            'studyPrograms' => $this->studyPrograms(),
        ]);
    }

    public function updateAdministration(Request $request, string $type, int $id)
    {
        abort_unless($type === 'users', 404);

        $existing = DB::table('users')->where('id', $id)->first();
        abort_unless($existing, 404);

        $data = $request->validate([
            'name' => 'required|max:150',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'password' => 'nullable|min:8',
            'role' => ['nullable', Rule::in(self::ROLES)],
            'study_program' => ['nullable', Rule::in($this->studyPrograms())],
            'lecturer_id' => 'nullable|integer',
            'course_ids' => 'nullable|array|max:4',
            'course_ids.*' => 'integer|exists:courses,id',
        ], [
            'course_ids.max' => 'Satu dosen maksimal mengampu 4 mata kuliah.',
        ]);

        // Program studi dan ID dosen hanya berlaku untuk kaprodi dan dosen
        $effectiveRole = $data['role'] ?? $existing->role;

        if (!in_array($effectiveRole, ['kaprodi', 'dosen'], true)) {
            $data['study_program'] = null;
            $data['lecturer_id'] = null;
        } elseif ($effectiveRole === 'kaprodi') {
            $data['lecturer_id'] = null;

            if (empty($data['study_program'])) {
                return back()
                    ->withErrors([
                        'study_program' => 'Program studi wajib diisi untuk akun Kaprodi.',
                    ])
                    ->withInput();
            }
        }

        // course_ids bukan kolom di tabel users
        $courseIds = array_values(array_unique($data['course_ids'] ?? []));
        unset($data['course_ids']);

        // Mata kuliah harus sesuai dengan program studi dosen
        if ($request->boolean('has_courses') && $courseIds) {
            $cocok = DB::table('courses')
                ->whereIn('id', $courseIds)
                ->where(
                    'study_program',
                    $data['study_program'] ?? $existing->study_program ?? ''
                )
                ->count();

            if ($cocok !== count($courseIds)) {
                return back()
                    ->withErrors([
                        'course_ids' => 'Mata kuliah harus sesuai dengan program studi dosen.',
                    ])
                    ->withInput();
            }
        }

        // Password hanya diganti kalau kolomnya diisi
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        // Role akun sendiri tidak boleh diubah
        if ($id === (int) $request->user()->id || empty($data['role'])) {
            unset($data['role']);
        }

        DB::table('users')->where('id', $id)->update(
            $data + ['updated_at' => now()]
        );

        // Simpan mata kuliah yang diampu dosen
        $lecturerIdForCourses = $data['lecturer_id'] ?? $existing->lecturer_id;

        if (
            $effectiveRole === 'dosen'
            && $request->boolean('has_courses')
            && $lecturerIdForCourses
        ) {
            $this->syncLecturerCourses(
                (int) $lecturerIdForCourses,
                $courseIds
            );
        }

        $this->audit(
            $request,
            'update',
            'users',
            "Pengguna #{$id} diperbarui" .
            (!empty($request->password) ? ' (password diganti)' : '')
        );

        return redirect()->route('portal.administration', 'users')
            ->with('success', 'Data pengguna diperbarui.');
    }

    public function toggleAdministration(Request $request, string $type, int $id)
    {
        abort_unless($type === 'users', 404);
        abort_if(
            $id === (int) $request->user()->id,
            403,
            'Tidak bisa menonaktifkan akun sendiri.'
        );

        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);

        DB::table('users')->where('id', $id)->update([
            'is_active' => !$user->is_active,
            'updated_at' => now(),
        ]);

        $this->audit(
            $request,
            'update',
            'users',
            "Pengguna #{$id} " .
            ($user->is_active ? 'dinonaktifkan' : 'diaktifkan')
        );

        return back()->with(
            'success',
            $user->is_active ? 'Akun dinonaktifkan.' : 'Akun diaktifkan.'
        );
    }

    public function destroyAdministration(Request $request, string $type, int $id)
    {
        abort_unless($type === 'users', 404);
        abort_if(
            $id === (int) $request->user()->id,
            403,
            'Tidak bisa menghapus akun sendiri.'
        );

        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);

        // Akun yang pernah mengajukan tidak bisa dihapus
        if (DB::table('submissions')->where('submitted_by', $id)->exists()) {
            return back()->withErrors([
                'delete' => "Akun {$user->name} tidak bisa dihapus karena memiliki data pengajuan. Gunakan Nonaktifkan.",
            ]);
        }

        DB::transaction(function () use ($request, $user, $id) {
            DB::table('users')->where('id', $id)->delete();

            $this->audit(
                $request,
                'delete',
                'users',
                "Akun #{$id} dihapus: {$user->name} ({$user->email}, {$user->role})"
            );
        });

        return back()->with('success', "Akun {$user->name} dihapus.");
    }

    /* ------------------------------------------------------------------
     | Review bahan mengajar
     * ------------------------------------------------------------------ */

    public function reviewMaterial(Request $r, int $submission)
    {
        $item = DB::table('submissions')
            ->where('id', $submission)
            ->first();

        $material = DB::table('teaching_materials')
            ->where('submission_id', $submission)
            ->first();

        abort_unless($item && $material, 404);

        return view('portal.material-review', [
            'submission' => $item,
            'material' => $material,
        ]);
    }

    public function saveReview(Request $r, int $submission)
    {
        $d = $r->validate([
            'status' => [
                'required',
                Rule::in(['complete', 'revision_required']),
            ],

            'review_note' => 'required_if:status,revision_required|nullable|min:5',
        ]);

        $material = DB::table('teaching_materials')
            ->where('submission_id', $submission)
            ->first();

        abort_unless(
            $material && $material->status === 'submitted',
            422
        );

        DB::table('teaching_materials')
            ->where('submission_id', $submission)
            ->update($d + [
                'updated_at' => now(),
            ]);

        DB::table('audit_logs')->insert([
            'user_id' => $r->user()->id,
            'action' => 'review',
            'subject' => 'teaching_materials',
            'details' => 'Laporan pengajuan #' . $submission . ' → ' . $d['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('portal.materials')
            ->with('success', 'Hasil peninjauan tersimpan.');
    }

    /* ------------------------------------------------------------------
     | Helper
     * ------------------------------------------------------------------ */

    /**
     * Daftar program studi yang sudah dikenal sistem:
     * dari mata kuliah, dosen, akun pengguna, dan Data Master.
     */
    private function studyPrograms(): array
    {
        $fromCourses = DB::table('courses')
            ->whereNotNull('study_program')
            ->pluck('study_program');

        $fromLecturers = DB::table('lecturers')
            ->whereNotNull('study_program')
            ->pluck('study_program');

        $fromUsers = DB::table('users')
            ->whereNotNull('study_program')
            ->pluck('study_program');

        $fromMaster = DB::table('master_data')
            ->whereRaw("LOWER(category) IN ('program studi', 'program_studi')")
            ->where('is_active', true)
            ->pluck('name');

        // Data Program Studi (menu Data Master)
        $fromStudyPrograms = DB::table('study_programs')
            ->where('is_active', true)
            ->pluck('name');

        return $fromStudyPrograms
            ->merge($fromCourses)
            ->merge($fromLecturers)
            ->merge($fromUsers)
            ->merge($fromMaster)
            ->map(fn ($v) => trim($v))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function syncLecturerCourses(int $lecturerId, array $courseIds): void
    {
        DB::transaction(function () use ($lecturerId, $courseIds) {
            DB::table('course_lecturer')
                ->where('lecturer_id', $lecturerId)
                ->delete();

            foreach ($courseIds as $courseId) {
                DB::table('course_lecturer')->insert([
                    'course_id' => $courseId,
                    'lecturer_id' => $lecturerId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    private function authorizeDirectory(Request $request, string $type): void
    {
        abort_unless(
            in_array($type, self::DIRECTORY_TYPES, true),
            404
        );

        abort_unless(
            in_array(
                $request->user()->role,
                self::DIRECTORY_ROLES[$type],
                true
            ),
            403
        );
    }

    private function audit(
        Request $request,
        string $action,
        string $subject,
        string $details
    ): void {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject' => $subject,
            'details' => $details,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
