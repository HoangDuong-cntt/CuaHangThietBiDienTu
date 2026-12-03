<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductSpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ProductImportController extends Controller
{
    public function __construct(private readonly ProductSpreadsheetService $spreadsheet) {}

    public function template(): Response
    {
        abort_unless(auth()->user()?->hasPermission('create_products'), 403);

        return response($this->spreadsheet->template(Category::orderBy('name')->pluck('name')->all(), Brand::orderBy('name')->pluck('name')->all()))
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', 'attachment; filename="mau-nhap-san-pham.xlsx"');
    }

    public function create(Request $request): View
    {
        $this->ensureCanImport($request);
        $allRows = $request->session()->get('product_import_rows');
        $perPage = 50;
        $pages = max(1, (int) ceil(count($allRows ?? []) / $perPage));
        $page = min(max(1, $request->integer('page', 1)), $pages);
        $rows = is_array($allRows) ? array_slice($allRows, ($page - 1) * $perPage, $perPage, true) : null;

        return view('admin.products.import', [
            'rows' => $rows,
            'all_rows' => $allRows ?? [],
            'page' => $page,
            'pages' => $pages,
            'error_rows' => $request->session()->get('product_import_error_rows', []),
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $this->ensureCanImport($request);

        $validated = $request->validate(['file' => ['required', 'file', 'extensions:xlsx', 'max:5120']]);
        try {
            $rows = $this->spreadsheet->read($validated['file']->getRealPath());
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['file' => 'Không đọc được tệp Excel: '.$exception->getMessage()]);
        }
        if (count($rows) > 2000 || $rows === []) {
            return back()->withInput()->withErrors(['file' => $rows === [] ? 'Tệp không có dòng sản phẩm.' : 'Tệp vượt quá giới hạn 2.000 dòng dữ liệu.']);
        }

        $token = (string) Str::uuid();
        Storage::disk('local')->put("product-imports/{$token}.json", json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $request->session()->put('product_import_token', $token);
        $request->session()->put('product_import_rows', $this->inspectRows($rows));

        return redirect()->route('admin.products.import.create');
    }

    public function correct(Request $request): RedirectResponse
    {
        $this->ensureCanImport($request);

        $validated = $request->validate(['rows' => ['required', 'array'], 'rows.*' => ['array'], 'rows.*.mode' => ['nullable', 'in:skip,update']]);
        $token = $request->session()->get('product_import_token');
        if (! is_string($token) || ! Storage::disk('local')->exists("product-imports/{$token}.json")) {
            return redirect()->route('admin.products.import.create')->withErrors(['file' => 'Phiên nhập đã hết hạn. Vui lòng tải tệp lại.']);
        }
        $rows = json_decode(Storage::disk('local')->get("product-imports/{$token}.json"), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $index => &$row) {
            $row['mode'] = $validated['rows'][$index]['mode'] ?? ($row['mode'] ?? 'skip');
            foreach (($validated['rows'][$index] ?? []) as $column => $value) {
                if (is_int($column) && $column >= 0 && $column < 16 && is_string($value)) {
                    $row['values'][$column] = $value;
                }
            }
        }
        unset($row);
        Storage::disk('local')->put("product-imports/{$token}.json", json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $request->session()->put('product_import_rows', $this->inspectRows($rows));

        return redirect()->route('admin.products.import.create', ['page' => $request->integer('page', 1)])->with('success', 'Đã kiểm tra lại dữ liệu.');
    }

    public function errors(Request $request): Response
    {
        $this->ensureCanImport($request);

        $errors = collect($request->session()->get('product_import_rows', $request->session()->get('product_import_error_rows', [])))
            ->filter(fn (array $row): bool => $row['errors'] !== [])
            ->map(fn (array $row): array => ['row' => $row['row'], 'values' => $row['values'], 'errors' => $row['errors']])->values()->all();

        return response($this->spreadsheet->errorReport($errors))
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', 'attachment; filename="loi-nhap-san-pham.xlsx"');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $this->ensureCanImport($request);

        $token = $request->session()->get('product_import_token');
        if (! is_string($token) || ! Storage::disk('local')->exists("product-imports/{$token}.json")) {
            return redirect()->route('admin.products.import.create')->withErrors(['file' => 'Phiên nhập đã hết hạn. Vui lòng tải tệp lại.']);
        }
        $rows = json_decode(Storage::disk('local')->get("product-imports/{$token}.json"), true, 512, JSON_THROW_ON_ERROR);
        $inspected = $this->inspectRows($rows);
        $validRows = array_values(array_filter($inspected, fn (array $row): bool => $row['errors'] === []));
        if ($validRows === []) {
            $request->session()->put('product_import_rows', $inspected);

            return back()->withErrors(['file' => 'Không có dòng hợp lệ để nhập. Hãy sửa lỗi rồi kiểm tra lại.']);
        }

        $created = $updated = $skipped = 0;
        try {
            DB::transaction(function () use ($validRows, &$created, &$updated, &$skipped): void {
                foreach ($validRows as $row) {
                    $data = $this->mapRow($row['values']);
                    $product = Product::where('sku_master', $data['sku'])->first();
                    if ($product && ($row['mode'] ?? 'skip') !== 'update') {
                        $skipped++;

                        continue;
                    }
                    if ($product) {
                        $this->updateProduct($product, $data, $row['category_id'], $row['brand_id']);
                        $updated++;
                    } else {
                        $this->createProduct($data, $row['category_id'], $row['brand_id']);
                        $created++;
                    }
                }
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['file' => 'Không thể hoàn tất nhập. Dữ liệu đã được hoàn tác; hãy kiểm tra SKU biến thể và thử lại.']);
        }

        Storage::disk('local')->delete("product-imports/{$token}.json");
        $request->session()->forget(['product_import_token', 'product_import_rows']);
        $errorRows = array_values(array_filter($inspected, fn (array $row): bool => $row['errors'] !== []));
        $request->session()->put('product_import_error_rows', $errorRows);

        return redirect()->route('admin.products.import.create')->with('import_result', [...compact('created', 'updated', 'skipped'), 'errors' => count($errorRows)]);
    }

    /** @param list<array{row: int, values: list<string>}> $rows @return list<array<string, mixed>> */
    private function inspectRows(array $rows): array
    {
        $categories = Category::all()->keyBy(fn (Category $item): string => $this->normalize($item->name));
        $brands = Brand::all()->keyBy(fn (Brand $item): string => $this->normalize($item->name));
        $skuCounts = collect($rows)->countBy(fn (array $row): string => mb_strtolower(trim($row['values'][2] ?? '')));

        return array_map(function (array $row) use ($categories, $brands, $skuCounts): array {
            $row['values'] = array_pad(array_slice($row['values'], 0, 16), 16, '');
            $data = $this->mapRow($row['values']);
            $existing = $data['sku'] === '' ? null : Product::where('sku_master', $data['sku'])->first();
            $mode = $row['mode'] ?? 'skip';
            $isUpdate = $existing !== null && $mode === 'update';
            $errors = [];
            $error = function (string $column, string $message) use (&$errors): void {
                $errors[] = compact('column', 'message');
            };
            if ($data['name'] === '' && ! $isUpdate) {
                $error('Tên sản phẩm', 'Không được để trống.');
            }
            if (mb_strlen($data['name']) > 255) {
                $error('Tên sản phẩm', 'Tối đa 255 ký tự.');
            }
            if ($data['sku'] === '') {
                $error('SKU sản phẩm', 'Không được để trống.');
            }
            if (mb_strlen($data['sku']) > 100) {
                $error('SKU sản phẩm', 'Tối đa 100 ký tự.');
            }
            if (mb_strlen($data['slug']) > 255) {
                $error('Slug', 'Tối đa 255 ký tự.');
            }
            if ($skuCounts->get(mb_strtolower($data['sku']), 0) > 1) {
                $error('SKU sản phẩm', 'SKU bị trùng trong tệp.');
            }
            if ($existing && $mode === 'skip' && $errors === []) {
                return [...$row, 'errors' => [], 'action' => 'existing', 'mode' => 'skip', 'brand_missing' => false, 'category_id' => null, 'brand_id' => null];
            }
            $basePrice = $data['base_price'] === '' && $isUpdate ? (float) $existing->base_price : $data['base_price'];
            if (($data['base_price'] === '' && ! $isUpdate) || ($data['base_price'] !== '' && (! is_numeric($data['base_price']) || (float) $data['base_price'] < 0))) {
                $error('Giá niêm yết', 'Phải là số không âm.');
            }
            if ($data['sale_price'] !== null && (! is_numeric($data['sale_price']) || (float) $data['sale_price'] < 0 || (float) $data['sale_price'] > (float) $basePrice)) {
                $error('Giá khuyến mãi', 'Phải là số không âm và không cao hơn giá niêm yết.');
            }
            if ($data['warranty'] !== null && (! ctype_digit((string) $data['warranty']) || (int) $data['warranty'] > 600)) {
                $error('Thời hạn bảo hành', 'Phải là số nguyên từ 0 đến 600.');
            }
            foreach (['weight' => ['Khối lượng', true], 'mah' => ['Dung lượng pin (mAh)', true], 'wh' => ['Dung lượng pin (Wh)', false], 'screen' => ['Kích thước màn hình', false], 'sold' => ['Tổng đã bán', true]] as $key => [$label, $integer]) {
                $value = $data[$key];
                if ($value !== null && (! is_numeric($value) || (float) $value < 0 || ($integer && ! ctype_digit((string) $value)))) {
                    $error($label, 'Phải là số hợp lệ không âm'.($integer ? ' nguyên.' : '.'));
                }
            }
            if ($data['slug'] !== '' && Product::where('slug', $data['slug'])->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))->exists()) {
                $error('Slug', 'Slug đã được sản phẩm khác sử dụng.');
            }
            if ($existing && $mode === 'update' && ! auth()->user()?->hasPermission('edit_products')) {
                $error('SKU sản phẩm', 'Bạn không có quyền cập nhật sản phẩm đã tồn tại.');
            }
            if (! $existing && ! auth()->user()?->hasPermission('create_products')) {
                $error('SKU sản phẩm', 'Bạn không có quyền thêm sản phẩm mới.');
            }
            if ($data['category'] === '' && ! $existing) {
                $error('Danh mục', 'Bắt buộc khi thêm mới.');
            } elseif ($data['category'] !== '' && ! $categories->has($this->normalize($data['category']))) {
                $error('Danh mục', 'Không tìm thấy danh mục này.');
            }
            $brandName = $this->normalize($data['brand']);
            if ($brandName !== '' && $brandName !== $this->normalize('Không có thương hiệu') && ! $brands->has($brandName)) {
                $error('Thương hiệu', 'Không tìm thấy Brand; chọn Brand đúng hoặc “Không có thương hiệu”.');
            }
            if ($data['active'] !== null && ! in_array($this->normalize($data['active']), ['có', 'không', 'yes', 'no'], true)) {
                $error('Đang hiển thị / kinh doanh', 'Chỉ chấp nhận Có hoặc Không.');
            }
            if ($data['ai'] !== null && json_decode($data['ai'], true) === null && json_last_error() !== JSON_ERROR_NONE) {
                $error('Tóm tắt AI', 'JSON không hợp lệ.');
            }
            if (! $existing && ProductVariant::where('sku', $this->variantSku($data['sku']))->exists()) {
                $error('SKU sản phẩm', 'SKU biến thể mặc định đã được sử dụng; hãy đổi SKU sản phẩm.');
            }

            $brandless = ! $existing && ($brandName === '' || $brandName === $this->normalize('Không có thương hiệu'));
            $resolvedCategory = $data['category'] === '' ? null : $categories->get($this->normalize($data['category']));
            $resolvedBrand = $brandName === '' || $brandName === $this->normalize('Không có thương hiệu') ? null : $brands->get($brandName);

            return [...$row, 'errors' => $errors, 'action' => $existing ? 'existing' : 'new', 'mode' => $mode, 'brand_missing' => $brandless, 'category_id' => $resolvedCategory?->id, 'brand_id' => $resolvedBrand?->id];
        }, $rows);
    }

    /** @param list<string> $v @return array<string, mixed> */
    private function mapRow(array $v): array
    {
        $read = fn (int $i): string => trim($v[$i] ?? '');

        return ['name' => $read(0), 'slug' => $read(1), 'sku' => $read(2), 'category' => $read(3), 'brand' => $read(4), 'base_price' => $read(5), 'sale_price' => $read(6) === '' ? null : $read(6), 'warranty' => $read(7) === '' ? null : $read(7), 'weight' => $read(8) === '' ? null : $read(8), 'mah' => $read(9) === '' ? null : $read(9), 'wh' => $read(10) === '' ? null : $read(10), 'screen' => $read(11) === '' ? null : $read(11), 'sold' => $read(12) === '' ? null : $read(12), 'active' => $read(13) === '' ? null : $read(13), 'description' => $read(14) === '' ? null : $read(14), 'ai' => $read(15) === '' ? null : $read(15)];
    }

    /** @param array<string, mixed> $d */
    private function createProduct(array $d, int $categoryId, ?int $brandId): void
    {
        $product = Product::create(['name' => $d['name'], 'slug' => $this->uniqueSlug($d['slug'] ?: Str::slug($d['name'])), 'sku_master' => $d['sku'], 'category_id' => $categoryId, 'brand_id' => $brandId, 'base_price' => $d['base_price'], 'sale_price' => $d['sale_price'], 'warranty_months' => $d['warranty'] ?? 12, 'weight_grams' => $d['weight'], 'battery_mah' => $d['mah'], 'battery_wh' => $d['wh'], 'screen_size' => $d['screen'], 'total_sold' => $d['sold'] ?? 0, 'is_active' => $this->isActive($d['active']), 'description' => $d['description'], 'ai_summary' => $d['ai'] === null ? null : json_decode($d['ai'], true, 512, JSON_THROW_ON_ERROR)]);
        $product->variants()->create(['sku' => $this->variantSku($d['sku']), 'price' => $d['base_price'], 'sale_price' => $d['sale_price'], 'stock_quantity' => 0, 'low_stock_threshold' => 5, 'is_active' => $this->isActive($d['active'])]);
    }

    /** @param array<string, mixed> $d */
    private function updateProduct(Product $product, array $d, ?int $categoryId, ?int $brandId): void
    {
        foreach (['name' => 'name', 'base_price' => 'base_price', 'sale_price' => 'sale_price', 'weight' => 'weight_grams', 'mah' => 'battery_mah', 'wh' => 'battery_wh', 'screen' => 'screen_size', 'sold' => 'total_sold', 'description' => 'description'] as $input => $field) {
            if ($d[$input] !== null && $d[$input] !== '') {
                $product->{$field} = $d[$input];
            }
        }
        if ($d['slug'] !== '') {
            $product->slug = $this->uniqueSlug($d['slug'], $product->id);
        }
        if ($d['warranty'] !== null) {
            $product->warranty_months = $d['warranty'];
        }
        if ($d['active'] !== null) {
            $product->is_active = $this->isActive($d['active']);
        }
        if ($d['ai'] !== null) {
            $product->ai_summary = json_decode($d['ai'], true, 512, JSON_THROW_ON_ERROR);
        }
        if ($d['category'] !== '') {
            $product->category_id = $categoryId;
        }
        if ($d['brand'] !== '') {
            $product->brand_id = $brandId;
        }
        $product->save();
    }

    private function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug !== '' ? $slug : 'san-pham';
        $candidate = $base;
        $suffix = 2;
        while (Product::where('slug', $candidate)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function isActive(?string $value): bool
    {
        return $value === null || in_array($this->normalize($value), ['có', 'yes'], true);
    }

    private function variantSku(string $masterSku): string
    {
        $suffix = '-DEFAULT';

        return substr($masterSku, 0, 100 - strlen($suffix)).$suffix;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value));
    }

    private function ensureCanImport(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('create_products'), 403);
    }
}
