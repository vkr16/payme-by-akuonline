<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
