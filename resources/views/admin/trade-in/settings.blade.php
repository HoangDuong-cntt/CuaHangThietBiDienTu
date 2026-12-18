@extends('layouts.admin')

@section('title', 'Quy tắc định giá Thu cũ đổi mới')

@section('content')
@php
    $slotsForJs = [];
    foreach ($rules['appointment_slots'] as $slotKey => $slotLabel) {
        $slotsForJs[] = [
            'key' => (string) $slotKey,
            'label' => (string) $slotLabel,
        ];
    }

    $profilesForJs = [];
    foreach ($profiles as $profileKey => $profile) {
        $questionsJs = [];
        foreach ($profile['questions'] as $qKey => $q) {
            $optsJs = [];
            foreach ($q['options'] as $optKey => $opt) {
                $optsJs[] = [
                    'key' => $optKey,
                    'label' => $opt['label'],
                    'adjustment_percent' => round(((float) $opt['adjustment']) * 100, 2),
                ];
            }
            $questionsJs[$qKey] = [
                'title' => $q['title'],
                'default' => $q['default'],
                'options' => $optsJs,
            ];
        }

        $override = $profile['rules_override'] ?? [];
        $profilesForJs[] = [
            'key' => $profileKey,
            'label' => $profile['label'],
            'is_default' => (bool) ($profile['is_default'] ?? false),
            'lock_label' => $profile['lock_label'],
            'lock_rejection' => $profile['lock_rejection'],
            'rules_override' => [
                'min_ratio_percent' => isset($override['min_ratio']) && $override['min_ratio'] !== null ? round(((float) $override['min_ratio']) * 100, 2) : '',
                'max_ratio_percent' => isset($override['max_ratio']) && $override['max_ratio'] !== null ? round(((float) $override['max_ratio']) * 100, 2) : '',
                'rounding_step' => isset($override['rounding_step']) && $override['rounding_step'] !== null ? (int) $override['rounding_step'] : '',
                'min_device_price' => isset($override['min_device_price']) && $override['min_device_price'] !== null ? (int) $override['min_device_price'] : '',
            ],
            'questions' => $questionsJs,
        ];
    }

    $globalRulesForJs = [
        'min_ratio_percent' => round(((float) $rules['min_ratio']) * 100, 2),
        'max_ratio_percent' => round(((float) $rules['max_ratio']) * 100, 2),
        'rounding_step' => (int) $rules['rounding_step'],
        'min_device_price' => (int) $rules['min_device_price'],
        'grade_1_percent' => round(((float) $rules['grade_thresholds']['grade_1']) * 100, 2),
        'grade_2_percent' => round(((float) $rules['grade_thresholds']['grade_2']) * 100, 2),
        'grade_3_percent' => round(((float) $rules['grade_thresholds']['grade_3']) * 100, 2),
        'grade_labels' => $rules['grade_labels'],
    ];
@endphp

