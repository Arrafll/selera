<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->restaurant = Restaurant::factory()->create();
        $this->actingAs(User::factory()->create(['restaurant_id' => $this->restaurant->id]));

        $this->menu = app(CurrentRestaurant::class)->run($this->restaurant, fn () => Menu::create([
            'name' => 'Nasi Goreng', 'price' => 10000, 'category' => 'Makanan',
        ]));
    }

    private function order(string $status, float $total, string $when, ?Menu $menu = null, int $qty = 1, float $discount = 0): Order
    {
        return app(CurrentRestaurant::class)->run($this->restaurant, function () use ($status, $total, $when, $menu, $qty, $discount) {
            $order = Order::create([
                'customer_name' => 'Budi', 'customer_phone' => '0800',
                'total_price' => $total, 'discount_amount' => $discount, 'status' => $status,
            ]);
            $order->forceFill(['created_at' => $when, 'updated_at' => $when])->save();
            $order->items()->create(['menu_id' => $menu?->id, 'quantity' => $qty, 'price' => 10000]);

            return $order;
        });
    }

    private function query(string $start = '2026-12-01', string $end = '2026-12-31'): array
    {
        return ['start_date' => $start, 'end_date' => $end];
    }

    public function test_summary_counts_only_completed_orders_in_range(): void
    {
        $this->order('selesai', 20000, '2026-12-05 12:30:00', $this->menu, 2, 1000);
        $this->order('selesai', 10000, '2026-12-06 19:00:00', $this->menu);
        $this->order('dibatalkan', 99999, '2026-12-06 19:00:00', $this->menu);
        $this->order('selesai', 50000, '2026-11-15 12:00:00', $this->menu); // outside range

        $json = $this->getJson(route('admin.reports.summary', $this->query()))->assertOk()->json();

        $this->assertEquals(30000, $json['kpi']['revenue']);
        $this->assertSame(2, $json['kpi']['orders']);
        $this->assertEquals(15000, $json['kpi']['avg_order']);
        $this->assertEquals(1000, $json['kpi']['discount']);
        $this->assertSame('day', $json['trend']['granularity']);
        $this->assertCount(31, $json['trend']['points']);
    }

    public function test_summary_compares_with_previous_period(): void
    {
        $this->order('selesai', 20000, '2026-12-10 10:00:00', $this->menu);
        $this->order('selesai', 10000, '2026-11-20 10:00:00', $this->menu); // previous 31 days

        $json = $this->getJson(route('admin.reports.summary', $this->query()))->json();

        $this->assertEquals(100.0, $json['kpi']['change']['revenue']);
    }

    public function test_long_periods_are_grouped_by_month(): void
    {
        $json = $this->getJson(route('admin.reports.summary', $this->query('2026-01-01', '2026-12-31')))->json();

        $this->assertSame('month', $json['trend']['granularity']);
        $this->assertCount(12, $json['trend']['points']);
    }

    public function test_deleted_menu_does_not_break_report(): void
    {
        $this->order('selesai', 10000, '2026-12-05 12:00:00', null);

        $this->getJson(route('admin.reports.summary', $this->query()))->assertOk();
        $this->getJson(route('admin.reports.data', $this->query()))->assertOk()
            ->assertJsonPath('orders.0.items', 'Menu dihapus x1');
    }

    public function test_transactions_are_paginated_and_searchable(): void
    {
        foreach (range(1, 12) as $i) {
            $this->order('selesai', 10000, "2026-12-{$i} 10:00:00", $this->menu);
        }

        $page = $this->getJson(route('admin.reports.transactions', $this->query()))->assertOk()->json();
        $this->assertSame(12, $page['total']);
        $this->assertCount(10, $page['data']);
        $this->assertSame(2, $page['last_page']);

        $this->getJson(route('admin.reports.transactions', $this->query() + ['search' => 'tidak-ada']))
            ->assertJsonPath('total', 0);
    }

    public function test_date_range_is_validated(): void
    {
        foreach (['summary', 'transactions', 'data'] as $endpoint) {
            $this->getJson(route("admin.reports.{$endpoint}", ['start_date' => '2026-12-31', 'end_date' => '2026-12-01']))
                ->assertStatus(422);
        }
    }
}
