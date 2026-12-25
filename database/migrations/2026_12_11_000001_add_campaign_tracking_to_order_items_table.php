<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'marketing_campaign_product_id')) {
                $table->foreignId('marketing_campaign_product_id')
                    ->nullable()
                    ->after('product_variant_id')
                    ->constrained('marketing_campaign_products')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('order_items', 'campaign_quantity')) {
                $table->unsignedInteger('campaign_quantity')
                    ->default(0)
                    ->after('marketing_campaign_product_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'marketing_campaign_product_id')) {
                $table->dropConstrainedForeignId('marketing_campaign_product_id');
            }

            if (Schema::hasColumn('order_items', 'campaign_quantity')) {
                $table->dropColumn('campaign_quantity');
            }
        });
    }
};
