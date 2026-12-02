<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_passwords_violating_complexity_rules(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $weakPasswords = [
            'Short1!a',       // dưới 10 ký tự
            'alllowercase1!', // thiếu chữ in hoa
            'ALLUPPERCASE1!', // thiếu chữ in thường
            'NoNumberHere!a', // thiếu chữ số
            'NoSymbolHere12a', // thiếu ký tự đặc biệt
            'Password123!',   // mật khẩu phổ biến trong danh sách chặn
        ];

        foreach ($weakPasswords as $index => $weakPassword) {
            $response = $this->post(route('register.post'), [
                'name' => 'Nguyen Van A',
                'email' => "user{$index}@example.com",
                'phone' => '0901234567',
                'password' => $weakPassword,
                'password_confirmation' => $weakPassword,
            ]);

            $response->assertSessionHasErrors('password');
            $this->assertDatabaseMissing('users', ['email' => "user{$index}@example.com"]);
        }
    }

    public function test_registration_rejects_compromised_password_from_breach_api(): void
    {
        $leakedPassword = 'Str0ng!LeakedPassword';
        $hash = strtoupper(sha1($leakedPassword));
        $suffix = substr($hash, 5);

        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response("{$suffix}:150\n", 200),
        ]);

        $response = $this->post(route('register.post'), [
            'name' => 'Nguyen Van B',
            'email' => 'leaked@example.com',
            'phone' => '0901234568',
            'password' => $leakedPassword,
            'password_confirmation' => $leakedPassword,
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'leaked@example.com']);
    }

    public function test_registration_succeeds_with_strong_uncompromised_password(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $strongPassword = 'D&D#Secure2026!Strong';

        $response = $this->post(route('register.post'), [
            'name' => 'Nguyen Van C',
            'email' => 'strong@example.com',
            'phone' => '0901234569',
            'password' => $strongPassword,
            'password_confirmation' => $strongPassword,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'strong@example.com']);
    }

    public function test_password_reset_enforces_strong_password_policy(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => Hash::make('Old$ecurePass123'),
        ]);

        $token = PasswordBroker::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'weakpass1',
            'password_confirmation' => 'weakpass1',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_profile_password_update_enforces_policy_and_rejects_same_password(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $currentPassword = 'Current#Pass2026!';
        $user = User::factory()->create([
            'password' => Hash::make($currentPassword),
        ]);

        $this->actingAs($user);

        $samePasswordResponse = $this->put(route('profile.password'), [
            'current_password' => $currentPassword,
            'password' => $currentPassword,
            'password_confirmation' => $currentPassword,
        ]);

        $samePasswordResponse->assertSessionHasErrors('password');

        $weakPasswordResponse = $this->put(route('profile.password'), [
            'current_password' => $currentPassword,
            'password' => '1234567890',
            'password_confirmation' => '1234567890',
        ]);

        $weakPasswordResponse->assertSessionHasErrors('password');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'throttle@example.com',
            'password' => Hash::make('Valid#Pass2026!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'WrongPassword123!',
            ])->assertSessionHasErrors('email');
        }

        $throttledResponse = $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'Valid#Pass2026!',
        ]);

        $throttledResponse->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_rejects_mismatched_password_confirmation(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $response = $this->post(route('register.post'), [
            'name' => 'Nguyen Van D',
            'email' => 'mismatch@example.com',
            'phone' => '0901234561',
            'password' => 'D&D#Secure2026!Strong',
            'password_confirmation' => 'D&D#Different2026!',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.com']);
    }

    public function test_registration_still_blocks_common_weak_passwords_when_breach_api_fails(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 500),
        ]);

        $response = $this->post(route('register.post'), [
            'name' => 'Nguyen Van E',
            'email' => 'offlineweak@example.com',
            'phone' => '0901234562',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'offlineweak@example.com']);
    }

    public function test_login_allows_legacy_short_password_and_rejects_inactive_account(): void
    {
        $legacyUser = User::factory()->create([
            'email' => 'legacy@example.com',
            'password' => Hash::make('12345678'),
            'is_active' => true,
        ]);

        $this->post(route('login.post'), [
            'email' => $legacyUser->email,
            'password' => '12345678',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($legacyUser);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $lockedUser = User::factory()->create([
            'email' => 'locked@example.com',
            'password' => Hash::make('Valid#Pass2026!'),
            'is_active' => false,
        ]);

        $this->post(route('login.post'), [
            'email' => $lockedUser->email,
            'password' => 'Valid#Pass2026!',
        ])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_login_rate_limiter_resets_after_successful_login(): void
    {
        $user = User::factory()->create([
            'email' => 'resetlimit@example.com',
            'password' => Hash::make('Valid#Pass2026!'),
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'WrongPass123!',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'Valid#Pass2026!',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_staff_creation_and_update_enforce_password_policy(): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $staffRole = Role::create([
            'name' => 'sales_staff',
            'display_name' => 'Nhân viên bán hàng',
        ]);

        $this->actingAs($admin);

        // Chặn mật khẩu yếu khi tạo nhân viên mới
        $this->post(route('admin.staff.store'), [
            'name' => 'Nhan Vien Yeu',
            'email' => 'weakstaff@example.com',
            'phone' => '0912345678',
            'role_id' => $staffRole->id,
            'password' => 'Weak123!',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'weakstaff@example.com']);

        // Tạo nhân viên mới với mật khẩu chuẩn
        $this->post(route('admin.staff.store'), [
            'name' => 'Nhan Vien Chuan',
            'email' => 'strongstaff@example.com',
            'phone' => '0912345679',
            'role_id' => $staffRole->id,
            'password' => 'Staff#Strong2026!',
        ])->assertRedirect(route('admin.staff.index'));

        $staff = User::where('email', 'strongstaff@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Staff#Strong2026!', $staff->password));

        // Cập nhật bỏ trống mật khẩu -> giữ nguyên mật khẩu cũ
        $this->put(route('admin.staff.update', $staff->id), [
            'name' => 'Nhan Vien Chuan Updated',
            'phone' => '0912345679',
            'role_id' => $staffRole->id,
            'password' => '',
        ])->assertRedirect(route('admin.staff.index'));

        $staff->refresh();
        $this->assertTrue(Hash::check('Staff#Strong2026!', $staff->password));

        // Cập nhật với mật khẩu yếu -> bị chặn
        $this->put(route('admin.staff.update', $staff->id), [
            'name' => 'Nhan Vien Chuan Updated',
            'phone' => '0912345679',
            'role_id' => $staffRole->id,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('password');
    }
}
