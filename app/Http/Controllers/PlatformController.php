<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Pages of the Selera platform itself, not of a restaurant. */
class PlatformController extends Controller
{
    public const DESCRIPTION = 'Selera adalah platform pemesanan lewat QR untuk restoran: pelanggan scan QR di meja lalu memesan langsung dari ponsel.';

    public function landing(Request $request)
    {
        return Inertia::render('Platform/Landing', [
            'contact' => array_filter([
                'email' => config('selera.contact_email') ?: null,
                'whatsapp' => $this->whatsapp(config('selera.contact_whatsapp')),
            ]),
            'dashboardUrl' => $this->dashboardUrl($request->user()),
            // Printed in the server HTML by app.blade.php.
            'metaDescription' => self::DESCRIPTION,
        ]);
    }

    private function dashboardUrl(?User $user): ?string
    {
        return match (true) {
            $user?->isSuperAdmin() => route('superadmin.dashboard'),
            $user?->isOwner() => route('admin.dashboard'),
            default => null,
        };
    }

    /** The number as written plus a wa.me link (international format, digits only). */
    private function whatsapp(?string $number): ?array
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        if ($digits === '') {
            return null;
        }

        // A local 08xx number becomes 628xx.
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return ['label' => trim($number), 'url' => "https://wa.me/{$digits}"];
    }
}
