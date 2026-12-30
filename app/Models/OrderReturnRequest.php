<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderReturnRequest extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_CHANGE_OF_MIND = 'change_of_mind';

    public const TYPE_DEFECTIVE = 'defective';

    public const TYPE_WRONG_ITEM = 'wrong_item';

    public const RETURN_WINDOW_DAYS = 7;

    protected $fillable = [
        'order_id',
        'user_id',
        'status',
        'request_type',
        'reason',
        'preferred_refund_method',
        'condition_confirmed',
        'evidence_photos',
        'customer_tracking_code',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
        'received_by',
        'received_branch_id',
        'received_at',
        'refund_amount',
        'refund_shipping_fee',
        'loyalty_points_refunded',
        'loyalty_points_clawed_back',
        'refund_method',
        'refund_bank_name',
        'refund_bank_account_number',
        'refund_bank_account_name',
        'refund_reference',
        'refund_proof_photo',
        'refunded_by',
        'refunded_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'condition_confirmed' => 'boolean',
            'evidence_photos' => 'array',
            'reviewed_at' => 'datetime',
            'received_at' => 'datetime',
            'refund_amount' => 'decimal:2',
            'refund_shipping_fee' => 'decimal:2',
            'loyalty_points_refunded' => 'integer',
            'loyalty_points_clawed_back' => 'integer',
            'refunded_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function receivedBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'received_branch_id');
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnRequestItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderReturnRequestHistory::class)->latest();
    }

    public function canTransitionTo(string $status): bool
    {
        $transitions = [
            self::STATUS_REQUESTED => [self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
            self::STATUS_APPROVED => [self::STATUS_RECEIVED, self::STATUS_REJECTED],
            self::STATUS_RECEIVED => [],
            self::STATUS_REJECTED => [],
            self::STATUS_REFUNDED => [],
            self::STATUS_CANCELLED => [],
        ];

        return in_array($status, $transitions[$this->status] ?? [], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_REQUESTED => 'Chờ duyệt',
            self::STATUS_APPROVED => 'Đã duyệt, chờ nhận hàng',
            self::STATUS_REJECTED => 'Từ chối',
            self::STATUS_RECEIVED => 'Đã nhận hàng, chờ hoàn tiền',
            self::STATUS_REFUNDED => 'Đã hoàn tiền',
            self::STATUS_CANCELLED => 'Khách đã hủy',
            default => $this->status,
        };
    }

    public function requestTypeLabel(): string
    {
        return match ($this->request_type) {
            self::TYPE_CHANGE_OF_MIND => 'Đổi ý',
            self::TYPE_DEFECTIVE => 'Hàng lỗi',
            self::TYPE_WRONG_ITEM => 'Giao sai sản phẩm',
            default => 'Yêu cầu trả hàng',
        };
    }

    public function totalUnitsCount(): int
    {
        if ($this->relationLoaded('items')) {
            return (int) $this->items->sum('quantity');
        }

        return (int) $this->items()->sum('quantity');
    }

    public function hasMultipleUnits(): bool
    {
        return $this->totalUnitsCount() >= 2;
    }

    public function isAllItemsInspected(): bool
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return $items->isNotEmpty() && $items->every(static fn (OrderReturnRequestItem $item): bool => $item->inspected_at !== null);
    }

    /**
     * Trả về 5 mốc tiến độ chuẩn của phiếu hoàn hàng/hoàn tiền để hiển thị stepper.
     *
     * @return list<array{key: string, label: string, state: string}>
     */
    public function progressSteps(): array
    {
        $allInspected = $this->isAllItemsInspected();

        $steps = [
            ['key' => 'requested', 'label' => 'Gửi yêu cầu'],
            ['key' => 'approved', 'label' => 'Đã duyệt & Chờ gửi hàng'],
            ['key' => 'received', 'label' => 'Đã nhận tại chi nhánh'],
            ['key' => 'inspected', 'label' => 'Đã kiểm tra QC'],
            ['key' => 'refunded', 'label' => 'Đã hoàn tiền'],
        ];

        if ($this->status === self::STATUS_CANCELLED) {
            return [
                ['key' => 'requested', 'label' => 'Gửi yêu cầu', 'state' => 'done'],
                ['key' => 'cancelled', 'label' => 'Khách đã hủy yêu cầu', 'state' => 'stopped'],
            ];
        }

        if ($this->status === self::STATUS_REJECTED) {
            $reachedIndex = 0;
            if ($this->reviewed_at !== null && $this->received_at !== null) {
                $reachedIndex = $allInspected ? 3 : 2;
            } elseif ($this->received_at !== null) {
                $reachedIndex = 2;
            }

            $result = [];
            foreach ($steps as $idx => $step) {
                if ($idx <= $reachedIndex) {
                    $result[] = array_merge($step, ['state' => 'done']);
                }
            }
            $result[] = ['key' => 'rejected', 'label' => 'Từ chối yêu cầu', 'state' => 'stopped'];

            return $result;
        }

        $currentStepIndex = match ($this->status) {
            self::STATUS_REQUESTED => 0,
            self::STATUS_APPROVED => 1,
            self::STATUS_RECEIVED => $allInspected ? 3 : 2,
            self::STATUS_REFUNDED => 5,
            default => 0,
        };

        $result = [];
        foreach ($steps as $idx => $step) {
            if ($this->status === self::STATUS_REFUNDED || $idx < $currentStepIndex) {
                $state = 'done';
            } elseif ($idx === $currentStepIndex) {
                $state = 'current';
            } else {
                $state = 'pending';
            }

            $result[] = array_merge($step, ['state' => $state]);
        }

        return $result;
    }

    public function hasRefundBankDetails(): bool
    {
        return filled($this->refund_bank_name)
            && filled($this->refund_bank_account_number)
            && filled($this->refund_bank_account_name);
    }

    public function preferredRefundMethodLabel(): ?string
    {
        return match ($this->preferred_refund_method) {
            'bank_transfer' => 'Chuyển khoản ngân hàng',
            'cash' => 'Tiền mặt tại chi nhánh (COD)',
            default => null,
        };
    }

    public function isPrioritySupport(): bool
    {
        return in_array($this->request_type, [self::TYPE_DEFECTIVE, self::TYPE_WRONG_ITEM], true);
    }

    public static function isVideoEvidencePath(string $path): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'mov', 'webm'], true);
    }

    public function vietQrUrl(?int $amountVnd = null): ?string
    {
        if (! $this->hasRefundBankDetails()) {
            return null;
        }

        $bankBin = self::resolveVietQrBankCode((string) $this->refund_bank_name);
        if ($bankBin === null) {
            return null;
        }

        $accountNumber = preg_replace('/\s+/', '', (string) $this->refund_bank_account_number);
        if (! is_string($accountNumber) || $accountNumber === '') {
            return null;
        }

        $orderCode = $this->order?->order_code ?? ('ID'.$this->order_id);
        $query = [
            'addInfo' => 'HOAN DON '.$orderCode.' YC'.$this->id,
            'accountName' => (string) $this->refund_bank_account_name,
        ];

        if ($amountVnd !== null && $amountVnd > 0) {
            $query['amount'] = $amountVnd;
        }

        return 'https://img.vietqr.io/image/'.$bankBin.'-'.$accountNumber.'-compact2.png?'.http_build_query($query);
    }

    /**
     * Danh sách ngân hàng phổ biến dùng cho gợi ý và tạo mã VietQR.
     *
     * @return array<string, string>
     */
    public static function popularVietnameseBanks(): array
    {
        return [
            'Vietcombank' => 'VCB',
            'Techcombank' => 'TCB',
            'MB Bank' => 'MB',
            'VietinBank' => 'ICB',
            'BIDV' => 'BIDV',
            'ACB' => 'ACB',
            'VPBank' => 'VPB',
            'TPBank' => 'TPB',
            'Sacombank' => 'STB',
            'Agribank' => 'VBA',
            'VIB' => 'VIB',
            'HDBank' => 'HDB',
            'SHB' => 'SHB',
            'MSB' => 'MSB',
            'OCB' => 'OCB',
            'SeABank' => 'SEAB',
            'Eximbank' => 'EIB',
            'LPBank' => 'LPB',
            'Cake by VPBank' => 'CAKE',
            'Timo' => 'TIMO',
        ];
    }

    private static function resolveVietQrBankCode(string $bankName): ?string
    {
        $normalized = mb_strtolower(trim($bankName));
        if ($normalized === '') {
            return null;
        }

        $aliases = [
            'vietcombank' => 'VCB',
            'vcb' => 'VCB',
            'techcombank' => 'TCB',
            'tcb' => 'TCB',
            'mb' => 'MB',
            'mb bank' => 'MB',
            'mbbank' => 'MB',
            'vietinbank' => 'ICB',
            'icb' => 'ICB',
            'ctg' => 'ICB',
            'bidv' => 'BIDV',
            'acb' => 'ACB',
            'vpbank' => 'VPB',
            'vpb' => 'VPB',
            'tpbank' => 'TPB',
            'tpb' => 'TPB',
            'sacombank' => 'STB',
            'stb' => 'STB',
            'agribank' => 'VBA',
            'vba' => 'VBA',
            'vib' => 'VIB',
            'hdbank' => 'HDB',
            'hdb' => 'HDB',
            'shb' => 'SHB',
            'msb' => 'MSB',
            'ocb' => 'OCB',
            'seabank' => 'SEAB',
            'seab' => 'SEAB',
            'eximbank' => 'EIB',
            'eib' => 'EIB',
            'lpbank' => 'LPB',
            'lpb' => 'LPB',
            'lienvietpostbank' => 'LPB',
            'cake' => 'CAKE',
            'cake by vpbank' => 'CAKE',
            'timo' => 'TIMO',
        ];

        if (isset($aliases[$normalized])) {
            return $aliases[$normalized];
        }

        foreach ($aliases as $alias => $code) {
            if (str_contains($normalized, $alias)) {
                return $code;
            }
        }

        return null;
    }
}
