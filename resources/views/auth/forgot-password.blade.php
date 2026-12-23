@extends('layouts.client', ['title' => 'Quên mật khẩu - D&D.'])

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-10 px-4 sm:px-6">
    <div class="w-full max-w-[420px]">

        <!-- Compact Card -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
            
            <!-- Brand & Icon -->
            <div class="text-center mb-6">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1 group mb-2">
                    <span class="text-2xl font-black tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors">D&D<span class="text-blue-600 font-extrabold text-3xl leading-none">.</span></span>
                </a>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">
                    Quên mật khẩu?
                </h1>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Nhập email đã đăng ký để nhận liên kết khôi phục mật khẩu.
                </p>
            </div>

            <!-- Flash Session Alerts -->
            @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs flex items-start gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            <!-- Form -->
            <x-antispam-alert />
            <form action="{{ route('password.email') }}" method="POST" class="space-y-3.5">
                @csrf
                <x-honeypot suffix="forgot-password" />

                <x-email-state-input
                    id="email"
                    name="email"
                    label="Địa chỉ Email của bạn"
                    :value="old('email', '')"
                    :required="true"
                    :autofocus="true"
                    autocomplete="email"
                    placeholder="name@email.com"
                    help-text="Nhập email để nhận liên kết đặt lại mật khẩu"
                    bad-text="Địa chỉ email chưa đúng định dạng"
                    ok-text="Email hợp lệ, sẵn sàng gửi liên kết"
                    :error="$errors->first('email')"
                />

                <button type="submit" class="w-full py-3 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold tracking-wide transition-all shadow-md shadow-blue-600/20 active:scale-[0.99] cursor-pointer mt-1">
                    Gửi liên kết khôi phục
                </button>
            </form>

            <!-- Bottom Footnote -->
            <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-600 hover:text-blue-600 transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                    <span>Quay lại trang đăng nhập</span>
                </a>
                <x-antispam-badge />
            </div>

        </div>

    </div>
</div>
@endsection
