<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $superAdmin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->restaurant = Restaurant::factory()->create(['name' => 'Resto A', 'slug' => 'resto-a']);
        $this->superAdmin = User::factory()->superAdmin()->create();
        $this->owner = User::factory()->create(['restaurant_id' => $this->restaurant->id]);
    }

    private function newRestaurantPayload(array $override = []): array
    {
        return $override + [
            'name' => 'Resto Baru',
            'slug' => 'resto-baru',
            'owner_name' => 'Pemilik Baru',
            'owner_email' => 'pemilik@example.com',
            'owner_password' => 'rahasia-sekali',
        ];
    }

    /** Every superadmin route, so none can be left unguarded. */
    private function superAdminRequests(): array
    {
        $id = $this->restaurant->id;
        $requests = [
            'superadmin.restaurants.index' => ['get', '/superadmin', []],
            'superadmin.restaurants.create' => ['get', '/superadmin/restaurants/create', []],
            'superadmin.restaurants.store' => ['post', '/superadmin/restaurants', $this->newRestaurantPayload()],
            'superadmin.restaurants.edit' => ['get', "/superadmin/restaurants/{$id}/edit", []],
            'superadmin.restaurants.update' => ['put', "/superadmin/restaurants/{$id}", ['name' => 'Ubah', 'slug' => 'ubah']],
            'superadmin.restaurants.branding' => ['put', "/superadmin/restaurants/{$id}/branding", ['primary_color' => '#1d4ed8']],
            'superadmin.restaurants.status' => ['patch', "/superadmin/restaurants/{$id}/status", ['is_active' => false]],
        ];

        $registered = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => (string) $route->getName())
            ->filter(fn ($name) => str_starts_with($name, 'superadmin.'))
            ->sort()->values()->all();
        $this->assertSame(collect($requests)->keys()->sort()->values()->all(), $registered);

        return $requests;
    }

    private function send(array $request)
    {
        [$method, $url, $payload] = $request;

        return $method === 'get' ? $this->get($url) : $this->{$method}($url, $payload);
    }

    private function assertNothingChanged(): void
    {
        $this->assertDatabaseCount('restaurants', 1);
        $this->assertDatabaseHas('restaurants', ['name' => 'Resto A', 'is_active' => true]);
    }

    // ── Access per role ──────────────────────────────────────────────────────

    public function test_guest_is_sent_to_the_login_page(): void
    {
        foreach ($this->superAdminRequests() as $request) {
            $this->send($request)->assertRedirect(route('admin.login'));
        }

        $this->assertNothingChanged();
    }

    public function test_owner_gets_403_on_every_superadmin_route(): void
    {
        $this->actingAs($this->owner);

        foreach ($this->superAdminRequests() as $request) {
            $this->send($request)->assertForbidden();
        }

        // Not even whether an id exists is revealed.
        $this->get('/superadmin/restaurants/999999/edit')->assertForbidden();
        $this->assertNothingChanged();
    }

    public function test_super_admin_can_use_every_superadmin_route(): void
    {
        $this->actingAs($this->superAdmin);

        foreach ($this->superAdminRequests() as $name => $request) {
            $response = $this->send($request);

            $this->assertContains($response->getStatusCode(), [200, 302], $name);
            $response->assertSessionHasNoErrors();
        }
    }

    public function test_super_admin_cannot_enter_the_restaurant_panel(): void
    {
        $this->actingAs($this->superAdmin);

        foreach (['dashboard', 'orders', 'categories', 'menus', 'vouchers', 'tables', 'reports'] as $page) {
            $this->get("/admin/{$page}")->assertForbidden();
        }
    }

    // ── Login redirect per role ──────────────────────────────────────────────

    public function test_login_redirects_according_to_role(): void
    {
        $this->post('/admin/login', ['email' => $this->superAdmin->email, 'password' => 'password'])
            ->assertRedirect(route('superadmin.restaurants.index'));
        $this->get('/admin')->assertRedirect(route('superadmin.restaurants.index'));

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $this->owner->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertRedirect(route('admin.dashboard'));
    }

    public function test_intended_url_of_the_other_panel_is_ignored(): void
    {
        $this->get('/admin/orders'); // remembered as intended
        $this->post('/admin/login', ['email' => $this->superAdmin->email, 'password' => 'password'])
            ->assertRedirect(route('superadmin.restaurants.index'));
        $this->post('/admin/logout');

        $this->get('/superadmin');
        $this->post('/admin/login', ['email' => $this->owner->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_intended_url_of_the_own_panel_is_followed(): void
    {
        $this->get('/superadmin/restaurants/create');

        $this->post('/admin/login', ['email' => $this->superAdmin->email, 'password' => 'password'])
            ->assertRedirect(url('/superadmin/restaurants/create'));
    }

    // ── Management ───────────────────────────────────────────────────────────

    public function test_list_shows_status_and_order_count(): void
    {
        app(CurrentRestaurant::class)->run($this->restaurant, function () {
            foreach (range(1, 2) as $i) {
                Order::create(['customer_name' => 'x', 'customer_phone' => '0', 'total_price' => 1, 'status' => 'dipesan']);
            }
        });

        $this->actingAs($this->superAdmin)->get('/superadmin')->assertInertia(fn ($page) => $page
            ->component('SuperAdmin/Restaurants')
            ->where('restaurants.data.0.name', 'Resto A')
            ->where('restaurants.data.0.slug', 'resto-a')
            ->where('restaurants.data.0.is_active', true)
            ->where('restaurants.data.0.orders_count', 2));
    }

    public function test_creating_a_restaurant_also_creates_its_owner(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/superadmin/restaurants', $this->newRestaurantPayload())
            ->assertSessionHasNoErrors();

        $restaurant = Restaurant::where('slug', 'resto-baru')->firstOrFail();
        $owner = User::where('email', 'pemilik@example.com')->firstOrFail();

        $this->assertTrue($restaurant->fresh()->is_active);
        $this->assertTrue($owner->isOwner());
        $this->assertSame($restaurant->id, $owner->restaurant_id);
        $this->assertTrue(Hash::check('rahasia-sekali', $owner->password));
    }

    public function test_restaurant_is_rolled_back_when_the_owner_cannot_be_created(): void
    {
        User::creating(fn () => throw new \RuntimeException('simulated failure'));

        $this->actingAs($this->superAdmin)
            ->post('/superadmin/restaurants', $this->newRestaurantPayload())
            ->assertServerError();

        $this->assertDatabaseMissing('restaurants', ['slug' => 'resto-baru']);
    }

    public function test_duplicate_slug_or_email_creates_nothing(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/superadmin/restaurants', $this->newRestaurantPayload([
                'slug' => 'resto-a',
                'owner_email' => $this->owner->email,
            ]))
            ->assertSessionHasErrors(['slug', 'owner_email']);

        $this->post('/superadmin/restaurants', $this->newRestaurantPayload(['slug' => 'Tidak Valid/..']))
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('restaurants', 1);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_restaurant_info_and_hours_can_be_edited(): void
    {
        $payload = [
            'name' => 'Resto Ganti',
            'slug' => 'resto-ganti',
            'tagline' => 'Enak',
            'address' => 'Jl. Mawar',
            'phone' => '0812',
            'opening_hours' => [['day' => 'Senin', 'hours' => '09:00 - 17:00']],
        ];
        $url = "/superadmin/restaurants/{$this->restaurant->id}";
        $this->actingAs($this->superAdmin);

        $this->put($url, $payload)->assertSessionHasNoErrors();

        $restaurant = $this->restaurant->fresh();
        $this->assertSame('resto-ganti', $restaurant->slug);
        $this->assertSame(['Senin' => '09:00 - 17:00'], $restaurant->opening_hours);

        // No rows at all clears the hours.
        unset($payload['opening_hours']);
        $this->put($url, $payload)->assertSessionHasNoErrors();
        $this->assertNull($this->restaurant->fresh()->opening_hours);
    }

    // ── Deactivation ─────────────────────────────────────────────────────────

    public function test_deactivated_restaurant_shows_a_notice_to_customers(): void
    {
        [$table, $menu] = app(CurrentRestaurant::class)->run($this->restaurant, fn () => [
            RestaurantTable::factory()->create(),
            Menu::create(['name' => 'Es', 'price' => 1000, 'category' => 'x']),
        ]);
        $this->get('/order/' . $table->qr_token)->assertOk(); // customer already seated

        $this->actingAs($this->superAdmin)
            ->patch("/superadmin/restaurants/{$this->restaurant->id}/status", ['is_active' => false]);
        $this->post('/admin/logout');
        $this->withSession(['table' => [
            'id' => $table->id, 'restaurant_id' => $this->restaurant->id, 'session_id' => 'abc', 'name' => $table->name,
        ]]);

        foreach (['/r/resto-a', '/order/' . $table->qr_token] as $url) {
            $this->get($url)->assertStatus(503)->assertInertia(fn ($page) => $page
                ->component('Order/Closed')
                ->where('message', 'Restoran ini sedang tidak menerima pesanan.'));
        }

        $this->post('/cart/add', ['menu_id' => $menu->id, 'quantity' => 1])->assertStatus(503);
        $this->post('/order', ['customer_name' => 'x', 'customer_phone' => '0'])->assertStatus(503);
        $this->postJson('/voucher/apply', ['voucher_code' => 'X'])
            ->assertStatus(503)
            ->assertJson(['error' => 'Restoran ini sedang tidak menerima pesanan.']);
        $this->post('/cart/add', [], ['X-Inertia' => 'true'])->assertRedirect(route('restaurant.show', 'resto-a'));

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_owner_of_a_deactivated_restaurant_can_still_log_in(): void
    {
        $this->restaurant->update(['is_active' => false]);

        $this->post('/admin/login', ['email' => $this->owner->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/dashboard')->assertOk();
        $this->post('/admin/categories', ['name' => 'baru'])->assertSessionHasNoErrors();
    }

    public function test_reactivating_reopens_the_restaurant(): void
    {
        $this->restaurant->update(['is_active' => false]);

        $this->actingAs($this->superAdmin)
            ->patch("/superadmin/restaurants/{$this->restaurant->id}/status", ['is_active' => true]);

        $this->get('/r/resto-a')->assertOk();
    }

    /** A new customer route must not forget the open/closed check. */
    public function test_every_customer_route_checks_that_the_restaurant_is_open(): void
    {
        $unchecked = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->getActionName(), 'App\\Http\\Controllers\\'))
            ->reject(fn ($route) => $route->getName() === 'home'
                || str_starts_with((string) $route->getName(), 'admin.')
                || str_starts_with((string) $route->getName(), 'superadmin.'))
            ->reject(fn ($route) => in_array('restaurant.open', $route->gatherMiddleware(), true))
            ->map(fn ($route) => $route->uri())
            ->values()->all();

        $this->assertSame([], $unchecked);
    }
}
