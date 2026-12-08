<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.verification.enforce_from' => now()->subDay()->toDateTimeString()]);
    }

    public function test_registration_sends_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Baru', 'email' => 'baru@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'baru@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_new_unverified_user_is_blocked_from_the_app_but_can_reach_notice_and_account(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get(route('bills.create'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get(route('verification.notice'))->assertOk()->assertSee($user->email);
        $this->actingAs($user)->get(route('account.show'))->assertOk();
    }

    public function test_legacy_unverified_user_is_only_reminded_not_blocked(): void
    {
        $user = User::factory()->unverified()->create(['created_at' => now()->subYear()]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()->assertSee('Email kamu belum diverifikasi');
        $this->actingAs($user)->get(route('account.show'))
            ->assertOk()->assertSee('Email kamu belum diverifikasi')->assertSee('Belum diverifikasi');
    }

    public function test_verified_user_sees_no_alert(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Email kamu belum diverifikasi');
        $this->actingAs($user)->get(route('account.show'))->assertOk()->assertSee('Terverifikasi');
    }

    public function test_signed_link_verifies_email(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_tampered_link_does_not_verify(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1('lain@example.com')]);

        $this->actingAs($user)->get($url)->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_user_can_resend_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_changing_email_resets_verification_and_sends_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'lama@example.com', 'password' => 'rahasia-123']);

        $this->actingAs($user)->put(route('account.email.update'), ['email' => 'baru@example.com', 'current_password' => 'rahasia-123']);

        $user->refresh();
        $this->assertSame('baru@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }
}
