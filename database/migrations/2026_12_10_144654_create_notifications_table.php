<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * The notifications table is created by the December 11 migration.
     */
    public function up(): void
    {
        // This migration is intentionally empty to avoid creating the table twice.
    }

    /**
     * Keep the table lifecycle with the migration that creates it.
     */
    public function down(): void
    {
        // The December 11 migration owns the notifications table.
    }
};
