<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_return_request_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_return_request_items', 'status')) {
                $table->string('status', 30)
                    ->default('requested')
                    ->after('quantity');
            }

            if (! Schema::hasColumn('order_return_request_items', 'unit_inspections')) {
                $table->json('unit_inspections')
                    ->nullable()
                    ->after('inspection_photos');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_return_request_items', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['status', 'unit_inspections'],
                static fn (string $column): bool => Schema::hasColumn('order_return_request_items', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
