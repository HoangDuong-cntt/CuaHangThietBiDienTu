/**
 * D&D Store Whole-Site Localization Bridge (VI -> EN)
 * Translates UI text nodes, placeholders, titles, and dynamic content cleanly
 * without breaking Alpine.js bindings or injecting third-party widgets.
 */

const STORAGE_KEY = 'dnd_i18n_en_v4';
const MAX_CACHE_ENTRIES = 3000;
const BATCH_SIZE = 75;
const MAX_CONCURRENT_REQUESTS = 2;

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

    // Header, Announcement, Account & Notifications
    'D&D - Tinh Chọn Công Nghệ, Trọn Vẹn Trải Nghiệm': 'D&D - Curated Tech, Complete Experience',
    'Đóng thanh thông báo': 'Close announcement bar',
    'Giao hàng miễn phí cho đơn từ 2 triệu • Đổi mới trong 30 ngày': 'Free shipping on orders from 2M VND • 30-day replacement',
    'Đăng ký tài khoản': 'Create Account',
    'Hồ sơ & Địa chỉ': 'Profile & Addresses',
    'Trả hàng / Hoàn tiền': 'Returns & Refunds',
    'Phiếu Thu cũ đổi mới': 'Trade-In Requests',
    'Phiếu bảo hành': 'Warranty Claims',
    'Bảng quản trị Admin': 'Admin Dashboard',
    'Bộ sưu tập yêu thích & đã xem': 'Wishlist & Recently Viewed',
    'Thông báo mới': 'New Notification',
    'Bạn chưa có thông báo nào': 'No notifications yet',
    'Thông báo đơn hàng và thu cũ đổi mới sẽ hiện tại đây.': 'Order and trade-in updates will appear here.',
    'Xem tất cả thông báo →': 'View all notifications →',

    // Footer
    'Tinh chọn công nghệ.': 'Curated technology.',
    'Trọn vẹn trải nghiệm.': 'Complete experience.',
    'Cùng bạn chọn đúng thiết bị mình cần.': 'Helping you choose the right device.',
    'Khám phá D&D': 'Explore D&D',
    'Cửa hàng thiết bị': 'Device Store',
    'So sánh đối chiếu': 'Product Comparison',
    'Hỗ trợ khách hàng': 'Customer Support',
    'Đổi trả & bảo hành': 'Returns & Warranty',
    'Trợ lý tư vấn cấu hình': 'AI Spec Advisor',
    'Luôn ở đây vì bạn': 'Always Here for You',
    'Liên hệ cửa hàng': 'Store hotline',
    '08:00 - 21:00, mỗi ngày': '08:00 - 21:00, daily',
    'Kết nối với D&D': 'Connect with D&D',
    '© 2026 D&D Studio. Công nghệ cho cuộc sống hiện đại.': '© 2026 D&D Studio. Technology for modern living.',
    'Thanh toán an toàn': 'Secure Payment',
    'Thẻ ngân hàng': 'Bank Card',
    'Chuyển khoản': 'Bank Transfer',

    // Homepage, Shop, Product & Cart/Checkout
    '100% chính hãng': '100% Authentic',
    'Bảo hành chính hãng': 'Official Warranty',
    'Bảo hành chính hãng 12-36 tháng': '12-36 Month Official Warranty',
    'Giao nhanh toàn quốc': 'Fast Nationwide Delivery',
    'Giao hàng tận nơi hoặc nhận tại cửa hàng': 'Home delivery or in-store pickup',
    'Miễn phí với đơn từ 2 triệu': 'Free on orders from 2M VND',
    'Góc công nghệ D&D': 'D&D Tech Corner',
    'Khám phá góc công nghệ': 'Explore Tech Corner',
    'Xem tin công nghệ': 'Read Tech News',
    'Xem tất cả sản phẩm': 'View All Products',
    'Tìm thiết bị phù hợp': 'Find the Right Device',
    'Bộ Lọc Nâng Cao': 'Advanced Filters',
    'Tất cả danh mục': 'All Categories',
    'Tất cả trọng lượng': 'All Weights',
    'Áp dụng khoảng giá': 'Apply Price Range',
    'Xóa tất cả bộ lọc': 'Clear All Filters',
    'Sắp xếp theo': 'Sort by',
    'Giá: Thấp đến Cao': 'Price: Low to High',
    'Giá: Cao đến Thấp': 'Price: High to Low',
    'Không tìm thấy sản phẩm nào': 'No products found',
    'Không tìm thấy sản phẩm phù hợp': 'No matching products found',
    'Sản phẩm xuất hiện trong video': 'Featured Products in Video',
    'Video trước': 'Previous Video',
    'Video kế': 'Next Video',
    'Mở trên YouTube': 'Watch on YouTube',
    'Sản Phẩm Cùng Phân Khúc': 'Similar Segment Products',
    'Chi nhánh có sẵn hàng': 'Branches in Stock',
    'Giá bán chính hãng (Đã gồm VAT)': 'Official Price (VAT Included)',
    'Tóm tắt thông minh bởi D&D AI': 'Smart Summary by D&D AI',
    'Chưa có đánh giá': 'No reviews yet',
    'Thời hạn bảo hành': 'Warranty Period',
    'Xem điều khoản bảo hành': 'View Warranty Terms',
    'Giỏ hàng của bạn': 'Your Cart',
    'Giỏ hàng đang trống': 'Your cart is empty',
    'Khám phá sản phẩm': 'Explore Products',
    '← Quay lại giỏ hàng': '← Back to Cart',
    '← Tiếp tục mua sắm': '← Continue Shopping',
    'Tiến hành đặt hàng': 'Proceed to Checkout',
    'HOÀN TẤT ĐẶT HÀNG': 'COMPLETE ORDER',
    'Tóm tắt đơn hàng': 'Order Summary',
    'Tổng tạm tính': 'Subtotal',
    'Tổng thanh toán': 'Total Payment',
    'Mã voucher ưu đãi': 'Promo Voucher Code',
    'Đổi điểm hội viên': 'Redeem Loyalty Points',
    'Phương thức thanh toán': 'Payment Method',
    'Thanh toán khi nhận hàng (COD)': 'Cash on Delivery (COD)',
    'Thanh toán trực tuyến VNPay': 'VNPay Online Payment',
    'Thanh toán quốc tế PayPal': 'PayPal International',
    'Chuyển khoản ngân hàng bằng QR': 'QR Bank Transfer',
    'Ví MoMo': 'MoMo Wallet',
    'Hình thức nhận hàng': 'Delivery Method',
    'Giao hàng tận nơi': 'Home Delivery',
    'Đặt giữ & nhận tại cửa hàng': 'Reserve & Store Pickup',
    'Ghi chú đơn hàng': 'Order Notes',
    'Thông tin thanh toán': 'Payment Information',
    'Thông tin đơn hàng được bảo vệ an toàn.': 'Your order information is securely protected.',
    'Đăng nhập để thanh toán': 'Sign in to Checkout',
    'Sẵn sàng tư vấn cấu hình': 'Ready to advise on specs',
    'Tư vấn thông số kỹ thuật 24/7': '24/7 Technical Spec Advisor',
    'Gợi ý câu hỏi nhanh': 'Quick question suggestions',
    'Xóa chat': 'Clear chat',
    'Đang hỏi về': 'Asking about',
    'Ngày': 'Days',
    'Giờ': 'Hours',
    'Phút': 'Mins',
    'Giây': 'Secs',
    'Kết thúc sau': 'Ends in',

    // Homepage Sections (HomepageSection defaults)
    'Đặc quyền & Chuyên trang Ưu đãi': 'Perks & Featured Campaigns',
    'Ưu đãi thanh toán, thu cũ đổi mới và các chương trình nổi bật tại D&D.': 'Payment offers, trade-in deals, and featured programs at D&D.',
    'Bạn đang tìm gì?': 'What are you looking for?',
    'Công nghệ phù hợp với mọi nhu cầu.': 'Technology tailored to every need.',
    'Chuyên trang Ngành hàng': 'Category Spotlights',
    'Các dải banner quảng bá chuyên sâu theo từng nhóm sản phẩm.': 'Curated campaign banners across every product category.',
    'Chuyên trang Thương hiệu Chính hãng': 'Official Brand Stores',
    'Gian hàng đối tác chính thức từ Apple, Samsung, ASUS, Dell, Sony.': 'Official partner stores from Apple, Samsung, ASUS, Dell, and Sony.',
    'Được yêu thích. Đáng để sở hữu.': 'Loved by customers. Built to own.',
    'Những lựa chọn nổi bật, sẵn sàng cho hành trình mới của bạn.': 'Standout picks, ready for your next chapter.',
    'Trợ lý AI D&D 2026': 'D&D AI Assistant 2026',
    'Không rành công nghệ? Đã có D&D hiểu bạn.': 'Not tech-savvy? D&D has you covered.',
    'Review Công Nghệ & YouTube Shorts': 'Tech Reviews & YouTube Shorts',
    'Mở hộp nhanh, trên tay thực tế và mẹo chọn thiết bị trong 60 giây.': 'Quick unboxings, hands-on reviews, and 60-second buying tips.',
    'Một chút cảm hứng công nghệ.': 'A touch of tech inspiration.',
    'Tin tức công nghệ mới nhất cập nhật từ API và gợi ý hữu ích giúp bạn chọn đúng, dùng thích hơn.': 'Latest tech news and helpful guides to help you choose right and enjoy more.',
    'Điều hay tiếp theo, gửi riêng bạn.': 'What’s next, curated for you.',
    'Nhận ưu đãi mới và những gợi ý công nghệ đáng đọc. Vừa đủ hữu ích, không làm phiền.': 'Get fresh deals and worthwhile tech picks. Just useful, never spammy.',

    // Banners, Spotlights & Floating Popups
    'CHUYÊN TRANG GAMING': 'GAMING ZONE',
    'Laptop Đồ Họa & Gaming Hiệu Năng Đỉnh': 'Peak Performance Gaming & Creator Laptops',
    'Card RTX thế hệ mới, màn hình 165Hz chuẩn màu.': 'Next-gen RTX graphics, color-accurate 165Hz displays.',
    'ƯU ĐÃI THANH TOÁN': 'PAYMENT OFFERS',
    'Thanh Toán VNPay / QR - Giảm Thêm Đến 500K': 'Pay with VNPay / QR — Extra 500K Off',
    'Áp dụng đơn hàng online qua cổng VNPay & VietQR.': 'Valid for online orders via VNPay & VietQR.',
    'Mua sắm ngay': 'Shop Now',
    'AN TÂM MUA SẮM': 'SHOP WITH CONFIDENCE',
    'Bảo Hành Chính Hãng - Đổi Mới 30 Ngày': 'Official Warranty — 30-Day Replacement',
    'Tra cứu bảo hành điện tử nhanh chóng theo mã đơn.': 'Quick e-warranty lookup by order code.',
    'Đổi mới 30 ngày': '30-day replacement',
    'CHUYÊN TRANG LAPTOP': 'LAPTOP ZONE',
    'Tuần Lễ Laptop AI & Doanh Nhân — Nhẹ Tênh, Pin Cả Ngày': 'AI & Business Laptop Week — Featherlight, All-Day Battery',
    'Ưu đãi riêng cho dòng Ultrabook mỏng nhẹ, tặng kèm balo & chuột không dây.': 'Exclusive deals on ultrabooks, free backpack & wireless mouse.',
    'Xem Laptop ngay': 'Shop Laptops',
    'Xem Laptop ngay →': 'Shop Laptops →',
    'CHUYÊN TRANG ĐIỆN THOẠI': 'SMARTPHONE ZONE',
    'Thế Giới Smartphone 5G — Camera Pro Chính Hãng': '5G Smartphone World — Official Pro Cameras',
    'Thế Giới Smartphone 5G — Camera Pro, Trả Góp 0%': '5G Smartphone World — Pro Cameras, 0% Installment',
    'Hỗ trợ thu cũ đổi mới nhanh chóng, bảo hành chính hãng 12 tháng.': 'Fast trade-in support with 12-month official warranty.',
    'Xem Điện thoại': 'Shop Smartphones',
    'Xem Điện thoại →': 'Shop Smartphones →',
    'Nghe thử ngay': 'Listen Now',
    'APPLE CHÍNH HÃNG': 'OFFICIAL APPLE',
    'MacBook, iPhone, iPad VN/A nguyên seal.': 'Factory-sealed MacBook, iPhone & iPad.',
    'Gian hàng Apple': 'Apple Store',
    'Flagship S-Series, Z-Fold & Tablet AMOLED.': 'Flagship S-Series, Z-Fold & AMOLED Tablets.',
    'Gian hàng Samsung': 'Samsung Store',
    'Hiệu năng đồ họa vượt chuẩn, tản nhiệt mát lạnh.': 'Pro-grade graphics performance, whisper-cool thermals.',
    'Gian hàng ASUS': 'ASUS Store',
    'CHỐNG ỒN CHỦ ĐỘNG': 'ACTIVE NOISE CANCELING',
    'Tai nghe chống ồn hàng đầu thế giới.': 'World-leading noise-canceling headphones.',
    'Khám phá Audio': 'Explore Audio',
    'Săn Deal Cuối Tuần — Giảm Thêm Đến 500K': 'Weekend Deal Hunt — Extra 500K Off',
    'ƯU ĐÃI ĐỘC QUYỀN': 'EXCLUSIVE OFFER',
    'Nhập mã giảm giá khi thanh toán đơn hàng công nghệ chính hãng tại D&D.': 'Apply promo code at checkout for authentic tech at D&D.',
    'Siêu Hội Gaming & Phụ Kiện Giảm 50%': 'Gaming & Accessories Mega Sale — 50% Off',
    'Săn ngay': 'Grab Now',
    'Săn ngay →': 'Grab Now →',
    'Laptop AI 2026 — Giảm Đến 3TR': 'AI Laptops 2026 — Up to 3M Off',
    'Ultrabook & AI PC chính hãng, trả góp 0%.': 'Official Ultrabooks & AI PCs, 0% installment.',
    'Flagship 2026 — Ưu Đãi Độc Quyền': 'Flagship 2026 — Exclusive Deals',
    'Sẵn hàng đủ màu, bảo hành chính hãng 12 tháng.': 'All colors in stock, 12-month official warranty.',
    'Laptop Gaming RTX — Tặng Gear Xịn': 'RTX Gaming Laptops — Free Pro Gear',
    'Màn 165Hz chuẩn màu, tản nhiệt buồng hơi.': 'Color-accurate 165Hz display, vapor-chamber cooling.',
    'Máy Cũ Like New — Đạt QC 8/8': 'Like New Devices — QC 8/8 Certified',
    'Bảo hành 1 đổi 1, kiểm định IMEI minh bạch.': '1-to-1 replacement warranty, transparent IMEI check.',
    'Thu Cũ Đổi Mới — Trợ Giá 3TR': 'Trade-In — Up to 3M Bonus',
    'Định giá online 30 giây, lên đời siêu tiết kiệm.': '30-second online valuation, huge upgrade savings.',

    // Reviews & Misc
    'Đánh giá từ khách hàng': 'Customer Reviews',
    'Viết đánh giá ngay': 'Write a Review',
    'Đăng nhập để đánh giá': 'Sign in to Review',
    'Đã mua hàng': 'Verified Purchase',
    'Phản hồi từ Cửa hàng D&D': 'Reply from D&D Store',
    'Tải ảnh lên': 'Upload Photo',
    'Đăng ký nhận tin': 'Subscribe',
    'Đang cập nhật danh mục': 'Updating categories',
    'Đang tải tin mới...': 'Loading latest news...',
    'Tư vấn tận tâm': 'Dedicated Support',
    'An tâm từ lần chạm đầu tiên': 'Peace of mind from day one',
    'Đúng nhu cầu, đúng ngân sách': 'Right fit, right budget',
    'Nếu có lỗi từ nhà sản xuất': 'For manufacturing defects',
    'Laptop Đồ Họa - Máy Trạm': 'Workstation & Creator Laptops',

    // Seasonal Themes, Hot Sale, Tech News & Recent Admin Labels
    'TẾT': 'TET',
    'NOEL': 'XMAS',
    'Chúc Mừng Năm Mới — Khai xuân công nghệ rộn ràng cùng D&D.': 'Happy Lunar New Year — Kick off the new year in style with D&D.',
    'Giáng sinh an lành — Chọn công nghệ chuẩn gu tại D&D.': 'Merry Christmas — Pick your perfect tech gift at D&D.',
    'Tắt hoa rơi': 'Hide petals',
    'Bật hoa rơi': 'Show petals',
    'Tắt tuyết rơi': 'Hide snow',
    'Bật tuyết rơi': 'Show snow',
    'HOT SALE CUỐI TUẦN': 'WEEKEND HOT SALE',
    'Giảm giá trực tiếp trên giá bán hiện tại của các thiết bị công nghệ bán chạy nhất tại D&D.': 'Direct discounts on current prices of our bestselling tech devices at D&D.',
    'Đang diễn ra': 'Live Now',
    'Sắp diễn ra': 'Upcoming',
    'Đã kết thúc': 'Ended',
    'Đặc quyền Học sinh – Sinh viên: Giảm thêm đến 500K cho Laptop & Tablet chính hãng': 'Student Perks: Extra up to 500K off official Laptops & Tablets',
    'Xem ưu đãi →': 'View offer →',
    'Bàn Phím Cơ & Phụ Kiện Studio – Giảm Sốc Đến 50%': 'Mechanical Keyboards & Studio Gear — Up to 50% Off',
    'Khung nhôm nguyên khối, kết nối đa thiết bị, giao nhanh trong 2 giờ.': 'Unibody aluminum frame, multi-device wireless, 2-hour express delivery.',
    'Áp dụng cho Laptop & Tablet chính hãng.': 'Valid for official Laptops & Tablets.',
    'Định giá nhanh 5 phút, lên đời Flagship mới.': '5-minute valuation, upgrade to the latest Flagship.',
    'Âm Thanh Hi-Res – Giảm Đến 40%': 'Hi-Res Audio — Up to 40% Off',
    'Tai nghe chống ồn & loa di động chính hãng.': 'Official noise-canceling headphones & portable speakers.',
    'Laptop AI 2026': 'AI Laptops 2026',
    'Giảm 3TR': '3M Off',
    'Flagship 2026': 'Flagship 2026',
    'Ưu đãi lớn': 'Big Deals',
    'Gaming RTX': 'RTX Gaming',
    'Tặng Gear': 'Free Gear',
    'Phụ kiện Studio': 'Studio Gear',
    'Giảm 50%': '50% Off',
    'TIN CÔNG NGHỆ': 'TECH NEWS',
    'Góc làm việc': 'Workspace',
    'Tư vấn chọn mua': 'Buying Guides',
    'Mẹo hay mỗi ngày': 'Daily Tips',
    'Tất cả bài viết': 'All Articles',
    'Trung tâm hỗ trợ khách hàng': 'Customer Support Center',
    'Dashboard Báo cáo': 'Analytics Dashboard',
    'Trung tâm Thông báo': 'Notification Center',
    'Bán hàng & CSKH': 'Sales & Support',
    'Tra cứu SP nhanh (CSKH)': 'Quick Lookup (CS)',
    'Đơn hàng & Vận chuyển': 'Orders & Shipping',
    'Bảo hành & Hậu mãi': 'Warranty & After-Sales',
    'Thiết bị bảo hành': 'Warranty Devices',
    'Phiếu yêu cầu bảo hành': 'Warranty Claims',
    'Sản phẩm & Kho': 'Products & Inventory',
    'Kho máy Like New (IMEI)': 'Like New Vault (IMEI)',
    'Điều chuyển chi nhánh': 'Branch Transfers',
    'Danh mục sản phẩm': 'Categories',
    'Tiếp thị & Thu cũ': 'Marketing & Trade-In',
    'Chiến dịch & Lịch Sale': 'Campaigns & Schedules',
    'Banner & Quảng cáo': 'Banners & Ads',
    'Video Shorts & Review': 'Shorts & Reviews',
    'Góc công nghệ & Tin tức': 'Tech Corner & News',
    'Quy tắc định giá Thu cũ': 'Trade-In Pricing Rules',
    'Hệ thống & Nhân sự': 'System & Staff',
    'Ma trận Phân quyền': 'Permissions Matrix',
    'Quản lý Nhân sự': 'Staff Management',
    'Quản lý Chi nhánh': 'Branch Management',
    'Địa chỉ & Vận chuyển': 'Store & Seasonal Theme',
    'Cấu hình Cửa hàng & Giao diện theo mùa': 'Store Settings & Seasonal Theme',
    'Giao diện theo mùa': 'Seasonal Theme',
    'Tự động theo lịch': 'Auto Schedule',
    'Mặc định': 'Default',
    'Đang gửi đánh giá...': 'Submitting review...',
};

