<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('type', 'App\\Notifications\\MaintenanceReminderNotification')
                ->delete();
        }

        Schema::dropIfExists('maintenance_notification_preferences');
        Schema::dropIfExists('maintenance_reminders');
        Schema::dropIfExists('maintenance_reminder_policies');
    }

    public function down(): void
    {
        Schema::create('maintenance_reminder_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('reminder_type', 32);
            $table->unsignedSmallInteger('interval_months')->nullable();
            $table->unsignedSmallInteger('lead_days')->default(0);
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();

            $table->unique(['category_id', 'reminder_type']);
            $table->index(['is_enabled', 'reminder_type']);
        });

        Schema::create('maintenance_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('maintenance_reminder_policy_id')
                ->constrained('maintenance_reminder_policies')
                ->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->date('due_date');
            $table->string('status', 20)->default('processing');
            $table->json('channels');
            $table->timestamp('claimed_at');
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(
                ['maintenance_reminder_policy_id', 'device_id', 'due_date'],
                'maintenance_reminders_policy_device_due_unique',
            );
            $table->index(['status', 'claimed_at']);
        });

        Schema::create('maintenance_notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('reminders_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('in_app_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            $table->timestamps();
        });
    }
};
