<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Selera platform's own pages: the landing page at / and the login page. */
class PlatformPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_landing_page_is_public_and_carries_no_restaurant_data(): void
    {
        // A real restaurant exists, but / must not show it.
        Restaurant::factory()->create(['name' => 'Bakmi Jawa Mas Agus', 'slug' => 'bakmi-jawa-mas-agus']);

        $response = $this->get('/')->assertOk();

        $response->assertDontSee('Mas Agus')
            ->assertSee('<title data-inertia="">Selera – Sistem pemesanan untuk restoran</title>', false)
            ->assertSee('<meta name="description" content="Terima pesanan lewat QR di setiap meja, kelola menu, dan pantau penjualan restoranmu dari satu panel." />', false)
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Landing')
                ->where('dashboardUrl', null)
                ->missing('restaurants')
                ->missing('contact'));
    }

    public function test_landing_page_has_the_hero_title(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Platform/Landing'));

        // The page is rendered in the browser, so the hero text lives in the Vue file.
        $source = file_get_contents(resource_path('js/Pages/Platform/Landing.vue'));

        $this->assertStringContainsString('Pelanggan pesan dari meja, dapur langsung tahu.', $source);
        $this->assertStringNotContainsString('Mas Agus', $source);
    }

    public function test_without_a_contact_email_there_is_no_mailto_link(): void
    {
        foreach ([null, '', '   ', 'bukan-email'] as $email) {
            config(['selera.contact_email' => $email]);

            $response = $this->get('/')->assertOk();

            $this->assertStringNotContainsString('mailto:', $response->getContent());
            $response->assertInertia(fn ($page) => $page
                ->where('contactEmail', null)
                ->where('contactUrl', null));
        }
    }

    public function test_with_a_contact_email_the_mailto_link_is_shared(): void
    {
        config(['selera.contact_email' => 'halo@selera.id']);

        $response = $this->get('/')->assertOk();

        $this->assertStringContainsString('mailto:halo@selera.id', $response->getContent());
        $response->assertInertia(fn ($page) => $page
            ->where('contactEmail', 'halo@selera.id')
            ->where('contactUrl', 'mailto:halo@selera.id?subject=Tertarik%20pakai%20Selera'));
    }

    public function test_restaurant_page_is_unchanged_by_the_landing_page(): void
    {
        Restaurant::factory()->create(['name' => 'Bakmi Jawa Mas Agus', 'slug' => 'bakmi-jawa-mas-agus']);

        $this->get('/r/bakmi-jawa-mas-agus')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Landing')
            ->where('company.name', 'Bakmi Jawa Mas Agus')
            ->missing('contactEmail')
            ->missing('contactUrl'));
    }

    public function test_logged_in_users_get_the_dashboard_of_their_role(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/')->assertInertia(fn ($page) => $page->where('dashboardUrl', route('superadmin.dashboard')));

        $this->actingAs(User::factory()->create())
            ->get('/')->assertInertia(fn ($page) => $page->where('dashboardUrl', route('admin.dashboard')));
    }

    public function test_login_page_uses_the_platform_colours(): void
    {
        $this->get('/admin')->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Login'));

        // Classes live in the Vue file; the HTML is rendered in the browser.
        $source = file_get_contents(resource_path('js/Pages/Admin/Login.vue'));

        $this->assertStringNotContainsString('amber-', $source);
        $this->assertStringNotContainsString('orange-', $source);
        // brand-* is the restaurant's colour; the login page belongs to no restaurant.
        $this->assertStringNotContainsString('brand-', $source);
        $this->assertStringContainsString('bg-selera-600', $source);
        $this->assertStringContainsString('text-red-500', $source, 'errors stay red');
    }
}
