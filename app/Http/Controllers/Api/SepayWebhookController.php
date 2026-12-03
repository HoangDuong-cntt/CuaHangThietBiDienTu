<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SepayPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SepayWebhookController extends Controller
{
    public function __construct(private readonly SepayPaymentService $sepayPaymentService) {}

    public function receive(Request $request): JsonResponse
    {
        $secret = (string) config('services.sepay.webhook_secret');
        $timestamp = $request->header('X-SePay-Timestamp');
        $signature = $request->header('X-SePay-Signature');
        $rawBody = $request->getContent();

        if ($secret === '') {
            return response()->json(['success' => false, 'message' => 'Webhook is not configured.'], 503);
        }

        if (
            ! is_string($timestamp)
            || ! ctype_digit($timestamp)
            || abs(now()->timestamp - (int) $timestamp) > 300
            || ! is_string($signature)
            || ! preg_match('/^sha256=[a-f0-9]{64}$/i', $signature)
        ) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook signature.'], 401);
        }

        $expectedSignature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        if (! hash_equals($expectedSignature, strtolower($signature))) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['success' => false, 'message' => 'Invalid JSON payload.'], 400);
        }

        $validator = Validator::make($payload, [
            'id' => ['required', 'integer', 'min:1'],
            'gateway' => ['nullable', 'string', 'max:100'],
            'accountNumber' => ['required', 'string', 'max:100'],
            'transferType' => ['required', 'in:in,out'],
            'transferAmount' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'content' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'referenceCode' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook payload.'], 422);
        }

        $result = $this->sepayPaymentService->processIncoming($validator->validated());

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
        ], $result['http_status']);
    }
}
