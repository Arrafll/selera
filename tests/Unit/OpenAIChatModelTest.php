<?php

namespace Tests\Unit;

use App\Exceptions\ChatModelUnavailable;
use App\Services\ChatModels\OpenAIChatModel;
use OpenAI\Responses\Responses\CreateResponse;
use OpenAI\Testing\ClientFake;
use OpenAI\Testing\Enums\OverrideStrategy;
use PHPUnit\Framework\TestCase;

/** The OpenAI adapter against the package's fake client: no network. */
class OpenAIChatModelTest extends TestCase
{
    private function response(string $status, string $text): CreateResponse
    {
        return CreateResponse::fake([
            'status' => $status,
            'tools' => [],
            'output' => [[
                'type' => 'message',
                'id' => 'msg_1',
                'status' => $status,
                'role' => 'assistant',
                'content' => [['type' => 'output_text', 'text' => $text, 'annotations' => []]],
            ]],
            'usage' => [
                'input_tokens' => 210,
                'input_tokens_details' => ['cached_tokens' => 0],
                'output_tokens' => 42,
                'output_tokens_details' => ['reasoning_tokens' => 10],
                'total_tokens' => 252,
            ],
        ], strategy: OverrideStrategy::Replace);
    }

    public function test_completed_answer_returns_text_and_usage_and_sends_the_expected_request(): void
    {
        $client = new ClientFake([$this->response('completed', '{"reply":"Halo","menu_ids":[]}')]);
        $schema = ['type' => 'object'];

        $result = (new OpenAIChatModel($client, 'gpt-6-luna'))
            ->complete('aturan', [['role' => 'user', 'content' => 'hai']], $schema);

        $this->assertSame(['text' => '{"reply":"Halo","menu_ids":[]}', 'input_tokens' => 210, 'output_tokens' => 42], $result);

        $client->assertSent(\OpenAI\Resources\Responses::class, function (string $method, array $params) use ($schema) {
            return $method === 'create'
                && $params['model'] === 'gpt-6-luna'
                && $params['instructions'] === 'aturan'
                && $params['input'] === [['role' => 'user', 'content' => 'hai']]
                && $params['reasoning'] === ['effort' => 'low']
                && $params['max_output_tokens'] === 1024
                && $params['text']['format'] === [
                    'type' => 'json_schema',
                    'name' => 'menu_reply',
                    'schema' => $schema,
                    'strict' => true,
                ];
        });
    }

    public function test_incomplete_answer_returns_no_text(): void
    {
        $client = new ClientFake([$this->response('incomplete', '{"reply":"terpot')]);

        $result = (new OpenAIChatModel($client, 'gpt-6-luna'))->complete('aturan', [], []);

        $this->assertNull($result['text']);
        $this->assertSame(42, $result['output_tokens']);
    }

    public function test_any_failure_becomes_chat_model_unavailable(): void
    {
        $client = new ClientFake([new \RuntimeException('cURL error 28: timeout')]);

        try {
            (new OpenAIChatModel($client, 'gpt-6-luna'))->complete('aturan', [], []);
            $this->fail('Expected ChatModelUnavailable.');
        } catch (ChatModelUnavailable $e) {
            $this->assertInstanceOf(\RuntimeException::class, $e->getPrevious());
        }
    }
}
