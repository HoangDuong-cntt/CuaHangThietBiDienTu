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
        Schema::table('student_verifications', function (Blueprint $table): void {
            $table->string('student_type', 20)->default('regular')->after('verification_method')->index();
            $table->unsignedSmallInteger('admission_year')->nullable()->after('student_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_verifications', function (Blueprint $table): void {
            $table->dropIndex(['student_type']);
            $table->dropColumn(['student_type', 'admission_year']);
        });
    }
};
