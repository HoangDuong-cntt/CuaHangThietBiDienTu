@extends('layouts.client')

@section('title', 'Tạm giới hạn thao tác - D&D.')

@section('content')
<div class="min-h-[60vh] flex items-center justify-center py-14 px-4 sm:px-6 lg:px-8">
    <div class="max-w-lg w-full rounded-3xl border border-slate-200/80 bg-white/80 p-10 text-center shadow-sm">
        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center mx-auto mb-3">
            <i class="fa-solid fa-shield-halved text-lg"></i>
        </div>
        <h1 class="text-base font-bold text-slate-800">Hệ thống đang tạm giới hạn thao tác</h1>
        <p class="text-xs text-slate-500 mt-1">Vui lòng chờ bộ đếm trên hộp thoại giữa màn hình kết thúc để tiếp tục.</p>
    </div>
</div>
@endsection
