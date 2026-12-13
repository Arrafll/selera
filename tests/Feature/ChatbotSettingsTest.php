<?php

namespace Tests\Feature;

use App\Models\ChatLog;
use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $a;

    private Restaurant $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Restaurant::factory()->create(['name' => 'Resto A']);
        $this->b = Restaurant::factory()->create(['name' => 'Resto B']);
    }

    private function owner(Restaurant $restaurant): User
    {
        return User::factory()->create(['restaurant_id' => $restaurant->id]);
    }

    private function log(Restaurant $restaurant, string $status, array $attributes = []): ChatLog
    {
        $log = app(CurrentRestaurant::class)->run($restaurant, fn () => ChatLog::create([
            'table_session_id' => 'sesi',
            'question' => 'PERTANYAAN-RAHASIA',
            'reply' => 'jawaban',
            'menu_ids' => [],
            'input_tokens' => 1000,
            'output_tokens' => 200,
            'status' => $status,
            ...$attributes,
        ]));

        if (isset($attributes['created_at'])) {
            $log->forceFill(['created_at' => $attributes['created_at']])->saveQuietly();
        }

        return $log;
    }

    // ── Owner panel ──────────────────────────────────────────────────────────

    public function test_owner_changes_only_their_own_chatbot_settings_and_not_the_quota(): void
    {
        $this->actingAs($this->owner($this->b))
            ->from('/admin/settings')
            ->put('/admin/chatbot', [
                'chatbot_enabled' => true,
                'chatbot_label' => 'Mas Bot',
                // Ignored: the tenant is the owner's restaurant, the quota is the platform's.
                'restaurant_id' => $this->a->id,
                'id' => $this->a->id,
                'chatbot_daily_quota' => 99999,
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('restaurants', [
            'id' => $this->b->id, 'chatbot_enabled' => true, 'chatbot_label' => 'Mas Bot', 'chatbot_daily_quota' => 300,
        ]);
        $this->assertDatabaseHas('restaurants', [
            'id' => $this->a->id, 'chatbot_enabled' => false, 'chatbot_label' => 'Asisten', 'chatbot_daily_quota' => 300,
        ]);
    }

    public function test_settings_page_holds_branding_and_chatbot_and_the_old_url_redirects(): void
    {
        $this->actingAs($this->owner($this->a));

        $this->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Settings')
                ->where('brandingSettings.name', 'Resto A')
                ->has('chatbotSettings.usage')
                ->etc());

        $this->get('/admin/branding')->assertRedirect(route('admin.settings.edit'));
    }

    public function test_guest_is_sent_to_login_from_the_settings_page(): void
    {
        $this->get('/admin/settings')->assertRedirect(route('admin.login'));
        $this->get('/admin/branding')->assertRedirect(route('admin.login'));
    }

    public function test_owner_cannot_reach_the_super_admin_quota_route_of_another_restaurant(): void
    {
        $this->actingAs($this->owner($this->b))
            ->put("/superadmin/restaurants/{$this->a->id}/chatbot", ['chatbot_daily_quota' => 5])
            ->assertForbidden();

        $this->assertSame(300, $this->a->fresh()->chatbot_daily_quota);
    }

    public function test_label_is_validated_and_empty_falls_back_to_asisten(): void
    {
        $this->actingAs($this->owner($this->a));

        $this->put('/admin/chatbot', ['chatbot_enabled' => true, 'chatbot_label' => str_repeat('a', 31)])
            ->assertSessionHasErrors('chatbot_label');
        $this->assertSame('Asisten', $this->a->fresh()->chatbot_label);

        $this->put('/admin/chatbot', ['chatbot_enabled' => false, 'chatbot_label' => '   '])
            ->assertSessionHasNoErrors();
        $this->assertSame('Asisten', $this->a->fresh()->chatbot_label);

        $this->put('/admin/chatbot', ['chatbot_label' => 'Tanpa switch'])
            ->assertSessionHasErrors('chatbot_enabled');
    }

    public function test_guest_cannot_change_chatbot_settings(): void
    {
        $this->put('/admin/chatbot', ['chatbot_enabled' => true])->assertRedirect(route('admin.login'));

        $this->assertFalse($this->a->fresh()->chatbot_enabled);
    }

    public function test_owner_sees_last_seven_days_usage_of_their_restaurant_only(): void
    {
        $this->a->update(['chatbot_enabled' => true, 'chatbot_label' => 'Mbak Asih', 'chatbot_daily_quota' => 150]);

        foreach (['ok', 'ok', 'ok', 'ok', 'ok', 'ok', 'fallback', 'error', 'limited'] as $status) {
            $this->log($this->a, $status);
        }
        $this->log($this->a, 'error', ['created_at' => now()->subDays(8)]); // too old
        $this->log($this->b, 'fallback'); // another restaurant

        $this->actingAs($this->owner($this->a))
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Settings')
                ->where('chatbotSettings.enabled', true)
                ->where('chatbotSettings.label', 'Mbak Asih')
                ->where('chatbotSettings.daily_quota', 150)
                ->where('chatbotSettings.usage.questions', 8)
                ->where('chatbotSettings.usage.limited', 1)
                ->where('chatbotSettings.usage.fallback_percent', 12.5)
                ->where('chatbotSettings.usage.error_percent', 12.5)
                ->etc());
    }

    // ── Super admin panel ────────────────────────────────────────────────────

    public function test_super_admin_can_change_the_quota(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->from("/superadmin/restaurants/{$this->a->id}?tab=chatbot")
            ->put("/superadmin/restaurants/{$this->a->id}/chatbot", ['chatbot_daily_quota' => 1200])
            ->assertRedirect("/superadmin/restaurants/{$this->a->id}?tab=chatbot")
            ->assertSessionHasNoErrors();

        $this->assertSame(1200, $this->a->fresh()->chatbot_daily_quota);
        $this->assertSame(300, $this->b->fresh()->chatbot_daily_quota);
    }

    public function test_quota_is_validated(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $url = "/superadmin/restaurants/{$this->a->id}/chatbot";

        foreach ([-1, 'banyak', 100001, null] as $invalid) {
            $this->put($url, ['chatbot_daily_quota' => $invalid])->assertSessionHasErrors('chatbot_daily_quota');
        }

        $this->put($url, ['chatbot_daily_quota' => 0])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->a->fresh()->chatbot_daily_quota);
    }

    public function test_super_admin_sees_totals_and_cost_but_never_questions(): void
    {
        $this->log($this->a, 'ok', ['input_tokens' => 1_000_000, 'output_tokens' => 200_000]);
        $this->log($this->a, 'fallback', ['input_tokens' => 500_000, 'output_tokens' => 100_000]);
        $this->log($this->a, 'ok', ['created_at' => now()->subDays(10)]); // too old
        $this->log($this->b, 'ok'); // another restaurant

        $response = $this->actingAs(User::factory()->superAdmin()->create())
            ->get("/superadmin/restaurants/{$this->a->id}?tab=chatbot")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tab', 'chatbot')
                ->where('chatbot.daily_quota', 300)
                ->where('chatbot.usage.messages', 2)
                ->where('chatbot.usage.input_tokens', 1_500_000)
                ->where('chatbot.usage.output_tokens', 300_000)
                ->where('chatbot.usage.total_tokens', 1_800_000)
                // 1.5M * 0.10/1M + 0.3M * 0.50/1M
                ->where('chatbot.usage.cost_usd', 0.3)
                ->etc());

        $this->assertStringNotContainsString('PERTANYAAN-RAHASIA', $response->getContent());
        $this->assertStringNotContainsString('jawaban', $response->getContent());
    }

    // ── Pruning ──────────────────────────────────────────────────────────────

    public function test_pruning_removes_logs_older_than_ninety_days_of_every_restaurant(): void
    {
        $oldA = $this->log($this->a, 'ok', ['created_at' => now()->subDays(91)]);
        $oldB = $this->log($this->b, 'error', ['created_at' => now()->subDays(120)]);
        $keptA = $this->log($this->a, 'ok', ['created_at' => now()->subDays(89)]);
        $keptB = $this->log($this->b, 'ok');

        $this->artisan('model:prune', ['--model' => [ChatLog::class]])->assertSuccessful();

        $this->assertEqualsCanonicalizing(
            [$keptA->id, $keptB->id],
            ChatLog::withoutGlobalScope(RestaurantScope::class)->pluck('id')->all(),
        );
        $this->assertNotContains($oldA->id, ChatLog::withoutGlobalScope(RestaurantScope::class)->pluck('id'));
        $this->assertNotContains($oldB->id, ChatLog::withoutGlobalScope(RestaurantScope::class)->pluck('id'));
    }

    public function test_pruning_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'model:prune') && str_contains($event->command, 'ChatLog'));

        $this->assertNotNull($event, 'model:prune for ChatLog is not scheduled.');
        $this->assertSame('0 0 * * *', $event->expression);
    }
}
