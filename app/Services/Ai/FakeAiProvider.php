<?php

namespace App\Services\Ai;

/**
 * A stand-in for the AI provider (AI_FAKE=true): a fixed answer after a short delay, no request to Google.
 * Used by the speed benchmark and the load test so they never spend real AI requests.
 */
class FakeAiProvider implements AiProvider
{
    public const ANSWER = 'This is a practice answer from the fake AI mentor (AI_FAKE=true). The `h1` tag is the main heading of your page.';

    public function generate(string $systemPrompt, string $userPrompt): string
    {
        usleep(max(0, (int) config('ai.fake_delay_ms')) * 1000);

        return self::ANSWER;
    }
}
