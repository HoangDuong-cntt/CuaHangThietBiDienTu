@props(['product', 'productQuestions' => collect()])

@php
    $categories = \App\Models\ProductQuestion::CATEGORY_LABELS;
    $questionsCount = $productQuestions->count();
    $answeredCount = $productQuestions->filter(fn ($q) => $q->isAnswered())->count();
    $pinnedCount = $productQuestions->filter(fn ($q) => $q->isPinned())->count();

    $selectedOldCategory = old('category', \App\Models\ProductQuestion::CATEGORY_SPECS);
    if (! array_key_exists($selectedOldCategory, $categories)) {
        $selectedOldCategory = \App\Models\ProductQuestion::CATEGORY_GENERAL;
    }

    $hasQuestionErrors = $errors->hasAny(['category', 'question', 'guest_name', 'guest_phone']);

    $categoryBadgeClasses = [
        'specs' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'stock_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'installment' => 'bg-amber-50 text-amber-700 border-amber-200',
        'warranty' => 'bg-sky-50 text-sky-700 border-sky-200',
        'general' => 'bg-slate-100 text-slate-700 border-slate-200',
    ];

    $serializedQuestions = $productQuestions->map(function ($q) use ($categoryBadgeClasses) {
        return [
            'id' => (int) $q->id,
            'category' => (string) $q->category,
            'category_label' => $q->categoryLabel(),
            'badge_class' => $categoryBadgeClasses[$q->category] ?? $categoryBadgeClasses['general'],
            'question' => (string) $q->question,
            'answer' => $q->answer ? (string) $q->answer : '',
            'is_answered' => $q->isAnswered(),
            'is_pinned' => $q->isPinned(),
            'asker_name' => $q->askerDisplayName(),
            'is_guest' => $q->user_id === null,
            'created_human' => $q->created_at?->diffForHumans() ?? '',
            'responder_name' => $q->answeredBy?->name ?? 'CSKH D&D',
            'answered_human' => $q->answered_at?->diffForHumans() ?? '',
            'search_blob' => mb_strtolower(
                ($q->question.' '.($q->answer ?? '').' '.$q->askerDisplayName().' '.$q->categoryLabel()),
                'UTF-8'
            ),
        ];
    })->values();

    $quickTemplates = \App\Support\ProductQuestionTemplates::forProduct($product);
@endphp

