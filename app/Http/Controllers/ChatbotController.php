<?php

namespace App\Http\Controllers;

use App\Exceptions\ChatModelUnavailable;
use App\Models\ChatLog;
use App\Models\Menu;
use App\Services\ChatbotService;
use App\Support\CurrentRestaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer "Asisten" chat. Only reachable with a table session
 * (table.session), so the active restaurant is always the scanned table's.
 */
class ChatbotController extends Controller
{
    public const UNAVAILABLE_MESSAGE = 'Asisten sedang tidak tersedia. Silakan tanya pelayan.';

    /** Messages (questions and answers together) kept as context. */
    private const HISTORY_LIMIT = 8;

    public function __construct(private CurrentRestaurant $current) {}

    public function send(Request $request, ChatbotService $chatbot): JsonResponse
    {
        if (! $this->enabled()) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $question = trim($request->validate([
            'message' => ['required', 'string', 'max:500'],
        ])['message']);

        $tableSessionId = (string) $request->session()->get('table.session_id');
        $historyKey = $this->historyKey();
        $history = $request->session()->get($historyKey, []);

        $started = hrtime(true);

        try {
            $result = $chatbot->reply($history, $question);
        } catch (ChatModelUnavailable $e) {
            report($e);

            ChatLog::create([
                'table_session_id' => $tableSessionId,
                'question' => $question,
                'reply' => self::UNAVAILABLE_MESSAGE,
                'menu_ids' => [],
                'latency_ms' => $this->elapsedMs($started),
                'status' => ChatLog::STATUS_ERROR,
            ]);

            return response()->json(['message' => self::UNAVAILABLE_MESSAGE], 503);
        }

        ChatLog::create([
            'table_session_id' => $tableSessionId,
            'question' => $question,
            'reply' => $result['reply'],
            'menu_ids' => $result['menu_ids'],
            'input_tokens' => $result['usage']['input_tokens'],
            'output_tokens' => $result['usage']['output_tokens'],
            'latency_ms' => $this->elapsedMs($started),
            'status' => $result['status'],
        ]);

        $history[] = ['role' => 'user', 'content' => $question];
        $history[] = ['role' => 'assistant', 'content' => $result['reply']];
        $request->session()->put($historyKey, array_slice($history, -self::HISTORY_LIMIT));

        return response()->json([
            'reply' => $result['reply'],
            'menus' => $this->menus($result['menu_ids']),
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget($this->historyKey());

        return response()->json(['message' => 'ok']);
    }

    private function enabled(): bool
    {
        return config('services.chatbot.global_enabled')
            && (bool) $this->current->get()?->chatbot_enabled;
    }

    private function historyKey(): string
    {
        return 'chat.history.' . $this->current->id();
    }

    /** Menus in the order the model gave them. */
    private function menus(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $menus = Menu::whereIn('id', $ids)->get(['id', 'name', 'price', 'image_path'])->keyBy('id');

        return collect($ids)
            ->map(fn ($id) => $menus->get($id))
            ->filter()
            ->map(fn (Menu $menu) => [
                'id' => $menu->id,
                'name' => $menu->name,
                'price' => $menu->price,
                'image_url' => $menu->image_path ? asset('storage/' . $menu->image_path) : null,
            ])
            ->values()
            ->all();
    }

    private function elapsedMs(int|float $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
