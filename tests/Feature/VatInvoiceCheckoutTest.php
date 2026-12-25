<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VatInvoiceCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config([
            'inventory.atomic_stock_enabled' => false,
            'inventory.atomic_coupon_enabled' => false,
        ]);

        $category = Category::query()->create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_visible' => true,
            'sort_order' => 1,
        ]);

        $brand = Brand::query()->create([
            'name' => 'Apple',
            'slug' => 'apple',
            'is_visible' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'MacBook Pro VAT Test',
            'slug' => 'macbook-pro-vat-test',
            'sku_master' => 'MBP-VAT-TEST',
            'base_price' => 40000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'MBP-VAT-TEST-1',
            'color_name' => 'Bạc',
            'price' => 40000000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
            'is_active' => true,
        ]);

        $defaultBranch = Branch::query()->active()->orderByDesc('is_default')->first();
        if ($defaultBranch !== null) {
            BranchInventory::query()->create([
                'branch_id' => $defaultBranch->id,
                'product_variant_id' => $this->variant->id,
                'stock_quantity' => 5,
                'low_stock_threshold' => 1,
            ]);
        }

        $this->user = User::query()->create([
            'name' => 'Khách VAT',
            'email' => 'vat_customer@example.test',
            'phone' => '0903000001',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $cart = Cart::query()->create(['user_id' => $this->user->id]);
        $cart->items()->create([
            'product_variant_id' => $this->variant->id,
            'quantity' => 1,
        ]);
    }

    public function test_checkout_saves_vat_invoice_details_and_renders_on_order_and_pdf(): void
    {
        $this->actingAs($this->user)
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van VAT',
                'receiver_phone' => '0903000001',
                'province' => 'Tỉnh Khánh Hòa',
                'district' => 'Nha Trang',
                'ward' => 'Phường Lộc Thọ',
                'street_address' => '10 Trần Phú',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
                'invoice_requested' => '1',
                'invoice_company_name' => 'Công ty TNHH Công Nghệ ABC',
                'invoice_tax_code' => '0123456789-001',
                'invoice_address' => '100 Nguyễn Huệ, Quận 1, TP. HCM',
                'invoice_email' => 'ketoan@abc.vn',
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertTrue($order->invoice_requested);
        $this->assertSame('Công ty TNHH Công Nghệ ABC', $order->invoice_company_name);
        $this->assertSame('0123456789-001', $order->invoice_tax_code);
        $this->assertSame('100 Nguyễn Huệ, Quận 1, TP. HCM', $order->invoice_address);
        $this->assertSame('ketoan@abc.vn', $order->invoice_email);

        $this->actingAs($this->user)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee('Công ty TNHH Công Nghệ ABC')
            ->assertSee('0123456789-001');

        $order->forceFill(['loyalty_discount_amount' => 100000])->save();
        $order->gifts()->create([
            'title' => 'Tặng chuột không dây',
            'quantity' => 1,
            'discount_amount' => 0,
        ]);

        $pdfHtml = view('pdf.invoice', ['order' => $order->load(['items.devices', 'gifts'])])->render();
        $this->assertStringContainsString('THÔNG TIN XUẤT HÓA ĐƠN GTGT (VAT)', $pdfHtml);
        $this->assertStringContainsString('Công ty TNHH Công Nghệ ABC', $pdfHtml);
        $this->assertStringContainsString('0123456789-001', $pdfHtml);
        $this->assertStringContainsString('Đổi điểm hội viên', $pdfHtml);
        $this->assertStringContainsString('100.000', $pdfHtml);
        $this->assertStringContainsString('Tặng chuột không dây', $pdfHtml);
    }

    public function test_checkout_validates_required_vat_fields_and_tax_code_format(): void
    {
        $this->actingAs($this->user)
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van VAT',
                'receiver_phone' => '0903000001',
                'province' => 'Tỉnh Khánh Hòa',
                'district' => 'Nha Trang',
                'ward' => 'Phường Lộc Thọ',
                'street_address' => '10 Trần Phú',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
                'invoice_requested' => '1',
                'invoice_company_name' => '',
                'invoice_tax_code' => 'ABC-INVALID',
                'invoice_address' => '',
                'invoice_email' => 'not-an-email',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors([
                'invoice_company_name',
                'invoice_tax_code',
                'invoice_address',
                'invoice_email',
            ]);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_without_vat_checkbox_stores_null_invoice_fields(): void
    {
        $this->actingAs($this->user)
            ->post(route('checkout.store'), [
                'receiver_name' => 'Nguyen Van Normal',
                'receiver_phone' => '0903000001',
                'province' => 'Tỉnh Khánh Hòa',
                'district' => 'Nha Trang',
                'ward' => 'Phường Lộc Thọ',
                'street_address' => '10 Trần Phú',
                'shipping_method' => 'standard',
                'payment_method' => 'cod',
                'invoice_company_name' => 'Should Be Ignored',
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertFalse($order->invoice_requested);
        $this->assertNull($order->invoice_company_name);
        $this->assertNull($order->invoice_tax_code);
        $this->assertNull($order->invoice_address);
        $this->assertNull($order->invoice_email);
    }
}
