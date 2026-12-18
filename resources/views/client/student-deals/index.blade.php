@extends('layouts.client')

@section('title', 'Đặc Quyền Ưu Đãi Học Sinh – Sinh Viên D&D Edu & Back To School | D&D Store')

@push('styles')
<style>
    html {
        scroll-behavior: smooth;
    }

    .edu-grid-bg {
        background-size: 24px 24px;
        background-image:
            linear-gradient(to right, rgb(37 99 235 / 6%) 1px, transparent 1px),
            linear-gradient(to bottom, rgb(37 99 235 / 6%) 1px, transparent 1px);
    }

    .edu-grid-indigo {
        background-size: 24px 24px;
        background-image:
            linear-gradient(to right, rgb(79 70 229 / 6%) 1px, transparent 1px),
            linear-gradient(to bottom, rgb(79 70 229 / 6%) 1px, transparent 1px);
    }

    .edu-grid-emerald {
        background-size: 24px 24px;
        background-image:
            linear-gradient(to right, rgb(5 150 105 / 6%) 1px, transparent 1px),
            linear-gradient(to bottom, rgb(5 150 105 / 6%) 1px, transparent 1px);
    }

    .edu-grid-slate {
        background-size: 24px 24px;
        background-image:
            linear-gradient(to right, rgb(15 23 42 / 5%) 1px, transparent 1px),
            linear-gradient(to bottom, rgb(15 23 42 / 5%) 1px, transparent 1px);
    }
</style>
@endpush

@section('content')
@php
    $themeMap = [
        'blue' => [
            'wrapper' => 'bg-blue-50/55 border-blue-200/90 edu-grid-bg',
            'banner_bg' => 'from-slate-950 via-blue-950 to-blue-900 border-blue-800/70',
            'badge' => 'bg-blue-600 text-white',
            'pill_active' => 'bg-blue-600 text-white border-blue-600 shadow-xs',
            'pill_idle' => 'bg-white text-slate-700 border-slate-200 hover:border-blue-300 hover:text-blue-600',
            'perk_bar' => 'bg-blue-600/10 border-blue-200 text-blue-900',
            'perk_icon' => 'text-blue-600',
            'student_box' => 'bg-blue-50 border-blue-200/80 text-blue-900',
            'student_price' => 'text-blue-700',
            'more_btn' => 'text-blue-700 border-blue-200 hover:bg-blue-600 hover:text-white hover:border-blue-600',
        ],
        'indigo' => [
            'wrapper' => 'bg-indigo-50/55 border-indigo-200/90 edu-grid-indigo',
            'banner_bg' => 'from-slate-950 via-indigo-950 to-violet-900 border-indigo-800/70',
            'badge' => 'bg-indigo-600 text-white',
            'pill_active' => 'bg-indigo-600 text-white border-indigo-600 shadow-xs',
            'pill_idle' => 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:text-indigo-600',
            'perk_bar' => 'bg-indigo-600/10 border-indigo-200 text-indigo-900',
            'perk_icon' => 'text-indigo-600',
            'student_box' => 'bg-indigo-50 border-indigo-200/80 text-indigo-900',
            'student_price' => 'text-indigo-700',
            'more_btn' => 'text-indigo-700 border-indigo-200 hover:bg-indigo-600 hover:text-white hover:border-indigo-600',
        ],
        'emerald' => [
            'wrapper' => 'bg-emerald-50/50 border-emerald-200/90 edu-grid-emerald',
            'banner_bg' => 'from-slate-950 via-emerald-950 to-teal-900 border-emerald-800/70',
            'badge' => 'bg-emerald-600 text-white',
            'pill_active' => 'bg-emerald-600 text-white border-emerald-600 shadow-xs',
            'pill_idle' => 'bg-white text-slate-700 border-slate-200 hover:border-emerald-300 hover:text-emerald-700',
            'perk_bar' => 'bg-emerald-600/10 border-emerald-200 text-emerald-900',
            'perk_icon' => 'text-emerald-600',
            'student_box' => 'bg-emerald-50 border-emerald-200/80 text-emerald-900',
            'student_price' => 'text-emerald-700',
            'more_btn' => 'text-emerald-700 border-emerald-200 hover:bg-emerald-600 hover:text-white hover:border-emerald-600',
        ],
        'slate' => [
            'wrapper' => 'bg-slate-100/70 border-slate-200/90 edu-grid-slate',
            'banner_bg' => 'from-slate-950 via-slate-900 to-blue-950 border-slate-800',
            'badge' => 'bg-slate-900 text-white',
            'pill_active' => 'bg-slate-900 text-white border-slate-900 shadow-xs',
            'pill_idle' => 'bg-white text-slate-700 border-slate-200 hover:border-slate-400 hover:text-slate-900',
            'perk_bar' => 'bg-slate-900/5 border-slate-300/80 text-slate-900',
            'perk_icon' => 'text-blue-600',
            'student_box' => 'bg-sky-50 border-sky-200/80 text-sky-900',
            'student_price' => 'text-blue-700',
            'more_btn' => 'text-slate-800 border-slate-300 hover:bg-slate-900 hover:text-white hover:border-slate-900',
        ],
    ];
@endphp

