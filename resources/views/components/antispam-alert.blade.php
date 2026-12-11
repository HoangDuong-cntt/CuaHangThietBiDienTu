@error('spam')
    <div class="mb-4 p-3.5 rounded-2xl bg-gradient-to-r from-rose-50 via-amber-50/70 to-rose-50 border border-rose-200/80 shadow-2xs flex items-start gap-3" role="alert">
        <div class="w-9 h-9 rounded-xl bg-white text-rose-500 border border-rose-200/80 flex items-center justify-center shrink-0 shadow-2xs">
            <i class="fa-solid fa-shield-halved text-sm"></i>
        </div>
        <div class="min-w-0 flex-1 space-y-0.5 text-left">
            <div class="flex items-center gap-1.5">
                <p class="text-xs font-extrabold text-rose-800 leading-tight">Bộ lọc chống spam đã kích hoạt</p>
                <span class="px-1.5 py-0.5 rounded-full bg-rose-100 text-[9px] font-bold uppercase tracking-wider text-rose-700">D&amp;D Shield</span>
            </div>
            <p class="text-[11px] text-rose-700/90 leading-relaxed">{{ $message }}</p>
            <p class="text-[10px] text-slate-500 pt-0.5">Nếu bạn là người dùng thật, hãy tải lại trang và gửi lại thông tin.</p>
        </div>
    </div>
@enderror
