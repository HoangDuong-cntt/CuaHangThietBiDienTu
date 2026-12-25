<?php

use Database\Seeders\WarrantyPolicySeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(WarrantyPolicySeeder::class)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Warranty policies may have been edited after migration, so preserve them on rollback.
    }
};
