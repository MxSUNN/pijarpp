<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
    Schema::table('submissions', function (Blueprint $table) {
        $table->foreignId('academic_period_id')
              ->nullable()
              ->constrained('academic_periods')
              ->nullOnDelete();
        $table->unsignedTinyInteger('class_semester')->nullable();   // 1-8
    });
    }

    public function down(): void
    {
    Schema::table('submissions', function (Blueprint $table) {
        $table->dropConstrainedForeignId('academic_period_id');
        $table->dropColumn('class_semester');
    });
    }
};
