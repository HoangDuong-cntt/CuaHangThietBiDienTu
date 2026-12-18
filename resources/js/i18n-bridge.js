/**
 * D&D Store Whole-Site Localization Bridge (VI -> EN)
 * Translates UI text nodes, placeholders, titles, and dynamic content cleanly
 * without breaking Alpine.js bindings or injecting third-party widgets.
 */

const STORAGE_KEY = 'dnd_i18n_en_v1';
const MAX_CACHE_ENTRIES = 2500;

const VI_DIACRITICS_RE = /[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴÈÉẸẺẼÊỀẾỆỂỄÌÍỊỈĨÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠÙÚỤỦŨƯỪỨỰỬỮỲÝỴỶỸĐ]/;

const STATIC_DICTIONARY = {
    // Storefront Header & Navigation
    'Bạn đang tìm thiết bị nào?': 'What device are you looking for?',
    'Tư vấn': 'Support',
    'Tư vấn AI & CSKH': 'AI & Customer Support',
    'Tài khoản': 'Account',
    'Đăng nhập': 'Sign In',
    'Đăng ký': 'Sign Up',
    'Đăng xuất': 'Sign Out',
    'Giỏ hàng': 'Cart',
    'Thông báo': 'Notifications',
    'Đọc tất cả': 'Mark all read',
    'Xem tất cả': 'View all',
    'Xem tất cả kết quả →': 'View all results →',
    'Gợi ý sản phẩm nhanh': 'Quick product suggestions',
    'Tất cả': 'All',
    'Trang chủ': 'Home',
    'Cửa hàng': 'Shop',
    'Máy tính xách tay': 'Laptops',
    'Laptop': 'Laptops',
    'Điện thoại': 'Smartphones',
    'Điện Thoại': 'Smartphones',
    'Máy tính bảng': 'Tablets',
    'Máy Tính Bảng (Tablet)': 'Tablets',
    'Màn hình': 'Monitors',
    'Màn hình & Trạm': 'Monitors & Workstations',
    'Thiết Bị Âm Thanh': 'Audio Devices',
    'Âm thanh': 'Audio',
    'Phụ kiện': 'Accessories',
    'Phụ Kiện Công Nghệ': 'Tech Accessories',
    'Ưu đãi hôm nay': "Today's Deals",
    'Thu cũ đổi mới': 'Trade-In',
    'Thu Cũ Đổi Mới': 'Trade-In',
    'Góc công nghệ': 'Tech Corner',
    'So sánh': 'Compare',
    'So sánh máy': 'Compare Devices',
    'So sánh sản phẩm': 'Compare Products',
    'Hỏi AI': 'Ask AI',
    'Hỏi AI ngay': 'Ask AI Now',
    'Yêu thích': 'Wishlist',
    'DANH MỤC SẢN PHẨM': 'PRODUCT CATEGORIES',

    // Quick Shortcuts & Badges
    'Hot Sale Cuối Tuần': 'Weekend Hot Sale',
    'Máy Cũ Like New': 'Like New Devices',
    'Máy cũ Like New': 'Like New Devices',
    'Đặc Quyền HSSV': 'Student Deals',
    'Đặc quyền HSSV': 'Student Perks',
    'Tư Vấn AI 2026': 'AI Advisor 2026',
    'Tra Cứu Bảo Hành': 'Warranty Lookup',
    'Tra cứu bảo hành': 'Warranty Lookup',
    'Tra cứu đơn hàng': 'Track Order',
    'TRỢ GIÁ 3TR': 'UP TO 3M BONUS',
    'ĐẠT QC 8/8': 'QC 8/8 PASSED',
    '30 NGÀY': '30 DAYS',
    'GIỜ VÀNG GIÁ SỐC': 'FLASH SALE',
    'GIÁ SỐC': 'HOT PRICE',

    // Common Actions & CTAs
    'Mua ngay': 'Buy Now',
    'Mua ngay →': 'Shop Now →',
    'Săn deal ngay': 'Grab Deal Now',
    'Săn deal ngay +': 'Grab Deal +',
    'Săn Deal HSSV Ngay': 'Shop Student Deals',
    'Thêm vào giỏ': 'Add to Cart',
    'Thêm vào giỏ hàng': 'Add to Cart',
    'Xem chi tiết': 'View Details',
    'Xem ngay': 'Explore Now',
    'Xem ưu đãi': 'View Offer',
    'Khám phá ngay': 'Explore Now',
    'Xem toàn bộ danh mục': 'Browse Full Category',
    'Xem toàn bộ cửa hàng': 'Browse All Products',
    'Sao chép': 'Copy',
    'Đã chép ✓': 'Copied ✓',
    'Mở khóa': 'Unlock',
    'Đã mở khóa': 'Unlocked',
    'Yêu cầu xác minh HSSV': 'Student Verification Required',
    'Gửi mã OTP': 'Send OTP',
    'Gửi lại OTP': 'Resend OTP',
    'Xác nhận & Mở khóa': 'Verify & Unlock',
    'Gửi hồ sơ chờ duyệt': 'Submit for Approval',
    'Xem hướng dẫn': 'View Guide',
    'Xem thể lệ': 'View Rules',
    'Định giá máy cũ ngay': 'Estimate Trade-In Now',
    'Thu cũ lên đời': 'Trade-In Upgrade',
    'Nhờ AI tư vấn máy theo ngành': 'Ask AI for Major Recommendations',
    'Xác minh HSSV': 'Student Verification',
    'Voucher HSSV': 'Student Vouchers',
    'Nhóm hàng ưu đãi': 'Featured Categories',
    'Thu cũ & Lên đời': 'Trade-In & Upgrade',
    'Thể lệ & FAQ': 'Terms & FAQ',
    'Điện thoại & Tablet': 'Phones & Tablets',
    'Âm thanh & Phụ kiện': 'Audio & Accessories',
    'Giá HSSV:': 'Student Price:',
    'Đặt hàng': 'Place Order',
    'Thanh toán': 'Checkout',
    'Tiếp tục mua sắm': 'Continue Shopping',
    'Áp dụng': 'Apply',
    'Hủy': 'Cancel',
    'Hủy bỏ': 'Cancel',
    'Lưu': 'Save',
    'Sửa': 'Edit',
    'Xóa': 'Delete',
    'Đặt lại': 'Reset',
    'Lọc': 'Filter',
    'Lọc dữ liệu': 'Apply Filter',
    'Lọc hồ sơ': 'Filter',
    'Tìm kiếm': 'Search',
    'Đóng': 'Close',
    'Quay lại': 'Back',
    'Cập nhật': 'Update',
    'Tạo mới': 'Create New',

    // Product, Shop & Order Terms
    'Sắp xếp': 'Sort by',
    'Mới nhất': 'Newest',
    'Bán chạy': 'Best Selling',
    'Bán chạy nhất': 'Best Sellers',
    'Giá thấp đến cao': 'Price: Low to High',
    'Giá cao đến thấp': 'Price: High to Low',
    'Bộ lọc': 'Filters',
    'Thương hiệu': 'Brand',
    'Danh mục': 'Category',
    'Khoảng giá': 'Price Range',
    'Còn hàng': 'In Stock',
    'Hết hàng': 'Out of Stock',
    'Thông số kỹ thuật': 'Specifications',
    'Mô tả sản phẩm': 'Product Description',
    'Đánh giá sản phẩm': 'Customer Reviews',
    'Đơn hàng của tôi': 'My Orders',
    'Thiết bị của tôi': 'My Devices',
    'Hồ sơ cá nhân': 'My Profile',
    'Điểm thưởng': 'Loyalty Points',
    'Sổ địa chỉ': 'Address Book',
    'Tạm tính': 'Subtotal',
    'Giảm giá': 'Discount',
    'Phí vận chuyển': 'Shipping Fee',
    'Tổng cộng': 'Total',
    'Miễn phí': 'Free',
    'Bảo hành': 'Warranty',
    'Hết hạn': 'Expired',

    // Error Pages (403 / 404) & Inline Order Review Modal
    'Lỗi 403 • Từ chối truy cập': 'Error 403 • Access Denied',
    'Bạn Không Có Quyền Truy Cập': 'Access Denied',
    'Về Trang Quản Trị': 'Back to Admin Panel',
    'Về Cửa Hàng': 'Back to Store',
    'Trang Chủ': 'Home',
    'Đăng Nhập': 'Sign In',
    'Đánh giá ngay': 'Review Now',
    '★ Viết tại trang sản phẩm': '★ Write on Product Page',
    'Đánh giá sản phẩm đã mua': 'Review Purchased Product',
    'Mức độ hài lòng của bạn': 'Your Satisfaction Level',
    'Nhận xét chi tiết': 'Detailed Review',
    'Gửi đánh giá': 'Submit Review',
    'Tải ảnh': 'Upload',
    'Huy hiệu Đã mua hàng sẽ hiển thị kèm đánh giá của bạn.': 'A Verified Purchase badge will appear with your review.',
    'Tuyệt vời (5/5 sao)': 'Excellent (5/5 stars)',
    'Hài lòng (4/5 sao)': 'Satisfied (4/5 stars)',
    'Bình thường (3/5 sao)': 'Average (3/5 stars)',
    'Không hài lòng (2/5 sao)': 'Unsatisfied (2/5 stars)',
    'Rất tệ (1/5 sao)': 'Very Poor (1/5 stars)',
    'Ẩn': 'Hide',
    'Banner dọc lề trái (Sticky Left)': 'Left Sticky Side Banner',
    'Banner dọc lề phải (Sticky Right)': 'Right Sticky Side Banner',
    'Săn Laptop': 'Shop Laptops',
    'Định giá ngay': 'Estimate Now',
    'Nhận ưu đãi': 'Claim Deal',
    'Chọn máy cũ': 'Browse Like New',
    'Mua phụ kiện': 'Shop Accessories',
    'Xem Gaming': 'Shop Gaming',
    'Xem Audio': 'Shop Audio',

    // Student Deals Sections
    'Nhóm Hàng Ưu Đãi Back To School': 'Back To School Featured Categories',
    'Chọn nhanh theo danh mục': 'Quick jump by category',
    'Kho Voucher Học Sinh - Sinh Viên': 'Student Voucher Vault',
    'Đặc quyền dành riêng cho D&D Student': 'Exclusive for D&D Student Members',
    'Văn phòng - Mỏng nhẹ': 'Ultrabook & Office',
    'Laptop Gaming': 'Gaming Laptops',
    'Đồ họa - Máy trạm': 'Workstation & Creator',
    'Android Flagship': 'Android Flagships',
    'Email .edu.vn (Duyệt ngay)': '.edu.vn Email (Instant)',
    'Tải ảnh Thẻ HSSV / Giấy báo': 'Upload Student ID / Letter',
    'Tên trường học': 'School / University Name',
    'Email trường (.edu.vn)': 'School Email (.edu.vn)',
    'Mã số HSSV / Số báo danh': 'Student ID / Exam Code',
    'Câu Hỏi Thường Gặp (FAQ)': 'Frequently Asked Questions (FAQ)',
    'Giải đáp thắc mắc': 'Quick Answers',
    'Thông tin chương trình': 'Program Information',

    // Admin Sidebar & Common Admin Labels
    'Bảng điều khiển': 'Dashboard',
    'Tổng quan': 'Overview',
    'Tra cứu nhanh SP': 'Quick Product Lookup',
    'Về Cửa Hàng': 'Back to Storefront',
    'Quản lý đơn hàng': 'Orders',
    'Quản lý thiết bị': 'Devices',
    'Yêu cầu bảo hành': 'Service Requests',
    'Lịch hẹn kỹ thuật': 'Service Slots',
    'Nhắc lịch bảo dưỡng': 'Maintenance Reminders',
    'Cảnh báo tồn kho': 'Low Stock Alerts',
    'Voucher & Giảm giá': 'Vouchers & Coupons',
    'Duyệt xác minh HSSV': 'Student Verifications',
    'Hội viên tích điểm': 'Loyalty Members',
    'Quản lý sản phẩm': 'Products',
    'Chính sách bảo hành': 'Warranty Policies',
    'Danh mục & Thương hiệu': 'Categories & Brands',
    'Quản lý đánh giá': 'Reviews',
    'Banner & Tiếp thị': 'Banners & Marketing',
    'Bố cục & Lối tắt': 'Homepage Layout',
    'Chiến dịch Hot Sale': 'Hot Sale Campaigns',
    'Video Review': 'Video Reviews',
    'Bảng giá Thu cũ': 'Trade-In Pricing',
    'Phiếu Thu cũ đổi mới': 'Trade-In Requests',
    'Phân quyền & Vai trò': 'Roles & Permissions',
    'Quản lý nhân sự': 'Staff Management',
    'Cấu hình cửa hàng': 'Store Settings',
    'Chi nhánh & Tồn kho': 'Branches & Inventory',
    'Chờ duyệt': 'Pending',
    'Đã xác minh': 'Verified',
    'Đã xác minh HSSV': 'Student Verified',
    'Bị từ chối': 'Rejected',
    'Phê duyệt': 'Approve',
    'Từ chối': 'Reject',
    'Thu hồi': 'Revoke',
    'Duyệt lại': 'Re-approve',
    'Hiển thị': 'Visible',
    'Đang hoạt động': 'Active',
    'Tạm tắt': 'Inactive',
    'Tất cả trạng thái': 'All Statuses',
    '-- Tất cả trạng thái --': '-- All Statuses --',
    '-- Tất cả hình thức --': '-- All Methods --',
    'Thẻ HSSV / Giấy báo': 'Student ID / Letter',
    'Email trường (.edu)': 'School Email (.edu)',
    'Xem ảnh thẻ HSSV': 'View Student ID Photo',
    'KHÁCH HÀNG': 'CUSTOMER',
    'Khách hàng': 'Customer',
    'Trạng thái': 'Status',
    'TRẠNG THÁI': 'STATUS',
    'Thao tác': 'Actions',
    'THAO TÁC': 'ACTIONS',
    'Tổng hồ sơ': 'Total Applications',
    'Đang hiệu lực': 'Active',
};

