@props(['product'])

@php
    $ratingDist = $product->getRatingDistribution();
    $reviews = $product->approvedReviews()->with('user')->latest()->get();

    // Kiểm tra điều kiện đánh giá (Verified Purchase)
    $eligibleOrderItem = null;
    $hasReviewedAll = false;
    $hasCompletedOrders = false;

    if (auth()->check()) {
        $userCompletedOrderItems = \App\Models\OrderItem::query()
            ->whereHas('order', function ($q) {
                $q->where('user_id', auth()->id())
                  ->whereIn('status', ['completed', 'delivered']);
            })
            ->whereHas('variant', function ($q) use ($product) {
                $q->where('product_id', $product->id);
            })
            ->with(['review', 'order'])
            ->get();

        if ($userCompletedOrderItems->isNotEmpty()) {
            $hasCompletedOrders = true;
            $unreviewed = $userCompletedOrderItems->first(fn ($item) => is_null($item->review));
            if ($unreviewed) {
                $eligibleOrderItem = $unreviewed;
            } else {
                $hasReviewedAll = true;
            }
        }
    }
@endphp

<section id="reviews-section" class="mt-12 pt-8 border-t border-slate-200">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>Đánh giá từ khách hàng</span>
                <span class="text-sm font-semibold text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-full">
                    {{ $ratingDist['total'] }} đánh giá
                </span>
            </h2>
            <p class="text-sm text-slate-500 mt-1">
                Nhận xét thực tế từ những khách hàng đã sở hữu và sử dụng sản phẩm
            </p>
        </div>

        @if(auth()->check() && $eligibleOrderItem)
            <a href="#review-form-card" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-sm transition-all hover:shadow-md">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>Viết đánh giá ngay</span>
            </a>
        @endif
    </div>

    <!-- KHỐI TỔNG QUAN XẾP HẠNG & PHÂN BỔ SAO -->
    <div class="bg-slate-50 rounded-2xl p-6 md:p-8 border border-slate-200 mb-8 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
        <!-- Điểm trung bình -->
        <div class="md:col-span-4 text-center md:text-left flex flex-col items-center md:items-start justify-center border-b md:border-b-0 md:border-r border-slate-200 pb-6 md:pb-0 md:pr-8">
            <div class="flex items-baseline gap-2">
                <span class="text-5xl font-black tracking-tight {{ $ratingDist['total'] > 0 ? 'text-slate-900' : 'text-slate-400' }}">{{ number_format($ratingDist['average'], 1) }}</span>
                <span class="text-slate-400 font-bold text-lg">/ 5.0</span>
            </div>

            <div class="my-2">
                <x-star-rating :rating="$ratingDist['total'] > 0 ? $ratingDist['average'] : 0" size-class="text-lg gap-1" />
            </div>
            <p class="text-xs font-medium text-slate-500">
                @if($ratingDist['total'] > 0)
                    Dựa trên {{ $ratingDist['total'] }} lượt đánh giá đã xác thực
                @else
                    Chưa có đánh giá nào cho sản phẩm này
                @endif
            </p>
        </div>

        <!-- Thanh phân bổ phần trăm sao -->
        <div class="md:col-span-8 space-y-2.5">
            @for($star = 5; $star >= 1; $star--)
                @php
                    $count = $ratingDist['counts'][$star] ?? 0;
                    $percent = $ratingDist['percentages'][$star] ?? 0;
                @endphp
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-10 font-bold text-slate-700 flex items-center gap-1 justify-end">
                        <span>{{ $star }}</span>
                        <i class="fa-solid fa-star text-amber-400 text-[10px]"></i>
                    </span>
                    <div class="flex-1 h-2.5 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-400 rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                    </div>
                    <span class="w-12 text-slate-500 font-medium text-right">{{ $percent }}%</span>
                    <span class="w-12 text-slate-400 text-right">({{ $count }})</span>
                </div>
            @endfor
        </div>
    </div>

    <!-- KHỐI FORM VIẾT ĐÁNH GIÁ (NẾU ĐỦ ĐIỀU KIỆN VERIFIED PURCHASE) -->
    @if(auth()->check() && $eligibleOrderItem)
        <div id="review-form-card" class="bg-white rounded-2xl border-2 border-blue-500/30 p-6 md:p-8 shadow-sm mb-10">
            <div class="flex items-center gap-2 mb-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100 text-blue-600">
                    <i class="fa-solid fa-award"></i>
                </span>
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Đánh giá sản phẩm đã mua</h3>
                    <p class="text-xs text-slate-500">Mã đơn: <span class="font-semibold text-slate-700">{{ $eligibleOrderItem->order->order_code }}</span></p>
                </div>
            </div>

            @if(session('success'))
                <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('reviews.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5" id="reviewForm">
                @csrf
                <x-honeypot suffix="review" />
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="order_item_id" value="{{ $eligibleOrderItem->id }}">
                <input type="hidden" name="rating" id="selectedRating" value="5">

                <!-- Chọn số sao tương tác -->
                <div>
                    <label class="block text-sm font-bold text-slate-800 mb-1">
                        Mức độ hài lòng của bạn <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-1 cursor-pointer select-none" id="starPicker">
                            @for($s = 1; $s <= 5; $s++)
                                <button type="button" class="star-btn p-1 text-2xl text-amber-400 hover:scale-110 transition-transform focus:outline-none" data-value="{{ $s }}">
                                    <i class="fa-solid fa-star"></i>
                                </button>
                            @endfor
                        </div>
                        <span id="starRatingLabel" class="text-sm font-semibold text-amber-600">Tuyệt vời (5/5 sao)</span>
                    </div>
                </div>

                <!-- Viết nhận xét -->
                <div>
                    <label for="reviewComment" class="block text-sm font-bold text-slate-800 mb-1">
                        Nhận xét chi tiết
                    </label>
                    <textarea 
                        id="reviewComment" 
                        name="comment" 
                        rows="3" 
                        maxlength="1000" 
                        placeholder="Hãy chia sẻ trải nghiệm của bạn về hiệu năng, thiết kế, đóng gói và dịch vụ giao hàng..." 
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-sm outline-none transition"
                    >{{ old('comment') }}</textarea>
                    <div class="flex justify-between items-center text-xs text-slate-400 mt-1">
                        <span>Lưu ý: Đánh giá chứa từ ngữ phản cảm sẽ bị hệ thống từ chối.</span>
                        <span id="charCount">0/1000</span>
                    </div>
                </div>

                <!-- Tải ảnh feedback thực tế -->
                <div>
                    <label class="block text-sm font-bold text-slate-800 mb-1">
                        Thêm hình ảnh thực tế (Tối đa 5 ảnh, định dạng JPEG, PNG, WEBP &bull; Tối đa 2MB/ảnh)
                    </label>
                    <div class="flex flex-wrap items-center gap-3 mt-2">
                        <label class="cursor-pointer flex flex-col items-center justify-center w-24 h-24 rounded-xl border-2 border-dashed border-slate-300 hover:border-blue-500 hover:bg-blue-50/50 text-slate-400 hover:text-blue-600 transition">
                            <i class="fa-solid fa-camera text-xl mb-1"></i>
                            <span class="text-[11px] font-semibold">Tải ảnh lên</span>
                            <input type="file" name="images[]" id="reviewImagesInput" multiple accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden">
                        </label>
                        <div id="imagePreviewContainer" class="flex flex-wrap gap-3"></div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-sm transition hover:shadow-md flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Gửi đánh giá</span>
                    </button>
                </div>
            </form>
        </div>
    @elseif(auth()->check() && $hasReviewedAll)
        <div class="bg-emerald-50 rounded-2xl border border-emerald-200 p-5 mb-8 flex items-center gap-3 text-emerald-800 text-sm">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 text-lg">
                <i class="fa-solid fa-check"></i>
            </span>
            <div>
                <p class="font-bold">Bạn đã hoàn tất đánh giá cho sản phẩm này!</p>
                <p class="text-xs text-emerald-700">Cảm ơn bạn đã đóng góp phản hồi quý báu giúp cộng đồng mua sắm tự tin hơn.</p>
            </div>
        </div>
    @elseif(!auth()->check())
        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-5 mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600 text-base">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
                <div>
                    <h4 class="font-bold text-slate-800 text-sm">Chính sách Đánh giá Đã xác thực (Verified Purchase)</h4>
                    <p class="text-xs text-slate-500">Chỉ khách hàng đã đăng nhập và mua sản phẩm thành công mới có thể gửi nhận xét.</p>
                </div>
            </div>
            <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-300 hover:border-slate-400 text-slate-700 text-xs font-bold transition shrink-0 shadow-2xs">
                <span>Đăng nhập để đánh giá</span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    @endif

    <!-- BỘ LỌC ĐÁNH GIÁ THEO SAO VÀ ẢNH -->
    <div class="flex flex-wrap items-center gap-2 mb-6" id="reviewFilterTabs">
        <button type="button" class="filter-tab active px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-900 text-white shadow-2xs transition" data-filter="all">
            Tất cả ({{ $ratingDist['total'] }})
        </button>
        @for($s = 5; $s >= 1; $s--)
            @php $count = $ratingDist['counts'][$s] ?? 0; @endphp
            <button type="button" class="filter-tab px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition" data-filter="{{ $s }}">
                {{ $s }} sao ({{ $count }})
            </button>
        @endfor
        <button type="button" class="filter-tab px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition" data-filter="has_images">
            <i class="fa-solid fa-image text-slate-400 mr-1"></i> Có hình ảnh
        </button>
    </div>

    <!-- DANH SÁCH REVIEW KHÁCH HÀNG -->
    <div class="space-y-6" id="reviewsList">
        @forelse($reviews as $review)
            <div class="review-item bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs transition hover:border-slate-300"
                 data-rating="{{ $review->rating }}"
                 data-has-images="{{ $review->hasImages() ? '1' : '0' }}">
                <div class="flex items-start justify-between gap-4">
                    <!-- Thông tin người đánh giá -->
                    <div class="flex items-center gap-3">
                        @if($review->user && $review->user->avatar)
                            <img src="{{ $review->user->avatar }}" alt="{{ $review->user->name }}" class="w-10 h-10 rounded-full object-cover border border-slate-200">
                        @else
                            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold flex items-center justify-center text-sm shadow-2xs">
                                {{ mb_substr($review->user->name ?? 'K', 0, 1, 'UTF-8') }}
                            </div>
                        @endif
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="font-bold text-slate-900 text-sm">{{ $review->user->name ?? 'Khách hàng' }}</h4>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check text-emerald-500 text-[10px]"></i>
                                    <span>Đã mua hàng</span>
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $review->created_at->format('d/m/Y H:i') }}
                            </p>
                        </div>
                    </div>

                    <!-- Sao đánh giá -->
                    <div class="flex items-center gap-1.5">
                        <x-star-rating :rating="$review->rating" size-class="text-sm" />
                        <span class="text-xs font-bold text-slate-600">{{ number_format($review->rating, 1) }}</span>
                    </div>
                </div>

                <!-- Bình luận -->
                @if($review->comment)
                    <p class="text-sm text-slate-700 mt-4 leading-relaxed whitespace-pre-line">
                        {{ $review->comment }}
                    </p>
                @endif

                <!-- Ảnh feedback -->
                @if($review->hasImages())
                    <div class="flex flex-wrap gap-2.5 mt-4">
                        @foreach($review->images as $img)
                            <img src="{{ $img }}" alt="Ảnh đánh giá" class="review-image-thumbnail w-16 h-16 sm:w-20 sm:h-20 rounded-xl object-cover border border-slate-200 cursor-pointer hover:opacity-90 hover:scale-105 transition">
                        @endforeach
                    </div>
                @endif

                <!-- Phản hồi từ Cửa hàng -->
                @if($review->admin_reply)
                    <div class="mt-4 p-4 rounded-xl bg-slate-50 border-l-4 border-indigo-600 text-xs">
                        <div class="flex items-center gap-2 font-bold text-indigo-900 mb-1">
                            <i class="fa-solid fa-reply-all text-indigo-600"></i>
                            <span>Phản hồi từ Cửa hàng D&D</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed">{{ $review->admin_reply }}</p>
                    </div>
                @endif
            </div>
        @empty
            <div class="text-center py-12 bg-slate-50 rounded-2xl border border-dashed border-slate-300">
                <i class="fa-regular fa-comment-dots text-4xl text-slate-300 mb-3"></i>
                <h4 class="font-bold text-slate-700 text-sm">Chưa có đánh giá nào cho sản phẩm này</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">Hãy là người đầu tiên mua sắm và chia sẻ cảm nhận chân thực về chất lượng sản phẩm!</p>
            </div>
        @endforelse
    </div>
