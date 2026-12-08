<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BrandingService;
use App\Support\CurrentRestaurant;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** The owner's own branding. No id in the URL: it is always the active tenant. */
class BrandingController extends Controller
{
    public function __construct(
        private BrandingService $branding,
        private CurrentRestaurant $current,
    ) {}

    public function edit()
    {
        return Inertia::render('Admin/Branding', [
            'brandingSettings' => $this->branding->settings($this->current->get()),
        ]);
    }

    public function update(Request $request)
    {
        $this->branding->update($this->current->get(), $request->validate($this->branding->rules()));

        return back()->with('success', 'Branding berhasil diperbarui.');
    }
}
