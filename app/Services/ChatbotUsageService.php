<?php

namespace App\Services;

use App\Models\ChatLog;
use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Chatbot usage over the last days, as counts and sums only: no question or
 * reply text ever leaves these queries.
 */
class ChatbotUsageService
{
    public const DAYS = 7;

    /** USD per one million tokens, for the platform's cost estimate. */
    public const USD_PER_MILLION_INPUT = 0.10;

    public const USD_PER_MILLION_OUTPUT = 0.50;

    /**
     * For the owner panel: the active restaurant (tenant scope applies).
     *
     * @return array{questions: int, limited: int, fallback_percent: float, error_percent: float}
     */
    public function forOwner(): array
    {
        $counts = $this->recent(ChatLog::query())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $questions = $counts->except(ChatLog::STATUS_LIMITED)->sum();
        $percent = fn (string $status) => $questions
            ? round(($counts[$status] ?? 0) * 100 / $questions, 1)
            : 0.0;

        return [
            'questions' => $questions,
            'limited' => $counts[ChatLog::STATUS_LIMITED] ?? 0,
            'fallback_percent' => $percent(ChatLog::STATUS_FALLBACK),
            'error_percent' => $percent(ChatLog::STATUS_ERROR),
        ];
    }

    /**
     * For the super admin: any restaurant, scope dropped explicitly.
     *
     * @return array{messages: int, input_tokens: int, output_tokens: int, total_tokens: int, cost_usd: float}
     */
    public function forPlatform(Restaurant $restaurant): array
    {
        $row = $this->recent(ChatLog::withoutGlobalScope(RestaurantScope::class))
            ->where('restaurant_id', $restaurant->id)
            ->selectRaw('COUNT(*) as messages, COALESCE(SUM(input_tokens), 0) as input_tokens, COALESCE(SUM(output_tokens), 0) as output_tokens')
            ->toBase()
            ->first();

        $input = (int) $row->input_tokens;
        $output = (int) $row->output_tokens;

        return [
            'messages' => (int) $row->messages,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'total_tokens' => $input + $output,
            'cost_usd' => self::costUsd($input, $output),
        ];
    }

    public static function costUsd(int $inputTokens, int $outputTokens): float
    {
        return round(
            $inputTokens * self::USD_PER_MILLION_INPUT / 1e6 + $outputTokens * self::USD_PER_MILLION_OUTPUT / 1e6,
            4,
        );
    }

    private function recent(Builder $query): Builder
    {
        return $query->where('created_at', '>=', now()->subDays(self::DAYS));
    }
}
