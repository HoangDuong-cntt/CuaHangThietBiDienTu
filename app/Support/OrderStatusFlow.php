<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Carbon\CarbonInterface;

class OrderStatusFlow
{
    public const MODE_DELIVERY = 'delivery';

    public const MODE_STORE_PICKUP = 'store_pickup';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_IN_TRANSFER = 'in_transfer';

    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';

    public const STATUS_SHIPPING = 'shipping';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    /**
     * @var list<string>
     */
    public const ALL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_IN_TRANSFER,
        self::STATUS_READY_FOR_PICKUP,
        self::STATUS_SHIPPING,
        self::STATUS_DELIVERED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_EXPIRED,
    ];

    /**
     * @var array<string, list<string>>
     */
    private const DELIVERY_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED, self::STATUS_EXPIRED],
        self::STATUS_CONFIRMED => [self::STATUS_SHIPPING, self::STATUS_CANCELLED],
        self::STATUS_SHIPPING => [self::STATUS_DELIVERED],
        self::STATUS_DELIVERED => [self::STATUS_COMPLETED],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
        self::STATUS_EXPIRED => [],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const STORE_PICKUP_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED, self::STATUS_EXPIRED],
        self::STATUS_CONFIRMED => [self::STATUS_READY_FOR_PICKUP, self::STATUS_IN_TRANSFER, self::STATUS_CANCELLED],
        self::STATUS_IN_TRANSFER => [self::STATUS_READY_FOR_PICKUP, self::STATUS_CANCELLED],
        self::STATUS_READY_FOR_PICKUP => [self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_EXPIRED],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
        self::STATUS_EXPIRED => [],
    ];

    /**
     * @var list<string>
     */
    private const LEGACY_GENERIC_LOGS = [
        'Trạng thái đơn hàng được cập nhật.',
        'Đơn hàng được tạo.',
    ];

    /**
     * Xác định hình thức nhận hàng chuẩn hóa cho đơn hàng (tương thích dữ liệu cũ).
     */
    public static function modeFor(?Order $order): string
    {
        if ($order === null) {
            return self::MODE_DELIVERY;
        }

        if (
            $order->fulfillment_type === self::MODE_STORE_PICKUP
            || $order->shipping_method === self::MODE_STORE_PICKUP
            || $order->pickup_branch_id !== null
        ) {
            return self::MODE_STORE_PICKUP;
        }

        return self::MODE_DELIVERY;
    }

    public static function isStorePickup(?Order $order): bool
    {
        return self::modeFor($order) === self::MODE_STORE_PICKUP;
    }

    public static function fulfillmentLabel(?Order $order): string
    {
        return self::isStorePickup($order)
            ? 'Đặt giữ & Nhận tại cửa hàng'
            : 'Giao hàng tận nơi';
    }

    /**
     * Danh sách trạng thái tiếp theo hợp lệ theo từng luồng.
     *
     * @return list<string>
     */
    public static function allowedTransitions(Order $order): array
    {
        $map = self::isStorePickup($order)
            ? self::STORE_PICKUP_TRANSITIONS
            : self::DELIVERY_TRANSITIONS;

        return $map[$order->status] ?? [];
    }

    public static function canTransition(Order $order, string $nextStatus): bool
    {
        return in_array($nextStatus, self::allowedTransitions($order), true);
    }

    /**
     * Kiểm tra khách hàng còn được tự hủy đơn hay không.
     */
    public static function canCustomerCancel(Order $order): bool
    {
        if (self::isStorePickup($order)) {
            return in_array($order->status, [
                self::STATUS_PENDING,
                self::STATUS_CONFIRMED,
                self::STATUS_READY_FOR_PICKUP,
            ], true);
        }

        return in_array($order->status, [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
        ], true);
    }

    /**
     * Trả về nhãn tiếng Việt chuẩn hóa 100% theo hình thức nhận hàng.
     */
    public static function label(?string $status, Order|string|null $modeOrOrder = null): string
    {
        $status = (string) $status;
        $mode = $modeOrOrder instanceof Order
            ? self::modeFor($modeOrOrder)
            : ($modeOrOrder === self::MODE_STORE_PICKUP ? self::MODE_STORE_PICKUP : self::MODE_DELIVERY);

        if ($mode === self::MODE_STORE_PICKUP) {
            return match ($status) {
                self::STATUS_PENDING => 'Đã đặt giữ máy',
                self::STATUS_CONFIRMED => 'Đã xác nhận giữ máy',
                self::STATUS_IN_TRANSFER => 'Đang chuyển về chi nhánh',
                self::STATUS_READY_FOR_PICKUP => 'Sẵn sàng nhận tại cửa hàng',
                self::STATUS_COMPLETED => 'Đã nhận máy & Hoàn tất',
                self::STATUS_CANCELLED => 'Đã hủy giữ máy',
                self::STATUS_EXPIRED => 'Hết hạn giữ máy',
                // Fallback cho dữ liệu lịch sử cũ nếu từng có
                self::STATUS_SHIPPING => 'Đang giao hàng',
                self::STATUS_DELIVERED => 'Đã giao hàng',
                default => $status,
            };
        }

        return match ($status) {
            self::STATUS_PENDING => 'Chờ xác nhận',
            self::STATUS_CONFIRMED => 'Đã xác nhận & Đang chuẩn bị hàng',
            self::STATUS_SHIPPING => 'Đang giao hàng',
            self::STATUS_DELIVERED => 'Đã giao hàng',
            self::STATUS_COMPLETED => 'Hoàn tất đơn hàng',
            self::STATUS_CANCELLED => 'Đã hủy đơn',
            self::STATUS_EXPIRED => 'Hết hạn thanh toán',
            self::STATUS_IN_TRANSFER => 'Đang chuyển về chi nhánh',
            self::STATUS_READY_FOR_PICKUP => 'Sẵn sàng nhận tại cửa hàng',
            default => $status,
        };
    }

    /**
     * Bộ nhãn chung cho dropdown lọc trạng thái trên trang danh sách Admin.
     *
     * @return array<string, string>
     */
    public static function filterOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Chờ xác nhận / Đã đặt giữ',
            self::STATUS_CONFIRMED => 'Đã xác nhận',
            self::STATUS_IN_TRANSFER => 'Đang chuyển về chi nhánh',
            self::STATUS_READY_FOR_PICKUP => 'Sẵn sàng nhận tại cửa hàng',
            self::STATUS_SHIPPING => 'Đang giao hàng',
            self::STATUS_DELIVERED => 'Đã giao hàng',
            self::STATUS_COMPLETED => 'Hoàn tất đơn hàng',
            self::STATUS_CANCELLED => 'Đã hủy',
            self::STATUS_EXPIRED => 'Hết hạn thanh toán / giữ máy',
        ];
    }

    /**
     * Class màu sắc badge Tailwind đồng bộ cho cả Admin và Storefront.
     */
    public static function badgeClasses(?string $status): string
    {
        return match ((string) $status) {
            self::STATUS_PENDING => 'bg-amber-50 text-amber-800 border-amber-200',
            self::STATUS_CONFIRMED => 'bg-blue-50 text-blue-700 border-blue-200',
            self::STATUS_IN_TRANSFER => 'bg-violet-50 text-violet-700 border-violet-200',
            self::STATUS_READY_FOR_PICKUP => 'bg-cyan-50 text-cyan-800 border-cyan-200',
            self::STATUS_SHIPPING => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::STATUS_DELIVERED, self::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::STATUS_CANCELLED, self::STATUS_EXPIRED => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    /**
     * Các bước tiến độ trực quan (Stepper) tách riêng 2 luồng delivery / store_pickup.
     *
     * @return list<array{status: string, label: string, state: string}>
     */
    public static function progressSteps(Order $order): array
    {
        $isPickup = self::isStorePickup($order);

        if ($isPickup) {
            $hadTransfer = $order->status === self::STATUS_IN_TRANSFER
                || ($order->relationLoaded('statusHistories')
                    && $order->statusHistories->contains(fn (OrderStatusHistory $h): bool => $h->status === self::STATUS_IN_TRANSFER));

            $sequence = $hadTransfer
                ? [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_IN_TRANSFER, self::STATUS_READY_FOR_PICKUP, self::STATUS_COMPLETED]
                : [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_READY_FOR_PICKUP, self::STATUS_COMPLETED];
        } else {
            $sequence = [
                self::STATUS_PENDING,
                self::STATUS_CONFIRMED,
                self::STATUS_SHIPPING,
                self::STATUS_DELIVERED,
                self::STATUS_COMPLETED,
            ];
        }

        $isTerminalError = in_array($order->status, [self::STATUS_CANCELLED, self::STATUS_EXPIRED], true);
        $currentIndex = array_search($order->status, $sequence, true);

        $steps = [];
        foreach ($sequence as $idx => $stepStatus) {
            $state = 'upcoming';
            if (! $isTerminalError && $currentIndex !== false) {
                if ($idx < $currentIndex || ($order->status === self::STATUS_COMPLETED && $idx === $currentIndex)) {
                    $state = 'done';
                } elseif ($idx === $currentIndex) {
                    $state = 'current';
                }
            }

            $steps[] = [
                'status' => $stepStatus,
                'label' => self::label($stepStatus, $order),
                'state' => $state,
            ];
        }

        return $steps;
    }

    /**
     * Sinh nội dung log mặc định giàu ngữ cảnh (chi nhánh, IMEI ẩn, mã vận đơn, hạn giữ máy, lý do hủy).
     *
     * @param  array{note?: ?string, cancel_reason?: ?string, tracking_code?: ?string, eta?: ?string, hold_until?: CarbonInterface|string|null}  $context
     */
    public static function defaultLogMessage(Order $order, string $status, array $context = []): string
    {
        $order->loadMissing(['branch', 'pickupBranch', 'items']);

        $isPickup = self::isStorePickup($order);
        $branch = $isPickup ? ($order->pickupBranch ?? $order->branch) : $order->branch;
        $branchName = $branch?->name ?? 'chi nhánh D&D Store';
        $branchFull = $branch !== null && filled($branch->full_address)
            ? "{$branchName} ({$branch->full_address})"
            : $branchName;

        $maskedImeis = $order->items
            ->pluck('imei_snapshot')
            ->filter(fn ($v): bool => is_string($v) && trim($v) !== '')
            ->map(function (string $imei): string {
                $clean = trim($imei);

                return strlen($clean) > 4
                    ? str_repeat('*', strlen($clean) - 4).substr($clean, -4)
                    : $clean;
            })
            ->unique()
            ->values()
            ->all();

        $imeiSuffix = $maskedImeis !== []
            ? ' (Máy Like New IMEI: '.implode(', ', $maskedImeis).')'
            : '';

        $customNote = isset($context['note']) ? trim((string) $context['note']) : '';
        $trackingCode = isset($context['tracking_code']) ? trim((string) $context['tracking_code']) : '';
        $cancelReason = isset($context['cancel_reason']) && trim((string) $context['cancel_reason']) !== ''
            ? trim((string) $context['cancel_reason'])
            : trim((string) ($order->cancel_reason ?? ''));

        $holdUntilRaw = $context['hold_until'] ?? $order->inventory_reservation_expires_at ?? now()->addHours(24);
        $holdUntilText = $holdUntilRaw instanceof CarbonInterface
            ? $holdUntilRaw->format('H:i d/m/Y')
            : (string) $holdUntilRaw;

        if ($isPickup) {
            $base = match ($status) {
                self::STATUS_PENDING => "Đã tiếp nhận yêu cầu giữ máy tại {$branchName}{$imeiSuffix}.",
                self::STATUS_CONFIRMED => "Chi nhánh {$branchName} đã xác nhận máy sẵn sàng và giữ máy cho bạn{$imeiSuffix}.",
                self::STATUS_IN_TRANSFER => ! empty($context['eta'])
                    ? "Máy đang được điều chuyển về {$branchName}, dự kiến sẵn sàng lúc {$context['eta']}."
                    : "Máy đang được điều chuyển về {$branchName}{$imeiSuffix}.",
                self::STATUS_READY_FOR_PICKUP => "Máy đang chờ bạn kiểm tra trực tiếp tại {$branchFull}. Thời hạn giữ máy đến {$holdUntilText}.",
                self::STATUS_COMPLETED => "Khách hàng đã kiểm tra, thanh toán và nhận máy tại {$branchName}. Bảo hành điện tử đã được kích hoạt.",
                self::STATUS_EXPIRED => 'Đơn đặt giữ tự động hủy do quá thời hạn đến nhận máy tại cửa hàng.',
                self::STATUS_CANCELLED => $cancelReason !== ''
                    ? "Đã hủy giữ máy. Lý do: {$cancelReason}."
                    : 'Đơn đặt giữ máy đã được hủy và hoàn máy về kho.',
                default => 'Trạng thái đơn đặt giữ đã được cập nhật.',
            };
        } else {
            $base = match ($status) {
                self::STATUS_PENDING => 'Đơn hàng đã được tạo thành công và đang chờ cửa hàng xác nhận.',
                self::STATUS_CONFIRMED => "Cửa hàng đã xác nhận đơn hàng, kiểm tra máy và đang đóng gói tại {$branchName}{$imeiSuffix}.",
                self::STATUS_SHIPPING => $trackingCode !== ''
                    ? "Đơn hàng đã bàn giao cho đơn vị vận chuyển và đang trên đường giao đến bạn (Mã vận đơn: {$trackingCode})."
                    : 'Đơn hàng đã bàn giao cho đơn vị vận chuyển và đang trên đường giao đến bạn.',
                self::STATUS_DELIVERED => 'Đơn hàng đã được giao thành công. Vui lòng kiểm tra ngoại hình máy và đối chiếu IMEI.',
                self::STATUS_COMPLETED => 'Đơn hàng đã hoàn tất. Bảo hành điện tử đã được kích hoạt.',
                self::STATUS_EXPIRED => 'Đơn hàng tự động hủy do quá thời hạn thanh toán.',
                self::STATUS_CANCELLED => $cancelReason !== ''
                    ? "Đơn hàng đã bị hủy. Lý do: {$cancelReason}."
                    : 'Đơn hàng đã được hủy và hoàn lại tồn kho.',
                default => 'Trạng thái đơn hàng đã được cập nhật.',
            };
        }

        if ($customNote !== '' && $status !== self::STATUS_CANCELLED) {
            if ($status === self::STATUS_SHIPPING && $trackingCode === '') {
                return "{$base} (Mã vận đơn / Ghi chú: {$customNote})";
            }

            return "{$base} Ghi chú: {$customNote}";
        }

        return $base;
    }

    /**
     * Hiển thị mô tả lịch sử tương thích ngược cho cả dữ liệu cũ trong DB.
     */
    public static function displayDescription(Order $order, OrderStatusHistory $history): string
    {
        $raw = trim((string) ($history->description ?? ''));

        if ($raw === '' || in_array($raw, self::LEGACY_GENERIC_LOGS, true)) {
            return self::defaultLogMessage($order, (string) $history->status);
        }

        return $raw;
    }

    /**
     * Hiển thị thông tin người thao tác dành RIÊNG cho trang Quản trị (Admin audit).
     */
    public static function formatActorForAdmin(OrderStatusHistory $history): string
    {
        $actor = $history->changedBy;
        if ($actor === null) {
            return 'Hệ thống (Tự động)';
        }

        $roleName = $actor->roleModel?->display_name
            ?? match ($actor->role) {
                'admin' => 'Quản trị viên',
                'staff' => 'Nhân viên',
                default => 'Khách hàng',
            };

        return "{$actor->name} ({$roleName})";
    }
}
