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
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('service_appointment_slot_id')->nullable()->change();

            if (! Schema::hasColumn('service_requests', 'issue_category')) {
                $table->string('issue_category', 50)->nullable()->after('service_type');
            }

            if (! Schema::hasColumn('service_requests', 'warranty_approval_status')) {
                $table->string('warranty_approval_status', 20)->nullable()->after('status');
            }

            if (! Schema::hasColumn('service_requests', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('warranty_approval_status');
            }

            if (! Schema::hasColumn('service_requests', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('service_requests', 'reviewed_at')) {
                $table->dateTime('reviewed_at')->nullable()->after('reviewed_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('service_requests', 'reviewed_by')) {
                $table->dropConstrainedForeignId('reviewed_by');
            }

            $columns = array_values(array_filter([
                'issue_category',
                'warranty_approval_status',
                'rejection_reason',
                'reviewed_at',
            ], static fn (string $column): bool => Schema::hasColumn('service_requests', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