<div class="bg-slate-50/70 min-h-screen pb-14"
     x-data="{
        activeSection: 'edu-perks',
        copiedCode: '',
        guideExpanded: false,
        openFaq: 1,
        copyCoupon(code) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).catch(() => {});
            } else {
                const ta = document.createElement('textarea');
                ta.value = code;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            this.copiedCode = code;
            setTimeout(() => {
                if (this.copiedCode === code) this.copiedCode = '';
            }, 2500);
        },
        initScrollSpy() {
            const ids = ['edu-perks', 'edu-verify', 'edu-vouchers', 'block-laptop', 'block-mobile-tablet', 'block-audio', 'block-accessories', 'edu-tradein', 'edu-faq'];
            const els = ids.map(id => document.getElementById(id)).filter(Boolean);
            if (!('IntersectionObserver' in window) || els.length === 0) return;

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        this.activeSection = entry.target.id;
                    }
                });
            }, { rootMargin: '-25% 0px -60% 0px', threshold: 0.01 });

            els.forEach(el => observer.observe(el));
        }
     }"
     x-init="initScrollSpy()">

    @php
        $btsOpen = $isBackToSchoolOpen ?? false;
        $campaignStatus = $campaignScheduleStatus ?? \App\Models\MarketingCampaign::STATUS_ENDED;
        $btsCampaign = $backToSchoolCampaign ?? null;
        $btsCoupons = $backToSchoolCoupons ?? collect();
        $daysUntilBts = $daysUntilBackToSchool ?? null;
        $isFreshman = $isFreshmanStudent ?? false;

        $btsThemeKey = $btsCampaign?->theme_color ?: 'blue';
        $btsTheme = match ($btsThemeKey) {
            'rose' => [
                'hero' => 'from-rose-950 via-red-800 to-orange-700 border-rose-700/60',
                'glow1' => 'bg-amber-400/20',
                'glow2' => 'bg-rose-400/20',
                'title_grad' => 'from-amber-200 via-yellow-200 to-orange-200',
                'subtitle' => 'text-rose-100',
                'voucher_box' => 'from-rose-50 via-red-50/70 to-amber-50/60 border-rose-200/90',
                'voucher_accent' => 'text-rose-700',
                'upcoming_box' => 'from-rose-50 via-orange-50 to-amber-50 border-rose-200/80',
                'upcoming_icon' => 'bg-rose-600',
                'upcoming_btn' => 'bg-rose-600 hover:bg-rose-700',
                'upcoming_date' => 'text-rose-700',
            ],
            'amber' => [
                'hero' => 'from-amber-700 via-orange-600 to-rose-700 border-amber-500/60',
                'glow1' => 'bg-yellow-300/25',
                'glow2' => 'bg-orange-400/20',
                'title_grad' => 'from-yellow-200 via-amber-100 to-white',
                'subtitle' => 'text-amber-50',
                'voucher_box' => 'from-amber-50 via-orange-50/70 to-yellow-50/60 border-amber-200/90',
                'voucher_accent' => 'text-amber-700',
                'upcoming_box' => 'from-amber-50 via-orange-50 to-yellow-50 border-amber-200/80',
                'upcoming_icon' => 'bg-amber-600',
                'upcoming_btn' => 'bg-amber-600 hover:bg-amber-700',
                'upcoming_date' => 'text-amber-700',
            ],
            'violet' => [
                'hero' => 'from-violet-950 via-purple-800 to-indigo-900 border-violet-700/60',
                'glow1' => 'bg-fuchsia-400/20',
                'glow2' => 'bg-violet-400/20',
                'title_grad' => 'from-amber-200 via-fuchsia-200 to-cyan-200',
                'subtitle' => 'text-violet-100',
                'voucher_box' => 'from-violet-50 via-purple-50/70 to-fuchsia-50/60 border-violet-200/90',
                'voucher_accent' => 'text-violet-700',
                'upcoming_box' => 'from-violet-50 via-purple-50 to-indigo-50 border-violet-200/80',
                'upcoming_icon' => 'bg-violet-600',
                'upcoming_btn' => 'bg-violet-600 hover:bg-violet-700',
                'upcoming_date' => 'text-violet-700',
            ],
            'slate' => [
                'hero' => 'from-slate-950 via-slate-900 to-zinc-800 border-slate-700/70',
                'glow1' => 'bg-sky-400/15',
                'glow2' => 'bg-amber-400/15',
                'title_grad' => 'from-amber-300 via-slate-100 to-sky-200',
                'subtitle' => 'text-slate-200',
                'voucher_box' => 'from-slate-100 via-slate-50 to-zinc-100/70 border-slate-300/90',
                'voucher_accent' => 'text-slate-800',
                'upcoming_box' => 'from-slate-100 via-slate-50 to-zinc-100 border-slate-300/80',
                'upcoming_icon' => 'bg-slate-900',
                'upcoming_btn' => 'bg-slate-900 hover:bg-slate-800',
                'upcoming_date' => 'text-slate-900',
            ],
            default => [
                'hero' => 'from-blue-950 via-indigo-900 to-blue-800 border-indigo-700/60',
                'glow1' => 'bg-cyan-400/20',
                'glow2' => 'bg-emerald-400/20',
                'title_grad' => 'from-amber-300 via-cyan-200 to-emerald-300',
                'subtitle' => 'text-blue-100',
                'voucher_box' => 'from-indigo-50 via-blue-50/70 to-amber-50/60 border-indigo-200/90',
                'voucher_accent' => 'text-indigo-700',
                'upcoming_box' => 'from-indigo-50 via-blue-50 to-sky-50 border-indigo-200/80',
                'upcoming_icon' => 'bg-indigo-600',
                'upcoming_btn' => 'bg-indigo-600 hover:bg-indigo-700',
                'upcoming_date' => 'text-indigo-700',
            ],
        };
    @endphp

    @if($btsOpen && $btsCampaign)
        <!-- ==================== 1A. HERO SỰ KIỆN BACK TO SCHOOL (01/08 – 31/10 • CHỈ TÂN SINH VIÊN) ==================== -->
        <section id="bts-event" data-theme-color="{{ $btsThemeKey }}" class="relative overflow-hidden bg-gradient-to-br {{ $btsTheme['hero'] }} text-white border-b">
            <div class="absolute -top-28 -right-24 w-96 h-96 rounded-full {{ $btsTheme['glow1'] }} blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-28 -left-20 w-80 h-80 rounded-full {{ $btsTheme['glow2'] }} blur-3xl pointer-events-none"></div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 lg:py-12 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7 space-y-4">
                        <div class="inline-flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-300 text-slate-950 text-[11px] font-black tracking-wider uppercase shadow-xs">
                                <span class="w-2 h-2 rounded-full bg-rose-600 animate-pulse"></span>
                                <span>{{ $btsCampaign->badge_text ?: 'BACK TO SCHOOL · 01/08 – 31/10' }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/15 border border-white/25 text-[11px] font-bold text-white/95">
                                <i class="fa-solid fa-star text-amber-300 text-[10px]"></i>
                                <span>Dành riêng Tân sinh viên năm nhất</span>
                            </span>
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-black text-white tracking-[-0.03em] leading-[1.12]">
                            {{ $btsCampaign->name }}
                            <span class="block text-transparent bg-clip-text bg-gradient-to-r {{ $btsTheme['title_grad'] }} mt-1">
                                Đặc Quyền Mùa Tựu Trường (01/08 – 31/10)
                            </span>
                        </h1>

                        <p class="text-sm sm:text-base {{ $btsTheme['subtitle'] }} leading-relaxed max-w-2xl">
                            {{ $btsCampaign->subtitle ?: 'Ưu đãi bùng nổ dành riêng cho Tân sinh viên năm nhất nhân dịp nhập học — kết hợp cùng kho ưu đãi Học sinh – Sinh viên D&D Edu mở quanh năm.' }}
                        </p>

                        @if($btsCampaign->expires_at)
                            <div class="inline-flex flex-wrap items-center gap-2.5 bg-black/25 backdrop-blur-xs px-4 py-2.5 rounded-2xl border border-white/20 shadow-xs"
                                 data-edu-countdown-end="{{ $btsCampaign->expires_at->timezone(config('app.timezone'))->toIso8601String() }}">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-white/90">
                                    <i class="fa-regular fa-clock text-amber-300"></i>
                                    <span>Sự kiện Back to School kết thúc sau:</span>
                                </span>
                                <div class="flex items-center gap-1 font-mono text-xs font-black tabular-nums">
                                    <span class="edu-cd-days px-2 py-1 rounded-lg bg-white text-slate-900">00</span>
                                    <span class="text-white/75">:</span>
                                    <span class="edu-cd-hours px-2 py-1 rounded-lg bg-white text-slate-900">00</span>
                                    <span class="text-white/75">:</span>
                                    <span class="edu-cd-mins px-2 py-1 rounded-lg bg-white text-slate-900">00</span>
                                    <span class="text-white/75">:</span>
                                    <span class="edu-cd-secs px-2 py-1 rounded-lg bg-amber-300 text-slate-950">00</span>
                                </div>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="#bts-vouchers"
                               class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-amber-300 hover:bg-amber-200 text-slate-950 text-xs sm:text-sm font-black shadow-md transition-all">
                                <i class="fa-solid fa-ticket"></i>
                                <span>Lấy Voucher Tân Sinh Viên</span>
                            </a>
                            <a href="#edu-vouchers"
                               class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white/15 hover:bg-white text-white hover:text-slate-900 border border-white/30 text-xs sm:text-sm font-bold transition-all">
                                <i class="fa-solid fa-graduation-cap"></i>
                                <span>Voucher HSSV quanh năm</span>
                            </a>
                            <button type="button"
                                    onclick="if (window.DndAI) { window.DndAI.openChat(); }"
                                    class="inline-flex items-center gap-2 px-4 py-3 rounded-full bg-slate-900/60 hover:bg-slate-900 text-white border border-white/20 text-xs sm:text-sm font-bold transition-all cursor-pointer">
                                <i class="fa-solid fa-wand-magic-sparkles text-cyan-300"></i>
                                <span>Nhờ AI tư vấn theo ngành</span>
                            </button>
                        </div>
                    </div>

                    <div class="lg:col-span-5 space-y-3">
                        <div class="rounded-3xl bg-white/10 backdrop-blur-md border border-white/20 p-4 sm:p-5 shadow-lg space-y-3">
                            <div class="relative rounded-2xl overflow-hidden aspect-[16/8] bg-slate-900">
                                <img src="{{ $btsCampaign->banner_image_url ?: '/images/banners/side-edu-deal.jpg' }}"
                                     alt="Back To School — Đặc quyền Tân sinh viên D&D Store"
                                     class="w-full h-full object-cover object-center">
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-900/30 to-transparent"></div>
                                <div class="absolute bottom-3 left-3.5 right-3.5 flex items-end justify-between gap-2">
                                    <div>
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-amber-300 text-slate-950 text-[10px] font-black uppercase">FRESHMAN PASS</span>
                                        <p class="text-sm font-extrabold text-white mt-1">Ưu đãi kép cho Tân sinh viên năm nhất</p>
                                    </div>
                                    <i class="fa-solid fa-graduation-cap text-2xl text-amber-300 shrink-0"></i>
                                </div>
                            </div>
                            <div class="space-y-2 text-xs">
                                <div class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-white/10 border border-white/15">
                                    <i class="fa-solid fa-percent text-amber-300"></i>
                                    <span><strong>Back to School (01/08 – 31/10):</strong> Giảm thêm 10% (tối đa 1,5TR) chỉ cho Tân sinh viên năm nhất.</span>
                                </div>
                                <div class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-white/10 border border-white/15">
                                    <i class="fa-solid fa-infinity text-emerald-300"></i>
                                    <span><strong>D&amp;D Edu (Quanh năm 24/7):</strong> Voucher giảm đến 1 Triệu cho toàn bộ Học sinh – Sinh viên.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @else
        <!-- ==================== 1B. HERO CHÍNH: ĐẶC QUYỀN HSSV QUANH NĂM (24/7) ==================== -->
        <section class="relative overflow-hidden bg-gradient-to-br from-sky-50 via-blue-50/80 to-indigo-100/80 border-b border-blue-200/70 edu-grid-bg">
            <div class="absolute -top-28 -right-24 w-96 h-96 rounded-full bg-blue-400/15 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-28 -left-20 w-80 h-80 rounded-full bg-emerald-400/15 blur-3xl pointer-events-none"></div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 lg:py-12 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7 space-y-4">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-900 text-white text-[11px] font-extrabold tracking-wider uppercase shadow-xs">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>D&amp;D EDU · ÁP DỤNG QUANH NĂM 24/7</span>
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-black text-slate-950 tracking-[-0.03em] leading-[1.12]">
                            Đặc Quyền Học Sinh – Sinh Viên D&amp;D Edu
                            <span class="block text-transparent bg-clip-text bg-gradient-to-r from-blue-600 via-indigo-600 to-emerald-600 mt-1">
                                Ưu Đãi Quanh Năm — Giảm Thêm Đến 1 Triệu
                            </span>
                        </h1>

                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl">
                            Chương trình ưu đãi công nghệ chính hãng mở xuyên suốt cả năm dành cho Học sinh THPT, Sinh viên Đại học/Cao đẳng và Tân sinh viên tại <strong class="text-slate-900">D&amp;D Store</strong>. Xác minh 1 lần, mở khóa kho Voucher dùng trọn 12 tháng.
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="#block-laptop"
                               class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-extrabold shadow-md shadow-blue-600/20 transition-all">
                                <i class="fa-solid fa-bolt"></i>
                                <span>Săn Deal HSSV Ngay</span>
                            </a>
                            <button type="button"
                                    onclick="if (window.DndAI) { window.DndAI.openChat(); }"
                                    class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white hover:bg-slate-900 text-slate-900 hover:text-white border border-slate-300 hover:border-slate-900 text-xs sm:text-sm font-bold shadow-2xs transition-all cursor-pointer">
                                <i class="fa-solid fa-wand-magic-sparkles text-blue-600"></i>
                                <span>Nhờ AI tư vấn máy theo ngành</span>
                            </button>
                            <a href="#edu-faq"
                               class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-slate-700 hover:text-blue-600 transition-colors">
                                <span>Xem thể lệ</span>
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-5 space-y-3">
                        <div class="rounded-3xl bg-white/90 backdrop-blur-md border border-blue-200/80 p-4 sm:p-5 shadow-lg shadow-blue-950/5 space-y-3">
                            <div class="relative rounded-2xl overflow-hidden aspect-[16/8] bg-slate-900">
                                <img src="/images/banners/side-edu-deal.jpg"
                                     alt="Đặc quyền Học sinh - Sinh viên D&D Store"
                                     class="w-full h-full object-cover object-center">
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-900/30 to-transparent"></div>
                                <div class="absolute bottom-3 left-3.5 right-3.5 flex items-end justify-between gap-2">
                                    <div>
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950 text-[10px] font-black uppercase">D&amp;D EDU PASS</span>
                                        <p class="text-sm font-extrabold text-white mt-1">Ưu đãi quanh năm cho HSSV &amp; Tân sinh viên</p>
                                    </div>
                                    <i class="fa-solid fa-graduation-cap text-2xl text-emerald-300/90 shrink-0"></i>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-xs">
                                    <span class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center text-sm shrink-0">
                                        <i class="fa-solid fa-arrows-rotate"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold leading-tight">Trợ giá thu cũ lên đời đến 3 Triệu</p>
                                        <p class="text-[11px] text-blue-100">Định giá máy cũ nhanh online trong 30 giây</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-xs">
                                    <span class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center text-sm shrink-0">
                                        <i class="fa-solid fa-ticket"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold leading-tight">Kho Voucher HSSV giảm thêm đến 1 Triệu</p>
                                        <p class="text-[11px] text-emerald-100">Áp dụng quanh năm sau khi xác minh D&amp;D Student</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-slate-900 text-white shadow-xs">
                                    <span class="w-8 h-8 rounded-lg bg-amber-400/20 text-amber-300 flex items-center justify-center text-sm shrink-0">
                                        <i class="fa-solid fa-shield-halved"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold leading-tight">Bảo hành chính hãng · Đổi mới 30 ngày</p>
                                        <p class="text-[11px] text-slate-300">Hỗ trợ kỹ thuật trọn đời tại hệ thống D&amp;D Store</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- ==================== 2. STICKY CONTEXTUAL SUB-NAV (PINNED BELOW MAIN HEADER) ==================== -->
    <nav aria-label="Điều hướng nhanh ưu đãi HSSV"
         class="sticky top-20 z-30 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-1.5 overflow-x-auto py-2.5 no-scrollbar">
                @php
                    $navItems = [];
                    if ($btsOpen && $btsCoupons->isNotEmpty()) {
                        $navItems[] = ['id' => 'bts-vouchers', 'label' => 'Back to School (Tân SV)', 'icon' => 'fa-solid fa-fire'];
                    }
                    $navItems = array_merge($navItems, [
                        ['id' => 'edu-perks', 'label' => 'Nhóm hàng ưu đãi', 'icon' => 'fa-solid fa-layer-group'],
                        ['id' => 'edu-verify', 'label' => 'Xác minh HSSV', 'icon' => 'fa-solid fa-id-card'],
                        ['id' => 'edu-vouchers', 'label' => 'Voucher HSSV quanh năm', 'icon' => 'fa-solid fa-ticket'],
                        ['id' => 'block-laptop', 'label' => 'Laptop', 'icon' => 'fa-solid fa-laptop'],
                        ['id' => 'block-mobile-tablet', 'label' => 'Điện thoại & Tablet', 'icon' => 'fa-solid fa-tablet-screen-button'],
                        ['id' => 'block-audio', 'label' => 'Âm thanh', 'icon' => 'fa-solid fa-headphones'],
                        ['id' => 'block-accessories', 'label' => 'Phụ kiện', 'icon' => 'fa-solid fa-keyboard'],
                        ['id' => 'edu-tradein', 'label' => 'Thu cũ lên đời', 'icon' => 'fa-solid fa-arrows-rotate'],
                        ['id' => 'edu-faq', 'label' => 'Thể lệ & FAQ', 'icon' => 'fa-solid fa-circle-question'],
                    ]);
                @endphp
                @foreach($navItems as $item)
                    <a href="#{{ $item['id'] }}"
                       @click="activeSection = '{{ $item['id'] }}'"
                       :class="activeSection === '{{ $item['id'] }}'
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-300 hover:text-white hover:bg-white/10'"
                       class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors">
                        <i class="{{ $item['icon'] }} text-[11px]"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-10">

        @if($btsOpen && $btsCoupons->isNotEmpty())
            <!-- ==================== KHO VOUCHER BACK TO SCHOOL (CHỈ TÂN SINH VIÊN NĂM NHẤT • 01/08 – 31/10) ==================== -->
            <section id="bts-vouchers" class="scroll-mt-36 rounded-3xl bg-gradient-to-br {{ $btsTheme['voucher_box'] }} border p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                    <div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider {{ $btsTheme['voucher_accent'] }}">
                            <i class="fa-solid fa-fire text-amber-500"></i>
                            <span>Sự kiện Back to School (01/08 – 31/10) · Độc quyền Tân sinh viên năm nhất</span>
                        </span>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em] flex flex-wrap items-center gap-2.5 mt-0.5">
                            <span>Kho Voucher Back To School</span>
                            @if($isFreshman)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold">
                                    <i class="fa-solid fa-lock-open text-[10px]"></i>
                                    <span>Đã mở khóa Tân sinh viên</span>
                                </span>
                            @elseif($isVerifiedStudent)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-extrabold">
                                    <i class="fa-solid fa-user-lock text-[10px]"></i>
                                    <span>Chỉ dành cho Tân sinh viên năm nhất</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-900 border border-indigo-200 text-[11px] font-extrabold">
                                    <i class="fa-solid fa-lock text-[10px]"></i>
                                    <span>Yêu cầu xác minh Tân sinh viên</span>
                                </span>
                            @endif
                        </h2>
                    </div>
                    <p class="text-xs text-slate-600">
                        @if($isFreshman)
                            Bạn đã xác minh Tân sinh viên — sao chép mã và áp dụng ngay tại Giỏ hàng / Thanh toán!
                        @elseif($isVerifiedStudent)
                            Tài khoản HSSV thường vẫn sử dụng đầy đủ <a href="#edu-vouchers" class="font-bold text-blue-600 hover:underline">Kho Voucher HSSV quanh năm</a> bên dưới.
                        @else
                            Chọn đối tượng <strong>Tân sinh viên (Năm nhất)</strong> tại mục xác minh để mở khóa.
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($btsCoupons as $coupon)
                        <div class="rounded-2xl bg-white border {{ $coupon['is_unlocked'] ? 'border-indigo-300 hover:border-indigo-500' : 'border-indigo-200/80' }} p-4 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full {{ $coupon['is_unlocked'] ? 'bg-indigo-100 text-indigo-800 border-indigo-200' : 'bg-amber-50 text-amber-800 border-amber-200' }} border text-[10px] font-extrabold uppercase inline-flex items-center gap-1">
                                        <i class="fa-solid {{ $coupon['is_unlocked'] ? 'fa-star' : 'fa-lock' }} text-[9px]"></i>
                                        <span>TÂN SINH VIÊN</span>
                                    </span>
                                    @if($coupon['remaining'] !== null)
                                        <span class="text-[10px] font-semibold text-slate-500 tabular-nums">
                                            Còn {{ $coupon['remaining'] }} lượt
                                        </span>
                                    @endif
                                </div>

                                <p class="text-lg font-black text-slate-900 tabular-nums">{{ $coupon['value_label'] }}</p>
                                <p class="text-xs text-slate-600">{{ $coupon['min_order'] }}</p>
                                <p class="text-[11px] text-slate-500">{{ $coupon['max_note'] }}</p>
                            </div>

                            <div class="pt-3 border-t border-dashed border-slate-200 flex items-center justify-between gap-2">
                                @if($coupon['is_unlocked'] && $coupon['code'])
                                    <code class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-xs font-extrabold text-indigo-900 tracking-wide">
                                        {{ $coupon['code'] }}
                                    </code>
                                    <button type="button"
                                            @click="copyCoupon(@js($coupon['code']))"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer shrink-0"
                                            :class="copiedCode === @js($coupon['code']) ? 'bg-emerald-600 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white'">
                                        <span x-show="copiedCode !== @js($coupon['code'])">Sao chép</span>
                                        <span x-show="copiedCode === @js($coupon['code'])" x-cloak>Đã chép ✓</span>
                                    </button>
                                @elseif($coupon['is_regular_student_blocked'])
                                    <span class="text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5 w-full text-center">
                                        Chỉ dành cho Tân sinh viên năm nhất
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-xs font-mono font-bold text-slate-400 select-none inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-lock text-[10px]"></i>
                                        <span>{{ $coupon['masked_code'] }}</span>
                                    </span>
                                    @auth
                                        <a href="#edu-verify"
                                           class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors shrink-0">
                                            Xác minh
                                        </a>
                                    @else
                                        <a href="{{ route('login') }}"
                                           class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-600 text-white text-[11px] font-bold transition-colors shrink-0">
                                            Đăng nhập
                                        </a>
                                    @endauth
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @elseif(! $btsOpen && $campaignStatus === \App\Models\MarketingCampaign::STATUS_UPCOMING && $btsCampaign?->starts_at)
            <!-- ==================== THÔNG BÁO MÙA BACK TO SCHOOL SẮP MỞ (01/08 – 31/10) ==================== -->
            <section id="bts-upcoming-notice" data-theme-color="{{ $btsThemeKey }}" class="rounded-2xl bg-gradient-to-r {{ $btsTheme['upcoming_box'] }} border px-5 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-2xs">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl {{ $btsTheme['upcoming_icon'] }} text-white flex items-center justify-center shrink-0 text-base shadow-xs">
                        <i class="fa-solid fa-calendar-star fa-calendar-day"></i>
                    </span>
                    <div class="space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-extrabold uppercase">Sắp diễn ra</span>
                            <h2 class="text-sm font-black text-slate-900">Mùa Back to School dành cho Tân sinh viên sẽ mở từ 01/08 đến 31/10</h2>
                        </div>
                        <p class="text-xs text-slate-600">
                            Dự kiến mở bán lúc <strong class="font-mono {{ $btsTheme['upcoming_date'] }}">{{ $btsCampaign->starts_at->timezone(config('app.timezone'))->format('H:i d/m/Y') }}</strong>. Trong lúc chờ, bạn vẫn được hưởng đầy đủ <strong>Ưu đãi HSSV quanh năm</strong> và có thể xác minh Tân sinh viên trước!
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    @if($daysUntilBts !== null && $daysUntilBts <= 60)
                        <div class="inline-flex items-center gap-1.5 bg-white px-3 py-1.5 rounded-xl border border-slate-200 font-mono text-xs font-black tabular-nums"
                             data-edu-countdown-end="{{ $btsCampaign->starts_at->timezone(config('app.timezone'))->toIso8601String() }}">
                            <span class="text-[10px] font-sans font-bold text-slate-500 mr-1">Còn:</span>
                            <span class="edu-cd-days px-1.5 py-0.5 rounded bg-slate-900 text-white">00</span><span>d</span>
                            <span class="edu-cd-hours px-1.5 py-0.5 rounded bg-slate-900 text-white">00</span><span>:</span>
                            <span class="edu-cd-mins px-1.5 py-0.5 rounded bg-slate-900 text-white">00</span><span>:</span>
                            <span class="edu-cd-secs px-1.5 py-0.5 rounded {{ $btsTheme['upcoming_icon'] }} text-white">00</span>
                        </div>
                    @endif
                    <a href="#edu-verify"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl {{ $btsTheme['upcoming_btn'] }} text-white text-xs font-extrabold transition-colors shadow-xs">
                        <i class="fa-solid fa-id-card"></i>
                        <span>Xác minh Tân sinh viên trước</span>
                    </a>
                </div>
            </section>
        @endif

        <!-- ==================== 3. NHÓM HÀNG ƯU ĐÃI (4 ILLUSTRATED QUICK-JUMP CARDS) ==================== -->
        <section id="edu-perks" class="scroll-mt-36 space-y-6">
            <div class="text-center space-y-1">
                <span class="text-[11px] font-extrabold uppercase tracking-widest text-blue-600">Ưu đãi Học sinh – Sinh viên D&amp;D Edu (Áp dụng quanh năm)</span>
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em]">
                    Nhóm Hàng Ưu Đãi Học Sinh – Sinh Viên
                </h2>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                @foreach($showcaseBlocks as $block)
                    @php $t = $themeMap[$block['theme']] ?? $themeMap['blue']; @endphp
                    <a href="#{{ $block['id'] }}"
                       class="group relative rounded-2xl bg-white border border-slate-200/90 hover:border-blue-400 p-3.5 sm:p-4 shadow-2xs hover:shadow-md transition-all flex items-center gap-3 overflow-hidden">
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-slate-50 border border-slate-100 p-1.5 flex items-center justify-center shrink-0">
                            <img src="{{ $block['thumb_url'] }}"
                                 alt="{{ $block['jump_title'] }}"
                                 loading="lazy"
                                 class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-300">
                        </div>
                        <div class="min-w-0 space-y-1">
                            <p class="text-xs font-black text-slate-900 group-hover:text-blue-600 leading-tight line-clamp-2">
                                {{ $block['jump_title'] }}
                            </p>
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $t['badge'] }}">
                                {{ $block['jump_discount'] }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            <!-- ==================== 4. CỔNG XÁC MINH D&D STUDENT (BẢO VỆ VOUCHER HSSV) ==================== -->
            <div id="edu-verify"
                 class="scroll-mt-36 rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm bg-white grid grid-cols-1 lg:grid-cols-12"
                 x-data="{
                    verifyTab: @js(($errors->has('card_school_name') || $errors->has('student_code') || $errors->has('card_image')) ? 'id_card' : 'edu_email'),
                    studentType: @js(old('student_type', $pendingEduOtp?->student_type ?? \App\Models\StudentVerification::TYPE_REGULAR)),
                    admissionYear: @js(old('admission_year', $pendingEduOtp?->admission_year ?? now()->year))
                 }">
                <!-- Left Wing: Giới thiệu & Quyền lợi -->
                <div class="lg:col-span-5 bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 text-white p-6 flex flex-col justify-between gap-5">
                    <div class="space-y-2.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-[10px] font-extrabold uppercase tracking-wider">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>D&amp;D Student · Xác Minh Chính Chủ</span>
                        </span>
                        <h3 class="text-xl font-black leading-snug">
                            Xác Minh HSSV Để Mở Khóa Kho Voucher Độc Quyền
                        </h3>
                        <p class="text-xs text-blue-100 leading-relaxed">
                            Để đảm bảo ưu đãi đến đúng tay Học sinh - Sinh viên, toàn bộ mã giảm giá HSSV đều được <strong>khóa theo tài khoản</strong> và hệ thống tự động kiểm tra lại ở bước thanh toán.
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div class="rounded-xl bg-white/10 border border-white/15 p-2.5 text-center">
                            <p class="text-sm font-black">30 Giây</p>
                            <p class="text-[10px] text-blue-100 mt-0.5">Duyệt tự động qua .edu.vn</p>
                        </div>
                        <div class="rounded-xl bg-white/10 border border-white/15 p-2.5 text-center">
                            <p class="text-sm font-black text-emerald-300">12 Tháng</p>
                            <p class="text-[10px] text-blue-100 mt-0.5">Hiệu lực trọn năm học</p>
                        </div>
                        <div class="rounded-xl bg-white/10 border border-white/15 p-2.5 text-center">
                            <p class="text-sm font-black text-amber-300">Bảo mật</p>
                            <p class="text-[10px] text-blue-100 mt-0.5">Khóa mã theo tài khoản</p>
                        </div>
                    </div>
                </div>

                <!-- Right Wing: Trạng thái & Form Xác Minh -->
                <div class="lg:col-span-7 p-6 space-y-4">
                    @if(session('success'))
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-3.5 py-2.5 text-xs font-semibold flex items-start gap-2">
                            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 text-rose-800 px-3.5 py-2.5 text-xs space-y-1">
                            @foreach($errors->all() as $error)
                                <p class="flex items-start gap-1.5 font-medium">
                                    <i class="fa-solid fa-circle-exclamation text-rose-600 mt-0.5"></i>
                                    <span>{{ $error }}</span>
                                </p>
                            @endforeach
                        </div>
                    @endif

                    @guest
                        <div class="h-full flex flex-col justify-center space-y-4">
                            <div class="space-y-1.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                                    <i class="fa-solid fa-lock text-[10px]"></i>
                                    <span>Chưa đăng nhập tài khoản</span>
                                </span>
                                <h4 class="text-base font-black text-slate-900">Đăng nhập để xác minh tư cách Học sinh - Sinh viên</h4>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Hỗ trợ 2 hình thức: nhận mã <strong>OTP tức thì qua Email trường học (.edu.vn / .edu)</strong> hoặc <strong>tải ảnh Thẻ HSSV / Giấy báo nhập học</strong> để nhân viên duyệt nhanh.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition-colors shadow-xs">
                                    <i class="fa-solid fa-right-to-bracket"></i>
                                    <span>Đăng nhập &amp; Xác minh ngay</span>
                                </a>
                                <a href="{{ route('register') }}"
                                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors">
                                    <span>Chưa có tài khoản? Đăng ký</span>
                                </a>
                            </div>
                        </div>
                    @elseif($isVerifiedStudent && $activeVerification)
                        <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200 p-5 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-lg shrink-0 shadow-xs">
                                        <i class="fa-solid fa-graduation-cap"></i>
                                    </span>
                                    <div>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-extrabold {{ $activeVerification->isFreshman() ? 'text-indigo-700' : 'text-emerald-700' }} uppercase">
                                            <i class="fa-solid fa-circle-check"></i>
                                            @if($activeVerification->isFreshman())
                                                <span>Đã xác minh: Tân sinh viên năm nhất{{ $activeVerification->admission_year ? ' (Khóa '.$activeVerification->admission_year.')' : '' }}</span>
                                            @else
                                                <span>Đã xác minh: Học sinh – Sinh viên</span>
                                            @endif
                                        </span>
                                        <h4 class="text-base font-black text-slate-900">{{ $activeVerification->school_name }}</h4>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full {{ $activeVerification->isFreshman() ? 'bg-indigo-600' : 'bg-emerald-600' }} text-white text-[10px] font-extrabold shrink-0">
                                    {{ $activeVerification->isFreshman() ? 'TÂN SINH VIÊN' : 'ĐÃ MỞ KHÓA' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700 pt-2 border-t border-emerald-200/70">
                                <div>
                                    <span class="text-slate-500">Đối tượng:</span>
                                    <strong class="text-slate-900">
                                        {{ $activeVerification->studentTypeLabel() }}{{ $activeVerification->admission_year ? ' · Khóa '.$activeVerification->admission_year : '' }}
                                    </strong>
                                </div>
                                <div>
                                    <span class="text-slate-500">Hình thức:</span>
                                    <strong class="text-slate-900">{{ $activeVerification->methodLabel() }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500">Hiệu lực đến:</span>
                                    <strong class="text-emerald-700">{{ $activeVerification->expires_at?->format('d/m/Y') ?? 'Không giới hạn' }}</strong>
                                </div>
                                @if($activeVerification->edu_email)
                                    <div>
                                        <span class="text-slate-500">Email xác minh:</span>
                                        <strong class="font-mono text-slate-900">{{ $activeVerification->edu_email }}</strong>
                                    </div>
                                @elseif($activeVerification->student_code)
                                    <div>
                                        <span class="text-slate-500">Mã HSSV:</span>
                                        <strong class="font-mono text-slate-900">{{ $activeVerification->student_code }}</strong>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-1">
                                <a href="#edu-vouchers" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 hover:text-emerald-800">
                                    <span>Lấy mã trong Kho Voucher HSSV bên dưới</span>
                                    <i class="fa-solid fa-arrow-down text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    @else
                        <!-- Status Banner if pending ID card or rejected -->
                        @if($latestVerification && $latestVerification->status === \App\Models\StudentVerification::STATUS_PENDING && $latestVerification->verification_method === \App\Models\StudentVerification::METHOD_ID_CARD)
                            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 space-y-1">
                                <p class="font-extrabold flex items-center gap-1.5">
                                    <i class="fa-solid fa-clock text-amber-600"></i>
                                    <span>Hồ sơ thẻ HSSV của bạn đang chờ Admin xét duyệt</span>
                                </p>
                                <p class="text-[11px] text-amber-800">
                                    Trường: <strong>{{ $latestVerification->school_name }}</strong> · MSSV: <strong class="font-mono">{{ $latestVerification->student_code }}</strong>. Nếu có email <strong>.edu.vn</strong>, bạn vẫn có thể xác minh tức thì ngay bên dưới!
                                </p>
                            </div>
                        @elseif($latestVerification && $latestVerification->status === \App\Models\StudentVerification::STATUS_REJECTED)
                            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-900 space-y-1">
                                <p class="font-extrabold flex items-center gap-1.5">
                                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                                    <span>Hồ sơ trước chưa đạt yêu cầu — Vui lòng gửi lại</span>
                                </p>
                                @if($latestVerification->rejection_reason)
                                    <p class="text-[11px] text-rose-800">Lý do: <strong>{{ $latestVerification->rejection_reason }}</strong></p>
                                @endif
                            </div>
                        @endif

                        <!-- 2-Tab Verification Switcher -->
                        <div class="flex items-center gap-2 border-b border-slate-200 pb-2.5">
                            <button type="button"
                                    @click="verifyTab = 'edu_email'"
                                    :class="verifyTab === 'edu_email' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-envelope-circle-check"></i>
                                <span>Email .edu.vn (Duyệt ngay)</span>
                            </button>
                            <button type="button"
                                    @click="verifyTab = 'id_card'"
                                    :class="verifyTab === 'id_card' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-id-card"></i>
                                <span>Tải ảnh Thẻ HSSV / Giấy báo</span>
                            </button>
                        </div>

                        <!-- Chọn đối tượng HSSV (dùng chung cho cả 2 tab) -->
                        <div class="rounded-2xl bg-slate-50 border border-slate-200/90 p-3.5 space-y-2.5">
                            <p class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wider">Chọn đối tượng của bạn</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-all"
                                       :class="studentType === 'regular' ? 'bg-white border-blue-500 ring-2 ring-blue-500/15' : 'bg-white/60 border-slate-200 hover:border-slate-300'">
                                    <input type="radio" x-model="studentType" value="regular" class="mt-0.5 text-blue-600">
                                    <div class="text-xs">
                                        <p class="font-bold text-slate-900">Học sinh – Sinh viên</p>
                                        <p class="text-[10px] text-slate-500">Mở khóa Kho Voucher HSSV quanh năm 24/7</p>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-all"
                                       :class="studentType === 'freshman' ? 'bg-indigo-50/70 border-indigo-500 ring-2 ring-indigo-500/15' : 'bg-white/60 border-slate-200 hover:border-slate-300'">
                                    <input type="radio" x-model="studentType" value="freshman" class="mt-0.5 text-indigo-600">
                                    <div class="text-xs">
                                        <p class="font-bold text-indigo-950">Tân sinh viên (Năm nhất)</p>
                                        <p class="text-[10px] text-indigo-700">Dùng cả Voucher HSSV quanh năm + Back to School (01/08–31/10)</p>
                                    </div>
                                </label>
                            </div>

                            <div x-show="studentType === 'freshman'" x-cloak class="pt-1 flex flex-col sm:flex-row sm:items-center gap-2.5">
                                <div class="w-full sm:w-44 shrink-0">
                                    <label class="block text-[11px] font-bold text-indigo-900 mb-1">Năm nhập học <span class="text-rose-500">*</span></label>
                                    <input type="number" x-model="admissionYear" min="2015" max="{{ now()->year + 1 }}"
                                           class="w-full h-9 px-3 rounded-xl border border-indigo-300 bg-white text-xs font-mono font-bold text-slate-900 focus:border-indigo-500 focus:outline-none">
                                </div>
                                <p class="text-[11px] text-indigo-800 leading-snug">
                                    <i class="fa-solid fa-circle-info mr-1"></i>
                                    Với Tân sinh viên, hãy tải <strong>Giấy báo trúng tuyển / Giấy báo nhập học / Thẻ sinh viên khóa mới</strong> (hoặc email trường mới cấp).
                                </p>
                            </div>
                        </div>

                        <!-- TAB 1: EDU EMAIL OTP -->
                        <div x-show="verifyTab === 'edu_email'" class="space-y-4">
                            <form action="{{ route('student-deals.verify.edu-email.send') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                @csrf
                                <input type="hidden" name="student_type" :value="studentType">
                                <input type="hidden" name="admission_year" :value="studentType === 'freshman' ? admissionYear : ''">
                                <div class="sm:col-span-5">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Tên trường học <span class="text-rose-500">*</span></label>
                                    <input type="text" name="school_name" required maxlength="180"
                                           value="{{ old('school_name', $pendingEduOtp?->school_name) }}"
                                           placeholder="VD: ĐH KHTN TP.HCM, ĐH FPT..."
                                           class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs focus:border-blue-500 focus:outline-none">
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Email trường (.edu.vn) <span class="text-rose-500">*</span></label>
                                    <input type="email" name="edu_email" required maxlength="180"
                                           value="{{ old('edu_email', $pendingEduOtp?->edu_email) }}"
                                           placeholder="mssv@truong.edu.vn"
                                           class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs focus:border-blue-500 focus:outline-none">
                                </div>
                                <div class="sm:col-span-3">
                                    <button type="submit"
                                            class="w-full h-10 px-3 rounded-xl bg-slate-900 hover:bg-blue-600 text-white text-xs font-bold transition-colors cursor-pointer">
                                        {{ $pendingEduOtp ? 'Gửi lại OTP' : 'Gửi mã OTP' }}
                                    </button>
                                </div>
                            </form>

                            @if($pendingEduOtp)
                                <form action="{{ route('student-deals.verify.edu-email.confirm') }}" method="POST"
                                      class="rounded-2xl bg-blue-50/80 border border-blue-200 p-4 flex flex-col sm:flex-row sm:items-end gap-3">
                                    @csrf
                                    <div class="flex-1">
                                        <label class="block text-[11px] font-bold text-blue-900 mb-1">
                                            Nhập mã OTP 6 số đã gửi tới <span class="font-mono">{{ $pendingEduOtp->edu_email }}</span>
                                        </label>
                                        <input type="text" name="otp_code" required inputmode="numeric" maxlength="6" pattern="[0-9]{6}"
                                               placeholder="Nhập 6 chữ số (VD: 123456)"
                                               class="w-full h-10 px-3 rounded-xl bg-white border border-blue-300 text-sm font-mono font-bold tracking-[0.25em] text-slate-900 focus:border-blue-600 focus:outline-none">
                                    </div>
                                    <button type="submit"
                                            class="h-10 px-5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition-colors cursor-pointer shrink-0">
                                        Xác nhận &amp; Mở khóa
                                    </button>
                                </form>
                            @endif
                        </div>

                        <!-- TAB 2: UPLOAD STUDENT ID CARD -->
                        <div x-show="verifyTab === 'id_card'" x-cloak>
                            <form action="{{ route('student-deals.verify.id-card') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <input type="hidden" name="student_type" :value="studentType">
                                <input type="hidden" name="admission_year" :value="studentType === 'freshman' ? admissionYear : ''">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tên trường học <span class="text-rose-500">*</span></label>
                                        <input type="text" name="card_school_name" required maxlength="180"
                                               value="{{ old('card_school_name') }}"
                                               placeholder="VD: THPT Lê Hồng Phong, ĐH Bách Khoa..."
                                               class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs focus:border-blue-500 focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Mã số HSSV / Số báo danh <span class="text-rose-500">*</span></label>
                                        <input type="text" name="student_code" required maxlength="60"
                                               value="{{ old('student_code') }}"
                                               placeholder="VD: 22120001"
                                               class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs font-mono focus:border-blue-500 focus:outline-none">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                        <span x-text="studentType === 'freshman' ? 'Ảnh chụp Giấy báo trúng tuyển / Giấy báo nhập học / Thẻ SV khóa mới' : 'Ảnh chụp Thẻ HSSV hoặc Giấy báo trúng tuyển'"></span>
                                        <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="file" name="card_image" required accept="image/jpeg,image/png,image/webp"
                                           class="w-full px-3 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-xs text-slate-700 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:text-xs file:font-bold">
                                    <p class="text-[10px] text-slate-500 mt-1">Hỗ trợ JPG, PNG, WEBP tối đa 4MB. Thông tin ảnh chỉ dùng để nhân viên D&amp;D xác minh.</p>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit"
                                            class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition-colors cursor-pointer">
                                        Gửi hồ sơ chờ duyệt
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endguest
                </div>
            </div>
        </section>

        <!-- ==================== 5. KHO VOUCHER HSSV (KHÓA MÃ TRƯỚC KHI XÁC MINH) ==================== -->
        @if($eduCoupons->isNotEmpty())
            <section id="edu-vouchers" class="scroll-mt-36 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Áp dụng quanh năm 24/7 · Mọi Học sinh – Sinh viên &amp; Tân sinh viên</span>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-[-0.02em] flex flex-wrap items-center gap-2.5">
                            <span>Kho Voucher HSSV Quanh Năm</span>
                            @if($isVerifiedStudent)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold">
                                    <i class="fa-solid fa-lock-open text-[10px]"></i>
                                    <span>Đã mở khóa</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-extrabold">
                                    <i class="fa-solid fa-lock text-[10px]"></i>
                                    <span>Yêu cầu xác minh HSSV</span>
                                </span>
                            @endif
                        </h2>
                    </div>
                    <p class="text-xs text-slate-500">
                        @if($isVerifiedStudent)
                            Sao chép mã và dán trực tiếp ở bước Giỏ hàng / Thanh toán
                        @else
                            Bảo vệ 2 lớp: Mã bị ẩn cho đến khi xác minh HSSV &amp; được kiểm tra lại tại Checkout
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($eduCoupons as $coupon)
                        <div class="rounded-2xl bg-white border {{ $coupon['is_unlocked'] ? 'border-emerald-200 hover:border-emerald-400' : 'border-slate-200/90 hover:border-blue-300' }} p-4 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-3 relative overflow-hidden">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full {{ $coupon['is_unlocked'] ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-blue-50 text-blue-700 border-blue-200' }} border text-[10px] font-extrabold uppercase inline-flex items-center gap-1">
                                        <i class="fa-solid {{ $coupon['is_unlocked'] ? 'fa-graduation-cap' : 'fa-lock' }} text-[9px]"></i>
                                        <span>EDU ONLY</span>
                                    </span>
                                    @if($coupon['remaining'] !== null)
                                        <span class="text-[10px] font-semibold text-slate-500 tabular-nums">
                                            Còn {{ $coupon['remaining'] }} lượt
                                        </span>
                                    @endif
                                </div>

                                <p class="text-lg font-black text-slate-900 tabular-nums">{{ $coupon['value_label'] }}</p>
                                <p class="text-xs text-slate-600">{{ $coupon['min_order'] }}</p>
                                <p class="text-[11px] text-slate-500">{{ $coupon['max_note'] }}</p>
                            </div>

                            <div class="pt-3 border-t border-dashed border-slate-200 flex items-center justify-between gap-2">
                                @if($coupon['is_unlocked'] && $coupon['code'])
                                    <code class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-extrabold text-emerald-900 tracking-wide">
                                        {{ $coupon['code'] }}
                                    </code>
                                    <button type="button"
                                            @click="copyCoupon(@js($coupon['code']))"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer shrink-0"
                                            :class="copiedCode === @js($coupon['code']) ? 'bg-emerald-600 text-white' : 'bg-blue-600 hover:bg-blue-700 text-white'">
                                        <span x-show="copiedCode !== @js($coupon['code'])">Sao chép</span>
                                        <span x-show="copiedCode === @js($coupon['code'])" x-cloak>Đã chép ✓</span>
                                    </button>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-xs font-mono font-bold text-slate-400 select-none inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-lock text-[10px]"></i>
                                        <span>{{ $coupon['masked_code'] }}</span>
                                    </span>
                                    @auth
                                        <a href="#edu-verify"
                                           class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-blue-600 text-white text-[11px] font-bold transition-colors shrink-0">
                                            Mở khóa
                                        </a>
                                    @else
                                        <a href="{{ route('login') }}"
                                           class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-blue-600 text-white text-[11px] font-bold transition-colors shrink-0">
                                            Đăng nhập
                                        </a>
                                    @endauth
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- ==================== 6. 4 KHỐI SẢN PHẨM BACK TO SCHOOL (NOTEBOOK GRID + VERTICAL BANNER) ==================== -->
        @foreach($showcaseBlocks as $block)
            @php $t = $themeMap[$block['theme']] ?? $themeMap['blue']; @endphp
            <section id="{{ $block['id'] }}"
                     class="scroll-mt-36 rounded-3xl border p-4 sm:p-6 shadow-xs {{ $t['wrapper'] }}"
                     x-data="{ activeFilter: 'all' }">

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <!-- Left Vertical Promo Banner (Sticky 3:4 Portrait Poster) -->
                    <div class="lg:col-span-3 lg:sticky lg:top-36">
                        <div class="group relative w-full rounded-2xl overflow-hidden bg-gradient-to-b {{ $t['banner_bg'] }} border text-white p-5 flex flex-col justify-between aspect-[16/10] sm:aspect-[16/8] lg:aspect-[3/4] lg:min-h-[430px] shadow-md">
                            <img src="{{ $block['banner_image'] }}"
                                 alt="{{ $block['banner_title'] }}"
                                 loading="lazy"
                                 class="absolute inset-0 w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500 ease-out">
                            <div class="absolute inset-0 bg-gradient-to-b from-slate-950/85 via-slate-950/15 to-slate-950/90 pointer-events-none"></div>

                            <div class="relative z-10 space-y-2">
                                <span class="inline-block px-2.5 py-1 rounded-full bg-slate-950/55 backdrop-blur-xs border border-white/20 text-[10px] font-extrabold uppercase tracking-wider">
                                    {{ $block['banner_eyebrow'] }}
                                </span>
                                <h2 class="text-xl sm:text-2xl font-black tracking-tight leading-tight drop-shadow-xs">
                                    {{ $block['banner_title'] }}
                                </h2>
                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-400 text-slate-950 text-xs font-black shadow-sm">
                                    <i class="fa-solid fa-graduation-cap text-[11px]"></i>
                                    <span>{{ $block['banner_highlight'] }}</span>
                                </div>
                            </div>

                            <div class="relative z-10 space-y-3 pt-4">
                                <p class="text-xs text-slate-100 leading-relaxed drop-shadow-xs">
                                    {{ $block['banner_note'] }}
                                </p>
                                <a href="{{ $block['shop_url'] }}"
                                   class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-blue-50 text-slate-950 text-xs font-extrabold transition-colors shadow-sm">
                                    <span>Xem toàn bộ danh mục</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Right Product Showcase Area -->
                    <div class="lg:col-span-9 flex flex-col justify-between gap-4">
                        <div class="space-y-3.5">
                            <!-- Sub-category / Brand Filter Pills -->
                            <div class="flex flex-wrap items-center justify-between gap-2.5">
                                <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                                    @foreach($block['filters'] as $filter)
                                        <button type="button"
                                                @click="activeFilter = @js($filter['key'])"
                                                :class="activeFilter === @js($filter['key']) ? @js($t['pill_active']) : @js($t['pill_idle'])"
                                                class="shrink-0 px-3.5 py-1.5 rounded-full border text-xs font-bold transition-all cursor-pointer">
                                            {{ $filter['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                                <a href="{{ $block['shop_url'] }}" class="text-xs font-bold text-slate-700 hover:text-blue-600 shrink-0 inline-flex items-center gap-1">
                                    <span>Xem tất cả</span>
                                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                </a>
                            </div>

                            <!-- Student Perk Callout Strip -->
                            <div class="px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-2 {{ $t['perk_bar'] }}">
                                <i class="fa-solid fa-sparkles {{ $t['perk_icon'] }}"></i>
                                <span>{{ $block['perk_strip'] }}</span>
                            </div>

                            <!-- Product Cards Grid -->
                            @if(! empty($block['products']))
                                <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3">
                                    @foreach($block['products'] as $product)
                                        @php
                                            $filterMatchValue = $block['filter_mode'] === 'brand'
                                                ? $product['brand_key']
                                                : $product['category_slug'];
                                        @endphp
                                        <article x-show="activeFilter === 'all' || activeFilter === @js($filterMatchValue)"
                                                 class="group rounded-2xl bg-white border border-slate-200/85 hover:border-blue-300 p-3 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-2.5">
                                            <div class="space-y-2.5">
                                                <!-- Top Badges + Image -->
                                                <a href="{{ route('products.show', $product['slug']) }}"
                                                   class="relative block aspect-[4/3] rounded-xl bg-slate-50/90 overflow-hidden p-2.5">
                                                    @if($product['discount_percent'] > 0)
                                                        <span class="absolute top-1.5 left-1.5 z-10 px-2 py-0.5 rounded-md bg-rose-600 text-white text-[10px] font-black shadow-2xs">
                                                            Giảm {{ $product['discount_percent'] }}%
                                                        </span>
                                                    @endif
                                                    <img src="{{ $product['image_url'] }}"
                                                         alt="{{ $product['name'] }}"
                                                         loading="lazy"
                                                         class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300">
                                                </a>

                                                <!-- Brand + Rating -->
                                                <div class="flex items-center justify-between gap-1 text-[10px] text-slate-500">
                                                    <span class="font-bold uppercase tracking-wide truncate">{{ $product['brand'] }}</span>
                                                    @if($product['average_rating'])
                                                        <span class="inline-flex items-center gap-0.5 text-amber-500 font-bold shrink-0">
                                                            <i class="fa-solid fa-star text-[9px]"></i>
                                                            {{ $product['average_rating'] }}
                                                        </span>
                                                    @endif
                                                </div>

                                                <!-- Product Name -->
                                                <a href="{{ route('products.show', $product['slug']) }}"
                                                   class="block text-xs sm:text-[13px] font-bold text-slate-900 group-hover:text-blue-600 line-clamp-2 leading-snug min-h-[2.35rem]">
                                                    {{ $product['name'] }}
                                                </a>

                                                <!-- Pricing + D&D Student Price Pill -->
                                                <div class="space-y-1.5">
                                                    <div class="flex items-baseline gap-1.5 flex-wrap">
                                                        <span class="text-sm sm:text-[15px] font-black text-rose-600 tabular-nums">
                                                            {{ $product['price_formatted'] }}
                                                        </span>
                                                        @if($product['is_on_sale'])
                                                            <span class="text-[11px] text-slate-400 line-through tabular-nums">
                                                                {{ $product['base_price_formatted'] }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div class="px-2 py-1 rounded-lg border text-[10px] sm:text-[11px] flex items-center justify-between gap-1 {{ $t['student_box'] }}">
                                                        <span class="font-semibold truncate">Giá HSSV:</span>
                                                        <strong class="font-black tabular-nums shrink-0 {{ $t['student_price'] }}">
                                                            {{ $product['edu_estimated_price_formatted'] }}
                                                        </strong>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Bottom Actions: Cart + Compare + Ask AI -->
                                            <div class="pt-1.5 border-t border-slate-100 flex items-center gap-1.5">
                                                <button type="button"
                                                        onclick="addToCart({{ $product['default_variant_id'] }}, 1)"
                                                        class="flex-1 py-1.5 px-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                                                    Mua ngay
                                                </button>
                                                <button type="button"
                                                        onclick="if (typeof addToCompareFromDrawer === 'function') { addToCompareFromDrawer({{ $product['id'] }}, {{ $product['root_category_id'] }}, @js($product['root_category_name'])); }"
                                                        title="So sánh sản phẩm"
                                                        class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-600 border border-slate-200 flex items-center justify-center transition-colors cursor-pointer shrink-0">
                                                    <i class="fa-solid fa-code-compare text-[10px]"></i>
                                                </button>
                                                <button type="button"
                                                        onclick="if (window.DndAI) { window.DndAI.openWithProduct({ id: {{ $product['id'] }}, name: @js($product['name']), price: @js($product['price_formatted']) }); }"
                                                        title="Hỏi AI về sản phẩm này"
                                                        class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-violet-50 text-slate-600 hover:text-violet-600 border border-slate-200 flex items-center justify-center transition-colors cursor-pointer shrink-0">
                                                    <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i>
                                                </button>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-2xl bg-white border border-slate-200 p-8 text-center text-xs text-slate-500">
                                    Hiện chưa có sản phẩm trong nhóm ưu đãi này.
                                </div>
                            @endif
                        </div>

                        <div class="text-center pt-1">
                            <a href="{{ $block['shop_url'] }}"
                               class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-white border text-xs font-extrabold transition-colors shadow-2xs {{ $t['more_btn'] }}">
                                <span>Xem thêm {{ $block['short_label'] }} ưu đãi HSSV</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endforeach

        <!-- ==================== 7. THU CŨ LÊN ĐỜI CHO HSSV ==================== -->
        <section id="edu-tradein" class="scroll-mt-36 space-y-5">
            <!-- Banner: Thu Cũ Lên Đời (Inspired by CellphoneS "Thu Bất Chấp - 3 Bước") -->
            <div class="rounded-3xl bg-gradient-to-br from-slate-950 via-blue-950 to-slate-900 text-white p-6 sm:p-8 border border-slate-800 shadow-lg space-y-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div class="space-y-2 max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/20 border border-amber-400/35 text-amber-300 text-[10px] font-extrabold uppercase tracking-wider">
                            <i class="fa-solid fa-arrows-rotate"></i>
                            <span>THU CŨ ĐỔI MỚI CHO HSSV</span>
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-black tracking-tight">
                            Thu Cũ Giá Cao — Trợ Giá Lên Đời Đến <span class="text-amber-400">3.000.000đ</span>
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                            Đổi ngay điện thoại, laptop hoặc tablet cũ sang thiết bị mới phục vụ năm học mới. Minh bạch báo giá trực tuyến, không ép giá.
                        </p>
                    </div>
                    <a href="{{ route('trade-in.index') }}"
                       class="shrink-0 inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs sm:text-sm font-black shadow-md transition-colors">
                        <i class="fa-solid fa-calculator"></i>
                        <span>Định giá máy cũ ngay</span>
                    </a>
                </div>

                <!-- 3-Step Trade-In Flow -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 pt-2 border-t border-white/10">
                    <div class="rounded-2xl bg-white/5 border border-white/10 p-4 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-full bg-blue-600 text-white text-xs font-black flex items-center justify-center shrink-0">1</span>
                        <div>
                            <p class="text-xs font-extrabold text-white">Định giá online &amp; chọn máy lên đời</p>
                            <p class="text-[11px] text-slate-300 mt-0.5">Ước tính giá thu cũ tức thì trong 30 giây tại trang Thu cũ đổi mới.</p>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white/5 border border-white/10 p-4 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-full bg-blue-600 text-white text-xs font-black flex items-center justify-center shrink-0">2</span>
                        <div>
                            <p class="text-xs font-extrabold text-white">Kiểm tra thực tế tại chi nhánh (5 phút)</p>
                            <p class="text-[11px] text-slate-300 mt-0.5">Kỹ thuật viên D&amp;D kiểm định minh bạch và chốt mức trợ giá cao nhất.</p>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white/5 border border-white/10 p-4 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-full bg-emerald-500 text-slate-950 text-xs font-black flex items-center justify-center shrink-0">3</span>
                        <div>
                            <p class="text-xs font-extrabold text-white">Nhận máy mới + áp thêm ưu đãi HSSV</p>
                            <p class="text-[11px] text-slate-300 mt-0.5">Trừ thẳng tiền vào đơn hàng hoặc nhận voucher giảm giá 1 lần cực tiện lợi.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================== 8. THỂ LỆ BACK TO SCHOOL (EXPANDABLE) & CÂU HỎI THƯỜNG GẶP ==================== -->
        <section id="edu-faq" class="scroll-mt-36 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Collapsible Guide Card (Inspired by CellphoneS expandable SEO/Rule article) -->
            <div class="lg:col-span-7 rounded-3xl bg-white border border-slate-200/90 p-6 shadow-2xs space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-blue-600">Thông tin chương trình</span>
                        <h2 class="text-lg sm:text-xl font-black text-slate-900 mt-0.5">
                            Thể Lệ Ưu Đãi HSSV Quanh Năm &amp; Sự Kiện Back To School
                        </h2>
                    </div>
                </div>

                <div class="space-y-3 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    <p>
                        Tại <strong>D&amp;D Store</strong>, quyền lợi giáo dục được tách thành <strong>2 tầng rõ ràng</strong>: (1) <strong>Ưu đãi HSSV D&amp;D Edu</strong> mở xuyên suốt <strong>quanh năm 24/7</strong> cho mọi Học sinh THPT, Sinh viên ĐH/CĐ đã xác minh; và (2) <strong>Sự kiện Back to School</strong> tự động diễn ra từ <strong>01/08 đến 31/10 hàng năm</strong> dành riêng cho <strong>Tân sinh viên (Năm nhất)</strong>.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
                            <p class="text-xs font-extrabold text-slate-900 mb-1">1. Ưu đãi HSSV quanh năm</p>
                            <p class="text-[11px] text-slate-600">Áp dụng 24/7 cho mọi Học sinh – Sinh viên và Tân sinh viên đã xác minh D&amp;D Student.</p>
                        </div>
                        <div class="rounded-xl bg-indigo-50/70 border border-indigo-200/80 p-3.5">
                            <p class="text-xs font-extrabold text-indigo-950 mb-1">2. Back to School (01/08 – 31/10)</p>
                            <p class="text-[11px] text-indigo-800">Độc quyền Tân sinh viên năm nhất (có giấy báo trúng tuyển / thẻ SV khóa mới).</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
                            <p class="text-xs font-extrabold text-slate-900 mb-1">3. Đặc quyền bảo hành</p>
                            <p class="text-[11px] text-slate-600">Lỗi 1 đổi 1 trong 30 ngày, hỗ trợ cài phần mềm học tập và vệ sinh máy định kỳ miễn phí.</p>
                        </div>
                    </div>

                    <div x-show="guideExpanded" x-cloak class="space-y-3 pt-2 border-t border-slate-100">
                        <h3 class="text-sm font-extrabold text-slate-900">Gợi ý chọn thiết bị chuẩn theo ngành học</h3>
                        <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm text-slate-600">
                            <li><strong>Khối Kinh tế · Ngôn ngữ · Luật:</strong> Ưu tiên Laptop mỏng nhẹ dưới 1.4kg, pin trâu 8-12 giờ, RAM tối thiểu 16GB để mở mượt nhiều tab tài liệu và thuyết trình.</li>
                            <li><strong>Khối Công nghệ thông tin (CNTT):</strong> Nên chọn CPU đa nhân mạnh (Intel Core Ultra / AMD Ryzen 7 / Apple Silicon), RAM 16GB–32GB, SSD NVMe từ 512GB.</li>
                            <li><strong>Khối Thiết kế đồ họa · Kiến trúc · Truyền thông:</strong> Chọn Laptop có GPU rời RTX và màn hình chuẩn màu 100% sRGB / DCI-P3, kết hợp Tablet + bút cảm ứng để phác thảo nhanh.</li>
                        </ul>
                        <p class="text-xs text-slate-500">
                            Mức giá HSSV hiển thị trên trang là giá dự kiến sau khi áp dụng mã giảm giá tương ứng. Bạn có thể bấm nút sao chép mã tại mục <strong>Kho Voucher HSSV</strong> và áp dụng trực tiếp khi thanh toán.
                        </p>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="button"
                            @click="guideExpanded = !guideExpanded"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors cursor-pointer">
                        <span x-text="guideExpanded ? 'Thu gọn nội dung' : 'Xem thêm hướng dẫn chọn máy theo ngành'"></span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="guideExpanded ? 'rotate-180' : ''"></i>
                    </button>
                </div>
            </div>

            <!-- FAQ Accordion + Ask AI Box -->
            <div class="lg:col-span-5 rounded-3xl bg-white border border-slate-200/90 p-6 shadow-2xs space-y-4">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Giải đáp thắc mắc</span>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900 mt-0.5">Câu Hỏi Thường Gặp (FAQ)</h2>
                </div>

                <div class="divide-y divide-slate-100">
                    <div class="py-3">
                        <button type="button" @click="openFaq = openFaq === 1 ? 0 : 1"
                                class="w-full flex items-center justify-between gap-2 text-left text-xs font-bold text-slate-900 cursor-pointer">
                            <span>Tân sinh viên chưa có thẻ sinh viên có được nhận ưu đãi không?</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform" :class="openFaq === 1 ? 'rotate-180' : ''"></i>
                        </button>
                        <p x-show="openFaq === 1" x-cloak class="mt-2 text-xs text-slate-600 leading-relaxed">
                            Có! Bạn chỉ cần xuất trình giấy báo trúng tuyển hoặc biên lai đóng học phí học kỳ gần nhất kèm CCCD là được hưởng đầy đủ mức giảm giá HSSV.
                        </p>
                    </div>

                    <div class="py-3">
                        <button type="button" @click="openFaq = openFaq === 2 ? 0 : 2"
                                class="w-full flex items-center justify-between gap-2 text-left text-xs font-bold text-slate-900 cursor-pointer">
                            <span>Có thể kết hợp mã HSSV với Thu cũ đổi mới không?</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform" :class="openFaq === 2 ? 'rotate-180' : ''"></i>
                        </button>
                        <p x-show="openFaq === 2" x-cloak class="mt-2 text-xs text-slate-600 leading-relaxed">
                            Có thể áp dụng linh hoạt theo từng sản phẩm và chương trình tại thời điểm mua. Bạn hãy ước tính trước tại trang Thu cũ đổi mới hoặc nhờ Trợ lý AI gợi ý phương án tiết kiệm nhất.
                        </p>
                    </div>

                    <div class="py-3">
                        <button type="button" @click="openFaq = openFaq === 3 ? 0 : 3"
                                class="w-full flex items-center justify-between gap-2 text-left text-xs font-bold text-slate-900 cursor-pointer">
                            <span>Mua online trên website có được áp dụng ưu đãi HSSV không?</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform" :class="openFaq === 3 ? 'rotate-180' : ''"></i>
                        </button>
                        <p x-show="openFaq === 3" x-cloak class="mt-2 text-xs text-slate-600 leading-relaxed">
                            Hoàn toàn được! Bạn chỉ cần sao chép mã tại Kho Voucher HSSV ở trên và nhập trực tiếp tại bước Giỏ hàng hoặc Thanh toán, hệ thống sẽ tự động trừ tiền ngay.
                        </p>
                    </div>

                    <div class="py-3">
                        <button type="button" @click="openFaq = openFaq === 4 ? 0 : 4"
                                class="w-full flex items-center justify-between gap-2 text-left text-xs font-bold text-slate-900 cursor-pointer">
                            <span>Chưa biết chọn cấu hình nào phù hợp với ngân sách?</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform" :class="openFaq === 4 ? 'rotate-180' : ''"></i>
                        </button>
                        <p x-show="openFaq === 4" x-cloak class="mt-2 text-xs text-slate-600 leading-relaxed">
                            Hãy bấm nút <strong>Hỏi Trợ lý AI</strong> bên dưới và nhập ngành học + tầm giá (ví dụ: “Laptop cho sinh viên CNTT dưới 20 triệu”), AI sẽ so sánh và gợi ý ngay các mẫu đang có sẵn hàng.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl bg-blue-50 border border-blue-200/80 p-4 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-extrabold text-slate-900">Cần tư vấn nhanh theo ngành học?</p>
                        <p class="text-[11px] text-slate-600">Trợ lý AI D&amp;D phản hồi tức thì 24/7.</p>
                    </div>
                    <button type="button"
                            onclick="if (window.DndAI) { window.DndAI.openChat(); }"
                            class="shrink-0 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i>
                        <span>Hỏi AI ngay</span>
                    </button>
                </div>
            </div>
        </section>

    </div>
</div>

@push('scripts')
<script>
(function initEduCampaignCountdown() {
    const boxes = document.querySelectorAll('[data-edu-countdown-end]');
    if (boxes.length === 0) return;

    function pad(n) {
        return String(Math.max(0, n)).padStart(2, '0');
    }

    function tick() {
        const now = Date.now();
        boxes.forEach((box) => {
            const target = Date.parse(box.getAttribute('data-edu-countdown-end') || '');
            if (Number.isNaN(target)) return;
            const diff = Math.max(0, Math.floor((target - now) / 1000));
            const days = Math.floor(diff / 86400);
            const hours = Math.floor((diff % 86400) / 3600);
            const mins = Math.floor((diff % 3600) / 60);
            const secs = diff % 60;

            const dEl = box.querySelector('.edu-cd-days');
            const hEl = box.querySelector('.edu-cd-hours');
            const mEl = box.querySelector('.edu-cd-mins');
            const sEl = box.querySelector('.edu-cd-secs');

            if (dEl) dEl.textContent = pad(days);
            if (hEl) hEl.textContent = pad(hours);
            if (mEl) mEl.textContent = pad(mins);
            if (sEl) sEl.textContent = pad(secs);
        });
    }

    tick();
    setInterval(tick, 1000);
})();
</script>
@endpush
@endsection
