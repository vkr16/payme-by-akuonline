<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['roles' => User::ROLE_ADMIN]);
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.toggle_active', $user))->assertForbidden();
    }

    public function test_index_lists_and_filters_users(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Budi Aktif']);
        User::factory()->create(['name' => 'Sari Mati', 'is_active' => false]);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()->assertSee('Budi Aktif')->assertSee('Sari Mati');

        $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'inactive']))
            ->assertOk()->assertSee('Sari Mati')->assertDontSee('Budi Aktif');

        $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'budi']))
            ->assertOk()->assertSee('Budi Aktif')->assertDontSee('Sari Mati');
    }

    public function test_admin_can_update_user_and_changed_email_requires_reverification(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $user = User::factory()->create(['email' => 'lama@example.com']);

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone_number' => '0812',
            'roles' => User::ROLE_USER,
        ])->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_update_rejects_duplicate_email(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'dipakai@example.com']);
        $user = User::factory()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'X', 'email' => 'dipakai@example.com', 'roles' => User::ROLE_USER,
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_can_promote_user_but_not_change_own_role(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'roles' => User::ROLE_ADMIN,
        ])->assertSessionHas('success');
        $this->assertTrue($user->fresh()->isAdmin());

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'roles' => User::ROLE_USER,
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_disabling_account_revokes_sessions_and_blocks_access(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.users.toggle_active', $user))->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);

        // A still-open session of the disabled user is signed out on the next request.
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($admin)->post(route('admin.users.toggle_active', $user))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_admin_cannot_disable_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.toggle_active', $admin))->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_send_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.users.reset_link', $user))->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_reset_link_not_sent_to_disabled_account(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($this->admin())->post(route('admin.users.reset_link', $user))->assertSessionHas('error');

        Notification::assertNothingSent();
    }

    public function test_admin_can_set_password_and_user_is_notified(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($this->admin())->put(route('admin.users.password', $user), [
            'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandibaru123', $user->fresh()->password));
        Notification::assertSentTo($user, PasswordChangedNotification::class);
    }

    public function test_set_password_validates_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())->put(route('admin.users.password', $user), [
            'password' => 'sandibaru123', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_can_mark_email_verified(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($this->admin())->post(route('admin.users.verify_email', $user))->assertSessionHas('success');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_edit_page_renders(): void
    {
        $user = User::factory()->create(['name' => 'Target User']);

        $this->actingAs($this->admin())->get(route('admin.users.edit', $user))
            ->assertOk()->assertSee('Target User')->assertSee('Nonaktifkan Akun');
    }
}
