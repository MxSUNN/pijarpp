<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->text('practitioner_competency')->nullable()->change();
            $table->text('practitioner_qualification')->nullable()->change();
            $table->text('partner_needs')->nullable()->change();
            $table->text('notes')->nullable()->change();
            $table->date('estimated_schedule')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->text('practitioner_competency')->nullable(false)->change();
            $table->text('practitioner_qualification')->nullable(false)->change();
            $table->text('partner_needs')->nullable(false)->change();
            $table->text('notes')->nullable(false)->change();
            $table->date('estimated_schedule')->nullable(false)->change();
        });
    }
};