const PATTERN_RULES = [
    [/^Giảm\s+(\d+%?)$/i, 'Save $1'],
    [/^Giảm\s+([\d.,]+(?:đ| đ|K|TR))$/i, 'Save $1'],
    [/^Đơn từ\s+(.+)$/i, 'Min. order $1'],
    [/^Tối đa\s+(.+)$/i, 'Up to $1'],
    [/^Còn\s+(\d+)\s+lượt$/i, '$1 left'],
    [/^Đã bán\s+(\d+)\/(\d+)\s+suất$/i, 'Sold $1/$2'],
    [/^Giảm thêm đến\s+(.+)$/i, 'Extra off up to $1'],
    [/^Xem thêm\s+(.+)\s+ưu đãi HSSV$/i, 'See more $1 Student Deals'],
    [/^(\d+)\s+chưa đọc$/i, '$1 unread'],
    [/^HSD:\s*(.+)$/i, 'Exp: $1'],
];

const SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'CODE', 'PRE', 'SVG', 'TEXTAREA', 'IFRAME']);

function isEnglishMode() {
    return (document.documentElement.getAttribute('lang') || '').toLowerCase() === 'en';
}

function loadLocalCache() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) return {};
        const parsed = JSON.parse(raw);
        return parsed && typeof parsed === 'object' ? parsed : {};
    } catch {
        return {};
    }
}

