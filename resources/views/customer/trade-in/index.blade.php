@extends('layouts.client')

@section('title', 'Phiếu Thu Cũ Đổi Mới Của Tôi | D&D Store')

@section('content')
<div class="bg-slate-50 min-h-screen py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Phiếu Thu Cũ Đổi Mới Của Tôi</h1>
                <p class="text-xs text-slate-500 mt-1">Theo dõi tiến độ thẩm định, xác nhận giá chốt và lấy mã Voucher giảm giá 1 lần.</p>
            </div>
            <a href="{{ route('trade-in.index') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs">
                <i class="fa-solid fa-plus"></i>
                <span>Định giá máy mới</span>
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <div class="space-y-4">
            @forelse($requests as $req)
                @php
                    $statusClasses = match ($req->status) {
                        'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'scheduled' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'inspected' => 'bg-violet-50 text-violet-700 border-violet-200',
                        'quote_accepted' => 'bg-teal-50 text-teal-700 border-teal-200',
                        'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                    };
                    $stepNum = match ($req->status) {
                        'pending' => 1,
                        'scheduled' => 2,
                        'inspected', 'quote_accepted' => 3,
                        'completed' => 4,
                        default => 0,
                    };
                    $nextHint = match ($req->status) {
                        'pending' => 'Cửa hàng đã nhận phiếu và sẽ gọi xác nhận lịch hẹn mang máy ra kiểm tra.',
                        'scheduled' => 'Hãy mang thiết bị tới chi nhánh đã hẹn để kỹ thuật viên kiểm tra 5 phút và chốt giá.',
                        'inspected' => 'Kỹ thuật viên đã báo giá chốt! Bấm "Đồng ý giá chốt" nếu bạn hài lòng, hoặc "Từ chối giá" nếu không bán.',
                        'quote_accepted' => 'Bạn đã đồng ý mức giá chốt! Cửa hàng đang hoàn tất và sẽ cấp mã Voucher / chốt đơn cho bạn ngay.',
                        'completed' => $req->issuedCoupon
                            ? 'Đã hoàn tất! Sao chép mã Voucher bên dưới và dán vào bước Giỏ hàng / Thanh toán để trừ tiền trực tiếp.'
                            : 'Đã hoàn tất thu cũ và khấu trừ trực tiếp tại cửa hàng.',
                        'rejected' => 'Bạn đã từ chối mức giá thẩm định chốt.',
                        default => 'Phiếu đã bị hủy.',
                    };
                @endphp
                <article class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-extrabold px-2.5 py-1 rounded-lg bg-slate-900 text-white">{{ $req->request_code }}</span>
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full border {{ $statusClasses }}">{{ $req->statusLabel() }}</span>
                            <span class="text-xs text-slate-400">{{ $req->created_at->format('d/m/Y H:i') }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($req->canCustomerRespondToQuote())
                                <form action="{{ route('customer.trade-in.respond', $req) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="action" value="accept_quote">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                                        Đồng ý giá chốt
                                    </button>
                                </form>
                                <form action="{{ route('customer.trade-in.respond', $req) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="action" value="reject_quote">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                        Từ chối giá
                                    </button>
                                </form>
                            @endif

                            @if($req->canCustomerCancel())
                                <form action="{{ route('customer.trade-in.respond', $req) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                                        Hủy phiếu
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <!-- Next step guidance -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <p class="text-slate-700">
                            <i class="fa-solid fa-circle-info text-blue-500 mr-1.5"></i>{{ $nextHint }}
                        </p>
                        @if($stepNum > 0)
                            <span class="text-[11px] font-mono font-bold text-slate-500 shrink-0">Bước {{ $stepNum }}/4</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div class="space-y-1">
                            <p class="text-slate-400 font-semibold uppercase text-[10px]">Thiết bị thu cũ</p>
                            <p class="text-sm font-bold text-slate-900">{{ $req->deviceDisplayName() }}</p>
                            <p class="text-slate-500">{{ $req->gradeLabel() }}</p>
                            @if($req->device_serial_imei)
                                <p class="font-mono text-[11px] text-slate-500">IMEI/SN: {{ $req->device_serial_imei }}</p>
                            @endif
                        </div>

                        <div class="space-y-1">
                            <p class="text-slate-400 font-semibold uppercase text-[10px]">Hình thức &amp; Lịch hẹn</p>
                            @if($req->targetProduct)
                                <p class="font-bold text-blue-700">Lên đời: {{ $req->targetProduct->name }}</p>
                            @else
                                <p class="font-semibold text-slate-700">Bán đứt máy cũ</p>
                            @endif
                            @if($req->branch)
                                <p class="text-slate-600">Chi nhánh: <strong>{{ $req->branch->name }}</strong></p>
                            @endif
                            @if($req->appointment_date)
                                <p class="text-slate-600">Hẹn: {{ $req->appointment_date->format('d/m/Y') }} {{ $req->appointment_slot ? "({$req->appointment_slot})" : '' }}</p>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            <p class="text-slate-400 font-semibold uppercase text-[10px]">Định giá</p>
                            <p class="text-slate-600">Ước tính: <strong>{{ number_format((float) $req->estimated_total, 0, ',', '.') }} đ</strong></p>
                            @if($req->final_total !== null)
                                <p class="text-emerald-700 font-extrabold text-sm">
                                    Giá chốt: {{ number_format((float) $req->final_total, 0, ',', '.') }} đ
                                </p>
                            @endif
                            @if($req->inspection_note)
                                <p class="text-[11px] text-slate-600 italic">Ghi chú KTV: {{ $req->inspection_note }}</p>
                            @endif
                        </div>
                    </div>

                    @if($req->issuedCoupon)
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold text-emerald-900">
                                    <i class="fa-solid fa-ticket mr-1"></i>
                                    Mã Voucher Thu cũ đổi mới (giảm {{ number_format((float) $req->issuedCoupon->discount_value, 0, ',', '.') }} đ · dùng 1 lần)
                                </p>
                                <p class="text-[11px] text-emerald-700 mt-0.5">
                                    Hiệu lực đến {{ $req->issuedCoupon->expires_at?->format('d/m/Y') }} · Nhập mã này ở bước Giỏ hàng / Thanh toán.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <code class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 font-mono text-sm font-extrabold text-emerald-900">{{ $req->issuedCoupon->code }}</code>
                                <button type="button"
                                        onclick="navigator.clipboard?.writeText('{{ $req->issuedCoupon->code }}'); this.textContent='Đã sao chép!';"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                                    Sao chép
                                </button>
                                <a href="{{ $req->targetProduct ? route('products.show', $req->targetProduct->slug) : route('shop.index') }}"
                                   class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                                    {{ $req->targetProduct ? 'Dùng mã mua máy mới →' : 'Đi mua sắm →' }}
                                </a>
                            </div>
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl bg-white border border-slate-200 p-10 text-center space-y-3">
                    <i class="fa-solid fa-arrows-rotate text-3xl text-slate-300"></i>
                    <p class="text-sm font-bold text-slate-700">Bạn chưa có phiếu thu cũ đổi mới nào.</p>
                    <a href="{{ route('trade-in.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold">
                        Định giá máy cũ ngay
                    </a>
                </div>
            @endforelse
        </div>

        <div>{{ $requests->links() }}</div>
    </div>
</div>
@endsection
