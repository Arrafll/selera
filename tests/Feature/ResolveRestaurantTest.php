<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\Scopes\RestaurantScope;
use App\Models\User;
use App\Models\Voucher;
use App\Services\QrCodeService;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResolveRestaurantTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $a;

    private Restaurant $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Restaurant::factory()->create(['name' => 'Resto A', 'slug' => 'resto-a', 'phone' => '0811']);
        $this->b = Restaurant::factory()->create(['name' => 'Resto B', 'slug' => 'resto-b']);
    }

    private function in(Restaurant $restaurant, \Closure $callback): mixed
    {
        return app(CurrentRestaurant::class)->run($restaurant, $callback);
    }

    private function table(Restaurant $restaurant): RestaurantTable
    {
        return $this->in($restaurant, fn () => RestaurantTable::factory()->create());
    }

    private function menu(Restaurant $restaurant): Menu
    {
        return $this->in($restaurant, fn () => Menu::create(['name' => 'Menu', 'price' => 10000, 'category' => 'x']));
    }

    private function voucher(Restaurant $restaurant, string $code, int $value): Voucher
    {
        return $this->in($restaurant, fn () => Voucher::create([
            'code' => $code, 'discount_type' => 'fixed', 'discount_value' => $value,
        ]));
    }

    // ── Public pages by slug ─────────────────────────────────────────────────

    public function test_landing_page_shows_the_restaurant_in_the_slug(): void
    {
        $this->get('/r/resto-a')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Landing')
            ->where('company.name', 'Resto A')
            ->where('company.phone', '0811'));

        $this->get('/r/resto-b')->assertInertia(fn ($page) => $page->where('company.name', 'Resto B'));
    }

    public function test_unknown_slug_is_404(): void
    {
        $this->get('/r/tidak-ada')->assertNotFound();
    }

    public function test_root_is_the_platform_page_without_a_restaurant(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/Landing')
            ->where('siteName', 'Selera – Sistem pemesanan untuk restoran')
            ->where('restaurant.branding.name', null));
    }

    // ── QR entry and table session ───────────────────────────────────────────

    public function test_qr_scan_stores_the_restaurant_with_the_table(): void
    {
        $table = $this->table($this->b);

        $this->get('/order/' . $table->qr_token)->assertOk();

        $this->assertSame($table->id, session('table.id'));
        $this->assertSame($this->b->id, session('table.restaurant_id'));
    }

    public function test_session_whose_restaurant_does_not_match_the_table_is_rejected(): void
    {
        $this->get('/order/' . $this->table($this->a)->qr_token);
        $this->withSession(['table' => [...session('table'), 'restaurant_id' => $this->b->id]]);

        $this->post('/cart/clear')->assertForbidden();
    }

    // ── Customer of table A against restaurant B ─────────────────────────────

    public function test_customer_cannot_add_another_restaurants_menu(): void
    {
        $this->get('/order/' . $this->table($this->a)->qr_token);

        $this->post('/cart/add', ['menu_id' => $this->menu($this->b)->id, 'quantity' => 1])
            ->assertSessionHasErrors('menu_id');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_customer_cannot_use_another_restaurants_voucher(): void
    {
        $voucher = $this->voucher($this->b, 'PUNYAB', 5000);
        $this->get('/order/' . $this->table($this->a)->qr_token);
        $this->post('/cart/add', ['menu_id' => $this->menu($this->a)->id, 'quantity' => 1]);

        $this->post('/voucher/apply', ['voucher_code' => 'PUNYAB'])
            ->assertStatus(422)
            ->assertJson(['error' => 'Kode voucher tidak ditemukan.']);

        // Refused outright, rather than silently ordering without the discount.
        $this->post('/order', ['customer_name' => 'Budi', 'customer_phone' => '0800', 'voucher_code' => 'PUNYAB'])
            ->assertSessionHasErrors('voucher_code');

        $this->assertSame(0, Order::withoutGlobalScope(RestaurantScope::class)->count());
        $this->assertSame(0, (int) DB::table('vouchers')->where('id', $voucher->id)->value('used_count'));
    }

    public function test_a_shared_voucher_code_resolves_to_the_tables_restaurant(): void
    {
        $this->voucher($this->b, 'HEMAT', 9000);
        $this->voucher($this->a, 'HEMAT', 1000);
        $this->get('/order/' . $this->table($this->a)->qr_token);
        $this->post('/cart/add', ['menu_id' => $this->menu($this->a)->id, 'quantity' => 1]);

        $this->post('/voucher/apply', ['voucher_code' => 'HEMAT'])->assertJson(['discount_amount' => 1000]);
    }

    // ── Admin panel ──────────────────────────────────────────────────────────

    public function test_super_admin_is_rejected_from_the_panel(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_owner_without_a_restaurant_is_rejected_from_the_panel(): void
    {
        $user = User::factory()->create(['restaurant_id' => $this->a->id]);
        // The model refuses to save this, so write it straight to the table.
        DB::table('users')->where('id', $user->id)->update(['restaurant_id' => null]);

        $this->actingAs($user->fresh())->get('/admin/dashboard')->assertForbidden();
    }

    // ── Rate limiting ────────────────────────────────────────────────────────

    public function test_guessing_unknown_qr_tokens_is_still_throttled(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/order/' . Str::random(40))->assertNotFound();
        }

        $this->get('/order/' . Str::random(40))->assertTooManyRequests();
    }

    public function test_cart_limit_is_counted_per_restaurant_and_ip(): void
    {
        $key = function (Restaurant $restaurant) {
            $request = Request::create('/cart/add', 'POST', server: ['REMOTE_ADDR' => '10.0.0.1']);
            $request->setLaravelSession(app('session.store'));
            $request->session()->put('table.restaurant_id', $restaurant->id);

            return RateLimiter::limiter('cart')($request)->key;
        };

        $this->assertSame("{$this->a->id}|10.0.0.1", $key($this->a));
        $this->assertNotSame($key($this->a), $key($this->b));
    }

    // ── Files per restaurant ─────────────────────────────────────────────────

    public function test_menu_images_are_stored_in_the_restaurants_folder(): void
    {
        Storage::fake('public');
        $this->in($this->a, fn () => \App\Models\Category::create(['name' => 'x']));
        $this->actingAs(User::factory()->create(['restaurant_id' => $this->a->id]));
        $payload = ['name' => 'Foto', 'price' => 1, 'category' => 'x'];
        // A fake PNG header is enough for the "image" rule without needing GD.
        $image = fn () => UploadedFile::fake()->createWithContent('menu.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));

        $this->post('/admin/menus', $payload + ['image' => $image()])->assertSessionHasNoErrors();
        $menu = $this->in($this->a, fn () => Menu::where('name', 'Foto')->firstOrFail());
        $first = $menu->image_path;

        $this->assertStringStartsWith("restaurants/{$this->a->id}/menus/", $first);
        Storage::disk('public')->assertExists($first);

        $this->put("/admin/menus/{$menu->id}", $payload + ['image' => $image()])->assertSessionHasNoErrors();
        $second = $this->in($this->a, fn () => $menu->fresh()->image_path);

        $this->assertStringStartsWith("restaurants/{$this->a->id}/menus/", $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_qr_files_are_stored_in_the_restaurants_folder(): void
    {
        $storage = sys_get_temp_dir() . '/selera-test-' . Str::random(8);
        $this->app->useStoragePath($storage);

        try {
            $table = $this->table($this->b);
            $path = app(QrCodeService::class)->generate($table);

            $this->assertSame(
                storage_path("app/public/restaurants/{$this->b->id}/qrcodes/{$table->qr_token}.svg"),
                $path
            );
            $this->assertFileExists($path);
            $this->assertStringEndsWith(
                "storage/restaurants/{$this->b->id}/qrcodes/{$table->qr_token}.svg",
                $table->qr_code_url
            );
        } finally {
            File::deleteDirectory($storage);
        }
    }
}
