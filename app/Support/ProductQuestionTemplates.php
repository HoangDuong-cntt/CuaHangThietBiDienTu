<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductQuestion;

class ProductQuestionTemplates
{
    /**
     * Trả về danh sách 4 câu hỏi gợi ý nhanh phù hợp với đúng loại thiết bị.
     *
     * @return list<array{category: string, label: string, text: string}>
     */
    public static function forProduct(Product $product): array
    {
        $categorySlug = mb_strtolower((string) ($product->category?->slug ?? ''), 'UTF-8');
        $parentSlug = mb_strtolower((string) ($product->category?->parent?->slug ?? ''), 'UTF-8');
        $productName = mb_strtolower((string) $product->name, 'UTF-8');

        // 1. Khớp danh mục con cụ thể trước
        if ($categorySlug === 'laptop-gaming') {
            return self::gamingLaptopTemplates();
        }

        if ($categorySlug === 'workstation-laptops') {
            return self::workstationLaptopTemplates();
        }

        if ($categorySlug === 'office-laptops') {
            return self::officeLaptopTemplates();
        }

        if ($categorySlug === 'iphone') {
            return self::iphoneTemplates();
        }

        if ($categorySlug === 'android-phones') {
            return self::androidPhoneTemplates();
        }

        if ($categorySlug === 'tablets' || $parentSlug === 'tablets') {
            return self::tabletTemplates();
        }

        if (in_array($categorySlug, ['audio', 'headphones-speakers'], true) || $parentSlug === 'audio') {
            if (self::containsAny($productName, ['loa', 'speaker', 'soundbar'])) {
                return self::speakerTemplates();
            }

            return self::headphoneTemplates();
        }

        if (in_array($categorySlug, ['accessories', 'mice-keyboards'], true) || $parentSlug === 'accessories') {
            if (self::containsAny($productName, ['chuột', 'mouse'])) {
                return self::mouseTemplates();
            }

            if (self::containsAny($productName, ['bàn phím', 'keyboard'])) {
                return self::keyboardTemplates();
            }

            return self::accessoryTemplates();
        }

        // 2. Fallback theo danh mục cha
        if ($categorySlug === 'laptop' || $parentSlug === 'laptop') {
            return self::officeLaptopTemplates();
        }

        if ($categorySlug === 'smartphones' || $parentSlug === 'smartphones') {
            return self::androidPhoneTemplates();
        }

        // 3. Mặc định an toàn
        return self::defaultTemplates();
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function officeLaptopTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Còn màu sẵn hàng?',
                'text' => 'Laptop này hiện còn màu này sẵn hàng tại cửa hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Học tập & văn phòng?',
                'text' => 'Máy này dùng tốt cho Word, Excel, học online và đa nhiệm nhiều tab không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Nâng cấp RAM/SSD?',
                'text' => 'Máy có nâng cấp thêm RAM hoặc ổ cứng SSD sau này được không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_INSTALLMENT,
                'label' => 'Trả góp & HSSV?',
                'text' => 'Laptop này có hỗ trợ trả góp 0% và ưu đãi học sinh - sinh viên không ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function gamingLaptopTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Chơi game & tản nhiệt?',
                'text' => 'Cấu hình này chơi mượt các game nặng (FPS/AAA) và tản nhiệt có ổn không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Nâng cấp RAM/SSD?',
                'text' => 'Máy có hỗ trợ nâng cấp thêm RAM và khe SSD thứ hai không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Xem máy trực tiếp?',
                'text' => 'Sản phẩm hiện còn sẵn hàng để xem trực tiếp tại cửa hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_INSTALLMENT,
                'label' => 'Trả góp 0%?',
                'text' => 'Laptop này có hỗ trợ trả góp 0% qua thẻ tín dụng hoặc CCCD không ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function workstationLaptopTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Đồ họa & chuẩn màu?',
                'text' => 'Cấu hình và độ chuẩn màu màn hình có phù hợp làm Photoshop, Premiere, 3D không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Nâng cấp & màn hình rời?',
                'text' => 'Máy có nâng cấp thêm RAM / SSD và xuất nhiều màn hình rời được không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành & vệ sinh?',
                'text' => 'Chính sách bảo hành chính hãng và hỗ trợ vệ sinh, tra keo tản nhiệt thế nào ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_INSTALLMENT,
                'label' => 'Trả góp & VAT?',
                'text' => 'Sản phẩm có hỗ trợ trả góp 0% và xuất hóa đơn VAT cho công ty không ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function iphoneTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Còn màu VN/A?',
                'text' => 'iPhone phiên bản dung lượng và màu này còn sẵn hàng VN/A không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Phụ kiện & eSIM?',
                'text' => 'Hộp sản phẩm có kèm cáp sạc không và có hỗ trợ eSIM tại Việt Nam không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_INSTALLMENT,
                'label' => 'Thu cũ & trả góp?',
                'text' => 'Có hỗ trợ thu cũ đổi mới và trả góp 0% khi lên đời máy này không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành VN/A?',
                'text' => 'Chính sách bảo hành chính hãng Apple VN/A và đổi mới lỗi NSX thế nào ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function androidPhoneTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Còn màu & bộ nhớ?',
                'text' => 'Máy phiên bản màu sắc và bộ nhớ này còn hàng tại cửa hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Sạc nhanh & 2 SIM?',
                'text' => 'Máy có kèm củ sạc nhanh trong hộp và dùng được 2 SIM vật lý / eSIM không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_INSTALLMENT,
                'label' => 'Thu cũ & trả góp?',
                'text' => 'Sản phẩm có hỗ trợ thu cũ đổi mới và trả góp 0% không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành & đổi trả?',
                'text' => 'Chính sách bảo hành chính hãng và đổi trả nếu phát sinh lỗi NSX thế nào ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function tabletTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Bản Wi-Fi / 5G?',
                'text' => 'Phiên bản Wi-Fi / 5G và màu sắc này còn sẵn hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Bút & bàn phím rời?',
                'text' => 'Máy có hỗ trợ bút cảm ứng và bàn phím rời để ghi chú, học tập không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Tư vấn bộ nhớ?',
                'text' => 'Dung lượng bộ nhớ này có đủ dùng lâu dài hay nên lên bản cao hơn ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_INSTALLMENT,
                'label' => 'Trả góp & HSSV?',
                'text' => 'Tablet này có hỗ trợ trả góp 0% và ưu đãi cho học sinh - sinh viên không ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function headphoneTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Chống ồn ANC?',
                'text' => 'Tai nghe có chống ồn chủ động (ANC) và xuyên âm dùng khi di chuyển không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Thời lượng pin?',
                'text' => 'Thời lượng pin dùng thực tế bao lâu và có kết nối cùng lúc 2 thiết bị không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Mic đàm thoại?',
                'text' => 'Đàm thoại ngoài đường có lọc ồn tốt và dùng được cho cả iPhone/Android không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành tai nghe?',
                'text' => 'Tai nghe bảo hành chính hãng bao lâu, lỗi 1 bên tai có được đổi mới không ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function speakerTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Kháng nước/bụi?',
                'text' => 'Loa có kháng nước/bụi để mang đi dã ngoại ngoài trời không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Pin & ghép đôi loa?',
                'text' => 'Pin loa nghe nhạc liên tục được bao lâu và có ghép đôi 2 loa (stereo) được không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Nghe thử tại shop?',
                'text' => 'Loa này hiện còn màu này để nghe thử trực tiếp tại cửa hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành loa?',
                'text' => 'Loa được bảo hành chính hãng bao lâu và đổi trả nếu lỗi pin/loa thế nào ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function mouseTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Bluetooth / USB?',
                'text' => 'Chuột kết nối Bluetooth hay đầu thu USB, dùng được cho cả macOS và Windows không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Click êm & pin?',
                'text' => 'Chuột click có êm (silent) không và pin sạc/thay dùng được bao lâu ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Còn màu sẵn hàng?',
                'text' => 'Sản phẩm hiện còn màu này sẵn hàng tại cửa hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành double-click?',
                'text' => 'Chuột bảo hành chính hãng bao lâu nếu bị double-click hoặc lỗi kết nối ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function keyboardTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Loại switch & kết nối?',
                'text' => 'Bàn phím dùng switch gì, có gõ êm và kết nối không dây đa thiết bị không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'macOS & Windows?',
                'text' => 'Layout bàn phím có tương thích phím tắt cho cả macOS và Windows không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Còn màu & switch?',
                'text' => 'Sản phẩm hiện còn phiên bản màu và loại switch này không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành & hot-swap?',
                'text' => 'Bàn phím bảo hành chính hãng bao lâu và có hỗ trợ hot-swap không ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function accessoryTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_SPECS,
                'label' => 'Độ tương thích?',
                'text' => 'Phụ kiện này có tương thích với dòng máy mình đang dùng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Còn sẵn hàng?',
                'text' => 'Sản phẩm hiện còn sẵn hàng tại cửa hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành đổi mới?',
                'text' => 'Chính sách bảo hành chính hãng và đổi mới nếu lỗi kỹ thuật thế nào ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_GENERAL,
                'label' => 'Ưu đãi mua kèm?',
                'text' => 'Có ưu đãi giảm giá khi mua kèm máy tại cửa hàng không ạ?',
            ],
        ];
    }

    /**
     * @return list<array{category: string, label: string, text: string}>
     */
    private static function defaultTemplates(): array
    {
        return [
            [
                'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
                'label' => 'Còn màu sẵn hàng?',
                'text' => 'Sản phẩm hiện còn màu này tại cửa hàng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_INSTALLMENT,
                'label' => 'Trả góp 0%?',
                'text' => 'Sản phẩm này có hỗ trợ trả góp 0% qua thẻ tín dụng không ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_WARRANTY,
                'label' => 'Bảo hành & đổi trả?',
                'text' => 'Chính sách bảo hành chính hãng và đổi trả của sản phẩm như thế nào ạ?',
            ],
            [
                'category' => ProductQuestion::CATEGORY_GENERAL,
                'label' => 'Ưu đãi online?',
                'text' => 'Sản phẩm có ưu đãi hoặc quà tặng kèm khi đặt mua online không ạ?',
            ],
        ];
    }

    /**
     * @param  list<string>  $keywords
     */
    private static function containsAny(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
