@extends('layouts.client', ['title' => 'Đăng ký tài khoản - D&D.'])

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-10 px-4 sm:px-6">
    <div class="w-full max-w-[440px]">

        <!-- Compact Card -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
            
            <!-- Brand & Title -->
            <div class="text-center mb-6">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1 group mb-2">
                    <span class="text-2xl font-black tracking-tight text-slate-900 group-hover:text-blue-600 transition-colors">D&D<span class="text-blue-600 font-extrabold text-3xl leading-none">.</span></span>
                </a>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">
                    Đăng ký tài khoản
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Tạo tài khoản để theo dõi đơn và nhận ưu đãi độc quyền
                </p>
            </div>

            <!-- Flash Alert -->
            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            <!-- Social OAuth Buttons -->
            <x-social-login-buttons mode="register" />

            <!-- Divider -->
            <div class="relative flex items-center justify-center mb-4">
                <div class="w-full border-t border-slate-200"></div>
                <span class="absolute bg-white px-2.5 text-[10px] font-medium uppercase tracking-wider text-slate-400">
                    Hoặc điền thông tin
                </span>
            </div>

            <!-- Form -->
            <x-antispam-alert />
            <form action="{{ route('register.post') }}" method="POST" class="space-y-3">
                @csrf

                <!-- Họ và tên -->
                <div>
                    <label for="name" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Họ và tên <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           value="{{ old('name') }}" 
                           required 
                           autofocus
                           placeholder="Nguyễn Văn A"
                           class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm bg-white hover:border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all placeholder:text-slate-400
                                  {{ $errors->has('name') ? 'border-rose-400 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/10' : 'border-slate-200' }}">
                    @error('name')
                        <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email & Số điện thoại (2 cols) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="email" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="email"
                               placeholder="name@email.com"
                               class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm bg-white hover:border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all placeholder:text-slate-400
                                      {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/10' : 'border-slate-200' }}">
                        @error('email')
                            <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Số điện thoại <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel" 
                               id="phone" 
                               name="phone" 
                               value="{{ old('phone') }}" 
                               required 
                               placeholder="0901234567"
                               class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm bg-white hover:border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all placeholder:text-slate-400
                                      {{ $errors->has('phone') ? 'border-rose-400 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/10' : 'border-slate-200' }}">
                        @error('phone')
                            <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Mật khẩu & Nhập lại (2 cols, Native type="password" - ALWAYS MASKED) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Mật khẩu <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   required 
                                   minlength="10"
                                   placeholder="Tối thiểu 10 ký tự"
                                   class="w-full pl-3.5 pr-8 py-2.5 rounded-xl border text-xs sm:text-sm bg-white hover:border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all placeholder:text-slate-400
                                          {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/10' : 'border-slate-200' }}">
                            <button type="button" 
                                    onclick="togglePasswordVisibility('password', this)" 
                                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                    title="Ẩn/Hiện mật khẩu">
                                <i class="fa-regular fa-eye text-xs"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Nhập lại <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   id="password_confirmation" 
                                   name="password_confirmation" 
                                   required 
                                   placeholder="Khớp mật khẩu"
                                   class="w-full pl-3.5 pr-8 py-2.5 rounded-xl border border-slate-200 focus:border-blue-600 focus:ring-2 focus:ring-blue-500/10 text-xs sm:text-sm bg-white hover:border-slate-300 outline-none transition-all placeholder:text-slate-400">
                            <button type="button" 
                                    onclick="togglePasswordVisibility('password_confirmation', this)" 
                                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                    title="Ẩn/Hiện mật khẩu">
                                <i class="fa-regular fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <x-password-requirements input-id="password" />

                <!-- Terms -->
                <div class="pt-1 text-[11px] text-slate-500 leading-relaxed">
                    Bằng việc bấm Đăng ký, bạn đồng ý với 
                    <a href="#" class="font-semibold text-slate-700 hover:text-blue-600 hover:underline">Điều khoản dịch vụ</a> 
                    và 
                    <a href="#" class="font-semibold text-slate-700 hover:text-blue-600 hover:underline">Chính sách bảo mật</a> 
                    của <strong class="text-slate-900">D&D.</strong>
                </div>

                <!-- Cloudflare Turnstile Verification -->
                @php
                    $isTurnstileEnabled = $turnstileEnabled ?? (bool) config('services.turnstile.enabled', true);
                    $resolvedTurnstileSiteKey = $turnstileSiteKey ?? config('services.turnstile.site_key');
                @endphp
                @if ($isTurnstileEnabled)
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
                @endif

                <!-- Submit Button -->
                <button type="submit" class="w-full py-3 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold tracking-wide transition-all shadow-md shadow-blue-600/20 active:scale-[0.99] cursor-pointer mt-1">
                    Đăng ký tài khoản
                </button>
                <x-honeypot suffix="register" />
            </form>

            <!-- Bottom Footnote -->
            <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                <p class="text-xs text-slate-500">
                    Đã có tài khoản? 
                    <a href="{{ route('login') }}" class="font-bold text-blue-600 hover:text-blue-700 hover:underline">
                        Đăng nhập ngay
                    </a>
                </p>
                <x-antispam-badge />
            </div>

        </div>

    </div>
</div>

@if (($turnstileEnabled ?? (bool) config('services.turnstile.enabled', true)))
@push('scripts')
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endpush
@endif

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
