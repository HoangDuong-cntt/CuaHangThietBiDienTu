<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MomoPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly MomoPaymentService $momoPaymentService,
    ) {}

    public function momo(Request $request): JsonResponse
    {
        $result = $this->momoPaymentService->processCallback($request->all());

        return response()->json([
            'message' => $result['accepted'] ? 'success' : 'Invalid callback',
            'resultCode' => $result['accepted'] ? 0 : $result['result_code'],
        ], $result['accepted'] ? 200 : 400);
    }
}
