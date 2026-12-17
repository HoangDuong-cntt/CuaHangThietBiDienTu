<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_return_request_items')) {
            Schema::table('order_return_request_items', function (Blueprint $table): void {
                $table->unique(['order_return_request_id', 'order_item_id'], 'return_request_item_unique');
            });

            return;
        }

        Schema::create('order_return_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_return_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['order_return_request_id', 'order_item_id'], 'return_request_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_return_request_items');
    }
};
