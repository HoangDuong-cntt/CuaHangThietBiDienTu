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
        Schema::create('warranty_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->text('coverage_scope')->nullable();
            $table->text('exclusions')->nullable();
            $table->text('replacement_terms')->nullable();
            $table->text('process')->nullable();
            $table->string('estimated_processing_time')->nullable();
            $table->text('receiving_branches')->nullable();
            $table->json('extended_plans')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warranty_policies');
    }
};
