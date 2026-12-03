<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\RecentlyViewed;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_toggle_or_store_wishlist_items(): void
    {
        $product = Product::factory()->create([
            'name' => 'MacBook Guest Blocked Test',
            'slug' => 'macbook-guest-blocked-test',
            'is_active' => true,
        ]);

        // Guest attempt to toggle wishlist must return HTTP 401
        $this->postJson('/api/wishlist/toggle', ['product_id' => $product->id])
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('requires_auth', true);

        // Even if session had stale guest_wishlist, GET /api/wishlist returns empty when logged out
        $this->withSession(['guest_wishlist' => [$product->id]])
            ->getJson('/api/wishlist')
            ->assertOk()
            ->assertJsonPath('authenticated', false)
            ->assertJsonPath('count', 0)
            ->assertJsonPath('items', []);

        $this->assertSame(0, Wishlist::count());

        // Pages show login prompt in drawer and un-favorited state for guests
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('Đăng nhập để lưu yêu thích')
            ->assertSee('data-wishlist-btn="'.$product->id.'"', false)
            ->assertSee('aria-pressed="false"', false);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('data-wishlist-btn="'.$product->id.'"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('<span data-wishlist-label>Yêu thích</span>', false)
            ->assertDontSee('<span data-wishlist-label>Đã yêu thích</span>', false);
    }

    public function test_authenticated_user_wishlist_syncs_across_api_shop_home_and_product_detail(): void
    {
        $category = Category::factory()->create(['is_visible' => true]);
        $brand = Brand::factory()->create(['name' => 'Apple', 'is_visible' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'MacBook Pro Auth Wishlist',
            'slug' => 'macbook-pro-auth-wishlist',
            'base_price' => 32000000,
            'is_active' => true,
        ]);
        $user = User::factory()->create();

        // Authenticated toggle ON persists to wishlists table
        $this->actingAs($user)
            ->postJson('/api/wishlist/toggle', ['product_id' => $product->id])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_favorited', true)
            ->assertJsonPath('count', 1);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        // Fetch wishlist API returns formatted product
        $this->actingAs($user)
            ->getJson('/api/wishlist')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('items.0.id', $product->id)
            ->assertJsonPath('items.0.slug', $product->slug)
            ->assertJsonPath('items.0.brand', 'Apple');

        // Shop, Home, and PDP pre-render active wishlist button state
        $this->actingAs($user)
            ->get(route('shop.index'))
            ->assertOk()
            ->assertSee('data-wishlist-btn="'.$product->id.'"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('/products/${encodeURIComponent(item.slug)}', false);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-wishlist-btn="'.$product->id.'"', false)
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs($user)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('data-wishlist-btn="'.$product->id.'"', false)
            ->assertSee('Đã yêu thích');

        // Toggle OFF deletes from wishlists table
        $this->actingAs($user)
            ->postJson('/api/wishlist/toggle', ['product_id' => $product->id])
            ->assertOk()
            ->assertJsonPath('is_favorited', false)
            ->assertJsonPath('count', 0);

        $this->assertSame(0, Wishlist::where('user_id', $user->id)->count());
    }

    public function test_visiting_product_detail_records_recently_viewed_for_guest_and_user(): void
    {
        $first = Product::factory()->create([
            'name' => 'Thiết Bị Xem Thứ Nhất',
            'slug' => 'thiet-bi-xem-thu-nhat',
            'is_active' => true,
        ]);
        $second = Product::factory()->create([
            'name' => 'Thiết Bị Xem Thứ Hai',
            'slug' => 'thiet-bi-xem-thu-hai',
            'is_active' => true,
        ]);

        $this->get(route('products.show', $first->slug))->assertOk();
        $this->travel(2)->seconds();
        $this->get(route('products.show', $second->slug))->assertOk();

        // Guest gets newest-viewed first
        $this->getJson('/api/recently-viewed')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('items.0.id', $second->id)
            ->assertJsonPath('items.1.id', $first->id);

        // API record endpoint works too for authenticated user (makes $first newest)
        $this->travel(2)->seconds();
        $user = User::factory()->create();
        $this->actingAs($user)
            ->postJson('/api/recently-viewed/record', ['product_id' => $first->id])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('recently_viewed', [
            'user_id' => $user->id,
            'product_id' => $first->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/recently-viewed')
            ->assertOk()
            ->assertJsonPath('items.0.id', $first->id)
            ->assertJsonPath('items.1.id', $second->id);

        $this->assertSame(2, RecentlyViewed::where('user_id', $user->id)->count());
    }
}
