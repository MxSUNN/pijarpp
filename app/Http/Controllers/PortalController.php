<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesByRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    use ScopesByRole;

    private const DIRECTORY_TYPES = ['lecturers', 'practitioners', 'partners'];
    private const ADMIN_TYPES = ['users', 'master', 'audit', 'recap'];
    private const ROLES = ['super_admin', 'admin_pijar_suar', 'admin_kerma', 'kaprodi', 'dosen'];

    private const DIRECTORY_ROLES = [
        'lecturers'     => ['super_admin', 'admin_pijar_suar'],
        'practitioners' => ['super_admin', 'admin_pijar_suar'],
        'partners'      => ['super_admin', 'admin_kerma'],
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
            'name' => 'Nama',
            'institution' => 'Institusi',
            'industry' => 'Industri',
            'contact_name' => 'Nama kontak',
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
                'Jadwal' => DB::table('schedules')->count(),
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

        // Query untuk tabel pengajuan
        $query = clone $baseQuery;

        if ($request->filled('status')) {
            $query->where('approval_status', $request->status);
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

        DB::table('submissions')
            ->where('id', $id)
            ->update($data + [
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Keputusan tersimpan.');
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

        public function storeSchedule(Request $request, int $id)
    {
        // scopedByRole memastikan kaprodi hanya bisa mengubah pengajuan prodinya
        $submission = $this->scopedByRole(DB::table('submissions'), $request)
            ->where('id', $id)
            ->first();

        abort_unless($submission, 404);
        abort_unless(
            $submission->approval_status === 'approved',
            422,
            'Jadwal hanya bisa dibuat setelah pengajuan disetujui.'
        );

        $data = $request->validate([
            'date' => ['required', 'date'],
            'time' => ['required', 'string', 'max:50'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        // Aturan SOP PIJAR: satu MK maksimal 7 pertemuan praktisi
        if ($submission->program_type === 'PIJAR') {
            $count = DB::table('schedules')->where('submission_id', $id)->count();

            if ($count >= 7) {
                return back()->withErrors([
                    'date' => 'Satu MK PIJAR maksimal 7 pertemuan praktisi.',
                ]);
            }
        }

        DB::table('schedules')->insert([
            'submission_id' => $id,
            'course_name' => $submission->course_name,
            'study_program' => $submission->study_program,
            'date' => $data['date'],
            'time' => $data['time'],
            'location' => $data['location'],
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Pertemuan ditambahkan.');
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
            'name' => 'required|max:150',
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

    public function schedules()
    {
        return view('portal.schedules', [
            'items' => DB::table('schedules')->orderBy('date')->get(),
        ]);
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

        return $fromCourses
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
