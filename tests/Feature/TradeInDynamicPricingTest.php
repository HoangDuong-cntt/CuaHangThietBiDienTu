<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\TradeInDevice;
use App\Models\User;
use App\Services\TradeInSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradeInDynamicPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_trade_in_rules_and_estimate_reflects_changes_immediately(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $category = Category::factory()->create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $brand = Brand::factory()->create(['name' => 'Apple']);

        $device = TradeInDevice::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_name' => 'iPhone 16 Pro Max',
            'storage_variant' => '256GB',
            'max_trade_in_price' => 20000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 3000000,
            'accept_non_working' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $profiles = app(TradeInSettings::class)->conditionProfiles();
        $payloadProfiles = [];
        foreach ($profiles as $profileKey => $profile) {
            $questionsPayload = [];
            foreach ($profile['questions'] as $qKey => $question) {
                $optsPayload = [];
                foreach ($question['options'] as $optKey => $opt) {
                    $adjPct = round($opt['adjustment'] * 100, 2);
                    if ($profileKey === 'phone' && $qKey === 'screen' && $optKey === 'light_scratch') {
                        $adjPct = -20; // Đổi từ -8% sang -20%
                    }
                    $optsPayload[$optKey] = [
                        'label' => $opt['label'],
                        'adjustment_percent' => $adjPct,
                    ];
                }
                $questionsPayload[$qKey] = [
                    'title' => $question['title'],
                    'options' => $optsPayload,
                ];
            }
            $payloadProfiles[$profileKey] = [
                'label' => $profile['label'],
                'lock_label' => $profile['lock_label'],
                'lock_rejection' => $profile['lock_rejection'],
                'questions' => $questionsPayload,
            ];
        }

        $updateResponse = $this->actingAs($admin)->put(route('admin.trade-in.settings.update'), [
            'min_ratio_percent' => 20,
            'max_ratio_percent' => 100,
            'rounding_step' => 100000,
            'min_device_price' => 200000,
            'grade_1_percent' => 96,
            'grade_2_percent' => 85,
            'grade_3_percent' => 60,
            'grade_labels' => [
                'grade_1' => 'Hạng S — Như mới',
                'grade_2' => 'Hạng A — Đẹp',
                'grade_3' => 'Hạng B — Trung bình',
                'grade_4' => 'Hạng C — Lỗi nặng',
            ],
            'default_sync_trade_in_percent' => 70,
            'default_bonus_percent' => 12,
            'default_max_bonus_amount' => 3500000,
            'appointment_slots_text' => "08:30 - 11:30 | Sáng sớm (08:30 – 11:30)\n14:00 - 18:00 | Chiều (14:00 – 18:00)",
            'profiles' => $payloadProfiles,
        ]);

        $updateResponse->assertRedirect(route('admin.trade-in.settings.edit'));
        $updateResponse->assertSessionHas('success');

        // 20,000,000 * (1 - 0.20) = 16,000,000; ratio = 0.80 < grade_2 (0.85) -> grade_3 ("Hạng B — Trung bình")
        $estimateResponse = $this->postJson(route('trade-in.estimate'), [
            'trade_in_device_id' => $device->id,
            'trade_mode' => 'sell_only',
            'condition' => [
                'power' => 'perfect',
                'screen' => 'light_scratch',
                'body' => 'perfect',
                'accessories' => 'device_only',
                'no_lock' => true,
            ],
        ]);

        $estimateResponse->assertOk();
        $estimateResponse->assertJsonPath('quote.estimated_device_price', 16000000);
        $estimateResponse->assertJsonPath('quote.condition_grade', 'grade_3');
        $estimateResponse->assertJsonPath('quote.condition_grade_label', 'Hạng B — Trung bình');

        // Reset về mặc định -> light_scratch quay về -8% (20tr * 0.92 = 18,400,000, grade_2)
        $resetResponse = $this->actingAs($admin)->post(route('admin.trade-in.settings.reset'));
        $resetResponse->assertRedirect(route('admin.trade-in.settings.edit'));

        $afterReset = $this->postJson(route('trade-in.estimate'), [
            'trade_in_device_id' => $device->id,
            'trade_mode' => 'sell_only',
            'condition' => [
                'power' => 'perfect',
                'screen' => 'light_scratch',
                'body' => 'perfect',
                'accessories' => 'device_only',
                'no_lock' => true,
            ],
        ]);

        $afterReset->assertOk();
        $afterReset->assertJsonPath('quote.estimated_device_price', 18400000);
        $afterReset->assertJsonPath('quote.condition_grade', 'grade_2');
    }

    public function test_admin_can_bulk_adjust_trade_in_device_prices_by_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $phoneCat = Category::factory()->create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $laptopCat = Category::factory()->create(['name' => 'Laptop', 'slug' => 'laptop']);

        $phone = TradeInDevice::create([
            'category_id' => $phoneCat->id,
            'model_name' => 'iPhone 15 Pro',
            'max_trade_in_price' => 20000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 2000000,
            'is_active' => true,
        ]);

        $laptop = TradeInDevice::create([
            'category_id' => $laptopCat->id,
            'model_name' => 'MacBook Air M3',
            'max_trade_in_price' => 25000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 2000000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.trade-in.devices.bulk-adjust'), [
            'category_id' => $phoneCat->id,
            'adjust_mode' => 'percent',
            'adjust_value' => -10,
        ]);

        $response->assertRedirect(route('admin.trade-in.devices.index'));
        $response->assertSessionHas('success');

        $this->assertEquals(18000000.0, (float) $phone->fresh()->max_trade_in_price);
        $this->assertEquals(25000000.0, (float) $laptop->fresh()->max_trade_in_price);
    }

    public function test_admin_can_add_custom_device_profile_with_per_type_rules_and_category_mapping(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $watchCat = Category::factory()->create(['name' => 'Đồng hồ thông minh', 'slug' => 'dong-ho-thong-minh']);

        $watchDevice = TradeInDevice::create([
            'category_id' => $watchCat->id,
            'model_name' => 'Apple Watch Ultra 2',
            'max_trade_in_price' => 10000000,
            'bonus_percent' => 10,
            'max_bonus_amount' => 1000000,
            'is_active' => true,
        ]);

        // Kiểm tra Sidebar Admin có mục Quy tắc định giá Thu cũ
        $settingsPage = $this->actingAs($admin)->get(route('admin.trade-in.settings.edit'));
        $settingsPage->assertOk();
        $settingsPage->assertSee('Quy tắc định giá Thu cũ');
        $settingsPage->assertSee('Thử tính giá trực tiếp');

        $profiles = app(TradeInSettings::class)->conditionProfiles();
        $payloadProfiles = [];
        foreach ($profiles as $profileKey => $profile) {
            $questionsPayload = [];
            foreach ($profile['questions'] as $qKey => $question) {
                $optsPayload = [];
                foreach ($question['options'] as $optKey => $opt) {
                    $optsPayload[] = [
                        'key' => $optKey,
                        'label' => $opt['label'],
                        'adjustment_percent' => round($opt['adjustment'] * 100, 2),
                    ];
                }
                $questionsPayload[$qKey] = [
                    'title' => $question['title'],
                    'options' => $optsPayload,
                ];
            }
            $payloadProfiles[$profileKey] = [
                'label' => $profile['label'],
                'lock_label' => $profile['lock_label'],
                'lock_rejection' => $profile['lock_rejection'],
                'rules_override' => ['min_ratio_percent' => '', 'max_ratio_percent' => '', 'rounding_step' => '', 'min_device_price' => ''],
                'questions' => $questionsPayload,
            ];
        }

        // Thêm loại thiết bị mới: smartwatch với bước làm tròn riêng 10.000đ và option mới strap_missing (-12.5%)
        $payloadProfiles['smartwatch'] = [
            'label' => 'Tiêu chuẩn Đồng hồ thông minh',
            'lock_label' => 'Đã gỡ Activation Lock',
            'lock_rejection' => 'Còn Activation Lock',
            'rules_override' => [
                'min_ratio_percent' => 10,
                'max_ratio_percent' => 100,
                'rounding_step' => 10000,
                'min_device_price' => 100000,
            ],
            'questions' => [
                'power' => [
                    'title' => '1. Pin & Cảm biến',
                    'options' => [
                        ['key' => 'perfect', 'label' => 'Hoàn hảo', 'adjustment_percent' => 0],
                    ],
                ],
                'screen' => [
                    'title' => '2. Mặt kính Sapphire',
                    'options' => [
                        ['key' => 'perfect', 'label' => 'Không trầy', 'adjustment_percent' => 0],
                    ],
                ],
                'body' => [
                    'title' => '3. Khung viền',
                    'options' => [
                        ['key' => 'perfect', 'label' => 'Đẹp', 'adjustment_percent' => 0],
                    ],
                ],
                'accessories' => [
                    'title' => '4. Dây đeo & Sạc',
                    'options' => [
                        ['key' => 'full_box', 'label' => 'Đủ dây + sạc', 'adjustment_percent' => 0],
                        ['key' => 'strap_missing', 'label' => 'Thiếu dây đeo zin', 'adjustment_percent' => -12.5],
                    ],
                ],
            ],
        ];

        $saveResponse = $this->actingAs($admin)->put(route('admin.trade-in.settings.update'), [
            'min_ratio_percent' => 15,
            'max_ratio_percent' => 100,
            'rounding_step' => 50000, // Quy tắc chung là 50.000đ
            'min_device_price' => 50000,
            'grade_1_percent' => 95,
            'grade_2_percent' => 80,
            'grade_3_percent' => 55,
            'grade_labels' => [
                'grade_1' => 'Loại 1',
                'grade_2' => 'Loại 2',
                'grade_3' => 'Loại 3',
                'grade_4' => 'Loại 4',
            ],
            'default_sync_trade_in_percent' => 65,
            'default_bonus_percent' => 10,
            'default_max_bonus_amount' => 3000000,
            'appointment_slots_text' => '09:00 - 12:00 | Buổi sáng',
            'profiles' => $payloadProfiles,
            'category_profile_map' => [
                $watchCat->id => 'smartwatch',
            ],
        ]);

        $saveResponse->assertRedirect(route('admin.trade-in.settings.edit'));

        // 10,000,000 * (1 - 0.125) = 8,750,000 -> làm tròn theo bước riêng 10.000đ = 8,750,000 (nếu dùng bước chung 50k vẫn khớp, thử giá 10,050,000)
        $watchDevice->update(['max_trade_in_price' => 10040000]);
        // 10,040,000 * 0.875 = 8,785,000 -> bước làm tròn riêng 10,000đ = 8,780,000 (khác bước chung 50,000đ = 8,750,000!)
        $estimate = $this->postJson(route('trade-in.estimate'), [
            'trade_in_device_id' => $watchDevice->id,
            'trade_mode' => 'sell_only',
            'condition' => [
                'power' => 'perfect',
                'screen' => 'perfect',
                'body' => 'perfect',
                'accessories' => 'strap_missing',
                'no_lock' => true,
            ],
        ]);

        $estimate->assertOk();
        $estimate->assertJsonPath('quote.profile', 'smartwatch');
        $estimate->assertJsonPath('quote.estimated_device_price', 8780000);
    }
}
