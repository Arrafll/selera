<?php

namespace App\Contracts;

use App\Exceptions\ChatModelUnavailable;

/**
 * A language model the chatbot can ask. One adapter per provider.
 */
interface ChatModel
{
    /**
     * @param  string  $system  Instructions for the model.
     * @param  array<int, array{role: string, content: string}>  $messages  Earlier turns plus the new question.
     * @param  array<string, mixed>  $schema  JSON schema the reply must follow.
     * @return array{text: string|null, input_tokens: int, output_tokens: int}
     *         text is null when the model gave no complete answer.
     *
     * @throws ChatModelUnavailable when the provider cannot be reached or fails.
     */
    public function complete(string $system, array $messages, array $schema): array;
}
