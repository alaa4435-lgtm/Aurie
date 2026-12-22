<?php

namespace App\Services\Ai;

/**
 * A language model the AI mentor can ask (config ai.provider). Only the server calls it.
 */
interface AiProvider
{
    /**
     * The model's plain-text answer to one question.
     *
     * @throws AiProviderException when the provider times out, fails or gives no answer
     */
    public function generate(string $systemPrompt, string $userPrompt): string;
}
