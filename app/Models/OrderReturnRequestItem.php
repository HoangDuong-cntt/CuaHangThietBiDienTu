<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturnRequestItem extends Model
{
    protected $fillable = [
        'order_return_request_id',
        'order_item_id',
        'quantity',
        'unit_evidences',
        'inspection_disposition',
        'inspection_note',
        'inspection_photos',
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

    public function dispositionLabel(): string
    {
        return match ($this->inspection_disposition) {
            'restock' => 'Đạt QC - Nhập lại kho bán mới',
            'used_device_qc' => 'Chuyển quy trình QC Like New',
            'service' => 'Giữ lại sửa chữa / bảo hành',
            'write_off' => 'Không đủ điều kiện bán lại (Hủy)',
            default => $this->inspection_disposition ?? 'Chưa kiểm tra',
        };
    }
}
