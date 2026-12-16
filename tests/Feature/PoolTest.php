<?php

namespace Tests\Feature;

use App\Models\Pool;
use App\Models\PoolContribution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PoolTest extends TestCase
{
    use RefreshDatabase;

    private function contribute(Pool $pool, array $data = [])
    {
        return $this->postJson("/p/{$pool->slug}/contribute", array_merge(['real_name' => 'Budi', 'payer_name' => 'Budi'], $data));
    }

    public function test_guest_cannot_open_create_page(): void
    {
        $this->get('/pools/create')->assertRedirect(route('login'));
    }

    public function test_host_can_open_create_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/pools/create')
            ->assertOk()->assertSee('Nominal Bebas')->assertSee('Nominal Tetap');
    }

    public function test_host_creates_free_pool_with_minimum_and_target(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/pools', [
            'title' => 'Kado Rina',
            'mode' => 'free',
            'min_amount' => 20000,
            'target_amount' => 500000,
            'qris_choice' => 'none',
        ]);

        $pool = Pool::firstOrFail();
        $response->assertRedirect(route('pools.show', $pool->slug));
        $this->assertSame('free', $pool->mode);
        $this->assertSame(20000.0, (float) $pool->min_amount);
        $this->assertNull($pool->fixed_amount);
        $this->assertTrue($pool->auto_close);
    }

    public function test_fixed_mode_requires_fixed_amount(): void
    {
        $this->actingAs(User::factory()->create())->post('/pools', [
            'title' => 'Villa', 'mode' => 'fixed', 'qris_choice' => 'none',
        ])->assertSessionHasErrors('fixed_amount');

        $this->assertSame(0, Pool::count());
    }

    public function test_public_can_view_pool_without_login(): void
    {
        $pool = Pool::factory()->create(['title' => 'Iuran Kos']);

        $this->get("/p/{$pool->slug}")->assertOk()->assertSee('Iuran Kos');
    }

    public function test_pool_page_has_share_buttons(): void
    {
        $pool = Pool::factory()->create();

        $this->get("/p/{$pool->slug}")->assertOk()
            ->assertSee('Salin Tautan')
            ->assertSee('Bagikan WhatsApp')
            ->assertSee('api.whatsapp.com/send', false);
    }

    public function test_pool_page_shows_qris_merchant_name_for_payment(): void
    {
        $pool = Pool::factory()->create(['qris_merchant_name' => 'Warung Bu Rina', 'qris_merchant_city' => 'Bandung']);

        $this->get("/p/{$pool->slug}")->assertOk()
            ->assertSee('Penerima QRIS')
            ->assertSee('Warung Bu Rina')
            ->assertSee('Bandung');
    }

    public function test_pool_page_shows_distinct_open_and_closed_banners(): void
    {
        $open = Pool::factory()->create();
        $closed = Pool::factory()->create(['status' => 'closed']);
        $expired = Pool::factory()->create(['deadline_at' => now()->subDay()]);

        $this->get("/p/{$open->slug}")->assertSee('Sedang Dibuka')->assertDontSee('Sudah Ditutup');
        $this->get("/p/{$closed->slug}")->assertSee('Sudah Ditutup')->assertSee('Ditutup oleh host')->assertDontSee('Sedang Dibuka');
        $this->get("/p/{$expired->slug}")->assertSee('Batas waktu berakhir');
    }

    public function test_host_sees_banner_and_batch_modal(): void
    {
        $host = User::factory()->create();
        $pool = Pool::factory()->create(['user_id' => $host->id]);
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Budi', 'amount' => 20000, 'status' => 'pending']);

        $this->actingAs($host)->get(route('pools.show', $pool->slug))
            ->assertOk()
            ->assertSee('Mode Host')
            ->assertSee('id="poolBatchModal"', false)
            ->assertSee('Konfirmasi 1 pembayaran menunggu');

    }

    public function test_guest_does_not_see_host_tools(): void
    {
        $pool = Pool::factory()->create();

        $this->get(route('pools.show', $pool->slug))
            ->assertOk()
            ->assertDontSee('id="poolBatchModal"', false)
            ->assertDontSee('Mode Host');
    }

    public function test_host_sees_real_name_of_anonymous_contributor_but_public_does_not(): void
    {
        $host = User::factory()->create();
        $pool = Pool::factory()->create(['user_id' => $host->id]);
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Rahasia Sekali', 'amount' => 20000, 'status' => 'confirmed', 'is_anonymous' => true, 'confirmed_at' => now()]);

        $this->actingAs($host)->get(route('pools.show', $pool->slug))->assertSee('Rahasia Sekali');

        $this->app['auth']->forgetGuards();
        $this->get(route('pools.show', $pool->slug))->assertDontSee('Rahasia Sekali')->assertSee('Anonim');
    }

    public function test_host_can_toggle_close_via_json_without_redirect(): void
    {
        $pool = Pool::factory()->create();

        $this->actingAs($pool->user)->postJson("/p/{$pool->slug}/close")
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('summary.status', 'closed');
        $this->assertSame('closed', $pool->fresh()->status);
    }

    public function test_host_sees_coffee_nudge_only_when_pool_is_done(): void
    {
        $host = User::factory()->create();
        $open = Pool::factory()->create(['user_id' => $host->id]);
        $done = Pool::factory()->create(['user_id' => $host->id, 'target_amount' => 10000]);
        PoolContribution::create(['pool_id' => $done->id, 'payer_name' => 'Budi', 'amount' => 10000, 'status' => 'confirmed', 'confirmed_at' => now()]);

        $this->actingAs($host)->get(route('pools.show', $open->slug))->assertDontSee('data-coffee-nudge', false);
        $this->actingAs($host)->get(route('pools.show', $done->slug))->assertSee('data-coffee-nudge="pool-'.$done->id.'"', false);

        $this->app['auth']->forgetGuards();
        $this->get(route('pools.show', $done->slug))->assertDontSee('data-coffee-nudge', false);
    }

    public function test_new_feature_is_highlighted_on_dashboard_and_landing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('id="poolAnnouncement"', false)
            ->assertSee('Kumpul Dana sudah hadir!');

        $this->get('/')->assertOk()->assertSee('Kumpul Dana kini hadir di PayMe');
    }

    public function test_amount_fields_accept_thousand_separators(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/pools', [
            'title' => 'Villa', 'mode' => 'fixed', 'qris_choice' => 'none',
            'fixed_amount' => '300.000', 'target_amount' => '3.000.000',
        ])->assertSessionHasNoErrors();

        $pool = Pool::firstOrFail();
        $this->assertSame(300000.0, (float) $pool->fixed_amount);
        $this->assertSame(3000000.0, (float) $pool->target_amount);

        $free = Pool::factory()->create(['min_amount' => 20000]);
        $this->contribute($free, ['amount' => '25.000'])->assertOk()->assertJsonPath('amount', 25000);
    }

    public function test_amount_inputs_are_formatted_text_fields(): void
    {
        $this->actingAs(User::factory()->create())->get('/pools/create')
            ->assertOk()->assertSee('data-rupiah', false)->assertDontSee('type="number"', false);

        $pool = Pool::factory()->create(['min_amount' => 20000]);
        $this->get("/p/{$pool->slug}")->assertSee('data-rupiah', false)->assertSee('placeholder="20.000"', false);
    }

    public function test_free_mode_enforces_minimum(): void
    {
        $pool = Pool::factory()->create(['min_amount' => 20000]);

        $this->contribute($pool, ['amount' => 5000])->assertStatus(422)->assertJsonPath('success', false);
        $this->contribute($pool, ['amount' => 25000])->assertOk();

        $this->assertSame(1, $pool->contributions()->count());
    }

    public function test_free_mode_has_global_minimum_and_maximum(): void
    {
        $pool = Pool::factory()->create();

        $this->contribute($pool, ['amount' => 500])->assertStatus(422);
        $this->contribute($pool, ['amount' => 999999999999])->assertStatus(422);
        $this->contribute($pool, [])->assertStatus(422);
    }

    public function test_fixed_mode_ignores_client_amount(): void
    {
        $pool = Pool::factory()->fixed(300000)->create();

        $this->contribute($pool, ['amount' => 1000])->assertOk()->assertJsonPath('amount', 300000);

        $this->assertSame(300000.0, (float) $pool->contributions()->first()->amount);
    }

    public function test_same_name_can_contribute_more_than_once(): void
    {
        $pool = Pool::factory()->create();

        $this->contribute($pool, ['amount' => 10000])->assertOk();
        $this->contribute($pool, ['amount' => 10000])->assertOk();

        $this->assertSame(2, $pool->contributions()->count());
    }

    public function test_closed_or_expired_pool_rejects_contributions(): void
    {
        $closed = Pool::factory()->create(['status' => 'closed']);
        $expired = Pool::factory()->create(['deadline_at' => now()->subHour()]);

        $this->contribute($closed, ['amount' => 10000])->assertStatus(422);
        $this->contribute($expired, ['amount' => 10000])->assertStatus(422);
    }

    public function test_pool_rejects_contributions_after_target_reached(): void
    {
        $pool = Pool::factory()->create(['target_amount' => 50000]);
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'A', 'amount' => 50000, 'status' => 'confirmed']);

        $this->contribute($pool, ['amount' => 10000])->assertStatus(422);
    }

    public function test_calculate_returns_amount_for_fixed_mode(): void
    {
        $pool = Pool::factory()->fixed(75000)->create();

        $this->postJson("/p/{$pool->slug}/calculate", [])->assertOk()->assertJsonPath('total_payable', 75000);
    }

    public function test_only_host_can_confirm_and_amount_counts_toward_progress(): void
    {
        $pool = Pool::factory()->create(['target_amount' => 100000, 'auto_close' => false]);
        $c = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Budi', 'amount' => 40000, 'status' => 'pending']);

        $this->postJson("/p/{$pool->slug}/contributions/{$c->id}/confirm")->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson("/p/{$pool->slug}/contributions/{$c->id}/confirm")->assertNotFound();

        $this->actingAs($pool->user)->postJson("/p/{$pool->slug}/contributions/{$c->id}/confirm")
            ->assertOk()->assertJsonPath('summary.progress', 40);

        $this->assertSame('confirmed', $c->fresh()->status);
    }

    public function test_host_can_unconfirm_and_pool_reopens_when_below_target(): void
    {
        $pool = Pool::factory()->create(['target_amount' => 50000, 'auto_close' => true]);
        $c = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Budi', 'amount' => 50000, 'status' => 'pending']);

        $this->actingAs($pool->user)->postJson("/p/{$pool->slug}/contributions/{$c->id}/confirm")->assertOk();
        $this->assertSame('closed', $pool->fresh()->status);

        $this->postJson("/p/{$pool->slug}/contributions/{$c->id}/unconfirm")
            ->assertOk()->assertJsonPath('summary.status', 'active')->assertJsonPath('summary.confirmed_total', 0);

        $this->assertSame('pending', $c->fresh()->status);
        $this->assertNull($c->fresh()->confirmed_at);
        $this->assertSame('active', $pool->fresh()->status);
    }

    public function test_only_host_can_unconfirm_and_only_confirmed_contributions(): void
    {
        $pool = Pool::factory()->create();
        $confirmed = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'A', 'amount' => 10000, 'status' => 'confirmed', 'confirmed_at' => now()]);
        $pending = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'B', 'amount' => 10000, 'status' => 'pending']);

        $this->postJson("/p/{$pool->slug}/contributions/{$confirmed->id}/unconfirm")->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson("/p/{$pool->slug}/contributions/{$confirmed->id}/unconfirm")->assertNotFound();
        $this->actingAs($pool->user)->postJson("/p/{$pool->slug}/contributions/{$pending->id}/unconfirm")->assertNotFound();
        $this->assertSame('confirmed', $confirmed->fresh()->status);
    }

    public function test_pool_auto_closes_when_target_reached_on_confirm(): void
    {
        $pool = Pool::factory()->create(['target_amount' => 50000]);
        $c = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Budi', 'amount' => 50000, 'status' => 'pending']);

        $this->actingAs($pool->user)->postJson("/p/{$pool->slug}/contributions/{$c->id}/confirm")
            ->assertOk()->assertJsonPath('summary.status', 'closed');
    }

    public function test_pool_stays_open_when_auto_close_disabled(): void
    {
        $pool = Pool::factory()->create(['target_amount' => 50000, 'auto_close' => false]);
        $c = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Budi', 'amount' => 50000, 'status' => 'pending']);

        $this->actingAs($pool->user)->postJson("/p/{$pool->slug}/contributions/{$c->id}/confirm")
            ->assertJsonPath('summary.status', 'active');
    }

    public function test_batch_confirm_and_reject(): void
    {
        $pool = Pool::factory()->create();
        $a = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'A', 'amount' => 10000, 'status' => 'pending']);
        $b = PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'B', 'amount' => 10000, 'status' => 'pending']);

        $this->actingAs($pool->user)->postJson("/p/{$pool->slug}/contributions/batch-confirm", ['contribution_ids' => [$a->id]])->assertOk();
        $this->assertSame('confirmed', $a->fresh()->status);

        $this->actingAs($pool->user)->deleteJson("/p/{$pool->slug}/contributions/{$b->id}/reject")->assertOk();
        $this->assertNull($b->fresh());
    }

    public function test_anonymous_contributor_name_is_hidden_from_public_but_shown_to_host(): void
    {
        $pool = Pool::factory()->create();
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'RahasiaBanget', 'amount' => 10000, 'status' => 'confirmed', 'is_anonymous' => true, 'confirmed_at' => now()]);
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'NamaTerbuka', 'amount' => 10000, 'status' => 'pending', 'is_anonymous' => true]);

        $this->get("/p/{$pool->slug}")->assertOk()->assertSee('Anonim')->assertDontSee('RahasiaBanget');
        $this->actingAs($pool->user)->get("/p/{$pool->slug}")->assertSee('NamaTerbuka');
    }

    public function test_pending_contributor_names_are_not_visible_to_public(): void
    {
        $pool = Pool::factory()->create();
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'MasihPending', 'amount' => 10000, 'status' => 'pending']);

        $this->get("/p/{$pool->slug}")->assertDontSee('MasihPending');
    }

    public function test_host_can_toggle_close_and_delete_but_others_cannot(): void
    {
        $pool = Pool::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->post("/p/{$pool->slug}/close")->assertNotFound();
        $this->actingAs($other)->deleteJson("/pools/{$pool->id}")->assertNotFound();

        $this->actingAs($pool->user)->post("/p/{$pool->slug}/close");
        $this->assertSame('closed', $pool->fresh()->status);

        $this->actingAs($pool->user)->deleteJson("/pools/{$pool->id}")->assertOk();
        $this->assertNull($pool->fresh());
    }

    public function test_dashboard_lists_pools(): void
    {
        $pool = Pool::factory()->create(['title' => 'Arisan Kantor']);

        $this->actingAs($pool->user)->get('/dashboard')->assertOk()->assertSee('Arisan Kantor');
    }

    public function test_create_page_has_summary_rail_and_shared_payout_fields(): void
    {
        $this->actingAs(User::factory()->create())->get('/pools/create')
            ->assertOk()
            ->assertSee('id="createSummaryPanel"', false)
            ->assertSee('QRIS Penerima Pembayaran')
            ->assertSee('Transfer Bank & E-Wallet');
    }

    public function test_failed_pool_creation_shows_inline_errors_and_keeps_input(): void
    {
        $this->actingAs(User::factory()->create())
            ->from('/pools/create')
            ->followingRedirects()
            ->post('/pools', ['title' => '', 'mode' => 'fixed', 'qris_choice' => 'none'])
            ->assertSee('role="alert"', false)
            ->assertSee('has-error', false)
            ->assertSee('value="fixed" checked', false);
    }

    public function test_contribution_stores_real_name_and_alias_and_requires_real_name(): void
    {
        $pool = Pool::factory()->create();

        $this->contribute($pool, ['amount' => 25000, 'real_name' => 'Budi Santoso', 'payer_name' => 'Sultan Warteg'])->assertOk();
        $c = PoolContribution::first();
        $this->assertSame('Budi Santoso', $c->real_name);
        $this->assertSame('Sultan Warteg', $c->payer_name);

        $this->postJson("/p/{$pool->slug}/contribute", ['payer_name' => 'Cuma Alias'])
            ->assertStatus(422)->assertJsonValidationErrors('real_name');
    }

    public function test_empty_alias_falls_back_to_real_name(): void
    {
        $pool = Pool::factory()->create();

        $this->contribute($pool, ['amount' => 25000, 'real_name' => 'Siti Aminah', 'payer_name' => ''])->assertOk();

        $this->assertSame('Siti Aminah', PoolContribution::first()->payer_name);
    }

    public function test_host_sees_real_name_and_public_only_sees_alias(): void
    {
        $host = User::factory()->create();
        $pool = Pool::factory()->create(['user_id' => $host->id]);
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Sultan Warteg', 'real_name' => 'Budi Santoso', 'amount' => 20000, 'status' => 'confirmed', 'confirmed_at' => now()]);

        $this->actingAs($host)->get(route('pools.show', $pool->slug))
            ->assertSee('Budi Santoso')->assertSee('Sultan Warteg');

        $this->app['auth']->forgetGuards();
        $this->get(route('pools.show', $pool->slug))
            ->assertSee('Sultan Warteg')->assertDontSee('Budi Santoso');
    }

    public function test_host_sees_claim_time_in_wib_on_pending_contributions(): void
    {
        $host = User::factory()->create();
        $pool = Pool::factory()->create(['user_id' => $host->id]);
        Carbon::setTestNow('2026-12-10 07:30:00'); // UTC
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Budi', 'amount' => 20000, 'status' => 'pending']);
        Carbon::setTestNow('2026-12-10 08:00:00');

        $this->actingAs($host)->get(route('pools.show', $pool->slug))
            ->assertSee('10 Des, 14:30 WIB', false);

        Carbon::setTestNow();
    }

    public function test_claim_time_on_confirmed_contributions_is_host_only(): void
    {
        $host = User::factory()->create();
        $pool = Pool::factory()->create(['user_id' => $host->id]);
        Carbon::setTestNow('2026-12-10 07:30:00');
        PoolContribution::create(['pool_id' => $pool->id, 'payer_name' => 'Budi', 'amount' => 20000, 'status' => 'confirmed', 'confirmed_at' => '2026-12-10 08:05:00']);

        $this->actingAs($host)->get(route('pools.show', $pool->slug))
            ->assertSee('10 Des, 14:30 WIB', false)->assertSee('dikonfirmasi 10 Des, 15:05 WIB', false);

        $this->app['auth']->forgetGuards();
        $this->get(route('pools.show', $pool->slug))->assertDontSee('14:30 WIB', false);

        Carbon::setTestNow();
    }
}
