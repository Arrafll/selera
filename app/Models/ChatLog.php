<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use App\Models\Scopes\RestaurantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * One question and answer of the customer chatbot. Holds no customer name or
 * phone number, only the anonymous table session.
 */
class ChatLog extends Model
{
    use BelongsToRestaurant, MassPrunable;

    /** Logs are kept this long, then removed by the daily model:prune. */
    public const RETENTION_DAYS = 90;

    public const STATUS_OK = 'ok';
    public const STATUS_FALLBACK = 'fallback';
    public const STATUS_ERROR = 'error';
    public const STATUS_LIMITED = 'limited';

    protected $fillable = [
        'table_session_id',
        'question',
        'reply',
        'menu_ids',
        'input_tokens',
        'output_tokens',
        'latency_ms',
        'status',
    ];

    protected $casts = [
        'menu_ids' => 'array',
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'latency_ms' => 'integer',
    ];

    /**
     * Old logs of every restaurant. The prune command runs without a tenant,
     * so the scope is dropped explicitly.
     */
    public function prunable(): Builder
    {
        return static::withoutGlobalScope(RestaurantScope::class)
            ->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
