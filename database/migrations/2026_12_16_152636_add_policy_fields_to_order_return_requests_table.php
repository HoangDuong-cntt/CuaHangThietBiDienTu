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
        Schema::table('order_return_requests', function (Blueprint $table) {
            $table->string('request_type', 30)->default('change_of_mind')->after('status');
            $table->decimal('refund_shipping_fee', 15, 2)->default(0)->after('refund_amount');
            $table->unsignedInteger('loyalty_points_refunded')->default(0)->after('refund_shipping_fee');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table) {
            $table->dropColumn(['request_type', 'refund_shipping_fee', 'loyalty_points_refunded']);
        });
    }
};
