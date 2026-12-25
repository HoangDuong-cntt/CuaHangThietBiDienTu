<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly TurnstileService $turnstileService
    ) {}

    /**
     * Hiển thị giao diện đăng nhập.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }

        return view('auth.login', [
            'title' => 'Đăng nhập tài khoản',
            'turnstileEnabled' => $this->turnstileService->isEnabled(),
            'turnstileSiteKey' => $this->turnstileService->siteKey(),
        ]);
    }

    /**
     * Xử lý xác thực đăng nhập.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => "Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$seconds} giây."]);
        }

        if ($this->turnstileService->isEnabled()) {
            $verification = $this->turnstileService->verify(
                (string) $request->input('cf-turnstile-response', ''),
                $request->ip()
            );

            if (! $verification['success']) {
                return back()
                    ->withInput($request->only('email', 'remember'))
                    ->withErrors([
                        'cf-turnstile-response' => $verification['message'] ?? 'Xác minh chống bot thất bại. Vui lòng thử lại.',
                    ]);
            }
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $user = Auth::user();

            // Kiểm tra trạng thái tài khoản có bị khóa không
            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withInput($request->only('email'))
                    ->with('error', 'Tài khoản của bạn đã bị tạm khóa do vi phạm chính sách. Vui lòng liên hệ bộ phận hỗ trợ.');
            }

            $request->session()->regenerate();

            return redirect()->intended('/')->with('success', "Chào mừng trở lại, {$user->name}!");
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Email hoặc mật khẩu không chính xác.']);
    }

    /**
     * Tạo khóa giới hạn tần suất đăng nhập theo email và địa chỉ IP.
     */
    private function throttleKey(LoginRequest $request): string
    {
        return Str::transliterate(Str::lower($request->string('email')->toString()).'|'.$request->ip());
    }

    /**
     * Xử lý đăng xuất an toàn.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Bạn đã đăng xuất tài khoản thành công.');
    }
}
