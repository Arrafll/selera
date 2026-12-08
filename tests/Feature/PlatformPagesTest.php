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
            ->assertSee('<title data-inertia="">Selera</title>', false)
            ->assertSee('<meta name="description" content="Selera adalah platform pemesanan lewat QR', false)
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Landing')
                ->where('dashboardUrl', null));
    }

    public function test_only_configured_contact_details_are_shared(): void
    {
        config(['selera.contact_email' => null, 'selera.contact_whatsapp' => '']);
        $this->get('/')->assertInertia(fn ($page) => $page->where('contact', []));

        config(['selera.contact_email' => 'halo@selera.id', 'selera.contact_whatsapp' => '0812-3456-7890']);
        $this->get('/')->assertInertia(fn ($page) => $page->where('contact', [
            'email' => 'halo@selera.id',
            'whatsapp' => ['label' => '0812-3456-7890', 'url' => 'https://wa.me/6281234567890'],
        ]));

        config(['selera.contact_email' => '', 'selera.contact_whatsapp' => '+62 812 1111 2222']);
        $this->get('/')->assertInertia(fn ($page) => $page->where('contact', [
            'whatsapp' => ['label' => '+62 812 1111 2222', 'url' => 'https://wa.me/6281211112222'],
        ]));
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
