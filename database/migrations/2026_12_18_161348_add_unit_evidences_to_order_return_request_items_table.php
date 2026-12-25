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
        if (Schema::hasColumn('order_return_request_items', 'unit_evidences')) {
            return;
        }

        Schema::table('order_return_request_items', function (Blueprint $table): void {
            $table->json('unit_evidences')->nullable()->after('quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('order_return_request_items', 'unit_evidences')) {
            return;
        }

        Schema::table('order_return_request_items', function (Blueprint $table): void {
            $table->dropColumn('unit_evidences');
        });
    }
};
