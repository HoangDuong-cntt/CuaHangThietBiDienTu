<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInventoryNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_header_notifies_for_active_variants_with_less_than_ten_items(): void
    {
        ProductVariant::factory()->create([
            'sku' => 'SKU-LOW-NINE',
            'stock_quantity' => 9,
            'low_stock_threshold' => 0,
        ]);
        ProductVariant::factory()->create([
            'sku' => 'SKU-OUT-OF-STOCK',
            'stock_quantity' => 0,
        ]);
        ProductVariant::factory()->create([
            'sku' => 'SKU-AT-TEN',
            'stock_quantity' => 10,
            'low_stock_threshold' => 0,
        ]);
        ProductVariant::factory()->create([
            'sku' => 'SKU-INACTIVE',
            'stock_quantity' => 7,
            'low_stock_threshold' => 0,
            'is_active' => false,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.inventory.low-stock'))
            ->assertOk()
            ->assertSee('aria-label="Thông báo quản trị"', false)
            ->assertSee('2 biến thể')
            ->assertSee('SKU-LOW-NINE')
            ->assertSee('SKU-OUT-OF-STOCK')
            ->assertDontSee('SKU-AT-TEN')
            ->assertDontSee('SKU-INACTIVE');
    }

    public function test_admin_can_open_the_complete_under_ten_inventory_report(): void
    {
        ProductVariant::factory()->create([
            'sku' => 'SKU-REPORT-NINE',
            'stock_quantity' => 9,
            'low_stock_threshold' => 0,
        ]);
        ProductVariant::factory()->create([
            'sku' => 'SKU-REPORT-TEN',
            'stock_quantity' => 10,
            'low_stock_threshold' => 0,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.inventory.low-stock', ['under_ten' => 1]))
            ->assertOk()
            ->assertSee('Mặt hàng còn dưới 10 sản phẩm')
            ->assertSee('SKU-REPORT-NINE')
            ->assertDontSee('SKU-REPORT-TEN');
    }
}
