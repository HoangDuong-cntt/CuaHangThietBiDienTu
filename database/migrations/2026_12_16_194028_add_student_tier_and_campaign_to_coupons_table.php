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
        Schema::table('coupons', function (Blueprint $table): void {
            $table->string('student_tier', 20)->default('all_students')->after('is_student_only')->index();
            $table->foreignId('campaign_id')
                ->nullable()
                ->after('student_tier')
                ->constrained('marketing_campaigns')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campaign_id');
            $table->dropIndex(['student_tier']);
            $table->dropColumn('student_tier');
        });
    }
};
