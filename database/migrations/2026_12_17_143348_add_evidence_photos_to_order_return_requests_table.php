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
            $table->json('evidence_photos')->nullable()->after('reason');
            $table->string('customer_tracking_code', 100)->nullable()->after('evidence_photos');
            $table->unsignedInteger('loyalty_points_clawed_back')->default(0)->after('loyalty_points_refunded');
            $table->timestamp('cancelled_at')->nullable()->after('refunded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table): void {
            $table->dropColumn([
                'evidence_photos',
                'customer_tracking_code',
                'loyalty_points_clawed_back',
                'cancelled_at',
            ]);
        });
    }
};
