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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('inventory_reservation_status', 20)->nullable()->index();
            $table->timestamp('inventory_reservation_expires_at')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['inventory_reservation_status']);
            $table->dropIndex(['inventory_reservation_expires_at']);
            $table->dropColumn([
                'inventory_reservation_status',
                'inventory_reservation_expires_at',
            ]);
        });
    }
};
