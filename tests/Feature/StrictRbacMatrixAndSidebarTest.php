<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StrictRbacMatrixAndSidebarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RbacMatrix::sync();
    }

    public function test_rbac_matrix_seeds_all_22_permissions_and_5_default_roles(): void
    {
        $this->assertSame(24, Permission::query()->count());
        $this->assertNotNull(Permission::query()->where('name', 'manage_tech_news')->first());
        $this->assertNotNull(Permission::query()->where('name', 'manage_questions')->first());
        $this->assertNull(Permission::query()->where('name', 'export_reports')->first());
        $this->assertSame(0, Permission::query()
            ->whereIn('name', ['manage_service_requests', 'manage_maintenance_reminders'])
            ->count());

        foreach (['admin', 'sales_staff', 'warehouse_staff', 'warranty_staff', 'marketing_staff'] as $roleSlug) {
            $this->assertNotNull(Role::query()->where('name', $roleSlug)->first(), "Thiếu vai trò mặc định: {$roleSlug}");
        }
    }

    public function test_sales_staff_can_only_access_permitted_routes_and_sidebar_hides_unauthorized_links(): void
    {
        $salesRole = Role::query()->where('name', 'sales_staff')->firstOrFail();
        $salesUser = User::factory()->create([
            'role' => 'staff',
            'role_id' => $salesRole->id,
            'is_active' => true,
        ]);

        // Các route được cấp quyền
        $this->actingAs($salesUser)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($salesUser)->get(route('admin.quick-lookup.index'))->assertOk();
        $this->actingAs($salesUser)->get(route('admin.coupons.index'))->assertOk();
        $this->actingAs($salesUser)->get(route('admin.trade-in.requests.index'))->assertOk();

        // Chặn tuyệt đối các route KHÔNG được cấp quyền (truy cập trực tiếp URL / POST / PUT)
        $this->actingAs($salesUser)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.inventory.low-stock'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.devices.index'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.marketing.campaigns.index'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.marketing.videos.index'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.staff.index'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.branches.index'))->assertForbidden();
        $this->actingAs($salesUser)->get(route('admin.settings.store.edit'))->assertForbidden();
        $this->actingAs($salesUser)->post(route('admin.branches.store'), ['name' => 'Hack'])->assertForbidden();

        // Sidebar ẩn hoàn toàn các mục không có quyền
        $html = $this->actingAs($salesUser)->get(route('admin.orders.index'))->getContent();
        $this->assertStringContainsString('Đơn hàng &amp; Vận chuyển', $html);
        $this->assertStringNotContainsString(route('admin.inventory.low-stock'), $html);
        $this->assertStringNotContainsString(route('admin.products.index'), $html);
        $this->assertStringNotContainsString(route('admin.roles.index'), $html);
        $this->assertStringNotContainsString(route('admin.branches.index'), $html);
        $this->assertStringNotContainsString(route('admin.settings.store.edit'), $html);
    }

    public function test_warranty_staff_entry_redirects_to_first_permitted_route_and_blocks_dashboard_and_orders(): void
    {
        $warrantyRole = Role::query()->where('name', 'warranty_staff')->firstOrFail();
        $warrantyUser = User::factory()->create([
            'role' => 'staff',
            'role_id' => $warrantyRole->id,
            'is_active' => true,
        ]);

        // Không có view_dashboard -> /admin tự chuyển tới quick-lookup thay vì 403
        $this->actingAs($warrantyUser)
            ->get(route('admin.entry'))
            ->assertRedirect(route('admin.quick-lookup.index'));

        $this->actingAs($warrantyUser)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($warrantyUser)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($warrantyUser)->get(route('admin.devices.index'))->assertOk();
        $this->actingAs($warrantyUser)->get(route('admin.warranty-policies.index'))->assertOk();
    }

    public function test_marketing_staff_has_campaign_and_video_access_but_no_orders_or_system_access(): void
    {
        $marketingRole = Role::query()->where('name', 'marketing_staff')->firstOrFail();
        $marketingUser = User::factory()->create([
            'role' => 'staff',
            'role_id' => $marketingRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($marketingUser)->get(route('admin.marketing.campaigns.index'))->assertOk();
        $this->actingAs($marketingUser)->get(route('admin.marketing.videos.index'))->assertOk();
        $this->actingAs($marketingUser)->get(route('admin.banners.index'))->assertOk();
        $this->actingAs($marketingUser)->get(route('admin.coupons.index'))->assertOk();

        $this->actingAs($marketingUser)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($marketingUser)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($marketingUser)->get(route('admin.staff.index'))->assertForbidden();
    }

    public function test_staff_with_zero_permissions_is_blocked_everywhere_including_quick_lookup(): void
    {
        $emptyRole = Role::query()->create([
            'name' => 'intern_empty',
            'display_name' => 'Thực tập sinh chưa cấp quyền',
        ]);
        $staff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $emptyRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($staff)->get(route('admin.entry'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.quick-lookup.index'))->assertForbidden();
        $this->actingAs($staff)->getJson(route('admin.quick-lookup.search', ['q' => 'iphone']))->assertForbidden();
    }

    public function test_non_admin_staff_with_manage_users_cannot_escalate_to_admin_or_lock_admin(): void
    {
        $hrRole = Role::query()->create([
            'name' => 'hr_manager',
            'display_name' => 'Quản lý nhân sự',
        ]);
        $hrRole->permissions()->sync([
            Permission::query()->where('name', 'manage_users')->value('id'),
        ]);

        $hrStaff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $hrRole->id,
            'is_active' => true,
        ]);

        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $adminUser = User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // Không thể bổ nhiệm role admin
        $this->actingAs($hrStaff)
            ->post(route('admin.staff.assign-existing'), [
                'user_id' => $customer->id,
                'role_id' => $adminRole->id,
            ])
            ->assertForbidden();

        // Không thể khóa hoặc giáng chức tài khoản Admin
        $this->actingAs($hrStaff)->post(route('admin.staff.toggle-status', $adminUser->id))->assertForbidden();
        $this->actingAs($hrStaff)->post(route('admin.staff.demote', $adminUser->id))->assertForbidden();
    }
}
