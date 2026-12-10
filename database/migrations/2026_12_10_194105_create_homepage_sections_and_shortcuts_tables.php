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
        if (! Schema::hasTable('homepage_sections')) {
            Schema::create('homepage_sections', function (Blueprint $table): void {
                $table->id();
                $table->string('key', 64)->unique();
                $table->string('title', 180);
                $table->string('subtitle', 255)->nullable();
                $table->boolean('is_visible')->default(true);
                $table->integer('sort_order')->default(0);
                $table->json('config')->nullable();
                $table->timestamps();

                $table->index(['is_visible', 'sort_order'], 'idx_homepage_sections_visible_sort');
            });
        }

        if (! Schema::hasTable('marketing_shortcuts')) {
            Schema::create('marketing_shortcuts', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 80);
                $table->string('icon_class', 80)->nullable();
                $table->string('image_url', 2048)->nullable();
                $table->string('badge_text', 30)->nullable();
                $table->string('badge_color', 24)->default('rose');
                $table->string('link_url', 2048);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'idx_marketing_shortcuts_active_sort');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketing_shortcuts');
        Schema::dropIfExists('homepage_sections');
    }
};
