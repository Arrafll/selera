<?php

namespace Tests\Fakes;

use App\Contracts\ChatModel;
use Closure;

/** Stands in for the real model: records every call, never touches OpenAI. */
class FakeChatModel implements ChatModel
{
    /** @var array<int, array{system: string, messages: array, schema: array}> */
    public array $calls = [];

    public function __construct(public Closure $respond) {}

    public function complete(string $system, array $messages, array $schema): array
    {
        $this->calls[] = compact('system', 'messages', 'schema');

        return ($this->respond)($system, $messages, $schema);
    }

    public static function json(string $reply, array $menuIds = []): Closure
    {
        return fn () => [
            'text' => json_encode(['reply' => $reply, 'menu_ids' => $menuIds]),
            'input_tokens' => 120,
            'output_tokens' => 30,
        ];
    }
}
