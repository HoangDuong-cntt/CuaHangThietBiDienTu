<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminOperationalNotification;
use App\Notifications\ProductQuestionAnsweredNotification;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProductQuestionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RbacMatrix::sync();
    }

    private function createActiveProduct(): Product
    {
        $category = Category::factory()->create(['is_visible' => true]);
        $brand = Brand::factory()->create(['is_visible' => true]);

        return Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);
    }

    private function createStaffWithPermission(string $permissionName): User
    {
        $role = Role::query()->create([
            'name' => 'role_'.$permissionName.'_'.fake()->unique()->numberBetween(100, 9999),
            'display_name' => 'Role '.$permissionName,
        ]);
        $permission = Permission::query()->where('name', $permissionName)->firstOrFail();
        $role->permissions()->sync([$permission->id]);

        return User::factory()->create([
            'role' => 'staff',
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_product_page_displays_qa_section_with_pinned_questions_first_and_hides_non_published(): void
    {
        $product = $this->createActiveProduct();

        $normalQuestion = ProductQuestion::factory()->create([
            'product_id' => $product->id,
            'category' => ProductQuestion::CATEGORY_SPECS,
            'question' => 'Câu hỏi thường về cấu hình sản phẩm này?',
            'is_pinned' => false,
            'status' => ProductQuestion::STATUS_PUBLISHED,
            'created_at' => now(),
        ]);

        $pinnedQuestion = ProductQuestion::factory()->answered()->pinned()->create([
            'product_id' => $product->id,
            'category' => ProductQuestion::CATEGORY_INSTALLMENT,
            'question' => 'Câu hỏi đã ghim về trả góp 0%?',
            'status' => ProductQuestion::STATUS_PUBLISHED,
            'created_at' => now()->subDay(),
        ]);

        $hiddenQuestion = ProductQuestion::factory()->hidden()->create([
            'product_id' => $product->id,
            'question' => 'Câu hỏi đã bị ẩn khỏi trang sản phẩm',
        ]);

        $pendingQuestion = ProductQuestion::factory()->pending()->create([
            'product_id' => $product->id,
            'question' => 'Câu hỏi đang chờ duyệt chưa hiển thị',
        ]);

        $guestQuestion = ProductQuestion::factory()->byGuest('Trần Minh', '0987654321')->create([
            'product_id' => $product->id,
            'question' => 'Sản phẩm còn màu titan tự nhiên không ạ?',
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk();
        $response->assertSee('Hỏi &amp; đáp về sản phẩm', false);
        $response->assertSee($pinnedQuestion->question);
        $response->assertSee($normalQuestion->question);
        $response->assertSee($guestQuestion->question);
        $response->assertDontSee($hiddenQuestion->question);
        $response->assertDontSee($pendingQuestion->question);
        // SĐT khách vãng lai tuyệt đối không hiển thị công khai
        $response->assertDontSee('0987654321');

        // Câu hỏi đã ghim phải xuất hiện trước câu hỏi thường
        $content = $response->getContent();
        $this->assertTrue(
            strpos($content, $pinnedQuestion->question) < strpos($content, $normalQuestion->question),
            'Câu hỏi đã ghim phải hiển thị trước câu hỏi thường.'
        );
    }

    public function test_authenticated_customer_clean_question_is_auto_published_and_notifies_staff(): void
    {
        Notification::fake();

        $product = $this->createActiveProduct();
        $customer = User::factory()->create(['role' => 'customer']);
        $cskh = $this->createStaffWithPermission('manage_questions');
        $reviewOnlyStaff = $this->createStaffWithPermission('manage_reviews');

        $response = $this->actingAs($customer)->post(route('products.questions.store', $product), [
            'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
            'question' => 'Cửa hàng còn màu xanh dương phiên bản 256GB không ạ?',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('question_success');

        $this->assertDatabaseHas('product_questions', [
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'category' => ProductQuestion::CATEGORY_STOCK_COLOR,
            'question' => 'Cửa hàng còn màu xanh dương phiên bản 256GB không ạ?',
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ]);

        Notification::assertSentTo($cskh, AdminOperationalNotification::class);
        Notification::assertNotSentTo($reviewOnlyStaff, AdminOperationalNotification::class);
    }

    public function test_guest_must_provide_name_and_phone_to_ask_question(): void
    {
        $product = $this->createActiveProduct();

        $missingFieldsResponse = $this->post(route('products.questions.store', $product), [
            'category' => ProductQuestion::CATEGORY_INSTALLMENT,
            'question' => 'Sản phẩm có hỗ trợ trả góp 0% qua thẻ tín dụng không?',
        ]);

        $missingFieldsResponse->assertSessionHasErrors(['guest_name', 'guest_phone']);

        $invalidPhoneResponse = $this->post(route('products.questions.store', $product), [
            'guest_name' => 'Lê Văn A',
            'guest_phone' => 'abc123',
            'category' => ProductQuestion::CATEGORY_INSTALLMENT,
            'question' => 'Sản phẩm có hỗ trợ trả góp 0% qua thẻ tín dụng không?',
        ]);

        $invalidPhoneResponse->assertSessionHasErrors(['guest_phone']);

        $validResponse = $this->post(route('products.questions.store', $product), [
            'guest_name' => 'Lê Văn A',
            'guest_phone' => '0912 345 678',
            'category' => ProductQuestion::CATEGORY_INSTALLMENT,
            'question' => 'Sản phẩm có hỗ trợ trả góp 0% qua thẻ tín dụng không?',
        ]);

        $validResponse->assertRedirect();
        $this->assertDatabaseHas('product_questions', [
            'product_id' => $product->id,
            'user_id' => null,
            'guest_name' => 'Lê Văn A',
            'guest_phone' => '0912345678',
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ]);
    }

    public function test_bad_words_question_is_rejected(): void
    {
        $product = $this->createActiveProduct();
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('products.questions.store', $product), [
            'category' => ProductQuestion::CATEGORY_GENERAL,
            'question' => 'Cửa hàng này toàn lừa đảo khách hàng thôi hả?',
        ]);

        $response->assertSessionHasErrors(['question']);
        $this->assertSame(0, ProductQuestion::query()->count());
    }

    public function test_manage_questions_permission_is_separate_from_manage_reviews(): void
    {
        $question = ProductQuestion::factory()->create();
        $reviewOnlyStaff = $this->createStaffWithPermission('manage_reviews');
        $cskh = $this->createStaffWithPermission('manage_questions');

        // Nhân viên chỉ có quyền manage_reviews KHÔNG được truy cập Q&A
        $this->actingAs($reviewOnlyStaff)->get(route('admin.questions.index'))->assertForbidden();
        $this->actingAs($reviewOnlyStaff)->post(route('admin.questions.answer', $question), [
            'answer' => 'Phản hồi không hợp lệ quyền.',
        ])->assertForbidden();
        $this->actingAs($reviewOnlyStaff)->patch(route('admin.questions.toggle-pin', $question))->assertForbidden();
        $this->actingAs($reviewOnlyStaff)->patch(route('admin.questions.update-status', $question), [
            'status' => ProductQuestion::STATUS_HIDDEN,
        ])->assertForbidden();
        $this->actingAs($reviewOnlyStaff)->delete(route('admin.questions.destroy', $question))->assertForbidden();

        // Nhân viên có quyền manage_questions thực hiện đầy đủ các thao tác
        $this->actingAs($cskh)->get(route('admin.questions.index'))->assertOk();
    }

    public function test_cskh_can_answer_pin_hide_and_delete_questions(): void
    {
        $product = $this->createActiveProduct();
        $question = ProductQuestion::factory()->byGuest('Phạm B', '0909111222')->create([
            'product_id' => $product->id,
            'status' => ProductQuestion::STATUS_PENDING,
        ]);
        $cskh = $this->createStaffWithPermission('manage_questions');

        // Trang admin hiển thị SĐT để CSKH liên hệ
        $this->actingAs($cskh)
            ->get(route('admin.questions.index'))
            ->assertOk()
            ->assertSee('0909111222');

        // Trả lời + xuất bản + ghim
        $this->actingAs($cskh)
            ->post(route('admin.questions.answer', $question), [
                'answer' => 'Dạ shop còn đủ màu và hỗ trợ trả góp 0% ạ.',
                'publish' => '1',
                'is_pinned' => '1',
            ])
            ->assertRedirect();

        $question->refresh();
        $this->assertSame('Dạ shop còn đủ màu và hỗ trợ trả góp 0% ạ.', $question->answer);
        $this->assertSame($cskh->id, $question->answered_by);
        $this->assertNotNull($question->answered_at);
        $this->assertTrue($question->is_pinned);
        $this->assertSame(ProductQuestion::STATUS_PUBLISHED, $question->status);

        // Bỏ ghim
        $this->actingAs($cskh)->patch(route('admin.questions.toggle-pin', $question))->assertRedirect();
        $this->assertFalse($question->fresh()->is_pinned);

        // Ẩn câu hỏi
        $this->actingAs($cskh)->patch(route('admin.questions.update-status', $question), [
            'status' => ProductQuestion::STATUS_HIDDEN,
        ])->assertRedirect();
        $this->assertSame(ProductQuestion::STATUS_HIDDEN, $question->fresh()->status);

        // Xóa câu hỏi
        $this->actingAs($cskh)->delete(route('admin.questions.destroy', $question))->assertRedirect();
        $this->assertDatabaseMissing('product_questions', ['id' => $question->id]);
    }

    public function test_staff_with_only_manage_questions_redirects_from_admin_entry_and_sees_notifications(): void
    {
        $product = $this->createActiveProduct();
        $cskh = $this->createStaffWithPermission('manage_questions');

        $this->actingAs($cskh)
            ->get(route('admin.entry'))
            ->assertRedirect(route('admin.questions.index'));

        $this->actingAs($cskh)->post(route('products.questions.store', $product), [
            'category' => ProductQuestion::CATEGORY_SPECS,
            'question' => 'Cho em hỏi máy này dùng chip gì và RAM bao nhiêu ạ?',
        ])->assertRedirect(route('products.show', $product->slug).'#questions-section');

        $this->actingAs($cskh)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Hỏi &amp; đáp', false)
            ->assertSee('Có câu hỏi mới trên trang sản phẩm');

        $this->actingAs($cskh)
            ->getJson(route('admin.notifications.live'))
            ->assertOk()
            ->assertJsonPath('badges.unanswered_questions_count', 1);
    }

    public function test_guest_phone_rejects_junk_and_duplicate_question_is_blocked(): void
    {
        $product = $this->createActiveProduct();

        // SĐT rác toàn dấu gạch phải bị chặn
        $this->post(route('products.questions.store', $product), [
            'guest_name' => 'Test Spam',
            'guest_phone' => '0---------',
            'category' => ProductQuestion::CATEGORY_GENERAL,
            'question' => 'Câu hỏi hợp lệ nhưng số điện thoại rác?',
        ])->assertSessionHasErrors(['guest_phone']);

        // SĐT +84 hợp lệ được chấp nhận và redirect chuẩn không lặp fragment
        $this->from(route('products.show', $product->slug).'#questions-section')
            ->post(route('products.questions.store', $product), [
                'guest_name' => 'Nguyễn An',
                'guest_phone' => '+84 912 345 678',
                'category' => ProductQuestion::CATEGORY_GENERAL,
                'question' => 'Cho em hỏi shop có giao hàng trong ngày không ạ?',
            ])
            ->assertRedirect(route('products.show', $product->slug).'#questions-section');

        // Gửi trùng nội dung trong vòng 2 phút bị chặn
        $this->post(route('products.questions.store', $product), [
            'guest_name' => 'Nguyễn An',
            'guest_phone' => '+84912345678',
            'category' => ProductQuestion::CATEGORY_GENERAL,
            'question' => 'Cho em hỏi shop có giao hàng trong ngày không ạ?',
        ])->assertSessionHasErrors(['question']);
    }

    public function test_answering_logged_in_customer_question_sends_notification_and_handles_single_quotes_in_admin_ui(): void
    {
        Notification::fake();

        $product = $this->createActiveProduct();
        $customer = User::factory()->create(['role' => 'customer']);
        $cskh = $this->createStaffWithPermission('manage_questions');

        $question = ProductQuestion::factory()->create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'question' => "Cho em hỏi máy 'mới' hay iPhone's like new vậy ạ?",
            'answer' => null,
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ]);

        // Trang admin render an toàn không vỡ JS khi có dấu nháy đơn
        $this->actingAs($cskh)
            ->get(route('admin.questions.index'))
            ->assertOk()
            ->assertSee('openAnswer(', false)
            ->assertSee('Đã ghim', false);

        // Trả lời lần đầu -> gửi thông báo in-app cho khách đã đăng nhập
        $this->actingAs($cskh)
            ->post(route('admin.questions.answer', $question), [
                'answer' => 'Dạ sản phẩm là hàng mới 100% nguyên seal chính hãng ạ.',
                'publish' => '1',
                'is_pinned' => '0',
            ])
            ->assertRedirect();

        Notification::assertSentTo($customer, ProductQuestionAnsweredNotification::class);
    }

    public function test_quick_question_templates_match_each_device_category(): void
    {
        $brand = Brand::factory()->create(['is_visible' => true]);

        $gamingCategory = Category::factory()->create(['slug' => 'laptop-gaming', 'is_visible' => true]);
        $audioCategory = Category::factory()->create(['slug' => 'audio', 'is_visible' => true]);
        $headphoneCategory = Category::factory()->create(['slug' => 'headphones-speakers', 'parent_id' => $audioCategory->id, 'is_visible' => true]);
        $accessoryCategory = Category::factory()->create(['slug' => 'mice-keyboards', 'is_visible' => true]);
        $iphoneCategory = Category::factory()->create(['slug' => 'iphone', 'is_visible' => true]);

        $gamingLaptop = Product::factory()->create(['category_id' => $gamingCategory->id, 'brand_id' => $brand->id, 'name' => 'ASUS ROG Strix G16', 'is_active' => true]);
        $headphones = Product::factory()->create(['category_id' => $headphoneCategory->id, 'brand_id' => $brand->id, 'name' => 'Sony WH-1000XM5', 'is_active' => true]);
        $speaker = Product::factory()->create(['category_id' => $headphoneCategory->id, 'brand_id' => $brand->id, 'name' => 'Loa Bluetooth Sony SRS-XB100', 'is_active' => true]);
        $mouse = Product::factory()->create(['category_id' => $accessoryCategory->id, 'brand_id' => $brand->id, 'name' => 'Chuột Logitech MX Master 3S', 'is_active' => true]);
        $keyboard = Product::factory()->create(['category_id' => $accessoryCategory->id, 'brand_id' => $brand->id, 'name' => 'Bàn phím cơ Keychron K2', 'is_active' => true]);
        $iphone = Product::factory()->create(['category_id' => $iphoneCategory->id, 'brand_id' => $brand->id, 'name' => 'iPhone 16 Pro Max 256GB', 'is_active' => true]);

        $this->get(route('products.show', $gamingLaptop->slug))
            ->assertOk()
            ->assertSee('Chơi game &amp; tản nhiệt?', false)
            ->assertDontSee('Chống ồn ANC?');

        $this->get(route('products.show', $headphones->slug))
            ->assertOk()
            ->assertSee('Chống ồn ANC?')
            ->assertSee('Mic đàm thoại?')
            ->assertDontSee('học tập, làm việc và đồ họa');

        $this->get(route('products.show', $speaker->slug))
            ->assertOk()
            ->assertSee('Kháng nước/bụi?')
            ->assertSee('Pin &amp; ghép đôi loa?', false)
            ->assertDontSee('Chống ồn ANC?');

        $this->get(route('products.show', $mouse->slug))
            ->assertOk()
            ->assertSee('Bảo hành double-click?');

        $this->get(route('products.show', $keyboard->slug))
            ->assertOk()
            ->assertSee('Loại switch &amp; kết nối?', false);

        $this->get(route('products.show', $iphone->slug))
            ->assertOk()
            ->assertSee('Còn màu VN/A?')
            ->assertSee('Thu cũ &amp; trả góp?', false);
    }
}
