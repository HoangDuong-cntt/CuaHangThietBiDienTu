<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturnRequestItem extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_INSPECTED = 'inspected';

    public const STATUS_PARTIALLY_APPROVED = 'partially_approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_CANCELLED = 'cancelled';

    public const UNIT_STATUS_APPROVED = 'approved_for_refund';

    public const UNIT_STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'order_return_request_id',
        'order_item_id',
        'quantity',
        'status',
        'unit_evidences',
        'inspection_disposition',
        'inspection_note',
        'inspection_photos',
        'unit_inspections',
        'inspected_by',
        'inspected_at',
        'restocked_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_evidences' => 'array',
            'inspection_photos' => 'array',
            'unit_inspections' => 'array',
            'inspected_at' => 'datetime',
            'restocked_at' => 'datetime',
        ];
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(OrderReturnRequest::class, 'order_return_request_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function effectiveStatus(?string $parentStatus = null): string
    {
        $itemStatus = $this->status ?: self::STATUS_REQUESTED;

        if ($itemStatus !== self::STATUS_REQUESTED) {
            return $itemStatus;
        }

        if ($parentStatus !== null && $parentStatus !== OrderReturnRequest::STATUS_REQUESTED) {
            return match ($parentStatus) {
                OrderReturnRequest::STATUS_APPROVED => self::STATUS_APPROVED,
                OrderReturnRequest::STATUS_RECEIVED => $this->inspected_at !== null ? self::STATUS_INSPECTED : self::STATUS_RECEIVED,
                OrderReturnRequest::STATUS_REFUNDED => self::STATUS_REFUNDED,
                OrderReturnRequest::STATUS_REJECTED => self::STATUS_REJECTED,
                OrderReturnRequest::STATUS_CANCELLED => self::STATUS_CANCELLED,
                default => $itemStatus,
            };
        }

        return $itemStatus;
    }

    public function statusLabel(?string $parentStatus = null): string
    {
        $status = $this->effectiveStatus($parentStatus);

        return match ($status) {
            self::STATUS_REQUESTED => 'Chờ duyệt',
            self::STATUS_APPROVED => 'Đã duyệt · Chờ nhận hàng',
            self::STATUS_RECEIVED => 'Đã nhận · Chờ kiểm tra QC',
            self::STATUS_INSPECTED => 'Đạt QC · Chờ hoàn tiền',
            self::STATUS_PARTIALLY_APPROVED => 'Đạt một phần ('.$this->approvedRefundQuantity().'/'.$this->quantity.' máy)',
            self::STATUS_REJECTED => 'Từ chối hoàn tiền',
            self::STATUS_REFUNDED => 'Đã hoàn tiền',
            self::STATUS_PARTIALLY_REFUNDED => 'Hoàn một phần ('.$this->approvedRefundQuantity().'/'.$this->quantity.' máy)',
            self::STATUS_CANCELLED => 'Khách đã hủy',
            default => $status,
        };
    }

    public function statusBadgeClasses(?string $parentStatus = null): string
    {
        return match ($this->effectiveStatus($parentStatus)) {
            self::STATUS_REQUESTED => 'border-amber-200 bg-amber-50 text-amber-800',
            self::STATUS_APPROVED => 'border-blue-200 bg-blue-50 text-blue-800',
            self::STATUS_RECEIVED => 'border-indigo-200 bg-indigo-50 text-indigo-800',
            self::STATUS_INSPECTED => 'border-teal-200 bg-teal-50 text-teal-800',
            self::STATUS_PARTIALLY_APPROVED, self::STATUS_PARTIALLY_REFUNDED => 'border-amber-300 bg-amber-100 text-amber-900',
            self::STATUS_REFUNDED => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            self::STATUS_REJECTED => 'border-rose-200 bg-rose-50 text-rose-800',
            default => 'border-slate-200 bg-slate-100 text-slate-700',
        };
    }

    public function approvedRefundQuantity(): int
    {
        if (is_array($this->unit_inspections) && $this->unit_inspections !== []) {
            return collect($this->unit_inspections)
                ->filter(static fn (array $unit): bool => ($unit['status'] ?? self::UNIT_STATUS_APPROVED) !== self::UNIT_STATUS_REJECTED)
                ->count();
        }

        if ($this->status === self::STATUS_REJECTED) {
            return 0;
        }

        return (int) $this->quantity;
    }

    public function rejectedQuantity(): int
    {
        return max(0, (int) $this->quantity - $this->approvedRefundQuantity());
    }

    public function hasPerUnitInspections(): bool
    {
        return is_array($this->unit_inspections) && $this->unit_inspections !== [];
    }

    public function dispositionLabel(): string
    {
        if ($this->hasPerUnitInspections()) {
            $approved = $this->approvedRefundQuantity();
            $rejected = $this->rejectedQuantity();

            if ($rejected > 0 && $approved > 0) {
                return 'Đạt '.$approved.'/'.$this->quantity.' máy · Từ chối '.$rejected.' máy';
            }
            if ($approved === 0) {
                return self::dispositionLabelFor('return_to_customer');
            }
        }

        return self::dispositionLabelFor($this->inspection_disposition);
    }

    public static function dispositionLabelFor(?string $disposition): string
    {
        return match ($disposition) {
            'restock' => 'Đạt QC - Nhập lại kho bán mới',
            'used_device_qc' => 'Chuyển quy trình QC Like New',
            'service' => 'Giữ lại sửa chữa / bảo hành',
            'write_off' => 'Không đủ điều kiện bán lại (Hủy)',
            'return_to_customer' => 'Từ chối hoàn - Trả lại máy cho khách',
            'mixed' => 'Xử lý riêng theo từng máy',
            default => $disposition ?? 'Chưa kiểm tra',
        };
    }

    public static function requestTypeLabelFor(?string $requestType): string
    {
        return match ($requestType) {
            OrderReturnRequest::TYPE_CHANGE_OF_MIND => 'Đổi ý',
            OrderReturnRequest::TYPE_DEFECTIVE => 'Hàng lỗi / DOA',
            OrderReturnRequest::TYPE_WRONG_ITEM => 'Giao sai sản phẩm',
            default => 'Yêu cầu trả hàng',
        };
    }

    /**
     * Xây dựng danh sách chi tiết trạng thái, lý do và kết quả kiểm tra cho từng máy trong dòng hàng trả.
     *
     * @return list<array{
     *     unit_index: int,
     *     device_id: int|null,
     *     warranty_code: string|null,
     *     imei_or_serial: string|null,
     *     request_type: string|null,
     *     request_type_label: string,
     *     note: string|null,
     *     photos: list<string>,
     *     status: string,
     *     status_label: string,
     *     badge_classes: string,
     *     disposition: string|null,
     *     disposition_label: string,
     *     inspection_note: string|null,
     *     inspection_photos: list<string>
     * }>
     */
    public function unitBreakdown(?string $parentStatus = null, ?string $defaultRequestType = null): array
    {
        $qty = max(1, (int) $this->quantity);
        $evidences = is_array($this->unit_evidences) ? $this->unit_evidences : [];
        $inspections = is_array($this->unit_inspections) ? $this->unit_inspections : [];
        $effectiveParent = $parentStatus ?? OrderReturnRequest::STATUS_REQUESTED;

        $rows = [];
        for ($i = 0; $i < $qty; $i++) {
            $ev = is_array($evidences[$i] ?? null) ? $evidences[$i] : [];
            $ins = is_array($inspections[$i] ?? null) ? $inspections[$i] : [];

            $unitQcStatus = $ins['status'] ?? null;
            if ($effectiveParent === OrderReturnRequest::STATUS_CANCELLED || $this->status === self::STATUS_CANCELLED) {
                $unitStatus = self::STATUS_CANCELLED;
                $statusLabel = 'Khách đã hủy';
                $badgeClasses = 'border-slate-200 bg-slate-100 text-slate-700';
            } elseif ($effectiveParent === OrderReturnRequest::STATUS_REJECTED && $unitQcStatus !== self::UNIT_STATUS_APPROVED) {
                $unitStatus = self::STATUS_REJECTED;
                $statusLabel = 'Từ chối hoàn tiền';
                $badgeClasses = 'border-rose-200 bg-rose-50 text-rose-800';
            } elseif ($unitQcStatus === self::UNIT_STATUS_REJECTED || $this->status === self::STATUS_REJECTED) {
                $unitStatus = self::STATUS_REJECTED;
                $statusLabel = 'Từ chối hoàn máy này';
                $badgeClasses = 'border-rose-200 bg-rose-50 text-rose-800';
            } elseif ($effectiveParent === OrderReturnRequest::STATUS_REFUNDED) {
                $unitStatus = self::STATUS_REFUNDED;
                $statusLabel = 'Đã hoàn tiền';
                $badgeClasses = 'border-emerald-200 bg-emerald-50 text-emerald-800';
            } elseif ($unitQcStatus === self::UNIT_STATUS_APPROVED || $this->inspected_at !== null) {
                $unitStatus = self::STATUS_INSPECTED;
                $statusLabel = 'Đạt QC · Chờ hoàn tiền';
                $badgeClasses = 'border-teal-200 bg-teal-50 text-teal-800';
            } elseif ($effectiveParent === OrderReturnRequest::STATUS_RECEIVED) {
                $unitStatus = self::STATUS_RECEIVED;
                $statusLabel = 'Đã nhận · Chờ QC';
                $badgeClasses = 'border-indigo-200 bg-indigo-50 text-indigo-800';
            } elseif ($effectiveParent === OrderReturnRequest::STATUS_APPROVED) {
                $unitStatus = self::STATUS_APPROVED;
                $statusLabel = 'Đã duyệt · Chờ nhận máy';
                $badgeClasses = 'border-blue-200 bg-blue-50 text-blue-800';
            } else {
                $unitStatus = self::STATUS_REQUESTED;
                $statusLabel = 'Chờ duyệt';
                $badgeClasses = 'border-amber-200 bg-amber-50 text-amber-800';
            }

            $unitRequestType = is_string($ev['request_type'] ?? null) && $ev['request_type'] !== ''
                ? $ev['request_type']
                : $defaultRequestType;
            $disposition = is_string($ins['disposition'] ?? null) && $ins['disposition'] !== ''
                ? $ins['disposition']
                : ($this->hasPerUnitInspections() ? null : $this->inspection_disposition);

            $rows[] = [
                'unit_index' => (int) ($ev['unit_index'] ?? $ins['unit_index'] ?? ($i + 1)),
                'device_id' => isset($ev['device_id']) && is_numeric($ev['device_id'])
                    ? (int) $ev['device_id']
                    : (isset($ins['device_id']) && is_numeric($ins['device_id']) ? (int) $ins['device_id'] : null),
                'warranty_code' => filled($ev['warranty_code'] ?? null)
                    ? (string) $ev['warranty_code']
                    : (filled($ins['warranty_code'] ?? null) ? (string) $ins['warranty_code'] : null),
                'imei_or_serial' => filled($ev['imei_or_serial'] ?? null) ? (string) $ev['imei_or_serial'] : null,
                'request_type' => $unitRequestType,
                'request_type_label' => self::requestTypeLabelFor($unitRequestType),
                'note' => filled($ev['note'] ?? null) ? (string) $ev['note'] : null,
                'photos' => is_array($ev['photos'] ?? null) ? array_values($ev['photos']) : [],
                'status' => $unitStatus,
                'status_label' => $statusLabel,
                'badge_classes' => $badgeClasses,
                'disposition' => $disposition,
                'disposition_label' => self::dispositionLabelFor($disposition),
                'inspection_note' => filled($ins['inspection_note'] ?? null)
                    ? (string) $ins['inspection_note']
                    : ($this->hasPerUnitInspections() ? null : $this->inspection_note),
                'inspection_photos' => is_array($ins['photos'] ?? null) ? array_values($ins['photos']) : [],
            ];
        }

        return $rows;
    }
}
