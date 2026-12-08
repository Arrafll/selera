<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\BrandingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Platform-level management. No tenant is active here, so any query on
 * tenant-owned data has to drop RestaurantScope explicitly (see
 * Restaurant::scopeWithActivity()). Restaurants are never deleted from here:
 * their data is removed with cascadeOnDelete.
 */
class RestaurantController extends Controller
{
    private const STATUSES = ['active' => true, 'inactive' => false];

    public function __construct(private BrandingService $branding) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = array_key_exists($request->query('status'), self::STATUSES) ? $request->query('status') : 'all';

        $search = fn (Builder $query) => $query->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
            ->where('name', 'like', '%' . addcslashes($q, '%_\\') . '%')
            ->orWhere('slug', 'like', '%' . addcslashes($q, '%_\\') . '%')));

        $restaurants = $search(Restaurant::query())
            ->when($status !== 'all', fn ($query) => $query->where('is_active', self::STATUSES[$status]))
            ->withActivity()
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Restaurant $restaurant) => [
                ...$restaurant->only('id', 'name', 'slug', 'is_active', 'menus_count', 'tables_count'),
                'public_url' => $restaurant->publicUrl(),
                'last_order_at' => $restaurant->last_order_at?->toIso8601String(),
                'created_at' => $restaurant->created_at?->toIso8601String(),
            ]);

        return Inertia::render('SuperAdmin/Restaurants/Index', [
            'restaurants' => $restaurants,
            'filters' => ['q' => $q, 'status' => $status],
            'counts' => [
                'all' => $search(Restaurant::query())->count(),
                'active' => $search(Restaurant::query())->where('is_active', true)->count(),
                'inactive' => $search(Restaurant::query())->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('SuperAdmin/Restaurants/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules(),
            'tagline' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner_password' => ['required', 'string', 'min:8'],
        ]);

        // A restaurant without an owner (or the reverse) must never be left behind.
        $restaurant = DB::transaction(function () use ($data) {
            $restaurant = Restaurant::create(collect($data)->only('name', 'slug', 'tagline', 'address', 'phone')->all());

            User::create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => $data['owner_password'], // hashed by the model cast
                'role' => User::ROLE_OWNER,
                'restaurant_id' => $restaurant->id,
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
            'tab' => in_array($request->query('tab'), ['info', 'owner', 'status', 'branding'], true) ? $request->query('tab') : 'info',
        ]);
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules($restaurant),
            'tagline' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'opening_hours' => ['nullable', 'array', 'max:14'],
            'opening_hours.*.day' => ['required', 'string', 'max:50', 'distinct'],
            'opening_hours.*.hours' => ['required', 'string', 'max:50'],
            'logo' => $this->branding->logoRules(),
        ]);

        // An empty list is not sent at all by multipart forms, so absent means cleared.
        $data['opening_hours'] = collect($data['opening_hours'] ?? [])->pluck('hours', 'day')->all() ?: null;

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

    private function slugRules(?Restaurant $ignore = null): array
    {
        return [
            'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
            Rule::unique('restaurants', 'slug')->ignore($ignore),
        ];
    }
}
