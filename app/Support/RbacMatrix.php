<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\Role;

class RbacMatrix
{
    /**
     * Thứ tự hiển thị chuẩn của các nhóm quyền trong Ma trận RBAC & Sidebar.
     *
     * @return list<string>
     */
    public static function groupOrder(): array
    {
        return [
            'Tổng quan',
            'Bán hàng & CSKH',
            'Bảo hành & Hậu mãi',
            'Sản phẩm & Kho',
            'Tiếp thị & Thu cũ',
            'Hệ thống & Nhân sự',
        ];
    }

    /**
     * Danh sách đầy đủ 24 quyền hạn nghiệp vụ cửa hàng.
     *
     * @return list<array{name: string, group_name: string, description: string}>
     */
    public static function permissions(): array
    {
        return [
            // 1. Tổng quan
            [
                'name' => 'view_dashboard',
                'group_name' => 'Tổng quan',
                'description' => 'Xem Dashboard & báo cáo doanh thu',
            ],

            // 2. Bán hàng & CSKH
            [
                'name' => 'quick_lookup',
                'group_name' => 'Bán hàng & CSKH',
                'description' => 'Tra cứu nhanh sản phẩm & tồn kho (CSKH)',
            ],
            [
                'name' => 'manage_orders',
                'group_name' => 'Bán hàng & CSKH',
                'description' => 'Quản lý đơn hàng, xử lý trạng thái & in hóa đơn',
            ],
            [
                'name' => 'manage_loyalty',
                'group_name' => 'Bán hàng & CSKH',
                'description' => 'Quản lý hội viên, quy tắc & điều chỉnh điểm thưởng',
            ],
            [
                'name' => 'manage_reviews',
                'group_name' => 'Bán hàng & CSKH',
                'description' => 'Kiểm duyệt, phản hồi & ẩn/hiện đánh giá sản phẩm',
            ],
            [
                'name' => 'manage_questions',
                'group_name' => 'Bán hàng & CSKH',
                'description' => 'Trả lời, ghim & quản lý hỏi đáp (Q&A) sản phẩm',
            ],

            // 3. Bảo hành & Hậu mãi
            [
                'name' => 'manage_warranty_devices',
                'group_name' => 'Bảo hành & Hậu mãi',
                'description' => 'Quản lý thiết bị bảo hành & mã kích hoạt bảo hành',
            ],
            [
                'name' => 'manage_warranty_policies',
                'group_name' => 'Bảo hành & Hậu mãi',
                'description' => 'Quản lý chính sách bảo hành sản phẩm',
            ],

            // 4. Sản phẩm & Kho
            [
                'name' => 'manage_products',
                'group_name' => 'Sản phẩm & Kho',
                'description' => 'Quản lý danh sách sản phẩm & kiểm tra chất lượng dữ liệu',
            ],
            [
                'name' => 'create_products',
                'group_name' => 'Sản phẩm & Kho',
                'description' => 'Thêm mới sản phẩm (bao gồm nhập Excel tạo mới)',
            ],
            [
                'name' => 'edit_products',
                'group_name' => 'Sản phẩm & Kho',
                'description' => 'Chỉnh sửa sản phẩm (bao gồm nhập Excel cập nhật)',
            ],
            [
                'name' => 'manage_categories',
                'group_name' => 'Sản phẩm & Kho',
                'description' => 'Quản lý danh mục sản phẩm & thương hiệu',
            ],
            [
                'name' => 'manage_specifications',
                'group_name' => 'Sản phẩm & Kho',
                'description' => 'Quản lý nhóm & thông số kỹ thuật sản phẩm',
            ],
            [
                'name' => 'view_inventory',
                'group_name' => 'Sản phẩm & Kho',
                'description' => 'Xem cảnh báo tồn kho sắp hết hàng',
            ],

            // 5. Tiếp thị & Thu cũ
            [
                'name' => 'manage_campaigns',
                'group_name' => 'Tiếp thị & Thu cũ',
                'description' => 'Quản lý chiến dịch Hot Sale & suất ưu đãi',
            ],
            [
                'name' => 'manage_coupons',
                'group_name' => 'Tiếp thị & Thu cũ',
                'description' => 'Tạo, chỉnh sửa & quản lý Voucher giảm giá',
            ],
            [
                'name' => 'manage_banners',
                'group_name' => 'Tiếp thị & Thu cũ',
                'description' => 'Quản lý Banner quảng cáo & bố cục, lối tắt trang chủ',
            ],
            [
                'name' => 'manage_videos',
                'group_name' => 'Tiếp thị & Thu cũ',
                'description' => 'Quản lý Video Shorts & Review sản phẩm',
            ],
            [
                'name' => 'manage_tech_news',
                'group_name' => 'Tiếp thị & Thu cũ',
                'description' => 'Quản lý bài viết Góc công nghệ & nguồn tin công nghệ RSS/API',
            ],
            [
                'name' => 'manage_trade_in',
                'group_name' => 'Tiếp thị & Thu cũ',
                'description' => 'Quản lý bảng giá & duyệt phiếu Thu cũ đổi mới',
            ],

            // 6. Hệ thống & Nhân sự
            [
                'name' => 'manage_users',
                'group_name' => 'Hệ thống & Nhân sự',
                'description' => 'Quản lý tài khoản nhân sự & gán vai trò',
            ],
            [
                'name' => 'manage_roles',
                'group_name' => 'Hệ thống & Nhân sự',
                'description' => 'Cấu hình vai trò & ma trận phân quyền RBAC',
            ],
            [
                'name' => 'manage_branches',
                'group_name' => 'Hệ thống & Nhân sự',
                'description' => 'Quản lý chi nhánh cửa hàng & tồn kho từng chi nhánh',
            ],
            [
                'name' => 'manage_store_settings',
                'group_name' => 'Hệ thống & Nhân sự',
                'description' => 'Cấu hình địa chỉ cửa hàng & chính sách vận chuyển',
            ],
        ];
    }

