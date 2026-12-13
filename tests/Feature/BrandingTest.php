<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\Branding;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private Restaurant $a;

    private Restaurant $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->a = Restaurant::factory()->create([
            'name' => 'Resto A', 'slug' => 'resto-a', 'primary_color' => '#1d4ed8',
            'logo_path' => 'images/a.png', 'favicon_path' => 'images/a.ico',
        ]);
        $this->b = Restaurant::factory()->create([
            'name' => 'Resto B', 'slug' => 'resto-b', 'primary_color' => '#15803d', 'meta_title' => 'B Enak Sekali',
        ]);
    }

    private function table(Restaurant $restaurant): RestaurantTable
    {
        return app(CurrentRestaurant::class)->run($restaurant, fn () => RestaurantTable::factory()->create());
    }

    private function owner(Restaurant $restaurant): User
    {
        return User::factory()->create(['restaurant_id' => $restaurant->id]);
    }

    private function png(string $name = 'logo.png', int $padding = 0): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG) . str_repeat("\0", $padding));
    }

    // ── Shared props and server-rendered styles ──────────────────────────────

    public function test_qr_scan_shares_the_branding_of_that_restaurant(): void
    {
        $this->get('/order/' . $this->table($this->a)->qr_token)->assertInertia(fn ($page) => $page
            ->where('restaurant.branding.name', 'Resto A')
            ->where('restaurant.branding.primary_color', '#1d4ed8')
            ->where('restaurant.branding.colors.700', '#1d4ed8')
            ->where('restaurant.branding.logo_url', asset('images/a.png'))
            ->where('restaurant.branding.favicon_url', asset('images/a.ico'))
            ->where('siteName', 'Resto A'));

        $this->get('/order/' . $this->table($this->b)->qr_token)->assertInertia(fn ($page) => $page
            ->where('restaurant.branding.name', 'Resto B')
            ->where('restaurant.branding.colors.700', '#15803d')
            ->where('restaurant.branding.logo_url', null)
            ->where('restaurant.branding.favicon_url', asset(Branding::DEFAULT_FAVICON))
            ->where('siteName', 'B Enak Sekali'));
    }

    public function test_favicon_falls_back_to_the_logo_then_the_selera_icon(): void
    {
        $this->b->update(['logo_path' => 'images/b.png']);

        $this->get('/r/resto-b')
            ->assertSee('<link rel="icon" href="' . asset('images/b.png') . '" />', false)
            ->assertInertia(fn ($page) => $page->where('restaurant.branding.favicon_url', asset('images/b.png')));

        $this->b->update(['logo_path' => null]);

        $this->get('/r/resto-b')->assertSee('<link rel="icon" href="' . asset(Branding::DEFAULT_FAVICON) . '" />', false);
    }

    public function test_colours_title_and_favicon_are_in_the_server_html(): void
    {
        $this->get('/r/resto-a')
            ->assertSee('--brand-700:#1d4ed8;', false)
            ->assertSee('<title data-inertia="">Resto A</title>', false)
            ->assertSee('<link rel="icon" href="' . asset('images/a.ico') . '" />', false)
            ->assertDontSee(Branding::DEFAULT_COLOR, false);

        $this->get('/r/resto-b')->assertSee('--brand-700:#15803d;', false);
    }

    public function test_admin_pages_use_the_platform_name(): void
    {
        $this->get('/admin')->assertInertia(fn ($page) => $page
            ->where('siteName', 'Selera')
            ->where('restaurant.branding.primary_color', Branding::DEFAULT_COLOR));

        $this->actingAs($this->owner($this->b))->get('/admin/dashboard')->assertInertia(fn ($page) => $page
            ->where('siteName', 'Selera')
            // The panel still wears the owner's colours.
            ->where('restaurant.branding.colors.700', '#15803d'));

        $this->actingAs(User::factory()->superAdmin()->create())->get('/superadmin')->assertInertia(fn ($page) => $page
            ->where('siteName', 'Selera')
            ->where('restaurant.branding.name', null));
    }

    public function test_receipt_carries_the_restaurants_own_details(): void
    {
        $this->a->update(['address' => 'Jl. Anggrek', 'phone' => '0877']);
        $order = app(CurrentRestaurant::class)->run($this->a, fn () => Order::create([
            'customer_name' => 'x', 'customer_phone' => '0', 'total_price' => 1, 'status' => 'dipesan',
        ]));

        $this->actingAs($this->owner($this->a))->get("/admin/orders/{$order->id}/print")
            ->assertInertia(fn ($page) => $page
                ->where('store', ['name' => 'Resto A', 'address' => 'Jl. Anggrek', 'phone' => '0877'])
                ->where('restaurant.branding.logo_url', asset('images/a.png')));
    }

    // ── Palette and contrast ─────────────────────────────────────────────────

    public function test_palette_runs_from_light_to_dark_around_the_primary(): void
    {
        $palette = Branding::palette('#1d4ed8');

        $this->assertSame([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950], array_keys($palette));
        $this->assertSame('#1d4ed8', $palette[700]);

        // Contrast with white rises as the shade gets darker.
        $ratios = array_values(array_map(Branding::contrastWithWhite(...), $palette));
        $sorted = $ratios;
        sort($sorted);
        $this->assertSame($sorted, $ratios);
    }

    public function test_default_colour_is_the_selera_scale(): void
    {
        $palette = Branding::palette(Branding::DEFAULT_COLOR);

        // selera-600 and selera-500 from app.css.
        $this->assertSame('#bd0100', $palette[700]);
        $this->assertSame('#d63a38', $palette[500]);
        $this->assertSame(Branding::DEFAULT_COLOR, (new Restaurant)->primary_color);
        $this->assertGreaterThanOrEqual(4.5, Branding::contrastWithWhite(Branding::DEFAULT_COLOR));
    }

    public function test_unsafe_stored_value_never_reaches_the_stylesheet(): void
    {
        $this->a->update(['primary_color' => '}</style']);

        $this->get('/r/resto-a')->assertSee('--brand-700:' . Branding::DEFAULT_COLOR . ';', false)->assertDontSee('--brand-700:}', false);
    }

    public function test_low_contrast_and_invalid_colours_are_rejected(): void
    {
        $this->actingAs($this->owner($this->a));

        foreach (['#fbbf24', '#ffffff', 'red', '#12345', '#000000;}'] as $color) {
            $this->put('/admin/branding', ['primary_color' => $color])->assertSessionHasErrors('primary_color');
        }
        $this->assertSame('#1d4ed8', $this->a->fresh()->primary_color);

        // #767676 is the lightest grey that passes 4.5:1, #777777 just misses.
        $this->put('/admin/branding', ['primary_color' => '#777777'])->assertSessionHasErrors('primary_color');
        $this->put('/admin/branding', ['primary_color' => '#767676'])->assertSessionHasNoErrors();
    }

    // ── Saving ───────────────────────────────────────────────────────────────

    public function test_owner_can_change_only_their_own_branding(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner($this->a))
            ->put('/admin/branding', [
                'primary_color' => '#7E22CE',
                'meta_title' => 'Judul A',
                'logo' => $this->png(),
                'favicon' => $this->png('favicon.png'),
                'restaurant_id' => $this->b->id,
                'id' => $this->b->id,
            ])
            ->assertSessionHasNoErrors();

        $a = $this->a->fresh();
        $this->assertSame('#7e22ce', $a->primary_color);
        $this->assertSame('Judul A', $a->meta_title);
        foreach ([$a->logo_path, $a->favicon_path] as $path) {
            $this->assertStringStartsWith("storage/restaurants/{$a->id}/branding/", $path);
            Storage::disk('public')->assertExists(str_replace('storage/', '', $path));
        }
        $this->assertSame('#15803d', $this->b->fresh()->primary_color);
    }

    public function test_super_admin_can_change_any_restaurants_branding_and_old_uploads_are_removed(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->superAdmin()->create());
        $url = "/superadmin/restaurants/{$this->b->id}/branding";

        $this->put($url, ['primary_color' => '#be123c', 'logo' => $this->png()])->assertSessionHasNoErrors();
        $first = $this->b->fresh()->logo_path;

        // No new file: the logo stays. An empty title falls back to the name.
        $this->put($url, ['primary_color' => '#be123c', 'meta_title' => ''])->assertSessionHasNoErrors();
        $this->assertSame($first, $this->b->fresh()->logo_path);
        $this->assertSame('Resto B', Branding::title($this->b->fresh()));

        $this->put($url, ['primary_color' => '#be123c', 'logo' => $this->png()])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing(str_replace('storage/', '', $first));
    }

    public function test_uploads_must_be_images_of_at_most_1mb(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner($this->a));
        $colour = ['primary_color' => '#1d4ed8'];
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $this->put('/admin/branding', $colour + ['logo' => $this->png(padding: 1024 * 1024)])->assertSessionHasErrors('logo');
        $this->put('/admin/branding', $colour + ['favicon' => $this->png('f.png', 1024 * 1024)])->assertSessionHasErrors('favicon');
        $this->put('/admin/branding', $colour + ['logo' => $svg])->assertSessionHasErrors('logo');
        $this->put('/admin/branding', $colour + ['favicon' => $svg])->assertSessionHasErrors('favicon');
        // A fake upload takes its type from the name, so use a real file to
        // check that the content is what gets inspected.
        $path = tempnam(sys_get_temp_dir(), 'brand');
        file_put_contents($path, 'bukan gambar');
        $this->put('/admin/branding', $colour + ['logo' => new UploadedFile($path, 'x.png', 'image/png', null, true)])
            ->assertSessionHasErrors('logo');
        @unlink($path);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** New markup must use brand-*, or it will not follow the restaurant's colour. */
    public function test_no_hard_coded_amber_is_left_in_the_frontend(): void
    {
        $offenders = collect(File::allFiles(resource_path('js')))
            ->filter(fn ($file) => preg_match('/amber|#d97706|#b45309|#92400e/i', $file->getContents()))
            ->map(fn ($file) => $file->getRelativePathname())
            ->values()->all();

        $this->assertSame([], $offenders);
    }
}