</section>

<!-- MODAL LIGHTBOX XEM ẢNH TO -->
<div id="imageLightboxModal" class="fixed inset-0 z-50 hidden bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="relative max-w-3xl max-h-[90vh]">
        <button type="button" id="closeLightboxBtn" class="absolute -top-10 right-0 text-white hover:text-slate-300 text-2xl focus:outline-none">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <img id="lightboxImage" src="" alt="Ảnh phóng to" class="max-w-full max-h-[85vh] rounded-2xl object-contain shadow-2xl">
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Logic chọn số sao đánh giá (hỗ trợ bước 0.5 sao từ 1.0 đến 5.0)
    const starPicker = document.getElementById('starPicker');
    const selectedRatingInput = document.getElementById('selectedRating');
    const starRatingLabel = document.getElementById('starRatingLabel');
    const ratingLabels = {
        1: 'Rất tệ (1.0/5 sao)',
        1.5: 'Rất tệ (1.5/5 sao)',
        2: 'Tệ (2.0/5 sao)',
        2.5: 'Chưa hài lòng (2.5/5 sao)',
        3: 'Bình thường (3.0/5 sao)',
        3.5: 'Khá ổn (3.5/5 sao)',
        4: 'Hài lòng (4.0/5 sao)',
        4.5: 'Rất hài lòng (4.5/5 sao)',
        5: 'Tuyệt vời (5.0/5 sao)'
    };

    if (starPicker) {
        const starBtns = starPicker.querySelectorAll('.star-btn');

        function resolveHalfOrFullValue(btn, event) {
            const baseVal = parseInt(btn.dataset.value, 10);
            const rect = btn.getBoundingClientRect();
            const isLeftHalf = (event.clientX - rect.left) < (rect.width / 2);
            const rawVal = isLeftHalf ? baseVal - 0.5 : baseVal;
            return Math.max(1, rawVal);
        }

        function updateStars(val) {
            starBtns.forEach(btn => {
                const btnVal = parseInt(btn.dataset.value, 10);
                const icon = btn.querySelector('i');
                if (!icon) return;

                if (val >= btnVal) {
                    icon.className = 'fa-solid fa-star text-amber-400';
                } else if (val >= btnVal - 0.5) {
                    icon.className = 'fa-solid fa-star-half-stroke text-amber-400';
                } else {
                    icon.className = 'fa-regular fa-star text-slate-300';
                }
            });
            if (starRatingLabel) {
                starRatingLabel.textContent = ratingLabels[val] || `${val}/5 sao`;
            }
        }

        starBtns.forEach(btn => {
            btn.addEventListener('click', function (e) {
                const val = resolveHalfOrFullValue(this, e);
                selectedRatingInput.value = val;
                updateStars(val);
            });

            btn.addEventListener('mousemove', function (e) {
                const val = resolveHalfOrFullValue(this, e);
                updateStars(val);
            });
        });

        starPicker.addEventListener('mouseleave', function () {
            const currentVal = parseFloat(selectedRatingInput.value) || 5;
            updateStars(currentVal);
        });
    }

    // 2. Đếm ký tự nhận xét
    const reviewComment = document.getElementById('reviewComment');
    const charCount = document.getElementById('charCount');
    if (reviewComment && charCount) {
        reviewComment.addEventListener('input', function () {
            charCount.textContent = `${this.value.length}/1000`;
        });
    }

    // 3. Xem trước ảnh tải lên (Client preview)
    const reviewImagesInput = document.getElementById('reviewImagesInput');
    const imagePreviewContainer = document.getElementById('imagePreviewContainer');
    if (reviewImagesInput && imagePreviewContainer) {
        reviewImagesInput.addEventListener('change', function () {
            imagePreviewContainer.innerHTML = '';
            const files = Array.from(this.files).slice(0, 5); // Tối đa 5 ảnh

            files.forEach((file, index) => {
                if (!file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = function (e) {
                    const wrap = document.createElement('div');
                    wrap.className = 'relative w-24 h-24 rounded-xl overflow-hidden border border-slate-200 shadow-2xs group';
                    wrap.innerHTML = `
                        <img src="${e.target.result}" class="w-full h-full object-cover">
                        <span class="absolute top-1 right-1 bg-slate-900/70 text-white rounded-full w-5 h-5 flex items-center justify-center text-[10px] cursor-pointer hover:bg-rose-600 transition" onclick="removePreviewImage(${index})">
                            <i class="fa-solid fa-xmark"></i>
                        </span>
                    `;
                    imagePreviewContainer.appendChild(wrap);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    // 4. Lọc review theo sao hoặc có ảnh
    const filterTabs = document.querySelectorAll('#reviewFilterTabs .filter-tab');
    const reviewItems = document.querySelectorAll('#reviewsList .review-item');

    filterTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            filterTabs.forEach(t => {
                t.classList.remove('active', 'bg-slate-900', 'text-white');
                t.classList.add('bg-slate-100', 'text-slate-700');
            });
            this.classList.add('active', 'bg-slate-900', 'text-white');
            this.classList.remove('bg-slate-100', 'text-slate-700');

            const filter = this.dataset.filter;
            reviewItems.forEach(item => {
                const itemRatingBucket = Math.floor(parseFloat(item.dataset.rating) || 0);
                const itemHasImages = item.dataset.hasImages === '1';

                if (filter === 'all') {
                    item.style.display = '';
                } else if (filter === 'has_images') {
                    item.style.display = itemHasImages ? '' : 'none';
                } else if (parseInt(filter, 10) === itemRatingBucket) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });

    // 5. Lightbox Modal xem ảnh to
    const lightboxModal = document.getElementById('imageLightboxModal');
    const lightboxImage = document.getElementById('lightboxImage');
    const closeLightboxBtn = document.getElementById('closeLightboxBtn');

    document.querySelectorAll('.review-image-thumbnail').forEach(img => {
        img.addEventListener('click', function () {
            if (lightboxModal && lightboxImage) {
                lightboxImage.src = this.src;
                lightboxModal.classList.remove('hidden');
            }
        });
    });

    if (closeLightboxBtn && lightboxModal) {
        closeLightboxBtn.addEventListener('click', function () {
            lightboxModal.classList.add('hidden');
        });
        lightboxModal.addEventListener('click', function (e) {
            if (e.target === lightboxModal) {
                lightboxModal.classList.add('hidden');
            }
        });
    }

    // 6. Chống bấm đúp (Double-Submit Guard) khi gửi đánh giá
    const reviewForm = document.getElementById('reviewForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            if (reviewForm.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            reviewForm.dataset.submitting = '1';
            const submitBtn = reviewForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang gửi đánh giá...</span>';
            }
        });
    }
});
</script>
