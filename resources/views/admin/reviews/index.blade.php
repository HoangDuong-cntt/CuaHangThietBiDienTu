@extends('layouts.admin')

@section('title', 'Quản lý Đánh giá sản phẩm')

@section('content')
<div class="space-y-6" x-data="{
    replyModalOpen: false,
    currentReview: null,
    replyAction: '',
    replyText: '',
    lightboxOpen: false,
    lightboxImage: '',
    openReply(review) {
        this.currentReview = review;
        this.replyAction = '/admin/reviews/' + review.id + '/reply';
        this.replyText = review.admin_reply || '';
        this.replyModalOpen = true;
    },
    openLightbox(img) {
        this.lightboxImage = img;
        this.lightboxOpen = true;
    }
}">

    <!-- BREADCRUMB & HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition">Dashboard</a>
                <span>&bull;</span>
                <span class="text-slate-800">Đánh giá sản phẩm</span>
            </nav>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>Quản lý Đánh giá &amp; Phản hồi</span>
                <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                    {{ $stats['total'] }} đánh giá
                </span>
            </h1>
        </div>

        @if($stats['pending'] > 0)
            <form action="{{ route('admin.reviews.bulk-approve') }}" method="POST"
                  data-confirm="{{ $stats['pending'] }} đánh giá đang chờ sẽ được hiển thị công khai."
                  data-confirm-title="Duyệt tất cả đánh giá?"
                  data-confirm-button="Duyệt tất cả"
                  data-confirm-variant="primary">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    <i class="fa-solid fa-check-double"></i>
                    <span>Duyệt tất cả chờ duyệt ({{ $stats['pending'] }})</span>
                </button>
            </form>
        @endif
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('status'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="font-medium">{{ session('status') }}</span>
            </div>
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

    <!-- 4 THẺ KPI TỔNG QUAN -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Tổng đánh giá -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tổng Đánh Giá</p>
                <h3 class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total']) }}</h3>
                <p class="text-xs text-slate-400 mt-0.5">Tất cả sản phẩm</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-comments"></i>
            </div>
        </div>

        <!-- Chờ duyệt (Pending) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Chờ Kiểm Duyệt</p>
                <h3 class="text-2xl font-black text-amber-600 mt-1">{{ number_format($stats['pending']) }}</h3>
                <p class="text-xs text-slate-400 mt-0.5">Cần xử lý phê duyệt</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>

        <!-- Đã duyệt (Approved) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wider">Đã Phê Duyệt</p>
                <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($stats['approved']) }}</h3>
                <p class="text-xs text-slate-400 mt-0.5">Hiển thị công khai trên PDP</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <!-- Điểm trung bình -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Điểm Trung Bình</p>
                <div class="flex items-baseline gap-1 mt-1">
                    <h3 class="text-2xl font-black text-slate-900">{{ number_format($stats['average_rating'], 1) }}</h3>
                    <span class="text-xs font-bold text-slate-400">/ 5.0</span>
                </div>
                <x-star-rating :rating="$stats['average_rating']" size-class="text-xs mt-0.5" />
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-xl">
                <i class="fa-solid fa-star"></i>
            </div>
        </div>
    </div>

    <!-- THANH CÔNG CỤ TÌM KIẾM VÀ LỌC -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route('admin.reviews.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
            <!-- Tìm kiếm từ khóa -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Tìm kiếm</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Khách hàng, sản phẩm, nội dung..." class="w-full pl-8 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                </div>
            </div>

            <!-- Lọc trạng thái -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Trạng thái</label>
                <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Chờ duyệt (Pending)</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Đã duyệt (Approved)</option>
                    <option value="hidden" {{ $status === 'hidden' ? 'selected' : '' }}>Đã ẩn (Hidden)</option>
                </select>
            </div>

            <!-- Lọc theo số sao -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Số sao</label>
                <select name="rating" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                    <option value="">Tất cả các sao</option>
                    <option value="5" {{ $rating === '5' ? 'selected' : '' }}>5 sao (Rất hài lòng)</option>
                    <option value="4" {{ $rating === '4' ? 'selected' : '' }}>4 sao (Hài lòng)</option>
                    <option value="3" {{ $rating === '3' ? 'selected' : '' }}>3 sao (Bình thường)</option>
                    <option value="2" {{ $rating === '2' ? 'selected' : '' }}>2 sao (Tệ)</option>
                    <option value="1" {{ $rating === '1' ? 'selected' : '' }}>1 sao (Rất tệ)</option>
                </select>
            </div>

            <!-- Nút hành động -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-filter"></i>
                    <span>Áp dụng</span>
                </button>
                <a href="{{ route('admin.reviews.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center justify-center" title="Xóa bộ lọc">
                    <i class="fa-solid fa-rotate-right"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- BẢNG DANH SÁCH ĐÁNH GIÁ -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
                        <th class="py-3 px-4">Khách hàng</th>
                        <th class="py-3 px-4">Sản phẩm</th>
                        <th class="py-3 px-4">Đánh giá &amp; Nội dung</th>
                        <th class="py-3 px-4">Trạng thái</th>
                        <th class="py-3 px-4">Phản hồi Shop</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviews as $review)
                        <tr class="hover:bg-slate-50/70 transition">
                            <!-- Khách hàng -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    @if($review->user && $review->user->avatar)
                                        <img src="{{ $review->user->avatar }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs">
                                            {{ mb_substr($review->user->name ?? 'K', 0, 1, 'UTF-8') }}
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $review->user->name ?? 'Khách vãng lai' }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $review->user->email ?? 'N/A' }}</p>
                                        <span class="inline-flex items-center gap-1 text-[10px] text-emerald-600 font-semibold mt-0.5">
                                            <i class="fa-solid fa-certificate"></i> Verified Purchase
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- Sản phẩm -->
                            <td class="py-3.5 px-4 max-w-[200px]">
                                @if($review->product)
                                    <div class="flex items-center gap-2">
                                        @php
                                            $prodImg = $review->product->images->first()?->image_url ?? '/images/placeholder.svg';
                                        @endphp
                                        <img src="{{ $prodImg }}" class="w-8 h-8 rounded-lg object-cover border border-slate-200 shrink-0" onerror="this.src='/images/placeholder.svg'">
                                        <div class="truncate">
                                            <a href="{{ route('products.show', $review->product->slug) }}" target="_blank" class="font-bold text-slate-800 hover:text-blue-600 transition truncate block" title="{{ $review->product->name }}">
                                                {{ $review->product->name }}
                                            </a>
                                            <span class="text-[10px] text-slate-400">SKU: {{ $review->product->sku_master }}</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Sản phẩm đã xóa</span>
                                @endif
                            </td>

                            <!-- Nội dung đánh giá & ảnh -->
                            <td class="py-3.5 px-4 max-w-[280px]">
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <x-star-rating :rating="$review->rating" size-class="text-xs" />
                                        <span class="text-[11px] font-bold text-slate-600">{{ number_format($review->rating, 1) }}</span>
                                        <span class="text-[10px] text-slate-400">{{ $review->created_at->format('d/m/Y H:i') }}</span>
                                    </div>

                                    @if($review->comment)
                                        <p class="text-slate-700 text-xs line-clamp-2 leading-relaxed" title="{{ $review->comment }}">
                                            {{ $review->comment }}
                                        </p>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">(Không có nhận xét viết chữ)</span>
                                    @endif

                                    <!-- Ảnh review đính kèm -->
                                    @if($review->hasImages())
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            @foreach($review->images as $img)
                                                <img src="{{ $img }}" @click="openLightbox('{{ $img }}')" class="w-7 h-7 rounded-md object-cover border border-slate-200 cursor-pointer hover:opacity-80 transition" title="Bấm xem ảnh to">
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <!-- Trạng thái -->
                            <td class="py-3.5 px-4">
                                @if($review->status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Đã duyệt</span>
                                    </span>
                                @elseif($review->status === 'pending')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Chờ duyệt</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>Đã ẩn</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Phản hồi của Shop -->
                            <td class="py-3.5 px-4 max-w-[200px]">
                                @if($review->admin_reply)
                                    <div class="text-[11px] text-slate-700 bg-slate-50 p-2 rounded-lg border border-slate-100 line-clamp-2" title="{{ $review->admin_reply }}">
                                        <span class="font-bold text-indigo-700 block text-[10px]">Shop đã phản hồi:</span>
                                        {{ $review->admin_reply }}
                                    </div>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">Chưa phản hồi</span>
                                @endif
                            </td>

                            <!-- Thao tác -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <!-- Nút duyệt nhanh -->
                                    @if($review->status !== 'approved')
                                        <form action="{{ route('admin.reviews.update-status', $review->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 transition" title="Duyệt hiển thị">
                                                <i class="fa-solid fa-check text-sm"></i>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Nút ẩn -->
                                    @if($review->status !== 'hidden')
                                        <form action="{{ route('admin.reviews.update-status', $review->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="hidden">
                                            <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 transition" title="Ẩn đánh giá">
                                                <i class="fa-solid fa-eye-slash text-sm"></i>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Nút mở Modal phản hồi -->
                                    <button type="button" @click="openReply({{ json_encode($review) }})" class="p-1.5 rounded-lg text-indigo-600 hover:bg-indigo-50 transition" title="Trả lời phản hồi khách">
                                        <i class="fa-solid fa-reply text-sm"></i>
                                    </button>

                                    <!-- Nút xóa vĩnh viễn -->
                                    <form action="{{ route('admin.reviews.destroy', $review->id) }}" method="POST" class="inline"
                                          data-confirm="Đánh giá này sẽ bị xóa vĩnh viễn."
                                          data-confirm-title="Xóa đánh giá?"
                                          data-confirm-button="Xóa">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition" title="Xóa đánh giá">
                                            <i class="fa-regular fa-trash-can text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-regular fa-comments text-4xl mb-2 block text-slate-300"></i>
                                <span class="font-medium">Không tìm thấy đánh giá nào phù hợp với bộ lọc</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($reviews->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL TRẢ LỜI PHẢN HỒI CỦA SHOP (ALPINE.JS) -->
    <div x-show="replyModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 transform transition-all" @click.away="replyModalOpen = false">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fa-solid fa-reply"></i>
                    </span>
                    <h3 class="font-bold text-slate-900 text-base">Phản Hồi Đánh Giá Khách Hàng</h3>
                </div>
                <button type="button" @click="replyModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Tóm tắt review -->
            <div class="my-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800" x-text="currentReview?.user?.name || 'Khách hàng'"></span>
                    <span class="text-amber-500 font-bold" x-text="(currentReview?.rating || 5) + ' ★'"></span>
                </div>
                <p class="text-slate-600 italic" x-text="currentReview?.comment || '(Không có nhận xét viết chữ)'"></p>
            </div>

            <form :action="replyAction" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Nội dung phản hồi chính thức từ Cửa hàng <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="admin_reply" x-model="replyText" rows="4" maxlength="1000" required placeholder="Cảm ơn quý khách đã tin dùng sản phẩm của D&D. Chúng tôi rất hân hạnh được đồng hành cùng bạn..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 text-xs outline-none transition"></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Phản hồi sẽ được hiển thị công khai bên dưới đánh giá của khách hàng.</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="replyModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Hủy bỏ
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition">
                        Lưu phản hồi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- LIGHTBOX XEM ẢNH REVIEW TO (ALPINE.JS) -->
    <div x-show="lightboxOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4" @click="lightboxOpen = false">
        <div class="relative max-w-3xl max-h-[90vh]">
            <button type="button" @click="lightboxOpen = false" class="absolute -top-10 right-0 text-white hover:text-slate-300 text-2xl focus:outline-none">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <img :src="lightboxImage" alt="Ảnh đánh giá" class="max-w-full max-h-[85vh] rounded-2xl object-contain shadow-2xl">
        </div>
    </div>

</div>
@endsection
