<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_practitioner', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practitioner_id')->constrained()->restrictOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamps();

            // Praktisi yang sama tidak boleh dipasang dua kali di pengajuan yang sama
            $table->unique(['submission_id', 'practitioner_id']);
        });

        // Salin praktisi yang sudah ditugaskan di data lama ke tabel baru
        DB::table('submissions')
            ->whereNotNull('practitioner_id')
            ->get(['id', 'practitioner_id'])
            ->each(function ($row) {
                DB::table('submission_practitioner')->insert([
                    'submission_id' => $row->id,
                    'practitioner_id' => $row->practitioner_id,
                    'token' => Str::random(40),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_practitioner');
    }
};