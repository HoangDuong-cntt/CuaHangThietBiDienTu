<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductSpreadsheetService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_preview_accepts_98_rows_and_leaves_two_unknown_brands_as_errors(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $role = Role::where('name', 'admin')->firstOrFail();
        $admin = User::create([
            'name' => 'Import Admin', 'email' => 'import-admin@example.test', 'password' => Hash::make('password'),
            'role' => 'admin', 'role_id' => $role->id, 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $category = Category::factory()->create(['name' => 'Computers']);
        Brand::factory()->create(['name' => 'Acme']);

        $template = app(ProductSpreadsheetService::class)->template(['Computers'], ['Acme']);
        $fileContents = $this->workbookWithRows($template, $category->name, null, true);
        $response = $this->actingAs($admin)->post(route('admin.products.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('products.xlsx', $fileContents),
        ]);
        $response->assertRedirect(route('admin.products.import.create'));
        $this->assertDatabaseCount('products', 0);

        $this->get(route('admin.products.import.create'))
            ->assertOk()
            ->assertSee('Dòng lỗi <b>2</b>', false)
            ->assertSee('Trống thương hiệu <b>3</b>', false)
            ->assertSee('Bước 3 · Xác nhận 98 dòng hợp lệ');

        $this->post(route('admin.products.import.confirm'))
            ->assertRedirect(route('admin.products.import.create'))
            ->assertSessionHas('import_result.created', 98)
            ->assertSessionHas('import_result.errors', 2);

        $this->assertNotContains('Mô tả', ProductSpreadsheetService::HEADERS);
        $this->assertNotContains('Tóm tắt AI (JSON)', ProductSpreadsheetService::HEADERS);
        $this->assertCount(14, ProductSpreadsheetService::HEADERS);
        $this->assertDatabaseCount('products', 98);
        $this->assertDatabaseCount('product_variants', 98);
        $this->assertDatabaseHas('products', ['sku_master' => 'IMPORT-096', 'brand_id' => null]);
        $this->assertDatabaseHas('products', ['sku_master' => 'IMPORT-001', 'is_active' => false]);
        $this->assertDatabaseMissing('products', ['sku_master' => 'IMPORT-099']);
    }

    public function test_update_mode_preserves_existing_fields_when_excel_cells_are_blank(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $role = Role::where('name', 'admin')->firstOrFail();
        $admin = User::create([
            'name' => 'Import Admin', 'email' => 'import-update@example.test', 'password' => Hash::make('password'),
            'role' => 'admin', 'role_id' => $role->id, 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $existing = Product::factory()->create(['name' => 'Giữ tên cũ', 'base_price' => 2500, 'warranty_months' => 24]);
        $contents = $this->workbookWithRows(app(ProductSpreadsheetService::class)->template([], []), '', [[
            '', '', $existing->sku_master, '', '', '', '', '', '', '', '', '', '', '',
        ]]);

        $this->actingAs($admin)->post(route('admin.products.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('update.xlsx', $contents),
        ])->assertRedirect(route('admin.products.import.create'));
        $this->put(route('admin.products.import.correct'), ['page' => 1, 'rows' => [0 => ['mode' => 'update']]])
            ->assertRedirect(route('admin.products.import.create', ['page' => 1]));
        $this->post(route('admin.products.import.confirm'))
            ->assertSessionHas('import_result.updated', 1);

        $this->assertDatabaseHas('products', [
            'id' => $existing->id, 'name' => 'Giữ tên cũ', 'base_price' => 2500, 'warranty_months' => 24,
        ]);
    }

    private function workbookWithRows(string $template, string $category, ?array $customRows = null, bool $alternateHeaders = false): string
    {
        $path = tempnam(sys_get_temp_dir(), 'products-test-');
        file_put_contents($path, $template);
        $zip = new ZipArchive;
        $zip->open($path);
        $rows = [ProductSpreadsheetService::HEADERS];
        if ($alternateHeaders) {
            $rows[0][7] = 'Thời hạn bảo hành (tháng)';
            $rows[0][13] = 'Đang hiển thị';
        }
        if ($customRows !== null) {
            $rows = [...$rows, ...$customRows];
        } else {
            for ($index = 1; $index <= 100; $index++) {
                $brand = $index <= 95 ? 'Acme' : ($index <= 98 ? '' : 'Unknown Brand');
                $values = ["Product {$index}", '', sprintf('IMPORT-%03d', $index), $category, $brand, '1000', '', '', '', '', '', '', '', ''];
                if ($index === 1) {
                    $values[13] = 'Không';
                }
                $rows[] = $values;
            }
        }

        $sheetRows = '';
        foreach ($rows as $rowNumber => $values) {
            $cells = '';
            foreach ($values as $column => $value) {
                $cells .= '<c r="'.$this->columnName($column + 1).($rowNumber + 1).'" t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
            $sheetRows .= '<row r="'.($rowNumber + 1).'">'.$cells.'</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
        $zip->close();
        $contents = file_get_contents($path);
        unlink($path);

        return $contents ?: '';
    }

    private function columnName(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + $index % 26).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }
}
