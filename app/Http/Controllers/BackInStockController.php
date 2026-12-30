<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBackInStockSubscriptionRequest;
use App\Models\BackInStockSubscription;
use App\Models\ProductVariant;
use App\Services\BackInStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BackInStockController extends Controller
{
    public function __construct(
        private readonly BackInStockService $backInStockService,
    ) {}

    public function subscribe(StoreBackInStockSubscriptionRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $variant = ProductVariant::query()
            ->with('product')
            ->findOrFail((int) $validated['product_variant_id']);

        $result = $this->backInStockService->subscribe(
            variant: $variant,
            data: [
                'email' => $validated['email'],
                'customer_name' => $validated['customer_name'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'branch_id' => $validated['branch_id'] ?? null,
                'ip_address' => $request->ip(),
            ],
            user: $request->user(),
        );

        /** @var BackInStockSubscription $subscription */
        $subscription = $result['subscription'];

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'already_subscribed' => $result['already_subscribed'],
                'data' => [
                    'id' => $subscription->id,
                    'product_id' => $subscription->product_id,
                    'product_variant_id' => $subscription->product_variant_id,
                    'email' => $subscription->email,
                    'status' => $subscription->status,
                ],
            ], $result['already_subscribed'] ? 200 : 201);
        }

        return back()->with('success', $result['message']);
    }

    public function unsubscribe(string $token): View
    {
        $subscription = BackInStockSubscription::query()
            ->with(['product', 'variant'])
            ->where('unsubscribe_token', trim($token))
            ->first();

        $cancelled = $this->backInStockService->cancelByToken($token);

        if ($subscription !== null) {
            $subscription->refresh();
        }

        return view('store.back-in-stock.unsubscribed', [
            'subscription' => $subscription,
            'cancelled' => $cancelled,
            'variantLabel' => $subscription?->variant !== null
                ? $this->backInStockService->formatVariantLabel($subscription->variant)
                : '',
        ]);
    }
}
