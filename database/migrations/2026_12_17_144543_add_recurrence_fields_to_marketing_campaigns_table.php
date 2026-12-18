<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_campaigns', function (Blueprint $table): void {
            if (! Schema::hasColumn('marketing_campaigns', 'recurrence_type')) {
                $table->string('recurrence_type', 16)
                    ->default('none')
                    ->after('is_annual_recurring')
                    ->index();
            }

            if (! Schema::hasColumn('marketing_campaigns', 'recurrence_months')) {
                $table->json('recurrence_months')
                    ->nullable()
                    ->after('recurrence_type');
            }
        });

        DB::table('marketing_campaigns')
            ->where('is_annual_recurring', true)
            ->update(['recurrence_type' => 'yearly']);
    }

    public function down(): void
    {
        Schema::table('marketing_campaigns', function (Blueprint $table): void {
            if (Schema::hasColumn('marketing_campaigns', 'recurrence_months')) {
                $table->dropColumn('recurrence_months');
            }

            if (Schema::hasColumn('marketing_campaigns', 'recurrence_type')) {
                $table->dropIndex(['recurrence_type']);
                $table->dropColumn('recurrence_type');
            }
        });
    }
};
