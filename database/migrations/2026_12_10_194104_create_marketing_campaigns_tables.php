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
        if (! Schema::hasTable('marketing_campaigns')) {
            Schema::create('marketing_campaigns', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 180);
                $table->string('slug', 180)->unique();
                $table->string('badge_text', 60)->nullable();
                $table->string('subtitle', 255)->nullable();
                $table->string('theme_color', 32)->default('rose');
                $table->string('banner_image_url', 2048)->nullable();
                $table->string('link_url', 2048)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'idx_campaigns_active_sort');
            });
        }

        if (! Schema::hasTable('marketing_campaign_products')) {
            Schema::create('marketing_campaign_products', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('promo_badge', 60)->nullable();
                $table->unsignedInteger('stock_limit')->nullable();
                $table->unsignedInteger('sold_count')->default(0);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['campaign_id', 'product_id'], 'uq_campaign_product');
                $table->index(['campaign_id', 'sort_order'], 'idx_campaign_products_sort');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketing_campaign_products');
        Schema::dropIfExists('marketing_campaigns');
    }
};
