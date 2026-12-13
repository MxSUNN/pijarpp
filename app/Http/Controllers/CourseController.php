<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Data Mata Kuliah (menu Data Master).
 * Dipakai staf untuk menambah/mengubah mata kuliah satu per satu,
 * tanpa harus lewat fitur Impor.
 */
class CourseController extends Controller
{
    public function index(Request $request)
    {
        $prodi = $request->query('prodi');
        $prodi = is_string($prodi) && $prodi !== '' ? $prodi : null;

        $items = DB::table('courses')
            ->when($prodi, fn ($q) => $q->where('study_program', $prodi))
            ->orderBy('study_program')
            ->orderBy('course_name')
            ->get();

        return view('portal.courses', [
            'items'         => $items,
            'studyPrograms' => $this->studyPrograms(),
            'prodiFilter'   => $prodi,
            'lecturerCount' => $this->lecturerCounts(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $id = DB::table('courses')->insertGetId($data + [
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->audit(
            $request,
            'create',
            'courses',
            "Mata kuliah #{$id} ditambahkan: {$data['course_code']} - {$data['course_name']} ({$data['study_program']})"
        );

        return redirect()
            ->route('portal.courses.index', ['prodi' => $data['study_program']])
            ->with('success', "Mata kuliah {$data['course_name']} berhasil ditambahkan.");
    }

    public function edit(int $id)
    {
        $course = DB::table('courses')->where('id', $id)->first();
        abort_unless($course, 404);

        return view('portal.course-edit', [
            'course'        => $course,
            'studyPrograms' => $this->studyPrograms(),
            'lecturerCount' => $this->lecturerCounts()[$id] ?? 0,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $course = DB::table('courses')->where('id', $id)->first();
        abort_unless($course, 404);

        $data = $this->validated($request, $id);

        // Dosen hanya boleh mengampu mata kuliah di prodinya sendiri,
        // jadi prodi tidak boleh dipindah selama masih ada dosen yang terhubung.
        $linked = $this->lecturerCounts()[$id] ?? 0;

        if ($data['study_program'] !== $course->study_program && $linked > 0) {
            return back()
                ->withErrors([
                    'study_program' => "Program studi tidak bisa diubah karena mata kuliah ini masih diampu {$linked} dosen. Lepaskan dulu dari Data Dosen.",
                ])
                ->withInput();
        }

        DB::table('courses')->where('id', $id)->update($data + ['updated_at' => now()]);

        $this->audit(
            $request,
            'update',
            'courses',
            "Mata kuliah #{$id} diperbarui: {$data['course_code']} - {$data['course_name']}"
        );

        return redirect()
            ->route('portal.courses.index', ['prodi' => $data['study_program']])
            ->with('success', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id)
    {
        $course = DB::table('courses')->where('id', $id)->first();
        abort_unless($course, 404);

        if (($this->lecturerCounts()[$id] ?? 0) > 0) {
            return back()->withErrors([
                'delete' => "Mata kuliah {$course->course_name} tidak bisa dihapus karena masih diampu dosen. Lepaskan dulu dari Data Dosen.",
            ]);
        }

        // Pengajuan menyimpan salinan kode mata kuliah
        if (DB::table('submissions')->where('course_code', $course->course_code)->exists()) {
            return back()->withErrors([
                'delete' => "Mata kuliah {$course->course_name} tidak bisa dihapus karena sudah dipakai pada data pengajuan.",
            ]);
        }

        DB::table('courses')->where('id', $id)->delete();

        $this->audit(
            $request,
            'delete',
            'courses',
            "Mata kuliah #{$id} dihapus: {$course->course_code} - {$course->course_name} ({$course->study_program})"
        );

        return back()->with('success', "Mata kuliah {$course->course_name} dihapus.");
    }

    /* ------------------------------------------------------------------ */

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        // Rapikan spasi dulu supaya "IS101 " dan "IS101" dianggap sama
        $request->merge([
            'course_code'   => trim((string) $request->input('course_code')),
            'course_name'   => trim((string) $request->input('course_name')),
            'study_program' => trim((string) $request->input('study_program')),
        ]);

        return $request->validate([
            'study_program' => ['required', 'max:255', Rule::in($this->studyPrograms())],
            'course_code'   => ['required', 'max:50', Rule::unique('courses', 'course_code')->ignore($ignoreId)],
            'course_name'   => ['required', 'max:255'],
            'credits'       => ['required', 'integer', 'between:1,10'],
        ], [
            'study_program.in'     => 'Pilih program studi dari daftar.',
            'course_code.unique'   => 'Kode mata kuliah ini sudah dipakai.',
            'credits.between'      => 'SKS harus berupa angka 1 sampai 10.',
        ], [
            'study_program' => 'program studi',
            'course_code'   => 'kode mata kuliah',
            'course_name'   => 'nama mata kuliah',
            'credits'       => 'SKS',
        ]);
    }

    /** Jumlah dosen per mata kuliah: [course_id => jumlah] */
    private function lecturerCounts(): array
    {
        return DB::table('course_lecturer')
            ->select('course_id', DB::raw('COUNT(*) as total'))
            ->groupBy('course_id')
            ->pluck('total', 'course_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /** Program studi aktif (Data Program Studi) + yang sudah dipakai mata kuliah lama */
    private function studyPrograms(): array
    {
        return DB::table('study_programs')
            ->where('is_active', true)
            ->pluck('name')
            ->merge(DB::table('courses')->whereNotNull('study_program')->pluck('study_program'))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function audit(Request $request, string $action, string $subject, string $details): void
    {
        DB::table('audit_logs')->insert([
            'user_id'    => $request->user()->id,
            'action'     => $action,
            'subject'    => $subject,
            'details'    => $details,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
