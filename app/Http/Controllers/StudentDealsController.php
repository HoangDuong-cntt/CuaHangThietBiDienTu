<?php

namespace App\Http\Controllers;

use App\Mail\StudentVerificationOtpMail;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\MarketingCampaign;
use App\Models\Product;
use App\Models\StudentVerification;
use App\Services\AdminNotificationService;
use App\Services\HomepageMarketingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class StudentDealsController extends Controller
{
    public function __construct(
        private readonly HomepageMarketingService $homepageMarketingService,
    ) {}

    /**
     * Trang Đặc quyền Ưu đãi Học sinh - Sinh viên (/student-deals).
     * Mã giảm giá HSSV chỉ được mở khóa và hiển thị khi tài khoản đã xác minh D&D Student.
     */
    public function index(Request $request): View
    {
        $backToSchoolCampaign = $this->homepageMarketingService->getBackToSchoolCampaign();
        $isBackToSchoolOpen = $backToSchoolCampaign !== null
            ? $backToSchoolCampaign->shouldBeActiveAt(now())
            : false;
        $campaignScheduleStatus = $backToSchoolCampaign?->scheduleStatus() ?? MarketingCampaign::STATUS_ENDED;
        $daysUntilBackToSchool = ($backToSchoolCampaign?->starts_at && $backToSchoolCampaign->starts_at->isFuture())
            ? (int) now()->diffInDays($backToSchoolCampaign->starts_at)
            : null;

        $user = $request->user();
        $isVerifiedStudent = $user?->isVerifiedStudent() ?? false;
        $isFreshmanStudent = $user?->isFreshmanStudent() ?? false;
        $latestVerification = $user?->latestStudentVerification;
        $activeVerification = $user?->activeStudentVerification();

        $pendingEduOtp = $user
            ? $user->studentVerifications()
                ->where('verification_method', StudentVerification::METHOD_EDU_EMAIL)
                ->where('status', StudentVerification::STATUS_PENDING)
                ->whereNotNull('otp_code_hash')
                ->where('otp_expires_at', '>', now())
                ->latest('id')
                ->first()
            : null;

        $eduCoupons = $this->loadRegularStudentCoupons($isVerifiedStudent);
        $backToSchoolCoupons = $isBackToSchoolOpen
            ? $this->loadBackToSchoolCoupons($isFreshmanStudent, $isVerifiedStudent, $backToSchoolCampaign?->id)
            : collect();

        $laptopProducts = $this->loadProductsByCategorySlugs(
            ['office-laptops', 'laptop-gaming', 'workstation-laptops', 'laptop', 'laptop-van-phong', 'laptop-do-hoa'],
            12,
            500000,
            1000000
        );

        $mobileTabletProducts = $this->loadProductsByCategorySlugs(
            ['tablets', 'iphone', 'android-phones', 'smartphones', 'may-tinh-bang', 'dien-thoai-android', 'dien-thoai'],
            12,
            300000,
            500000
        );

        $audioProducts = $this->loadProductsByCategorySlugs(
            ['headphones-speakers', 'audio', 'tai-nghe-loa', 'am-thanh'],
            12,
            100000,
            300000
        );

        $accessoryProducts = $this->loadProductsByCategorySlugs(
            ['mice-keyboards', 'accessories', 'chuot-ban-phim', 'phu-kien'],
            12,
            100000,
            200000
        );

        $showcaseBlocks = [
            [
                'id' => 'block-laptop',
                'short_label' => 'Laptop',
                'jump_title' => 'LAPTOP · VĂN PHÒNG & GAMING',
                'jump_discount' => 'Giảm thêm đến 1 Triệu',
                'banner_eyebrow' => 'KHỞI ĐẦU HÀNH TRÌNH TRI THỨC',
                'banner_title' => 'LAPTOP',
                'banner_highlight' => 'Giảm thêm đến 1 Triệu',
                'banner_note' => 'Tặng balo chống sốc · Hỗ trợ cài bộ công cụ học tập miễn phí',
                'banner_image' => '/images/banners/edu-vertical-laptop.jpg',
                'perk_strip' => 'Đặc quyền D&D Student: Giảm thêm đến 1.000.000đ cho Laptop học tập, đồ họa & gaming',
                'shop_url' => '/shop?category=laptop',
                'theme' => 'blue',
                'filter_mode' => 'category',
                'filters' => [
                    ['key' => 'all', 'label' => 'Tất cả'],
                    ['key' => 'office-laptops', 'label' => 'Văn phòng - Mỏng nhẹ'],
                    ['key' => 'laptop-gaming', 'label' => 'Laptop Gaming'],
                    ['key' => 'workstation-laptops', 'label' => 'Đồ họa - Máy trạm'],
                ],
                'products' => $laptopProducts,
                'thumb_url' => $laptopProducts[0]['image_url'] ?? '/images/banners/hero-laptop-ai.jpg',
            ],
            [
                'id' => 'block-mobile-tablet',
                'short_label' => 'Điện thoại & Tablet',
                'jump_title' => 'ĐIỆN THOẠI & TABLET',
                'jump_discount' => 'Giảm thêm đến 500K',
                'banner_eyebrow' => 'COMBO HỌC TẬP HIỆN ĐẠI',
                'banner_title' => 'ĐIỆN THOẠI · TABLET',
                'banner_highlight' => 'Giảm thêm đến 500K',
                'banner_note' => 'Hỗ trợ ghi chú học tập · Thu cũ đổi mới trợ giá cao',
                'banner_image' => '/images/banners/edu-vertical-mobile-tablet.jpg',
                'perk_strip' => 'Đặc quyền D&D Student: Giảm thêm đến 500.000đ cho Tablet & Smartphone chính hãng',
                'shop_url' => '/shop?category=tablets',
                'theme' => 'indigo',
                'filter_mode' => 'category',
                'filters' => [
                    ['key' => 'all', 'label' => 'Tất cả'],
                    ['key' => 'tablets', 'label' => 'Máy tính bảng'],
                    ['key' => 'iphone', 'label' => 'iPhone'],
                    ['key' => 'android-phones', 'label' => 'Android Flagship'],
                ],
                'products' => $mobileTabletProducts,
                'thumb_url' => $mobileTabletProducts[0]['image_url'] ?? '/images/banners/hero-flagship-phone.jpg',
            ],
            [
                'id' => 'block-audio',
                'short_label' => 'Âm thanh',
                'jump_title' => 'THIẾT BỊ ÂM THANH',
                'jump_discount' => 'Giảm thêm đến 300K',
                'banner_eyebrow' => 'HỌC HẾT MÌNH · CHILL HẾT CỠ',
                'banner_title' => 'ÂM THANH HI-RES',
                'banner_highlight' => 'Giảm thêm đến 300K',
                'banner_note' => 'Tai nghe chống ồn học online · Loa di động chính hãng',
                'banner_image' => '/images/banners/edu-vertical-audio.jpg',
                'perk_strip' => 'Đặc quyền D&D Student: Giảm thêm đến 300.000đ cho Tai nghe chống ồn & Loa di động',
                'shop_url' => '/shop?category=audio',
                'theme' => 'emerald',
                'filter_mode' => 'brand',
                'filters' => $this->buildBrandFilters($audioProducts),
                'products' => $audioProducts,
                'thumb_url' => $audioProducts[0]['image_url'] ?? '/images/catalog/audio-headphones.jpg',
            ],
            [
                'id' => 'block-accessories',
                'short_label' => 'Phụ kiện',
                'jump_title' => 'PHỤ KIỆN & GEAR',
                'jump_discount' => 'Giảm thêm đến 200K',
                'banner_eyebrow' => 'HỌC DỄ HƠN · LÀM NHANH HƠN',
                'banner_title' => 'PHỤ KIỆN CÔNG NGHỆ',
                'banner_highlight' => 'Giảm thêm đến 200K',
                'banner_note' => 'Chuột công thái học · Bàn phím cơ · Sạc nhanh & Hub kết nối',
                'banner_image' => '/images/banners/edu-vertical-accessories.jpg',
                'perk_strip' => 'Đặc quyền D&D Student: Giảm trực tiếp cho chuột, bàn phím & phụ kiện học tập',
                'shop_url' => '/shop?category=accessories',
                'theme' => 'slate',
                'filter_mode' => 'brand',
                'filters' => $this->buildBrandFilters($accessoryProducts),
                'products' => $accessoryProducts,
                'thumb_url' => $accessoryProducts[0]['image_url'] ?? '/images/catalog/accessories-kit.jpg',
            ],
        ];

        return view('client.student-deals.index', [
            'eduCoupons' => $eduCoupons,
            'backToSchoolCoupons' => $backToSchoolCoupons,
            'showcaseBlocks' => $showcaseBlocks,
            'isVerifiedStudent' => $isVerifiedStudent,
            'isFreshmanStudent' => $isFreshmanStudent,
            'activeVerification' => $activeVerification,
            'latestVerification' => $latestVerification,
            'pendingEduOtp' => $pendingEduOtp,
            'backToSchoolCampaign' => $backToSchoolCampaign,
            'isBackToSchoolOpen' => $isBackToSchoolOpen,
            'campaignScheduleStatus' => $campaignScheduleStatus,
            'daysUntilBackToSchool' => $daysUntilBackToSchool,
        ]);
    }

    /**
     * Bước 1 (Xác minh tức thì): Gửi mã OTP 6 số đến email trường học (.edu.vn / .edu).
     */
    public function sendEduEmailOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isVerifiedStudent()) {
            return redirect()->to(route('student-deals.index').'#edu-vouchers')
                ->with('success', 'Tài khoản của bạn đã xác minh D&D Student và đã mở khóa toàn bộ Voucher HSSV!');
        }

        $currentYear = (int) now()->year;
        $validated = $request->validate([
            'student_type' => ['nullable', 'string', 'in:'.implode(',', array_keys(StudentVerification::STUDENT_TYPES))],
            'admission_year' => ['nullable', 'integer', 'min:2015', 'max:'.($currentYear + 1)],
            'school_name' => ['required', 'string', 'max:180'],
            'edu_email' => [
                'required',
                'email:rfc',
                'max:180',
                'regex:/@([a-z0-9-]+\.)+(edu\.vn|edu)$/i',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $email = strtolower(trim((string) $value));
                    $domain = substr($email, (int) strrpos($email, '@') + 1);

                    if ($domain === '' || ! checkdnsrr($domain, 'MX')) {
                        $fail("Tên miền trường học [{$domain}] không tồn tại máy chủ email thật (MX). Vui lòng nhập đúng email trường cấp hoặc dùng tab tải ảnh Thẻ HSSV.");
                    }
                },
            ],
        ], [
            'student_type.in' => 'Loại đối tượng Học sinh - Sinh viên không hợp lệ.',
            'admission_year.integer' => 'Năm nhập học không hợp lệ.',
            'school_name.required' => 'Vui lòng nhập tên trường học / cơ sở đào tạo.',
            'edu_email.required' => 'Vui lòng nhập địa chỉ email trường học.',
            'edu_email.email' => 'Địa chỉ email trường học không hợp lệ.',
            'edu_email.regex' => 'Email trường học phải có tên trường hợp lệ và kết thúc bằng .edu.vn hoặc .edu (ví dụ: mssv@ntu.edu.vn).',
        ]);

        $studentType = $validated['student_type'] ?? StudentVerification::TYPE_REGULAR;
        $admissionYear = $studentType === StudentVerification::TYPE_FRESHMAN
            ? (int) ($validated['admission_year'] ?? $currentYear)
            : (isset($validated['admission_year']) ? (int) $validated['admission_year'] : null);

        $eduEmail = strtolower(trim((string) $validated['edu_email']));
        $schoolName = trim((string) $validated['school_name']);

        $alreadyUsedByOther = StudentVerification::query()
            ->currentlyActive()
            ->where('edu_email', $eduEmail)
            ->where('user_id', '!=', $user->id)
            ->exists();

        if ($alreadyUsedByOther) {
            return redirect()->to(route('student-deals.index').'#edu-verify')
                ->withInput()
                ->withErrors([
                    'edu_email' => 'Email trường học này đã được liên kết xác minh với một tài khoản khác.',
                ]);
        }

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        StudentVerification::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'verification_method' => StudentVerification::METHOD_EDU_EMAIL,
                'status' => StudentVerification::STATUS_PENDING,
            ],
            [
                'student_type' => $studentType,
                'admission_year' => $admissionYear,
                'school_name' => $schoolName,
                'edu_email' => $eduEmail,
                'otp_code_hash' => Hash::make($otpCode),
                'otp_expires_at' => now()->addMinutes(15),
                'rejection_reason' => null,
            ]
        );

        Mail::to($eduEmail)->send(new StudentVerificationOtpMail(
            otpCode: $otpCode,
            schoolName: $schoolName,
            studentName: $user->name,
            expiresMinutes: 15
        ));

        return redirect()->to(route('student-deals.index').'#edu-verify')
            ->with('success', "Đã gửi mã OTP 6 số đến [{$eduEmail}]. Vui lòng kiểm tra hộp thư và nhập mã trong vòng 15 phút để mở khóa Voucher HSSV.");
    }

    /**
     * Bước 2 (Xác minh tức thì): Kiểm tra mã OTP và kích hoạt trạng thái D&D Student 1 năm.
     */
    public function confirmEduEmailOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Vui lòng nhập mã OTP 6 số đã gửi về email trường học.',
            'otp_code.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ]);

        $verification = StudentVerification::query()
            ->where('user_id', $user->id)
            ->where('verification_method', StudentVerification::METHOD_EDU_EMAIL)
            ->where('status', StudentVerification::STATUS_PENDING)
            ->latest('id')
            ->first();

        if (! $verification || ! $verification->otp_code_hash || ! $verification->otp_expires_at) {
            return redirect()->to(route('student-deals.index').'#edu-verify')
                ->withErrors(['otp_code' => 'Chưa có yêu cầu mã OTP hợp lệ. Vui lòng gửi lại mã xác minh.']);
        }

        if ($verification->otp_expires_at->isPast()) {
            return redirect()->to(route('student-deals.index').'#edu-verify')
                ->withErrors(['otp_code' => 'Mã OTP đã hết hạn (15 phút). Vui lòng yêu cầu gửi lại mã mới.']);
        }

        if (! Hash::check((string) $validated['otp_code'], $verification->otp_code_hash)) {
            return redirect()->to(route('student-deals.index').'#edu-verify')
                ->withErrors(['otp_code' => 'Mã OTP không chính xác. Vui lòng kiểm tra lại email trường học.']);
        }

        $verification->update([
            'status' => StudentVerification::STATUS_APPROVED,
            'otp_code_hash' => null,
            'otp_expires_at' => null,
            'verified_at' => now(),
            'expires_at' => now()->addYear(),
            'rejection_reason' => null,
        ]);

        return redirect()->to(route('student-deals.index').'#edu-vouchers')
            ->with('success', 'Xác minh D&D Student thành công! Toàn bộ Kho Voucher Học sinh - Sinh viên đã được mở khóa cho tài khoản của bạn.');
    }

    /**
     * Xác minh thủ công (Học sinh THPT / Tân sinh viên): Tải ảnh thẻ HSSV / giấy báo nhập học để Admin duyệt.
     */
    public function submitIdCard(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isVerifiedStudent()) {
            return redirect()->to(route('student-deals.index').'#edu-vouchers')
                ->with('success', 'Tài khoản của bạn đã xác minh D&D Student thành công trước đó.');
        }

        $currentYear = (int) now()->year;
        $validated = $request->validate([
            'student_type' => ['nullable', 'string', 'in:'.implode(',', array_keys(StudentVerification::STUDENT_TYPES))],
            'admission_year' => ['nullable', 'integer', 'min:2015', 'max:'.($currentYear + 1)],
            'card_school_name' => ['required', 'string', 'max:180'],
            'student_code' => ['required', 'string', 'max:60'],
            'card_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'student_type.in' => 'Loại đối tượng Học sinh - Sinh viên không hợp lệ.',
            'admission_year.integer' => 'Năm nhập học không hợp lệ.',
            'card_school_name.required' => 'Vui lòng nhập tên trường học.',
            'student_code.required' => 'Vui lòng nhập mã số học sinh / sinh viên (hoặc số báo danh).',
            'card_image.required' => 'Vui lòng tải ảnh chụp Thẻ HSSV hoặc Giấy báo trúng tuyển.',
            'card_image.image' => 'Tệp tải lên phải là hình ảnh hợp lệ (JPG, PNG, WEBP).',
            'card_image.max' => 'Ảnh thẻ HSSV không được vượt quá 4MB.',
        ]);

        $studentType = $validated['student_type'] ?? StudentVerification::TYPE_REGULAR;
        $admissionYear = $studentType === StudentVerification::TYPE_FRESHMAN
            ? (int) ($validated['admission_year'] ?? $currentYear)
            : (isset($validated['admission_year']) ? (int) $validated['admission_year'] : null);

        $storedPath = $request->file('card_image')->store('student-verifications', 'public');

        $verification = StudentVerification::create([
            'user_id' => $user->id,
            'verification_method' => StudentVerification::METHOD_ID_CARD,
            'student_type' => $studentType,
            'admission_year' => $admissionYear,
            'status' => StudentVerification::STATUS_PENDING,
            'school_name' => trim((string) $validated['card_school_name']),
            'student_code' => trim((string) $validated['student_code']),
            'card_image_path' => $storedPath,
            'note' => isset($validated['note']) && trim((string) $validated['note']) !== ''
                ? trim((string) $validated['note'])
                : null,
        ]);

        app(AdminNotificationService::class)->studentVerificationSubmitted($verification);

        return redirect()->to(route('student-deals.index').'#edu-verify')
            ->with('success', 'Đã gửi hồ sơ xác minh thẻ HSSV thành công! Quản trị viên sẽ kiểm tra và duyệt sớm nhất (thông báo sẽ gửi vào chuông của bạn).');
    }

    /**
     * Tải danh sách mã ưu đãi HSSV quanh năm (student_tier = all_students, campaign_id = null).
     * CHỈ trả về mã code thật khi người dùng đã xác minh HSSV thành công.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function loadRegularStudentCoupons(bool $isVerifiedStudent): Collection
    {
        $priorityOrder = [
            'HSSVLAPTOP500' => 1,
            'HSSVLAPTOP1TR' => 2,
            'HSSVPHUKIEN100' => 3,
        ];

        $coupons = Coupon::query()
            ->active()
            ->validTime()
            ->forRegularStudents()
            ->where('code', 'not like', 'TI-%')
            ->where(function (Builder $query): void {
                $query->whereNull('usage_limit')
                    ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->get()
            ->sortBy(fn (Coupon $coupon): int => $priorityOrder[strtoupper($coupon->code)] ?? 99)
            ->take(4)
            ->values();

        return $coupons->map(fn (Coupon $coupon): array => $this->formatStudentCouponCard(
            coupon: $coupon,
            isUnlocked: $isVerifiedStudent,
            maskedCode: 'HSSV-••••••',
            requiresFreshman: false,
            isVerifiedStudent: $isVerifiedStudent,
        ));
    }

    /**
     * Tải danh sách mã ưu đãi Back to School dành riêng Tân sinh viên năm nhất.
     * CHỈ trả về mã code thật khi người dùng đã xác minh là Tân sinh viên (student_type = freshman).
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function loadBackToSchoolCoupons(bool $isFreshmanStudent, bool $isVerifiedStudent, ?int $campaignId): Collection
    {
        $priorityOrder = [
            'BACKTOSCHOOL10' => 1,
            'TANSINHVIEN1TR' => 2,
        ];

        $coupons = Coupon::query()
            ->active()
            ->validTime()
            ->forBackToSchool($campaignId)
            ->where('code', 'not like', 'TI-%')
            ->where(function (Builder $query): void {
                $query->whereNull('usage_limit')
                    ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->get()
            ->sortBy(fn (Coupon $coupon): int => $priorityOrder[strtoupper($coupon->code)] ?? 99)
            ->take(4)
            ->values();

        return $coupons->map(function (Coupon $coupon) use ($isFreshmanStudent, $isVerifiedStudent): array {
            $requiresFreshman = $coupon->isFreshmanOnly();
            $isUnlocked = $requiresFreshman ? $isFreshmanStudent : $isVerifiedStudent;

            return $this->formatStudentCouponCard(
                coupon: $coupon,
                isUnlocked: $isUnlocked,
                maskedCode: 'BTS-••••••',
                requiresFreshman: $requiresFreshman,
                isVerifiedStudent: $isVerifiedStudent,
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatStudentCouponCard(
        Coupon $coupon,
        bool $isUnlocked,
        string $maskedCode,
        bool $requiresFreshman,
        bool $isVerifiedStudent,
    ): array {
        $valueLabel = $coupon->discount_type === 'percentage'
            ? 'Giảm '.rtrim(rtrim((string) $coupon->discount_value, '0'), '.').'%'
            : 'Giảm '.number_format((float) $coupon->discount_value, 0, ',', '.').'đ';

        $maxNote = $coupon->discount_type === 'percentage' && $coupon->max_discount_amount
            ? 'Tối đa '.number_format((float) $coupon->max_discount_amount, 0, ',', '.').'đ'
            : 'Áp dụng trực tiếp tại giỏ hàng';

        $minOrder = (float) $coupon->min_order_amount > 0
            ? 'Đơn từ '.number_format((float) $coupon->min_order_amount, 0, ',', '.').'đ'
            : 'Áp dụng mọi đơn hàng';

        return [
            'code' => $isUnlocked ? $coupon->code : null,
            'masked_code' => $maskedCode,
            'is_unlocked' => $isUnlocked,
            'requires_freshman' => $requiresFreshman,
            'is_regular_student_blocked' => $requiresFreshman && $isVerifiedStudent && ! $isUnlocked,
            'value_label' => $valueLabel,
            'max_note' => $maxNote,
            'min_order' => $minOrder,
            'expires_at' => $coupon->expires_at?->format('d/m/Y'),
            'remaining' => $coupon->usage_limit !== null
                ? max(0, $coupon->usage_limit - $coupon->used_count)
                : null,
        ];
    }

    /**
     * Tải danh sách sản phẩm thuộc các danh mục ưu đãi HSSV.
     *
     * @param  list<string>  $slugs
     * @return list<array<string, mixed>>
     */
    private function loadProductsByCategorySlugs(
        array $slugs,
        int $limit = 12,
        int $defaultEduBonus = 300000,
        int $highTierEduBonus = 500000
    ): array {
        $categoryIds = Category::query()
            ->whereIn('slug', $slugs)
            ->pluck('id')
            ->all();

        $query = Product::query()
            ->with(['brand', 'category.parent', 'images', 'variants'])
            ->withCount(['approvedReviews as reviews_count'])
            ->withAvg('approvedReviews as average_rating', 'rating')
            ->where('is_active', true);

        if (! empty($categoryIds)) {
            $query->whereIn('category_id', $categoryIds);
        }

        $products = $query
            ->orderByRaw('CASE WHEN sale_price IS NOT NULL AND sale_price < base_price THEN 0 ELSE 1 END ASC')
            ->orderByDesc('total_sold')
            ->limit($limit)
            ->get();

        return $products->map(function (Product $product) use ($defaultEduBonus, $highTierEduBonus): array {
            $basePrice = (float) $product->base_price;
            $currentPrice = $product->current_price;
            $discountPercent = $product->is_on_sale && $basePrice > 0
                ? (int) round((($basePrice - $currentPrice) / $basePrice) * 100)
                : 0;

            $eduBonus = $currentPrice >= 20000000
                ? $highTierEduBonus
                : ($currentPrice >= 5000000 ? $defaultEduBonus : min($defaultEduBonus, 100000));

            $primaryImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
            $rootCategory = $product->category?->parent ?? $product->category;

            return [
                'id' => $product->id,
                'default_variant_id' => $product->variants->first()?->id ?? $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'brand' => $product->brand?->name ?? 'D&D Store',
                'brand_key' => strtolower((string) ($product->brand?->slug ?? 'other')),
                'category' => $product->category?->name ?? 'Công nghệ',
                'category_slug' => $product->category?->slug ?? 'all',
                'root_category_id' => $rootCategory?->id ?? 0,
                'root_category_name' => $rootCategory?->name ?? 'Thiết bị',
                'current_price' => $currentPrice,
                'price_formatted' => number_format($currentPrice, 0, ',', '.').'đ',
                'base_price_formatted' => number_format($basePrice, 0, ',', '.').'đ',
                'is_on_sale' => $product->is_on_sale,
                'discount_percent' => $discountPercent,
                'edu_bonus_formatted' => number_format($eduBonus, 0, ',', '.').'đ',
                'edu_estimated_price_formatted' => number_format(max(0, $currentPrice - $eduBonus), 0, ',', '.').'đ',
                'average_rating' => $product->average_rating ? round((float) $product->average_rating, 1) : null,
                'reviews_count' => (int) ($product->reviews_count ?? 0),
                'image_url' => $primaryImage?->image_url ?? '/images/placeholder.svg',
            ];
        })->all();
    }

    /**
     * Tạo danh sách pill lọc theo thương hiệu từ nhóm sản phẩm đã tải.
     *
     * @param  list<array<string, mixed>>  $products
     * @return list<array{key: string, label: string}>
     */
    private function buildBrandFilters(array $products): array
    {
        $filters = [['key' => 'all', 'label' => 'Tất cả']];
        $seen = [];

        foreach ($products as $product) {
            $key = (string) ($product['brand_key'] ?? '');
            $label = (string) ($product['brand'] ?? '');
            if ($key === '' || $key === 'other' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $filters[] = ['key' => $key, 'label' => $label];
            if (count($filters) >= 6) {
                break;
            }
        }

        return $filters;
    }
}
