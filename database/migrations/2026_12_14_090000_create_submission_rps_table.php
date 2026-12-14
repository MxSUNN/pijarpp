<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RPS mini: rencana per pertemuan yang melibatkan praktisi, diisi dosen pengampu.
     */
    public function up(): void
    {
        Schema::create('submission_rps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->unsignedTinyInteger('meeting_no');          // pertemuan ke- (1-16)
            $table->string('topic', 200);                       // topik / materi
            $table->text('sub_cpmk')->nullable();               // capaian pembelajaran pertemuan
            $table->string('method', 150)->nullable();          // metode pembelajaran
            $table->text('practitioner_role')->nullable();      // peran praktisi
            $table->timestamps();

            $table->unique(['submission_id', 'meeting_no']);    // satu baris per pertemuan
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_rps');
    }
};
