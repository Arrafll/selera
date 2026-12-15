<?php

namespace Tests\Feature;

use App\Models\AssessmentCriterion;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuReview;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The owner of restaurant A against every admin route, with restaurant B's data. */
class AdminRouteIsolationTest extends TestCase
{
    use RefreshDatabase;

    /** Routes that take a record: name => [method, record key, payload]. */
    private const RECORD_ROUTES = [
        'admin.orders.update-status' => ['put', 'order', ['status' => 'dibatalkan']],
        'admin.orders.print' => ['get', 'order', []],
        'admin.categories.update' => ['put', 'category', ['name' => 'diubah']],
        'admin.categories.destroy' => ['delete', 'category', []],
        'admin.menus.update' => ['put', 'menu', ['name' => 'diubah', 'price' => 1]],
        'admin.menus.destroy' => ['delete', 'menu', []],
        'admin.vouchers.update' => ['put', 'voucher', ['discount_type' => 'fixed', 'discount_value' => 1]],
        'admin.vouchers.destroy' => ['delete', 'voucher', []],
        'admin.criteria.update' => ['put', 'criterion', ['name' => 'diubah']],
        'admin.criteria.destroy' => ['delete', 'criterion', []],
        'admin.tables.update' => ['put', 'table', ['name' => 'diubah']],
        'admin.tables.destroy' => ['delete', 'table', []],
        'admin.tables.regenerate-qr' => ['post', 'table', []],
        'admin.tables.download-qr' => ['get', 'table', []],
        'admin.tables.inline-svg' => ['get', 'table', []],
    ];

    /** Listing pages: name => whether restaurant A's own data shows up on it. */
    private const LIST_ROUTES = [
        'admin.dashboard' => true,
        'admin.orders.index' => true,
        'admin.categories.index' => true,
        'admin.menus.index' => true,
        'admin.vouchers.index' => true,
        'admin.criteria.index' => true,
        'admin.menu-scores.index' => true,
        'admin.recommendations.index' => true,
        'admin.review-submissions.index' => true,
        'admin.tables.index' => true,
        'admin.reports.index' => false, // empty shell; its data comes from the JSON endpoints
        'admin.reports.data' => true,
        'admin.reports.summary' => false, // aggregates only, no names; totals asserted below
        'admin.reports.transactions' => true,
    ];

    private const STORE_ROUTES = [
        'admin.categories.store',
        'admin.menus.store',
        'admin.vouchers.store',
        'admin.criteria.store',
        'admin.tables.store',
    ];

    /** Settings of the active restaurant itself; see BrandingTest and ChatbotSettingsTest. */
    private const OWN_SETTINGS_ROUTES = [
        'admin.settings.edit', 'admin.branding.update', 'admin.chatbot.update', 'admin.branding.legacy',
    ];

    private const AUTH_ROUTES = ['admin.login', 'admin.login.post', 'admin.logout'];

    private const TABLES = [
        'orders', 'categories', 'menus', 'vouchers', 'assessment_criteria', 'restaurant_tables',
    ];

    private Restaurant $a;

    private Restaurant $b;

    private array $mine;

    private array $theirs;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // QR files go to a throwaway directory, not the real storage.
        $this->storage = sys_get_temp_dir() . '/selera-test-' . Str::random(8);
        $this->app->useStoragePath($this->storage);

        $this->a = Restaurant::factory()->create();
        $this->b = Restaurant::factory()->create();
        $this->mine = $this->seedData($this->a, 'MILIK-A');
        $this->theirs = $this->seedData($this->b, 'RAHASIA-B');

        $this->actingAs(User::factory()->create(['restaurant_id' => $this->a->id]));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function seedData(Restaurant $restaurant, string $mark): array
    {
        return app(CurrentRestaurant::class)->run($restaurant, function () use ($mark) {
            $category = Category::create(['name' => "{$mark}-KATEGORI"]);
            $menu = Menu::create(['name' => "{$mark}-MENU", 'price' => 5000, 'category' => $category->name]);
            $table = RestaurantTable::create(['name' => "{$mark}-MEJA"]);
            $order = Order::create([
                'table_id' => $table->id,
                'customer_name' => "{$mark}-PELANGGAN",
                'customer_phone' => '0800',
                'total_price' => 5000,
                'status' => 'selesai',
            ]);
            $order->items()->create(['menu_id' => $menu->id, 'quantity' => 1, 'price' => 5000]);
            $voucher = Voucher::create(['code' => "{$mark}-VOUCHER", 'discount_value' => 10]);
            $criterion = AssessmentCriterion::create([
                'name' => "{$mark}-KRITERIA",
                'slug' => Str::slug("{$mark}-kriteria"),
                'weight' => 100,
                'scale_labels' => ['1', '2', '3', '4', '5'],
            ]);
            MenuReview::create(['order_id' => $order->id, 'menu_id' => $menu->id])
                ->scores()->create(['assessment_criterion_id' => $criterion->id, 'score' => 4]);

            return compact('category', 'menu', 'table', 'order', 'voucher', 'criterion');
        });
    }

    private function databaseSnapshot(): array
    {
        return collect(self::TABLES)
            ->mapWithKeys(fn ($table) => [
                $table => DB::table($table)->where('restaurant_id', $this->b->id)->orderBy('id')->get()->toJson(),
            ])
            ->all();
    }

