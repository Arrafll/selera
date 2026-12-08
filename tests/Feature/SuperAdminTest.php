<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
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
            'superadmin.dashboard' => ['get', '/superadmin', []],
            'superadmin.restaurants.index' => ['get', '/superadmin/restaurants', []],
            'superadmin.restaurants.create' => ['get', '/superadmin/restaurants/create', []],
            'superadmin.restaurants.store' => ['post', '/superadmin/restaurants', $this->newRestaurantPayload()],
            'superadmin.restaurants.show' => ['get', "/superadmin/restaurants/{$id}", []],
            'superadmin.restaurants.update' => ['put', "/superadmin/restaurants/{$id}", ['name' => 'Ubah', 'slug' => 'ubah']],
            'superadmin.restaurants.branding' => ['put', "/superadmin/restaurants/{$id}/branding", ['primary_color' => '#1d4ed8']],
            'superadmin.restaurants.status' => ['patch', "/superadmin/restaurants/{$id}/status", ['is_active' => false]],
            'superadmin.restaurants.owner.update' => ['put', "/superadmin/restaurants/{$id}/owner", ['name' => 'Ubah', 'email' => 'ubah@example.com']],
            'superadmin.restaurants.owner.reset-password' => ['post', "/superadmin/restaurants/{$id}/owner/reset-password", []],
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
        $this->get('/superadmin/restaurants/999999')->assertForbidden();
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
            ->assertRedirect(route('superadmin.dashboard'));
        $this->get('/admin')->assertRedirect(route('superadmin.dashboard'));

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
            ->assertRedirect(route('superadmin.dashboard'));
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

    public function test_list_shows_status_activity_and_counts(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        app(CurrentRestaurant::class)->run($this->restaurant, function () {
            Order::create(['customer_name' => 'x', 'customer_phone' => '0', 'total_price' => 1, 'status' => 'dipesan']);
            RestaurantTable::factory()->count(2)->create();
            Menu::create(['name' => 'Es', 'price' => 1000, 'category' => 'x']);
        });

        $this->actingAs($this->superAdmin)->get('/superadmin/restaurants')->assertInertia(fn ($page) => $page
            ->component('SuperAdmin/Restaurants/Index')
            ->where('restaurants.data.0.name', 'Resto A')
            ->where('restaurants.data.0.slug', 'resto-a')
            ->where('restaurants.data.0.public_url', url('/r/resto-a'))
            ->where('restaurants.data.0.is_active', true)
            ->where('restaurants.data.0.menus_count', 1)
            ->where('restaurants.data.0.tables_count', 2)
            ->where('restaurants.data.0.last_order_at', now()->toIso8601String())
            ->where('restaurants.per_page', 20));
    }

    public function test_list_can_be_searched_and_filtered_by_status(): void
    {
        Restaurant::factory()->create(['name' => 'Sate Pak Kumis', 'slug' => 'sate-kumis', 'is_active' => false]);
        Restaurant::factory()->create(['name' => 'Bakso Mantap', 'slug' => 'bakso-mantap']);
        $this->actingAs($this->superAdmin);

        $names = fn (string $query) => collect($this->get('/superadmin/restaurants' . $query)
            ->viewData('page')['props']['restaurants']['data'])->pluck('name')->all();

        $this->assertSame(['Bakso Mantap', 'Resto A', 'Sate Pak Kumis'], $names(''));
        $this->assertSame(['Sate Pak Kumis'], $names('?status=inactive'));
        $this->assertSame(['Bakso Mantap', 'Resto A'], $names('?status=active'));
        $this->assertSame(['Sate Pak Kumis'], $names('?q=kumis'), 'by slug or name');
        $this->assertSame(['Resto A'], $names('?q=RESTO'));
        $this->assertSame([], $names('?q=%25'), 'LIKE wildcards are literal');

        // Tab counts follow the search, not the status tab.
        $this->get('/superadmin/restaurants?q=a&status=inactive')->assertInertia(fn ($page) => $page
            ->where('filters', ['q' => 'a', 'status' => 'inactive'])
            ->where('counts', ['all' => 3, 'active' => 2, 'inactive' => 1]));
    }

    public function test_creating_a_restaurant_also_creates_its_owner(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/superadmin/restaurants', $this->newRestaurantPayload(['tagline' => 'Gurih']))
            ->assertSessionHasNoErrors();

        $restaurant = Restaurant::where('slug', 'resto-baru')->firstOrFail();
        $owner = User::where('email', 'pemilik@example.com')->firstOrFail();

        $this->assertTrue($restaurant->fresh()->is_active);
        $this->assertSame('Gurih', $restaurant->tagline);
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
        $this->assertDatabaseCount('restaurants', 1);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_owner_already_saved_is_rolled_back_too(): void
    {
        // Fails after the owner row was inserted: neither row may stay behind.
        User::created(fn () => throw new \RuntimeException('simulated failure'));

        $this->actingAs($this->superAdmin)
            ->post('/superadmin/restaurants', $this->newRestaurantPayload())
            ->assertServerError();

        $this->assertDatabaseMissing('restaurants', ['slug' => 'resto-baru']);
        $this->assertDatabaseMissing('users', ['email' => 'pemilik@example.com']);
        $this->assertSame(0, User::where('role', User::ROLE_OWNER)->whereNull('restaurant_id')->count());
    }

    // ── Dashboard ────────────────────────────────────────────────────────────

    public function test_dashboard_counts_across_restaurants(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $this->restaurant->forceFill(['created_at' => now()->subMonth()])->save();
        $b = Restaurant::factory()->create(['name' => 'Resto B']);
        User::factory()->create(['restaurant_id' => $b->id]);
        Restaurant::factory()->create(['name' => 'Resto C', 'is_active' => false]);

        $order = ['customer_name' => 'x', 'customer_phone' => '0', 'total_price' => 1, 'status' => 'dipesan'];
        $current = app(CurrentRestaurant::class);
        $current->run($this->restaurant, function () use ($order) {
            Order::create($order);
            Order::create($order);
            Menu::create(['name' => 'Es', 'price' => 1000, 'category' => 'x']);
            RestaurantTable::factory()->create();
        });
        $current->run($b, function () use ($order) {
            Order::create($order);
            // Yesterday's order is not "today", but recent enough.
            Order::create($order)->forceFill(['created_at' => now()->subDay()])->save();
            Menu::create(['name' => 'Teh', 'price' => 1000, 'category' => 'x']);
        });

        $this->actingAs($this->superAdmin)->get('/superadmin')->assertInertia(fn ($page) => $page
            ->component('SuperAdmin/Dashboard')
            ->where('stats', ['active' => 2, 'inactive' => 1, 'ordersToday' => 3, 'idle' => 0])
            ->where('system.owners', 2)
            ->where('system.environment', 'testing')
            ->where('attention.total', 1)
            ->where('attention.items.0.name', 'Resto B')
            ->where('attention.items.0.reasons', ['Belum ada meja'])
            ->where('latest.0.name', 'Resto C')
            ->has('latest', 3));

        // A week later both are idle; B has no table either.
        $this->travel(8)->days();

        $this->get('/superadmin')->assertInertia(fn ($page) => $page
            ->where('stats.ordersToday', 0)
            ->where('stats.idle', 2)
            ->where('attention.total', 2)
            ->where('attention.items.0.reasons', ['Tanpa order 7 hari'])
            ->where('attention.items.1.reasons', ['Belum ada meja', 'Tanpa order 7 hari']));
    }

    public function test_panel_never_contains_customer_data(): void
    {
        app(CurrentRestaurant::class)->run($this->restaurant, fn () => Order::create([
            'customer_name' => 'Budi Pelanggan Rahasia',
            'customer_phone' => '081299998888',
            'total_price' => 1,
            'status' => 'dipesan',
        ]));
        $this->actingAs($this->superAdmin);
        $id = $this->restaurant->id;

        foreach (['/superadmin', '/superadmin/restaurants', '/superadmin/restaurants/create',
            "/superadmin/restaurants/{$id}", "/superadmin/restaurants/{$id}?tab=owner", "/superadmin/restaurants/{$id}?tab=status"] as $url) {
            $content = $this->get($url)->assertOk()->getContent();

            foreach (['customer_name', 'customer_phone', 'Budi Pelanggan Rahasia', '081299998888'] as $secret) {
                $this->assertStringNotContainsString($secret, $content, "{$url} leaks {$secret}");
            }
        }
    }

    // ── Detail ───────────────────────────────────────────────────────────────

    public function test_detail_shows_the_restaurant_and_its_owner(): void
    {
        $this->actingAs($this->superAdmin)->get("/superadmin/restaurants/{$this->restaurant->id}?tab=owner")
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/Restaurants/Show')
                ->where('record.slug', 'resto-a')
                ->where('record.public_url', url('/r/resto-a'))
                ->where('owner', ['id' => $this->owner->id, 'name' => $this->owner->name, 'email' => $this->owner->email])
                ->where('tab', 'owner'));

        $this->restaurant->update(['primary_color' => '#1d4ed8', 'meta_title' => 'Resto A Enak']);

        $this->get("/superadmin/restaurants/{$this->restaurant->id}?tab=branding")
            ->assertInertia(fn ($page) => $page
                ->where('tab', 'branding')
                ->where('brandingSettings.primary_color', '#1d4ed8')
                ->where('brandingSettings.meta_title', 'Resto A Enak')
                // The panel itself keeps the platform look: no tenant is active.
                ->where('restaurant.branding.name', null));

        $this->get("/superadmin/restaurants/{$this->restaurant->id}?tab=unknown")
            ->assertInertia(fn ($page) => $page->where('tab', 'info'));
    }

    public function test_owner_account_can_be_edited(): void
    {
        $url = "/superadmin/restaurants/{$this->restaurant->id}/owner";
        $this->actingAs($this->superAdmin);

        $this->put($url, ['name' => 'Agus', 'email' => $this->superAdmin->email])->assertSessionHasErrors('email');
        $this->put($url, ['name' => 'Agus', 'email' => 'agus@example.com'])->assertSessionHasNoErrors();

        $this->assertSame('agus@example.com', $this->owner->fresh()->email);
        $this->assertSame($this->restaurant->id, $this->owner->fresh()->restaurant_id);
    }

    public function test_owner_password_is_reset_to_a_one_time_random_password(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post("/superadmin/restaurants/{$this->restaurant->id}/owner/reset-password")
            ->assertSessionHas('new_password');
        $password = $response->getSession()->get('new_password');

        $this->assertSame(12, strlen($password));
        $this->assertFalse(Hash::check('password', $this->owner->fresh()->password));
        $this->assertTrue(Hash::check($password, $this->owner->fresh()->password));
    }

    public function test_logo_can_be_uploaded_with_the_info(): void
    {
        Storage::fake('public');
        $this->actingAs($this->superAdmin)->put("/superadmin/restaurants/{$this->restaurant->id}", [
            'name' => 'Resto A',
            'slug' => 'resto-a',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertSessionHasNoErrors();

        $path = $this->restaurant->fresh()->logo_path;
        $this->assertStringStartsWith("storage/restaurants/{$this->restaurant->id}/branding/", $path);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $path));
    }

    public function test_there_is_no_way_to_delete_a_restaurant(): void
    {
        $this->actingAs($this->superAdmin)
            ->delete("/superadmin/restaurants/{$this->restaurant->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('restaurants', ['id' => $this->restaurant->id]);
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