function saveLocalCache(cache) {
    try {
        const keys = Object.keys(cache);
        if (keys.length > MAX_CACHE_ENTRIES) {
            const trimmed = {};
            for (const key of keys.slice(keys.length - MAX_CACHE_ENTRIES)) {
                trimmed[key] = cache[key];
            }
            localStorage.setItem(STORAGE_KEY, JSON.stringify(trimmed));
            return;
        }
        localStorage.setItem(STORAGE_KEY, JSON.stringify(cache));
    } catch {
        // Ignore storage quota errors
    }
}

function shouldSkipElement(el) {
    if (!el || el.nodeType !== Node.ELEMENT_NODE) return false;
    if (SKIP_TAGS.has(el.tagName)) return true;
    if (el.closest('[data-no-translate], .notranslate')) return true;
    return false;
}

function needsTranslation(text) {
    if (!text) return false;
    const trimmed = text.trim();
    if (trimmed.length < 2 || trimmed.length > 600) return false;
    if (STATIC_DICTIONARY[trimmed]) return true;
    return VI_DIACRITICS_RE.test(trimmed);
}

function translateSync(trimmed, localCache) {
    if (Object.prototype.hasOwnProperty.call(STATIC_DICTIONARY, trimmed)) {
        return STATIC_DICTIONARY[trimmed];
    }
    if (Object.prototype.hasOwnProperty.call(localCache, trimmed)) {
        return localCache[trimmed];
    }
    for (const [regex, replacement] of PATTERN_RULES) {
        if (regex.test(trimmed)) {
            return trimmed.replace(regex, replacement);
        }
    }
    return null;
}

