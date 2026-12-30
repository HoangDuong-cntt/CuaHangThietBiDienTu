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
        if (Schema::hasTable('product_gifts')) {
            return;
        }

        Schema::create('product_gifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('gift_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('title', 200);
            $table->string('description', 500)->nullable();
            $table->string('badge_text', 60)->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->decimal('min_order_amount', 15, 2)->default(0);
            $table->decimal('gift_discount_amount', 15, 2)->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'is_active']);
            $table->index(['payment_method', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_gifts');
    }
};
