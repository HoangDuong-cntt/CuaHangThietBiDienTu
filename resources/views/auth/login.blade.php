@extends('layouts.client', ['title' => 'Đăng nhập tài khoản - D&D.'])

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-10 px-4 sm:px-6">
    <div class="w-full max-w-[420px]">

        <!-- Compact Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">

            <!-- Brand & Title -->
            <div class="text-center mb-6">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1 group mb-2">
                    <span class="text-2xl font-black tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors">D&D<span class="text-blue-600 font-extrabold text-3xl leading-none">.</span></span>
                </a>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">
                    Đăng nhập tài khoản
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Nhập email và mật khẩu để tiếp tục mua sắm
                </p>
            </div>

            <!-- Flash Session Alerts -->
            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs flex items-start gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            <!-- Social OAuth Buttons -->
            <x-social-login-buttons mode="login" />

            <!-- Divider -->
            <div class="relative flex items-center justify-center mb-4">
                <div class="w-full border-t border-slate-200"></div>
                <span class="absolute bg-white px-2.5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    Hoặc dùng Email
                </span>
            </div>

            <!-- Form -->
            <x-antispam-alert />
            @php
                $unhandledLoginErrors = collect($errors->getMessages())
                    ->except(['email', 'password', 'cf-turnstile-response', 'spam'])
                    ->flatten();
            @endphp
            @if($unhandledLoginErrors->isNotEmpty())
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1" role="alert">
                    @foreach($unhandledLoginErrors as $unhandledError)
                        <div class="flex items-start gap-2">
                            <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                            <span>{{ $unhandledError }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
            <form action="{{ route('login.post') }}" method="POST" class="space-y-3.5">
                @csrf

                <!-- Email Field -->
                <div>
                    <label for="email" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Địa chỉ Email
                    </label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="email"
                           placeholder="name@email.com"
                           class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm bg-white hover:border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all placeholder:text-slate-400
                                  {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/10' : 'border-slate-200' }}">
                    @error('email')
                        <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Field (Native type="password" - ALWAYS MASKED) -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                            Mật khẩu
                        </label>
                        <a href="{{ route('password.request') }}" class="text-[11px] font-medium text-blue-600 hover:text-blue-700 hover:underline">
                            Quên mật khẩu?
                        </a>
                    </div>
                    <div class="relative">
                        <input type="password"
                               id="password"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border text-xs sm:text-sm bg-white hover:border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all placeholder:text-slate-400
                                      {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/10' : 'border-slate-200' }}">
                        <button type="button"
                                onclick="togglePasswordVisibility('password', this)"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                title="Ẩn/Hiện mật khẩu">
                            <i class="fa-regular fa-eye text-xs"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between pt-0.5">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                        <span class="text-xs text-slate-600">Ghi nhớ đăng nhập</span>
                    </label>
                </div>

                <!-- Cloudflare Turnstile Verification -->
                @php
                    $resolvedTurnstileSiteKey = $turnstileSiteKey ?? config('services.turnstile.site_key');
                @endphp
                <div class="pt-1">
                    <div class="flex justify-center rounded-2xl border p-2.5 bg-slate-50/70 {{ $errors->has('cf-turnstile-response') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200/80' }}">
                        <div class="cf-turnstile"
                             data-sitekey="{{ $resolvedTurnstileSiteKey }}"
                             data-theme="light"
                             data-language="vi"></div>
                    </div>
                    @error('cf-turnstile-response')
                        <p class="text-[11px] text-rose-600 font-medium mt-1.5 flex items-center gap-1.5" role="alert">
                            <i class="fa-solid fa-circle-exclamation shrink-0"></i>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full py-3 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold tracking-wide transition-all shadow-md shadow-blue-600/20 active:scale-[0.99] cursor-pointer mt-1">
                    Đăng nhập tài khoản
                </button>
                <x-honeypot suffix="login" />
            </form>

            <!-- Bottom Footnote -->
            <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                <p class="text-xs text-slate-500">
                    Chưa có tài khoản?
                    <a href="{{ route('register') }}" class="font-bold text-blue-600 hover:text-blue-700 hover:underline">
                        Đăng ký ngay
                    </a>
                </p>
                <x-antispam-badge />
            </div>

        </div>

    </div>
</div>

@push('scripts')
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endpush

<script>
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) {
        icon.className = isPassword ? 'fa-regular fa-eye-slash text-xs' : 'fa-regular fa-eye text-xs';
    }
}
</script>
@endsection
