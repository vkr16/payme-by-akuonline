<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\BillClaim;
use App\Models\BillItem;
use App\Models\User;
use App\Models\UserBank;
use App\Models\UserQris;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_model_has_default_role_2_and_helper_methods(): void
    {
        $user = User::factory()->create();

        $this->assertSame(User::ROLE_USER, $user->roles);
        $this->assertFalse($user->isAdmin());
        $this->assertTrue($user->isUser());

        $admin = User::factory()->admin()->create();

        $this->assertSame(User::ROLE_ADMIN, $admin->roles);
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isUser());
    }

    public function test_guests_cannot_access_admin_dashboard_and_are_redirected_to_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_regular_users_with_role_2_are_forbidden_from_admin_dashboard(): void
    {
        $user = User::factory()->create(['roles' => User::ROLE_USER]);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    public function test_admins_with_role_1_can_access_admin_dashboard_and_see_global_data(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Super Admin']);

        // Create some sample global data
        $host = User::factory()->create(['name' => 'Host User']);
        UserQris::factory()->create(['user_id' => $host->id]);
        UserBank::factory()->create(['user_id' => $host->id]);

        $bill = Bill::factory()->create([
            'user_id' => $host->id,
            'title' => 'Makan Siang Tim',
        ]);
        BillItem::factory()->create([
            'bill_id' => $bill->id,
            'name' => 'Ayam Goreng',
            'qty' => 2,
            'price' => 25000,
        ]);
        BillClaim::create([
            'bill_id' => $bill->id,
            'payer_name' => 'Andi',
            'amount' => 50000,
            'bill_amount' => 50000,
            'tip_amount' => 5000,
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Admin Control Center');
        $response->assertSee('Gross Transaksi (GTV)');
        $response->assertSee('Total Terlunasi');
        $response->assertSee('Total Pengguna');
        $response->assertSee('Total Tagihan');
        $response->assertSee('Semua Tagihan');
        $response->assertSee('Top Penalang');
        $response->assertSee('Makan Siang Tim');
        $response->assertSee('10 Klaim Pembayaran Terbaru');
        $response->assertSee('Andi');
        $response->assertSee('Host User');
    }

    public function test_admin_nav_link_is_visible_for_admin_and_hidden_for_regular_user(): void
    {
        $user = User::factory()->create(['roles' => User::ROLE_USER]);
        $admin = User::factory()->admin()->create();

        // Regular user should not see Admin in navbar
        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertDontSee('title="Admin Control Center"', false);

        // Admin should see Admin in navbar
        $responseAdmin = $this->actingAs($admin)->get(route('dashboard'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('title="Admin Control Center"', false);
    }

    private function admin(): User
    {
        return User::factory()->create(['roles' => User::ROLE_ADMIN]);
    }

    private function bill(User $user, string $title, int $price, ?string $createdAt = null): Bill
    {
        $bill = Bill::factory()->create(['user_id' => $user->id, 'title' => $title, 'created_at' => $createdAt ?? now()]);
        BillItem::factory()->create(['bill_id' => $bill->id, 'qty' => 1, 'price' => $price]);

        return $bill;
    }

    public function test_dashboard_lists_bills_from_all_users(): void
    {
        $a = User::factory()->create(['name' => 'Andi']);
        $b = User::factory()->create(['name' => 'Bella']);
        $this->bill($a, 'Makan Siang Andi', 100000);
        $this->bill($b, 'Kopi Bella', 50000);

        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Makan Siang Andi')->assertSee('Kopi Bella');
    }

    public function test_bills_filter_by_user_search_date_and_amount(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->bill($a, 'Tagihan Andi', 100000, '2026-01-10 10:00:00');
        $this->bill($b, 'Tagihan Bella', 50000, '2026-03-10 10:00:00');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.dashboard', ['user' => $a->id]))
            ->assertSee('Tagihan Andi')->assertDontSee('Tagihan Bella');

        $this->actingAs($admin)->get(route('admin.dashboard', ['q' => 'bella']))
            ->assertSee('Tagihan Bella')->assertDontSee('Tagihan Andi');

        $this->actingAs($admin)->get(route('admin.dashboard', ['from' => '2026-02-01', 'to' => '2026-03-31']))
            ->assertSee('Tagihan Bella')->assertDontSee('Tagihan Andi');

        $this->actingAs($admin)->get(route('admin.dashboard', ['min' => 80000]))
            ->assertSee('Tagihan Andi')->assertDontSee('Tagihan Bella');
    }

    public function test_bills_filter_by_status(): void
    {
        $user = User::factory()->create();
        $this->bill($user, 'Masih Berjalan', 100000);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.dashboard', ['status' => 'ongoing']))->assertSee('Masih Berjalan');
        $this->actingAs($admin)->get(route('admin.dashboard', ['status' => 'settled']))->assertDontSee('Masih Berjalan');
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        $this->bill(User::factory()->create(), 'Tetap Tampil', 10000);

        $this->actingAs($this->admin())->get(route('admin.dashboard', ['from' => 'bukan-tanggal', 'status' => 'xyz', 'sort' => 'aneh', 'min' => 'abc']))
            ->assertOk()->assertSee('Tetap Tampil');
    }

    public function test_top_users_ranked_by_total_fronted(): void
    {
        $big = User::factory()->create(['name' => 'Penalang Besar']);
        $small = User::factory()->create(['name' => 'Penalang Kecil']);
        $this->bill($big, 'B1', 500000);
        $this->bill($small, 'S1', 20000);
        $this->bill($small, 'S2', 20000);

        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertSeeInOrder(['Top Penalang', 'Penalang Besar', 'Penalang Kecil']);

        $this->actingAs($this->admin())->get(route('admin.dashboard', ['top' => 'count']))
            ->assertSeeInOrder(['Top Penalang', 'Penalang Kecil', 'Penalang Besar']);
    }
}
