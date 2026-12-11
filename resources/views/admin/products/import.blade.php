@extends('layouts.admin')

@section('title', 'Nhập sản phẩm từ Excel')

@section('content')
@php
    $headers = \App\Services\ProductSpreadsheetService::HEADERS;
    $errorColumns = ['Tên sản phẩm'=>0, 'Slug'=>1, 'SKU sản phẩm'=>2, 'Danh mục'=>3, 'Thương hiệu'=>4, 'Giá niêm yết'=>5, 'Giá khuyến mãi'=>6, 'Thời hạn bảo hành'=>7, 'Khối lượng'=>8, 'Dung lượng pin (mAh)'=>9, 'Dung lượng pin (Wh)'=>10, 'Kích thước màn hình'=>11, 'Tổng đã bán'=>12, 'Đang hiển thị / kinh doanh'=>13];
    $errorCount = collect($all_rows)->filter(fn ($row) => ! empty($row['errors']))->count();
    $validCount = count($all_rows) - $errorCount;
    $validRows = collect($all_rows)->filter(fn ($row) => empty($row['errors']));
    $newCount = $validRows->where('action', 'new')->count();
    $updateCount = $validRows->where('action', 'existing')->where('mode', 'update')->count();
    $skipCount = $validRows->where('action', 'existing')->where('mode', 'skip')->count();
    $brandlessCount = collect($all_rows)->where('brand_missing', true)->count();
