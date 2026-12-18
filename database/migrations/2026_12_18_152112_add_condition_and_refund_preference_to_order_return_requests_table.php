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
            $table->string('preferred_refund_method', 30)->nullable()->after('reason');
            $table->boolean('condition_confirmed')->default(false)->after('preferred_refund_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table): void {
            $table->dropColumn([
                'preferred_refund_method',
                'condition_confirmed',
            ]);
        });
    }
};
