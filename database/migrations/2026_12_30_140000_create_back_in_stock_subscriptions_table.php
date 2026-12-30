<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('back_in_stock_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120)->nullable();
            $table->string('email', 255);
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('unsubscribe_token', 64)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['product_variant_id', 'status'], 'bis_variant_status_index');
            $table->index(['email', 'status'], 'bis_email_status_index');
            $table->index(['user_id', 'status'], 'bis_user_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('back_in_stock_subscriptions');
    }
};
