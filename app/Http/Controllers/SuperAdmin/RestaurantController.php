<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use App\Models\User;
use App\Services\BrandingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Platform-level management. No tenant is active here, so any query on
 * tenant-owned data has to drop RestaurantScope explicitly.
 */
class RestaurantController extends Controller
{
    public function __construct(private BrandingService $branding) {}

    public function index()
    {
        $restaurants = Restaurant::query()
            ->withCount(['orders' => fn ($query) => $query->withoutGlobalScope(RestaurantScope::class)])
            ->orderBy('name')
            ->paginate(10)
            ->through(fn (Restaurant $restaurant) => $restaurant->only('id', 'name', 'slug', 'is_active', 'orders_count'));

        return Inertia::render('SuperAdmin/Restaurants', ['restaurants' => $restaurants]);
    }

    public function create()
    {
        return Inertia::render('SuperAdmin/RestaurantCreate');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules(),
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner_password' => ['required', 'string', 'min:8'],
        ]);

        // A restaurant without an owner (or the reverse) must never be left behind.
        $restaurant = DB::transaction(function () use ($data) {
            $restaurant = Restaurant::create(['name' => $data['name'], 'slug' => $data['slug']]);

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
            ->route('superadmin.restaurants.edit', $restaurant)
            ->with('success', "Restoran \"{$restaurant->name}\" dan akun owner berhasil dibuat.");
    }

    public function edit(Restaurant $restaurant)
    {
        return Inertia::render('SuperAdmin/RestaurantEdit', [
            // Not called "restaurant": that name is the shared branding prop.
            'record' => [
                ...$restaurant->only('id', 'name', 'slug', 'tagline', 'address', 'phone', 'is_active'),
                'opening_hours' => collect($restaurant->opening_hours)
                    ->map(fn ($hours, $day) => ['day' => $day, 'hours' => $hours])
                    ->values(),
            ],
            'brandingSettings' => $this->branding->settings($restaurant),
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
        ]);

        // An empty list is not sent at all by multipart forms, so absent means cleared.
        $data['opening_hours'] = collect($data['opening_hours'] ?? [])->pluck('hours', 'day')->all() ?: null;

        $restaurant->update($data);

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
