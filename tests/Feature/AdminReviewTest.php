<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Product $product;

    protected Review $review;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::where('name', 'admin')->first();

        $this->admin = User::create([
            'name' => 'Admin Quản Trị',
            'email' => 'admin_review_test@smarttech.vn',
            'phone' => '0909000001',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->customer = User::create([
            'name' => 'Khách Hàng Review',
            'email' => 'customer_admin_test@smarttech.vn',
            'phone' => '0909000002',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $category = Category::create([
            'name' => 'Điện Thoại Test',
            'slug' => 'dien-thoai-test',
            'is_visible' => true,
        ]);

        $brand = Brand::create([
            'name' => 'Apple Test',
            'slug' => 'apple-test',
            'is_visible' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'iPhone 15 Pro Test',
            'slug' => 'iphone-15-pro-test',
            'sku_master' => 'IP15P-TEST',
            'base_price' => 28000000,
            'sale_price' => 26000000,
            'is_active' => true,
        ]);

        $this->review = Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => 999,
            'rating' => 5,
            'comment' => 'Máy xịn, viền titan rất nhẹ!',
            'status' => 'pending',
        ]);
    }

    public function test_customer_cannot_access_admin_reviews(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.reviews.index'));

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
    }

    public function test_admin_can_view_reviews_list_and_stats(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reviews.index'));

        $response->assertOk();
        $response->assertViewIs('admin.reviews.index');
        $response->assertSee('Quản lý Đánh giá &amp; Phản hồi', false);
        $response->assertSee('iPhone 15 Pro Test');
        $response->assertSee('Máy xịn, viền titan rất nhẹ!');
    }

    public function test_admin_can_filter_reviews(): void
    {
        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'order_item_id' => 1000,
            'rating' => 3,
            'comment' => 'Máy hơi nóng khi quay video 4k',
            'status' => 'approved',
        ]);

        // Lọc status pending
        $response = $this->actingAs($this->admin)->get(route('admin.reviews.index', ['status' => 'pending']));
        $response->assertOk();
        $response->assertSee('Máy xịn, viền titan rất nhẹ!');
        $response->assertDontSee('Máy hơi nóng khi quay video 4k');

        // Lọc status approved
        $responseApproved = $this->actingAs($this->admin)->get(route('admin.reviews.index', ['status' => 'approved']));
        $responseApproved->assertOk();
        $responseApproved->assertSee('Máy hơi nóng khi quay video 4k');
        $responseApproved->assertDontSee('Máy xịn, viền titan rất nhẹ!');
    }

    public function test_admin_can_approve_and_hide_review(): void
    {
        // Duyệt review
        $responseApprove = $this->actingAs($this->admin)->patch(route('admin.reviews.update-status', $this->review->id), [
            'status' => 'approved',
        ]);

        $responseApprove->assertSessionHas('status');
        $this->assertEquals('approved', $this->review->fresh()->status);

        // Ẩn review
        $responseHide = $this->actingAs($this->admin)->patch(route('admin.reviews.update-status', $this->review->id), [
            'status' => 'hidden',
        ]);

        $responseHide->assertSessionHas('status');
        $this->assertEquals('hidden', $this->review->fresh()->status);
    }

    public function test_admin_can_reply_to_review(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.reviews.reply', $this->review->id), [
            'admin_reply' => 'D&D cảm ơn đánh giá của bạn rất nhiều!',
        ]);

        $response->assertSessionHas('status');
        $this->assertEquals('D&D cảm ơn đánh giá của bạn rất nhiều!', $this->review->fresh()->admin_reply);
    }

    public function test_admin_can_delete_review(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.reviews.destroy', $this->review->id));

        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('reviews', ['id' => $this->review->id]);
    }
}
