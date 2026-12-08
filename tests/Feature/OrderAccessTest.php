<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Order success / review pages show customer data, so only the table session
 * that placed the order may open them.
 */
class OrderAccessTest extends TestCase
{
    use RefreshDatabase;

    private RestaurantTable $table;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        app(CurrentRestaurant::class)->set(Restaurant::factory()->create());
        $this->table = RestaurantTable::factory()->create();
        $this->menu = Menu::create(['name' => 'Es Teh', 'price' => 5000, 'category' => 'minuman']);
    }

    /** Scan, fill the cart and check out, leaving the session as that customer. */
    private function placeOrder(): Order
    {
        $this->get('/order/' . $this->table->qr_token);
        $this->post('/cart/add', ['menu_id' => $this->menu->id, 'quantity' => 1]);
        $response = $this->post('/order', ['customer_name' => 'Budi', 'customer_phone' => '081234']);

        $order = Order::latest('id')->firstOrFail();
        $response->assertRedirect("/order/{$order->public_id}/success");

        return $order;
    }

    private function assertHidden(string $key): void
    {
        $this->get("/order/{$key}/success")->assertNotFound();
        $this->get("/orders/{$key}/review")->assertNotFound();
        $this->post("/orders/{$key}/review", ['answers' => [
            ['menu_id' => $this->menu->id, 'criterion_id' => 1, 'score' => 5],
        ]])->assertNotFound();
        $this->assertDatabaseCount('menu_reviews', 0);
    }

    public function test_the_session_that_placed_the_order_can_open_it(): void
    {
        $order = $this->placeOrder();

        $this->get("/order/{$order->public_id}/success")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('order.customer_name', 'Budi'));
        $this->get("/orders/{$order->public_id}/review")->assertOk();
    }

    public function test_order_gets_a_random_public_id(): void
    {
        $order = $this->placeOrder();

        $this->assertTrue(Str::isUuid($order->public_id, 4));
        $this->assertIsInt($order->id);
    }

    public function test_visitor_without_table_session_gets_404(): void
    {
        $order = $this->placeOrder();
        $this->flushSession();

        $this->assertHidden($order->public_id);
    }

    public function test_another_customer_at_the_same_table_gets_404(): void
    {
        $order = $this->placeOrder();
        $this->flushSession();
        $this->get('/order/' . $this->table->qr_token);

        $this->assertHidden($order->public_id);
    }

    public function test_customer_of_another_restaurant_gets_404(): void
    {
        $order = $this->placeOrder();
        $otherTable = app(CurrentRestaurant::class)->run(
            Restaurant::factory()->create(),
            fn () => RestaurantTable::factory()->create()
        );
        $this->flushSession();
        $this->get('/order/' . $otherTable->qr_token);

        $this->assertHidden($order->public_id);
    }

    public function test_matching_session_id_on_a_different_table_gets_404(): void
    {
        $order = $this->placeOrder();
        $this->withSession(['table' => [
            'id' => RestaurantTable::factory()->create()->id,
            'restaurant_id' => $order->restaurant_id,
            'session_id' => $order->table_session_id,
        ]]);

        $this->assertHidden($order->public_id);
    }

    public function test_sequential_id_no_longer_works_in_the_url(): void
    {
        $order = $this->placeOrder();

        // Even the owner cannot use the numeric id.
        $this->assertHidden((string) $order->id);
    }

    public function test_pending_review_link_uses_the_public_id(): void
    {
        $order = $this->placeOrder();
        $order->update(['status' => 'selesai']);

        $this->get('/order/' . $this->table->qr_token)
            ->assertInertia(fn ($page) => $page->where('pendingReview.public_id', $order->public_id));
    }
}
