<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SocialProvider;
use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    /**
     * Chuyển hướng người dùng sang trang cấp quyền OAuth của nền tảng đã chọn.
     */
    public function redirect(Request $request, SocialProvider $provider): RedirectResponse
    {
        if (! $provider->isConfigured()) {
            $prefix = $provider->envPrefix();
            $fallbackRoute = $request->user() ? 'profile.edit' : 'login';

            return redirect()->route($fallbackRoute)->with(
                'error',
                "Chức năng đăng nhập {$provider->label()} chưa được cấu hình {$prefix}_CLIENT_ID & {$prefix}_CLIENT_SECRET trong file .env."
            );
        }

        $driver = Socialite::driver($provider->value);
        $scopes = $provider->scopes();

        if ($scopes !== [] && method_exists($driver, 'scopes')) {
            $driver->scopes($scopes);
        }

        return $driver->redirect();
    }

    /**
     * Tiếp nhận phản hồi OAuth callback từ nền tảng bên thứ ba.
     */
    public function callback(Request $request, SocialProvider $provider): RedirectResponse
    {
        $isAuthenticated = $request->user() !== null;
        $fallbackRoute = $isAuthenticated ? 'profile.edit' : 'login';

        if ($request->filled('error')) {
            return redirect()->route($fallbackRoute)->with(
                'error',
                "Bạn đã hủy kết nối với {$provider->label()}."
            );
        }

        if (! $provider->isConfigured()) {
            $prefix = $provider->envPrefix();

            return redirect()->route($fallbackRoute)->with(
                'error',
                "Chức năng đăng nhập {$provider->label()} chưa được cấu hình {$prefix}_CLIENT_ID & {$prefix}_CLIENT_SECRET trong file .env."
            );
        }

        try {
            $socialUser = Socialite::driver($provider->value)->user();
        } catch (Throwable $e) {
            Log::warning('Socialite authentication failed', [
                'provider' => $provider->value,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route($fallbackRoute)->with(
                'error',
                "Không thể xác thực với {$provider->label()}. Vui lòng thử lại sau."
            );
        }

        $providerId = trim((string) $socialUser->getId());
        if ($providerId === '') {
            return redirect()->route($fallbackRoute)->with(
                'error',
                "Không lấy được mã định danh từ {$provider->label()}. Vui lòng thử lại."
            );
        }

        if ($isAuthenticated) {
            return $this->linkToAuthenticatedUser($request->user(), $provider, $socialUser, $providerId);
        }

        return $this->authenticateGuest($request, $provider, $socialUser, $providerId);
    }

    /**
     * Hủy liên kết một nền tảng mạng xã hội khỏi tài khoản đang đăng nhập.
     */
    public function unlink(Request $request, SocialProvider $provider): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $socialAccount = $user->socialAccounts()
            ->where('provider', $provider->value)
            ->first();

        if ($socialAccount === null) {
            return redirect()->route('profile.edit')->with(
                'error',
                "Tài khoản của bạn chưa liên kết với {$provider->label()}."
            );
        }

        DB::transaction(function () use ($user, $provider, $socialAccount): void {
            $socialAccount->delete();

            if ($provider === SocialProvider::Google && $user->google_id !== null) {
                $user->forceFill(['google_id' => null])->save();
            }
        });

        return redirect()->route('profile.edit')->with(
            'success',
            "Đã hủy liên kết tài khoản {$provider->label()} thành công."
        );
    }

    /**
     * Liên kết tài khoản mạng xã hội vào người dùng đang đăng nhập.
     */
    private function linkToAuthenticatedUser(
        User $currentUser,
        SocialProvider $provider,
        SocialiteUser $socialUser,
        string $providerId
    ): RedirectResponse {
        $existingLink = SocialAccount::query()
            ->where('provider', $provider->value)
            ->where('provider_id', $providerId)
            ->first();

        if ($existingLink !== null && $existingLink->user_id !== $currentUser->id) {
            return redirect()->route('profile.edit')->with(
                'error',
                "Tài khoản {$provider->label()} này đã được liên kết với một tài khoản khác."
            );
        }

        $email = $this->normalizeEmail($socialUser->getEmail());
        $socialAvatar = $this->normalizeSocialAvatar($socialUser->getAvatar());
        $userAvatar = $this->normalizeUserAvatar($socialAvatar);

        DB::transaction(function () use ($currentUser, $provider, $providerId, $email, $socialAvatar, $userAvatar): void {
            SocialAccount::query()->updateOrCreate(
                [
                    'user_id' => $currentUser->id,
                    'provider' => $provider->value,
                ],
                [
                    'provider_id' => $providerId,
                    'provider_email' => $email,
                    'avatar' => $socialAvatar,
                ]
            );

            $updates = [];
            if ($provider === SocialProvider::Google && $currentUser->google_id !== $providerId) {
                $updates['google_id'] = $providerId;
            }
            if ($currentUser->avatar === null && $userAvatar !== null) {
                $updates['avatar'] = $userAvatar;
            }

            if ($updates !== []) {
                $currentUser->forceFill($updates)->save();
            }
        });

        return redirect()->route('profile.edit')->with(
            'success',
            "Đã liên kết tài khoản {$provider->label()} thành công!"
        );
    }

    /**
     * Đăng nhập hoặc tự động đăng ký khách hàng mới từ dữ liệu OAuth.
     */
    private function authenticateGuest(
        Request $request,
        SocialProvider $provider,
        SocialiteUser $socialUser,
        string $providerId
    ): RedirectResponse {
        $email = $this->normalizeEmail($socialUser->getEmail());
        $socialAvatar = $this->normalizeSocialAvatar($socialUser->getAvatar());
        $userAvatar = $this->normalizeUserAvatar($socialAvatar);
        $name = $this->resolveDisplayName($socialUser, $provider);

        $existingSocialAccount = SocialAccount::query()
            ->with('user')
            ->where('provider', $provider->value)
            ->where('provider_id', $providerId)
            ->first();

        $user = $existingSocialAccount?->user;

        if ($user === null && $provider === SocialProvider::Google) {
            $user = User::query()->where('google_id', $providerId)->first();
        }

        if ($user === null) {
            if ($email === null) {
                return redirect()->route('login')->with(
                    'error',
                    "Tài khoản {$provider->label()} của bạn không chia sẻ địa chỉ email. Vui lòng cấp quyền email hoặc đăng ký trực tiếp bằng email."
                );
            }

            $user = User::query()->where('email', $email)->first();

            if ($user !== null) {
                if ($user->isStaff() || $user->isAdmin()) {
                    return redirect()->route('login')->with(
                        'error',
                        "Tài khoản quản trị [{$email}] không hỗ trợ tự động liên kết qua {$provider->label()}. Vui lòng đăng nhập bằng mật khẩu."
                    );
                }

                $conflictingLink = $user->socialAccounts()
                    ->where('provider', $provider->value)
                    ->where('provider_id', '!=', $providerId)
                    ->exists();

                if ($conflictingLink) {
                    return redirect()->route('login')->with(
                        'error',
                        "Địa chỉ email {$email} đã liên kết với một tài khoản {$provider->label()} khác."
                    );
                }
            }
        }

        $user = DB::transaction(function () use ($user, $provider, $providerId, $email, $socialAvatar, $userAvatar, $name): User {
            if ($user === null) {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'google_id' => $provider === SocialProvider::Google ? $providerId : null,
                    'avatar' => $userAvatar,
                    'password' => Hash::make(Str::random(32)),
                    'role' => 'customer',
                    'is_active' => true,
                ]);

                $user->forceFill(['email_verified_at' => now()])->save();
            } else {
                $updates = [
                    'avatar' => $user->avatar ?? $userAvatar,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ];

                if ($provider === SocialProvider::Google && $user->google_id === null) {
                    $updates['google_id'] = $providerId;
                }

                $user->forceFill($updates)->save();
            }

            SocialAccount::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'provider' => $provider->value,
                ],
                [
                    'provider_id' => $providerId,
                    'provider_email' => $email,
                    'avatar' => $socialAvatar,
                ]
            );

            return $user;
        });

        if (! $user->is_active) {
            return redirect()->route('login')->with(
                'error',
                'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.'
            );
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended('/')->with(
            'success',
            "Đăng nhập với {$provider->label()} thành công! Xin chào {$user->name}."
        );
    }

    private function normalizeEmail(?string $email): ?string
    {
        if (! is_string($email)) {
            return null;
        }

        $normalized = strtolower(trim($email));

        return $normalized !== '' ? $normalized : null;
    }

    private function normalizeSocialAvatar(?string $avatar): ?string
    {
        if (! is_string($avatar)) {
            return null;
        }

        $trimmed = trim($avatar);

        if ($trimmed === '' || strlen($trimmed) > 500) {
            return null;
        }

        return $trimmed;
    }

    private function normalizeUserAvatar(?string $avatar): ?string
    {
        if ($avatar === null || strlen($avatar) > 255) {
            return null;
        }

        return $avatar;
    }

    private function resolveDisplayName(SocialiteUser $socialUser, SocialProvider $provider): string
    {
        $candidates = [
            $socialUser->getName(),
            $socialUser->getNickname(),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return "{$provider->label()} User";
    }
}
