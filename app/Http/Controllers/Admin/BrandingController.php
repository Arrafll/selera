<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BrandingService;
use App\Support\CurrentRestaurant;
use Illuminate\Http\Request;

/**
 * Saves the owner's own branding; the form lives on the settings page
 * (SettingsController). No id in the URL: it is always the active tenant.
 */
class BrandingController extends Controller
{
    public function __construct(
        private BrandingService $branding,
        private CurrentRestaurant $current,
    ) {}

    public function update(Request $request)
    {
        $this->branding->update($this->current->get(), $request->validate($this->branding->rules()));

        return back()->with('success', 'Branding berhasil diperbarui.');
    }
}
