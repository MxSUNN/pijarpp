<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicPeriod extends Model
{
    protected $fillable = [
        'academic_year',
        'term',
        'is_active',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    // Periode yang sedang berjalan (null kalau belum ada yang diaktifkan)
    public static function active(): ?self
    {
        return static::where('is_active', true)->first();
    }

    // Tulisan siap tampil, contoh: "Ganjil 2026/2027"
    public function getLabelAttribute(): string
    {
        return ucfirst($this->term) . ' ' . $this->academic_year;
    }

    // Jadikan periode ini satu-satunya yang aktif
    public function activate(): void
    {
        static::where('is_active', true)->update(['is_active' => false]);
        $this->update(['is_active' => true]);
    }

    /**
     * Semua periode untuk dropdown, terbaru di atas.
     * (Urutan enum: ganjil lalu genap, jadi desc = genap dulu.)
     */
    public static function options()
    {
        return static::orderByDesc('academic_year')->orderByDesc('term')->get();
    }

    /** Peta id => label ("Ganjil 2026/2027"), dipakai tabel dan detail. */
    public static function labels(): array
    {
        static $cache = null;

        return $cache ??= static::options()
            ->mapWithKeys(fn ($p) => [$p->id => $p->label])
            ->all();
    }

    /**
     * Terjemahkan isi ?period=... di URL menjadi id periode untuk memfilter.
     *  - "all"            -> null (semua periode)
     *  - id yang valid    -> id itu
     *  - kosong / salah   -> periode aktif kalau $defaultToActive, selain itu null
     */
    public static function resolveFilter(mixed $raw, bool $defaultToActive = true): ?int
    {
        if ($raw === 'all') {
            return null;
        }

        if (is_string($raw) && ctype_digit($raw) && static::whereKey((int) $raw)->exists()) {
            return (int) $raw;
        }

        return $defaultToActive ? static::active()?->id : null;
    }
}
