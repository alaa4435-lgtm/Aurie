<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini (AI Studio API), generateContent over REST. The key goes in the x-goog-api-key header,
 * never in the URL, so it cannot end up in an error message or a log.
 */
class GeminiProvider implements AiProvider
{
    public function generate(string $systemPrompt, string $userPrompt): string
    {
        $url = sprintf(config('ai.gemini.endpoint'), rawurlencode((string) config('ai.model')));

        try {
            $response = Http::timeout((int) config('ai.timeout'))
                ->connectTimeout(min(5, (int) config('ai.timeout')))
                ->acceptJson()
                ->withHeaders(['x-goog-api-key' => (string) config('ai.api_key')])
                ->post($url, [
                    'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
                    'generationConfig' => [
                        'maxOutputTokens' => (int) config('ai.gemini.max_output_tokens'),
                        'thinkingConfig' => ['thinkingLevel' => config('ai.gemini.thinking_level')],
                    ],
                ]);
        } catch (ConnectionException) {
            throw new AiProviderException('The AI provider did not answer in time.');
        }

        if ($response->failed()) {
            throw new AiProviderException('The AI provider answered with HTTP '.$response->status().'.');
        }

        if ($response->json('promptFeedback.blockReason')) {
            throw new AiProviderException('The AI provider blocked the request.');
        }

        $candidate = $response->json('candidates.0');

        if (! is_array($candidate) || ($candidate['finishReason'] ?? null) === 'SAFETY') {
            throw new AiProviderException('The AI provider gave no answer.');
        }

        // Thought parts are the model's own reasoning, not the answer
        $text = collect($candidate['content']['parts'] ?? [])
            ->reject(fn (mixed $part): bool => ! is_array($part) || ($part['thought'] ?? false))
            ->pluck('text')
            ->filter(fn (mixed $text): bool => is_string($text))
            ->implode('');

        if (trim($text) === '') {
            throw new AiProviderException('The AI provider gave an empty answer.');
        }

        return $text;
    }
}
