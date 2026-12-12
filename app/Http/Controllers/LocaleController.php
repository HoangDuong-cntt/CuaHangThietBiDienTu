<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocaleMiddleware;
use App\Services\UiTranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __construct(
        private readonly UiTranslationService $translationService
    ) {}

    /**
     * Chuyển đổi ngôn ngữ toàn hệ thống (vi | en) qua POST hoặc GET.
     */
    public function switch(Request $request, ?string $locale = null): RedirectResponse
    {
        $selected = strtolower(trim((string) ($locale ?? $request->input('locale', 'vi'))));

        if (! in_array($selected, SetLocaleMiddleware::SUPPORTED_LOCALES, true)) {
            $selected = 'vi';
        }

        $request->session()->put('app_locale', $selected);

        $cookie = Cookie::make(
            name: SetLocaleMiddleware::COOKIE_NAME,
            value: $selected,
            minutes: 60 * 24 * 365,
            path: '/',
            httpOnly: false
        );

        return redirect()->back(fallback: route('home'))->withCookie($cookie);
    }

    /**
     * API dịch hàng loạt text động trên giao diện (có cache server) khi chế độ EN đang bật.
     */
    public function translate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'string', Rule::in(['en'])],
            'texts' => ['required', 'array', 'min:1', 'max:80'],
            'texts.*' => ['required', 'string', 'max:600'],
        ]);

        $translations = $this->translationService->translateBatch(
            $validated['texts'],
            (string) $validated['target']
        );

        return response()->json([
            'success' => true,
            'target' => $validated['target'],
            'translations' => $translations,
        ]);
    }
}