<div class="space-y-5" x-data="tradeInSettingsEditor({
    profiles: @js($profilesForJs),
    globalRules: @js($globalRulesForJs),
    categoryMap: @js($categoryProfileMap),
    appointmentSlots: @js($slotsForJs)
})">
    <!-- Thanh tiêu đề + Nút Lưu luôn sẵn sàng -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Quy tắc định giá Thu cũ đổi mới</h1>
            <p class="text-xs text-slate-500 mt-1">
                Chỉnh mức trừ/cộng % theo tình trạng máy và kiểm tra ngay kết quả tính giá ở cột bên phải.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.trade-in.devices.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Bảng giá Thu cũ</span>
            </a>

            <form action="{{ route('admin.trade-in.settings.reset') }}" method="POST"
                  onsubmit="return confirm('Khôi phục toàn bộ quy tắc định giá về mặc định ban đầu?')">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-xs font-semibold cursor-pointer">
                    <i class="fa-solid fa-rotate-left text-[11px]"></i>
                    <span>Mặc định</span>
                </button>
            </form>

            <button type="submit" form="tradeInSettingsForm"
                    class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Lưu thay đổi</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
            @foreach($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Thanh chuyển 3 Tab chính -->
    <div class="inline-flex flex-wrap p-1 rounded-2xl bg-slate-100 border border-slate-200/80 gap-1">
        <button type="button" @click="activeTab = 'profiles'"
                :class="activeTab === 'profiles' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-2">
            <i class="fa-solid fa-percent text-blue-600"></i>
            <span>Bảng % theo loại thiết bị</span>
        </button>
        <button type="button" @click="activeTab = 'categories'"
                :class="activeTab === 'categories' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-2">
            <i class="fa-solid fa-folder-tree text-emerald-600"></i>
            <span>Danh mục áp dụng</span>
        </button>
        <button type="button" @click="activeTab = 'advanced'"
                :class="activeTab === 'advanced' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-2">
            <i class="fa-solid fa-sliders text-amber-600"></i>
            <span>Cài đặt nâng cao & Khung giờ hẹn</span>
        </button>
    </div>

    <form id="tradeInSettingsForm" action="{{ route('admin.trade-in.settings.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="appointment_slots_text" :value="serializedAppointmentSlots()">

        <!-- =================================================================
             TAB 1: BẢNG % THEO LOẠI THIẾT BỊ + MÁY TÍNH THỬ GIÁ STICKY
        ================================================================== -->
        <div x-show="activeTab === 'profiles'" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

            <!-- Cột trái (8/12): Chỉnh bảng % theo loại -->
            <div class="xl:col-span-8 space-y-4">
                <!-- Chọn loại thiết bị + Thêm loại mới -->
                <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-700">Chọn loại thiết bị để chỉnh bảng %:</span>
                        <button type="button" @click="addingProfile = !addingProfile"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold cursor-pointer">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span>Thêm loại mới</span>
                        </button>
                    </div>

                    <div x-show="addingProfile" x-cloak class="flex flex-wrap items-center gap-2 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
                        <input type="text" x-model="newProfileName" @keydown.enter.prevent="addCustomProfile()"
                               placeholder="Nhập tên loại mới (vd: Đồng hồ thông minh, Màn hình...)"
                               class="flex-1 min-w-[200px] px-3 py-1.5 rounded-lg border border-emerald-300 bg-white text-xs outline-none">
                        <button type="button" @click="addCustomProfile()"
                                class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            Tạo ngay
                        </button>
                        <button type="button" @click="addingProfile = false; newProfileName = ''"
                                class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 text-xs font-semibold cursor-pointer">
                            Hủy
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <template x-for="prof in profiles" :key="prof.key">
                            <button type="button"
                                    @click="selectProfile(prof.key)"
                                    :class="activeProfileKey === prof.key ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                    class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1.5">
                                <span x-text="prof.label"></span>
                                <span x-show="!prof.is_default" class="text-[10px] opacity-80">• Tự tạo</span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Nội dung từng loại thiết bị -->
                <template x-for="prof in profiles" :key="prof.key">
                    <div x-show="activeProfileKey === prof.key" class="space-y-4">
                        <!-- 4 nhóm tiêu chí đánh giá -->
                        <template x-for="qKey in ['power', 'screen', 'body', 'accessories']" :key="qKey">
                            <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs space-y-3">
                                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                                    <input type="text"
                                           :name="`profiles[${prof.key}][questions][${qKey}][title]`"
                                           x-model="prof.questions[qKey].title"
                                           class="flex-1 text-sm font-bold text-slate-900 bg-transparent border border-transparent hover:border-slate-200 focus:border-blue-500 focus:bg-white rounded-lg px-2 py-1 outline-none transition-all">
                                    <button type="button" @click="addOption(prof, qKey)"
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer shrink-0">
                                        + Thêm mức
                                    </button>
                                </div>

                                <div class="space-y-2">
                                    <template x-for="(opt, oIdx) in prof.questions[qKey].options" :key="opt.key + '-' + oIdx">
                                        <div class="flex flex-col sm:flex-row sm:items-center gap-2 p-2 rounded-xl bg-slate-50/70 border border-slate-100">
                                            <input type="hidden" :name="`profiles[${prof.key}][questions][${qKey}][options][${oIdx}][key]`" :value="opt.key">

                                            <input type="text"
                                                   :name="`profiles[${prof.key}][questions][${qKey}][options][${oIdx}][label]`"
                                                   x-model="opt.label"
                                                   placeholder="Mô tả tình trạng máy..."
                                                   class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs text-slate-800">

                                            <div class="flex items-center gap-2 shrink-0">
                                                <div class="relative w-24">
                                                    <input type="number" step="0.5" min="-100" max="50"
                                                           :name="`profiles[${prof.key}][questions][${qKey}][options][${oIdx}][adjustment_percent]`"
                                                           x-model.number="opt.adjustment_percent"
                                                           class="w-full pl-2.5 pr-6 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-right font-mono">
                                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">%</span>
                                                </div>

                                                <span class="w-20 text-center px-2 py-1 rounded-lg text-[10px] font-bold shrink-0"
                                                      :class="Number(opt.adjustment_percent) < 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : (Number(opt.adjustment_percent) > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200')"
                                                      x-text="Number(opt.adjustment_percent) < 0 ? ('Trừ ' + Math.abs(Number(opt.adjustment_percent)) + '%') : (Number(opt.adjustment_percent) > 0 ? ('Cộng ' + Number(opt.adjustment_percent) + '%') : 'Giá chuẩn')">
                                                </span>

                                                <button type="button"
                                                        x-show="prof.questions[qKey].options.length > 1"
                                                        @click="removeOption(prof, qKey, oIdx)"
                                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer"
                                                        title="Xóa mức này">
                                                    <i class="fa-solid fa-xmark text-xs"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Khối thu gọn: Tùy chỉnh nâng cao riêng cho loại này -->
                        <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-2xs">
                            <button type="button" @click="showProfileAdvanced = !showProfileAdvanced"
                                    class="w-full px-4 py-3 flex items-center justify-between text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                <span class="flex items-center gap-2">
                                    <i class="fa-solid fa-gear text-slate-400"></i>
                                    <span>Tùy chỉnh nâng cao riêng cho loại này (tên hiển thị, thông báo khóa, làm tròn riêng)</span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[11px] text-slate-400 transition-transform"
                                   :class="showProfileAdvanced ? 'rotate-180' : ''"></i>
                            </button>

                            <div x-show="showProfileAdvanced" x-cloak class="p-4 pt-2 border-t border-slate-100 space-y-4">
                                <div class="flex items-center justify-between" x-show="!prof.is_default">
                                    <span class="text-xs text-slate-500">Loại thiết bị tự tạo có thể xóa nếu không dùng nữa.</span>
                                    <button type="button" @click="removeCustomProfile(prof.key)"
                                            class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold cursor-pointer">
                                        <i class="fa-regular fa-trash-can mr-1"></i>Xóa loại này
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Tên hiển thị</label>
                                        <input type="text" :name="`profiles[${prof.key}][label]`" x-model="prof.label"
                                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Câu cam kết máy không dính khóa</label>
                                        <input type="text" :name="`profiles[${prof.key}][lock_label]`" x-model="prof.lock_label"
                                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Thông báo khi máy dính khóa</label>
                                        <input type="text" :name="`profiles[${prof.key}][lock_rejection]`" x-model="prof.lock_rejection"
                                               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                                    </div>
                                </div>

                                <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200/80 space-y-2.5">
                                    <p class="text-[11px] font-bold text-amber-900">Làm tròn & giá sàn riêng (để trống = dùng theo Cài đặt chung)</p>
                                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                                        <div>
                                            <label class="block text-[10px] font-bold text-amber-800 mb-1">Giữ lại tối thiểu (%)</label>
                                            <input type="number" step="0.5" min="1" max="95"
                                                   :name="`profiles[${prof.key}][rules_override][min_ratio_percent]`"
                                                   x-model="prof.rules_override.min_ratio_percent"
                                                   :placeholder="globalRules.min_ratio_percent + '%'"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-amber-200 bg-white text-xs font-mono">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-amber-800 mb-1">Tối đa (%)</label>
                                            <input type="number" step="0.5" min="5" max="150"
                                                   :name="`profiles[${prof.key}][rules_override][max_ratio_percent]`"
                                                   x-model="prof.rules_override.max_ratio_percent"
                                                   :placeholder="globalRules.max_ratio_percent + '%'"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-amber-200 bg-white text-xs font-mono">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-amber-800 mb-1">Làm tròn (VNĐ)</label>
                                            <input type="text" inputmode="numeric" data-vnd-input
                                                   :name="`profiles[${prof.key}][rules_override][rounding_step]`"
                                                   x-model="prof.rules_override.rounding_step"
                                                   :placeholder="globalRules.rounding_step"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-amber-200 bg-white text-xs font-mono">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-amber-800 mb-1">Giá thu tối thiểu (VNĐ)</label>
                                            <input type="text" inputmode="numeric" data-vnd-input
                                                   :name="`profiles[${prof.key}][rules_override][min_device_price]`"
                                                   x-model="prof.rules_override.min_device_price"
                                                   :placeholder="globalRules.min_device_price"
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-amber-200 bg-white text-xs font-mono">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Cột phải Sticky (4/12): Máy tính thử giá trực tiếp -->
            <div class="xl:col-span-4 xl:sticky xl:top-20">
                <div class="rounded-2xl bg-slate-950 text-white border border-slate-800 p-5 shadow-md space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-800">
                        <div>
                            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                                <i class="fa-solid fa-calculator text-amber-400"></i>
                                <span>Thử tính giá trực tiếp</span>
                            </h2>
                            <p class="text-[11px] text-slate-400 mt-0.5" x-text="'Đang thử cho: ' + (currentProfile()?.label || '')"></p>
                        </div>
                    </div>

                    <!-- Giá máy mẫu -->
                    <div class="space-y-2">
                        <label class="block text-[11px] font-semibold text-slate-300">Giả sử máy đẹp nhất thu giá:</label>
                        <input type="text" inputmode="numeric" data-vnd-input x-model="simMaxPrice"
                               class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-sm font-bold font-mono text-white">
                        <div class="flex gap-1.5">
                            <button type="button" @click="simMaxPrice = '10.000.000'" class="flex-1 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer">10 triệu</button>
                            <button type="button" @click="simMaxPrice = '20.000.000'" class="flex-1 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer">20 triệu</button>
                            <button type="button" @click="simMaxPrice = '30.000.000'" class="flex-1 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer">30 triệu</button>
                        </div>
                    </div>

                    <!-- Chọn tình trạng thử -->
                    <div class="space-y-2.5" x-show="currentProfile()">
                        <template x-if="currentProfile()">
                            <template x-for="qKey in ['power', 'screen', 'body', 'accessories']" :key="'sim-' + qKey">
                                <div>
                                    <label class="block text-[11px] text-slate-400 mb-1 truncate" x-text="currentProfile().questions[qKey].title"></label>
                                    <select x-model="simAnswers[qKey]"
                                            class="w-full px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white">
                                        <template x-for="(opt, idx) in currentProfile().questions[qKey].options" :key="'sim-opt-' + idx">
                                            <option :value="opt.key" x-text="opt.label + ' (' + (opt.adjustment_percent > 0 ? '+' : '') + opt.adjustment_percent + '%)'"></option>
                                        </template>
                                    </select>
                                </div>
                            </template>
                        </template>
                    </div>

                    <!-- Phân tích từng bước -->
                    <div class="rounded-xl bg-slate-900 border border-slate-800 p-4 space-y-2">
                        <div class="flex items-center justify-between text-xs text-slate-400">
                            <span>Tổng cộng/trừ:</span>
                            <strong class="font-mono"
                                    :class="simResult().rawAdjustment < 0 ? 'text-rose-400' : (simResult().rawAdjustment > 0 ? 'text-emerald-400' : 'text-slate-200')"
                                    x-text="(simResult().rawAdjustment > 0 ? '+' : '') + Math.round(simResult().rawAdjustment * 1000) / 10 + '%'"></strong>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-400">
                            <span>Tỷ lệ giữ lại thực tế:</span>
                            <strong class="font-mono text-amber-300" x-text="Math.round(simResult().ratio * 1000) / 10 + '%'"></strong>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-400">
                            <span>Làm tròn theo bước:</span>
                            <strong class="font-mono text-slate-200" x-text="formatVnd(simResult().roundingStep)"></strong>
                        </div>

                        <div class="pt-2.5 mt-1 border-t border-slate-800">
                            <div class="text-[11px] text-slate-400">Giá khách nhận ước tính:</div>
                            <div class="text-2xl font-black text-emerald-400 font-mono mt-0.5" x-text="formatVnd(simResult().price)"></div>
                            <div class="text-[11px] text-blue-300 font-semibold mt-1" x-text="simResult().gradeLabel"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =================================================================
             TAB 2: DANH MỤC ÁP DỤNG
        ================================================================== -->
        <div x-show="activeTab === 'categories'" x-cloak class="rounded-2xl bg-white border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900">Gán bộ tiêu chuẩn cho từng danh mục sản phẩm</h2>
                <p class="text-xs text-slate-500 mt-0.5">Nếu để <strong>Tự động</strong>, hệ thống sẽ tự nhận diện theo tên danh mục (Điện thoại, Laptop, Máy tính bảng, Phụ kiện).</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($categories as $category)
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 flex items-center justify-between gap-3">
                        <span class="text-xs font-bold text-slate-800 truncate">{{ $category->name }}</span>
                        <select name="category_profile_map[{{ $category->id }}]"
                                x-model="categoryMap['{{ $category->id }}']"
                                class="w-52 shrink-0 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700">
                            <option value="">Tự động nhận diện</option>
                            <template x-for="prof in profiles" :key="prof.key">
                                <option :value="prof.key" x-text="prof.label"></option>
                            </template>
                        </select>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- =================================================================
             TAB 3: CÀI ĐẶT NÂNG CAO & KHUNG GIỜ HẸN
        ================================================================== -->
        <div x-show="activeTab === 'advanced'" x-cloak class="space-y-5">
            <section class="rounded-2xl bg-white border border-slate-200 p-5 shadow-2xs space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold text-slate-900">Quy tắc làm tròn & giới hạn giá chung</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Các mức mặc định áp dụng cho toàn bộ loại thiết bị.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tỷ lệ giữ lại tối thiểu (%)</label>
                        <input type="number" step="0.5" min="1" max="95" name="min_ratio_percent"
                               x-model.number="globalRules.min_ratio_percent"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold">
                        <p class="text-[11px] text-slate-400 mt-1">Máy lỗi nặng nhất vẫn giữ ít nhất mức % này.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tỷ lệ tối đa (%)</label>
                        <input type="number" step="0.5" min="10" max="150" name="max_ratio_percent"
                               x-model.number="globalRules.max_ratio_percent"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold">
                        <p class="text-[11px] text-slate-400 mt-1">Trần tối đa sau khi cộng thêm phụ kiện/hộp.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bước làm tròn giá (VNĐ)</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="rounding_step"
                               x-model="globalRules.rounding_step"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold font-mono">
                        <p class="text-[11px] text-slate-400 mt-1">Vd 50.000đ: 18.430.000đ → 18.400.000đ.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Giá thu thấp nhất (VNĐ)</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="min_device_price"
                               x-model="globalRules.min_device_price"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold font-mono">
                        <p class="text-[11px] text-slate-400 mt-1">Giá thu không bao giờ thấp hơn mức này.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">% Đồng bộ giá thu từ kho SP</label>
                        <input type="number" min="10" max="95" name="default_sync_trade_in_percent"
                               value="{{ old('default_sync_trade_in_percent', $rules['default_sync_trade_in_percent']) }}"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">% Trợ giá lên đời mặc định</label>
                        <input type="number" min="0" max="50" name="default_bonus_percent"
                               value="{{ old('default_bonus_percent', $rules['default_bonus_percent']) }}"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Trần trợ giá mặc định (VNĐ)</label>
                        <input type="text" inputmode="numeric" data-vnd-input name="default_max_bonus_amount"
                               value="{{ \App\Support\MoneyFormat::input(old('default_max_bonus_amount', $rules['default_max_bonus_amount'])) }}"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-semibold font-mono">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <h3 class="text-xs font-bold text-slate-800">Phân hạng máy theo % giá trị còn lại (Loại 1 – 4)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-3 gap-2 items-center">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500">Loại 1 từ (%)</label>
                                <input type="number" step="0.5" min="10" max="150" name="grade_1_percent" x-model.number="globalRules.grade_1_percent"
                                       class="w-full mt-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500">Tên hiển thị</label>
                                <input type="text" name="grade_labels[grade_1]" x-model="globalRules.grade_labels.grade_1"
                                       class="w-full mt-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-3 gap-2 items-center">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500">Loại 2 từ (%)</label>
                                <input type="number" step="0.5" min="5" max="150" name="grade_2_percent" x-model.number="globalRules.grade_2_percent"
                                       class="w-full mt-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500">Tên hiển thị</label>
                                <input type="text" name="grade_labels[grade_2]" x-model="globalRules.grade_labels.grade_2"
                                       class="w-full mt-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-3 gap-2 items-center">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500">Loại 3 từ (%)</label>
                                <input type="number" step="0.5" min="1" max="150" name="grade_3_percent" x-model.number="globalRules.grade_3_percent"
                                       class="w-full mt-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500">Tên hiển thị</label>
                                <input type="text" name="grade_labels[grade_3]" x-model="globalRules.grade_labels.grade_3"
                                       class="w-full mt-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-3 gap-2 items-center">
                            <div class="text-xs font-semibold text-slate-500">Còn lại</div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500">Tên hiển thị Loại 4</label>
                                <input type="text" name="grade_labels[grade_4]" x-model="globalRules.grade_labels.grade_4"
                                       class="w-full mt-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Khung giờ hẹn kiểm định dạng dòng trực quan -->
            <section class="rounded-2xl bg-white border border-slate-200 p-5 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Khung giờ hẹn kiểm định tại cửa hàng</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Khách hàng sẽ chọn một trong các khung giờ này khi gửi phiếu thu cũ.</p>
                    </div>
                    <button type="button" @click="addAppointmentSlot()"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        + Thêm khung giờ
                    </button>
                </div>

                <div class="space-y-2">
                    <template x-for="(slot, sIdx) in appointmentSlots" :key="'slot-' + sIdx">
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <div class="col-span-4">
                                <input type="text" x-model="slot.key" placeholder="Vd: 09:00 - 12:00"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-mono">
                            </div>
                            <div class="col-span-7">
                                <input type="text" x-model="slot.label" placeholder="Vd: Buổi sáng (09:00 – 12:00)"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                            </div>
                            <div class="col-span-1 text-right">
                                <button type="button" x-show="appointmentSlots.length > 1" @click="removeAppointmentSlot(sIdx)"
                                        class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        title="Xóa khung giờ">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </div>
    </form>
</div>

<script>
function tradeInSettingsEditor(config) {
    return {
        activeTab: 'profiles',
        showProfileAdvanced: false,
        addingProfile: false,
        profiles: config.profiles || [],
        globalRules: config.globalRules || {},
        categoryMap: config.categoryMap || {},
        appointmentSlots: config.appointmentSlots || [],
        activeProfileKey: (config.profiles && config.profiles[0]) ? config.profiles[0].key : 'phone',
        newProfileName: '',
        simMaxPrice: '20.000.000',
        simAnswers: { power: '', screen: '', body: '', accessories: '' },

        init() {
            if (window.formatVndInput) {
                if (this.globalRules.rounding_step !== null && this.globalRules.rounding_step !== undefined && this.globalRules.rounding_step !== '') {
                    this.globalRules.rounding_step = window.formatVndInput(this.globalRules.rounding_step);
                }
                if (this.globalRules.min_device_price !== null && this.globalRules.min_device_price !== undefined && this.globalRules.min_device_price !== '') {
                    this.globalRules.min_device_price = window.formatVndInput(this.globalRules.min_device_price);
                }
                this.profiles.forEach((p) => {
                    if (p.rules_override) {
                        if (p.rules_override.rounding_step !== null && p.rules_override.rounding_step !== undefined && p.rules_override.rounding_step !== '') {
                            p.rules_override.rounding_step = window.formatVndInput(p.rules_override.rounding_step);
                        }
                        if (p.rules_override.min_device_price !== null && p.rules_override.min_device_price !== undefined && p.rules_override.min_device_price !== '') {
                            p.rules_override.min_device_price = window.formatVndInput(p.rules_override.min_device_price);
                        }
                    }
                });
            }
            this.syncSimulatorChoices();
        },

        currentProfile() {
            return this.profiles.find((p) => p.key === this.activeProfileKey) || this.profiles[0] || null;
        },

        selectProfile(key) {
            this.activeProfileKey = key;
            this.showProfileAdvanced = false;
            this.syncSimulatorChoices();
        },

        syncSimulatorChoices() {
            const prof = this.currentProfile();
            if (!prof) return;
            for (const qKey of ['power', 'screen', 'body', 'accessories']) {
                const opts = prof.questions[qKey]?.options || [];
                const found = opts.find((o) => o.key === this.simAnswers[qKey]);
                this.simAnswers[qKey] = found ? found.key : (opts[0]?.key || '');
            }
        },

        addCustomProfile() {
            const label = (this.newProfileName || '').trim();
            if (!label) return;
            const baseKey = label
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/gi, 'd')
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '_')
                .replace(/^_+|_+$/g, '') || 'custom_type';

            let key = baseKey;
            let suffix = 2;
            while (this.profiles.some((p) => p.key === key)) {
                key = baseKey + '_' + suffix++;
            }

            this.profiles.push({
                key,
                label: 'Tiêu chuẩn ' + label,
                is_default: false,
                lock_label: 'Tôi xác nhận thiết bị không dính khóa tài khoản / bảo mật.',
                lock_rejection: 'Thiết bị còn dính khóa bảo mật hiện không đủ điều kiện thu mua.',
                rules_override: { min_ratio_percent: '', max_ratio_percent: '', rounding_step: '', min_device_price: '' },
                questions: {
                    power: {
                        title: '1. Tình trạng hoạt động & Pin',
                        default: 'perfect',
                        options: [
                            { key: 'perfect', label: 'Hoạt động hoàn hảo', adjustment_percent: 0 },
                            { key: 'minor_issue', label: 'Lỗi nhẹ / pin yếu', adjustment_percent: -15 },
                            { key: 'non_working', label: 'Lỗi nặng / không lên nguồn', adjustment_percent: -50 },
                        ],
                    },
                    screen: {
                        title: '2. Màn hình / Hiển thị / Chức năng chính',
                        default: 'perfect',
                        options: [
                            { key: 'perfect', label: 'Nguyên bản, không lỗi', adjustment_percent: 0 },
                            { key: 'light_scratch', label: 'Trầy xước nhẹ', adjustment_percent: -8 },
                            { key: 'cracked', label: 'Nứt vỡ / lỗi nặng', adjustment_percent: -35 },
                        ],
                    },
                    body: {
                        title: '3. Ngoại hình tổng thể',
                        default: 'perfect',
                        options: [
                            { key: 'perfect', label: 'Đẹp 98–99%', adjustment_percent: 0 },
                            { key: 'light_wear', label: 'Xước nhẹ', adjustment_percent: -5 },
                            { key: 'dented', label: 'Cấn móp / trầy sâu', adjustment_percent: -15 },
                        ],
                    },
                    accessories: {
                        title: '4. Hộp & Phụ kiện đi kèm',
                        default: 'device_only',
                        options: [
                            { key: 'device_only', label: 'Chỉ có thân máy', adjustment_percent: 0 },
                            { key: 'full_box', label: 'Đủ hộp & phụ kiện zin', adjustment_percent: 3 },
                        ],
                    },
                },
            });

            this.newProfileName = '';
            this.addingProfile = false;
            this.selectProfile(key);
        },

        removeCustomProfile(key) {
            if (!confirm('Xóa loại thiết bị tùy chỉnh này?')) return;
            this.profiles = this.profiles.filter((p) => p.key !== key);
            Object.keys(this.categoryMap).forEach((catId) => {
                if (this.categoryMap[catId] === key) {
                    this.categoryMap[catId] = '';
                }
            });
            this.selectProfile(this.profiles[0]?.key || 'phone');
        },

        addOption(prof, qKey) {
            const opts = prof.questions[qKey].options;
            const nextKey = 'opt_' + (opts.length + 1) + '_' + Math.floor(Math.random() * 1000);
            opts.push({
                key: nextKey,
                label: 'Tình trạng mới',
                adjustment_percent: -10,
            });
        },

        removeOption(prof, qKey, idx) {
            if (prof.questions[qKey].options.length <= 1) return;
            prof.questions[qKey].options.splice(idx, 1);
            this.syncSimulatorChoices();
        },

        addAppointmentSlot() {
            this.appointmentSlots.push({
                key: '18:00 - 21:00',
                label: 'Buổi tối muộn (18:00 – 21:00)',
            });
        },

        removeAppointmentSlot(idx) {
            if (this.appointmentSlots.length <= 1) return;
            this.appointmentSlots.splice(idx, 1);
        },

        serializedAppointmentSlots() {
            return this.appointmentSlots
                .filter((s) => (s.key || '').trim() !== '')
                .map((s) => {
                    const k = (s.key || '').trim();
                    const l = (s.label || '').trim() || k;
                    return k === l ? k : `${k} | ${l}`;
                })
                .join('\n');
        },

        simResult() {
            const prof = this.currentProfile();
            if (!prof) {
                return { price: 0, ratio: 0, rawAdjustment: 0, roundingStep: 0, gradeLabel: '' };
            }

            let adj = 0;
            for (const qKey of ['power', 'screen', 'body', 'accessories']) {
                const opts = prof.questions[qKey]?.options || [];
                const chosen = opts.find((o) => o.key === this.simAnswers[qKey]) || opts[0];
                if (chosen) {
                    adj += (Number(chosen.adjustment_percent) || 0) / 100;
                }
            }

            const ov = prof.rules_override || {};
            const minRatio = (ov.min_ratio_percent !== '' && ov.min_ratio_percent !== null ? Number(ov.min_ratio_percent) : Number(this.globalRules.min_ratio_percent || 15)) / 100;
            const maxRatio = (ov.max_ratio_percent !== '' && ov.max_ratio_percent !== null ? Number(ov.max_ratio_percent) : Number(this.globalRules.max_ratio_percent || 100)) / 100;
            const toNum = (val, fallback) => {
                if (val === '' || val === null || val === undefined) return fallback;
                return window.parseVnd ? window.parseVnd(val) : (Number(String(val).replace(/\./g, '')) || fallback);
            };
            const roundingStep = toNum(ov.rounding_step, toNum(this.globalRules.rounding_step, 50000));
            const minPrice = toNum(ov.min_device_price, toNum(this.globalRules.min_device_price, 50000));

            const ratio = Math.max(minRatio, Math.min(maxRatio, Math.round((1 + adj) * 10000) / 10000));
            const maxP = Math.max(0, toNum(this.simMaxPrice, 0));
            const raw = maxP * ratio;
            const rounded = roundingStep <= 1 ? Math.floor(raw) : Math.floor(raw / roundingStep) * roundingStep;
            const finalPrice = maxP > 0 ? Math.max(minPrice, rounded) : 0;

            const g1 = (Number(this.globalRules.grade_1_percent || 95)) / 100;
            const g2 = (Number(this.globalRules.grade_2_percent || 80)) / 100;
            const g3 = (Number(this.globalRules.grade_3_percent || 55)) / 100;
            let gradeKey = 'grade_4';
            if (ratio >= g1) gradeKey = 'grade_1';
            else if (ratio >= g2) gradeKey = 'grade_2';
            else if (ratio >= g3) gradeKey = 'grade_3';

            return {
                price: finalPrice,
                ratio,
                rawAdjustment: adj,
                roundingStep,
                gradeLabel: this.globalRules.grade_labels?.[gradeKey] || gradeKey,
            };
        },

        formatVnd(val) {
            return Math.max(0, Math.round(Number(val) || 0)).toLocaleString('vi-VN') + ' đ';
        }
    };
}
</script>
@endsection
