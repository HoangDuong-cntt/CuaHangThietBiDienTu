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
            if (! Schema::hasColumn('banners', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('placement')
                    ->constrained('categories')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('banners', 'coupon_id')) {
                $table->foreignId('coupon_id')
                    ->nullable()
                    ->after('category_id')
                    ->constrained('coupons')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('banners', 'alt_text')) {
                $table->string('alt_text', 255)->nullable()->after('title');
            }

            if (! Schema::hasColumn('banners', 'mobile_image_url')) {
                $table->string('mobile_image_url', 2048)->nullable()->after('image_url');
            }

            if (! Schema::hasColumn('banners', 'open_in_new_tab')) {
                $table->boolean('open_in_new_tab')->default(false)->after('link_url');
            }

            if (! Schema::hasColumn('banners', 'theme_preset')) {
                $table->string('theme_preset', 32)->nullable()->after('show_overlay');
            }

            if (! Schema::hasColumn('banners', 'bg_color')) {
                $table->string('bg_color', 20)->nullable()->after('theme_preset');
            }

            if (! Schema::hasColumn('banners', 'text_color')) {
                $table->string('text_color', 20)->nullable()->after('bg_color');
            }

            if (! Schema::hasColumn('banners', 'display_delay_seconds')) {
                $table->unsignedTinyInteger('display_delay_seconds')->default(2)->after('expires_at');
            }

            if (! Schema::hasColumn('banners', 'popup_frequency')) {
                $table->string('popup_frequency', 24)->default('once_per_day')->after('display_delay_seconds');
            }

            if (! Schema::hasColumn('banners', 'popup_scope')) {
                $table->string('popup_scope', 16)->default('home')->after('popup_frequency');
            }

            if (! Schema::hasColumn('banners', 'impressions_count')) {
                $table->unsignedBigInteger('impressions_count')->default(0)->after('popup_frequency');
            }

            if (! Schema::hasColumn('banners', 'clicks_count')) {
                $table->unsignedBigInteger('clicks_count')->default(0)->after('impressions_count');
            }
        });

        Schema::table('banners', function (Blueprint $table): void {
            if (! Schema::hasIndex('banners', 'idx_banners_category_active')) {
                $table->index(['category_id', 'is_active'], 'idx_banners_category_active');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            if (Schema::hasIndex('banners', 'idx_banners_category_active')) {
                $table->dropIndex('idx_banners_category_active');
            }

            if (Schema::hasColumn('banners', 'coupon_id')) {
                $table->dropConstrainedForeignId('coupon_id');
            }

            if (Schema::hasColumn('banners', 'category_id')) {
                $table->dropConstrainedForeignId('category_id');
            }

            $columns = array_values(array_filter(
                [
                    'alt_text',
                    'mobile_image_url',
                    'open_in_new_tab',
                    'theme_preset',
                    'bg_color',
                    'text_color',
                    'display_delay_seconds',
                    'popup_frequency',
                    'popup_scope',
                    'impressions_count',
                    'clicks_count',
                ],
                static fn (string $column): bool => Schema::hasColumn('banners', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
