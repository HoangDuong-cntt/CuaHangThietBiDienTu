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
        Schema::table('marketing_campaigns', function (Blueprint $table): void {
            $table->string('campaign_type', 32)->default('hot_sale')->after('slug')->index();
            $table->string('schedule_mode', 16)->default('auto')->after('is_active')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketing_campaigns', function (Blueprint $table): void {
            $table->dropIndex(['campaign_type']);
            $table->dropIndex(['schedule_mode']);
            $table->dropColumn(['campaign_type', 'schedule_mode']);
        });
    }
};
