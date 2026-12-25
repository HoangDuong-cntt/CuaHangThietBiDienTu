<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SocialProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleController extends Controller
{
    public function __construct(private readonly SocialAuthController $socialAuthController) {}

    /**
     * Chuyển hướng người dùng sang trang đăng nhập của Google.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        return $this->socialAuthController->redirect($request, SocialProvider::Google);
    }

    /**
     * Tiếp nhận phản hồi từ Google sau khi người dùng đồng ý cấp quyền.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        return $this->socialAuthController->callback($request, SocialProvider::Google);
    }
}
