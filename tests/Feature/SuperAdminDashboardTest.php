<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 20)->setTime(12, 0));
        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    private function restaurant(string $name, int $ageDays = 60, bool $setUp = true): Restaurant
    {
        $restaurant = Restaurant::factory()->create(['name' => $name, 'created_at' => now()->subDays($ageDays)]);
        $owner = User::factory()->create(['restaurant_id' => $restaurant->id]);

        if ($setUp) {
            $owner->forceFill(['last_login_at' => now()])->save();
            app(CurrentRestaurant::class)->run($restaurant, function () {
                Menu::create(['name' => 'Es', 'price' => 1000, 'category' => 'x']);
                RestaurantTable::factory()->create();
            });
        }

        return $restaurant;
    }

    private function orders(Restaurant $restaurant, int $count, int $daysAgo = 0, string $status = 'dipesan'): void
    {
        app(CurrentRestaurant::class)->run($restaurant, function () use ($count, $daysAgo, $status) {
            for ($i = 0; $i < $count; $i++) {
                Order::create(['customer_name' => 'Rahasia', 'customer_phone' => '0812', 'total_price' => 999, 'status' => $status])
                    ->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
            }
        });
    }

    private function props(string $url = '/superadmin'): array
    {
        return $this->actingAs($this->superAdmin)->get($url)->assertOk()->viewData('page')['props'];
    }

    public function test_owner_gets_403(): void
    {
        $restaurant = $this->restaurant('A');

        $this->actingAs($restaurant->owners()->first())->get('/superadmin')->assertForbidden();
    }

    public function test_counts_and_period_comparison_across_restaurants(): void
    {
        $a = $this->restaurant('A');
        $b = $this->restaurant('B');
        $this->restaurant('C')->update(['is_active' => false]);
        $this->orders($a, 3);
        $this->orders($a, 2, daysAgo: 6);  // oldest day of the period
        $this->orders($a, 4, daysAgo: 7);  // newest day of the previous one
        $this->orders($b, 1, daysAgo: 13);
        $this->orders($b, 5, daysAgo: 14); // outside both

        $props = $this->props();

        $this->assertSame([
            'restaurants' => 3, 'active' => 2, 'inactive' => 1,
            'used' => 1, 'used_prev' => 2, 'in_setup' => 0, 'stuck' => 0,
            'orders' => 5, 'orders_prev' => 5, 'orders_change_pct' => 0,
        ], $props['status']);
        $this->assertSame(['A', 'B'], array_column($props['activity'], 'name'));
        $this->assertSame([2, 0, 0, 0, 0, 0, 3], $props['activity'][0]['daily']);
        $this->assertSame(25, $props['activity'][0]['change_pct']);

        $month = $this->props('/superadmin?period=30');

        $this->assertSame(30, $month['period']);
        $this->assertSame(15, $month['status']['orders']);
        $this->assertNull($month['status']['orders_change_pct']);
    }

    public function test_cancelled_orders_are_not_counted(): void
    {
        $a = $this->restaurant('A');
        $this->restaurant('B');
        $this->orders($a, 3, status: 'dibatalkan');

        $props = $this->props();

        $this->assertSame(0, $props['status']['orders']);
        $this->assertSame(0, $props['status']['used']);
        $this->assertSame(0, $props['funnel']['stages'][4]['count']);
        $this->assertSame([], $props['activity']);
    }

    public function test_order_drop_needs_at_least_ten_previous_orders(): void
    {
        $dropped = $this->restaurant('Turun');
        $this->orders($dropped, 10, daysAgo: 8);
        $this->orders($dropped, 5);
        $small = $this->restaurant('Kecil');
        $this->orders($small, 9, daysAgo: 8);

        $attention = $this->props()['attention'];

        $this->assertSame(1, $attention['count']);
        $this->assertSame('Order −50%', $attention['items'][0]['label']);
        $this->assertSame('5 order minggu ini, minggu lalu 10.', $attention['items'][0]['detail']);
        $this->assertSame($dropped->id, $attention['items'][0]['id']);
    }

    public function test_restaurant_is_stuck_only_after_three_days(): void
    {
        $this->restaurant('Baru', ageDays: 3, setUp: false);
        $old = $this->restaurant('Lama', ageDays: 4, setUp: false);
        $old->owners()->first()->forceFill(['last_login_at' => now()])->save();

        $props = $this->props();

        $this->assertSame(2, $props['status']['in_setup']);
        $this->assertSame(1, $props['status']['stuck']);
        $this->assertSame(1, $props['attention']['count']);
        $this->assertSame('Macet 4 hari', $props['attention']['items'][0]['label']);
        $this->assertSame(
            'Menu dan meja masih kosong sejak dibuat. Belum ada order pertama.',
            $props['attention']['items'][0]['detail'],
        );
    }

    public function test_recently_deactivated_restaurant_is_listed_until_reactivated(): void
    {
        $restaurant = $this->restaurant('A');
        $this->orders($restaurant, 1);
        $restaurant->update(['is_active' => false]);
        $this->travel(2)->days();

        $this->assertSame('Dinonaktifkan 2 hari lalu.', $this->props()['attention']['items'][0]['detail']);

        $restaurant->update(['is_active' => true]);

        $this->assertNull($restaurant->refresh()->deactivated_at);
        $this->assertSame(0, $this->props()['attention']['count']);
    }

    public function test_funnel_and_median_days_to_first_order(): void
    {
        $this->orders($this->restaurant('A', ageDays: 10), 1, daysAgo: 8); // 2 days
        $this->orders($this->restaurant('B', ageDays: 10), 1, daysAgo: 6); // 4 days
        $this->restaurant('C', setUp: false);

        $funnel = $this->props()['funnel'];

        $this->assertSame([3, 2, 2, 2, 2], array_column($funnel['stages'], 'count'));
        $this->assertEquals(3, $funnel['median_days_to_first_order']);
    }

    public function test_successful_login_is_recorded(): void
    {
        $owner = $this->restaurant('A', setUp: false)->owners()->first();

        $this->post('/admin/login', ['email' => $owner->email, 'password' => 'salah']);
        $this->assertNull($owner->refresh()->last_login_at);

        $this->post('/admin/login', ['email' => $owner->email, 'password' => 'password']);
        $this->assertNotNull($owner->refresh()->last_login_at);
    }

    public function test_it_renders_with_an_empty_database(): void
    {
        $props = $this->props();

        $this->assertSame(0, $props['status']['restaurants']);
        $this->assertNull($props['funnel']['median_days_to_first_order']);
        $this->assertSame([], $props['activity']);
        $this->assertSame([], $props['attention']['items']);
    }

    public function test_props_contain_no_money_or_customer_keys(): void
    {
        $a = $this->restaurant('A');
        $this->orders($a, 2);
        $this->orders($this->restaurant('B', setUp: false), 1);

        $props = $this->props();
        unset($props['ziggy']); // route list

        $keys = [];
        array_walk_recursive($props, function ($value, $key) use (&$keys) {
            $keys[] = $key;
        });
        // array_walk_recursive skips keys that hold arrays.
        $json = json_encode($props);

        foreach (['total', 'grand_total', 'total_price', 'customer_name', 'phone', 'customer_phone'] as $forbidden) {
            $this->assertNotContains($forbidden, $keys);
            $this->assertStringNotContainsString("\"{$forbidden}\":", $json);
        }
    }

    public function test_query_count_does_not_grow_with_the_number_of_restaurants(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->props();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->orders($this->restaurant('A'), 1);
        $this->orders($this->restaurant('B'), 1);
        $two = $count();

        foreach (range(1, 6) as $i) {
            $this->orders($this->restaurant("R{$i}"), 2);
        }

        $this->assertSame($two, $count());
    }
}
