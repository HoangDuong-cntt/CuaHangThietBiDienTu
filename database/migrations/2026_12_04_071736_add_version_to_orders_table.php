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
        if (! Schema::hasColumn('orders', 'version')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedInteger('version')->default(1)->after('payment_status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('orders', 'version')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropColumn('version');
            });
        }
    }
};
