<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationRouteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        app(CurrentRestaurant::class)->set(Restaurant::factory()->create());
    }

    public function test_customer_cannot_open_the_admin_ranking_page(): void
    {
        $this->get('/order/' . RestaurantTable::factory()->create()->qr_token)
            // Customers still get their shortlist on the order page itself.
            ->assertInertia(fn ($page) => $page->has('recommendations'));

        $this->get('/recommendation')->assertNotFound();
        $this->get('/admin/recommendations')->assertRedirect(route('admin.login'));
    }

    public function test_owner_can_still_open_the_ranking_page(): void
    {
        $owner = User::factory()->create(['restaurant_id' => app(CurrentRestaurant::class)->id()]);

        $this->actingAs($owner)
            ->get('/admin/recommendations')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Recommendations'));
    }
}
