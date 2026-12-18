<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tech_news_sources')) {
            Schema::create('tech_news_sources', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120);
                $table->string('feed_url', 500);
                $table->char('feed_url_hash', 64)->unique();
                $table->string('default_category_label', 60)->default('TIN CÔNG NGHỆ');
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamp('last_synced_at')->nullable();
                $table->string('last_sync_status', 20)->nullable();
                $table->unsignedInteger('last_sync_count')->default(0);
                $table->string('last_error', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tech_articles')) {
            Schema::create('tech_articles', function (Blueprint $table): void {
                $table->id();
                $table->string('article_type', 20)->default('shop')->index();
                $table->foreignId('source_id')->nullable()->constrained('tech_news_sources')->nullOnDelete();
                $table->string('source_name', 120)->default('Góc công nghệ D&D');
                $table->string('slug', 180)->unique()->nullable();
                $table->string('external_url', 700)->nullable();
                $table->char('external_url_hash', 64)->unique()->nullable();
                $table->string('title', 255);
                $table->text('excerpt')->nullable();
                $table->longText('content_html')->nullable();
                $table->json('sections')->nullable();
                $table->json('takeaways')->nullable();
                $table->json('recommended_filters')->nullable();
                $table->string('topic', 40)->nullable()->index();
                $table->string('category_label', 60)->default('TIN CÔNG NGHỆ');
                $table->string('tag_label', 80)->nullable();
                $table->string('read_time', 40)->nullable();
                $table->string('author_name', 100)->nullable();
                $table->string('image_url', 500)->nullable();
                $table->boolean('is_pinned')->default(false)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_manually_edited')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamp('published_at')->nullable()->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();

                $table->index(
                    ['article_type', 'is_active', 'deleted_at', 'is_pinned', 'sort_order'],
                    'idx_tech_articles_showcase'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tech_articles');
        Schema::dropIfExists('tech_news_sources');
    }
};
