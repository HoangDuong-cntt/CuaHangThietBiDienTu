<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\LoyaltyLedgerService;
use App\Services\LoyaltySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoyaltyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_admin_loyalty_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.loyalty.members.index'))
            ->assertRedirect();

        $this->actingAs($customer)
            ->get(route('admin.loyalty.rules.edit'))
            ->assertRedirect();

        $this->actingAs($customer)
            ->get(route('admin.loyalty.reports'))
            ->assertRedirect();
    }

    public function test_staff_with_permission_can_view_loyalty_but_cannot_mutate_rules_or_adjust_points(): void
    {
        $role = Role::query()->create(['name' => 'loyalty_viewer', 'display_name' => 'Loyalty Viewer']);
        $permission = Permission::query()->firstOrCreate(
            ['name' => 'manage_loyalty'],
            ['description' => 'Quản lý điểm hội viên'],
        );
        $role->permissions()->attach($permission);

        $staff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $role->id,
        ]);

        $customer = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('admin.loyalty.members.index'))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('admin.loyalty.members.show', $customer))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('admin.loyalty.reports'))
            ->assertOk();

        $this->actingAs($staff)
            ->post(route('admin.loyalty.members.adjust', $customer), [
                'direction' => 'add',
                'points' => 100,
                'reason' => 'Staff thử cộng điểm',
            ])
            ->assertForbidden();

        $this->actingAs($staff)
            ->put(route('admin.loyalty.rules.update'), [
                'vnd_per_point' => 10000,
                'point_value_vnd' => 100,
                'maximum_redemption_percent' => 10,
                'tiers' => [
                    ['name' => 'Thành viên', 'threshold_vnd' => 0, 'multiplier' => 1],
                ],
            ])
            ->assertForbidden();
    }

    public function test_admin_can_search_members_view_balance_and_adjust_points_safely(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Tran Van Khach', 'email' => 'khach@example.com']);
        $other = User::factory()->create(['name' => 'Le Thi Khac', 'email' => 'khac@example.com']);

        $ledger = app(LoyaltyLedgerService::class);
        $ledger->awardPending($customer, 250, 'seed:cust', availableAt: now());
        $ledger->activateDuePoints();
        $ledger->awardPending($other, 100, 'seed:other');

        $this->actingAs($admin)
            ->get(route('admin.loyalty.members.index', ['search' => 'Tran Van Khach']))
            ->assertOk()
            ->assertSee('Tran Van Khach')
            ->assertSee('250')
            ->assertDontSee('Le Thi Khac');

        $this->actingAs($admin)
            ->post(route('admin.loyalty.members.adjust', $customer), [
                'direction' => 'add',
                'points' => 150,
                'reason' => 'Bù điểm khuyến mãi',
            ])
            ->assertRedirect(route('admin.loyalty.members.show', $customer));

        $this->assertSame(400, $customer->loyaltyMembership()->value('available_points'));
        $this->assertDatabaseHas('loyalty_point_transactions', [
            'loyalty_membership_id' => $customer->loyaltyMembership()->value('id'),
            'created_by' => $admin->id,
            'type' => 'adjustment',
            'points' => 150,
            'reason' => 'Bù điểm khuyến mãi',
            'expires_at' => null,
        ]);

        // Subtracting more than available_points must fail and keep balance unchanged.
        $this->actingAs($admin)
            ->from(route('admin.loyalty.members.show', $customer))
            ->post(route('admin.loyalty.members.adjust', $customer), [
                'direction' => 'subtract',
                'points' => 999,
                'reason' => 'Trừ vượt số dư',
            ])
            ->assertRedirect(route('admin.loyalty.members.show', $customer))
            ->assertSessionHasErrors('points');

        $this->assertSame(400, $customer->loyaltyMembership()->value('available_points'));

        // Valid subtraction reduces available_points accurately.
        $this->actingAs($admin)
            ->post(route('admin.loyalty.members.adjust', $customer), [
                'direction' => 'subtract',
                'points' => 100,
                'reason' => 'Thu hồi điểm hoàn đơn',
            ])
            ->assertRedirect(route('admin.loyalty.members.show', $customer));

        $this->assertSame(300, $customer->loyaltyMembership()->value('available_points'));
    }

    public function test_admin_can_update_rules_and_requires_zero_threshold_tier(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.loyalty.rules.edit'))
            ->put(route('admin.loyalty.rules.update'), [
                'vnd_per_point' => 20000,
                'point_value_vnd' => 200,
                'maximum_redemption_percent' => 15,
                'tiers' => [
                    ['name' => 'Bạc', 'threshold_vnd' => 5000000, 'multiplier' => 1.5],
                ],
            ])
            ->assertRedirect(route('admin.loyalty.rules.edit'))
            ->assertSessionHasErrors('tiers');

        $this->actingAs($admin)
            ->from(route('admin.loyalty.rules.edit'))
            ->put(route('admin.loyalty.rules.update'), [
                'vnd_per_point' => 20000,
                'point_value_vnd' => 200,
                'maximum_redemption_percent' => 15,
                'tiers' => [
                    ['name' => 'Thành viên', 'threshold_vnd' => 0, 'multiplier' => 1],
                    ['name' => 'VIP', 'threshold_vnd' => 10000000, 'multiplier' => 2],
                ],
            ])
            ->assertRedirect(route('admin.loyalty.rules.edit'))
            ->assertSessionHas('success');

        $rules = app(LoyaltySettings::class)->all();
        $this->assertSame(20000, $rules['vnd_per_point']);
        $this->assertSame(200, $rules['point_value_vnd']);
        $this->assertSame(15, $rules['maximum_redemption_percent']);
        $this->assertArrayNotHasKey('pending_days', $rules);
        $this->assertArrayNotHasKey('expiration_months', $rules);
        $this->assertCount(2, $rules['tiers']);

        $this->actingAs($admin)
            ->get(route('admin.loyalty.rules.edit'))
            ->assertOk()
            ->assertDontSee('expiration_months')
            ->assertSee('Điểm tích lũy không hết hạn');
    }

    public function test_legacy_loyalty_rules_cannot_delay_or_expire_new_points(): void
    {
        StoreSetting::setMany([
            'loyalty_rules' => json_encode([
                'pending_days' => 7,
                'expiration_months' => 1,
            ], JSON_THROW_ON_ERROR),
        ]);

        $rules = app(LoyaltySettings::class)->all();

        $this->assertArrayNotHasKey('pending_days', $rules);
        $this->assertArrayNotHasKey('expiration_months', $rules);
    }

    public function test_admin_loyalty_report_displays_accurate_totals(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $ledger = app(LoyaltyLedgerService::class);

        $ledger->awardPending($customer, 300, 'report:earn', availableAt: now());
        $ledger->activateDuePoints();
        $ledger->redeem($customer, 120, 'report:redeem');

        $this->actingAs($admin)
            ->get(route('admin.loyalty.reports'))
            ->assertOk()
            ->assertSee('300')
            ->assertSee('120')
            ->assertSee('180');
    }
}