const NORMALIZED_DICTIONARY = Object.fromEntries(
    Object.entries(STATIC_DICTIONARY).map(([k, v]) => [k.toLowerCase(), v])
);

const PATTERN_RULES = [
    [/^Giảm\s+(\d+%?)$/i, 'Save $1'],
    [/^Giảm\s+([\d.,]+(?:đ| đ|K|TR))$/i, 'Save $1'],
    [/^Tiết kiệm\s+([\d.,]+(?:\s*(?:đ|VNĐ|K|TR|%))?)$/i, 'Save $1'],
    [/^Đơn từ\s+([\d.,]+(?:\s*(?:đ|VNĐ|K|TR|triệu))?)$/i, 'Min. order $1'],
    [/^Tối đa\s+([\d.,]+(?:\s*(?:đ|VNĐ|K|TR|%))?)$/i, 'Up to $1'],
    [/^Còn\s+(\d+)\s+lượt$/i, '$1 left'],
    [/^Còn\s+(\d+)\s+sản phẩm$/i, '$1 in stock'],
    [/^Đã bán\s+(\d+)\/(\d+)\s+suất$/i, 'Sold $1/$2'],
    [/^Giảm thêm đến\s+([\d.,]+(?:\s*(?:đ|VNĐ|K|TR|%))?)$/i, 'Extra off up to $1'],
    [/^Xem thêm\s+(\d+)\s+ưu đãi HSSV$/i, 'See more $1 Student Deals'],
    [/^(\d+)\s+chưa đọc$/i, '$1 unread'],
    [/^(\d+)\s+gợi ý hàng đầu$/i, 'Top $1 suggestions'],
    [/^(\d+)\s+sản phẩm$/i, '$1 products'],
    [/^(\d+)\s+đánh giá$/i, '$1 reviews'],
    [/^(\d+)\s+tháng$/i, '$1 months'],
    [/^(\d+)\s+ngày$/i, '$1 days'],
    [/^Bảo hành\s+(\d+)\s+tháng$/i, '$1-Month Warranty'],
    [/^Bảo hành\s+(\d+)\s+năm$/i, '$1-Year Warranty'],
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

function lookupStatic(text) {
    if (Object.prototype.hasOwnProperty.call(STATIC_DICTIONARY, text)) {
        return STATIC_DICTIONARY[text];
    }
    const lower = text.toLowerCase();
    if (Object.prototype.hasOwnProperty.call(NORMALIZED_DICTIONARY, lower)) {
        const hit = NORMALIZED_DICTIONARY[lower];
        const isAllCaps = text === text.toUpperCase() && text !== lower;
        return isAllCaps ? hit.toUpperCase() : hit;
    }
    return null;
}

function needsTranslation(text) {
    if (!text) return false;
    const trimmed = text.trim();
    if (trimmed.length < 2 || trimmed.length > 600) return false;
    if (lookupStatic(trimmed)) return true;
    const withoutTrail = trimmed.replace(/[:→•]+$/u, '').trim();
    if (withoutTrail && lookupStatic(withoutTrail)) return true;
    return VI_DIACRITICS_RE.test(trimmed);
}

function translateSync(trimmed, localCache) {
    const direct = lookupStatic(trimmed);
    if (direct) {
        return direct;
    }
    const trailMatch = trimmed.match(/^(.*?)(\s*[:→]+)$/u);
    if (trailMatch) {
        const base = trailMatch[1].trim();
        const suffix = trailMatch[2];
        const baseHit = lookupStatic(base);
        if (baseHit) {
            return `${baseHit}${suffix}`;
        }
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
    const priorityQueue = new Set();
    const deferredQueue = new Set();
    let activeRequests = 0;
    let flushTimer = null;
    let scanTimer = null;
    let isApplying = false;

    function isNearViewport(nodeOrEl) {
        try {
            const el = nodeOrEl && nodeOrEl.nodeType === Node.ELEMENT_NODE
                ? nodeOrEl
                : nodeOrEl?.parentElement;
            if (!el || typeof el.getBoundingClientRect !== 'function') {
                return false;
            }
            const rect = el.getBoundingClientRect();
            if (rect.width === 0 && rect.height === 0) {
                return false;
            }
            const threshold = (window.innerHeight || 900) * 1.3;
            return rect.top <= threshold && rect.bottom >= -150;
        } catch {
            return false;
        }
    }

    function enqueueText(trimmed, highPriority) {
        if (inFlight.has(trimmed)) {
            return;
        }
        if (highPriority) {
            deferredQueue.delete(trimmed);
            priorityQueue.add(trimmed);
        } else if (!priorityQueue.has(trimmed)) {
            deferredQueue.add(trimmed);
        }
    }

    function totalQueued() {
        return priorityQueue.size + deferredQueue.size;
    }

    function registerNodeForRemote(trimmed, textNode, originalRaw) {
        if (!pendingNodesByText.has(trimmed)) {
            pendingNodesByText.set(trimmed, []);
        }
        pendingNodesByText.get(trimmed).push({ node: textNode, raw: originalRaw });
        enqueueText(trimmed, isNearViewport(textNode));
    }

    function registerAttrForRemote(trimmed, el, attrName) {
        if (!pendingAttrsByText.has(trimmed)) {
            pendingAttrsByText.set(trimmed, []);
        }
        pendingAttrsByText.get(trimmed).push({ el, attrName });
        enqueueText(trimmed, attrName === '__doc_title__' || isNearViewport(el));
    }

    function processRoot(root, immediate = false) {
        if (!root) return;

        // Translate document title once
        if (root === document.body && document.title && needsTranslation(document.title)) {
            const trimmedTitle = document.title.trim();
            const instant = translateSync(trimmedTitle, localCache);
            if (instant) {
                document.title = instant;
            } else if (!inFlight.has(trimmedTitle)) {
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

        isApplying = true;
        try {
            for (const textNode of textNodes) {
                const raw = textNode.nodeValue || '';
                const trimmed = raw.trim();
                const instant = translateSync(trimmed, localCache);
                if (instant && !VI_DIACRITICS_RE.test(instant)) {
                    textNode.nodeValue = applyWithPadding(raw, instant);
                } else {
                    registerNodeForRemote(trimmed, textNode, raw);
                }
            }

            // 2. Walk translatable attributes
            const attrSelector = '[placeholder], [title], [aria-label], [data-tooltip], input[type="submit"][value], input[type="button"][value], input[type="reset"][value]';
            const elements = root instanceof Element && root.matches(attrSelector)
                ? [root, ...root.querySelectorAll(attrSelector)]
                : [...root.querySelectorAll(attrSelector)];

            for (const el of elements) {
                if (shouldSkipElement(el)) continue;
                const attrsToCheck = ['placeholder', 'title', 'aria-label', 'data-tooltip'];
                if (el.tagName === 'INPUT' && ['submit', 'button', 'reset'].includes((el.getAttribute('type') || '').toLowerCase())) {
                    attrsToCheck.push('value');
                }
                for (const attrName of attrsToCheck) {
                    const val = el.getAttribute(attrName);
                    if (!val || !needsTranslation(val)) continue;
                    const trimmed = val.trim();
                    const instant = translateSync(trimmed, localCache);
                    if (instant && !VI_DIACRITICS_RE.test(instant)) {
                        el.setAttribute(attrName, instant);
                    } else {
                        registerAttrForRemote(trimmed, el, attrName);
                    }
                }
            }
        } finally {
            isApplying = false;
        }

        if (totalQueued() > 0) {
            scheduleFlush(immediate);
        }
    }

    function takeNextBatch() {
        const batch = [];
        for (const text of priorityQueue) {
            if (batch.length >= BATCH_SIZE) break;
            priorityQueue.delete(text);
            inFlight.add(text);
            batch.push(text);
        }
        for (const text of deferredQueue) {
            if (batch.length >= BATCH_SIZE) break;
            deferredQueue.delete(text);
            inFlight.add(text);
            batch.push(text);
        }
        return batch;
    }

    function scheduleFlush(immediate = false) {
        if (immediate) {
            if (flushTimer) {
                window.clearTimeout(flushTimer);
                flushTimer = null;
            }
            pumpQueue();
            return;
        }
        if (flushTimer) return;
        flushTimer = window.setTimeout(() => {
            flushTimer = null;
            pumpQueue();
        }, 35);
    }

    function pumpQueue() {
        while (activeRequests < MAX_CONCURRENT_REQUESTS && totalQueued() > 0) {
            const batch = takeNextBatch();
            if (batch.length === 0) {
                break;
            }
            flushBatch(batch);
        }
    }

    async function flushBatch(batch) {
        activeRequests += 1;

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

                isApplying = true;
                try {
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
                } finally {
                    isApplying = false;
                }

                if (cacheChanged) {
                    saveLocalCache(localCache);
                }
            }
        } catch {
            // Silently keep original text on network error
        } finally {
            activeRequests = Math.max(0, activeRequests - 1);
            batch.forEach((text) => inFlight.delete(text));
            if (totalQueued() > 0) {
                pumpQueue();
            }
        }
    }

    // Run immediately on DOM ready (0ms flush delay for initial viewport!)
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => processRoot(document.body, true), { once: true });
    } else {
        processRoot(document.body, true);
    }

    // Watch for dynamically injected content (Alpine modals/tabs, AJAX search, AI chat)
    const observer = new MutationObserver((mutations) => {
        if (isApplying) return;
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
