<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notifikasi di dalam website (lonceng + pop-up). Satu baris per penerima.
     */
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40);                  // submission_new, assigned, checklist, decision, schedule_changed
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('url', 500)->nullable();      // halaman tujuan saat diklik
            $table->unsignedBigInteger('submission_id')->nullable();
            $table->timestamp('toasted_at')->nullable(); // sudah pernah tampil sebagai pop-up
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
