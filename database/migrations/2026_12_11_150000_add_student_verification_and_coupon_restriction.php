<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('coupons', 'is_student_only')) {
            Schema::table('coupons', function (Blueprint $table): void {
                $table->boolean('is_student_only')->default(false)->after('is_active')->index();
            });
        }

        if (! Schema::hasTable('student_verifications')) {
            Schema::create('student_verifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('verification_method', 20)->default('edu_email');
                $table->string('status', 20)->default('pending')->index();
                $table->string('school_name', 180);
                $table->string('student_code', 60)->nullable();
                $table->string('edu_email', 180)->nullable()->index();
                $table->string('otp_code_hash')->nullable();
                $table->timestamp('otp_expires_at')->nullable();
                $table->string('card_image_path', 500)->nullable();
                $table->text('note')->nullable();
                $table->string('rejection_reason', 255)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_verifications');

        if (Schema::hasColumn('coupons', 'is_student_only')) {
            Schema::table('coupons', function (Blueprint $table): void {
                $table->dropIndex(['is_student_only']);
                $table->dropColumn('is_student_only');
            });
        }
    }
};
