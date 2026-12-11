@extends('layouts.admin')

@section('title', 'Quản lý danh mục')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Danh mục sản phẩm</h1>
        <p class="mt-1 text-xs text-slate-500">Quản lý cây danh mục phân cấp cha - con, thứ tự hiển thị và trạng thái ẩn/hiện.</p>
    </div>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-5">
        @csrf
        <label class="text-xs font-semibold">Tên danh mục
            <input name="name" required value="{{ old('name') }}" placeholder="VD: Laptop Gaming" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
        </label>
        <label class="text-xs font-semibold">Slug (tùy chọn)
            <input name="slug" value="{{ old('slug') }}" placeholder="Tạo tự động nếu để trống" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
        </label>
        <label class="text-xs font-semibold">Danh mục cha
            <select name="parent_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                <option value="">-- Danh mục gốc (Cha) --</option>
                @foreach($parentOptions as $parent)
                    <option value="{{ $parent->id }}" @selected(old('parent_id') == $parent->id)>{{ $parent->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold">Thứ tự
            <input type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
        </label>
        <div class="flex items-end justify-between gap-3">
            <label class="flex items-center gap-2 pb-2 text-xs">
                <input type="checkbox" name="is_visible" value="1" checked class="rounded border-slate-300"> Hiển thị
            </label>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">+ Thêm mới</button>
        </div>
    </form>

    <div class="space-y-4">
        @forelse($rootCategories as $category)
            <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                <div class="grid gap-3 lg:grid-cols-[1fr_auto] items-center">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5 items-end">
                        @csrf
                        @method('PUT')
                        <label class="text-xs font-semibold">
                            <span class="inline-flex items-center gap-1.5 text-blue-700">
                                <i class="fa-solid fa-folder-tree"></i> Danh mục gốc
                            </span>
                            <input name="name" required value="{{ $category->name }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">
                        </label>
                        <label class="text-xs font-semibold">Slug
                            <input name="slug" required value="{{ $category->slug }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs font-normal">
                        </label>
                        <label class="text-xs font-semibold">Danh mục cha
                            <select name="parent_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                <option value="">-- Danh mục gốc (Cha) --</option>
                                @foreach($parentOptions as $parent)
                                    @if($parent->id !== $category->id)
                                        <option value="{{ $parent->id }}" @selected($category->parent_id === $parent->id)>{{ $parent->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs font-semibold">Thứ tự
                            <input type="number" name="sort_order" min="0" value="{{ $category->sort_order }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                        </label>
                        <div class="flex items-center justify-between gap-2 pb-1">
                            <label class="flex items-center gap-2 text-xs">
                                <input type="checkbox" name="is_visible" value="1" @checked($category->is_visible) class="rounded border-slate-300"> Hiển thị
                            </label>
                            <button class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-50">Lưu</button>
                        </div>
                    </form>
                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3 lg:border-0 lg:pt-0">
                        @php($totalCategoryProducts = $category->products_count + $category->children->sum('products_count'))
                        <span class="text-xs text-slate-500">{{ $totalCategoryProducts }} SP · {{ $category->children->count() }} mục con</span>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Danh mục [{{ $category->name }}] sẽ bị xóa." data-confirm-title="Xóa danh mục?" data-confirm-button="Xóa">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Xóa</button>
                        </form>
                    </div>
                </div>

                @if($category->children->isNotEmpty())
                    <div class="ml-4 pl-4 border-l-2 border-blue-100 space-y-2.5">
                        @foreach($category->children as $child)
                            <div class="grid gap-3 rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 lg:grid-cols-[1fr_auto] items-center">
                                <form method="POST" action="{{ route('admin.categories.update', $child) }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5 items-end">
                                    @csrf
                                    @method('PUT')
                                    <label class="text-xs font-semibold text-slate-700">↳ Danh mục con
                                        <input name="name" required value="{{ $child->name }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-normal">
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700">Slug
                                        <input name="slug" required value="{{ $child->slug }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-xs font-normal">
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700">Danh mục cha
                                        <select name="parent_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-normal">
                                            <option value="">-- Danh mục gốc (Cha) --</option>
                                            @foreach($parentOptions as $parent)
                                                <option value="{{ $parent->id }}" @selected($child->parent_id === $parent->id)>{{ $parent->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700">Thứ tự
                                        <input type="number" name="sort_order" min="0" value="{{ $child->sort_order }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-normal">
                                    </label>
                                    <div class="flex items-center justify-between gap-2 pb-1">
                                        <label class="flex items-center gap-2 text-xs">
                                            <input type="checkbox" name="is_visible" value="1" @checked($child->is_visible) class="rounded border-slate-300"> Hiển thị
                                        </label>
                                        <button class="rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-50">Lưu</button>
                                    </div>
                                </form>
                                <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-2 lg:border-0 lg:pt-0">
                                    <span class="text-xs text-slate-500">{{ $child->products_count }} sản phẩm</span>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $child) }}" data-confirm="Danh mục [{{ $child->name }}] sẽ bị xóa." data-confirm-title="Xóa danh mục?" data-confirm-button="Xóa">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Xóa</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">Chưa có danh mục nào.</div>
        @endforelse
    </div>
</div>
@endsection
