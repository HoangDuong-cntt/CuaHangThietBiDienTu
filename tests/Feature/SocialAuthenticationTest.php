<?php

namespace Tests\Feature;

use App\Enums\SocialProvider;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider as SocialiteProviderContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SocialAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_display_all_social_providers(): void
    {
        foreach ([route('login'), route('register')] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('Google');
            $response->assertSee('Facebook');
            $response->assertSee('GitHub');
            $response->assertSee('Discord');
        }
    }

    public function test_invalid_social_provider_returns_not_found(): void
    {
        $this->get('/auth/tiktok/redirect')->assertNotFound();
        $this->get('/auth/tiktok/callback')->assertNotFound();
    }

    public function test_unconfigured_provider_redirects_back_with_helpful_error(): void
    {
        config()->set('services.github.client_id', null);
        config()->set('services.github.client_secret', null);

        $response = $this->get(route('social.redirect', ['provider' => 'github']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'GITHUB_CLIENT_ID'));
    }

    public function test_configured_discord_driver_is_registered_and_redirects(): void
    {
        config()->set('services.discord.client_id', 'discord-client-id');
        config()->set('services.discord.client_secret', 'discord-client-secret');
        config()->set('services.discord.redirect', 'https://example.test/auth/discord/callback');

        $response = $this->get(route('social.redirect', ['provider' => 'discord']));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('discord.com/api/oauth2/authorize', $location);
        $this->assertStringContainsString('client_id=discord-client-id', $location);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function providerNames(): array
    {
        return [
            'google' => ['google'],
            'facebook' => ['facebook'],
            'github' => ['github'],
            'discord' => ['discord'],
        ];
    }

    #[DataProvider('providerNames')]
    public function test_guest_can_register_and_login_with_each_social_provider(string $provider): void
    {
        $this->configureProvider($provider);

        $socialUser = $this->fakeSocialiteUser(
            id: "{$provider}-uid-1001",
            name: "Tester {$provider}",
            email: "{$provider}.user@example.test",
            avatar: "https://cdn.example.test/{$provider}.png",
        );

        $this->mockSocialiteDriver($provider, $socialUser);

        $response = $this->get(route('social.callback', ['provider' => $provider]));

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $user = User::query()->where('email', "{$provider}.user@example.test")->first();
        $this->assertNotNull($user);
        $this->assertSame('customer', $user->role);
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => $provider,
            'provider_id' => "{$provider}-uid-1001",
            'provider_email' => "{$provider}.user@example.test",
        ]);
    }

    public function test_returning_social_user_logs_into_existing_account_without_duplication(): void
    {
        $this->configureProvider('discord');

        $user = User::factory()->create([
            'email' => 'discord.returning@example.test',
            'is_active' => true,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => SocialProvider::Discord,
            'provider_id' => 'discord-999',
            'provider_email' => 'discord.returning@example.test',
        ]);

        $this->mockSocialiteDriver('discord', $this->fakeSocialiteUser(
            id: 'discord-999',
            name: 'Discord Returning',
            email: 'discord.returning@example.test',
        ));

        $response = $this->get(route('social.callback', ['provider' => 'discord']));

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, SocialAccount::query()->count());
    }

    public function test_existing_email_user_is_automatically_linked_on_social_login(): void
    {
        $this->configureProvider('github');

        $user = User::factory()->create([
            'email' => 'shared@example.test',
            'is_active' => true,
        ]);

        $this->mockSocialiteDriver('github', $this->fakeSocialiteUser(
            id: 'github-777',
            name: 'Shared Dev',
            email: 'SHARED@example.test',
        ));

        $response = $this->get(route('social.callback', ['provider' => 'github']));

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'github',
            'provider_id' => 'github-777',
            'provider_email' => 'shared@example.test',
        ]);
    }

    public function test_provider_without_email_is_rejected_gracefully(): void
    {
        $this->configureProvider('facebook');

        $this->mockSocialiteDriver('facebook', $this->fakeSocialiteUser(
            id: 'fb-no-email-123',
            name: 'Phone Only User',
            email: null,
        ));

        $response = $this->get(route('social.callback', ['provider' => 'facebook']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertSame(0, User::query()->count());
    }

    public function test_inactive_user_cannot_login_via_social_provider(): void
    {
        $this->configureProvider('github');

        $user = User::factory()->create([
            'email' => 'locked@example.test',
            'is_active' => false,
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => SocialProvider::Github,
            'provider_id' => 'gh-locked',
            'provider_email' => 'locked@example.test',
        ]);

        $this->mockSocialiteDriver('github', $this->fakeSocialiteUser(
            id: 'gh-locked',
            name: 'Locked User',
            email: 'locked@example.test',
        ));

        $response = $this->get(route('social.callback', ['provider' => 'github']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_cancelled_oauth_callback_redirects_with_friendly_error(): void
    {
        $this->configureProvider('discord');

        $response = $this->get(route('social.callback', ['provider' => 'discord', 'error' => 'access_denied']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Bạn đã hủy kết nối với Discord.');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_link_and_unlink_social_account_from_profile(): void
    {
        $this->configureProvider('discord');

        $user = User::factory()->create(['is_active' => true]);

        $this->mockSocialiteDriver('discord', $this->fakeSocialiteUser(
            id: 'discord-profile-1',
            name: 'Profile Linker',
            email: 'linker@example.test',
        ));

        $linkResponse = $this->actingAs($user)
            ->get(route('social.callback', ['provider' => 'discord']));

        $linkResponse->assertRedirect(route('profile.edit'));
        $linkResponse->assertSessionHas('success');
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'discord',
            'provider_id' => 'discord-profile-1',
        ]);

        $profileResponse = $this->actingAs($user)->get(route('profile.edit'));
        $profileResponse->assertOk();
        $profileResponse->assertSee('Tài khoản mạng xã hội đã liên kết');
        $profileResponse->assertSee('Đã liên kết');

        $unlinkResponse = $this->actingAs($user)
            ->delete(route('profile.social.unlink', ['provider' => 'discord']));

        $unlinkResponse->assertRedirect(route('profile.edit'));
        $unlinkResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'discord',
        ]);
    }

    public function test_authenticated_user_cannot_link_social_account_already_owned_by_another_user(): void
    {
        $this->configureProvider('github');

        $owner = User::factory()->create(['is_active' => true]);
        $otherUser = User::factory()->create(['is_active' => true]);

        SocialAccount::create([
            'user_id' => $owner->id,
            'provider' => SocialProvider::Github,
            'provider_id' => 'gh-owned-by-first',
            'provider_email' => 'owner@example.test',
        ]);

        $this->mockSocialiteDriver('github', $this->fakeSocialiteUser(
            id: 'gh-owned-by-first',
            name: 'Owner GitHub',
            email: 'owner@example.test',
        ));

        $response = $this->actingAs($otherUser)
            ->get(route('social.callback', ['provider' => 'github']));

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $owner->id,
            'provider' => 'github',
            'provider_id' => 'gh-owned-by-first',
        ]);
    }

    public function test_long_facebook_avatar_url_does_not_overflow_users_avatar_column(): void
    {
        $this->configureProvider('facebook');

        $longAvatarUrl = 'https://scontent.fdad3-5.fna.fbcdn.net/v/t1.30497-1/avatar.jpg?'.str_repeat('a=1234567890&', 28);
        $this->assertGreaterThan(255, strlen($longAvatarUrl));
        $this->assertLessThanOrEqual(500, strlen($longAvatarUrl));

        $this->mockSocialiteDriver('facebook', $this->fakeSocialiteUser(
            id: 'fb-long-avatar-1',
            name: 'Long Avatar User',
            email: 'fb.longavatar@example.test',
            avatar: $longAvatarUrl,
        ));

        $response = $this->get(route('social.callback', ['provider' => 'facebook']));

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'fb.longavatar@example.test',
            'avatar' => null,
        ]);
        $this->assertDatabaseHas('social_accounts', [
            'provider' => 'facebook',
            'provider_id' => 'fb-long-avatar-1',
            'avatar' => $longAvatarUrl,
        ]);
    }

    public function test_legacy_google_callback_route_still_works(): void
    {
        $this->configureProvider('google');

        $this->mockSocialiteDriver('google', $this->fakeSocialiteUser(
            id: 'google-legacy-42',
            name: 'Legacy Google User',
            email: 'legacy.google@example.test',
        ));

        $response = $this->get(route('login.google.callback'));

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'legacy.google@example.test',
            'google_id' => 'google-legacy-42',
        ]);
        $this->assertDatabaseHas('social_accounts', [
            'provider' => 'google',
            'provider_id' => 'google-legacy-42',
        ]);
    }

    private function configureProvider(string $provider): void
    {
        config()->set("services.{$provider}.client_id", "{$provider}-test-client-id");
        config()->set("services.{$provider}.client_secret", "{$provider}-test-client-secret");
        config()->set("services.{$provider}.redirect", "https://example.test/auth/{$provider}/callback");
    }

    private function fakeSocialiteUser(
        string $id,
        string $name,
        ?string $email,
        ?string $avatar = null
    ): SocialiteUser {
        return (new SocialiteUser)->map([
            'id' => $id,
            'name' => $name,
            'nickname' => $name,
            'email' => $email,
            'avatar' => $avatar,
        ]);
    }

    private function mockSocialiteDriver(string $provider, SocialiteUser $socialiteUser): void
    {
        $driver = Mockery::mock(SocialiteProviderContract::class);
        $driver->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with($provider)
            ->andReturn($driver);
    }
}
