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
        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedSmallInteger('warranty_months_snapshot')->nullable()->after('warranty_expires_at');
        });

        Schema::table('devices', function (Blueprint $table): void {
            $table->string('warranty_code', 12)->nullable()->unique();
            $table->string('status', 20)->default('active');
            $table->timestamp('locked_at')->nullable();
            $table->string('lock_reason')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('replaces_device_id')
                ->nullable()
                ->unique()
                ->constrained('devices')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->dropUnique(['warranty_code']);
            $table->dropConstrainedForeignId('locked_by');
            $table->dropConstrainedForeignId('replaces_device_id');
            $table->dropColumn([
                'warranty_code',
                'status',
                'locked_at',
                'lock_reason',
            ]);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('warranty_months_snapshot');
        });
    }
};