    /**
     * Danh sách 5 vai trò mặc định và bộ quyền tương ứng.
     *
     * @return array<string, array{display_name: string, permissions: list<string>}>
     */
    public static function defaultRoles(): array
    {
        $allPermissionNames = array_column(self::permissions(), 'name');

        return [
            'admin' => [
                'display_name' => 'Quản trị viên tối cao (Admin)',
                'permissions' => $allPermissionNames,
            ],
            'sales_staff' => [
                'display_name' => 'Nhân viên bán hàng (Sales)',
                'permissions' => [
                    'view_dashboard',
                    'quick_lookup',
                    'manage_orders',
                    'manage_loyalty',
                    'manage_reviews',
                    'manage_questions',
                    'manage_coupons',
                    'manage_trade_in',
                ],
            ],
            'warehouse_staff' => [
                'display_name' => 'Nhân viên quản lý kho (Warehouse)',
                'permissions' => [
                    'view_dashboard',
                    'quick_lookup',
                    'manage_products',
                    'create_products',
                    'edit_products',
                    'manage_categories',
                    'manage_specifications',
                    'view_inventory',
                    'manage_branches',
                ],
            ],
            'warranty_staff' => [
                'display_name' => 'Nhân viên kỹ thuật & Bảo hành',
                'permissions' => [
                    'quick_lookup',
                    'manage_warranty_devices',
                    'manage_warranty_policies',
                ],
            ],
            'marketing_staff' => [
                'display_name' => 'Nhân viên Marketing & Nội dung',
                'permissions' => [
                    'view_dashboard',
                    'quick_lookup',
                    'manage_campaigns',
                    'manage_coupons',
                    'manage_banners',
                    'manage_videos',
                    'manage_tech_news',
                    'manage_reviews',
                    'manage_questions',
                ],
            ],
        ];
    }

    /**
     * Đồng bộ toàn bộ bảng permissions, roles và role_has_permissions.
     */
    public static function sync(): void
    {
        $permissions = self::permissions();

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['name' => $permission['name']],
                [
                    'group_name' => $permission['group_name'],
                    'description' => $permission['description'],
                ],
            );
        }

        Permission::query()
            ->whereIn('name', ['export_reports', 'manage_service_requests', 'manage_maintenance_reminders'])
            ->delete();

        $permissionIdsByName = Permission::query()->pluck('id', 'name');

        foreach (self::defaultRoles() as $roleSlug => $config) {
            $role = Role::query()->updateOrCreate(
                ['name' => $roleSlug],
                ['display_name' => $config['display_name']],
            );

            $ids = collect($config['permissions'])
                ->map(static fn (string $name): ?int => $permissionIdsByName->get($name))
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($ids);
        }
    }
}
