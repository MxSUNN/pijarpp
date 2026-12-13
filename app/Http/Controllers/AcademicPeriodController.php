<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicPeriodController extends Controller
{
    public function index()
    {
        // Jumlah pengajuan per periode
        $usage = DB::table('submissions')
            ->whereNotNull('academic_period_id')
            ->selectRaw('academic_period_id, count(*) as total')
            ->groupBy('academic_period_id')
            ->pluck('total', 'academic_period_id');

        return view('portal.periods.index', [
            'periods' => AcademicPeriod::options(),
            'usage' => $usage,
            // Pengajuan lama yang belum punya periode
            'withoutPeriod' => DB::table('submissions')->whereNull('academic_period_id')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $period = AcademicPeriod::create($data + ['is_active' => false]);

        // Periode pertama otomatis aktif
        if (AcademicPeriod::count() === 1) {
            $period->activate();
        }

        $this->audit($request, 'create', "Periode {$period->label} ditambahkan");

        return redirect()->route('portal.periods.index')
            ->with('success', "Periode {$period->label} ditambahkan.");
    }

    public function update(Request $request, AcademicPeriod $period)
    {
        $period->update($this->validated($request, $period->id));

        $this->audit($request, 'update', "Periode {$period->label} diperbarui");

        return redirect()->route('portal.periods.index')
            ->with('success', "Periode {$period->label} diperbarui.");
    }

    public function activate(Request $request, AcademicPeriod $period)
    {
        DB::transaction(fn () => $period->activate());

        $this->audit($request, 'update', "Periode {$period->label} dijadikan aktif");

        return back()->with('success', "{$period->label} sekarang menjadi periode aktif.");
    }

    /** Masukkan semua pengajuan lama (tanpa periode) ke periode ini. */
    public function adopt(Request $request, AcademicPeriod $period)
    {
        $total = DB::table('submissions')
            ->whereNull('academic_period_id')
            ->update(['academic_period_id' => $period->id]);

        $this->audit($request, 'update', "{$total} pengajuan lama dimasukkan ke periode {$period->label}");

        return back()->with('success', "{$total} pengajuan lama dimasukkan ke {$period->label}.");
    }

    public function destroy(Request $request, AcademicPeriod $period)
    {
        if ($period->is_active) {
            return back()->withErrors([
                'period' => 'Periode aktif tidak bisa dihapus. Aktifkan periode lain dulu.',
            ]);
        }

        $used = DB::table('submissions')
            ->where('academic_period_id', $period->id)
            ->count();

        if ($used > 0) {
            return back()->withErrors([
                'period' => "Periode ini dipakai {$used} pengajuan, jadi tidak bisa dihapus.",
            ]);
        }

        $label = $period->label;
        $period->delete();

        $this->audit($request, 'delete', "Periode {$label} dihapus");

        return back()->with('success', "Periode {$label} dihapus.");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'term' => [
                'required',
                Rule::in(['ganjil', 'genap']),
                Rule::unique('academic_periods')
                    ->where(fn ($q) => $q->where('academic_year', $request->input('academic_year')))
                    ->ignore($ignoreId),
            ],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'academic_year.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'term.unique' => 'Periode ini sudah ada.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        // Tahun kedua harus tepat satu tahun setelah tahun pertama
        [$from, $to] = array_map('intval', explode('/', $data['academic_year']));
        if ($to !== $from + 1) {
            throw ValidationException::withMessages([
                'academic_year' => 'Tahun ajaran harus berurutan, contoh 2026/2027.',
            ]);
        }

        return $data;
    }

    private function audit(Request $request, string $action, string $details): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject' => 'academic_periods',
            'details' => $details,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
