<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BrandingService;
use App\Services\ChatbotUsageService;
use App\Support\CurrentRestaurant;
use Inertia\Inertia;

/**
 * The owner's settings page: branding and the chat assistant of their own
 * restaurant. No id in the URL: it is always the active tenant. Each section
 * saves through its own controller (BrandingController, ChatbotSettingsController).
 */
class SettingsController extends Controller
{
    public function __construct(
        private BrandingService $branding,
        private CurrentRestaurant $current,
        private ChatbotUsageService $chatbotUsage,
    ) {}

    public function edit()
    {
        $restaurant = $this->current->get();

        return Inertia::render('Admin/Settings', [
            'brandingSettings' => $this->branding->settings($restaurant),
            'chatbotSettings' => [
                'enabled' => $restaurant->chatbot_enabled,
                'label' => $restaurant->chatbot_label,
                // Shown only; the platform sets it.
                'daily_quota' => $restaurant->chatbot_daily_quota,
                // Whether the platform offers the assistant at all right now.
                'available' => (bool) config('services.chatbot.global_enabled'),
                'usage' => $this->chatbotUsage->forOwner(),
                'usage_days' => ChatbotUsageService::DAYS,
            ],
        ]);
    }
}
