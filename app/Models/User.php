<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone', 'role', 'role_id', 'avatar', 'google_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (self $user): void {
            $user->loyaltyMembership()->create();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Vai trò chi tiết của nhân viên trong bảng roles.
     */
    public function roleModel(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function maintenanceNotificationPreference(): HasOne
    {
        return $this->hasOne(MaintenanceNotificationPreference::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }

    public function loyaltyMembership(): HasOne
    {
        return $this->hasOne(LoyaltyMembership::class);
    }

    /**
     * Sổ địa chỉ của người dùng.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    /**
     * Danh sách đánh giá sản phẩm của người dùng.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Lịch sử áp dụng mã giảm giá.
     */
    public function couponUsages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    /**
     * Danh sách hồ sơ xác minh Học sinh - Sinh viên (D&D Student).
     */
    public function studentVerifications(): HasMany
    {
        return $this->hasMany(StudentVerification::class);
    }

    /**
     * Hồ sơ xác minh HSSV gần nhất của tài khoản.
     */
    public function latestStudentVerification(): HasOne
    {
        return $this->hasOne(StudentVerification::class)->latestOfMany();
    }

    /**
     * Kiểm tra tài khoản đã được xác minh Học sinh - Sinh viên và còn hiệu lực hay chưa.
     */
    public function isVerifiedStudent(): bool
    {
        return $this->studentVerifications()->currentlyActive()->exists();
    }

    /**
     * Kiểm tra người dùng có phải là Quản trị viên (Admin) không.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Kiểm tra người dùng có quyền quản trị (Admin hoặc Staff) không.
     */
    public function isStaff(): bool
    {
        return in_array($this->role, ['staff', 'admin'], true);
    }

    /**
     * Kiểm tra người dùng có quyền hạn cụ thể hay không (Dynamic RBAC).
     */
    public function hasPermission(string $permissionName): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->isStaff()) {
            return false;
        }

        return $this->roleModel?->hasPermission($permissionName) ?? false;
    }
}
