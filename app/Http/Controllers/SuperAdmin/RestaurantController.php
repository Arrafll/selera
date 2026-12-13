<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use App\Models\User;
use App\Services\BrandingService;
use App\Services\ChatbotUsageService;
use App\Support\Branding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Platform-level management. No tenant is active here, so any query on
 * tenant-owned data has to drop RestaurantScope explicitly. Restaurants are never deleted from here:
 * their data is removed with cascadeOnDelete.
 */
class RestaurantController extends Controller
{
    private const STATUSES = ['active' => true, 'inactive' => false];

    /** Sort key in the URL => column or withCount alias. */
    private const SORTS = ['name' => 'name', 'menus' => 'menus_count', 'tables' => 'tables_count', 'created_at' => 'created_at'];

    private const TABS = ['info', 'owner', 'branding', 'chatbot'];

    public function __construct(
        private BrandingService $branding,
        private ChatbotUsageService $chatbotUsage,
    ) {}

    /** Unknown or malformed query values fall back to the default. */
    public function index(Request $request)
    {
        $value = fn (string $key) => is_string($request->query($key)) ? $request->query($key) : '';
        $oneOf = fn (string $key, array $allowed, string $default) => in_array($value($key), $allowed, true) ? $value($key) : $default;

        $q = trim($value('q'));
        $status = $oneOf('status', ['all', ...array_keys(self::STATUSES)], 'all');
        $sort = $oneOf('sort', array_keys(self::SORTS), 'name');
        $dir = $oneOf('dir', ['asc', 'desc'], 'asc');

        $unscoped = fn ($relation) => $relation->withoutGlobalScope(RestaurantScope::class);
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $page = Restaurant::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', $like)
                ->orWhere('slug', 'like', $like)))
            ->when($status !== 'all', fn ($query) => $query->where('is_active', self::STATUSES[$status]))
            ->withCount(['menus' => $unscoped, 'tables' => $unscoped])
            ->orderBy(self::SORTS[$sort], $dir)
            // Keeps the order stable between pages.
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('SuperAdmin/Restaurants/Index', [
            // Picked by hand: the paginator's own array has a "total" key.
            'restaurants' => [
                'data' => $page->getCollection()->map(fn (Restaurant $restaurant) => [
                    ...$restaurant->only('id', 'name', 'slug', 'is_active', 'menus_count', 'tables_count'),
                    'public_url' => $restaurant->publicUrl(),
                    'created_at' => $restaurant->created_at?->toIso8601String(),
                ]),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'prev_page_url' => $page->previousPageUrl(),
                'next_page_url' => $page->nextPageUrl(),
            ],
            'filters' => ['q' => $q, 'status' => $status, 'sort' => $sort, 'dir' => $dir],
            'total_all' => Restaurant::count(),
            'total_filtered' => $page->total(),
        ]);
    }

    public function create()
    {
        return Inertia::render('SuperAdmin/Restaurants/Create', [
            'defaultColor' => Branding::DEFAULT_COLOR,
        ]);
    }

    /**
     * Only name, slug and the owner account are required; everything else
     * (hours, logo, branding) can be filled in now or later on the detail page.
     */
    public function store(Request $request)
    {
        $branding = $this->branding->rules();

        $data = $request->validate([
            ...$this->infoRules(),
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner_password' => ['required', 'string', 'min:8'],
            // Left empty, the restaurant keeps the platform default.
            'primary_color' => ['nullable', ...array_filter($branding['primary_color'], fn ($rule) => $rule !== 'required')],
            'meta_title' => $branding['meta_title'],
            'favicon' => $branding['favicon'],
        ]);

        // A restaurant without an owner (or the reverse) must never be left behind.
        $restaurant = DB::transaction(function () use ($data) {
            $restaurant = Restaurant::create([
                ...collect($data)->only('name', 'slug', 'tagline', 'address', 'phone')->all(),
                'opening_hours' => $this->openingHours($data),
            ]);

            User::create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => $data['owner_password'], // hashed by the model cast
                'role' => User::ROLE_OWNER,
                'restaurant_id' => $restaurant->id,
            ]);

            // Uploads are stored under the restaurant's id, so they come last.
            $this->branding->update($restaurant, [
                'primary_color' => $data['primary_color'] ?? Branding::DEFAULT_COLOR,
                ...collect($data)->only('meta_title', 'logo', 'favicon')->all(),
            ]);

            return $restaurant;
        });

        return redirect()
            ->route('superadmin.restaurants.show', $restaurant)
            ->with('success', "Restoran \"{$restaurant->name}\" dan akun owner berhasil dibuat.");
    }

    public function show(Request $request, Restaurant $restaurant)
    {
        $owner = $restaurant->owners()->oldest('id')->first(['id', 'name', 'email']);

        return Inertia::render('SuperAdmin/Restaurants/Show', [
            // Not called "restaurant": that name is the shared branding prop.
            'record' => [
                ...$restaurant->only('id', 'name', 'slug', 'tagline', 'address', 'phone', 'is_active'),
                'opening_hours' => collect($restaurant->opening_hours)
                    ->map(fn ($hours, $day) => ['day' => $day, 'hours' => $hours])
                    ->values(),
                'logo_url' => $restaurant->logo_path ? asset($restaurant->logo_path) : null,
                'public_url' => $restaurant->publicUrl(),
            ],
            'owner' => $owner?->only('id', 'name', 'email'),
            'brandingSettings' => $this->branding->settings($restaurant),
            // Totals only: customers' questions are never shown here.
            'chatbot' => [
                'enabled' => $restaurant->chatbot_enabled,
                'label' => $restaurant->chatbot_label,
                'daily_quota' => $restaurant->chatbot_daily_quota,
                'usage' => $this->chatbotUsage->forPlatform($restaurant),
                'usage_days' => ChatbotUsageService::DAYS,
                'prices' => [
                    'input_per_million' => ChatbotUsageService::USD_PER_MILLION_INPUT,
                    'output_per_million' => ChatbotUsageService::USD_PER_MILLION_OUTPUT,
                ],
            ],
            'tab' => in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'info',
        ]);
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate($this->infoRules($restaurant));

        $data['opening_hours'] = $this->openingHours($data);

        $logo = $data['logo'] ?? null;
        unset($data['logo']);

        $restaurant->update($data);

        if ($logo) {
            $this->branding->replaceLogo($restaurant, $logo);
        }

        return back()->with('success', 'Info restoran berhasil diperbarui.');
    }

    public function updateBranding(Request $request, Restaurant $restaurant)
    {
        $this->branding->update($restaurant, $request->validate($this->branding->rules()));

        return back()->with('success', 'Branding berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Restaurant $restaurant)
    {
        // The wanted state is sent explicitly, so a double click cannot flip it back.
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $restaurant->update($data);

        $state = $restaurant->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Restoran \"{$restaurant->name}\" {$state}.");
    }

    public function updateChatbot(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'chatbot_daily_quota' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $restaurant->update($data);

        return back()->with('success', 'Kuota asisten berhasil diperbarui.');
    }

    /** Fields of the "Info" section, shared by the create form and the detail page. */
    private function infoRules(?Restaurant $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules($ignore),
            'tagline' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'opening_hours' => ['nullable', 'array', 'max:14'],
            'opening_hours.*.day' => ['required', 'string', 'max:50', 'distinct'],
            'opening_hours.*.hours' => ['required', 'string', 'max:50'],
            'logo' => $this->branding->logoRules(),
        ];
    }

    /** Rows of the form as day => hours. An empty list is not sent at all by multipart forms, so absent means none. */
    private function openingHours(array $data): ?array
    {
        return collect($data['opening_hours'] ?? [])->pluck('hours', 'day')->all() ?: null;
    }

    private function slugRules(?Restaurant $ignore = null): array
    {
        return [
            'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
            Rule::unique('restaurants', 'slug')->ignore($ignore),
        ];
    }
}
