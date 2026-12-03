@extends('layouts.admin')

@section('title', "Tồn kho - {$branch->name}")

@section('content')
<div class="space-y-6 max-w-6xl">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('admin.branches.index') }}" class="hover:text-blue-600 transition">Quản lý Chi nhánh</a>
                <span>&bull;</span>
                <span class="text-slate-800">{{ $branch->name }}</span>
            </nav>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Tồn kho: {{ $branch->name }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $branch->full_address }} &bull; Tổng tồn kho biến thể sẽ tự động đồng bộ.</p>
        </div>

        <a href="{{ route('admin.branches.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50">
            &larr; Quay lại danh sách chi nhánh
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.branches.inventory', $branch) }}" class="flex gap-2 max-w-md">
        <input type="text" name="q" value="{{ $keyword }}" placeholder="Tìm theo tên sản phẩm hoặc SKU..."
               class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm outline-none focus:border-blue-600">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Tìm</button>
    </form>

    <form method="POST" action="{{ route('admin.branches.inventory.update', $branch) }}" class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-bold">
                        <th class="py-3 px-4">Sản phẩm / Biến thể</th>
                        <th class="py-3 px-4">SKU</th>
                        <th class="py-3 px-4">Tổng tồn hệ thống</th>
                        <th class="py-3 px-4">Tồn kho tại {{ $branch->code }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($variants as $variant)
                        @php
                            $branchQty = (int) ($variant->branchInventories->first()?->stock_quantity ?? 0);
                            $variantDesc = collect([$variant->color_name, $variant->ram, $variant->storage])->filter()->implode(' / ');
                        @endphp
                        <tr>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $variant->product?->name ?? 'Sản phẩm' }}</div>
                                @if($variantDesc !== '')
                                    <div class="text-slate-500">{{ $variantDesc }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600">{{ $variant->sku }}</td>
                            <td class="py-3 px-4 font-bold text-slate-700">{{ $variant->stock_quantity }}</td>
                            <td class="py-3 px-4">
                                <input type="number"
                                       name="stocks[{{ $variant->id }}]"
                                       value="{{ old("stocks.{$variant->id}", $branchQty) }}"
                                       min="0"
                                       class="w-28 px-3 py-1.5 rounded-lg border border-slate-200 text-sm font-bold focus:border-blue-600 outline-none">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-500">Không tìm thấy biến thể nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100 flex items-center justify-between gap-4 flex-wrap">
            <div>{{ $variants->links() }}</div>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider cursor-pointer">
                Lưu tồn kho chi nhánh
            </button>
        </div>
    </form>
</div>
@endsection
