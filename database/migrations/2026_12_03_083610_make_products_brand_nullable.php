<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $columns = collect(Schema::getColumns('products'))->keyBy('name');
        if (($columns['brand_id']['nullable'] ?? false) === true) {
            return;
        }

        $foreignKeyNames = collect(Schema::getForeignKeys('products'))
            ->filter(static fn (array $fk): bool => in_array('brand_id', $fk['columns'] ?? [], true) && ! empty($fk['name']))
            ->pluck('name')
            ->all();

        Schema::table('products', function (Blueprint $table) use ($foreignKeyNames): void {
            foreach ($foreignKeyNames as $fkName) {
                $table->dropForeign($fkName);
            }

            $table->unsignedBigInteger('brand_id')->nullable()->change();
            $table->foreign('brand_id')->references('id')->on('brands')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('products')->whereNull('brand_id')->exists()) {
            throw new RuntimeException('Không thể rollback khi còn sản phẩm chưa có thương hiệu.');
        }

        $foreignKeyNames = collect(Schema::getForeignKeys('products'))
            ->filter(static fn (array $fk): bool => in_array('brand_id', $fk['columns'] ?? [], true) && ! empty($fk['name']))
            ->pluck('name')
            ->all();

        Schema::table('products', function (Blueprint $table) use ($foreignKeyNames): void {
            foreach ($foreignKeyNames as $fkName) {
                $table->dropForeign($fkName);
            }

            $table->unsignedBigInteger('brand_id')->nullable(false)->change();
            $table->foreign('brand_id')->references('id')->on('brands')->restrictOnDelete();
        });
    }
};
