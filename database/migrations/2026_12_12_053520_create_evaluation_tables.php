<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_questions', function (Blueprint $table) {
            $table->id();
            $table->enum('audience', ['dosen', 'praktisi']);
            $table->enum('type', ['scale', 'text']);
            $table->text('question');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->enum('audience', ['dosen', 'praktisi']);

            // Diisi kalau pengisinya praktisi (lewat link token)
            $table->foreignId('submission_practitioner_id')
                ->nullable()
                ->constrained('submission_practitioner')
                ->cascadeOnDelete();

            // Diisi kalau pengisinya dosen (login)
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->timestamp('submitted_at');
            $table->timestamps();

            // Satu praktisi / satu dosen hanya sekali mengisi per pengajuan
            $table->unique(['submission_id', 'submission_practitioner_id']);
            $table->unique(['submission_id', 'user_id']);
        });

        Schema::create('evaluation_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')
                ->constrained('evaluation_questions')
                ->restrictOnDelete();
            $table->unsignedTinyInteger('scale_value')->nullable(); // 1-5
            $table->text('text_value')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'question_id']);
        });

        // Pertanyaan DRAF awal (akan dikoreksi di weekly meeting)
        $questions = [
            'dosen' => [
                ['scale', 'Materi yang dibawakan praktisi relevan dengan mata kuliah.'],
                ['scale', 'Praktisi menyampaikan materi dengan jelas.'],
                ['scale', 'Mahasiswa aktif dan antusias selama kelas.'],
                ['scale', 'Waktu pelaksanaan kelas sudah cukup.'],
                ['scale', 'Koordinasi dengan unit PIJAR berjalan baik.'],
                ['text',  'Saran atau catatan.'],
            ],
            'praktisi' => [
                ['scale', 'Informasi dan persiapan dari dosen/PIJAR sebelum kelas memadai.'],
                ['scale', 'Fasilitas dan ruang kelas mendukung.'],
                ['scale', 'Mahasiswa menunjukkan keterlibatan yang baik.'],
                ['scale', 'Pelaksanaan kelas sesuai rencana yang disepakati.'],
                ['text',  'Saran atau catatan.'],
            ],
        ];

        foreach ($questions as $audience => $items) {
            foreach ($items as $i => [$type, $text]) {
                DB::table('evaluation_questions')->insert([
                    'audience' => $audience,
                    'type' => $type,
                    'question' => $text,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_answers');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('evaluation_questions');
    }
};