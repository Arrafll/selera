<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\Scopes\RestaurantScope;
use App\Models\Voucher;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A customer who moves from one restaurant to another (scans the QR code of a
 * table elsewhere) must leave nothing usable behind: no cart, no voucher, no
 * menus, and no access to the orders placed at the first restaurant.
 */
class RestaurantSwitchTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $a;

    private Restaurant $b;

    /** @var array{table: RestaurantTable, menu: Menu, voucher: Voucher} */
    private array $inA;

    /** @var array{table: RestaurantTable, menu: Menu, voucher: Voucher} */
    private array $inB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Restaurant::factory()->create(['name' => 'Resto A', 'slug' => 'resto-a']);
        $this->b = Restaurant::factory()->create(['name' => 'Resto B', 'slug' => 'resto-b']);
        $this->inA = $this->seedRestaurant($this->a, 'KHUSUS-A', 10000);
        $this->inB = $this->seedRestaurant($this->b, 'KHUSUS-B', 5000);
    }

    private function seedRestaurant(Restaurant $restaurant, string $code, int $price): array
    {
        return app(CurrentRestaurant::class)->run($restaurant, fn () => [
            'table' => RestaurantTable::factory()->create(),
            'menu' => Menu::create(['name' => "Menu {$restaurant->name}", 'price' => $price, 'category' => 'makanan', 'is_available' => true]),
            'voucher' => Voucher::create(['code' => $code, 'discount_type' => 'percentage', 'discount_value' => 10]),
        ]);
    }

    private function scan(array $in)
    {
        return $this->get('/order/' . $in['table']->qr_token)->assertOk();
    }

    /** Every cart row in the database, across restaurants. */
    private function allCartRows()
    {
        return CartItem::withoutGlobalScope(RestaurantScope::class)->get();
    }

    private function customer(array $extra = []): array
    {
        return ['customer_name' => 'Budi', 'customer_phone' => '081234'] + $extra;
    }

    public function test_switching_restaurant_leaves_nothing_of_the_first_one_usable(): void
    {
        // ── At restaurant A: order with A's voucher, then fill the cart again ──
        $this->scan($this->inA);
        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->postJson('/voucher/apply', ['voucher_code' => 'khusus-a'])
            ->assertOk()
            ->assertJson(['code' => 'KHUSUS-A', 'discount_amount' => 2000]);

        $this->post('/order', $this->customer(['voucher_code' => 'KHUSUS-A']))->assertSessionHasNoErrors();
        $orderA = Order::withoutGlobalScope(RestaurantScope::class)->sole();
        $this->assertSame($this->a->id, $orderA->restaurant_id);
        $this->assertEquals(18000, $orderA->total_price);
        $this->get("/order/{$orderA->public_id}/success")->assertOk();

        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 1]);
        $sessionA = session('table.session_id');
        $this->assertCount(1, $this->allCartRows());

        // ── Scan restaurant B ───────────────────────────────────────────────
        $this->scan($this->inB)->assertInertia(fn ($page) => $page
            ->where('cart', [])
            ->where('cartCount', 0)
            ->where('restaurant.branding.name', 'Resto B'));

        $this->assertSame($this->b->id, session('table.restaurant_id'));
        $this->assertNotSame($sessionA, session('table.session_id'));
        // A's cart is gone from the database, not just hidden by the scope.
        $this->assertCount(0, $this->allCartRows());

        // A's voucher does not exist at B.
        $this->postJson('/voucher/apply', ['voucher_code' => 'KHUSUS-A'])
            ->assertStatus(422)
            ->assertJson(['error' => 'Kode voucher tidak ditemukan.']);

        // A's menu cannot be put in B's cart, nor changed or removed there.
        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 1])->assertSessionHasErrors('menu_id');
        $this->post('/cart/update', ['menu_id' => $this->inA['menu']->id, 'quantity' => 3])->assertSessionHasErrors('menu_id');
        $this->post('/cart/remove', ['menu_id' => $this->inA['menu']->id])->assertSessionHasErrors('menu_id');
        $this->assertCount(0, $this->allCartRows());

        // Checking out at B with A's voucher is refused, and nothing is ordered.
        $this->post('/cart/add', ['menu_id' => $this->inB['menu']->id, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->post('/order', $this->customer(['voucher_code' => 'KHUSUS-A']))->assertSessionHasErrors('voucher_code');
        $this->assertSame(1, Order::withoutGlobalScope(RestaurantScope::class)->count());

        // A's order cannot be opened from B's session.
        $this->get("/order/{$orderA->public_id}/success")->assertNotFound();
        $this->get("/orders/{$orderA->public_id}/review")->assertNotFound();

        // B's own voucher still works.
        $this->post('/order', $this->customer(['voucher_code' => 'KHUSUS-B']))->assertSessionHasNoErrors();
        $orderB = Order::withoutGlobalScope(RestaurantScope::class)->where('restaurant_id', $this->b->id)->sole();
        $this->assertSame('KHUSUS-B', $orderB->voucher_code);
        $this->assertEquals(4500, $orderB->total_price);
    }

    public function test_order_amount_comes_from_the_database_not_the_client(): void
    {
        $this->scan($this->inA);
        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 2, 'price' => 1]);

        // The price changes after the menu went into the cart: the new one counts.
        app(CurrentRestaurant::class)->run($this->a, fn () => $this->inA['menu']->update(['price' => 12000]));

        $this->post('/order', $this->customer([
            'total_price' => 1, 'discount_amount' => 99999, 'items' => [['menu_id' => $this->inA['menu']->id, 'price' => 1]],
        ]))->assertSessionHasNoErrors();

        $order = Order::withoutGlobalScope(RestaurantScope::class)->with('items')->sole();
        $this->assertEquals(24000, $order->total_price);
        $this->assertEquals(0, $order->discount_amount);
        $this->assertEquals(12000, $order->items->sole()->price);
    }

    public function test_menu_that_became_unavailable_is_not_ordered(): void
    {
        $this->scan($this->inA);
        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 1]);
        app(CurrentRestaurant::class)->run($this->a, fn () => $this->inA['menu']->update(['is_available' => false]));

        $this->post('/order', $this->customer())->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::withoutGlobalScope(RestaurantScope::class)->count());
    }

    public function test_voucher_that_ran_out_since_applying_is_refused_at_checkout(): void
    {
        $this->scan($this->inA);
        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 1]);
        $this->postJson('/voucher/apply', ['voucher_code' => 'KHUSUS-A'])->assertOk();

        $this->inA['voucher']->forceFill(['max_uses' => 1, 'used_count' => 1])->saveQuietly();

        $this->post('/order', $this->customer(['voucher_code' => 'KHUSUS-A']))->assertSessionHasErrors('voucher_code');
        $this->assertSame(0, Order::withoutGlobalScope(RestaurantScope::class)->count());
        $this->assertCount(1, $this->allCartRows(), 'the cart is kept to try again');
    }

    public function test_session_of_a_removed_table_is_cleared(): void
    {
        $this->scan($this->inA);
        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 1]);
        app(CurrentRestaurant::class)->run($this->a, fn () => $this->inA['table']->delete());

        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 1])
            ->assertForbidden()
            ->assertInertia(fn ($page) => $page->component('Order/NoTable'));

        $this->assertNull(session('table'));
        $this->assertCount(0, $this->allCartRows());
    }

    public function test_session_pointing_at_another_restaurant_than_its_table_is_cleared(): void
    {
        $this->scan($this->inA);
        $this->post('/cart/add', ['menu_id' => $this->inA['menu']->id, 'quantity' => 1]);

        // A tampered (or stale) session: A's table, but B as restaurant.
        $this->withSession(['table' => [...session('table'), 'restaurant_id' => $this->b->id]]);

        $this->post('/cart/add', ['menu_id' => $this->inB['menu']->id, 'quantity' => 1])->assertForbidden();

        $this->assertNull(session('table'));
        $this->assertSame(0, CartItem::withoutGlobalScope(RestaurantScope::class)->where('restaurant_id', $this->b->id)->count());
    }
}
