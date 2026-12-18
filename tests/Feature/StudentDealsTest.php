<?php

namespace Tests\Feature;

use App\Mail\StudentVerificationOtpMail;
use App\Models\Coupon;
use App\Models\MarketingCampaign;
use App\Models\MarketingShortcut;
use App\Models\Role;
use App\Models\StudentVerification;
use App\Models\User;
use App\Notifications\StudentVerificationStatusNotification;
use Database\Seeders\BrandSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CouponSeeder;
use Database\Seeders\HomepageMarketingSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentDealsTest extends TestCase
{
    use RefreshDatabase;

    private function createStudentOnlyCoupon(string $code = 'HSSVTEST10'): Coupon
    {
        return Coupon::updateOrCreate(
            ['code' => $code],
            [
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'min_order_amount' => 15000000,
                'max_discount_amount' => 2000000,
                'usage_limit' => 100,
                'usage_limit_per_user' => 1,
                'used_count' => 10,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonth(),
                'is_active' => true,
                'is_student_only' => true,
                'student_tier' => Coupon::TIER_ALL_STUDENTS,
                'campaign_id' => null,
            ]
        );
    }

    private function createCustomer(string $email = 'student@example.com'): User
    {
        return User::create([
            'name' => 'Nguyen Van A',
            'email' => $email,
            'phone' => '0901234567',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_guest_and_unverified_user_cannot_see_or_apply_student_vouchers(): void
    {
        $this->seed([
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            CouponSeeder::class,
        ]);

        $this->createStudentOnlyCoupon('BACKTOSCHOOL10');

        // 1. Guest không nhìn thấy mã thật trong HTML và không thể áp dụng qua API
        $guestPage = $this->get(route('student-deals.index'));
        $guestPage->assertOk();
        $guestPage->assertSee('Đặc Quyền Học Sinh – Sinh Viên D&amp;D Edu', false);
        $guestPage->assertSee('Nhóm Hàng Ưu Đãi Học Sinh – Sinh Viên');
        $guestPage->assertSee('HSSV-••••••');
        $guestPage->assertDontSee('BACKTOSCHOOL10');
        $guestPage->assertSee('block-laptop', false);
        $guestPage->assertSee('block-mobile-tablet', false);
        $guestPage->assertSee('block-audio', false);
        $guestPage->assertSee('block-accessories', false);
        $guestPage->assertSee('window.DndAI.openChat()', false);

        $this->postJson(route('api.coupons.apply'), [
            'code' => 'BACKTOSCHOOL10',
            'subtotal' => 20000000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'STUDENT_LOGIN_REQUIRED');

        // 2. Khách đã đăng nhập nhưng chưa xác minh HSSV vẫn bị ẩn mã và bị server chặn
        $normalUser = $this->createCustomer('normal@gmail.com');

        $userPage = $this->actingAs($normalUser)->get(route('student-deals.index'));
        $userPage->assertOk();
        $userPage->assertSee('HSSV-••••••');
        $userPage->assertDontSee('BACKTOSCHOOL10');

        $this->actingAs($normalUser)
            ->postJson(route('api.coupons.apply'), [
                'code' => 'BACKTOSCHOOL10',
                'subtotal' => 20000000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'STUDENT_VERIFICATION_REQUIRED');
    }

    public function test_student_can_verify_instantly_with_edu_email_otp_and_unlock_vouchers(): void
    {
        Mail::fake();

        $this->createStudentOnlyCoupon('BACKTOSCHOOL10');
        $user = $this->createCustomer('sv@example.com');

        // Từ chối email thường không thuộc tên miền .edu
        $this->actingAs($user)
            ->post(route('student-deals.verify.edu-email.send'), [
                'school_name' => 'ĐH KHTN',
                'edu_email' => 'sinhvien@gmail.com',
            ])
            ->assertSessionHasErrors('edu_email');

        // Từ chối tên miền .edu.vn giả mạo không tồn tại máy chủ mail thật (MX)
        $this->actingAs($user)
            ->post(route('student-deals.verify.edu-email.send'), [
                'school_name' => 'Trường Giả',
                'edu_email' => 'taolao@khongtontai99999.edu.vn',
            ])
            ->assertSessionHasErrors('edu_email');

        Mail::assertNothingSent();

        // Gửi OTP tới email .edu.vn hợp lệ
        $this->actingAs($user)
            ->post(route('student-deals.verify.edu-email.send'), [
                'school_name' => 'Đại học Khoa học Tự nhiên TP.HCM',
                'edu_email' => '22120001@student.hcmus.edu.vn',
            ])
            ->assertRedirect(route('student-deals.index').'#edu-verify');

        $sentOtp = null;
        Mail::assertSent(StudentVerificationOtpMail::class, function (StudentVerificationOtpMail $mail) use (&$sentOtp): bool {
            $sentOtp = $mail->otpCode;

            return $mail->hasTo('22120001@student.hcmus.edu.vn') && strlen($mail->otpCode) === 6;
        });

        $this->assertNotNull($sentOtp);

        // Nhập sai OTP bị từ chối
        $this->actingAs($user)
            ->post(route('student-deals.verify.edu-email.confirm'), [
                'otp_code' => $sentOtp === '000000' ? '111111' : '000000',
            ])
            ->assertSessionHasErrors('otp_code');

        $this->assertFalse($user->fresh()->isVerifiedStudent());

        // Nhập đúng OTP -> mở khóa Kho Voucher HSSV & áp dụng thành công qua API
        $this->actingAs($user)
            ->post(route('student-deals.verify.edu-email.confirm'), [
                'otp_code' => $sentOtp,
            ])
            ->assertRedirect(route('student-deals.index').'#edu-vouchers');

        $this->assertTrue($user->fresh()->isVerifiedStudent());

        $unlockedPage = $this->actingAs($user->fresh())->get(route('student-deals.index'));
        $unlockedPage->assertOk();
        $unlockedPage->assertSee('BACKTOSCHOOL10');
        $unlockedPage->assertSee('Đã mở khóa');

        $this->actingAs($user->fresh())
            ->postJson(route('api.coupons.apply'), [
                'code' => 'BACKTOSCHOOL10',
                'subtotal' => 20000000,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.discount_amount', 2000000);
    }

    public function test_student_id_card_upload_requires_admin_approval_before_unlocking(): void
    {
        Storage::fake('public');
        Notification::fake();

        $this->seed(RolePermissionSeeder::class);
        $this->createStudentOnlyCoupon('HSSVLAPTOP500');

        $student = $this->createCustomer('thpt@example.com');
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $admin = User::create([
            'name' => 'Admin Reviewer',
            'email' => 'admin_reviewer@smarttech.vn',
            'phone' => '0909777666',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Nộp ảnh thẻ HSSV
        $this->actingAs($student)
            ->post(route('student-deals.verify.id-card'), [
                'card_school_name' => 'THPT Chuyên Lê Hồng Phong',
                'student_code' => 'HS20260088',
                'card_image' => UploadedFile::fake()->image('the-hssv.jpg', 600, 400),
            ])
            ->assertRedirect(route('student-deals.index').'#edu-verify');

        $verification = StudentVerification::where('user_id', $student->id)->firstOrFail();
        $this->assertSame(StudentVerification::STATUS_PENDING, $verification->status);
        Storage::disk('public')->assertExists($verification->card_image_path);

        // Khi đang pending vẫn chưa mở khóa mã
        $this->actingAs($student)->get(route('student-deals.index'))->assertDontSee('HSSVLAPTOP500');

        // Admin vào xem và phê duyệt
        $this->actingAs($admin)->get(route('admin.student-verifications.index'))
            ->assertOk()
            ->assertSee('THPT Chuyên Lê Hồng Phong');

        $this->actingAs($admin)
            ->patch(route('admin.student-verifications.approve', $verification))
            ->assertRedirect(route('admin.student-verifications.index'));

        $this->assertTrue($student->fresh()->isVerifiedStudent());
        Notification::assertSentTo($student, StudentVerificationStatusNotification::class);

        // Sau khi duyệt -> mở khóa mã trên trang ưu đãi
        $this->actingAs($student->fresh())
            ->get(route('student-deals.index'))
            ->assertSee('HSSVLAPTOP500');

        // Admin có thể từ chối và xóa hẳn hồ sơ (dọn luôn ảnh thẻ)
        $this->actingAs($admin)
            ->patch(route('admin.student-verifications.reject', $verification), [
                'rejection_reason' => 'Thẻ đã hết hạn sử dụng',
            ])
            ->assertRedirect(route('admin.student-verifications.index'));

        $this->assertFalse($student->fresh()->isVerifiedStudent());

        $imagePath = $verification->card_image_path;

        $this->actingAs($admin)
            ->delete(route('admin.student-verifications.destroy', $verification))
            ->assertRedirect(route('admin.student-verifications.index'));

        $this->assertDatabaseMissing('student_verifications', ['id' => $verification->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_homepage_shortcuts_use_student_deals_and_ai_chat_trigger(): void
    {
        $this->seed([
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            HomepageMarketingSeeder::class,
        ]);

        $this->assertDatabaseHas('marketing_shortcuts', [
            'title' => 'Đặc Quyền HSSV',
            'link_url' => '/student-deals',
        ]);

        $this->assertDatabaseHas('marketing_shortcuts', [
            'title' => 'Tư Vấn AI 2026',
            'link_url' => '#ai-chat',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('href="/student-deals"', false);
        $response->assertSee('href="#ai-chat"', false);
        $response->assertSee('a[href="#ai-chat"]', false);
    }

    public function test_admin_can_save_ai_chat_hash_and_student_deals_url_for_shortcuts(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $admin = User::create([
            'name' => 'Admin Shortcut',
            'email' => 'admin_shortcut@smarttech.vn',
            'phone' => '0909888777',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $shortcut = MarketingShortcut::create([
            'title' => 'Tư Vấn AI 2026',
            'icon_class' => 'fa-solid fa-wand-magic-sparkles',
            'badge_text' => 'AI',
            'badge_color' => 'violet',
            'link_url' => '/compare',
            'sort_order' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.marketing.homepage.shortcuts.update', $shortcut), [
                'title' => 'Tư Vấn AI 2026',
                'icon_class' => 'fa-solid fa-wand-magic-sparkles',
                'badge_text' => 'AI',
                'badge_color' => 'violet',
                'link_url' => '#ai-chat',
                'sort_order' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.marketing.homepage.index'));

        $this->assertDatabaseHas('marketing_shortcuts', [
            'id' => $shortcut->id,
            'link_url' => '#ai-chat',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.marketing.homepage.shortcuts.update', $shortcut), [
                'title' => 'Tư Vấn AI 2026',
                'icon_class' => 'fa-solid fa-wand-magic-sparkles',
                'badge_text' => 'AI',
                'badge_color' => 'violet',
                'link_url' => '#bad space"xss',
                'sort_order' => 5,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('link_url');
    }

    public function test_freshman_verification_and_two_tier_coupon_enforcement(): void
    {
        Mail::fake();
        Storage::fake('public');
        Notification::fake();

        $this->seed([
            RolePermissionSeeder::class,
            HomepageMarketingSeeder::class,
            CouponSeeder::class,
        ]);

        $bts = MarketingCampaign::where('slug', 'back-to-school')->firstOrFail();
        $bts->update([
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(20),
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_active' => true,
        ]);

        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $admin = User::create([
            'name' => 'Admin Student Tier',
            'email' => 'admin_tier@smarttech.vn',
            'phone' => '0908111222',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // 1. Tân sinh viên xác minh qua email .edu (chọn student_type = freshman, admission_year = 2026)
        $freshman = $this->createCustomer('tansinhvien@example.com');

        $this->actingAs($freshman)
            ->post(route('student-deals.verify.edu-email.send'), [
                'student_type' => StudentVerification::TYPE_FRESHMAN,
                'admission_year' => 2026,
                'school_name' => 'ĐH Nha Trang',
                'edu_email' => '68130001@ntu.edu.vn',
            ])
            ->assertRedirect(route('student-deals.index').'#edu-verify');

        $sentOtp = null;
        Mail::assertSent(StudentVerificationOtpMail::class, function (StudentVerificationOtpMail $mail) use (&$sentOtp): bool {
            $sentOtp = $mail->otpCode;

            return $mail->hasTo('68130001@ntu.edu.vn');
        });

        $this->actingAs($freshman)
            ->post(route('student-deals.verify.edu-email.confirm'), ['otp_code' => $sentOtp])
            ->assertRedirect(route('student-deals.index').'#edu-vouchers');

        $this->assertTrue($freshman->fresh()->isVerifiedStudent());
        $this->assertTrue($freshman->fresh()->isFreshmanStudent());
        $this->assertSame(2026, $freshman->fresh()->activeStudentVerification()?->admission_year);

        // 2. Sinh viên thường nộp ảnh thẻ nhưng chọn nhầm freshman -> Admin điều chỉnh về regular khi duyệt
        $regularStudent = $this->createCustomer('svthuong@example.com');

        $this->actingAs($regularStudent)
            ->post(route('student-deals.verify.id-card'), [
                'student_type' => StudentVerification::TYPE_FRESHMAN,
                'admission_year' => 2026,
                'card_school_name' => 'ĐH Bách Khoa',
                'student_code' => '22100099',
                'card_image' => UploadedFile::fake()->image('the-sv-nam-3.jpg', 500, 350),
            ])
            ->assertRedirect(route('student-deals.index').'#edu-verify');

        $regVerification = StudentVerification::where('user_id', $regularStudent->id)->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.student-verifications.approve', $regVerification), [
                'student_type' => StudentVerification::TYPE_REGULAR,
                'admission_year' => null,
            ])
            ->assertRedirect(route('admin.student-verifications.index'));

        $this->assertTrue($regularStudent->fresh()->isVerifiedStudent());
        $this->assertFalse($regularStudent->fresh()->isFreshmanStudent());

        // 3. Khi Back to School đang mở:
        // - Sinh viên thường dùng được HSSVLAPTOP500 nhưng bị chặn FRESHMAN_VERIFICATION_REQUIRED với BACKTOSCHOOL10
        $this->actingAs($regularStudent->fresh())
            ->postJson(route('api.coupons.apply'), ['code' => 'HSSVLAPTOP500', 'subtotal' => 15000000])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($regularStudent->fresh())
            ->postJson(route('api.coupons.apply'), ['code' => 'BACKTOSCHOOL10', 'subtotal' => 15000000])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'FRESHMAN_VERIFICATION_REQUIRED');

        $this->actingAs($regularStudent->fresh())
            ->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('HSSVLAPTOP500')
            ->assertSee('Chỉ dành cho Tân sinh viên năm nhất')
            ->assertDontSee('BACKTOSCHOOL10');

        // - Tân sinh viên dùng được cả HSSVLAPTOP500 lẫn BACKTOSCHOOL10 và thấy cả 2 mã mở khóa trên trang
        $this->actingAs($freshman->fresh())
            ->postJson(route('api.coupons.apply'), ['code' => 'HSSVLAPTOP500', 'subtotal' => 15000000])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($freshman->fresh())
            ->postJson(route('api.coupons.apply'), ['code' => 'BACKTOSCHOOL10', 'subtotal' => 15000000])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.discount_amount', 1500000);

        $this->actingAs($freshman->fresh())
            ->get(route('student-deals.index'))
            ->assertOk()
            ->assertSee('BACKTOSCHOOL10')
            ->assertSee('TANSINHVIEN1TR')
            ->assertSee('HSSVLAPTOP500');

        // 4. Khi Back to School đóng: Tân sinh viên bị chặn CAMPAIGN_INACTIVE với BACKTOSCHOOL10 nhưng vẫn dùng được HSSVLAPTOP500 quanh năm
        $bts->update([
            'schedule_mode' => MarketingCampaign::MODE_FORCE_OFF,
            'is_active' => false,
        ]);

        $this->actingAs($freshman->fresh())
            ->postJson(route('api.coupons.apply'), ['code' => 'BACKTOSCHOOL10', 'subtotal' => 15000000])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'CAMPAIGN_INACTIVE');

        $this->actingAs($freshman->fresh())
            ->postJson(route('api.coupons.apply'), ['code' => 'HSSVLAPTOP500', 'subtotal' => 15000000])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($regularStudent->fresh())
            ->postJson(route('api.coupons.apply'), ['code' => 'HSSVLAPTOP500', 'subtotal' => 15000000])
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
