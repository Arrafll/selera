<?php

namespace App\Providers;

use App\Contracts\ChatModel;
use App\Http\Middleware\ResolveRestaurant;
use App\Models\Category;
use App\Models\ChatLog;
use App\Models\Menu;
use App\Models\Restaurant;
use App\Observers\ChatbotPromptObserver;
use App\Services\ChatModels\OpenAIChatModel;
use App\Support\CurrentRestaurant;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use OpenAI;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\QrCodeService::class);
        $this->app->singleton(\App\Support\CurrentRestaurant::class);

        // Chatbot model adapter, chosen by services.chatbot.provider.
        // Built lazily: nothing contacts a provider until the chatbot is used.
        $this->app->bind(ChatModel::class, function () {
            $provider = config('services.chatbot.provider');

            return match ($provider) {
                'openai' => new OpenAIChatModel(
                    OpenAI::factory()
                        ->withApiKey((string) config('services.openai.key'))
                        ->withHttpClient(new GuzzleClient(['timeout' => 15.0]))
                        ->make(),
                    (string) config('services.chatbot.model'),
                ),
                default => throw new \InvalidArgumentException("Unsupported chatbot provider [{$provider}]."),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // A changed menu or category makes that restaurant's cached prompt stale.
        Menu::observe(ChatbotPromptObserver::class);
        Category::observe(ChatbotPromptObserver::class);

        // Rate limiter for QR entry: 30 scans/min per IP.
        // Prevents token brute-force enumeration while allowing normal usage
        // (a table with 4 guests scanning near-simultaneously stays well under).
        // Deliberately per IP only: a guessed token belongs to no restaurant.
        RateLimiter::for('qr-scan', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        // Stricter limiter for cart mutations to prevent cart-spam
        // Counted per restaurant, so customers of different restaurants behind one
        // shared IP (mobile carriers) do not use up each other's allowance.
        RateLimiter::for('cart', function (Request $request) {
            return Limit::perMinute(60)->by($request->session()->get('table.restaurant_id') . '|' . $request->ip());
        });

        // Chatbot: per table session (minute and day) and per restaurant (its
        // daily quota, shared by all its tables).
        // Throttling runs before ResolveRestaurant and table.session (it is
        // higher in the middleware priority list), so the restaurant is read
        // from the table session here, never from CurrentRestaurant.
        RateLimiter::for('chatbot', function (Request $request) {
            $restaurant = ResolveRestaurant::fromTableSession($request);
            $tableSession = $request->session()->get('table.session_id');

            // No valid table, or a closed restaurant: table.session refuses
            // the request right after.
            if (! $restaurant || ! $restaurant->is_active || ! $tableSession) {
                return Limit::perMinute(6)->by('chat-ip:' . $request->ip());
            }

            $limited = fn (Request $request, array $headers) => $this->chatbotLimited($request, $headers, $restaurant);

            return [
                Limit::perMinute(6)->by("chat-min:{$tableSession}")->response($limited),
                Limit::perDay(60)->by("chat-day:{$tableSession}")->response($limited),
                Limit::perDay($restaurant->chatbot_daily_quota)->by("chat-rest:{$restaurant->id}")->response($limited),
            ];
        });
    }

    /** 429 the chat widget can show a countdown for. */
    private function chatbotLimited(Request $request, array $headers, Restaurant $restaurant)
    {
        $retryAfter = (int) ($headers['Retry-After'] ?? 60);

        $this->logChatbotLimited($request, $retryAfter, $restaurant);

        return response()->json([
            'message' => 'Terlalu banyak pertanyaan. Silakan coba lagi sebentar lagi.',
            'retry_after' => $retryAfter,
        ], 429, $headers);
    }

    /**
     * Logs the first rejected message of a table session per limit window, so
     * a flood of rejected requests cannot flood chat_logs as well.
     */
    private function logChatbotLimited(Request $request, int $retryAfter, Restaurant $restaurant): void
    {
        $tableSession = $request->session()->get('table.session_id');

        if (! Cache::add("chat-limited-logged:{$tableSession}", true, max(1, $retryAfter))) {
            return;
        }

        $message = $request->input('message');

        app(CurrentRestaurant::class)->run($restaurant, fn () => ChatLog::create([
            'table_session_id' => $tableSession,
            'question' => is_string($message) ? Str::limit($message, 500, '') : '',
            'reply' => '',
            'menu_ids' => [],
            'status' => ChatLog::STATUS_LIMITED,
        ]));
    }
}
