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
        Schema::table('order_return_requests', function (Blueprint $table): void {
            $table->foreignId('received_branch_id')
                ->nullable()
                ->constrained('branches')
                ->nullOnDelete();
        });

        Schema::table('order_return_request_items', function (Blueprint $table): void {
            $table->string('inspection_disposition', 30)->nullable();
            $table->text('inspection_note')->nullable();
            $table->json('inspection_photos')->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamp('restocked_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('received_branch_id');
        });

        Schema::table('order_return_request_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('inspected_by');
            $table->dropColumn([
                'inspection_disposition',
                'inspection_note',
                'inspection_photos',
                'inspected_at',
                'restocked_at',
            ]);
        });
    }
};
