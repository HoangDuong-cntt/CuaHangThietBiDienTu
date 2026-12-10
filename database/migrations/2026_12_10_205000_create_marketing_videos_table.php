<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketing_videos')) {
            Schema::create('marketing_videos', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 180);
                $table->string('video_url', 500);
                $table->string('youtube_id', 20)->index();
                $table->string('thumbnail_url', 500)->nullable();
                $table->string('channel_name', 80)->nullable();
                $table->string('badge_text', 40)->nullable();
                $table->string('duration_label', 20)->nullable();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->boolean('is_short')->default(true);
                $table->string('source_type', 20)->default('manual');
                $table->unsignedBigInteger('views_count')->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'idx_marketing_videos_active_sort');
            });
        }

        if (Schema::hasTable('homepage_sections')) {
            $exists = DB::table('homepage_sections')->where('key', 'video_shorts')->exists();
            if (! $exists) {
                $maxOrder = (int) DB::table('homepage_sections')->max('sort_order');
                DB::table('homepage_sections')->insert([
                    'key' => 'video_shorts',
                    'title' => 'Review Công Nghệ & YouTube Shorts',
                    'subtitle' => 'Mở hộp nhanh, trên tay thực tế và mẹo chọn thiết bị trong 60 giây.',
                    'is_visible' => true,
                    'sort_order' => max(11, $maxOrder + 1),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_videos');

        if (Schema::hasTable('homepage_sections')) {
            DB::table('homepage_sections')->where('key', 'video_shorts')->delete();
        }
    }
};
