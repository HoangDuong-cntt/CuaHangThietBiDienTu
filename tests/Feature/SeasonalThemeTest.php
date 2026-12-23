<?php

namespace Tests\Feature;

use App\Models\MarketingCampaign;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\SeasonalThemeService;
use App\Support\RbacMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeasonalThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        RbacMatrix::sync();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createAdminUser(): User
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();

        return User::factory()->create([
            'role' => 'admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);
    }

    public function test_customer_and_unauthorized_staff_cannot_update_seasonal_theme_and_admin_can_save(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->put(route('admin.settings.store.seasonal.update'), [
                'seasonal_theme_mode' => SeasonalThemeService::THEME_NOEL,
                'seasonal_effect_intensity' => SeasonalThemeService::INTENSITY_MEDIUM,
            ])
            ->assertRedirect();

        $salesRole = Role::query()->where('name', 'sales_staff')->firstOrFail();
        $salesStaff = User::factory()->create([
            'role' => 'staff',
            'role_id' => $salesRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($salesStaff)
            ->put(route('admin.settings.store.seasonal.update'), [
                'seasonal_theme_mode' => SeasonalThemeService::THEME_NOEL,
                'seasonal_effect_intensity' => SeasonalThemeService::INTENSITY_MEDIUM,
            ])
            ->assertForbidden();

        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.store.seasonal.update'), [
                'seasonal_theme_mode' => SeasonalThemeService::THEME_NOEL,
                'seasonal_effects_enabled' => '1',
                'seasonal_user_toggle_enabled' => '1',
                'seasonal_effect_intensity' => SeasonalThemeService::INTENSITY_LOW,
                'seasonal_noel_starts_at' => '2026-12-01T00:00',
                'seasonal_noel_expires_at' => '2026-12-31T23:59',
                'seasonal_noel_greeting' => 'Giáng sinh ấm áp cùng D&D.',
                'seasonal_tet_starts_at' => '2027-01-25T00:00',
                'seasonal_tet_expires_at' => '2027-02-15T23:59',
                'seasonal_tet_greeting' => SeasonalThemeService::DEFAULT_TET_GREETING,
                'seasonal_bts_greeting' => SeasonalThemeService::DEFAULT_BTS_GREETING,
            ])
            ->assertRedirect(route('admin.settings.store.edit', ['tab' => 'seasonal']))
            ->assertSessionHas('success');

        $this->assertSame(SeasonalThemeService::THEME_NOEL, StoreSetting::getValue('seasonal_theme_mode'));
        $this->assertSame(SeasonalThemeService::INTENSITY_LOW, StoreSetting::getValue('seasonal_effect_intensity'));
        $this->assertSame('Giáng sinh ấm áp cùng D&D.', StoreSetting::getValue('seasonal_noel_greeting'));
    }

    public function test_default_mode_renders_default_attribute_without_falling_effects(): void
    {
        StoreSetting::setMany([
            'seasonal_theme_mode' => SeasonalThemeService::THEME_DEFAULT,
            'seasonal_effects_enabled' => '1',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-seasonal-theme="default"', false);
        $response->assertDontSee('seasonal-effects-layer', false);
        $response->assertDontSee('seasonal-snow-particle', false);
        $response->assertDontSee('seasonal-petal-particle', false);
    }

    public function test_noel_mode_renders_snow_on_storefront_and_never_affects_admin_layout(): void
    {
        StoreSetting::setMany([
            'seasonal_theme_mode' => SeasonalThemeService::THEME_NOEL,
            'seasonal_effects_enabled' => '1',
            'seasonal_effect_intensity' => SeasonalThemeService::INTENSITY_MEDIUM,
        ]);

        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertSee('data-seasonal-theme="noel"', false);
        $homeResponse->assertSee('seasonal-effects-layer', false);
        $homeResponse->assertSee('seasonal-snow-particle', false);
        $homeResponse->assertSee('data-seasonal-mascot="santa"', false);
        $homeResponse->assertSee('data-seasonal-mascot="snowman"', false);
        $homeResponse->assertDontSee('seasonal-petal-particle', false);

        $admin = $this->createAdminUser();
        $adminResponse = $this->actingAs($admin)->get(route('admin.settings.store.edit'));
        $adminResponse->assertOk();
        $adminResponse->assertDontSee('data-seasonal-theme=', false);
        $adminResponse->assertDontSee('seasonal-effects-layer', false);
    }

    public function test_tet_mode_renders_apricot_petals_and_custom_greeting(): void
    {
        StoreSetting::setMany([
            'seasonal_theme_mode' => SeasonalThemeService::THEME_TET,
            'seasonal_effects_enabled' => '1',
            'seasonal_tet_greeting' => 'Tết An Khang — Sắm Tech Sang Tại D&D!',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-seasonal-theme="tet"', false);
        $response->assertSee('seasonal-effects-layer', false);
        $response->assertSee('seasonal-petal-particle', false);
        $response->assertSee('data-seasonal-mascot="lion-left"', false);
        $response->assertSee('data-seasonal-mascot="lion-right"', false);
        $response->assertSee('Tết An Khang — Sắm Tech Sang Tại D&D!');
    }

    public function test_auto_mode_switches_accurately_across_noel_tet_back_to_school_and_default(): void
    {
        $tz = 'Asia/Ho_Chi_Minh';

        StoreSetting::setMany([
            'seasonal_theme_mode' => SeasonalThemeService::MODE_AUTO,
            'seasonal_effects_enabled' => '1',
            'seasonal_noel_starts_at' => '2026-12-01 00:00:00',
            'seasonal_noel_expires_at' => '2026-12-31 23:59:59',
            'seasonal_tet_starts_at' => '2027-01-25 00:00:00',
            'seasonal_tet_expires_at' => '2027-02-15 23:59:59',
        ]);

        MarketingCampaign::query()->create([
            'name' => 'Back To School 2026',
            'slug' => 'back-to-school',
            'campaign_type' => MarketingCampaign::TYPE_BACK_TO_SCHOOL,
            'schedule_mode' => MarketingCampaign::MODE_AUTO,
            'is_active' => true,
            'starts_at' => Carbon::create(2026, 8, 1, 0, 0, 0, $tz),
            'expires_at' => Carbon::create(2026, 10, 31, 23, 59, 59, $tz),
        ]);

        $service = app(SeasonalThemeService::class);

        // 1. Trong lịch Noel -> noel
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 30, 0, $tz));
        $this->assertSame(SeasonalThemeService::THEME_NOEL, $service->resolve()['key']);

        // 2. Trong lịch Tết -> tet
        Carbon::setTestNow(Carbon::create(2027, 2, 1, 9, 0, 0, $tz));
        $this->assertSame(SeasonalThemeService::THEME_TET, $service->resolve()['key']);

        // 3. Ngoài Noel/Tết nhưng Back to School đang mở -> back_to_school
        Carbon::setTestNow(Carbon::create(2026, 9, 5, 14, 0, 0, $tz));
        $this->assertSame(SeasonalThemeService::THEME_BACK_TO_SCHOOL, $service->resolve()['key']);

        // 4. Ngoài tất cả các mùa -> default
        Carbon::setTestNow(Carbon::create(2026, 5, 15, 12, 0, 0, $tz));
        $this->assertSame(SeasonalThemeService::THEME_DEFAULT, $service->resolve()['key']);
    }

    public function test_disabling_falling_effects_keeps_theme_accent_but_hides_particle_layer(): void
    {
        StoreSetting::setMany([
            'seasonal_theme_mode' => SeasonalThemeService::THEME_NOEL,
            'seasonal_effects_enabled' => '0',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-seasonal-theme="noel"', false);
        $response->assertSee('seasonal-ribbon', false);
        $response->assertDontSee('seasonal-effects-layer', false);
        $response->assertDontSee('seasonal-snow-particle', false);
    }

    public function test_validation_rejects_invalid_noel_and_tet_date_windows(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->from(route('admin.settings.store.edit', ['tab' => 'seasonal']))
            ->put(route('admin.settings.store.seasonal.update'), [
                'seasonal_theme_mode' => SeasonalThemeService::MODE_AUTO,
                'seasonal_effect_intensity' => SeasonalThemeService::INTENSITY_MEDIUM,
                'seasonal_noel_starts_at' => '2026-12-25T10:00',
                'seasonal_noel_expires_at' => '2026-12-24T10:00',
                'seasonal_tet_starts_at' => '2027-02-10T00:00',
                'seasonal_tet_expires_at' => '2027-02-10T00:00',
            ])
            ->assertRedirect(route('admin.settings.store.edit', ['tab' => 'seasonal']))
            ->assertSessionHasErrors([
                'seasonal_noel_expires_at',
                'seasonal_tet_expires_at',
            ]);
    }
}
