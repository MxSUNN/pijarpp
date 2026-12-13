<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();      // contoh: Business Information System
            $table->string('code', 20)->nullable();     // contoh: BIS
            $table->string('faculty', 150)->nullable();
            $table->string('head_name', 150)->nullable(); // nama kaprodi
            $table->string('contact', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Isi awal dari nama program studi yang sudah dipakai di data lain
        $names = collect();
        foreach (['courses', 'lecturers', 'users', 'submissions'] as $table) {
            if (Schema::hasColumn($table, 'study_program')) {
                $names = $names->merge(DB::table($table)->whereNotNull('study_program')->pluck('study_program'));
            }
        }

        $names->map(fn ($n) => trim($n))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n))
            ->sort()
            ->each(fn ($n) => DB::table('study_programs')->insert([
                'name' => $n,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('study_programs');
    }
};
