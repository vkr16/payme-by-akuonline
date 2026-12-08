<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['password' => 'password123', 'is_active' => true, 'roles' => User::ROLE_USER]);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'current_password' => 'password123',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ], $over);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/account/password')->assertRedirect('/login');
        $this->put('/account/password', $this->payload())->assertRedirect('/login');
    }

    public function test_form_renders_for_authenticated_user(): void
    {
        $this->actingAs($this->user())->get('/account/password')->assertOk()->assertSee('Ubah Kata Sandi');
    }

    public function test_password_can_be_changed(): void
    {
        Notification::fake();
        $user = $this->user();
        $oldRemember = $user->remember_token;
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($user)->put('/account/password', $this->payload())
            ->assertRedirect('/account/password')
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-1', $user->password));
        $this->assertNotSame($oldRemember, $user->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, PasswordChangedNotification::class);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->actingAs($user)->put('/account/password', $this->payload(['current_password' => 'wrong']))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
        Notification::assertNothingSent();
    }

    public function test_new_password_must_differ_and_be_valid(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/account/password', $this->payload(['password' => 'password123', 'password_confirmation' => 'password123']))
            ->assertSessionHasErrors('password');
        $this->actingAs($user)->put('/account/password', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');
        $this->actingAs($user)->put('/account/password', $this->payload(['password_confirmation' => 'mismatch']))
            ->assertSessionHasErrors('password');
    }

    public function test_wrong_current_password_attempts_are_throttled(): void
    {
        $user = $this->user();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->put('/account/password', $this->payload(['current_password' => 'wrong']));
        }

        $this->actingAs($user)->put('/account/password', $this->payload())
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }
}
