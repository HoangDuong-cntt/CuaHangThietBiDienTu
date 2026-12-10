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
        Schema::table('banners', function (Blueprint $table): void {
            if (! Schema::hasColumn('banners', 'badge_text')) {
                $table->string('badge_text', 80)->nullable()->after('title');
            }

            if (! Schema::hasColumn('banners', 'subtitle')) {
                $table->string('subtitle', 255)->nullable()->after('badge_text');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['badge_text', 'subtitle'],
                static fn (string $column): bool => Schema::hasColumn('banners', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
