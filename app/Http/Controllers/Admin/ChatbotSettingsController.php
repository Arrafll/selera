<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CurrentRestaurant;
use Illuminate\Http\Request;

/**
 * The owner's chatbot switch and button label. No id in the URL: it is always
 * the active tenant. The daily quota is set by the platform, not here.
 */
class ChatbotSettingsController extends Controller
{
    public const DEFAULT_LABEL = 'Asisten';

    public function __construct(private CurrentRestaurant $current) {}

    public function update(Request $request)
    {
        $data = $request->validate([
            'chatbot_enabled' => ['required', 'boolean'],
            'chatbot_label' => ['nullable', 'string', 'max:30'],
        ]);

        $this->current->get()->update([
            'chatbot_enabled' => $data['chatbot_enabled'],
            'chatbot_label' => trim((string) ($data['chatbot_label'] ?? '')) ?: self::DEFAULT_LABEL,
        ]);

        return back()->with('success', 'Pengaturan asisten berhasil diperbarui.');
    }
}
