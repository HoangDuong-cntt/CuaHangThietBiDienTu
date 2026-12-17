@extends('layouts.admin')

@section('title', 'Duyệt xác minh HSSV (D&D Student)')

@section('content')
<div class="space-y-6"
     x-data="{
        previewImage: '',
        previewTitle: '',
        approveModalOpen: false,
        approveAction: '',
        approveStudentName: '',
        approveStudentType: 'regular',
        approveAdmissionYear: '{{ now()->year }}',
        rejectModalOpen: false,
        rejectAction: '',
        rejectStudentName: '',
        rejectReason: '',
        openPreview(url, title) {
            this.previewImage = url;
            this.previewTitle = title;
        },
        openApprove(action, name, studentType, admissionYear) {
            this.approveAction = action;
            this.approveStudentName = name;
            this.approveStudentType = studentType || 'regular';
            this.approveAdmissionYear = admissionYear ? String(admissionYear) : '{{ now()->year }}';
            this.approveModalOpen = true;
        },
        openReject(action, name) {
            this.rejectAction = action;
            this.rejectStudentName = name;
            this.rejectReason = '';
            this.rejectModalOpen = true;
        }
     }">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 flex items-center gap-2.5">
                <span>Duyệt Xác Minh Học Sinh - Sinh Viên</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    D&amp;D STUDENT
                </span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Kiểm duyệt hồ sơ thẻ HSSV / giấy báo nhập học để mở khóa Kho Voucher ưu đãi HSSV chính chủ.
            </p>
        </div>
        <a href="{{ route('admin.coupons.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold">
            <span>Quản lý Voucher HSSV</span>
        </a>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-medium text-amber-600">Chờ duyệt</span>
            <p class="mt-2 text-2xl font-bold text-amber-600 font-mono">{{ $stats['pending'] }}</p>
        </div>
        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-medium text-emerald-600">Đang hiệu lực</span>
            <p class="mt-2 text-2xl font-bold text-emerald-600 font-mono">{{ $stats['approved'] }}</p>
        </div>
        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-medium text-rose-600">Bị từ chối</span>
            <p class="mt-2 text-2xl font-bold text-rose-600 font-mono">{{ $stats['rejected'] }}</p>
        </div>
        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-medium text-slate-500">Tổng hồ sơ</span>
            <p class="mt-2 text-2xl font-bold text-slate-900 font-mono">{{ $stats['total'] }}</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.student-verifications.index') }}"
              class="w-full flex flex-col lg:flex-row lg:items-center gap-3">
            <!-- Search Input -->
            <div class="relative flex-1 min-w-0 w-full">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Tìm theo tên, email, SĐT, tên trường, MSSV..."
                       class="w-full !min-h-[38px] !pl-9 !pr-3 !py-2 rounded-lg bg-white border border-slate-300 text-slate-800 text-xs placeholder:text-slate-400 focus:outline-none focus:border-blue-500">
            </div>

            <!-- Student Type Filter -->
            <div class="w-full lg:w-52 shrink-0">
                <select name="student_type"
                        onchange="this.form.submit()"
                        class="w-full !min-h-[38px] !px-3 !py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs focus:outline-none focus:border-blue-500">
                    <option value="all" @selected(($studentTypeFilter ?? 'all') === 'all')>-- Tất cả đối tượng --</option>
                    <option value="regular" @selected(($studentTypeFilter ?? 'all') === 'regular')>Học sinh – Sinh viên</option>
                    <option value="freshman" @selected(($studentTypeFilter ?? 'all') === 'freshman')>Tân sinh viên (Năm nhất)</option>
                </select>
            </div>

            <!-- Method Filter -->
            <div class="w-full lg:w-48 shrink-0">
                <select name="method"
                        onchange="this.form.submit()"
                        class="w-full !min-h-[38px] !px-3 !py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs focus:outline-none focus:border-blue-500">
                    <option value="all" @selected(($methodFilter ?? 'all') === 'all')>-- Tất cả hình thức --</option>
                    <option value="id_card" @selected(($methodFilter ?? 'all') === 'id_card')>Thẻ HSSV / Giấy báo</option>
                    <option value="edu_email" @selected(($methodFilter ?? 'all') === 'edu_email')>Email trường (.edu)</option>
                </select>
            </div>

            <!-- Status Filter -->
            <div class="w-full lg:w-44 shrink-0">
                <select name="status"
                        onchange="this.form.submit()"
                        class="w-full !min-h-[38px] !px-3 !py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs focus:outline-none focus:border-blue-500">
                    <option value="all" @selected($statusFilter === 'all')>-- Tất cả trạng thái --</option>
                    <option value="pending" @selected($statusFilter === 'pending')>Chờ duyệt</option>
                    <option value="approved" @selected($statusFilter === 'approved')>Đã xác minh</option>
                    <option value="rejected" @selected($statusFilter === 'rejected')>Bị từ chối</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                        class="w-full lg:w-auto h-[38px] px-4 rounded-lg bg-slate-900 hover:bg-blue-600 text-white text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer">
                    Lọc hồ sơ
                </button>
                @if($search !== '' || $statusFilter !== 'all' || ($methodFilter ?? 'all') !== 'all' || ($studentTypeFilter ?? 'all') !== 'all')
                    <a href="{{ route('admin.student-verifications.index') }}"
                       class="h-[38px] px-3 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-slate-900 text-xs font-semibold inline-flex items-center whitespace-nowrap">
                        Đặt lại
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th class="py-3 px-4">Khách hàng</th>
                        <th class="py-3 px-4">Đối tượng</th>
                        <th class="py-3 px-4">Trường &amp; Thông tin</th>
                        <th class="py-3 px-4">Hình thức / Minh chứng</th>
                        <th class="py-3 px-4 text-center">Trạng thái</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($verifications as $item)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-900">{{ $item->user?->name ?? 'N/A' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $item->user?->email }}</p>
                                @if($item->user?->phone)
                                    <p class="text-[11px] text-slate-400 font-mono">{{ $item->user->phone }}</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($item->isFreshman())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200 text-[11px] font-bold whitespace-nowrap">
                                        Tân sinh viên{{ $item->admission_year ? ' - Khóa '.$item->admission_year : '' }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-semibold whitespace-nowrap">
                                        HSSV thường
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 space-y-0.5">
                                <p class="font-semibold text-slate-900">{{ $item->school_name }}</p>
                                @if($item->student_code)
                                    <p class="text-[11px] text-slate-600">MSSV: <span class="font-mono font-bold">{{ $item->student_code }}</span></p>
                                @endif
                                @if($item->edu_email)
                                    <p class="text-[11px] text-blue-700 font-mono">{{ $item->edu_email }}</p>
                                @endif
                                @if($item->rejection_reason)
                                    <p class="text-[11px] text-rose-600">Lý do từ chối: {{ $item->rejection_reason }}</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="text-[11px] font-semibold text-slate-700">{{ $item->methodLabel() }}</p>
                                @if($item->cardImageUrl())
                                    <button type="button"
                                            @click="openPreview(@js($item->cardImageUrl()), @js(($item->user?->name ?? '').' — '.$item->school_name))"
                                            class="mt-1 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[11px] font-bold cursor-pointer">
                                        <span>Xem ảnh thẻ HSSV</span>
                                    </button>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($item->status === \App\Models\StudentVerification::STATUS_APPROVED)
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                        {{ $item->statusLabel() }}
                                    </span>
                                    @if($item->expires_at)
                                        <p class="text-[10px] text-slate-400 mt-1">HSD: {{ $item->expires_at->format('d/m/Y') }}</p>
                                    @endif
                                @elseif($item->status === \App\Models\StudentVerification::STATUS_REJECTED)
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold">
                                        Bị từ chối
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                                        Chờ duyệt
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                    @if($item->status === \App\Models\StudentVerification::STATUS_PENDING)
                                        <button type="button"
                                                @click="openApprove(@js(route('admin.student-verifications.approve', $item)), @js($item->user?->name ?? 'Khách hàng'), @js($item->student_type ?? 'regular'), @js($item->admission_year))"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                            Phê duyệt
                                        </button>
                                        <button type="button"
                                                @click="openReject(@js(route('admin.student-verifications.reject', $item)), @js($item->user?->name ?? 'Khách hàng'))"
                                                class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer">
                                            Từ chối
                                        </button>
                                    @elseif($item->status === \App\Models\StudentVerification::STATUS_APPROVED)
                                        <button type="button"
                                                @click="openApprove(@js(route('admin.student-verifications.approve', $item)), @js($item->user?->name ?? 'Khách hàng'), @js($item->student_type ?? 'regular'), @js($item->admission_year))"
                                                class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold cursor-pointer">
                                            Đổi đối tượng
                                        </button>
                                        <button type="button"
                                                @click="openReject(@js(route('admin.student-verifications.reject', $item)), @js($item->user?->name ?? 'Khách hàng'))"
                                                class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer">
                                            Thu hồi
                                        </button>
                                    @else
                                        <button type="button"
                                                @click="openApprove(@js(route('admin.student-verifications.approve', $item)), @js($item->user?->name ?? 'Khách hàng'), @js($item->student_type ?? 'regular'), @js($item->admission_year))"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 border border-slate-200 hover:border-emerald-200 text-[11px] font-semibold cursor-pointer">
                                            Duyệt lại
                                        </button>
                                    @endif

                                    <form method="POST"
                                          action="{{ route('admin.student-verifications.destroy', $item) }}"
                                          data-confirm="Bạn có chắc chắn muốn xóa hồ sơ xác minh HSSV của {{ $item->user?->name ?? 'khách hàng này' }}? Ảnh thẻ đính kèm (nếu có) cũng sẽ bị xóa vĩnh viễn."
                                          data-confirm-title="Xóa hồ sơ HSSV"
                                          data-confirm-button="Xóa hồ sơ"
                                          data-confirm-variant="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 text-[11px] font-bold transition-colors cursor-pointer">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                Chưa có hồ sơ xác minh Học sinh - Sinh viên nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($verifications->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $verifications->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Phê Duyệt & Điều Chỉnh Đối Tượng HSSV -->
    <div x-show="approveModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @click.self="approveModalOpen = false">
        <div class="max-w-md w-full rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h3 class="text-sm font-bold text-slate-900">Xác nhận phê duyệt hồ sơ HSSV</h3>
                <button type="button" @click="approveModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form :action="approveAction" method="POST" class="p-5 space-y-4">
                @csrf
                @method('PATCH')
                <p class="text-xs text-slate-600">
                    Xác nhận đối tượng ưu đãi cho tài khoản <strong class="text-slate-900" x-text="approveStudentName"></strong> (Admin có thể điều chỉnh lại nếu sinh viên chọn nhầm):
                </p>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Phân loại đối tượng</label>
                        <select name="student_type" x-model="approveStudentType"
                                class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-800">
                            <option value="regular">Học sinh – Sinh viên (Ưu đãi quanh năm)</option>
                            <option value="freshman">Tân sinh viên (Năm nhất · Dùng cả Back to School)</option>
                        </select>
                    </div>
                    <div x-show="approveStudentType === 'freshman'">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Năm nhập học (Khóa)</label>
                        <input type="number" name="admission_year" x-model="approveAdmissionYear" min="2015" max="{{ now()->year + 1 }}"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-mono text-slate-800">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="approveModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold cursor-pointer">Hủy</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">Xác nhận phê duyệt</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Xem Ảnh Thẻ HSSV -->
    <div x-show="previewImage !== ''" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
         @click.self="previewImage = ''">
        <div class="max-w-2xl w-full rounded-2xl bg-white overflow-hidden shadow-2xl">
            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900" x-text="previewTitle"></h3>
                <button type="button" @click="previewImage = ''" class="text-slate-400 hover:text-slate-700 cursor-pointer text-sm font-bold">✕</button>
            </div>
            <div class="p-4 bg-slate-100 flex items-center justify-center max-h-[75vh] overflow-auto">
                <img :src="previewImage" alt="Thẻ HSSV" class="max-w-full max-h-[68vh] rounded-lg shadow-sm object-contain">
            </div>
        </div>
    </div>

    <!-- Modal Từ Chối Hồ Sơ -->
    <div x-show="rejectModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @click.self="rejectModalOpen = false">
        <div class="max-w-md w-full rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h3 class="text-sm font-bold text-slate-900">Từ chối hồ sơ HSSV</h3>
                <button type="button" @click="rejectModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form :action="rejectAction" method="POST" class="p-5 space-y-4">
                @csrf
                @method('PATCH')
                <p class="text-xs text-slate-600">
                    Từ chối hồ sơ của <strong class="text-slate-900" x-text="rejectStudentName"></strong>. Lý do sẽ được gửi thẳng vào thông báo của khách hàng.
                </p>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Lý do từ chối <span class="text-rose-500">*</span></label>
                    <textarea name="rejection_reason" x-model="rejectReason" required maxlength="255" rows="3"
                              placeholder="VD: Ảnh thẻ bị mờ không đọc được tên trường/MSSV, hoặc thẻ đã hết hạn..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:border-rose-500 focus:outline-none"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold cursor-pointer">Hủy</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">Xác nhận từ chối</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