    private function callRoute(string $name, array $records)
    {
        [$method, $key, $payload] = self::RECORD_ROUTES[$name];
        $url = route($name, $records[$key]->getKey());

        return $method === 'get' ? $this->get($url) : $this->{$method}($url, $payload);
    }

    public function test_every_admin_route_is_covered_here(): void
    {
        $registered = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->getName())
            ->filter(fn ($name) => str_starts_with((string) $name, 'admin.'))
            ->sort()->values()->all();

        $covered = collect([
            ...array_keys(self::RECORD_ROUTES),
            ...array_keys(self::LIST_ROUTES),
            ...self::STORE_ROUTES,
            ...self::AUTH_ROUTES,
            ...self::OWN_SETTINGS_ROUTES,
        ])->sort()->values()->all();

        $this->assertSame($covered, $registered, 'A new admin route needs an isolation test.');
    }

    public function test_records_of_another_restaurant_are_404_and_untouched(): void
    {
        $before = $this->databaseSnapshot();

        foreach (array_keys(self::RECORD_ROUTES) as $name) {
            $this->assertSame(404, $this->callRoute($name, $this->theirs)->getStatusCode(), $name);
        }

        $this->assertSame($before, $this->databaseSnapshot());
    }

    /** Control for the test above: the same routes do find the owner's records. */
    public function test_the_same_routes_work_on_own_records(): void
    {
        foreach (array_keys(self::RECORD_ROUTES) as $name) {
            // Fresh records each time, since some routes delete them.
            $records = $this->seedData($this->a, 'MILIK-A-' . Str::upper(Str::random(6)));

            $this->assertContains($this->callRoute($name, $records)->getStatusCode(), [200, 302], $name);
        }
    }

    public function test_listing_pages_and_report_never_contain_another_restaurants_data(): void
    {
        foreach (self::LIST_ROUTES as $name => $showsOwnData) {
            $query = str_starts_with($name, 'admin.reports.') && $name !== 'admin.reports.index'
                ? ['start_date' => '2000-01-01', 'end_date' => '2100-01-01']
                : [];

            $response = $this->get(route($name, $query))->assertOk();

            $this->assertStringNotContainsString('RAHASIA-B', $response->getContent(), $name);
            $this->assertStringNotContainsStringIgnoringCase('rahasia-b', $response->getContent(), $name);

            if ($showsOwnData) {
                $this->assertStringContainsString('MILIK-A', $response->getContent(), $name);
            }
        }
    }

    public function test_report_totals_and_dashboard_counts_are_per_restaurant(): void
    {
        $this->get(route('admin.reports.data', ['start_date' => '2000-01-01', 'end_date' => '2100-01-01']))
            ->assertJson(['total_orders' => 1, 'total_revenue' => 5000]);

        $this->get(route('admin.reports.summary', ['start_date' => '2000-01-01', 'end_date' => '2100-01-01']))
            ->assertJsonPath('kpi.orders', 1)
            ->assertJsonPath('kpi.revenue', 5000);

        $this->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page
            ->where('stats.orders_today', 1)
            ->where('stats.active_menus', 1)
            ->where('stats.active_vouchers', 1));
    }

    public function test_new_records_always_belong_to_the_owners_restaurant(): void
    {
        $forged = ['restaurant_id' => $this->b->id];

        $payloads = [
            'admin.categories.store' => ['categories', 'name', ['name' => 'baru']],
            'admin.menus.store' => ['menus', 'name', ['name' => 'baru', 'price' => 1, 'category' => $this->mine['category']->name]],
            'admin.vouchers.store' => ['vouchers', 'code', ['code' => 'BARU', 'discount_type' => 'fixed', 'discount_value' => 1]],
            'admin.criteria.store' => ['assessment_criteria', 'name', [
                'name' => 'baru', 'direction' => 'benefit', 'weight' => 10, 'scale_labels' => ['1', '2', '3', '4', '5'],
            ]],
            'admin.tables.store' => ['restaurant_tables', 'name', ['name' => 'baru']],
        ];
        $this->assertSame(self::STORE_ROUTES, array_keys($payloads));

        foreach ($payloads as $name => [$table, $column, $payload]) {
            $this->post(route($name), $payload + $forged)->assertSessionHasNoErrors();

            $row = DB::table($table)->where($column, $payload[$column])->first();
            $this->assertSame($this->a->id, (int) $row?->restaurant_id, $name);
        }
    }

    public function test_menu_cannot_use_another_restaurants_category(): void
    {
        $payload = ['name' => 'baru', 'price' => 1, 'category' => $this->theirs['category']->name];

        $this->post(route('admin.menus.store'), $payload)->assertSessionHasErrors('category');
        $this->put(route('admin.menus.update', $this->mine['menu']), $payload)->assertSessionHasErrors('category');
    }

    public function test_names_and_codes_are_unique_per_restaurant_only(): void
    {
        $voucher = ['discount_type' => 'fixed', 'discount_value' => 1];

        $this->post(route('admin.vouchers.store'), $voucher + ['code' => $this->theirs['voucher']->code])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.vouchers.store'), $voucher + ['code' => $this->mine['voucher']->code])
            ->assertSessionHasErrors('code');
    }
}
