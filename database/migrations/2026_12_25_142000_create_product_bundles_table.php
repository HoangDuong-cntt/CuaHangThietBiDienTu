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
        if (Schema::hasTable('product_bundles')) {
            return;
        }

        Schema::create('product_bundles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('bundled_product_id')->constrained('products')->cascadeOnDelete();
            $table->enum('discount_type', ['percent', 'fixed_amount'])->default('percent');
            $table->decimal('discount_value', 15, 2)->default(0);
            $table->unsignedInteger('max_quantity')->default(1);
            $table->string('label', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'bundled_product_id'], 'product_bundles_pair_unique');
            $table->index(['product_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_bundles');
    }
};
