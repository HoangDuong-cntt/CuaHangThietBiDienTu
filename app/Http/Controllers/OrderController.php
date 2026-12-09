<?php

namespace App\Http\Controllers;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Services\AtomicStockService;
use App\Services\LoyaltyLedgerService;
use App\Services\LoyaltySettings;
use App\Services\OrderLoyaltyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['items.variant.product', 'statusHistories'])
            ->where('user_id', $request->user()->getKey())
            ->latest()
            ->paginate(10);

        return view('store.orders.index', ['orders' => $orders]);
    }

    public function show(
        Request $request,
        string $orderCode,
        OrderLoyaltyService $orderLoyaltyService,
        LoyaltySettings $loyaltySettings,
    ): View {
        $order = Order::query()
            ->with(['items.variant.product', 'items.review', 'statusHistories', 'loyaltyPointTransactions', 'user'])
            ->where('order_code', $orderCode)
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        $bankTransferDetails = $order->payment_method === 'bank_transfer'
            ? StoreSetting::bankTransferDetails()
            : null;
        $redeemedPoints = abs((int) $order->loyaltyPointTransactions->where('type', 'redeem')->sum('points'));
        $earnedTransaction = $order->loyaltyPointTransactions->firstWhere('type', 'earn_pending');
        $earnedPoints = $earnedTransaction ? (int) $earnedTransaction->points : 0;
        $estimatedPoints = ($earnedTransaction === null && $order->status !== 'cancelled')
            ? $orderLoyaltyService->estimatePointsForOrder($order)
            : 0;

        return view('store.orders.show', [
            'order' => $order,
            'bankTransferDetails' => $bankTransferDetails,
            'bankTransferQrUrl' => $bankTransferDetails !== null
                && $bankTransferDetails['qr_image_path'] !== ''
                && Storage::disk('public')->exists($bankTransferDetails['qr_image_path'])
                    ? asset('storage/'.$bankTransferDetails['qr_image_path'])
                    : null,
            'redeemedPoints' => $redeemedPoints,
            'earnedTransaction' => $earnedTransaction,
            'earnedPoints' => $earnedPoints,
            'estimatedPoints' => $estimatedPoints,
            'loyaltyPendingDays' => $loyaltySettings->all()['pending_days'],
        ]);
    }

    public function cancel(Request $request, string $orderCode): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'cancel_reason.required' => 'Vui lòng nhập lý do hủy đơn.',
            'cancel_reason.min' => 'Lý do hủy đơn phải có ít nhất 3 ký tự.',
        ]);

        $order = DB::transaction(function () use ($request, $orderCode, $validated): Order {
            $order = Order::query()
                ->where('order_code', $orderCode)
                ->where('user_id', $request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($order->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Đơn hàng này không còn có thể hủy.',
                ]);
            }

            if ($order->payment_method === 'bank_transfer' && $order->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Đơn hàng đã thanh toán chuyển khoản. Vui lòng liên hệ cửa hàng để được hỗ trợ hủy hoặc hoàn tiền.',
                ]);
            }

            foreach ($order->items()->orderBy('product_variant_id')->get() as $item) {
                ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->lockForUpdate()
                    ->firstOrFail()
                    ->increment('stock_quantity', $item->quantity);
            }

            $isPaidVnpay = $order->payment_method === 'vnpay'
                && $order->payment_status === 'paid';

            $order->forceFill([
                'status' => 'cancelled',
                'cancel_reason' => $validated['cancel_reason'],
                'payment_status' => $isPaidVnpay ? 'refund_pending' : $order->payment_status,
                'version' => ((int) $order->version) + 1,
            ])->save();
            app(LoyaltyLedgerService::class)->refundOrderRedemptions($order);

            if ($order->payment_method === 'vnpay' && $order->payment_status !== 'refund_pending') {
                $order->paymentTransactions()
                    ->where('status', 'pending')
                    ->update(['status' => 'expired']);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => 'cancelled',
                'description' => $validated['cancel_reason'],
                'changed_by' => $request->user()->getKey(),
            ]);

            return $order;
        }, attempts: 3);

        app(AtomicStockService::class)->restoreOrderStock($order, includeBranchKeys: false);

        Mail::to($order->user->email)->queue(new OrderStatusUpdatedMail($order));

        $message = $order->payment_status === 'refund_pending'
            ? 'Đơn hàng đã được hủy. Tiền VNPay đang chờ quản trị viên hoàn tiền.'
            : 'Đơn hàng đã được hủy và tồn kho đã được hoàn lại.';

        return redirect()
            ->route('orders.show', ['orderCode' => $order->order_code])
            ->with('status', $message);
    }

    public function trackingForm(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('orders.index');
        }

        return view('store.orders.track');
    }

    public function warrantyForm(): View
    {
        return view('store.warranty.lookup');
    }

    public function track(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:50'],
            'receiver_phone' => ['required', 'string', 'max:20'],
        ], [
            'order_code.required' => 'Vui lòng nhập mã đơn hàng.',
            'order_code.max' => 'Mã đơn hàng không được vượt quá 50 ký tự.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'receiver_phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
        ]);

        $order = Order::query()
            ->with(['items', 'statusHistories'])
            ->where('order_code', strtoupper($validated['order_code']))
            ->where('receiver_phone', $validated['receiver_phone'])
            ->first();

        if ($order === null) {
            return back()->withErrors([
                'tracking' => 'Không tìm thấy đơn hàng với thông tin đã nhập.',
            ])->withInput($request->only('order_code'));
        }

        return view('store.orders.tracking-result', ['order' => $order]);
    }

    public function warrantyLookup(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:50'],
            'receiver_phone' => ['required', 'string', 'max:20'],
        ], [
            'order_code.required' => 'Vui lòng nhập mã đơn hàng.',
            'order_code.max' => 'Mã đơn hàng không được vượt quá 50 ký tự.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'receiver_phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
        ]);

        $order = Order::query()
            ->with('items')
            ->where('order_code', strtoupper($validated['order_code']))
            ->where('receiver_phone', $validated['receiver_phone'])
            ->first();

        if ($order === null) {
            return back()->withErrors([
                'warranty' => 'Không tìm thấy đơn hàng với thông tin đã nhập.',
            ])->withInput($request->only('order_code'));
        }

        return view('store.warranty.result', ['order' => $order]);
    }
}
