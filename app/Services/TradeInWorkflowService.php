<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Device;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TradeInDevice;
use App\Models\TradeInRequest;
use App\Models\TradeInRequestHistory;
use App\Models\User;
use App\Notifications\TradeInStatusNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TradeInWorkflowService
{
    public function __construct(
        protected TradeInPricingService $pricingService
    ) {}

    /**
     * Tạo phiếu yêu cầu thu cũ mới từ khách hàng (vãng lai hoặc đã đăng nhập).
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photoFiles
     */
    public function createRequest(array $data, ?User $user = null, array $photoFiles = []): TradeInRequest
    {
        $device = ! empty($data['trade_in_device_id'])
            ? TradeInDevice::query()->active()->find((int) $data['trade_in_device_id'])
            : null;

        $customName = isset($data['custom_device_name']) ? trim((string) $data['custom_device_name']) : '';
        if ($device === null && $customName === '') {
            throw new InvalidArgumentException('Vui lòng chọn thiết bị cũ trong bảng giá hoặc nhập tên thiết bị của bạn.');
        }

        $customerDevice = null;
        if ($user !== null && ! empty($data['customer_device_id']) && Schema::hasTable('devices')) {
            $customerDevice = Device::query()
                ->where('id', (int) $data['customer_device_id'])
                ->where('user_id', $user->id)
                ->first();
        }

        $tradeMode = ($data['trade_mode'] ?? TradeInRequest::MODE_UPGRADE) === TradeInRequest::MODE_SELL_ONLY
            ? TradeInRequest::MODE_SELL_ONLY
            : TradeInRequest::MODE_UPGRADE;

        $targetProduct = null;
        $targetVariant = null;
        $targetPrice = null;

        if ($tradeMode === TradeInRequest::MODE_UPGRADE && ! empty($data['target_product_id'])) {
            $targetProduct = Product::query()
                ->where('is_active', true)
                ->find((int) $data['target_product_id']);

            if ($targetProduct !== null) {
                $targetPrice = (float) ($targetProduct->sale_price ?? $targetProduct->base_price);

                if (! empty($data['target_variant_id'])) {
                    $targetVariant = ProductVariant::query()
                        ->where('product_id', $targetProduct->id)
                        ->find((int) $data['target_variant_id']);
                    if ($targetVariant !== null) {
                        $targetPrice = (float) ($targetVariant->sale_price ?? $targetVariant->price ?? $targetPrice);
                    }
                }
            }
        }

        $quote = $this->pricingService->evaluate(
            $device,
            is_array($data['condition'] ?? null) ? $data['condition'] : [],
            $tradeMode,
            $targetPrice,
            isset($data['device_profile']) ? (string) $data['device_profile'] : null
        );

        if (! $quote['eligible']) {
            throw new InvalidArgumentException((string) ($quote['rejection_reason'] ?? 'Thiết bị không đủ điều kiện thu mua.'));
        }

        $storedPhotos = [];
        foreach (array_slice($photoFiles, 0, 4) as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $path = $file->store('trade-in', 'public');
                $storedPhotos[] = '/storage/'.$path;
            }
        }

        $created = DB::transaction(function () use (
            $data,
            $user,
            $customerDevice,
            $device,
            $customName,
            $tradeMode,
            $targetProduct,
            $targetVariant,
            $targetPrice,
            $quote,
            $storedPhotos
        ): TradeInRequest {
            $request = TradeInRequest::create([
                'request_code' => $this->generateRequestCode(),
                'user_id' => $user?->id,
                'customer_device_id' => $customerDevice?->id,
                'trade_in_device_id' => $device?->id,
                'custom_device_name' => $device === null ? $customName : null,
                'device_serial_imei' => isset($data['device_serial_imei']) && trim((string) $data['device_serial_imei']) !== ''
                    ? trim((string) $data['device_serial_imei'])
                    : ($customerDevice?->imei ?: $customerDevice?->serial_number),
                'condition_answers' => $quote['normalized_answers'],
                'condition_grade' => $quote['condition_grade'],
                'photos' => $storedPhotos !== [] ? $storedPhotos : null,
                'trade_mode' => $tradeMode,
                'target_product_id' => $targetProduct?->id,
                'target_variant_id' => $targetVariant?->id,
                'target_product_price' => $targetPrice,
                'estimated_device_price' => $quote['estimated_device_price'],
                'estimated_bonus' => $quote['estimated_bonus'],
                'estimated_total' => $quote['estimated_total'],
                'customer_name' => trim((string) $data['customer_name']),
                'customer_phone' => trim((string) $data['customer_phone']),
                'customer_email' => isset($data['customer_email']) && trim((string) $data['customer_email']) !== ''
                    ? trim((string) $data['customer_email'])
                    : $user?->email,
                'branch_id' => ! empty($data['branch_id']) ? (int) $data['branch_id'] : null,
                'appointment_date' => ! empty($data['appointment_date']) ? $data['appointment_date'] : null,
                'appointment_slot' => ! empty($data['appointment_slot']) ? trim((string) $data['appointment_slot']) : null,
                'customer_note' => isset($data['customer_note']) && trim((string) $data['customer_note']) !== ''
                    ? trim((string) $data['customer_note'])
                    : null,
                'status' => TradeInRequest::STATUS_PENDING,
            ]);

            TradeInRequestHistory::create([
                'trade_in_request_id' => $request->id,
                'actor_id' => $user?->id,
                'from_status' => null,
                'to_status' => TradeInRequest::STATUS_PENDING,
                'note' => 'Khách hàng tạo phiếu yêu cầu định giá thu cũ.',
            ]);

            return $request;
        });

        app(AdminNotificationService::class)->tradeInRequestCreated($created);

        return $created;
    }

    /**
     * Admin / KTV cập nhật thẩm định, chốt giá và hoàn tất (tùy chọn tự sinh Voucher 1 lần).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateByAdmin(TradeInRequest $tradeInRequest, array $data, User $admin): TradeInRequest
    {
        if ($tradeInRequest->isTerminal()) {
            throw new InvalidArgumentException("Phiếu [{$tradeInRequest->request_code}] đã ở trạng thái kết thúc ({$tradeInRequest->statusLabel()}) và không thể chỉnh sửa lại.");
        }

        return DB::transaction(function () use ($tradeInRequest, $data, $admin): TradeInRequest {
            $oldStatus = $tradeInRequest->status;
            $newStatus = (string) ($data['status'] ?? $oldStatus);

            if ($newStatus !== $oldStatus) {
                $allowedTransitions = [
                    TradeInRequest::STATUS_PENDING => [TradeInRequest::STATUS_SCHEDULED, TradeInRequest::STATUS_INSPECTED, TradeInRequest::STATUS_CANCELLED, TradeInRequest::STATUS_REJECTED],
                    TradeInRequest::STATUS_SCHEDULED => [TradeInRequest::STATUS_INSPECTED, TradeInRequest::STATUS_CANCELLED, TradeInRequest::STATUS_REJECTED],
                    TradeInRequest::STATUS_INSPECTED => [TradeInRequest::STATUS_QUOTE_ACCEPTED, TradeInRequest::STATUS_QUOTE_REJECTED, TradeInRequest::STATUS_COMPLETED, TradeInRequest::STATUS_CANCELLED, TradeInRequest::STATUS_REJECTED],
                    TradeInRequest::STATUS_QUOTE_ACCEPTED => [TradeInRequest::STATUS_COMPLETED, TradeInRequest::STATUS_CANCELLED],
                    TradeInRequest::STATUS_QUOTE_REJECTED => [TradeInRequest::STATUS_INSPECTED, TradeInRequest::STATUS_CANCELLED, TradeInRequest::STATUS_REJECTED],
                ];
                $allowedNext = $allowedTransitions[$oldStatus] ?? [];
                if (! in_array($newStatus, $allowedNext, true)) {
                    throw new InvalidArgumentException("Không thể chuyển trạng thái phiếu từ [{$oldStatus}] sang [{$newStatus}].");
                }
            }

            $finalDevicePrice = isset($data['final_device_price']) && $data['final_device_price'] !== ''
                ? max(0.0, (float) $data['final_device_price'])
                : ($tradeInRequest->final_device_price !== null ? (float) $tradeInRequest->final_device_price : null);

            $finalBonus = isset($data['final_bonus']) && $data['final_bonus'] !== ''
                ? max(0.0, (float) $data['final_bonus'])
                : ($tradeInRequest->final_bonus !== null ? (float) $tradeInRequest->final_bonus : 0.0);

            $finalTotal = $finalDevicePrice !== null ? ($finalDevicePrice + $finalBonus) : $tradeInRequest->final_total;

            if ($newStatus === TradeInRequest::STATUS_INSPECTED && ($finalDevicePrice === null || $finalDevicePrice <= 0)) {
                throw new InvalidArgumentException('Vui lòng nhập giá thẩm định thực tế lớn hơn 0 đ trước khi chuyển sang Đã thẩm định.');
            }

            $settlementMethod = isset($data['settlement_method']) && in_array($data['settlement_method'], [
                TradeInRequest::SETTLEMENT_VOUCHER,
                TradeInRequest::SETTLEMENT_STORE_CREDIT,
            ], true)
                ? (string) $data['settlement_method']
                : $tradeInRequest->settlement_method;

            if ($newStatus === TradeInRequest::STATUS_COMPLETED) {
                if ($finalDevicePrice === null) {
                    $finalDevicePrice = (float) $tradeInRequest->estimated_device_price;
                    $finalBonus = (float) $tradeInRequest->estimated_bonus;
                    $finalTotal = $finalDevicePrice + $finalBonus;
                }
                if ((float) $finalTotal <= 0) {
                    throw new InvalidArgumentException('Vui lòng nhập giá chốt lớn hơn 0 đ trước khi hoàn tất phiếu thu cũ.');
                }
                if ($settlementMethod === null) {
                    $settlementMethod = TradeInRequest::SETTLEMENT_STORE_CREDIT;
                }
            }

            $issuedCouponId = $tradeInRequest->issued_coupon_id;
            if (
                $newStatus === TradeInRequest::STATUS_COMPLETED
                && $settlementMethod === TradeInRequest::SETTLEMENT_VOUCHER
                && $issuedCouponId === null
                && (float) $finalTotal > 0
            ) {
                $coupon = $this->issueSingleUseCoupon((float) $finalTotal, $tradeInRequest);
                $issuedCouponId = $coupon->id;
            }

            $inspectionNote = array_key_exists('inspection_note', $data)
                ? (trim((string) ($data['inspection_note'] ?? '')) ?: null)
                : $tradeInRequest->inspection_note;

            $inspectedBy = $tradeInRequest->inspected_by;
            $inspectedAt = $tradeInRequest->inspected_at;
            if (in_array($newStatus, [TradeInRequest::STATUS_INSPECTED, TradeInRequest::STATUS_COMPLETED], true)) {
                $inspectedBy = $admin->id;
                $inspectedAt = $inspectedAt ?? now();
            }

            $tradeInRequest->update([
                'status' => $newStatus,
                'final_device_price' => $finalDevicePrice,
                'final_bonus' => $finalDevicePrice !== null ? $finalBonus : null,
                'final_total' => $finalTotal,
                'settlement_method' => $settlementMethod,
                'inspection_note' => $inspectionNote,
                'branch_id' => array_key_exists('branch_id', $data)
                    ? (($data['branch_id'] !== null && $data['branch_id'] !== '') ? (int) $data['branch_id'] : null)
                    : $tradeInRequest->branch_id,
                'appointment_date' => array_key_exists('appointment_date', $data)
                    ? (($data['appointment_date'] !== null && $data['appointment_date'] !== '') ? $data['appointment_date'] : null)
                    : $tradeInRequest->appointment_date,
                'appointment_slot' => array_key_exists('appointment_slot', $data)
                    ? (($data['appointment_slot'] !== null && trim((string) $data['appointment_slot']) !== '') ? trim((string) $data['appointment_slot']) : null)
                    : $tradeInRequest->appointment_slot,
                'issued_coupon_id' => $issuedCouponId,
                'inspected_by' => $inspectedBy,
                'inspected_at' => $inspectedAt,
            ]);

            $historyNote = trim((string) ($data['history_note'] ?? ''));
            if ($historyNote === '') {
                $historyNote = $oldStatus !== $newStatus
                    ? 'Cập nhật trạng thái sang '.(TradeInRequest::STATUS_LABELS[$newStatus] ?? $newStatus).'.'
                    : 'Cập nhật thông tin thẩm định phiếu thu cũ.';
            }

            TradeInRequestHistory::create([
                'trade_in_request_id' => $tradeInRequest->id,
                'actor_id' => $admin->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'note' => $historyNote,
            ]);

            $tradeInRequest->refresh()->loadMissing(['user', 'issuedCoupon', 'tradeInDevice']);

            if ($tradeInRequest->user !== null && $oldStatus !== $newStatus) {
                $this->notifyCustomer($tradeInRequest);
            }

            return $tradeInRequest;
        });
    }

    /**
     * Khách hàng hủy phiếu hoặc phản hồi báo giá chốt.
     */
    public function respondByCustomer(TradeInRequest $tradeInRequest, User $customer, string $action): TradeInRequest
    {
        $updated = DB::transaction(function () use ($tradeInRequest, $customer, $action): TradeInRequest {
            $oldStatus = $tradeInRequest->status;

            if ($action === 'cancel') {
                if (! $tradeInRequest->canCustomerCancel()) {
                    throw new InvalidArgumentException('Phiếu hiện không thể hủy ở trạng thái này.');
                }

                $tradeInRequest->update(['status' => TradeInRequest::STATUS_CANCELLED]);

                TradeInRequestHistory::create([
                    'trade_in_request_id' => $tradeInRequest->id,
                    'actor_id' => $customer->id,
                    'from_status' => $oldStatus,
                    'to_status' => TradeInRequest::STATUS_CANCELLED,
                    'note' => 'Khách hàng chủ động hủy phiếu thu cũ.',
                ]);

                return $tradeInRequest->refresh();
            }

            if ($action === 'reject_quote') {
                if (! $tradeInRequest->canCustomerRespondToQuote()) {
                    throw new InvalidArgumentException('Phiếu chưa ở trạng thái báo giá chốt.');
                }

                $tradeInRequest->update(['status' => TradeInRequest::STATUS_REJECTED]);

                TradeInRequestHistory::create([
                    'trade_in_request_id' => $tradeInRequest->id,
                    'actor_id' => $customer->id,
                    'from_status' => $oldStatus,
                    'to_status' => TradeInRequest::STATUS_REJECTED,
                    'note' => 'Khách hàng từ chối mức giá thẩm định chốt.',
                ]);

                return $tradeInRequest->refresh();
            }

            if ($action === 'accept_quote') {
                if (! $tradeInRequest->canCustomerRespondToQuote()) {
                    throw new InvalidArgumentException('Phiếu chưa ở trạng thái báo giá chốt.');
                }

                $tradeInRequest->update(['status' => TradeInRequest::STATUS_QUOTE_ACCEPTED]);

                TradeInRequestHistory::create([
                    'trade_in_request_id' => $tradeInRequest->id,
                    'actor_id' => $customer->id,
                    'from_status' => $oldStatus,
                    'to_status' => TradeInRequest::STATUS_QUOTE_ACCEPTED,
                    'note' => 'Khách hàng xác nhận ĐỒNG Ý mức giá chốt. Chờ cửa hàng hoàn tất và quy đổi.',
                ]);

                return $tradeInRequest->refresh();
            }

            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        });

        app(AdminNotificationService::class)->tradeInCustomerResponded($updated, $action);

        return $updated;
    }

    protected function issueSingleUseCoupon(float $discountValue, ?TradeInRequest $tradeInRequest = null): Coupon
    {
        do {
            $code = 'TI'.strtoupper(Str::random(8));
        } while (Coupon::query()->where('code', $code)->exists());

        $payload = [
            'code' => $code,
            'discount_type' => 'fixed_amount',
            'discount_value' => $discountValue,
            'min_order_amount' => 0,
            'max_discount_amount' => null,
            'usage_limit' => 1,
            'usage_limit_per_user' => 1,
            'used_count' => 0,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'is_active' => true,
        ];

        if ($tradeInRequest !== null && Schema::hasColumn('coupons', 'description')) {
            $payload['description'] = 'Voucher thu cũ phiếu '.$tradeInRequest->request_code.' — '.$tradeInRequest->customer_phone;
        }

        return Coupon::create($payload);
    }

    protected function generateRequestCode(): string
    {
        $prefix = 'TI-'.now()->format('Ymd').'-';

        do {
            $code = $prefix.strtoupper(Str::random(4));
        } while (TradeInRequest::query()->where('request_code', $code)->exists());

        return $code;
    }

    protected function notifyCustomer(TradeInRequest $tradeInRequest): void
    {
        $code = $tradeInRequest->request_code;
        $deviceName = $tradeInRequest->deviceDisplayName();

        if ($tradeInRequest->status === TradeInRequest::STATUS_SCHEDULED) {
            $headline = "Đã xác nhận lịch hẹn thu cũ [{$code}]";
            $body = "Cửa hàng đã xác nhận lịch thẩm định thiết bị {$deviceName}. Vui lòng mang máy đến đúng hẹn.";
        } elseif ($tradeInRequest->status === TradeInRequest::STATUS_INSPECTED) {
            $finalFmt = number_format((float) $tradeInRequest->final_total, 0, ',', '.').' đ';
            $headline = "Đã có giá chốt thẩm định [{$code}]";
            $body = "Thiết bị {$deviceName} được chốt giá tổng {$finalFmt}. Vào mục Thu cũ đổi mới để xem chi tiết.";
        } elseif ($tradeInRequest->status === TradeInRequest::STATUS_COMPLETED) {
            $headline = "Hoàn tất thu cũ đổi mới [{$code}]";
            $couponCode = $tradeInRequest->issuedCoupon?->code;
            $body = $couponCode !== null
                ? "Phiếu thu cũ {$deviceName} đã hoàn tất! Mã voucher giảm giá 1 lần của bạn là: {$couponCode} (hiệu lực 30 ngày)."
                : "Phiếu thu cũ {$deviceName} đã được hoàn tất và khấu trừ trực tiếp tại cửa hàng.";
        } else {
            return;
        }

        $tradeInRequest->user->notify(new TradeInStatusNotification($tradeInRequest, $headline, $body));
    }
}
