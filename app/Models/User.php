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

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /**
     * Danh sách đăng ký nhận thông báo có hàng lại cho sản phẩm mới.
     */
    public function backInStockSubscriptions(): HasMany
    {
        return $this->hasMany(BackInStockSubscription::class);
    }

    public function loyaltyMembership(): HasOne
    {
        return $this->hasOne(LoyaltyMembership::class);
    }

    /**
     * Danh sách các tài khoản mạng xã hội đã liên kết (Google, Facebook, GitHub, Discord).
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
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
     * Lấy hồ sơ xác minh HSSV đang còn hiệu lực mới nhất của tài khoản.
     */
    public function activeStudentVerification(): ?StudentVerification
    {
        return $this->studentVerifications()
            ->currentlyActive()
            ->latest('verified_at')
            ->latest('id')
            ->first();
    }

    /**
     * Kiểm tra tài khoản đã được xác minh Học sinh - Sinh viên và còn hiệu lực hay chưa.
     */
    public function isVerifiedStudent(): bool
    {
        return $this->studentVerifications()->currentlyActive()->exists();
    }

    /**
     * Kiểm tra tài khoản có phải Tân sinh viên (Năm nhất) đã được xác minh và còn hiệu lực hay không.
     */
    public function isFreshmanStudent(): bool
    {
        return $this->studentVerifications()
            ->currentlyActive()
            ->where('student_type', StudentVerification::TYPE_FRESHMAN)
            ->exists();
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

    /**
     * Kiểm tra người dùng có ít nhất một quyền trong danh sách hay không.
     *
     * @param  list<string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->isStaff()) {
            return false;
        }

        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Trả về tên route đầu tiên trong phân hệ quản trị mà tài khoản có quyền truy cập.
     */
    public function firstAccessibleAdminRoute(): ?string
    {
        $candidates = [
            'view_dashboard' => 'admin.dashboard',
            'quick_lookup' => 'admin.quick-lookup.index',
            'manage_orders' => 'admin.orders.index',
            'manage_warranty_devices' => 'admin.devices.index',
            'manage_products' => 'admin.products.index',
            'view_inventory' => 'admin.inventory.low-stock',
            'manage_campaigns' => 'admin.marketing.campaigns.index',
            'manage_coupons' => 'admin.coupons.index',
            'manage_banners' => 'admin.banners.index',
            'manage_videos' => 'admin.marketing.videos.index',
            'manage_trade_in' => 'admin.trade-in.requests.index',
            'manage_reviews' => 'admin.reviews.index',
            'manage_questions' => 'admin.questions.index',
            'manage_loyalty' => 'admin.loyalty.members.index',
            'manage_categories' => 'admin.categories.index',
            'manage_specifications' => 'admin.specifications.index',
            'manage_warranty_policies' => 'admin.warranty-policies.index',
            'manage_users' => 'admin.staff.index',
            'manage_roles' => 'admin.roles.index',
            'manage_branches' => 'admin.branches.index',
            'manage_store_settings' => 'admin.settings.store.edit',
        ];

        foreach ($candidates as $permission => $routeName) {
            if ($this->hasPermission($permission)) {
                return $routeName;
            }
        }

        return null;
    }
}
