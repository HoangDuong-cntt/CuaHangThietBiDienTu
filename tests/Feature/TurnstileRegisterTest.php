<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ]);
    }

    public function test_register_page_renders_turnstile_widget_script_and_csp_allows_cloudflare(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false)
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="1x00000000000000000000AA"', false);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);
    }

    public function test_registration_is_blocked_when_turnstile_token_is_missing_and_preserves_non_password_input(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $response = $this->from(route('register'))
            ->post(route('register.post'), [
                'name' => 'Nguyễn Văn An',
                'email' => 'missing-token@example.com',
                'phone' => '0901234567',
                'password' => 'Strong#Pass2026!',
                'password_confirmation' => 'Strong#Pass2026!',
            ]);

        $response->assertRedirect(route('register'))
            ->assertSessionHasErrors('cf-turnstile-response')
            ->assertSessionHasInput('name', 'Nguyễn Văn An')
            ->assertSessionHasInput('email', 'missing-token@example.com')
            ->assertSessionHasInput('phone', '0901234567');

        $this->assertDatabaseMissing('users', ['email' => 'missing-token@example.com']);
        $this->assertGuest();
    }

    public function test_registration_is_blocked_when_cloudflare_returns_invalid_token_and_excludes_password_from_old_input(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $response = $this->from(route('register'))
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->post(route('register.post'), [
                'name' => 'Trần Thị B',
                'email' => 'invalid-token@example.com',
                'phone' => '0912345678',
                'password' => 'Strong#Pass2026!',
                'password_confirmation' => 'Strong#Pass2026!',
                'cf-turnstile-response' => 'fake-invalid-token',
            ]);

        $response->assertRedirect(route('register'))
            ->assertSessionHasErrors('cf-turnstile-response')
            ->assertSessionHasInput('name', 'Trần Thị B')
            ->assertSessionHasInput('email', 'invalid-token@example.com')
            ->assertSessionHasInput('phone', '0912345678');

        $this->assertNull(session()->getOldInput('password'));
        $this->assertNull(session()->getOldInput('password_confirmation'));
        $this->assertDatabaseMissing('users', ['email' => 'invalid-token@example.com']);
        $this->assertGuest();
    }

    public function test_registration_is_blocked_gracefully_when_cloudflare_is_unreachable(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
            'challenges.cloudflare.com/turnstile/v0/siteverify' => static function (): never {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        $response = $this->from(route('register'))
            ->post(route('register.post'), [
                'name' => 'Lê Văn C',
                'email' => 'network-err@example.com',
                'phone' => '0987654321',
                'password' => 'Strong#Pass2026!',
                'password_confirmation' => 'Strong#Pass2026!',
                'cf-turnstile-response' => 'some-token',
            ]);

        $response->assertRedirect(route('register'))
            ->assertSessionHasErrors('cf-turnstile-response')
            ->assertSessionHasInput('email', 'network-err@example.com');

        $this->assertDatabaseMissing('users', ['email' => 'network-err@example.com']);
        $this->assertGuest();
    }

    public function test_registration_succeeds_when_cloudflare_turnstile_verification_passes(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'localhost',
            ], 200),
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->post(route('register.post'), [
                'name' => 'Phạm Minh Duy',
                'email' => 'turnstile-pass@example.com',
                'phone' => '0931234567',
                'password' => 'Strong#Pass2026!',
                'password_confirmation' => 'Strong#Pass2026!',
                'cf-turnstile-response' => 'XXXX.DUMMY.TOKEN.XXXX',
            ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'turnstile-pass@example.com',
            'role' => 'customer',
            'is_active' => true,
        ]);

        Http::assertSent(static function (Request $request): bool {
            return $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
                && $request->isForm()
                && $request['secret'] === '1x0000000000000000000000000000000AA'
                && $request['response'] === 'XXXX.DUMMY.TOKEN.XXXX'
                && $request['remoteip'] === '198.51.100.25';
        });
    }

    public function test_login_page_renders_turnstile_widget_script_and_csp_allows_cloudflare(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false)
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="1x00000000000000000000AA"', false);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);
    }

    public function test_login_is_blocked_when_turnstile_token_is_missing_and_preserves_email(): void
    {
        User::factory()->create([
            'email' => 'login-missing-token@example.com',
            'password' => Hash::make('Strong#Pass2026!'),
            'is_active' => true,
        ]);

        $response = $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => 'login-missing-token@example.com',
                'password' => 'Strong#Pass2026!',
            ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('cf-turnstile-response')
            ->assertSessionHasInput('email', 'login-missing-token@example.com');

        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();
    }

    public function test_login_is_blocked_when_cloudflare_returns_invalid_token_and_excludes_password(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        User::factory()->create([
            'email' => 'login-invalid-token@example.com',
            'password' => Hash::make('Strong#Pass2026!'),
            'is_active' => true,
        ]);

        $response = $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => 'login-invalid-token@example.com',
                'password' => 'Strong#Pass2026!',
                'cf-turnstile-response' => 'fake-invalid-token',
            ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('cf-turnstile-response')
            ->assertSessionHasInput('email', 'login-invalid-token@example.com');

        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();
    }

    public function test_login_is_blocked_gracefully_when_cloudflare_is_unreachable(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => static function (): never {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        User::factory()->create([
            'email' => 'login-network-err@example.com',
            'password' => Hash::make('Strong#Pass2026!'),
            'is_active' => true,
        ]);

        $response = $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => 'login-network-err@example.com',
                'password' => 'Strong#Pass2026!',
                'cf-turnstile-response' => 'some-token',
            ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('cf-turnstile-response')
            ->assertSessionHasInput('email', 'login-network-err@example.com');

        $this->assertGuest();
    }

    public function test_login_succeeds_when_cloudflare_turnstile_verification_passes(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'localhost',
            ], 200),
        ]);

        $user = User::factory()->create([
            'email' => 'login-turnstile-pass@example.com',
            'password' => Hash::make('Strong#Pass2026!'),
            'is_active' => true,
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->post(route('login.post'), [
                'email' => 'login-turnstile-pass@example.com',
                'password' => 'Strong#Pass2026!',
                'cf-turnstile-response' => 'XXXX.DUMMY.TOKEN.XXXX',
            ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        Http::assertSent(static function (Request $request): bool {
            return $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
                && $request->isForm()
                && $request['secret'] === '1x0000000000000000000000000000000AA'
                && $request['response'] === 'XXXX.DUMMY.TOKEN.XXXX'
                && $request['remoteip'] === '198.51.100.30';
        });
    }

    public function test_login_and_register_hide_and_bypass_turnstile_when_disabled(): void
    {
        config(['services.turnstile.enabled' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('class="cf-turnstile"', false)
            ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('class="cf-turnstile"', false)
            ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);

        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $this->post(route('register.post'), [
            'name' => 'No Turnstile User',
            'email' => 'noturnstile@example.com',
            'phone' => '0901234567',
            'password' => 'Strong#Pass2026!',
            'password_confirmation' => 'Strong#Pass2026!',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('users', ['email' => 'noturnstile@example.com']);
        $this->post(route('logout'));

        $this->post(route('login.post'), [
            'email' => 'noturnstile@example.com',
            'password' => 'Strong#Pass2026!',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        Http::assertNothingSent();
    }
}
