<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Pages of the Selera platform itself, not of a restaurant. */
class PlatformController extends Controller
{
    public const TITLE = 'Selera – Sistem pemesanan untuk restoran';

    public const DESCRIPTION = 'Terima pesanan lewat QR di setiap meja, kelola menu, dan pantau penjualan restoranmu dari satu panel.';

    public const MAIL_SUBJECT = 'Tertarik pakai Selera';

    /** Only platform data: never a restaurant's or a customer's. */
    public function landing(Request $request)
    {
        $email = $this->contactEmail();

        return Inertia::render('Platform/Landing', [
            'contactEmail' => $email,
            // Null when no email is set, so the page never gets an empty mailto link.
            'contactUrl' => $email ? 'mailto:' . $email . '?subject=' . rawurlencode(self::MAIL_SUBJECT) : null,
            'dashboardUrl' => $this->dashboardUrl($request->user()),
            // The page has no own title; app.js then shows siteName alone,
            // and app.blade.php prints the same in the server HTML.
            'siteName' => self::TITLE,
            // Printed in the server HTML by app.blade.php.
            'metaDescription' => self::DESCRIPTION,
        ]);
    }

    /** The configured address, or null when it is empty or not an email address. */
    private function contactEmail(): ?string
    {
        $email = trim((string) config('selera.contact_email'));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function dashboardUrl(?User $user): ?string
    {
        return match (true) {
            $user?->isSuperAdmin() => route('superadmin.dashboard'),
            $user?->isOwner() => route('admin.dashboard'),
            default => null,
        };
    }
}
