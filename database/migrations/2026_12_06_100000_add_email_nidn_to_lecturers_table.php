<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Email kampus dosen dipakai sebagai kunci saat impor data.
     */
    public function up(): void
    {
        Schema::table('lecturers', function (Blueprint $table) {
            if (! Schema::hasColumn('lecturers', 'email')) {
                $table->string('email', 150)->nullable()->unique()->after('name');
            }

            if (! Schema::hasColumn('lecturers', 'nidn')) {
                $table->string('nidn', 30)->nullable()->after('contact');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lecturers', function (Blueprint $table) {
            if (Schema::hasColumn('lecturers', 'email')) {
                $table->dropColumn('email');
            }

            if (Schema::hasColumn('lecturers', 'nidn')) {
                $table->dropColumn('nidn');
            }
        });
    }
};
