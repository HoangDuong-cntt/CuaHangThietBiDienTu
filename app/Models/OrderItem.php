<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'product_variant_id',
        'used_device_unit_id',
        'imei_snapshot',
        'warranty_package_id',
        'warranty_package_name',
        'warranty_package_price',
        'marketing_campaign_product_id',
        'campaign_quantity',
        'product_name',
        'variant_info',
        'quantity',
        'unit_price',
        'total_price',
        'loyalty_points_used',
        'warranty_months_snapshot',
        'warranty_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'campaign_quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'loyalty_points_used' => 'integer',
            'warranty_package_price' => 'decimal:2',
            'warranty_expires_at' => 'date',
            'warranty_months_snapshot' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function usedUnit(): BelongsTo
    {
        return $this->belongsTo(UsedDeviceUnit::class, 'used_device_unit_id');
    }

    public function warrantyPackage(): BelongsTo
    {
        return $this->belongsTo(WarrantyPackage::class, 'warranty_package_id');
    }

    public function campaignProduct(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaignProduct::class, 'marketing_campaign_product_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }
}
