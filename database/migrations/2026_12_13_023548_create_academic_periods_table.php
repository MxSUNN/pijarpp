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
    Schema::create('academic_periods', function (Blueprint $table) {
        $table->id();
        $table->string('academic_year', 9);              // contoh: 2026/2027
        $table->enum('term', ['ganjil', 'genap']);
        $table->boolean('is_active')->default(false);    // penanda periode berjalan
        $table->date('start_date')->nullable();
        $table->date('end_date')->nullable();
        $table->timestamps();

        $table->unique(['academic_year', 'term']);       // cegah periode dobel
    });
    }

    public function down(): void
    {
    Schema::dropIfExists('academic_periods');
    }
};
