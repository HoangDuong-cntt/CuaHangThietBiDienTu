<?php

namespace Tests\Feature;

use App\Models\AiChatLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\DashboardReportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class AdminChecklistFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $staffRole = Role::query()->where('name', 'sales_staff')->firstOrFail();

        $this->adminUser = User::query()->create([
            'name' => 'Root Administrator',
            'email' => 'admin-checklist@example.com',
            'phone' => '0909111222',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->staffUser = User::query()->create([
            'name' => 'Sales Staff',
            'email' => 'staff-checklist@example.com',
            'phone' => '0909333444',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'role_id' => $staffRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_ai_monitoring_is_restricted_to_root_admin(): void
    {
        $this->actingAs($this->staffUser)
            ->get(route('admin.ai-monitoring.index'))
            ->assertForbidden();

        $this->actingAs($this->adminUser)
            ->get(route('admin.ai-monitoring.index'))
            ->assertOk()
            ->assertSee('Giám sát Trợ lý AI');
    }

    public function test_ai_monitoring_aggregates_top_questions_products_and_filters(): void
    {
        $product = $this->createProduct('Laptop AI Test', 'LAP-AI-01');

        AiChatLog::query()->create([
            'session_id' => 'sess-1',
            'user_id' => $this->adminUser->id,
            'product_id' => $product->id,
            'user_message' => '  Pin dùng được bao lâu? ',
            'ai_response' => 'Pin dùng khoảng 8 tiếng văn phòng.',
            'created_at' => now()->subDay(),
        ]);

        AiChatLog::query()->create([
            'session_id' => 'sess-2',
            'user_id' => null,
            'product_id' => $product->id,
            'user_message' => 'pin dùng được bao lâu?',
            'ai_response' => 'Khoảng 7-9 giờ tùy độ sáng.',
            'created_at' => now(),
        ]);

        AiChatLog::query()->create([
            'session_id' => 'sess-3',
            'user_id' => null,
            'product_id' => null,
            'user_message' => 'Shop có hỗ trợ trả góp không?',
            'ai_response' => 'Có hỗ trợ trả góp 0%.',
        ])->forceFill(['created_at' => now()->subDays(10)])->saveQuietly();

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.ai-monitoring.index'));

        $response->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['total_messages'] === 3
                    && $stats['unique_sessions'] === 3
                    && $stats['product_context_count'] === 2
                    && $stats['last_7_days_count'] === 2;
            })
            ->assertViewHas('topQuestions', function ($topQuestions): bool {
                $first = $topQuestions->first();

                return $first !== null
                    && (int) $first->ask_count === 2
                    && $first->normalized_question === 'pin dùng được bao lâu?';
            })
            ->assertSee('Laptop AI Test')
            ->assertSee('Shop có hỗ trợ trả góp không?');

        $this->actingAs($this->adminUser)
            ->get(route('admin.ai-monitoring.index', ['scope' => 'product']))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total_messages'] === 2)
            ->assertDontSee('Shop có hỗ trợ trả góp không?');

        $this->actingAs($this->adminUser)
            ->get(route('admin.ai-monitoring.index', ['scope' => 'general', 'q' => 'trả góp']))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total_messages'] === 1)
            ->assertSee('Shop có hỗ trợ trả góp không?');
    }

    public function test_dashboard_reports_aging_stock_products_accurately(): void
    {
        $product = $this->createProduct('Laptop Ton Kho', 'LAP-AGE-01');

        $oldSoldVariant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'LAP-OLD-75',
            'color_name' => 'Bạc',
            'price' => 15000000,
            'stock_quantity' => 4,
            'last_sold_at' => now()->subDays(75),
            'is_active' => true,
        ]);

        $neverSoldOldVariant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'LAP-NEVER-95',
            'color_name' => 'Đen',
            'price' => 18000000,
            'stock_quantity' => 2,
            'last_sold_at' => null,
            'is_active' => true,
        ]);
        $neverSoldOldVariant->forceFill(['created_at' => now()->subDays(95)])->saveQuietly();

        $recentlySoldVariant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'LAP-NEW-5',
            'color_name' => 'Xanh',
            'price' => 16000000,
            'stock_quantity' => 10,
            'last_sold_at' => now()->subDays(5),
            'is_active' => true,
        ]);

        $outOfStockOldVariant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'LAP-ZERO-120',
            'color_name' => 'Xám',
            'price' => 14000000,
            'stock_quantity' => 0,
            'last_sold_at' => now()->subDays(120),
            'is_active' => true,
        ]);

        $service = app(DashboardReportService::class);
        $aging60 = collect($service->getAgingStockProducts(60, 10))->pluck('sku')->all();

        $this->assertContains($oldSoldVariant->sku, $aging60);
        $this->assertContains($neverSoldOldVariant->sku, $aging60);
        $this->assertNotContains($recentlySoldVariant->sku, $aging60);
        $this->assertNotContains($outOfStockOldVariant->sku, $aging60);

        $aging90 = collect($service->getAgingStockProducts(90, 10))->pluck('sku')->all();
        $this->assertContains($neverSoldOldVariant->sku, $aging90);
        $this->assertNotContains($oldSoldVariant->sku, $aging90);

        $this->actingAs($this->adminUser)
            ->get(route('admin.dashboard', ['aging_days' => 60]))
            ->assertOk()
            ->assertSee('Sản phẩm Tồn kho lâu ngày')
            ->assertSee('LAP-OLD-75')
            ->assertSee('LAP-NEVER-95')
            ->assertDontSee('LAP-NEW-5');
    }

    public function test_dashboard_exports_valid_xlsx_workbook_and_preserves_csv(): void
    {
        $product = $this->createProduct('Laptop Export Test', 'LAP-EXP-01');
        ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'LAP-EXP-OLD',
            'color_name' => 'Bạc',
            'price' => 20000000,
            'stock_quantity' => 3,
            'last_sold_at' => now()->subDays(80),
            'is_active' => true,
        ]);

        $xlsxResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.dashboard.export-excel', ['preset' => 'month', 'aging_days' => 60]));

        $xlsxResponse->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $xlsxResponse->headers->get('Content-Type'),
        );

        $tmpPath = tempnam(sys_get_temp_dir(), 'dash-xlsx-test-');
        $this->assertNotFalse($tmpPath);
        file_put_contents($tmpPath, $xlsxResponse->getContent());

        try {
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($tmpPath) === true);
            $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
            $this->assertStringContainsString('Tổng quan KPI', $workbookXml);
            $this->assertStringContainsString('Tồn kho lâu ngày', $workbookXml);
            $this->assertStringContainsString('Chi tiết đơn hàng', $workbookXml);
            $this->assertStringContainsString('fullCalcOnLoad="1"', $workbookXml);

            $stylesXml = (string) $zip->getFromName('xl/styles.xml');
            $this->assertStringContainsString('#,##0&quot; ₫&quot;', $stylesXml);

            for ($sheet = 1; $sheet <= 5; $sheet++) {
                $this->assertNotFalse($zip->getFromName("xl/worksheets/sheet{$sheet}.xml"));
            }
            $agingSheetXml = (string) $zip->getFromName('xl/worksheets/sheet4.xml');
            $this->assertStringContainsString('LAP-EXP-OLD', $agingSheetXml);
            $this->assertStringContainsString('<cols>', $agingSheetXml);
            $this->assertStringContainsString('<mergeCells', $agingSheetXml);
            $this->assertStringContainsString('state="frozen"', $agingSheetXml);
            $this->assertStringContainsString('<autoFilter', $agingSheetXml);
            $this->assertStringContainsString('t="n"', $agingSheetXml);
            $this->assertStringContainsString('<f>SUM(', $agingSheetXml);
            $zip->close();
        } finally {
            @unlink($tmpPath);
        }

        $csvResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.dashboard.export-csv', ['preset' => 'month', 'aging_days' => 60]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('TỒN KHO LÂU NGÀY', $csvContent);
        $this->assertStringContainsString('60.000.000 ₫', $csvContent);
        $this->assertStringContainsString('TỔNG CỘNG', $csvContent);
    }

    private function createProduct(string $name, string $sku): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'laptop-test'],
            ['name' => 'Laptop Test', 'is_visible' => true],
        );

        return Product::query()->create([
            'name' => $name,
            'slug' => strtolower($sku).'-'.uniqid(),
            'sku_master' => $sku,
            'category_id' => $category->id,
            'base_price' => 15000000,
            'warranty_months' => 12,
            'is_active' => true,
        ]);
    }
}
