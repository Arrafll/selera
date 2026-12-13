<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminRestaurantListTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private Restaurant $alpha;

    private Restaurant $beta;

    private Restaurant $gamma;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->superAdmin = User::factory()->superAdmin()->create();

        $this->alpha = $this->restaurant('Alpha', 'kopi-satu', daysAgo: 3, menus: 1, tables: 3);
        $this->beta = $this->restaurant('Beta', 'beta', daysAgo: 1, menus: 3, tables: 2);
        $this->gamma = $this->restaurant('Gamma', 'gamma', daysAgo: 2, menus: 2, tables: 1, active: false);
    }

    private function restaurant(string $name, string $slug, int $daysAgo, int $menus, int $tables, bool $active = true): Restaurant
    {
        $restaurant = Restaurant::factory()->create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => $active,
            'created_at' => now()->subDays($daysAgo),
        ]);

        app(CurrentRestaurant::class)->run($restaurant, function () use ($menus, $tables) {
            foreach (range(1, $menus) as $i) {
                Menu::create(['name' => "Menu {$i}", 'price' => 1000, 'category' => 'x']);
            }
            RestaurantTable::factory()->count($tables)->create();
        });

        return $restaurant;
    }

    private function props(string $query = ''): array
    {
        return $this->actingAs($this->superAdmin)->get('/superadmin/restaurants' . $query)
            ->assertOk()->viewData('page')['props'];
    }

    private function names(string $query = ''): array
    {
        return array_column(collect($this->props($query)['restaurants']['data'])->all(), 'name');
    }

    public function test_owner_gets_403(): void
    {
        $owner = User::factory()->create(['restaurant_id' => $this->alpha->id]);

        $this->actingAs($owner)->get('/superadmin/restaurants')->assertForbidden();
    }

    public function test_status_filter(): void
    {
        $this->assertSame(['Alpha', 'Beta', 'Gamma'], $this->names());
        $this->assertSame(['Alpha', 'Beta'], $this->names('?status=active'));
        $this->assertSame(['Gamma'], $this->names('?status=inactive'));

        $props = $this->props('?status=inactive');
        $this->assertSame(3, $props['total_all']);
        $this->assertSame(1, $props['total_filtered']);
    }

    public function test_every_sort_works(): void
    {
        $expected = [
            'name' => ['Alpha', 'Beta', 'Gamma'],
            'menus' => ['Alpha', 'Gamma', 'Beta'],
            'tables' => ['Gamma', 'Beta', 'Alpha'],
            'created_at' => ['Alpha', 'Gamma', 'Beta'],
        ];

        foreach ($expected as $sort => $names) {
            $this->assertSame($names, $this->names("?sort={$sort}"), $sort);
            $this->assertSame(array_reverse($names), $this->names("?sort={$sort}&dir=desc"), "{$sort} desc");
        }
    }

    public function test_invalid_values_are_ignored(): void
    {
        foreach (['?sort=password&dir=sideways&status=deleted&page=abc', '?sort[]=name&dir[]=asc&status[]=all&q[]=x'] as $query) {
            $props = $this->props($query);

            $this->assertSame(['q' => '', 'status' => 'all', 'sort' => 'name', 'dir' => 'asc'], $props['filters']);
            $this->assertSame(3, $props['total_filtered']);
        }
    }

    public function test_search_matches_name_and_slug(): void
    {
        $this->assertSame(['Beta'], $this->names('?q=Bet'));
        $this->assertSame(['Alpha'], $this->names('?q=kopi'));
        $this->assertSame([], $this->names('?q=%25'), 'LIKE wildcards are literal');
    }

    public function test_pagination_links_keep_the_query_string(): void
    {
        Restaurant::factory()->count(20)->create();

        $next = $this->props('?status=active&sort=menus&dir=desc')['restaurants']['next_page_url'];

        foreach (['status=active', 'sort=menus', 'dir=desc', 'page=2'] as $part) {
            $this->assertStringContainsString($part, $next);
        }
    }

    public function test_counts_are_per_restaurant_whatever_tenant_is_active(): void
    {
        $rows = app(CurrentRestaurant::class)->run($this->beta, fn () => collect($this->props()['restaurants']['data']));

        $this->assertSame([1, 3, 2], $rows->pluck('menus_count')->all());
        $this->assertSame([3, 2, 1], $rows->pluck('tables_count')->all());
    }

    public function test_props_contain_no_customer_or_total_keys(): void
    {
        $props = $this->props();
        unset($props['ziggy']); // route list

        $json = json_encode($props);

        foreach (['customer_name', 'phone', 'total', 'last_order_at'] as $key) {
            $this->assertStringNotContainsString("\"{$key}\":", $json);
        }
    }
}