function applyWithPadding(raw, translated) {
    const leading = raw.match(/^\s*/)?.[0] ?? '';
    const trailing = raw.match(/\s*$/)?.[0] ?? '';
    return `${leading}${translated}${trailing}`;
}

export function initI18nBridge() {
    if (!isEnglishMode()) {
        return;
    }

    const localCache = loadLocalCache();
    const inFlight = new Set();
    const pendingNodesByText = new Map();
    const pendingAttrsByText = new Map();
    const queue = new Set();
    let flushTimer = null;
    let scanTimer = null;

    function registerNodeForRemote(trimmed, textNode, originalRaw) {
        if (!pendingNodesByText.has(trimmed)) {
            pendingNodesByText.set(trimmed, []);
        }
        pendingNodesByText.get(trimmed).push({ node: textNode, raw: originalRaw });
        if (!inFlight.has(trimmed)) {
            queue.add(trimmed);
        }
    }

    function registerAttrForRemote(trimmed, el, attrName) {
        if (!pendingAttrsByText.has(trimmed)) {
            pendingAttrsByText.set(trimmed, []);
        }
        pendingAttrsByText.get(trimmed).push({ el, attrName });
        if (!inFlight.has(trimmed)) {
            queue.add(trimmed);
        }
    }

    function processRoot(root) {
        if (!root) return;

        // Translate document title once
        if (root === document.body && document.title && needsTranslation(document.title)) {
            const trimmedTitle = document.title.trim();
            const instant = translateSync(trimmedTitle, localCache);
            if (instant) {
                document.title = instant;
            } else if (!inFlight.has(trimmedTitle)) {
                queue.add(trimmedTitle);
                registerAttrForRemote(trimmedTitle, document.documentElement, '__doc_title__');
            }
        }

        // 1. Walk text nodes
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
            acceptNode(node) {
                const parent = node.parentElement;
                if (!parent || shouldSkipElement(parent)) {
                    return NodeFilter.FILTER_REJECT;
                }
                return needsTranslation(node.nodeValue)
                    ? NodeFilter.FILTER_ACCEPT
                    : NodeFilter.FILTER_SKIP;
            },
        });

        const textNodes = [];
        let current;
        while ((current = walker.nextNode())) {
            textNodes.push(current);
        }

        for (const textNode of textNodes) {
            const raw = textNode.nodeValue || '';
            const trimmed = raw.trim();
            const instant = translateSync(trimmed, localCache);
            if (instant) {
                textNode.nodeValue = applyWithPadding(raw, instant);
            } else {
                registerNodeForRemote(trimmed, textNode, raw);
            }
        }

        // 2. Walk translatable attributes
        const attrSelector = '[placeholder], [title], [aria-label]';
        const elements = root instanceof Element && root.matches(attrSelector)
            ? [root, ...root.querySelectorAll(attrSelector)]
            : [...root.querySelectorAll(attrSelector)];

        for (const el of elements) {
            if (shouldSkipElement(el)) continue;
            for (const attrName of ['placeholder', 'title', 'aria-label']) {
                const val = el.getAttribute(attrName);
                if (!val || !needsTranslation(val)) continue;
                const trimmed = val.trim();
                const instant = translateSync(trimmed, localCache);
                if (instant) {
                    el.setAttribute(attrName, instant);
                } else {
                    registerAttrForRemote(trimmed, el, attrName);
                }
            }
        }

        if (queue.size > 0) {
            scheduleFlush();
        }
    }

    function scheduleFlush() {
        if (flushTimer) return;
        flushTimer = window.setTimeout(flushQueue, 90);
    }

    async function flushQueue() {
        flushTimer = null;
        if (queue.size === 0) return;

        const batch = [...queue].slice(0, 60);
        batch.forEach((text) => {
            queue.delete(text);
            inFlight.add(text);
        });

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch('/api/ui/translate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    target: 'en',
                    texts: batch,
                }),
            });

            if (response.ok) {
                const payload = await response.json();
                const translations = payload?.translations || {};
                let cacheChanged = false;

                for (const [original, translated] of Object.entries(translations)) {
                    if (typeof translated !== 'string' || !translated.trim()) continue;
                    localCache[original] = translated;
                    cacheChanged = true;

                    const nodes = pendingNodesByText.get(original) || [];
                    for (const item of nodes) {
                        if (item.node.isConnected && (item.node.nodeValue || '').trim() === original) {
                            item.node.nodeValue = applyWithPadding(item.raw, translated);
                        }
                    }
                    pendingNodesByText.delete(original);

                    const attrs = pendingAttrsByText.get(original) || [];
                    for (const item of attrs) {
                        if (item.attrName === '__doc_title__') {
                            document.title = translated;
                        } else if (item.el.isConnected) {
                            item.el.setAttribute(item.attrName, translated);
                        }
                    }
                    pendingAttrsByText.delete(original);
                }

                if (cacheChanged) {
                    saveLocalCache(localCache);
                }
            }
        } catch {
            // Silently keep original text on network error
        } finally {
            batch.forEach((text) => inFlight.delete(text));
            if (queue.size > 0) {
                scheduleFlush();
            }
        }
    }

    // Run immediately on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => processRoot(document.body), { once: true });
    } else {
        processRoot(document.body);
    }

    // Watch for dynamically injected content (Alpine modals/tabs, AJAX search, AI chat)
    const observer = new MutationObserver((mutations) => {
        let hasRelevant = false;
        for (const mutation of mutations) {
            if (mutation.addedNodes.length > 0) {
                hasRelevant = true;
                break;
            }
        }
        if (!hasRelevant) return;

        if (scanTimer) window.clearTimeout(scanTimer);
        scanTimer = window.setTimeout(() => {
            processRoot(document.body);
        }, 120);
    });

    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            observer.observe(document.body, { childList: true, subtree: true });
        }, { once: true });
    }
}
