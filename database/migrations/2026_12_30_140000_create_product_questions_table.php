<?php

use App\Support\RbacMatrix;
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
        if (! Schema::hasTable('product_questions')) {
            Schema::create('product_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('guest_name', 100)->nullable();
                $table->string('guest_phone', 20)->nullable();
                $table->string('category', 32)->default('general');
                $table->text('question');
                $table->text('answer')->nullable();
                $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('answered_at')->nullable();
                $table->boolean('is_pinned')->default(false)->index();
                $table->string('status', 20)->default('published')->index();
                $table->timestamps();

                $table->index(['product_id', 'status', 'is_pinned', 'created_at'], 'pq_product_display_idx');
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            RbacMatrix::sync();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_questions');
    }
};