@endphp
<div class="space-y-5">
    <div>
        <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-blue-600">← Danh sách sản phẩm</a>
        <h1 class="mt-1 text-xl font-bold text-slate-900">Nhập sản phẩm từ Excel</h1>
        <p class="mt-1 text-xs text-slate-500">Tải file → xem trước và sửa lỗi → xác nhận → kết quả. Tệp tối đa 5 MB và 2.000 dòng.</p>
    </div>

    @if(session('import_result'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            Hoàn tất: {{ session('import_result.created') }} sản phẩm thêm mới, {{ session('import_result.updated') }} cập nhật, {{ session('import_result.skipped') }} bỏ qua, {{ session('import_result.errors') }} dòng lỗi chưa nhập.
            @if(session('import_result.errors') > 0)<a href="{{ route('admin.products.import.errors') }}" class="ml-2 font-bold underline">Tải file lỗi</a>@endif
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ $errors->first() }}</div>
    @endif
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    @if(empty($rows))
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div><h2 class="font-bold text-slate-900">Bước 1 · Tải file</h2><p class="mt-1 text-xs text-slate-500">Mẫu có danh sách chọn danh mục và thương hiệu lấy từ database.</p></div>
                <a href="{{ route('admin.products.import.template') }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Tải file mẫu</a>
            </div>
            <form method="POST" action="{{ route('admin.products.import.preview') }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <label class="flex-1 text-xs font-semibold text-slate-700">Chọn tệp .xlsx<input type="file" name="file" accept=".xlsx" required class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></label>
                <button class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Tải lên và xem trước</button>
            </form>
        </section>
    @else
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-slate-900">Bước 2 · Xem trước và sửa lỗi</h2>
            <div class="mt-3 grid grid-cols-2 gap-2 md:grid-cols-6">
                <div class="rounded-lg bg-slate-50 p-3 text-sm">Tổng dòng <b>{{ count($all_rows) }}</b> · hợp lệ <b>{{ $validCount }}</b></div>
                <div class="rounded-lg bg-blue-50 p-3 text-sm">Thêm mới <b>{{ $newCount }}</b></div>
                <div class="rounded-lg bg-indigo-50 p-3 text-sm">Cập nhật <b>{{ $updateCount }}</b></div>
                <div class="rounded-lg bg-slate-100 p-3 text-sm">Bỏ qua <b>{{ $skipCount }}</b></div>
                <div class="rounded-lg bg-rose-50 p-3 text-sm">Dòng lỗi <b>{{ $errorCount }}</b></div>
                <div class="rounded-lg bg-amber-50 p-3 text-sm">Trống thương hiệu <b>{{ $brandlessCount }}</b></div>
            </div>
            @if($errorCount > 0)<p class="mt-3 text-xs text-slate-600">Các dòng hợp lệ vẫn có thể nhập; dòng lỗi sẽ được bỏ qua và có thể tải về để sửa.</p><a href="{{ route('admin.products.import.errors') }}" class="mt-1 inline-block text-sm font-semibold text-blue-600">Tải file lỗi</a>@endif

            <form method="POST" action="{{ route('admin.products.import.correct') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')<input type="hidden" name="page" value="{{ $page }}">
                @foreach($rows as $rowIndex => $row)
                    <div class="rounded-xl border {{ $row['errors'] ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200' }} p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <b class="text-sm text-slate-800">Dòng Excel {{ $row['row'] }} · {{ $row['values'][0] ?: 'Chưa có tên' }}</b>
                            @if($row['action'] === 'existing')
                                <label class="text-xs font-semibold text-slate-700">SKU đã tồn tại
                                    <select name="rows[{{ $rowIndex }}][mode]" class="ml-2 rounded-lg border border-slate-300 px-2 py-1"><option value="skip" @selected($row['mode'] !== 'update')>Bỏ qua</option><option value="update" @selected($row['mode'] === 'update')>Cập nhật</option></select>
                                </label>
                            @else
                                <span class="rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">Thêm mới</span>
                            @endif
                        </div>
                        @if($row['errors'])
                            <ul class="mb-3 list-inside list-disc text-xs text-rose-700">@foreach($row['errors'] as $error)<li><b>{{ $error['column'] }}:</b> {{ $error['message'] }}</li>@endforeach</ul>
                        @endif
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach($headers as $column => $header)
                                @php
                                    $columnError = collect($row['errors'])->first(fn ($error) => ($errorColumns[$error['column']] ?? -1) === $column);
                                    $editable = $columnError || ($column === 3 && $row['values'][$column] === '') || ($column === 4 && $row['values'][$column] === '');
                                @endphp
                                @if($editable)
                                    <label class="text-[11px] font-semibold text-slate-600">{{ $header }}
                                        @if($column === 3)<select name="rows[{{ $rowIndex }}][{{ $column }}]" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs"><option value="">Chọn danh mục</option>@foreach($categories as $category)<option value="{{ $category->name }}" @selected($row['values'][$column] === $category->name)>{{ $category->name }}</option>@endforeach</select>
                                        @elseif($column === 4)<select name="rows[{{ $rowIndex }}][{{ $column }}]" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs"><option value="">Không có thương hiệu</option>@foreach($brands as $brand)<option value="{{ $brand->name }}" @selected(mb_strtolower(trim($row['values'][$column])) === mb_strtolower(trim($brand->name)))>{{ $brand->name }}</option>@endforeach</select>
                                        @else<input name="rows[{{ $rowIndex }}][{{ $column }}]" value="{{ $row['values'][$column] }}" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">@endif
                                    </label>
                                @else
                                    <div class="min-w-0 rounded-lg bg-white/70 p-2"><div class="text-[10px] text-slate-400">{{ $header }}</div><div class="truncate text-xs text-slate-700">{{ $row['values'][$column] ?: '—' }}</div></div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @if($pages > 1)
                    <div class="flex items-center justify-between text-sm"><span>Dòng {{ ($page - 1) * 50 + 1 }}–{{ min($page * 50, count($all_rows)) }} / {{ count($all_rows) }}</span><div class="flex gap-2">@if($page > 1)<a href="{{ route('admin.products.import.create', ['page' => $page - 1]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5">Trước</a>@endif @if($page < $pages)<a href="{{ route('admin.products.import.create', ['page' => $page + 1]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5">Sau</a>@endif</div></div>
                @endif
                <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Cập nhật xem trước sau khi sửa</button>
            </form>

            <form method="POST" action="{{ route('admin.products.import.confirm') }}" class="mt-4 border-t border-slate-100 pt-4" data-confirm="Các dòng hợp lệ sẽ được ghi vào cơ sở dữ liệu." data-confirm-title="Ghi dữ liệu nhập?" data-confirm-button="Ghi dữ liệu" data-confirm-variant="primary">
                @csrf
                <button @disabled($validCount === 0) class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300">Bước 3 · Xác nhận {{ $validCount }} dòng hợp lệ</button>
                <a href="{{ route('admin.products.index') }}" class="ml-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">Hủy</a>
            </form>
        </section>
    @endif
</div>
@endsection
