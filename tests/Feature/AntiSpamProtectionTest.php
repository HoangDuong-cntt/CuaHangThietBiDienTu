<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AntiSpamProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_forms_render_honeypot_and_block_bots_filling_it(): void
    {
        Mail::fake();

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="_hp_website"', false)
            ->assertSee('readonly', false)
            ->assertSee('data-lpignore="true"', false)
            ->assertSee('data-1p-ignore="true"', false);
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_hp_website"', false)
            ->assertSee('readonly', false)
            ->assertSee('data-lpignore="true"', false)
            ->assertSee('data-1p-ignore="true"', false);
        $this->get(route('password.request'))->assertOk()->assertSee('name="_hp_website"', false);
        $this->get(route('orders.track.form'))->assertOk()->assertSee('name="_hp_website"', false);
        $this->get(route('warranty.form'))->assertOk()->assertSee('name="_hp_website"', false);

        $this->from(route('login'))
            ->post(route('login.post'), [
                '_hp_website' => 'https://bot-spam.example',
                'email' => 'bot@example.com',
                'password' => 'StrongPass#2026!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('spam');

        $this->from(route('register'))
            ->post(route('register.post'), [
                '_hp_website' => 'https://bot-spam.example',
                'name' => 'Bot User',
                'email' => 'bot@example.com',
                'password' => 'StrongPass#2026!',
                'password_confirmation' => 'StrongPass#2026!',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('spam');

        $this->assertDatabaseCount('users', 0);

        $this->from(route('orders.track.form'))
            ->post(route('orders.track'), [
                '_hp_website' => 'https://bot-spam.example',
                'order_code' => 'ST123456',
                'receiver_phone' => '0901234567',
            ])
            ->assertRedirect(route('orders.track.form'))
            ->assertSessionHasErrors('spam');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('reviews.store'), [
                '_hp_website' => 'https://bot-spam.example',
                'product_id' => 1,
                'order_item_id' => 1,
                'rating' => 5,
                'comment' => 'Spam comment',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['spam']);

        $this->actingAs($user)
            ->postJson(route('checkout.store'), [
                '_hp_website' => 'https://bot-spam.example',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['spam']);
    }

    public function test_register_and_password_reset_are_rate_limited(): void
    {
        Mail::fake();
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
                ->post(route('register.post'), [
                    'name' => "Spam {$i}",
                    'email' => "spam{$i}@example.com",
                    'password' => '123',
                ])
                ->assertSessionHasErrors('password');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
            ->post(route('register.post'), [
                'name' => 'Spam Blocked',
                'email' => 'blocked@example.com',
                'password' => 'StrongPass#2026!',
                'password_confirmation' => 'StrongPass#2026!',
            ])
            ->assertStatus(429)
            ->assertSee('Chậm lại một nhịp nhé!')
            ->assertSee('rate-limit-retry-btn', false);

        for ($i = 0; $i < 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.4'])
                ->post(route('register.post'), [
                    'name' => 'Same Email Bot',
                    'email' => 'repeat@example.com',
                    'password' => '123',
                ])
                ->assertSessionHasErrors('password');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.4'])
            ->post(route('register.post'), [
                'name' => 'Same Email Bot',
                'email' => 'repeat@example.com',
                'password' => 'StrongPass#2026!',
                'password_confirmation' => 'StrongPass#2026!',
            ])
            ->assertStatus(429);

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
                ->post(route('password.email'), [
                    'email' => "unknown{$i}@example.com",
                ])
                ->assertSessionHasErrors('email');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
            ->post(route('password.email'), [
                'email' => 'victim@example.com',
            ])
            ->assertStatus(429);

        // Không còn có thể gọi vượt quá 3 lần/phút cho cùng email + IP dù khác số lần tổng IP
        $user = User::factory()->create(['email' => 'target@example.com']);
        Password::broker();

        for ($i = 0; $i < 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.3'])
                ->post(route('password.email'), [
                    'email' => $user->email,
                ]);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.3'])
            ->post(route('password.email'), [
                'email' => $user->email,
            ])
            ->assertStatus(429);
    }

    public function test_ai_chat_blocks_duplicate_bursts_and_rate_limits_excessive_requests(): void
    {
        config(['services.gemini.api_key' => null]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.20.1'])
            ->postJson('/api/ai/chat', [
                'message' => 'Laptop nào pin khỏe?',
                'session_id' => 'spam-sess-1',
            ])
            ->assertOk();

        // Gửi lặp lại chính xác cùng tin nhắn trong 3 giây -> chặn ngay 429
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.20.1'])
            ->postJson('/api/ai/chat', [
                'message' => '  laptop nào pin khỏe?  ',
                'session_id' => 'spam-sess-1',
            ])
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('retry_after', 3);

        // Vượt ngưỡng 15 request/phút cho trợ lý AI
        for ($i = 1; $i <= 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.20.2'])
                ->postJson('/api/ai/chat', [
                    'message' => "Câu hỏi test chống spam số {$i}",
                    'session_id' => 'spam-sess-2',
                ])
                ->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.20.2'])
            ->postJson('/api/ai/chat', [
                'message' => 'Câu hỏi thứ 16 vượt ngưỡng',
                'session_id' => 'spam-sess-2',
            ])
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'retry_after']);
    }

    public function test_coupon_apply_and_order_tracking_are_rate_limited(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.30.1'])
                ->postJson(route('api.coupons.apply'), [
                    'code' => "GUESS{$i}",
                    'subtotal' => 1000000,
                ])
                ->assertStatus(422);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.30.1'])
            ->postJson(route('api.coupons.apply'), [
                'code' => 'GUESS16',
                'subtotal' => 1000000,
            ])
            ->assertStatus(429)
            ->assertJsonPath('success', false);

        for ($i = 1; $i <= 12; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.30.2'])
                ->post(route('orders.track'), [
                    'order_code' => "STFAKE{$i}",
                    'receiver_phone' => '0900000000',
                ])
                ->assertSessionHasErrors('tracking');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.30.2'])
            ->post(route('orders.track'), [
                'order_code' => 'STFAKE13',
                'receiver_phone' => '0900000000',
            ])
            ->assertStatus(429);
    }

    public function test_checkout_and_review_submissions_are_rate_limited(): void
    {
        $user = User::factory()->create();

        $checkoutMiddleware = Route::getRoutes()
            ->getByName('checkout.store')
            ?->gatherMiddleware() ?? [];
        $this->assertContains('antispam', $checkoutMiddleware);
        $this->assertContains('throttle:checkout-submit', $checkoutMiddleware);

        for ($i = 1; $i <= 6; $i++) {
            $this->actingAs($user)
                ->withServerVariables(['REMOTE_ADDR' => '10.10.40.1'])
                ->post(route('orders.cancel', "MISSING-ORDER-{$i}"), [
                    'cancel_reason' => 'Spam hủy đơn liên tục',
                ])
                ->assertNotFound();
        }

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '10.10.40.1'])
            ->post(route('orders.cancel', 'MISSING-ORDER-7'), [
                'cancel_reason' => 'Spam hủy đơn liên tục',
            ])
            ->assertStatus(429);

        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($user)
                ->withServerVariables(['REMOTE_ADDR' => '10.10.40.2'])
                ->postJson(route('reviews.store'), [])
                ->assertStatus(422);
        }

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '10.10.40.2'])
            ->postJson(route('reviews.store'), [])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    public function test_rate_limit_modal_replaces_429_page_and_persists_countdown_across_page_reloads(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/errors/429.blade.php'));

        $baseTime = Carbon::create(2026, 12, 24, 14, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($baseTime);

        try {
            // Kích hoạt rate limit order-lookup (12 lần/phút)
            for ($i = 1; $i <= 12; $i++) {
                $this->withServerVariables(['REMOTE_ADDR' => '10.10.50.1'])
                    ->from(route('orders.track.form'))
                    ->post(route('orders.track'), [
                        'order_code' => "STSPAM{$i}",
                        'receiver_phone' => '0900000000',
                    ])
                    ->assertSessionHasErrors('tracking');
            }

            $blockedResponse = $this->withServerVariables(['REMOTE_ADDR' => '10.10.50.1'])
                ->from(route('orders.track.form'))
                ->post(route('orders.track'), [
                    'order_code' => 'STSPAM13',
                    'receiver_phone' => '0900000000',
                ]);

            $blockedResponse
                ->assertStatus(429)
                ->assertSee('id="dd-rate-limit-modal"', false)
                ->assertSee('data-active="1"', false)
                ->assertSee('Chậm lại một nhịp nhé!')
                ->assertSee('rate-limit-retry-btn', false);

            // Giả lập user tải lại trang (F5 / mở lại /orders/track hoặc trang chủ) sau 25 giây -> vẫn phải bị khóa với thời gian còn lại giảm đúng 25s
            Carbon::setTestNow($baseTime->copy()->addSeconds(25));

            $reloadedPage = $this->withServerVariables(['REMOTE_ADDR' => '10.10.50.1'])
                ->get(route('orders.track.form'));

            $reloadedPage
                ->assertOk()
                ->assertSee('id="dd-rate-limit-modal"', false)
                ->assertSee('data-active="1"', false)
                ->assertSee('data-server-now="'.$baseTime->copy()->addSeconds(25)->getTimestamp().'"', false);

            $homeWhileLocked = $this->withServerVariables(['REMOTE_ADDR' => '10.10.50.1'])
                ->get(route('home'));

            $homeWhileLocked
                ->assertOk()
                ->assertSee('id="dd-rate-limit-modal"', false)
                ->assertSee('data-active="1"', false);

            // Sau khi hết thời gian khóa -> mở khóa bình thường khi tải lại trang
            Carbon::setTestNow($baseTime->copy()->addSeconds(65));

            $unlockedPage = $this->withServerVariables(['REMOTE_ADDR' => '10.10.50.1'])
                ->get(route('orders.track.form'));

            $unlockedPage
                ->assertOk()
                ->assertSee('data-active="0"', false);
        } finally {
            Carbon::setTestNow();
        }
    }
}
