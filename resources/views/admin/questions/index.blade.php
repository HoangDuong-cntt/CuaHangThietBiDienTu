@extends('layouts.admin')

@section('title', 'Quản lý Hỏi & đáp sản phẩm')

@section('content')
@php
    $categories = \App\Models\ProductQuestion::CATEGORY_LABELS;
    $statuses = \App\Models\ProductQuestion::STATUS_LABELS;

    $categoryBadgeClasses = [
        'specs' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'stock_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'installment' => 'bg-amber-50 text-amber-700 border-amber-200',
        'warranty' => 'bg-sky-50 text-sky-700 border-sky-200',
        'general' => 'bg-slate-100 text-slate-700 border-slate-200',
    ];
@endphp

<div class="space-y-6" x-data="{
    answerModalOpen: false,
    currentQuestion: null,
    answerAction: '',
    answerText: '',
    answerPublish: true,
    answerPinned: false,
    openAnswer(q) {
        this.currentQuestion = q;
        this.answerAction = '/admin/questions/' + q.id + '/answer';
        this.answerText = q.answer || '';
        this.answerPublish = q.status !== 'hidden';
        this.answerPinned = Boolean(q.is_pinned);
        this.answerModalOpen = true;
    }
}">

    <!-- BREADCRUMB & HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('admin.entry') }}" class="hover:text-blue-600 transition">Quản trị</a>
                <span>&bull;</span>
                <span class="text-slate-800">Hỏi &amp; đáp sản phẩm</span>
            </nav>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex flex-wrap items-center gap-2">
                <span>Quản lý Hỏi &amp; đáp (Q&amp;A)</span>
                <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                    {{ $stats['total'] }} câu hỏi
                </span>
            </h1>
        </div>

        @if($stats['unanswered'] > 0)
            <a href="{{ route('admin.questions.index', ['answered' => 'no']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-xs transition">
                <i class="fa-regular fa-clock"></i>
                <span>{{ $stats['unanswered'] }} câu chưa trả lời</span>
            </a>
        @endif
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('status'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-medium">{{ session('status') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4 THẺ KPI (BẤM ĐỂ LỌC NHANH) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('admin.questions.index') }}" class="bg-white rounded-2xl border border-slate-200 hover:border-slate-300 p-4 shadow-2xs transition block">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Tổng câu hỏi</p>
            <p class="text-2xl font-black text-slate-900 mt-1 tabular-nums">{{ $stats['total'] }}</p>
        </a>
        <a href="{{ route('admin.questions.index', ['answered' => 'no']) }}" class="bg-white rounded-2xl border border-amber-200 hover:border-amber-300 p-4 shadow-2xs transition block">
            <p class="text-xs font-semibold text-amber-700 uppercase tracking-wide">Chưa trả lời</p>
            <p class="text-2xl font-black text-amber-600 mt-1 tabular-nums">{{ $stats['unanswered'] }}</p>
        </a>
        <a href="{{ route('admin.questions.index', ['status' => 'published']) }}" class="bg-white rounded-2xl border border-emerald-200 hover:border-emerald-300 p-4 shadow-2xs transition block">
            <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wide">Đang hiển thị</p>
            <p class="text-2xl font-black text-emerald-600 mt-1 tabular-nums">{{ $stats['published'] }}</p>
        </a>
        <a href="{{ route('admin.questions.index', ['pinned' => '1']) }}" class="bg-white rounded-2xl border border-blue-200 hover:border-blue-300 p-4 shadow-2xs transition block">
            <p class="text-xs font-semibold text-blue-700 uppercase tracking-wide">Đã ghim lên đầu</p>
            <p class="text-2xl font-black text-blue-600 mt-1 tabular-nums">{{ $stats['pinned'] }}</p>
        </a>
    </div>

    <!-- BỘ LỌC -->
    <form method="GET" action="{{ route('admin.questions.index') }}"
          class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-3">
            <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Tìm kiếm</label>
            <input type="text"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Câu hỏi, trả lời, SĐT, tên, SP..."
                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
        </div>

        <div class="md:col-span-2">
            <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Chủ đề</label>
            <select name="category" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white">
                <option value="">Tất cả chủ đề</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-2">
            <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Phản hồi</label>
            <select name="answered" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white">
                <option value="">Tất cả</option>
                <option value="no" @selected($answered === 'no')>Chưa trả lời</option>
                <option value="yes" @selected($answered === 'yes')>Đã trả lời</option>
            </select>
        </div>

        <div class="md:col-span-2">
            <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Trạng thái</label>
            <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white">
                <option value="">Tất cả</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-1">
            <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Ghim</label>
            <select name="pinned" class="w-full px-2 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white">
                <option value="">Tất cả</option>
                <option value="1" @selected($pinned === '1')>Đã ghim</option>
            </select>
        </div>

        <div class="md:col-span-2 flex items-center gap-2">
            <button type="submit" class="flex-1 px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer">
                Lọc
            </button>
            <a href="{{ route('admin.questions.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                Đặt lại
            </a>
        </div>
    </form>

    <!-- BẢNG DANH SÁCH -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-[11px] uppercase font-bold text-slate-500 tracking-wide">
                    <tr>
                        <th class="px-4 py-3 text-left w-56">Sản phẩm &amp; Người hỏi</th>
                        <th class="px-4 py-3 text-left">Câu hỏi &amp; Phản hồi CSKH</th>
                        <th class="px-4 py-3 text-left w-40">Trạng thái</th>
                        <th class="px-4 py-3 text-right w-52">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($questions as $q)
                        @php
                            $contactPhone = $q->guest_phone ?? $q->user?->phone;
                            $modalPayload = [
                                'id' => $q->id,
                                'product_name' => $q->product?->name ?? 'Sản phẩm',
                                'asker_name' => $q->askerDisplayName(),
                                'question' => $q->question,
                                'answer' => $q->answer ?? '',
                                'status' => $q->status,
                                'is_pinned' => $q->is_pinned,
                            ];
                        @endphp
                        <tr class="{{ $q->is_pinned ? 'bg-amber-50/30' : 'hover:bg-slate-50/70' }} transition">
                            <td class="px-4 py-4 align-top">
                                @if($q->product)
                                    <a href="{{ route('products.show', $q->product->slug) }}#questions-section"
                                       target="_blank"
                                       class="font-bold text-xs text-slate-900 hover:text-blue-600 line-clamp-2">
                                        {{ $q->product->name }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 mt-0.5">SKU: {{ $q->product->sku_master }}</div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Sản phẩm đã xóa</span>
                                @endif

                                <div class="mt-2 pt-2 border-t border-slate-100 space-y-0.5">
                                    <div class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
                                        <span>{{ $q->askerDisplayName() }}</span>
                                        @if($q->user_id === null)
                                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">Khách</span>
                                        @endif
                                    </div>
                                    @if($contactPhone)
                                        <div class="text-[11px] text-blue-700 font-medium flex items-center gap-1">
                                            <i class="fa-solid fa-phone text-[10px]"></i>
                                            <span>{{ $contactPhone }}</span>
                                        </div>
                                    @endif
                                    <div class="text-[11px] text-slate-400">{{ $q->created_at?->format('d/m/Y H:i') }}</div>
                                </div>
                            </td>

                            <td class="px-4 py-4 align-top space-y-2.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $categoryBadgeClasses[$q->category] ?? $categoryBadgeClasses['general'] }}">
                                        {{ $q->categoryLabel() }}
                                    </span>
                                    @if($q->is_pinned)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            <i class="fa-solid fa-thumbtack text-[10px]"></i>
                                            Đã ghim
                                        </span>
                                        @if($q->status !== 'published')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                Đang ẩn — chưa hiện trên web
                                            </span>
                                        @endif
                                    @endif
                                </div>

                                <p class="text-xs text-slate-800 leading-relaxed whitespace-pre-line">{{ $q->question }}</p>

                                @if($q->isAnswered())
                                    <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-100 space-y-1">
                                        <div class="flex items-center justify-between gap-2 text-[11px]">
                                            <span class="font-bold text-blue-700">
                                                <i class="fa-solid fa-headset mr-1"></i>
                                                {{ $q->answeredBy?->name ?? 'CSKH' }}
                                            </span>
                                            <span class="text-slate-400">{{ $q->answered_at?->format('d/m/Y H:i') }}</span>
                                        </div>
                                        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $q->answer }}</p>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-lg">
                                        <i class="fa-regular fa-clock"></i> Chưa có phản hồi
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-4 align-top space-y-2">
                                @if($q->status === 'published')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Đang hiển thị
                                    </span>
                                @elseif($q->status === 'hidden')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        Đã ẩn
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Chờ duyệt
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-4 align-top">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <button type="button"
                                            x-on:click="openAnswer({{ \Illuminate\Support\Js::from($modalPayload) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition cursor-pointer">
                                        <i class="fa-solid fa-reply text-[10px]"></i>
                                        <span>{{ $q->isAnswered() ? 'Sửa trả lời' : 'Trả lời' }}</span>
                                    </button>

                                    <form action="{{ route('admin.questions.toggle-pin', $q) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="{{ $q->is_pinned ? 'Bỏ ghim' : 'Ghim lên đầu' }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold border transition cursor-pointer
                                                       {{ $q->is_pinned ? 'bg-amber-100 text-amber-800 border-amber-300 hover:bg-amber-200' : 'bg-white text-slate-600 border-slate-200 hover:border-amber-300 hover:text-amber-700' }}">
                                            <i class="fa-solid fa-thumbtack text-[10px]"></i>
                                            <span>{{ $q->is_pinned ? 'Bỏ ghim' : 'Ghim' }}</span>
                                        </button>
                                    </form>

                                    @if($q->status !== 'published')
                                        <form action="{{ route('admin.questions.update-status', $q) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="published">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition cursor-pointer">
                                                Hiện
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.questions.update-status', $q) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="hidden">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 text-xs font-semibold transition cursor-pointer">
                                                Ẩn
                                            </button>
                                        </form>
                                    @endif

                                    <form action="{{ route('admin.questions.destroy', $q) }}" method="POST"
                                          data-confirm="Câu hỏi này sẽ bị xóa vĩnh viễn khỏi hệ thống."
                                          data-confirm-title="Xóa câu hỏi?"
                                          data-confirm-button="Xóa"
                                          data-confirm-variant="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition cursor-pointer">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-12 text-center text-sm text-slate-500">
                                Chưa có câu hỏi nào phù hợp với bộ lọc hiện tại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($questions->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $questions->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL TRẢ LỜI CSKH -->
    <div x-show="answerModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         @keydown.escape.window="answerModalOpen = false">
        <div @click.away="answerModalOpen = false"
             class="w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-black text-slate-900">Phản hồi câu hỏi khách hàng</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="currentQuestion?.product_name"></p>
                </div>
                <button type="button" @click="answerModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form :action="answerAction" method="POST" class="p-5 space-y-4">
                @csrf

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <p class="text-[11px] font-bold text-slate-500 uppercase mb-1">
                        Câu hỏi từ <span class="text-slate-700" x-text="currentQuestion?.asker_name"></span>
                    </p>
                    <p class="text-sm text-slate-800 whitespace-pre-line" x-text="currentQuestion?.question"></p>
                </div>

                <div>
                    <label for="modal-answer-textarea" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nội dung trả lời CSKH <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="modal-answer-textarea"
                              name="answer"
                              rows="4"
                              required
                              maxlength="2000"
                              x-model="answerText"
                              placeholder="Nhập câu trả lời rõ ràng, lịch sự cho khách hàng..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"></textarea>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="publish" value="1" x-model="answerPublish" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Hiển thị công khai ngay</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_pinned" value="0">
                        <input type="checkbox" name="is_pinned" value="1" x-model="answerPinned" class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                        <span>Ghim câu hỏi lên đầu trang sản phẩm</span>
                    </label>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button"
                            @click="answerModalOpen = false"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                        Hủy
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        Lưu phản hồi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
