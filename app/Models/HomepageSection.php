<?php

namespace App\Models;

use App\Services\HomepageMarketingService;
use Illuminate\Database\Eloquent\Model;

class HomepageSection extends Model
{
    public const DEFAULT_SECTIONS = [
        [
            'key' => 'hero_center',
            'title' => 'Hero Command Center (Danh mục + Slider + Cột phải)',
            'subtitle' => 'Khối đầu trang chuẩn bán lẻ gồm Mega Sidebar, Slider kèm tab và Banner cột phải.',
            'sort_order' => 1,
        ],
        [
            'key' => 'quick_shortcuts',
            'title' => 'Lối tắt Đặc quyền & Khuyến mãi',
            'subtitle' => 'Hàng icon dẫn nhanh tới các chương trình ưu đãi nổi bật.',
            'sort_order' => 2,
        ],
        [
            'key' => 'usp_bar',
            'title' => 'Cam kết Dịch vụ D&D (4 USPs)',
            'subtitle' => '100% chính hãng, giao nhanh, đổi mới 30 ngày, tư vấn tận tâm.',
            'sort_order' => 3,
        ],
        [
            'key' => 'hot_sale',
            'title' => 'HOT SALE CUỐI TUẦN',
            'subtitle' => 'Giá sốc giới hạn thời gian — Săn ngay kẻo lỡ.',
            'sort_order' => 4,
        ],
        [
            'key' => 'mid_strip',
            'title' => 'Đặc quyền & Chuyên trang Ưu đãi',
            'subtitle' => 'Ưu đãi thanh toán, thu cũ đổi mới và các chương trình nổi bật tại D&D.',
            'sort_order' => 5,
        ],
        [
            'key' => 'categories_grid',
            'title' => 'Bạn đang tìm gì?',
            'subtitle' => 'Công nghệ phù hợp với mọi nhu cầu.',
            'sort_order' => 6,
        ],
        [
            'key' => 'category_spotlights',
            'title' => 'Chuyên trang Ngành hàng',
            'subtitle' => 'Các dải banner quảng bá chuyên sâu theo từng nhóm sản phẩm.',
            'sort_order' => 7,
        ],
        [
            'key' => 'brand_spotlight',
            'title' => 'Chuyên trang Thương hiệu Chính hãng',
            'subtitle' => 'Gian hàng đối tác chính thức từ Apple, Samsung, ASUS, Dell, Sony.',
            'sort_order' => 8,
        ],
        [
            'key' => 'featured_tabs',
            'title' => 'Được yêu thích. Đáng để sở hữu.',
            'subtitle' => 'Những lựa chọn nổi bật, sẵn sàng cho hành trình mới của bạn.',
            'sort_order' => 9,
        ],
        [
            'key' => 'ai_assistant',
            'title' => 'Trợ lý AI D&D 2026',
            'subtitle' => 'Không rành công nghệ? Đã có D&D hiểu bạn.',
            'sort_order' => 10,
        ],
        [
            'key' => 'video_shorts',
            'title' => 'Review Công Nghệ & YouTube Shorts',
            'subtitle' => 'Mở hộp nhanh, trên tay thực tế và mẹo chọn thiết bị trong 60 giây.',
            'sort_order' => 11,
        ],
        [
            'key' => 'tech_corner',
            'title' => 'Một chút cảm hứng công nghệ.',
            'subtitle' => 'Tin tức công nghệ mới nhất cập nhật từ API và gợi ý hữu ích giúp bạn chọn đúng, dùng thích hơn.',
            'sort_order' => 12,
        ],
        [
            'key' => 'newsletter',
            'title' => 'Điều hay tiếp theo, gửi riêng bạn.',
            'subtitle' => 'Nhận ưu đãi mới và những gợi ý công nghệ đáng đọc. Vừa đủ hữu ích, không làm phiền.',
            'sort_order' => 13,
        ],
    ];

    protected $fillable = [
        'key',
        'title',
        'subtitle',
        'is_visible',
        'sort_order',
        'config',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
            'config' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (): void {
            app(HomepageMarketingService::class)->clearCache();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}
