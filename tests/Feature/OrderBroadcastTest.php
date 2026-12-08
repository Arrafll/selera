<?php

namespace Tests\Feature;

use App\Events\NewOrderCreated;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $a;

    private Restaurant $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Restaurant::factory()->create();
        $this->b = Restaurant::factory()->create();
        app(CurrentRestaurant::class)->set($this->a);
    }

    /** Real Pusher authorization with dummy credentials; signing is local. */
    private function usePusher(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => '1',
            'broadcasting.connections.pusher.options.cluster' => 'ap1',
        ]);

        // Channels are registered per driver, so register them on this one.
        require base_path('routes/channels.php');
    }

    /** Records what would have been sent instead of sending it. */
    private function recordBroadcasts(): object
    {
        $recorder = new class extends Broadcaster
        {
            public array $sent = [];

            public function auth($request) {}

            public function validAuthenticationResponse($request, $result) {}

            public function broadcast(array $channels, $event, array $payload = [])
            {
                $this->sent[] = [array_map('strval', $channels), $event, $payload];
            }
        };

        Broadcast::extend('recorder', fn () => $recorder);
        config([
            'broadcasting.default' => 'recorder',
            'broadcasting.connections.recorder' => ['driver' => 'recorder'],
        ]);

        return $recorder;
    }

    private function authorizeChannel(Restaurant $restaurant)
    {
        return $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-restaurant.{$restaurant->id}.orders",
        ]);
    }

    private function owner(Restaurant $restaurant): User
    {
        return User::factory()->create(['restaurant_id' => $restaurant->id]);
    }

    private function makeOrder(): Order
    {
        return Order::create([
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'total_price' => 5000,
            'status' => 'dipesan',
        ]);
    }

    public function test_guest_cannot_authorize_the_order_channel(): void
    {
        $this->usePusher();

        $this->authorizeChannel($this->a)->assertForbidden();
    }

    public function test_owner_can_authorize_their_own_channel(): void
    {
        $this->usePusher();

        $this->actingAs($this->owner($this->a));

        $this->authorizeChannel($this->a)->assertOk()->assertJsonStructure(['auth']);
    }

    public function test_owner_of_another_restaurant_is_rejected(): void
    {
        $this->usePusher();

        $this->actingAs($this->owner($this->b));

        $this->authorizeChannel($this->a)->assertForbidden();
    }

    public function test_super_admin_is_rejected(): void
    {
        $this->usePusher();

        $this->actingAs(User::factory()->superAdmin()->create());

        $this->authorizeChannel($this->a)->assertForbidden();
    }

    public function test_old_public_channel_is_not_registered(): void
    {
        $this->usePusher();
        $this->actingAs($this->owner($this->a));

        $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-admin-notifications',
        ])->assertForbidden();
    }

    public function test_event_broadcasts_on_the_restaurants_private_channel(): void
    {
        $channels = (new NewOrderCreated($this->makeOrder()))->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertSame("private-restaurant.{$this->a->id}.orders", $channels[0]->name);
    }

    public function test_payload_has_no_customer_phone(): void
    {
        $payload = (new NewOrderCreated($this->makeOrder()))->broadcastWith();

        $this->assertArrayNotHasKey('customer_phone', $payload['order']);
        $this->assertStringNotContainsString('081234567890', json_encode($payload));
    }

    public function test_nothing_is_broadcast_when_the_transaction_rolls_back(): void
    {
        $recorder = $this->recordBroadcasts();

        try {
            DB::transaction(function () {
                broadcast(new NewOrderCreated($this->makeOrder()));

                throw new \RuntimeException('save failed');
            });
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame([], $recorder->sent);

        DB::transaction(function () use ($recorder) {
            broadcast(new NewOrderCreated($this->makeOrder()));
            $this->assertSame([], $recorder->sent); // not before the commit
        });

        $this->assertCount(1, $recorder->sent);
    }

    public function test_checkout_still_broadcasts_to_the_tables_restaurant(): void
    {
        $recorder = $this->recordBroadcasts();
        $table = RestaurantTable::factory()->create();
        $menu = Menu::create(['name' => 'Es Teh', 'price' => 5000, 'category' => 'minuman']);

        $this->get('/order/' . $table->qr_token);
        $this->post('/cart/add', ['menu_id' => $menu->id, 'quantity' => 1]);
        $this->post('/order', ['customer_name' => 'Budi', 'customer_phone' => '081234567890'])
            ->assertSessionHasNoErrors();

        $this->assertCount(1, $recorder->sent);
        [$channels, $event, $payload] = $recorder->sent[0];
        $this->assertSame(["private-restaurant.{$this->a->id}.orders"], $channels);
        $this->assertSame('new-order', $event);
        $this->assertSame(1, $payload['order']['items_count']);
    }

    public function test_pusher_props_are_only_shared_with_a_logged_in_owner(): void
    {
        config(['broadcasting.connections.pusher.key' => 'test-key']);
        $table = RestaurantTable::factory()->create();

        $this->get('/order/' . $table->qr_token)
            ->assertInertia(fn ($page) => $page->where('pusher', null));
        $this->get('/admin')
            ->assertInertia(fn ($page) => $page->where('pusher', null));

        $this->actingAs($this->owner($this->a))
            ->get('/admin/dashboard')
            ->assertInertia(fn ($page) => $page
                ->where('pusher.key', 'test-key')
                ->where('auth.user.restaurant_id', $this->a->id));
    }
}
