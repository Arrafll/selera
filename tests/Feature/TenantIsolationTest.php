<?php

namespace Tests\Feature;

use App\Exceptions\TenantNotSetException;
use App\Models\AssessmentCriterion;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuReview;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\Scopes\RestaurantScope;
use App\Models\User;
use App\Models\Voucher;
use App\Services\MenuRecommendationService;
use App\Support\CurrentRestaurant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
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
    }

    private function tenant(): CurrentRestaurant
    {
        return app(CurrentRestaurant::class);
    }

    /** One row of every tenant-owned model for the given restaurant. */
    private function seedData(Restaurant $restaurant): array
    {
        return $this->tenant()->run($restaurant, function () {
            $category = Category::create(['name' => 'minuman']);
            $menu = Menu::create(['name' => 'Es Teh', 'price' => 5000, 'category' => 'minuman']);
            $table = RestaurantTable::create(['name' => 'Meja 1']);
            $order = Order::create([
                'table_id' => $table->id,
                'customer_name' => 'Pelanggan',
                'customer_phone' => '0800',
                'total_price' => 5000,
                'status' => 'selesai',
            ]);
            $order->items()->create(['menu_id' => $menu->id, 'quantity' => 1, 'price' => 5000]);

            return [
                Category::class => $category,
                Menu::class => $menu,
                RestaurantTable::class => $table,
                Order::class => $order,
                Voucher::class => Voucher::create(['code' => 'HEMAT', 'discount_value' => 10]),
                CartItem::class => CartItem::create(['session_id' => 's', 'menu_id' => $menu->id, 'quantity' => 1]),
                AssessmentCriterion::class => AssessmentCriterion::create(['name' => 'Rasa', 'slug' => 'rasa', 'scale_labels' => []]),
                MenuReview::class => MenuReview::create(['order_id' => $order->id, 'menu_id' => $menu->id]),
            ];
        });
    }

    public static function tenantModels(): array
    {
        return collect([
            Category::class, Menu::class, RestaurantTable::class, Order::class,
            Voucher::class, CartItem::class, AssessmentCriterion::class, MenuReview::class,
        ])->mapWithKeys(fn ($model) => [class_basename($model) => [$model]])->all();
    }

    #[DataProvider('tenantModels')]
    public function test_data_of_restaurant_a_is_invisible_to_restaurant_b(string $model): void
    {
        $row = $this->seedData($this->a)[$model];
        $this->assertSame($this->a->id, $row->restaurant_id);

        $this->tenant()->set($this->b);

        $this->assertNull($model::find($row->id));
        $this->assertSame(0, $model::count());
    }

    #[DataProvider('tenantModels')]
    public function test_querying_without_tenant_throws(string $model): void
    {
        $this->expectException(TenantNotSetException::class);

        $model::count();
    }

    public function test_create_without_tenant_fails(): void
    {
        try {
            Category::create(['name' => 'tanpa tenant']);
            $this->fail('Create without a tenant must throw.');
        } catch (TenantNotSetException) {
            $this->assertDatabaseCount('categories', 0);
        }
    }

    public function test_cannot_create_for_another_restaurant_than_the_active_one(): void
    {
        $this->tenant()->set($this->a);

        $this->expectException(\LogicException::class);

        (new Category(['name' => 'x']))->forceFill(['restaurant_id' => $this->b->id])->save();
    }

    public function test_scope_can_be_removed_explicitly(): void
    {
        $this->seedData($this->a);
        $this->seedData($this->b); // same names, codes and slugs are allowed per restaurant

        $this->assertSame(2, Category::withoutGlobalScope(RestaurantScope::class)->count());
    }

    public function test_popularity_ignores_other_restaurants_orders(): void
    {
        $this->seedData($this->a);
        $menuB = $this->seedData($this->b)[Menu::class];

        $this->tenant()->set($this->b);
        $scores = app(MenuRecommendationService::class)->getPopularityScores();

        $this->assertSame([$menuB->id], $scores->keys()->all());
        $this->assertSame(1, $scores[$menuB->id]['order_count']);
    }

    public function test_owner_cannot_reach_another_restaurants_record_by_url(): void
    {
        $category = $this->seedData($this->a)[Category::class];
        $owner = User::factory()->create(['restaurant_id' => $this->b->id]);

        $this->actingAs($owner)
            ->delete("/admin/categories/{$category->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_owner_may_reuse_a_name_taken_by_another_restaurant(): void
    {
        $this->seedData($this->a);
        $owner = User::factory()->create(['restaurant_id' => $this->b->id]);

        $this->actingAs($owner)
            ->post('/admin/categories', ['name' => 'minuman'])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)
            ->post('/admin/categories', ['name' => 'minuman'])
            ->assertSessionHasErrors('name');
    }

    public function test_scanning_another_restaurants_table_switches_tenant_and_drops_old_cart(): void
    {
        $dataA = $this->seedData($this->a);
        $dataB = $this->seedData($this->b);

        $this->get('/order/' . $dataA[RestaurantTable::class]->qr_token)->assertOk();
        $this->tenant()->run($this->a, fn () => CartItem::create([
            'session_id' => session('table.session_id'),
            'menu_id' => $dataA[Menu::class]->id,
            'quantity' => 1,
        ]));
        $oldSessionId = session('table.session_id');

        $this->get('/order/' . $dataB[RestaurantTable::class]->qr_token)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('menus', 1)->where('menus.0.id', $dataB[Menu::class]->id));

        $this->assertDatabaseMissing('cart_items', ['session_id' => $oldSessionId]);

        // A menu from restaurant A cannot be put in restaurant B's cart.
        $this->post('/cart/add', ['menu_id' => $dataA[Menu::class]->id, 'quantity' => 1])
            ->assertSessionHasErrors('menu_id');
    }

    public function test_owner_can_open_every_admin_page(): void
    {
        $data = $this->seedData($this->a);
        $this->actingAs(User::factory()->create(['restaurant_id' => $this->a->id]));

        $pages = [
            'dashboard', 'orders', 'categories', 'menus', 'vouchers', 'criteria', 'menu-scores',
            'recommendations', 'review-submissions', 'reports', 'tables',
            'reports/data?start_date=2000-01-01&end_date=2100-01-01',
            "orders/{$data[Order::class]->id}/print",
        ];

        foreach ($pages as $page) {
            $this->get("/admin/{$page}")->assertOk();
        }
    }

    public function test_customer_checkout_and_review_stay_in_the_tables_restaurant(): void
    {
        $data = $this->seedData($this->a);

        $this->get('/order/' . $data[RestaurantTable::class]->qr_token)->assertOk();
        $this->post('/cart/add', ['menu_id' => $data[Menu::class]->id, 'quantity' => 2])->assertRedirect();
        $this->post('/voucher/apply', ['voucher_code' => 'HEMAT'])->assertOk();
        $this->post('/order', ['customer_name' => 'Tamu', 'customer_phone' => '0811', 'voucher_code' => 'HEMAT'])
            ->assertSessionHasNoErrors();

        $order = Order::withoutGlobalScope(RestaurantScope::class)->where('customer_name', 'Tamu')->firstOrFail();
        $this->assertSame($this->a->id, $order->restaurant_id);

        $this->post("/orders/{$order->public_id}/review", ['answers' => [[
            'menu_id' => $data[Menu::class]->id,
            'criterion_id' => $data[AssessmentCriterion::class]->id,
            'score' => 5,
        ]]])->assertRedirect();

        $this->assertDatabaseHas('menu_reviews', ['order_id' => $order->id, 'restaurant_id' => $this->a->id]);
    }

    public function test_owner_requires_a_restaurant(): void
    {
        $this->expectException(\LogicException::class);

        User::factory()->create(['restaurant_id' => null]);
    }

    public function test_super_admin_cannot_use_a_restaurant_panel(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_seeder_binds_data_to_the_right_restaurant(): void
    {
        Restaurant::query()->delete();
        $this->seed(DatabaseSeeder::class);

        $bakmi = Restaurant::where('slug', 'bakmi-jawa-mas-agus')->firstOrFail();
        $other = Restaurant::where('slug', 'warung-uji-isolasi')->firstOrFail();

        $this->assertSame(3, $this->tenant()->run($bakmi, fn () => Category::count()));
        $this->assertSame(6, $this->tenant()->run($bakmi, fn () => AssessmentCriterion::count()));
        $this->assertSame(1, $this->tenant()->run($other, fn () => Menu::count()));
        $this->assertDatabaseHas('users', ['role' => 'super_admin', 'restaurant_id' => null]);
        $this->assertDatabaseHas('users', ['role' => 'owner', 'restaurant_id' => $bakmi->id]);

        $this->get("/r/{$bakmi->slug}")->assertOk()->assertInertia(fn ($page) => $page->where('company.name', $bakmi->name));
    }
}
