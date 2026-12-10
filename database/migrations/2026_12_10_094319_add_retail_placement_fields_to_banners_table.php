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
            if (! Schema::hasColumn('banners', 'placement')) {
                $table->string('placement', 32)->default('hero_main')->after('id');
            }

            if (! Schema::hasColumn('banners', 'tab_label')) {
                $table->string('tab_label', 80)->nullable()->after('title');
            }

            if (! Schema::hasColumn('banners', 'cta_text')) {
                $table->string('cta_text', 60)->nullable()->after('link_url');
            }

            if (! Schema::hasColumn('banners', 'show_overlay')) {
                $table->boolean('show_overlay')->default(true)->after('sort_order');
            }

            if (! Schema::hasColumn('banners', 'starts_at')) {
                $table->timestamp('starts_at')->nullable()->after('is_active');
            }

            if (! Schema::hasColumn('banners', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('starts_at');
            }
        });

        Schema::table('banners', function (Blueprint $table): void {
            if (! Schema::hasIndex('banners', 'idx_banners_placement_active')) {
                $table->index(['placement', 'is_active', 'sort_order'], 'idx_banners_placement_active');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            if (Schema::hasIndex('banners', 'idx_banners_placement_active')) {
                $table->dropIndex('idx_banners_placement_active');
            }

            $columns = array_values(array_filter(
                ['placement', 'tab_label', 'cta_text', 'show_overlay', 'starts_at', 'expires_at'],
                static fn (string $column): bool => Schema::hasColumn('banners', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
