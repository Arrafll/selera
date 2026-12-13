<?php

namespace Tests\Feature;

use App\Contracts\ChatModel;
use App\Exceptions\ChatModelUnavailable;
use App\Models\ChatLog;
use App\Models\Menu;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\Scopes\RestaurantScope;
use App\Services\ChatbotService;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\Fakes\FakeChatModel;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $a;

    private Restaurant $b;

    private FakeChatModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        config(['services.chatbot.global_enabled' => true]);

        $this->a = Restaurant::factory()->create(['name' => 'Warung A', 'chatbot_enabled' => true]);
        $this->b = Restaurant::factory()->create(['name' => 'Warung B', 'chatbot_enabled' => true]);

        $this->model = new FakeChatModel(FakeChatModel::json('Halo!'));
        $this->app->instance(ChatModel::class, $this->model);
    }

    private function tenant(): CurrentRestaurant
    {
        return app(CurrentRestaurant::class);
    }

    private function menu(Restaurant $restaurant, string $name, bool $available = true): Menu
    {
        return $this->tenant()->run($restaurant, fn () => Menu::create([
            'name' => $name,
            'price' => 15000,
            'category' => 'makanan',
            'is_available' => $available,
        ]));
    }

    private function table(Restaurant $restaurant): RestaurantTable
    {
        return $this->tenant()->run($restaurant, fn () => RestaurantTable::factory()->create());
    }

    /** Puts the test client at $table, as a QR scan would. */
    private function atTable(RestaurantTable $table, ?string $sessionId = null): static
    {
        return $this->withSession(['table' => [
            'id' => $table->id,
            'restaurant_id' => $table->restaurant_id,
            'name' => $table->name,
            'session_id' => $sessionId ?? (string) Str::uuid(),
        ]]);
    }

    private function ask(string $message = 'Menu apa yang enak?')
    {
        return $this->postJson(route('chatbot.send'), ['message' => $message]);
    }

    private function logs(): \Illuminate\Support\Collection
    {
        return ChatLog::withoutGlobalScope(RestaurantScope::class)->orderBy('id')->get();
    }

    public function test_normal_answer_is_returned_and_logged_for_the_right_restaurant(): void
    {
        $nasi = $this->menu($this->a, 'Nasi Goreng');
        $this->model->respond = FakeChatModel::json('Coba Nasi Goreng kami.', [$nasi->id]);

        $this->atTable($this->table($this->a), 'sesi-a-1')
            ->ask('Apa yang enak?')
            ->assertOk()
            ->assertJson([
                'reply' => 'Coba Nasi Goreng kami.',
                'menus' => [['id' => $nasi->id, 'name' => 'Nasi Goreng', 'image_url' => null]],
            ]);

        $log = $this->logs()->sole();
        $this->assertSame($this->a->id, $log->restaurant_id);
        $this->assertSame('sesi-a-1', $log->table_session_id);
        $this->assertSame('Apa yang enak?', $log->question);
        $this->assertSame([$nasi->id], $log->menu_ids);
        $this->assertSame(ChatLog::STATUS_OK, $log->status);
        $this->assertSame(120, $log->input_tokens);
        $this->assertSame(30, $log->output_tokens);
        $this->assertGreaterThanOrEqual(0, $log->latency_ms);
    }

    public function test_history_is_kept_per_restaurant_and_capped_at_eight_messages(): void
    {
        $this->atTable($this->table($this->a));

        foreach (range(1, 5) as $i) {
            $this->ask("Pertanyaan {$i}")->assertOk();
        }

        // The 5th call got 8 earlier messages (4 turns) plus the new question.
        $messages = end($this->model->calls)['messages'];
        $this->assertCount(9, $messages);
        $this->assertSame('Pertanyaan 1', $messages[0]['content']);
        $this->assertSame(['role' => 'user', 'content' => 'Pertanyaan 5'], end($messages));
        $this->assertCount(8, session("chat.history.{$this->a->id}"));

        $this->postJson(route('chatbot.reset'))->assertOk();
        $this->assertNull(session("chat.history.{$this->a->id}"));
    }

    public function test_prompt_holds_only_the_active_restaurants_menus_and_foreign_ids_are_dropped(): void
    {
        $nasi = $this->menu($this->a, 'Nasi Goreng A');
        $habis = $this->menu($this->a, 'Sate Habis A', available: false);
        $rendang = $this->menu($this->b, 'Rendang B');

        $this->model->respond = FakeChatModel::json('Ini pilihannya.', [$rendang->id, $nasi->id, $habis->id, 999999]);

        $this->atTable($this->table($this->a))
            ->ask()
            ->assertOk()
            ->assertJsonCount(1, 'menus')
            ->assertJsonPath('menus.0.id', $nasi->id);

        $system = $this->model->calls[0]['system'];
        $this->assertStringContainsString('Warung A', $system);
        $this->assertStringContainsString("{$nasi->id} | Nasi Goreng A |", $system);
        $this->assertStringContainsString('Sate Habis A | makanan | Rp15.000 | HABIS', $system);
        $this->assertStringNotContainsString('Rendang B', $system);
        $this->assertStringNotContainsString('Warung B', $system);

        $this->assertSame([$nasi->id], $this->logs()->sole()->menu_ids);
    }

    public function test_cached_prompt_of_one_restaurant_is_not_used_for_another(): void
    {
        $this->menu($this->a, 'Nasi Goreng A');
        $this->menu($this->b, 'Rendang B');

        $this->atTable($this->table($this->a))->ask()->assertOk();
        $this->atTable($this->table($this->b))->ask()->assertOk();

        [$first, $second] = $this->model->calls;
        $this->assertStringContainsString('Nasi Goreng A', $first['system']);
        $this->assertStringContainsString('Rendang B', $second['system']);
        $this->assertStringNotContainsString('Nasi Goreng A', $second['system']);
        $this->assertTrue(Cache::has(ChatbotService::promptCacheKey($this->a->id)));
        $this->assertTrue(Cache::has(ChatbotService::promptCacheKey($this->b->id)));

        $this->assertSame(
            [$this->a->id, $this->b->id],
            $this->logs()->pluck('restaurant_id')->all(),
        );
    }

    public function test_changing_a_menu_clears_only_that_restaurants_cached_prompt(): void
    {
        $nasi = $this->menu($this->a, 'Nasi Goreng A');
        $this->menu($this->b, 'Rendang B');
        $tableA = $this->table($this->a);

        $this->atTable($tableA)->ask()->assertOk();
        $this->atTable($this->table($this->b))->ask()->assertOk();

        $this->tenant()->run($this->a, fn () => $nasi->update(['name' => 'Nasi Goreng Spesial']));

        $this->assertFalse(Cache::has(ChatbotService::promptCacheKey($this->a->id)));
        $this->assertTrue(Cache::has(ChatbotService::promptCacheKey($this->b->id)));

        $this->atTable($tableA)->ask()->assertOk();
        $this->assertStringContainsString('Nasi Goreng Spesial', end($this->model->calls)['system']);
    }

    public function test_restaurant_with_chatbot_disabled_gets_404(): void
    {
        $this->a->update(['chatbot_enabled' => false]);

        $this->atTable($this->table($this->a))->ask()->assertNotFound();

        $this->assertSame([], $this->model->calls);
        $this->assertCount(0, $this->logs());
    }

    public function test_globally_disabled_chatbot_gets_404(): void
    {
        config(['services.chatbot.global_enabled' => false]);

        $this->atTable($this->table($this->a))->ask()->assertNotFound();

        $this->assertSame([], $this->model->calls);
    }

    public function test_unavailable_model_gives_503_and_an_error_log(): void
    {
        $this->model->respond = fn () => throw new ChatModelUnavailable('timeout');

        $this->atTable($this->table($this->a))
            ->ask()
            ->assertStatus(503)
            ->assertJson(['message' => 'Asisten sedang tidak tersedia. Silakan tanya pelayan.']);

        $log = $this->logs()->sole();
        $this->assertSame(ChatLog::STATUS_ERROR, $log->status);
        $this->assertSame($this->a->id, $log->restaurant_id);
    }

    public function test_broken_json_from_the_model_gives_the_fallback_reply(): void
    {
        $this->model->respond = fn () => ['text' => '{"reply": "terpotong', 'input_tokens' => 50, 'output_tokens' => 1024];

        $this->atTable($this->table($this->a))
            ->ask()
            ->assertOk()
            ->assertJson(['reply' => ChatbotService::FALLBACK_REPLY, 'menus' => []]);

        $log = $this->logs()->sole();
        $this->assertSame(ChatLog::STATUS_FALLBACK, $log->status);
        $this->assertSame(1024, $log->output_tokens);
    }

    public function test_incomplete_answer_without_text_gives_the_fallback_reply(): void
    {
        $this->model->respond = fn () => ['text' => null, 'input_tokens' => 50, 'output_tokens' => 0];

        $this->atTable($this->table($this->a))
            ->ask()
            ->assertOk()
            ->assertJsonPath('reply', ChatbotService::FALLBACK_REPLY);
    }

    public function test_message_is_validated(): void
    {
        $this->atTable($this->table($this->a));

        $this->ask('')->assertJsonValidationErrors('message');
        $this->ask(str_repeat('a', 501))->assertJsonValidationErrors('message');
        $this->assertSame([], $this->model->calls);
    }

    public function test_seventh_message_in_a_minute_is_limited(): void
    {
        $this->atTable($this->table($this->a), 'sesi-cepat');

        foreach (range(1, 6) as $i) {
            $this->ask()->assertOk();
        }

        $this->ask()
            ->assertStatus(429)
            ->assertJsonStructure(['message', 'retry_after'])
            ->assertJson(fn ($json) => $json->whereType('retry_after', 'integer')->etc());

        $this->assertCount(6, $this->model->calls);
        $this->assertSame(1, $this->logs()->where('status', ChatLog::STATUS_LIMITED)->count());
    }

    public function test_used_up_restaurant_quota_limits_every_table_of_that_restaurant_only(): void
    {
        $this->a->update(['chatbot_daily_quota' => 2]);

        $this->atTable($this->table($this->a))->ask()->assertOk();
        $this->ask()->assertOk();

        // Another table of the same restaurant: the quota is shared.
        $this->atTable($this->table($this->a))->ask()
            ->assertStatus(429)
            ->assertJsonStructure(['message', 'retry_after']);

        // A table of another restaurant is not affected.
        $this->atTable($this->table($this->b))->ask()->assertOk();

        $this->assertCount(3, $this->model->calls);
    }

    public function test_without_table_session_the_chat_is_refused(): void
    {
        $this->ask()->assertForbidden();
        $this->postJson(route('chatbot.reset'))->assertForbidden();

        $this->assertSame([], $this->model->calls);
        $this->assertCount(0, $this->logs());
    }

    public function test_order_page_shares_only_the_chatbot_switch_and_label(): void
    {
        $this->a->update(['chatbot_label' => 'Mbak Asih']);
        $table = $this->table($this->a);

        $this->get('/order/' . $table->qr_token)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('chatbot', ['enabled' => true, 'label' => 'Mbak Asih'])
                ->etc());

        config(['services.chatbot.global_enabled' => false]);

        $this->get('/order/' . $table->qr_token)
            ->assertInertia(fn ($page) => $page->where('chatbot.enabled', false)->etc());
    }

    public function test_pages_without_table_session_share_no_chatbot(): void
    {
        $this->get(route('restaurant.show', $this->a->slug))
            ->assertInertia(fn ($page) => $page->where('chatbot', null)->etc());
    }
}
