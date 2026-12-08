<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('account.show'))->assertRedirect(route('login'));
    }

    public function test_account_page_shows_profile_and_password_link(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($user)->get(route('account.show'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee(route('account.password.edit'), false)
            ->assertDontSee('Admin Control Center');
    }

    public function test_user_can_change_name(): void
    {
        $user = User::factory()->create(['name' => 'Lama']);

        $this->actingAs($user)->put(route('account.name.update'), ['name' => '  Budi Baru '])
            ->assertRedirect(route('account.show'))->assertSessionHas('success');

        $this->assertSame('Budi Baru', $user->fresh()->name);
    }

    public function test_name_is_required(): void
    {
        $user = User::factory()->create(['name' => 'Lama']);

        $this->actingAs($user)->from(route('account.show'))->put(route('account.name.update'), ['name' => ''])
            ->assertSessionHasErrorsIn('name', 'name');

        $this->assertSame('Lama', $user->fresh()->name);
    }

    public function test_user_can_change_email_with_correct_password_and_old_address_is_notified(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'lama@example.com', 'password' => 'rahasia-123']);

        $this->actingAs($user)->put(route('account.email.update'), [
            'email' => 'Baru@Example.com',
            'current_password' => 'rahasia-123',
        ])->assertRedirect(route('account.show'))->assertSessionHas('success');

        $this->assertSame('baru@example.com', $user->fresh()->email);
        Notification::assertSentOnDemand(EmailChangedNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'lama@example.com');
    }

    public function test_email_change_requires_correct_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'lama@example.com', 'password' => 'rahasia-123']);

        $this->actingAs($user)->from(route('account.show'))->put(route('account.email.update'), [
            'email' => 'baru@example.com',
            'current_password' => 'salah-banget',
        ])->assertSessionHasErrorsIn('email', 'current_password');

        $this->assertSame('lama@example.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_email_must_be_unique_ignoring_case_and_different_from_current(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);
        $user = User::factory()->create(['email' => 'saya@example.com', 'password' => 'rahasia-123']);

        $this->actingAs($user)->put(route('account.email.update'), ['email' => 'DIPAKAI@example.com', 'current_password' => 'rahasia-123'])
            ->assertSessionHasErrorsIn('email', 'email');
        $this->actingAs($user)->put(route('account.email.update'), ['email' => 'saya@example.com', 'current_password' => 'rahasia-123'])
            ->assertSessionHasErrorsIn('email', 'email');

        $this->assertSame('saya@example.com', $user->fresh()->email);
    }

    public function test_guest_cannot_change_profile(): void
    {
        $this->put(route('account.name.update'), ['name' => 'X'])->assertRedirect(route('login'));
        $this->put(route('account.email.update'), ['email' => 'x@example.com', 'current_password' => 'x'])->assertRedirect(route('login'));
    }
}
