<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('marketing_campaigns')) {
            Schema::table('marketing_campaigns', function (Blueprint $table) {
                if (! Schema::hasColumn('marketing_campaigns', 'default_discount_type')) {
                    $table->string('default_discount_type', 20)->nullable()->after('theme_color');
                }
                if (! Schema::hasColumn('marketing_campaigns', 'default_discount_value')) {
                    $table->decimal('default_discount_value', 12, 2)->nullable()->after('default_discount_type');
                }
            });
        }

        if (Schema::hasTable('marketing_campaign_products')) {
            Schema::table('marketing_campaign_products', function (Blueprint $table) {
                if (! Schema::hasColumn('marketing_campaign_products', 'discount_type')) {
                    $table->string('discount_type', 20)->nullable()->after('promo_badge');
                }
                if (! Schema::hasColumn('marketing_campaign_products', 'discount_value')) {
                    $table->decimal('discount_value', 12, 2)->nullable()->after('discount_type');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('marketing_campaign_products')) {
            Schema::table('marketing_campaign_products', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('marketing_campaign_products', 'discount_value')) {
                    $columns[] = 'discount_value';
                }
                if (Schema::hasColumn('marketing_campaign_products', 'discount_type')) {
                    $columns[] = 'discount_type';
                }
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('marketing_campaigns')) {
            Schema::table('marketing_campaigns', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('marketing_campaigns', 'default_discount_value')) {
                    $columns[] = 'default_discount_value';
                }
                if (Schema::hasColumn('marketing_campaigns', 'default_discount_type')) {
                    $columns[] = 'default_discount_type';
                }
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
