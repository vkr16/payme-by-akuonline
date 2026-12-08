<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['password' => 'password123', 'is_active' => true], $attrs));
    }

    public function test_forgot_password_screen_renders_and_login_links_to_it(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Lupa Kata Sandi?');
        $this->get('/login')->assertSee('Lupa kata sandi?');
    }

    public function test_reset_link_is_sent_to_active_user(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_response_is_identical_for_unknown_email_and_nothing_is_sent(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $knownStatus = session('status');

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', $knownStatus)
            ->assertSessionHasNoErrors();

        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
    }

    public function test_inactive_user_gets_no_link_but_same_response(): void
    {
        Notification::fake();
        $user = $this->user(['is_active' => false]);

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_forgot_password_is_throttled_per_email(): void
    {
        Notification::fake();
        $user = $this->user();

        for ($i = 0; $i < 6; $i++) {
            $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        }

        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = $this->user();
        $oldRemember = $user->remember_token;
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email={$user->email}")
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertRedirect('/login');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-1', $user->password));
        $this->assertNotSame($oldRemember, $user->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        Notification::assertSentTo($user, PasswordChangedNotification::class);
        $this->assertGuest();
    }

    public function test_token_cannot_be_reused(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);
        $payload = ['token' => $token, 'email' => $user->email, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'];

        $this->post('/reset-password', $payload)->assertRedirect('/login');
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = $this->user();

        $this->post('/reset-password', [
            'token' => 'invalid', 'email' => $user->email,
            'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors('email');
    }

    public function test_reset_validates_password_rules(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-password-1', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
    }
}
