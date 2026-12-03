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
        if (! Schema::hasTable('wishlists')) {
            Schema::create('wishlists', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->timestamp('created_at')->nullable()->useCurrent();

                $table->unique(['user_id', 'product_id'], 'wishlist_user_prod_unique');
            });
        }

        if (! Schema::hasTable('recently_viewed')) {
            Schema::create('recently_viewed', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('session_id')->nullable()->index('idx_recent_session');
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->timestamp('viewed_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('ai_chat_logs')) {
            Schema::create('ai_chat_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('session_id')->index('idx_chat_session');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->text('user_message');
                $table->text('ai_response');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_chat_logs');
        Schema::dropIfExists('recently_viewed');
        Schema::dropIfExists('wishlists');
    }
};
