<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\BranchInventoryService;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolve_best_branch_prefers_nearest_in_stock_branch(): void
    {
        $khanhHoaBranch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();

        $hanoiBranch = Branch::query()->create([
            'code' => 'CN-HN',
            'name' => 'Chi nhánh Hà Nội',
            'phone' => '0241234567',
            'province' => 'Thành phố Hà Nội',
            'ward' => 'Phường Hoàn Kiếm',
            'street_address' => '10 Tràng Tiền',
            'is_default' => false,
            'is_active' => true,
        ]);

        $variant = $this->createSampleVariant();

        BranchInventory::query()->create([
            'branch_id' => $khanhHoaBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 5,
        ]);
        BranchInventory::query()->create([
            'branch_id' => $hanoiBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 3,
        ]);

        $items = [['variant' => $variant, 'quantity' => 2]];
        $shippingService = app(ShippingService::class);
        $inventoryService = app(BranchInventoryService::class);

        // Khách ở Hà Nội -> ưu tiên Chi nhánh Hà Nội (same_province)
        $bestForHanoi = $shippingService->resolveBestBranch('Thành phố Hà Nội', $items, null, $inventoryService);
        $this->assertSame($hanoiBranch->id, $bestForHanoi?->id);

        // Nếu cần số lượng 4 (Hà Nội chỉ còn 3) -> tự chuyển sang Chi nhánh Khánh Hòa (còn 5)
        $itemsLarge = [['variant' => $variant, 'quantity' => 4]];
        $fallbackBranch = $shippingService->resolveBestBranch('Thành phố Hà Nội', $itemsLarge, null, $inventoryService);
        $this->assertSame($khanhHoaBranch->id, $fallbackBranch?->id);
    }

    public function test_deduct_and_restore_branch_inventory_syncs_variant_total_stock(): void
    {
        $khanhHoaBranch = Branch::query()->where('code', 'CN-MAIN')->firstOrFail();
        $hcmBranch = Branch::query()->create([
            'code' => 'CN-HCM',
            'name' => 'Chi nhánh TP.HCM',
            'phone' => '0281234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Bến Nghé',
            'street_address' => '12 Lê Lợi',
            'is_default' => false,
            'is_active' => true,
        ]);

        $variant = $this->createSampleVariant();

        BranchInventory::query()->create([
            'branch_id' => $khanhHoaBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 4,
        ]);
        BranchInventory::query()->create([
            'branch_id' => $hcmBranch->id,
            'product_variant_id' => $variant->id,
            'stock_quantity' => 6,
        ]);

        $variant->syncTotalStockQuantity();
        $this->assertSame(10, $variant->fresh()->stock_quantity);

        $inventoryService = app(BranchInventoryService::class);
        $inventoryService->deductStock($hcmBranch, [['variant' => $variant, 'quantity' => 2]]);

        $this->assertSame(4, BranchInventory::query()->where('branch_id', $hcmBranch->id)->where('product_variant_id', $variant->id)->value('stock_quantity'));
        $this->assertSame(8, $variant->fresh()->stock_quantity);

        $user = User::factory()->create();
        $order = Order::query()->create([
            'order_code' => 'STTEST001',
            'user_id' => $user->id,
            'branch_id' => $hcmBranch->id,
            'receiver_name' => 'Test',
            'receiver_phone' => '0901234567',
            'shipping_address' => '12 Lê Lợi, TP.HCM',
            'shipping_method' => 'Tiêu chuẩn',
            'subtotal' => 1000000,
            'discount_amount' => 0,
            'shipping_fee' => 15000,
            'total_amount' => 1015000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'quantity' => 2,
            'unit_price' => 500000,
            'total_price' => 1000000,
        ]);

        $inventoryService->restoreStock($order);

        $this->assertSame(6, BranchInventory::query()->where('branch_id', $hcmBranch->id)->where('product_variant_id', $variant->id)->value('stock_quantity'));
        $this->assertSame(10, $variant->fresh()->stock_quantity);
    }

    private function createSampleVariant(): ProductVariant
    {
        $brand = Brand::query()->create([
            'name' => 'TestBrand',
            'slug' => 'test-brand',
            'is_visible' => true,
        ]);
        $category = Category::query()->create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
        ]);
        $product = Product::query()->create([
            'name' => 'Laptop Test Pro',
            'slug' => 'laptop-test-pro',
            'sku_master' => 'LTP-001',
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'base_price' => 15000000,
            'is_active' => true,
        ]);

        return ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'LTP-001-BLK',
            'color_name' => 'Đen',
            'price' => 15000000,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);
    }
}
