<?php

namespace App\Services\ChatModels;

use App\Contracts\ChatModel;
use App\Exceptions\ChatModelUnavailable;
use OpenAI\Contracts\ClientContract;

class OpenAIChatModel implements ChatModel
{
    public function __construct(
        private ClientContract $client,
        private string $model,
    ) {}

    public function complete(string $system, array $messages, array $schema): array
    {
        try {
            $response = $this->client->responses()->create([
                'model' => $this->model,
                'instructions' => $system,
                'input' => $messages,
                'reasoning' => ['effort' => 'low'],
                'max_output_tokens' => 1024,
                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => 'menu_reply',
                        'schema' => $schema,
                        'strict' => true,
                    ],
                ],
            ]);

            return [
                // An incomplete answer (e.g. cut off at max_output_tokens) is
                // not valid JSON anyway: treat it as no answer.
                'text' => $response->status === 'completed' ? $response->outputText : null,
                'input_tokens' => $response->usage?->inputTokens ?? 0,
                'output_tokens' => $response->usage?->outputTokens ?? 0,
            ];
        } catch (\Throwable $e) {
            throw ChatModelUnavailable::from($e);
        }
    }
}