<section id="questions-section"
         class="mt-12 pt-8 border-t border-slate-200"
         x-init="@if($hasQuestionErrors) $nextTick(() => scrollToForm()) @endif"
         x-data="{
             activeCategory: 'all',
             searchQuery: '',
             formCategory: @js($selectedOldCategory),
             questionText: @js(old('question', '')),
             items: @js($serializedQuestions),
             get filteredItems() {
                 const keyword = this.searchQuery.trim().toLowerCase();
                 return this.items.filter((item) => {
                     const matchCat = this.activeCategory === 'all' || item.category === this.activeCategory;
                     const matchSearch = keyword === '' || item.search_blob.includes(keyword);
                     return matchCat && matchSearch;
                 });
             },
             applyTemplate(cat, text) {
                 this.formCategory = cat;
                 this.questionText = text;
                 const el = document.getElementById('question-textarea');
                 if (el) {
                     el.focus();
                 }
             },
             scrollToForm() {
                 const card = document.getElementById('question-form-card');
                 if (card) {
                     card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                 }
                 setTimeout(() => {
                     const el = document.getElementById('question-textarea');
                     if (el) el.focus();
                 }, 350);
             }
         }">

    <!-- TIÊU ĐỀ KHU VỰC HỎI & ĐÁP -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight flex flex-wrap items-center gap-2">
                <span>Hỏi &amp; đáp về sản phẩm</span>
                <span class="text-sm font-semibold text-blue-700 bg-blue-50 border border-blue-100 px-2.5 py-0.5 rounded-full">
                    {{ $questionsCount }} câu hỏi
                </span>
                @if($pinnedCount > 0)
                    <span class="text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-0.5 rounded-full">
                        <i class="fa-solid fa-thumbtack mr-1"></i>{{ $pinnedCount }} đã ghim
                    </span>
                @endif
            </h2>
            <p class="text-sm text-slate-500 mt-1">
                Thắc mắc về cấu hình, còn màu, trả góp hoặc bảo hành — CSKH sẽ hỗ trợ bạn nhanh chóng.
                @if($answeredCount > 0)
                    <span class="text-slate-600 font-medium">({{ $answeredCount }}/{{ $questionsCount }} đã có phản hồi)</span>
                @endif
            </p>
        </div>

        <button type="button"
                @click="scrollToForm()"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-sm transition-all hover:shadow-md cursor-pointer">
            <i class="fa-regular fa-comment-dots"></i>
            <span>Đặt câu hỏi ngay</span>
        </button>
    </div>

    <!-- THÔNG BÁO THÀNH CÔNG / LỖI -->
    @if(session('question_success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
            <span class="font-medium">{{ session('question_success') }}</span>
        </div>
    @endif

    @if($hasQuestionErrors)
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <p class="font-bold mb-1">Không thể gửi câu hỏi, vui lòng kiểm tra lại:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach(['guest_name', 'guest_phone', 'category', 'question'] as $field)
                    @error($field)
                        <li>{{ $message }}</li>
                    @enderror
                @endforeach
            </ul>
        </div>
    @endif

    <!-- FORM ĐẶT CÂU HỎI -->
    <div id="question-form-card" class="bg-slate-50 rounded-2xl p-5 md:p-6 border border-slate-200 mb-8">
        <form action="{{ route('products.questions.store', $product) }}" method="POST" class="space-y-4">
            @csrf
            <x-honeypot />

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <label class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-circle-question text-blue-600"></i>
                    <span>Gửi câu hỏi cho CSKH</span>
                </label>
                @auth
                    <span class="text-xs text-slate-500">
                        Đang hỏi với tên: <strong class="text-slate-700">{{ auth()->user()->name }}</strong>
                    </span>
                @else
                    <span class="text-xs text-slate-500">
                        Số điện thoại chỉ hiển thị nội bộ để CSKH hỗ trợ, <strong class="text-slate-700">không công khai</strong>.
                    </span>
                @endauth
            </div>

            <!-- Chọn chủ đề -->
            <div class="flex flex-wrap gap-2">
                @foreach($categories as $key => $label)
                    <label class="cursor-pointer">
                        <input type="radio"
                               name="category"
                               value="{{ $key }}"
                               x-model="formCategory"
                               class="sr-only peer">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition
                                     bg-white text-slate-600 border-slate-200 hover:border-blue-300 hover:text-blue-700
                                     peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 peer-checked:shadow-xs">
                            {{ $label }}
                        </span>
                    </label>
                @endforeach
            </div>

            <!-- Thông tin khách vãng lai -->
            @guest
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="question-guest-name" class="block text-xs font-semibold text-slate-700 mb-1">
                            Họ và tên <span class="text-rose-500">*</span>
                        </label>
                        <input id="question-guest-name"
                               type="text"
                               name="guest_name"
                               value="{{ old('guest_name') }}"
                               required
                               maxlength="100"
                               placeholder="Ví dụ: Nguyễn Minh Anh"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="question-guest-phone" class="block text-xs font-semibold text-slate-700 mb-1">
                            Số điện thoại <span class="text-rose-500">*</span>
                        </label>
                        <input id="question-guest-phone"
                               type="tel"
                               name="guest_phone"
                               value="{{ old('guest_phone') }}"
                               required
                               maxlength="20"
                               placeholder="Ví dụ: 0912345678"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    </div>
                </div>
            @endguest

            <!-- Ô nhập câu hỏi -->
            <div>
                <textarea id="question-textarea"
                          name="question"
                          rows="3"
                          required
                          minlength="10"
                          maxlength="1000"
                          x-model="questionText"
                          placeholder="Mời bạn đặt câu hỏi về cấu hình, còn màu, trả góp hoặc bảo hành (tối thiểu 10 ký tự)..."
                          class="w-full px-4 py-3 rounded-xl bg-white border border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 resize-y"></textarea>

                <div class="mt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] font-medium text-slate-500 mr-1">Gợi ý nhanh:</span>
                        @foreach($quickTemplates as $tpl)
                            <button type="button"
                                    x-on:click="applyTemplate({{ \Illuminate\Support\Js::from($tpl['category']) }}, {{ \Illuminate\Support\Js::from($tpl['text']) }})"
                                    title="{{ $tpl['text'] }}"
                                    class="text-[11px] px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:border-blue-300 hover:text-blue-700 transition cursor-pointer">
                                {{ $tpl['label'] }}
                            </button>
                        @endforeach
                    </div>
                    <span class="text-[11px] text-slate-400 tabular-nums shrink-0" x-text="questionText.length + '/1000'"></span>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-blue-600 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                    <span>Gửi câu hỏi</span>
                </button>
            </div>
        </form>
    </div>

    <!-- THANH LỌC & TÌM KIẾM -->
    @if($questionsCount > 0)
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-5">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="activeCategory = 'all'"
                        :class="activeCategory === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300'"
                        class="px-3 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer">
                    Tất cả ({{ $questionsCount }})
                </button>
                @foreach($categories as $key => $label)
                    @php
                        $catCount = $productQuestions->where('category', $key)->count();
                    @endphp
                    @if($catCount > 0)
                        <button type="button"
                                @click="activeCategory = '{{ $key }}'"
                                :class="activeCategory === '{{ $key }}' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:border-blue-300 hover:text-blue-700'"
                                class="px-3 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer">
                            {{ $label }} ({{ $catCount }})
                        </button>
                    @endif
                @endforeach
            </div>

            <div class="relative w-full lg:w-72">
                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text"
                       x-model="searchQuery"
                       placeholder="Tìm câu hỏi, trả góp, còn màu..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
            </div>
        </div>
    @endif

    <!-- DANH SÁCH CÂU HỎI & PHẢN HỒI CSKH -->
    <div class="space-y-4">
        <template x-for="item in filteredItems" :key="item.id">
            <article class="rounded-2xl border p-5 transition"
                     :class="item.is_pinned ? 'bg-amber-50/40 border-amber-200 shadow-xs' : 'bg-white border-slate-200 hover:border-slate-300'">
                <!-- Dòng đầu: người hỏi, badge, thời gian -->
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold"
                             :class="item.is_pinned ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600'">
                            <span x-text="item.asker_name.charAt(0).toUpperCase()"></span>
                        </div>
                        <span class="text-sm font-bold text-slate-900" x-text="item.asker_name"></span>

                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border"
                              :class="item.badge_class"
                              x-text="item.category_label"></span>

                        <span x-show="item.is_pinned"
                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            <i class="fa-solid fa-thumbtack text-[10px]"></i>
                            Đã ghim
                        </span>
                    </div>

                    <span class="text-xs text-slate-400" x-text="item.created_human"></span>
                </div>

                <!-- Nội dung câu hỏi -->
                <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line" x-text="item.question"></p>

                <!-- Phản hồi CSKH -->
                <template x-if="item.is_answered">
                    <div class="mt-4 ml-3 sm:ml-6 pl-4 border-l-2 border-blue-500 bg-blue-50/50 rounded-r-xl p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-blue-700 flex items-center gap-1">
                                    <i class="fa-solid fa-headset"></i>
                                    <span x-text="item.responder_name"></span>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded bg-blue-600 text-white">
                                    CSKH
                                </span>
                            </div>
                            <span class="text-[11px] text-slate-500" x-text="item.answered_human"></span>
                        </div>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line" x-text="item.answer"></p>
                    </div>
                </template>

                <template x-if="!item.is_answered">
                    <div class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">
                        <i class="fa-regular fa-clock"></i>
                        <span>Đang chờ CSKH phản hồi</span>
                    </div>
                </template>
            </article>
        </template>

        <!-- Trạng thái rỗng -->
        <div x-show="filteredItems.length === 0"
             x-cloak
             class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-8 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 mb-3">
                <i class="fa-regular fa-comments text-xl"></i>
            </div>
            @if($questionsCount === 0)
                <p class="text-sm font-bold text-slate-800">Chưa có câu hỏi nào cho sản phẩm này</p>
                <p class="text-xs text-slate-500 mt-1">Hãy là người đầu tiên đặt câu hỏi về cấu hình, màu sắc hoặc trả góp!</p>
            @else
                <p class="text-sm font-bold text-slate-800">Không tìm thấy câu hỏi phù hợp</p>
                <p class="text-xs text-slate-500 mt-1">Thử chọn chủ đề khác hoặc xóa từ khóa tìm kiếm.</p>
                <button type="button"
                        @click="activeCategory = 'all'; searchQuery = ''"
                        class="mt-3 px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-blue-600 hover:bg-blue-50 transition cursor-pointer">
                    Xóa bộ lọc
                </button>
            @endif
        </div>
    </div>
</section>
