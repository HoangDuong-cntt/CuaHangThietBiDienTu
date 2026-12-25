<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\TurnstileService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly TurnstileService $turnstileService,
    ) {}

    /**
     * Hiển thị giao diện đăng ký tài khoản.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }

        return view('auth.register', [
            'title' => 'Đăng ký tài khoản',
            'turnstileEnabled' => $this->turnstileService->isEnabled(),
            'turnstileSiteKey' => $this->turnstileService->siteKey(),
        ]);
    }

    /**
     * Xử lý đăng ký tài khoản khách hàng mới.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        if ($this->turnstileService->isEnabled()) {
            $verification = $this->turnstileService->verify(
                (string) $request->input('cf-turnstile-response', ''),
                $request->ip(),
            );

            if (! $verification['success']) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'cf-turnstile-response']))
                    ->withErrors([
                        'cf-turnstile-response' => $verification['message'] ?? 'Xác minh chống bot thất bại. Vui lòng thử lại.',
                    ]);
            }
        }

        $user = User::create([
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'phone' => $request->filled('phone') ? $request->string('phone') : null,
            'password' => Hash::make($request->string('password')),
            'role' => 'customer',
            'is_active' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/')->with('success', 'Tạo tài khoản thành công! Chào mừng bạn đến với D&D.');
    }
}
