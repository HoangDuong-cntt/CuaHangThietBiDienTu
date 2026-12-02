<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $rootCategories = Category::query()
            ->whereNull('parent_id')
            ->withCount(['products', 'specificationGroups'])
            ->with([
                'children' => fn ($query) => $query
                    ->withCount(['products', 'specificationGroups'])
                    ->orderBy('sort_order')
                    ->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $parentOptions = Category::query()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', [
            'rootCategories' => $rootCategories,
            'parentOptions' => $parentOptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCategory($request);
        $category = Category::create($this->categoryData($request, $validated));

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã thêm danh mục [{$category->name}].");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validateCategory($request, $category);

        if ((int) ($validated['parent_id'] ?? 0) === $category->id) {
            return back()->with('error', 'Danh mục không thể chọn chính nó làm danh mục cha.');
        }

        if ($validated['parent_id'] && $category->children()->exists()) {
            return back()->with('error', 'Danh mục đang có danh mục con, không thể chuyển thành danh mục con của mục khác.');
        }

        $category->update($this->categoryData($request, $validated, $category));

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã cập nhật danh mục [{$category->name}].");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Không thể xóa danh mục đang có danh mục con. Hãy xóa hoặc chuyển các danh mục con trước.');
        }

        if ($category->products()->exists()) {
            return back()->with('error', 'Không thể xóa danh mục đang có sản phẩm. Hãy chuyển sản phẩm sang danh mục khác trước.');
        }

        if ($category->specificationGroups()->exists()) {
            return back()->with('error', 'Không thể xóa danh mục đang gắn nhóm thông số kỹ thuật.');
        }

        $categoryName = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã xóa danh mục [{$categoryName}].");
    }

    /** @return array<string, mixed> */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function categoryData(Request $request, array $validated, ?Category $category = null): array
    {
        $slug = trim((string) ($validated['slug'] ?? ''));
        if ($slug === '') {
            $slug = Str::slug($validated['name']);
            $baseSlug = $slug;
            $suffix = 2;
            while (Category::where('slug', $slug)->where('id', '!=', $category?->id ?? 0)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }
        }

        return [
            'name' => $validated['name'],
            'slug' => $slug,
            'parent_id' => $validated['parent_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_visible' => $request->boolean('is_visible'),
        ];
    }
}
